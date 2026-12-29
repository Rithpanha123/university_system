<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_course_score_settings', function (Blueprint $table) {
            $table->decimal('attendance_weight', 5, 2)->default(15)->change();
            $table->decimal('assignment_weight', 5, 2)->default(20)->change();
            $table->decimal('midterm_weight', 5, 2)->default(20)->change();
            $table->decimal('final_weight', 5, 2)->default(45)->change();
        });
    }

    public function down(): void
    {
        Schema::table('class_course_score_settings', function (Blueprint $table) {
            $table->decimal('attendance_weight', 5, 2)->default(10)->change();
            $table->decimal('assignment_weight', 5, 2)->default(20)->change();
            $table->decimal('midterm_weight', 5, 2)->default(20)->change();
            $table->decimal('final_weight', 5, 2)->default(50)->change();
        });
    }
};
