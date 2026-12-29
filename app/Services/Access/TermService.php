<?php

namespace App\Services\Access;

use App\Models\AcademicYear;
use App\Models\TermSetting;
use App\Models\UniversityStudent;
use Illuminate\Support\Carbon;

/**
 * Academic years and term settings (Admin → Term Settings): semester 1,
 * semester 2 and full year with months, start date, end date and the price per
 * program (major) or class.
 *
 * Everything is read from the database; when the tables are not migrated yet
 * (fresh install / unit tests) the service degrades to "not configured".
 */
class TermService
{
    /**
     * The academic year students pay for right now (flagged current, else the
     * most recent one).
     */
    public function currentYear(): ?AcademicYear
    {
        try {
            $year = AcademicYear::current();

            return $year?->load('terms.prices');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * True once the Admin has configured at least one active term for the
     * current academic year. Until then no student is blocked for payment.
     */
    public function isConfigured(?AcademicYear $year = null): bool
    {
        $year ??= $this->currentYear();

        if (! $year) {
            return false;
        }

        return $year->terms->contains(fn (TermSetting $term) => (bool) $term->is_active
            && $term->start_date !== null
            && $term->end_date !== null);
    }

    public function term(string $period, ?AcademicYear $year = null, bool $onlyActive = true): ?TermSetting
    {
        $period = strtolower(trim($period));
        $year ??= $this->currentYear();

        if (! $year || ! array_key_exists($period, TermSetting::PERIODS)) {
            return null;
        }

        $terms = $year->relationLoaded('terms') ? $year->terms : $year->terms()->with('prices')->get();

        /** @var TermSetting|null $term */
        $term = $terms->first(fn (TermSetting $item) => (string) $item->period === $period);

        if (! $term || ($onlyActive && ! $term->is_active)) {
            return null;
        }

        return $term;
    }

    /**
     * Price of a period for one student: class price → program (major) price →
     * default price. Returns null when the Admin has not set a price yet, so the
     * caller can fall back to fee_types.default_amount.
     */
    public function priceFor(UniversityStudent $student, string $period, ?AcademicYear $year = null): ?float
    {
        $term = $this->term($period, $year);

        if (! $term) {
            return null;
        }

        $amount = $term->priceFor(
            $student->major_id !== null ? (int) $student->major_id : null,
            $this->classIdsFor($student)
        );

        return $amount !== null && $amount > 0 ? $amount : null;
    }

    /**
     * Start / end dates that a paid period covers. They are copied onto the
     * student's access record at payment time, so editing a term later never
     * moves an entitlement that was already paid for.
     *
     * @return array{start: Carbon, end: Carbon, term: ?TermSetting}|null
     */
    public function windowFor(string $period, ?AcademicYear $year = null): ?array
    {
        $period = strtolower(trim($period));

        if (! array_key_exists($period, TermSetting::PERIODS)) {
            return null;
        }

        $year ??= $this->currentYear();

        if (! $year) {
            return null;
        }

        $term = $this->term($period, $year, false);

        if ($period === TermSetting::PERIOD_YEAR) {
            if ($term && $term->start_date && $term->end_date) {
                return [
                    'start' => Carbon::parse($term->start_date)->startOfDay(),
                    'end' => Carbon::parse($term->end_date)->startOfDay(),
                    'term' => $term,
                ];
            }

            $semesters = collect([TermSetting::PERIOD_SEM1, TermSetting::PERIOD_SEM2])
                ->map(fn (string $key) => $this->term($key, $year, false))
                ->filter()
                ->values();

            if ($semesters->isEmpty()) {
                return null;
            }

            return [
                'start' => Carbon::parse($semesters->min('start_date'))->startOfDay(),
                'end' => Carbon::parse($semesters->max('end_date'))->startOfDay(),
                'term' => $term,
            ];
        }

        if (! $term || ! $term->start_date || ! $term->end_date) {
            return null;
        }

        return [
            'start' => Carbon::parse($term->start_date)->startOfDay(),
            'end' => Carbon::parse($term->end_date)->startOfDay(),
            'term' => $term,
        ];
    }

    /**
     * @return array<int, int>
     */
    public function classIdsFor(UniversityStudent $student): array
    {
        try {
            return $student->classes()
                ->pluck('classes.class_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }
}
