<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classes;
use App\Models\Major;
use App\Models\TermPrice;
use App\Models\TermSetting;
use App\Services\Tuition\AuditLogger;
use App\Services\Tuition\PaymentSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Admin → Term Settings.
 *
 * Creates academic years and, for each of them, semester 1 / semester 2 /
 * full year with: number of months, start date, end date and the price by
 * program (major) or class. Also stores the grace days and the Telegram
 * expiry-reminder window (7 days before the paid period ends).
 *
 * Prices are only used for NEW payments — invoices already issued keep the
 * amounts snapshotted on their invoice_items.
 */
class TermSettingsController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request): \Illuminate\Http\Response
    {
        $years = AcademicYear::query()
            ->with(['terms.prices'])
            ->orderByDesc('is_current')
            ->orderByDesc('year_id')
            ->get();

        $selected = $request->filled('year')
            ? $years->firstWhere('year_id', (int) $request->query('year'))
            : $years->first();

        $selected?->loadMissing('terms.prices');

        return response()->view('layouts.admin.term-settings', [
            'years' => $years,
            'selected' => $selected,
            'periods' => TermSetting::PERIODS,
            'majors' => Major::query()->orderBy('major_name_kh')->get(['major_id', 'major_name_kh', 'major_name_en']),
            'classes' => Classes::query()->orderBy('class_name')->get(['class_id', 'class_code', 'class_name', 'major_id']),
            'graceDays' => (int) config('tuition.access.grace_days', 0),
            'reminderDays' => (int) config('tuition.access.reminder_days_before', 7),
        ]);
    }

    public function storeYear(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('academic_years', 'name')],
            'is_current' => ['nullable', 'boolean'],
        ]);

        $makeCurrent = $request->boolean('is_current') || AcademicYear::query()->count() === 0;

        $year = DB::transaction(function () use ($validated, $makeCurrent) {
            if ($makeCurrent) {
                AcademicYear::query()->update(['is_current' => false]);
            }

            return AcademicYear::query()->create([
                'name' => trim((string) $validated['name']),
                'is_current' => $makeCurrent,
            ]);
        });

        $this->audit->log('terms.year_created', 'academic_years', (int) $year->year_id, [
            'name' => $year->name,
            'is_current' => $year->is_current,
        ], $this->userId());

        return redirect()
            ->route('admin.terms.index', ['year' => $year->year_id])
            ->with('success', 'បានបង្កើតឆ្នាំសិក្សាថ្មី។ (Academic year created.)');
    }

    public function setCurrent(AcademicYear $year): RedirectResponse
    {
        DB::transaction(function () use ($year) {
            AcademicYear::query()->update(['is_current' => false]);
            $year->update(['is_current' => true]);
        });

        $this->audit->log('terms.year_current', 'academic_years', (int) $year->year_id, [
            'name' => $year->name,
        ], $this->userId());

        return redirect()
            ->route('admin.terms.index', ['year' => $year->year_id])
            ->with('success', 'បានកំណត់ឆ្នាំសិក្សាបច្ចុប្បន្ន។ (Current academic year updated.)');
    }

    /**
     * Saves the three periods (months / start / end / active) and the whole
     * price grid (default, per program, per class).
     */
    public function saveTerms(Request $request, AcademicYear $year): RedirectResponse
    {
        $rules = [];

        foreach (array_keys(TermSetting::PERIODS) as $period) {
            $rules["terms.$period.months"] = ['required', 'integer', 'min:1', 'max:24'];
            $rules["terms.$period.start_date"] = ['required', 'date'];
            $rules["terms.$period.end_date"] = ['required', 'date', 'after:terms.'.$period.'.start_date'];
        }

        $rules['prices'] = ['nullable', 'array'];
        $rules['prices.*'] = ['nullable', 'array'];
        $rules['prices.*.*'] = ['nullable', 'numeric', 'min:0', 'max:999999.99'];

        $validated = $request->validate($rules, [
            'terms.*.end_date.after' => 'ថ្ងៃបញ្ចប់ត្រូវតែក្រោយថ្ងៃចាប់ផ្តើម។ (The end date must be after the start date.)',
        ]);

        $userId = $this->userId();
        $changedTerms = [];

        DB::transaction(function () use ($validated, $year, $userId, &$changedTerms, $request) {
            foreach (array_keys(TermSetting::PERIODS) as $period) {
                $input = $validated['terms'][$period] ?? null;

                if (! $input) {
                    continue;
                }

                $term = TermSetting::query()->updateOrCreate(
                    ['academic_year_id' => $year->year_id, 'period' => $period],
                    [
                        'months' => (int) $input['months'],
                        'start_date' => $input['start_date'],
                        'end_date' => $input['end_date'],
                        'is_active' => $request->boolean("terms.$period.is_active"),
                        'updated_by' => $userId,
                    ]
                );

                $changedTerms[$period] = [
                    'term_id' => $term->term_id,
                    'months' => $term->months,
                    'start' => $term->start_date?->toDateString(),
                    'end' => $term->end_date?->toDateString(),
                    'active' => $term->is_active,
                ];

                foreach ((array) ($validated['prices'] ?? []) as $rowKey => $row) {
                    $target = $this->parseTarget((string) $rowKey);

                    if ($target === null) {
                        continue;
                    }

                    $amount = $row[$period] ?? null;
                    $match = [
                        'term_id' => $term->term_id,
                        'target_type' => $target['type'],
                        'target_id' => $target['id'],
                    ];

                    if ($amount === null || $amount === '') {
                        // Blank = no price for this target → falls back to the
                        // program / default price.
                        TermPrice::query()->where($match)->delete();

                        continue;
                    }

                    TermPrice::query()->updateOrCreate($match, ['amount' => round((float) $amount, 2)]);
                }
            }
        });

        $this->audit->log('terms.updated', 'term_settings', (int) $year->year_id, [
            'academic_year' => $year->name,
            'terms' => $changedTerms,
        ], $userId);

        return redirect()
            ->route('admin.terms.index', ['year' => $year->year_id])
            ->with('success', 'បានរក្សាទុកឆមាស/ឆ្នាំ និងថ្លៃសិក្សាដោយជោគជ័យ។ (Term settings saved.)');
    }

    /**
     * Grace days + Telegram reminder window (7 days before expiry).
     */
    public function saveAccessSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'grace_days' => ['required', 'integer', 'min:0', 'max:60'],
            'reminder_days_before' => ['required', 'integer', 'min:0', 'max:60'],
        ]);

        $userId = $this->userId();

        PaymentSettings::put('access.grace_days', (string) $validated['grace_days'], $userId);
        PaymentSettings::put('access.reminder_days_before', (string) $validated['reminder_days_before'], $userId);
        PaymentSettings::applyToConfig();

        $this->audit->log('settings.access_updated', 'payment_settings', null, [
            'grace_days' => (int) $validated['grace_days'],
            'reminder_days_before' => (int) $validated['reminder_days_before'],
        ], $userId);

        return redirect()
            ->route('admin.terms.index')
            ->with('success', 'បានរក្សាទុកថ្ងៃអនុគ្រោះ និងការរំលឹកតាម Telegram។ (Access settings saved.)');
    }

    /**
     * 'all' | 'major:12' | 'class:7' → target type + id.
     *
     * @return array{type: string, id: ?int}|null
     */
    private function parseTarget(string $rowKey): ?array
    {
        if ($rowKey === TermPrice::TARGET_ALL) {
            return ['type' => TermPrice::TARGET_ALL, 'id' => null];
        }

        if (str_starts_with($rowKey, TermPrice::TARGET_MAJOR.':')) {
            return ['type' => TermPrice::TARGET_MAJOR, 'id' => (int) substr($rowKey, strlen(TermPrice::TARGET_MAJOR) + 1)];
        }

        if (str_starts_with($rowKey, TermPrice::TARGET_CLASS.':')) {
            return ['type' => TermPrice::TARGET_CLASS, 'id' => (int) substr($rowKey, strlen(TermPrice::TARGET_CLASS) + 1)];
        }

        return null;
    }

    private function userId(): ?int
    {
        return Auth::id() !== null ? (int) Auth::id() : null;
    }
}
