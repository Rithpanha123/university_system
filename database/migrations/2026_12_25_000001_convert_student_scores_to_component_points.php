<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DEFAULT_MAXIMA = [
        'attendance' => 15,
        'assignment' => 20,
        'midterm' => 20,
        'final' => 45,
    ];

    public function up(): void
    {
        if (! Schema::hasTable('student_score_scale_backups')) {
            Schema::create('student_score_scale_backups', function (Blueprint $table) {
                $table->unsignedBigInteger('score_id')->primary();
                $table->decimal('attendance_score', 5, 2)->nullable();
                $table->decimal('assignment_score', 5, 2)->nullable();
                $table->decimal('midterm_score', 5, 2)->nullable();
                $table->decimal('final_score', 5, 2)->nullable();
                $table->decimal('total_score', 5, 2)->nullable();
                $table->string('grade', 5)->nullable();
                $table->decimal('gpa_point', 3, 2)->nullable();
                $table->decimal('attendance_max', 5, 2);
                $table->decimal('assignment_max', 5, 2);
                $table->decimal('midterm_max', 5, 2);
                $table->decimal('final_max', 5, 2);
                $table->timestamp('backed_up_at')->useCurrent();
            });
        }

        if (DB::table('student_score_scale_backups')->exists()) {
            throw new RuntimeException(
                'The student score backup table is not empty. Inspect it before retrying this migration.'
            );
        }

        DB::transaction(function () {
            $scores = DB::table('student_scores')->orderBy('score_id')->get();

            foreach ($scores as $score) {
                $maxima = $this->maximaFor($score);

                DB::table('student_score_scale_backups')->insert([
                    'score_id' => $score->score_id,
                    'attendance_score' => $score->attendance_score,
                    'assignment_score' => $score->assignment_score,
                    'midterm_score' => $score->midterm_score,
                    'final_score' => $score->final_score,
                    'total_score' => $score->total_score,
                    'grade' => $score->grade,
                    'gpa_point' => $score->gpa_point,
                    'attendance_max' => $maxima['attendance'],
                    'assignment_max' => $maxima['assignment'],
                    'midterm_max' => $maxima['midterm'],
                    'final_max' => $maxima['final'],
                ]);
            }

            if (DB::table('student_score_scale_backups')->count() !== $scores->count()) {
                throw new RuntimeException('Student score backup verification failed; no scores were converted.');
            }

            Schema::table('student_scores', function (Blueprint $table) {
                $table->decimal('attendance_score', 5, 2)->nullable()->default(0)->change();
                $table->decimal('assignment_score', 5, 2)->nullable()->default(0)->change();
                $table->decimal('midterm_score', 5, 2)->nullable()->default(0)->change();
                $table->decimal('final_score', 5, 2)->nullable()->default(0)->change();
            });

            foreach ($scores as $score) {
                $maxima = $this->maximaFor($score);
                $components = [];

                foreach ([
                    'attendance_score' => 'attendance',
                    'assignment_score' => 'assignment',
                    'midterm_score' => 'midterm',
                    'final_score' => 'final',
                ] as $column => $component) {
                    $value = $score->{$column};
                    if ($value !== null && ((float) $value < 0 || (float) $value > 100)) {
                        throw new RuntimeException(
                            "Score {$score->score_id} has a component outside the legacy 0–100 range."
                        );
                    }

                    $components[$column] = $value === null
                        ? null
                        : round((float) $value * $maxima[$component] / 100, 2);
                }

                $complete = ! in_array(null, $components, true);
                $result = $this->result(array_sum(array_map(
                    fn ($value) => (float) ($value ?? 0),
                    $components
                )), $complete);

                DB::table('student_scores')
                    ->where('score_id', $score->score_id)
                    ->update(array_merge($components, $result));
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('student_score_scale_backups')) {
            throw new RuntimeException('Cannot restore legacy scores because the score backup is missing.');
        }

        $hasUnbackedScores = DB::table('student_scores')
            ->whereNotIn('score_id', DB::table('student_score_scale_backups')->select('score_id'))
            ->exists();
        $hasBlankComponents = DB::table('student_scores')
            ->whereNull('attendance_score')
            ->orWhereNull('assignment_score')
            ->orWhereNull('midterm_score')
            ->orWhereNull('final_score')
            ->exists();

        if ($hasUnbackedScores || $hasBlankComponents) {
            throw new RuntimeException(
                'Cannot safely revert the score scale after new scores or blank drafts were saved. Restore the database backup instead.'
            );
        }

        DB::transaction(function () {
            foreach (DB::table('student_score_scale_backups')->get() as $backup) {
                DB::table('student_scores')
                    ->where('score_id', $backup->score_id)
                    ->update([
                        'attendance_score' => $backup->attendance_score,
                        'assignment_score' => $backup->assignment_score,
                        'midterm_score' => $backup->midterm_score,
                        'final_score' => $backup->final_score,
                        'total_score' => $backup->total_score,
                        'grade' => $backup->grade,
                        'gpa_point' => $backup->gpa_point,
                    ]);
            }

            Schema::table('student_scores', function (Blueprint $table) {
                $table->decimal('attendance_score', 5, 2)->default(0)->nullable(false)->change();
                $table->decimal('assignment_score', 5, 2)->default(0)->nullable(false)->change();
                $table->decimal('midterm_score', 5, 2)->default(0)->nullable(false)->change();
                $table->decimal('final_score', 5, 2)->default(0)->nullable(false)->change();
            });

            Schema::drop('student_score_scale_backups');
        });
    }

    private function maximaFor(object $score): array
    {
        $classId = $score->class_id;

        if (! $classId) {
            $classIds = DB::table('student_courses')
                ->where('student_id', $score->student_id)
                ->where('course_id', $score->course_id)
                ->where(function ($query) use ($score) {
                    $query->where('semester_id', $score->semester_id)
                        ->orWhereNull('semester_id');
                })
                ->where('status', '!=', 'Dropped')
                ->whereNotNull('class_id')
                ->distinct()
                ->pluck('class_id');

            if ($classIds->count() > 1) {
                throw new RuntimeException(
                    "Legacy score {$score->score_id} maps to multiple class offerings; resolve it before conversion."
                );
            }

            $classId = $classIds->first();
        }

        $setting = $classId
            ? DB::table('class_course_score_settings')
                ->where('class_id', $classId)
                ->where('course_id', $score->course_id)
                ->where('semester_id', $score->semester_id)
                ->first()
            : null;

        $maxima = [
            'attendance' => (float) ($setting->attendance_weight ?? self::DEFAULT_MAXIMA['attendance']),
            'assignment' => (float) ($setting->assignment_weight ?? self::DEFAULT_MAXIMA['assignment']),
            'midterm' => (float) ($setting->midterm_weight ?? self::DEFAULT_MAXIMA['midterm']),
            'final' => (float) ($setting->final_weight ?? self::DEFAULT_MAXIMA['final']),
        ];

        if (round(array_sum($maxima), 2) !== 100.0) {
            throw new RuntimeException(
                "Score settings for legacy score {$score->score_id} do not total 100."
            );
        }

        return $maxima;
    }

    private function result(float $total, bool $complete): array
    {
        if (! $complete) {
            return ['total_score' => round($total, 2), 'grade' => null, 'gpa_point' => null];
        }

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

        return ['total_score' => round($total, 2), 'grade' => $grade, 'gpa_point' => $gpa];
    }
};
