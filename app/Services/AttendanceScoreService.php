<?php

namespace App\Services;

use App\Models\ClassAttendanceSession;
use App\Models\StudentScore;
use Illuminate\Support\Facades\DB;

class AttendanceScoreService
{
    public function __construct(private StudentScoreCalculator $scoreCalculator)
    {
    }

    public function scoresForStudents(
        int $classId,
        int $courseId,
        int $semesterId,
        array $studentIds,
        float $maximum
    ): array {
        $studentIds = array_values(array_unique(array_map('intval', $studentIds)));
        if ($studentIds === []) {
            return [];
        }

        $pointsByStudent = DB::table('class_attendance_records as records')
            ->join(
                'class_attendance_sessions as sessions',
                'sessions.attendance_session_id',
                '=',
                'records.attendance_session_id'
            )
            ->where('sessions.class_id', $classId)
            ->where('sessions.course_id', $courseId)
            ->where('sessions.semester_id', $semesterId)
            ->whereIn('records.student_id', $studentIds)
            ->select('records.student_id')
            ->selectRaw(
                "SUM(CASE WHEN records.status = 'Present' THEN 1.0 "
                . "WHEN records.status IN ('Late', 'Excused') THEN 0.5 ELSE 0.0 END) AS points"
            )
            ->groupBy('records.student_id')
            ->pluck('points', 'records.student_id');

        return collect($studentIds)->mapWithKeys(fn (int $studentId) => [
            $studentId => min(round((float) ($pointsByStudent[$studentId] ?? 0), 2), $maximum),
        ])->all();
    }

    public function syncForSession(ClassAttendanceSession $session, array $studentIds): void
    {
        $this->syncForOffering(
            (int) $session->class_id,
            (int) $session->course_id,
            (int) $session->semester_id,
            $studentIds
        );
    }

    public function syncForOffering(
        int $classId,
        int $courseId,
        int $semesterId,
        array $studentIds
    ): void {
        $studentIds = array_values(array_unique(array_map('intval', $studentIds)));
        if ($studentIds === []) {
            return;
        }

        DB::transaction(function () use ($classId, $courseId, $semesterId, $studentIds) {
            $maximum = (float) (DB::table('class_course_score_settings')
                ->where('class_id', $classId)
                ->where('course_id', $courseId)
                ->where('semester_id', $semesterId)
                ->value('attendance_weight') ?? 15);
            $pointsByStudent = $this->scoresForStudents(
                $classId,
                $courseId,
                $semesterId,
                $studentIds,
                $maximum
            );
            $existingScores = StudentScore::query()
                ->where('course_id', $courseId)
                ->where('semester_id', $semesterId)
                ->whereIn('student_id', $studentIds)
                ->where(fn ($query) => $query->where('class_id', $classId)->orWhereNull('class_id'))
                ->lockForUpdate()
                ->get()
                ->groupBy('student_id');

            foreach ($studentIds as $studentId) {
                $studentScores = $existingScores->get($studentId, collect());
                $score = $studentScores->first(
                    fn (StudentScore $item) => (int) $item->class_id === $classId
                ) ?? $studentScores->first(fn (StudentScore $item) => $item->class_id === null);

                if (! $score || $score->submitted_at !== null) {
                    continue;
                }

                $attendanceScore = $pointsByStudent[$studentId] ?? 0;
                $score->update(array_merge(
                    [
                        'attendance_score' => $attendanceScore,
                        'updated_at' => now(),
                    ],
                    $this->scoreCalculator->calculate([
                        'attendance_score' => $attendanceScore,
                        'assignment_score' => $score->assignment_score,
                        'midterm_score' => $score->midterm_score,
                        'final_score' => $score->final_score,
                    ])
                ));
            }
        });
    }
}
