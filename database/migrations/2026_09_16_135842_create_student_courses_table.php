<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('student_courses', function (Blueprint $table) {
            $table->id('enrollment_id');
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('class_id')->nullable();
            $table->unsignedBigInteger('semester_id')->nullable();
            $table->timestamp('enrollment_date')->useCurrent();
            $table->string('status', 20)->default('Enrolled');

            $table->foreign('student_id')
                ->references('student_id')
                ->on('university_students')
                ->cascadeOnDelete();
            $table->foreign('course_id')
                ->references('course_id')
                ->on('courses')
                ->cascadeOnDelete();
            $table->foreign('class_id')
                ->references('class_id')
                ->on('classes')
                ->nullOnDelete();
            $table->foreign('semester_id')
                ->references('semester_id')
                ->on('semesters')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_courses');
    }
};
