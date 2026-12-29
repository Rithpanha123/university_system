<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_attendance_sessions', function (Blueprint $table) {
            $table->bigIncrements('attendance_session_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('course_id');
            $table->unsignedBigInteger('semester_id');
            $table->dateTime('session_at');
            $table->unsignedSmallInteger('late_after_minutes')->default(15);
            $table->string('status', 20)->default('open');
            $table->unsignedBigInteger('opened_by');
            $table->unsignedBigInteger('closed_by')->nullable();
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(
                ['class_id', 'course_id', 'semester_id', 'session_at'],
                'class_attendance_offering_session_index'
            );
            $table->index(['status', 'session_at'], 'class_attendance_status_session_index');
        });

        Schema::create('class_attendance_records', function (Blueprint $table) {
            $table->bigIncrements('attendance_record_id');
            $table->unsignedBigInteger('attendance_session_id');
            $table->unsignedBigInteger('student_id');
            $table->string('status', 20)->default('Absent');
            $table->text('remarks')->nullable();
            $table->timestamp('scanned_at')->nullable();
            $table->unsignedBigInteger('marked_by')->nullable();
            $table->timestamp('marked_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['attendance_session_id', 'student_id'],
                'class_attendance_session_student_unique'
            );
            $table->foreign('attendance_session_id')
                ->references('attendance_session_id')
                ->on('class_attendance_sessions')
                ->cascadeOnDelete();
        });

        Schema::create('class_attendance_audits', function (Blueprint $table) {
            $table->bigIncrements('attendance_audit_id');
            $table->unsignedBigInteger('attendance_record_id');
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20);
            $table->text('old_remarks')->nullable();
            $table->text('new_remarks')->nullable();
            $table->unsignedBigInteger('changed_by');
            $table->timestamp('changed_at')->useCurrent();

            $table->index(['attendance_record_id', 'changed_at'], 'class_attendance_audit_record_index');
            $table->foreign('attendance_record_id')
                ->references('attendance_record_id')
                ->on('class_attendance_records')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_attendance_audits');
        Schema::dropIfExists('class_attendance_records');
        Schema::dropIfExists('class_attendance_sessions');
    }
};
