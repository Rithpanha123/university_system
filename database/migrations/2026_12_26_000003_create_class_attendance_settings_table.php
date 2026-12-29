<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_attendance_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('settings_id')->primary();
            $table->unsignedTinyInteger('max_sessions_per_day')->default(1);
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_attendance_settings');
    }
};
