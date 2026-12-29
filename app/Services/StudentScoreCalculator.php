<?php

namespace App\Services;

class StudentScoreCalculator
{
    private const COMPONENTS = [
        'attendance_score',
        'assignment_score',
        'midterm_score',
        'final_score',
    ];

    public function calculate(array $scores): array
    {
        $complete = true;
        $total = 0;

        foreach (self::COMPONENTS as $field) {
            $value = $scores[$field] ?? null;
            if ($value === null || $value === '') {
                $complete = false;
                continue;
            }

            $total += (float) $value;
        }

        $total = round($total, 2);

        if (! $complete) {
            return ['total_score' => $total, 'grade' => null, 'gpa_point' => null];
        }

        return array_merge(['total_score' => $total], $this->resultForTotal($total));
    }

    public function resultForTotal(float $total): array
    {
        $total = round($total, 2);

        if ($total >= 90) {
            [$grade, $gpa] = ['A', 4.00];
        } elseif ($total >= 85) {
            [$grade, $gpa] = ['B+', 3.50];
        } elseif ($total >= 80) {
            [$grade, $gpa] = ['B', 3.00];
        } elseif ($total >= 75) {
            [$grade, $gpa] = ['C+', 2.50];
        } elseif ($total >= 70) {
            [$grade, $gpa] = ['C', 2.00];
        } elseif ($total >= 65) {
            [$grade, $gpa] = ['D+', 1.50];
        } elseif ($total >= 60) {
            [$grade, $gpa] = ['D', 1.00];
        } else {
            [$grade, $gpa] = ['F', 0.00];
        }

        return ['grade' => $grade, 'gpa_point' => $gpa];
    }
}
