<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_attendance_device_claims', function (Blueprint $table) {
            $table->bigIncrements('device_claim_id');
            $table->unsignedBigInteger('attendance_session_id');
            $table->unsignedBigInteger('student_id');
            $table->char('device_key_hash', 64);
            $table->timestamp('first_seen_at')->useCurrent();

            $table->unique(
                ['attendance_session_id', 'student_id'],
                'class_attendance_device_session_student_unique'
            );
            $table->unique(
                ['attendance_session_id', 'device_key_hash'],
                'class_attendance_device_session_hash_unique'
            );
            $table->foreign('attendance_session_id')
                ->references('attendance_session_id')
                ->on('class_attendance_sessions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_attendance_device_claims');
    }
};
