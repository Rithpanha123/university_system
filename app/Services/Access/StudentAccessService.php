<?php

namespace App\Services\Access;

use App\Models\StudentAccessGrant;
use App\Models\StudentAccessPeriod;
use App\Models\TermSetting;
use App\Models\UniversityStudent;
use App\Models\User;
use App\Services\Tuition\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Student access control (payment required):
 *
 *  - A Student login can use the system only while a paid period (semester 1,
 *    semester 2 or the full year) is active, or an Admin gave temporary access.
 *  - Access unlocks automatically when a payment is verified as PAID
 *    (PaymentGatewayService::afterPaid → activateForPayment) and locks again
 *    when the paid period (plus the Admin's grace days) ends.
 *  - Unpaid / expired students can still open their profile, fees, payment/QR,
 *    invoices and receipts — see EnsureStudentAccess.
 */
class StudentAccessService
{
    /** fee_types.fee_type_code → term period */
    public const PERIOD_FEE_CODES = [
        'SEM1' => TermSetting::PERIOD_SEM1,
        'SEM2' => TermSetting::PERIOD_SEM2,
        'YEAR' => TermSetting::PERIOD_YEAR,
    ];

    public function __construct(
        private readonly TermService $terms,
        private readonly AuditLogger $audit,
    ) {}

    public function enabled(): bool
    {
        return (bool) config('tuition.access.enabled', true);
    }

    public function graceDays(): int
    {
        return max(0, (int) config('tuition.access.grace_days', 0));
    }

    public function reminderDaysBefore(): int
    {
        return max(0, (int) config('tuition.access.reminder_days_before', 7));
    }

    /**
     * Student accounts are linked to university_students by email (same
     * convention as the student tuition portal and the attendance scan page).
     */
    public function studentForUser(?User $user): ?UniversityStudent
    {
        $email = mb_strtolower(trim((string) $user?->email));

        if ($email === '') {
            return null;
        }

        try {
            return UniversityStudent::query()
                ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function notConfigured(?string $yearName = null): array
    {
        return [
            'active' => true,
            'reason' => 'not_configured',
            'configured' => false,
            'periods' => collect(),
            'grants' => collect(),
            'expires_on' => null,
            'paid_until' => null,
            'grace_days' => $this->graceDays(),
            'academic_year' => $yearName,
        ];
    }

    /**
     * Full access state for a student.
     *
     * @return array<string, mixed>
     */
    public function status(UniversityStudent $student): array
    {
        $year = $this->terms->currentYear();
        $grace = $this->graceDays();

        if (! $this->enabled() || ! $this->terms->isConfigured($year)) {
            // Nothing to pay for yet: the Admin has not configured any term.
            return $this->notConfigured($year?->name);
        }

        $today = now()->startOfDay();

        try {
            $periods = StudentAccessPeriod::query()
                ->where('student_id', $student->student_id)
                ->where('status', StudentAccessPeriod::STATUS_ACTIVE)
                ->orderBy('ends_on')
                ->get();

            $grants = StudentAccessGrant::query()
                ->where('student_id', $student->student_id)
                ->whereNull('revoked_at')
                ->whereDate('starts_on', '<=', $today->toDateString())
                ->whereDate('ends_on', '>=', $today->toDateString())
                ->orderBy('ends_on')
                ->get();
        } catch (\Throwable) {
            // Access tables are not migrated yet → behave as before.
            return $this->notConfigured($year?->name);
        }

        // Lock the periods that ended (paid end date + grace days).
        foreach ($periods as $period) {
            if ($period->ends_on->copy()->addDays($grace)->lt($today)) {
                $period->update(['status' => StudentAccessPeriod::STATUS_EXPIRED, 'updated_at' => now()]);

                $this->audit->log('access.expired', 'student_access_periods', $period->access_id, [
                    'student_id' => $period->student_id,
                    'period' => $period->period,
                    'ended_on' => $period->ends_on->toDateString(),
                ]);
            }
        }

        // A paid period unlocks on the payment day already, even when the term
        // itself starts later (paying in advance, or the gap days between two
        // paid semesters). Only the end date (+ grace days) locks it again.
        $periods = $periods->filter(fn (StudentAccessPeriod $period) => $period->status === StudentAccessPeriod::STATUS_ACTIVE
            && $period->ends_on->copy()->addDays($grace)->gte($today))
            ->values();

        $paidUntil = $periods->max(fn (StudentAccessPeriod $period) => $period->ends_on->toDateString());
        $paidUntil = $paidUntil ? Carbon::parse($paidUntil)->startOfDay() : null;

        $grantUntil = $grants->max(fn (StudentAccessGrant $grant) => $grant->ends_on->toDateString());
        $grantUntil = $grantUntil ? Carbon::parse($grantUntil)->startOfDay() : null;

        $reason = 'none';

        if ($periods->isNotEmpty()) {
            $reason = $paidUntil && $paidUntil->lt($today) ? 'grace' : 'paid';
        } elseif ($grants->isNotEmpty()) {
            $reason = 'grant';
        }

        return [
            'active' => $periods->isNotEmpty() || $grants->isNotEmpty(),
            'reason' => $reason,
            'configured' => true,
            'periods' => $periods,
            'grants' => $grants,
            'expires_on' => $paidUntil?->copy()->addDays($grace) ?? $grantUntil,
            'paid_until' => $paidUntil,
            'grace_days' => $grace,
            'academic_year' => $year?->name,
        ];
    }

    public function isActive(UniversityStudent $student): bool
    {
        return (bool) $this->status($student)['active'];
    }

    /**
     * Periods the student has already paid for in the current academic year
     * (a full year covers both semesters). Used to block paying twice.
     *
     * @return array<int, string>
     */
    public function coveredPeriods(UniversityStudent $student): array
    {
        $year = $this->terms->currentYear();

        try {
            $periods = StudentAccessPeriod::query()
                ->where('student_id', $student->student_id)
                ->where('status', '!=', StudentAccessPeriod::STATUS_REVOKED)
                ->when($year, fn ($query) => $query->where(function ($inner) use ($year) {
                    $inner->where('academic_year_id', $year->year_id)->orWhereNull('academic_year_id');
                }))
                ->get();
        } catch (\Throwable) {
            return [];
        }

        $covered = $periods
            ->flatMap(fn (StudentAccessPeriod $period) => $period->coveredPeriods())
            ->unique()
            ->values()
            ->all();

        // Both semesters already paid → the full year is covered too (a student
        // can never buy the same study time twice).
        if (in_array(TermSetting::PERIOD_SEM1, $covered, true) && in_array(TermSetting::PERIOD_SEM2, $covered, true)) {
            $covered[] = TermSetting::PERIOD_YEAR;
        }

        return array_values(array_unique($covered));
    }

    /**
     * Paid entitlements for the admin screen.
     */
    public function periodsForStudent(int $studentId)
    {
        try {
            return StudentAccessPeriod::query()
                ->with(['academicYear', 'payment'])
                ->where('student_id', $studentId)
                ->orderByDesc('ends_on')
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    /**
     * True when this period can still be bought (not paid yet, not covered by a
     * full year payment).
     */
    public function canPayPeriod(UniversityStudent $student, string $period): bool
    {
        $period = strtolower(trim($period));

        if (! array_key_exists($period, TermSetting::PERIODS)) {
            return false;
        }

        return ! in_array($period, $this->coveredPeriods($student), true);
    }

    /**
     * Which periods a paid invoice unlocks.
     *
     * @return array<int, string>
     */
    public function periodsForInvoice($invoice): array
    {
        $period = (string) ($invoice->period ?? '');

        if ($period !== '' && array_key_exists($period, TermSetting::PERIODS)) {
            return [$period];
        }

        try {
            $invoice->loadMissing(['items.feeType', 'feeType']);
        } catch (\Throwable) {
            // invoice_items may not exist in very old databases.
        }

        $codes = collect();

        foreach ($invoice->items ?? [] as $item) {
            if ($item->feeType) {
                $codes->push(strtoupper((string) $item->feeType->fee_type_code));
            }
        }

        if ($invoice->feeType) {
            $codes->push(strtoupper((string) $invoice->feeType->fee_type_code));
        }

        return $codes
            ->map(fn (string $code) => self::PERIOD_FEE_CODES[$code] ?? null)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Called when a payment is verified as PAID: unlocks the paid period(s).
     * The start/end dates are snapshotted now, so changing a term afterwards
     * never moves an entitlement that was already paid for.
     *
     * @return array<int, StudentAccessPeriod>
     */
    public function activateForPayment($payment): array
    {
        try {
            $invoice = $payment->invoice()->with(['items.feeType', 'feeType'])->first();

            if (! $invoice) {
                return [];
            }

            $periods = $this->periodsForInvoice($invoice);

            if ($periods === []) {
                return [];
            }

            $year = $this->terms->currentYear();
            $created = [];

            foreach ($periods as $period) {
                $window = $this->terms->windowFor($period, $year);

                if (! $window) {
                    continue;
                }

                // Access starts on the payment day when the student pays before
                // the term starts (never later than the term start).
                $startsOn = now()->startOfDay()->lt($window['start']) ? now()->startOfDay() : $window['start'];

                $created[] = StudentAccessPeriod::query()->updateOrCreate(
                    [
                        'student_id' => $invoice->student_id,
                        'academic_year_id' => $year?->year_id,
                        'period' => $period,
                    ],
                    [
                        'term_id' => $window['term']?->term_id,
                        'invoice_id' => $invoice->invoice_id,
                        'payment_id' => $payment->payment_id,
                        'starts_on' => $startsOn->toDateString(),
                        'ends_on' => $window['end']->toDateString(),
                        'status' => StudentAccessPeriod::STATUS_ACTIVE,
                        'reminded_at' => null,
                    ]
                );
            }

            if ($created !== []) {
                $this->audit->log('access.activated', 'student_access_periods', $created[0]->access_id, [
                    'student_id' => $invoice->student_id,
                    'invoice_id' => $invoice->invoice_id,
                    'payment_id' => $payment->payment_id,
                    'periods' => $periods,
                    'academic_year' => $year?->name,
                    'ends_on' => collect($created)->map(fn ($row) => [
                        'period' => $row->period,
                        'ends_on' => $row->ends_on?->toDateString(),
                    ])->all(),
                ]);
            }

            return $created;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Student access activation failed', [
                'payment_id' => $payment->payment_id ?? null,
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * Temporary access for an unpaid student (reason + end date, audit logged).
     */
    public function grant(UniversityStudent $student, string $endsOn, string $reason, ?int $adminId = null): StudentAccessGrant
    {
        $end = Carbon::parse($endsOn)->startOfDay();

        if ($end->lt(now()->startOfDay())) {
            throw ValidationException::withMessages([
                'ends_on' => 'The end date must be today or later.',
            ]);
        }

        $grant = StudentAccessGrant::query()->create([
            'student_id' => $student->student_id,
            'reason' => mb_substr(trim($reason), 0, 255),
            'starts_on' => now()->toDateString(),
            'ends_on' => $end->toDateString(),
            'granted_by' => $adminId,
        ]);

        $this->audit->log('access.granted', 'student_access_grants', $grant->grant_id, [
            'student_id' => $student->student_id,
            'reason' => $grant->reason,
            'ends_on' => $grant->ends_on->toDateString(),
        ], $adminId);

        return $grant;
    }

    public function revoke(StudentAccessGrant $grant, ?int $adminId = null): void
    {
        $grant->update([
            'revoked_at' => now(),
            'revoked_by' => $adminId,
        ]);

        $this->audit->log('access.grant_revoked', 'student_access_grants', $grant->grant_id, [
            'student_id' => $grant->student_id,
            'reason' => $grant->reason,
        ], $adminId);
    }
}
