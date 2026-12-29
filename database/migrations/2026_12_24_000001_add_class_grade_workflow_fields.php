<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->unsignedInteger('study_shift_id')->nullable();
            $table->foreign('study_shift_id')
                ->references('shift_id')
                ->on('study_shifts')
                ->nullOnDelete();
        });

        Schema::table('student_scores', function (Blueprint $table) {
            $table->unsignedInteger('class_id')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->index(['class_id', 'course_id', 'semester_id'], 'student_scores_class_course_semester_index');
            $table->foreign('class_id')
                ->references('class_id')
                ->on('classes')
                ->nullOnDelete();
        });

        Schema::create('class_course_score_settings', function (Blueprint $table) {
            $table->bigIncrements('setting_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('course_id');
            $table->unsignedInteger('semester_id');
            $table->decimal('attendance_weight', 5, 2)->default(15);
            $table->decimal('assignment_weight', 5, 2)->default(20);
            $table->decimal('midterm_weight', 5, 2)->default(20);
            $table->decimal('final_weight', 5, 2)->default(45);
            $table->timestamps();

            $table->unique(
                ['class_id', 'course_id', 'semester_id'],
                'class_course_score_settings_offering_unique'
            );
            $table->foreign('class_id')->references('class_id')->on('classes')->cascadeOnDelete();
            $table->foreign('course_id')->references('course_id')->on('courses')->cascadeOnDelete();
            $table->foreign('semester_id')->references('semester_id')->on('semesters')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_course_score_settings');

        Schema::table('student_scores', function (Blueprint $table) {
            $table->dropForeign(['class_id']);
            $table->dropIndex('student_scores_class_course_semester_index');
            $table->dropColumn(['class_id', 'submitted_at']);
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->dropForeign(['study_shift_id']);
            $table->dropColumn('study_shift_id');
        });
    }
};
