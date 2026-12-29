<?php

namespace App\Services\Tuition;

use App\Models\FeeType;
use App\Models\UniversityStudent;
use App\Services\Access\StudentAccessService;
use App\Services\Access\TermService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Tuition fee plans for the student self-service portal and the cashier POS:
 * semester 1, semester 2 or 1 full year — those three plans are the only
 * tuition items sold.
 *
 * Amounts always come from the database, never from the browser: the three
 * plans are priced by the current academic year's term settings —
 * Admin → ឆ្នាំសិក្សា និងថ្លៃសិក្សា (Term Settings) → «តម្លៃតាមជំនាញ / ថ្នាក់ (USD)»:
 * class price → program (major) price → default ("all") price.
 *
 * An amount of 0 / not configured means "not set yet": the option is disabled
 * in the portal and the server rejects it.
 */
class TuitionPlanService
{
    public function __construct(
        private readonly TermService $terms,
        private readonly StudentAccessService $access,
    ) {}

    /**
     * @return array<string, array{group: string, label: string, default_amount: float}>
     */
    public function definitions(): array
    {
        return (array) config('tuition.fee_plans', []);
    }

    /**
     * @return Collection<string, FeeType> keyed by UPPERCASE fee_type_code
     */
    public function feeTypes(): Collection
    {
        $codes = array_map('strtoupper', array_keys($this->definitions()));

        return FeeType::query()
            ->whereIn('fee_type_code', $codes)
            ->where('is_active', true)
            ->get()
            ->keyBy(fn (FeeType $feeType) => strtoupper((string) $feeType->fee_type_code));
    }

    /**
     * @return array<int, array{key: string, code: string, group: string, label: string, name: string, amount: float, fee_type_id: int}>
     */
    public function options(?string $group = null): array
    {
        $feeTypes = $this->feeTypes();
        $options = [];

        foreach ($this->definitions() as $code => $plan) {
            $code = strtoupper((string) $code);
            $planGroup = (string) ($plan['group'] ?? 'plan');

            if ($group !== null && $planGroup !== $group) {
                continue;
            }

            $feeType = $feeTypes->get($code);

            if (! $feeType) {
                continue;
            }

            $options[] = [
                'key' => mb_strtolower($code),
                'code' => $code,
                'group' => $planGroup,
                'label' => (string) ($plan['label'] ?? $feeType->fee_type_name),
                'name' => (string) $feeType->fee_type_name,
                'amount' => round((float) $feeType->default_amount, 2),
                'fee_type_id' => (int) $feeType->fee_type_id,
            ];
        }

        return $options;
    }

    /**
     * @return array<int, array{key: string, code: string, group: string, label: string, name: string, amount: float, fee_type_id: int}>
     */
    public function plans(): array
    {
        return $this->options('plan');
    }

    /**
     * The term period (sem1 / sem2 / year) a fee type is priced as, or null for
     * a plain fee type (library, other…).
     */
    public function periodForFeeType(FeeType $feeType): ?string
    {
        $code = strtoupper((string) $feeType->fee_type_code);

        return StudentAccessService::PERIOD_FEE_CODES[$code] ?? null;
    }

    /**
     * The amount one student must pay for a fee type — shared by the student
     * portal and the cashier POS so both always show the same price:
     *   - tuition plan fee types (SEM1 / SEM2 / YEAR) use the current term
     *     price (class → program → default) set in Admin → ឆ្នាំសិក្សា និងថ្លៃសិក្សា
     *     → «តម្លៃតាមជំនាញ / ថ្នាក់ (USD)»; 0 when not set;
     *   - every other fee type keeps fee_types.default_amount.
     */
    public function amountFor(UniversityStudent $student, FeeType $feeType): float
    {
        $period = $this->periodForFeeType($feeType);

        if ($period === null) {
            return round((float) $feeType->default_amount, 2);
        }

        $termPrice = $this->terms->priceFor($student, $period);

        return $termPrice !== null ? round($termPrice, 2) : 0.0;
    }

    /**
     * The plans as one student sees them: the price is the current academic
     * year's term price (class → program → default) set in Admin → ឆ្នាំសិក្សា
     * និងថ្លៃសិក្សា. Also carries the term window and whether the period is
     * already paid (blocked).
     *
     * @return array<int, array<string, mixed>>
     */
    public function plansFor(UniversityStudent $student): array
    {
        $year = $this->terms->currentYear();
        $covered = $this->access->coveredPeriods($student);
        $plans = [];

        foreach ($this->plans() as $plan) {
            $period = (string) $plan['key'];
            $termPrice = $this->terms->priceFor($student, $period, $year);
            $window = $this->terms->windowFor($period, $year);
            $term = $window['term'] ?? null;

            $plans[] = array_merge($plan, [
                'amount' => $termPrice !== null ? $termPrice : 0.0,
                'price_source' => $termPrice !== null ? 'term' : 'unset',
                'months' => $term?->months,
                'start_date' => $window['start'] ?? null,
                'end_date' => $window['end'] ?? null,
                'term_id' => $term?->term_id,
                'covered' => in_array($period, $covered, true),
            ]);
        }

        return $plans;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function planFor(UniversityStudent $student, string $planKey): ?array
    {
        $planKey = mb_strtolower(trim($planKey));

        foreach ($this->plansFor($student) as $plan) {
            if ((string) $plan['key'] === $planKey) {
                return $plan;
            }
        }

        return null;
    }

    /**
     * Invoice items for one student: the plan amount is the term price (by
     * class / program / default). Paying the same period twice is refused here
     * (server side).
     *
     * @return array<int, array{fee_type_id: int, amount: float}>
     */
    public function itemsForStudent(UniversityStudent $student, string $planKey): array
    {
        $plan = $this->planFor($student, $planKey);

        if (! $plan) {
            throw ValidationException::withMessages([
                'plan' => 'Choose a tuition plan (semester 1, semester 2 or 1 year).',
            ]);
        }

        if (! empty($plan['covered'])) {
            throw ValidationException::withMessages([
                'plan' => 'កញ្ចប់ "'.$plan['label'].'" ត្រូវបានបង់រួចហើយ។ (This period has already been paid for this academic year.)',
            ]);
        }

        if ((float) $plan['amount'] <= 0) {
            throw ValidationException::withMessages([
                'plan' => 'ថ្លៃ "'.$plan['label'].'" មិនទាន់បានកំណត់នៅឡើយទេ។ (The amount is not set yet — Admin must set it in ឆ្នាំសិក្សា និងថ្លៃសិក្សា → តម្លៃតាមជំនាញ / ថ្នាក់ (USD).)',
            ]);
        }

        return [[
            'fee_type_id' => (int) $plan['fee_type_id'],
            'amount' => round((float) $plan['amount'], 2),
        ]];
    }
}
