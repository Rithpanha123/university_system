<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The student form + validation treat these lookups as optional (blank option
 * "ជ្រើសរើស…" / `nullable` rules) but the imported schema had them NOT NULL,
 * which raised "null value in column study_shift_id violates not-null
 * constraint" when a student was saved without a study shift (or gender /
 * date of birth). Make the three columns nullable to match the form.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('university_students', function (Blueprint $table) {
            $table->integer('study_shift_id')->nullable()->change();
            $table->integer('gender_id')->nullable()->change();
            $table->date('date_of_birth')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Put the NOT NULL back only when no row depends on NULL values.
        $hasNulls = \Illuminate\Support\Facades\DB::table('university_students')
            ->whereNull('study_shift_id')
            ->orWhereNull('gender_id')
            ->orWhereNull('date_of_birth')
            ->exists();

        if ($hasNulls) {
            return;
        }

        Schema::table('university_students', function (Blueprint $table) {
            $table->integer('study_shift_id')->nullable(false)->change();
            $table->integer('gender_id')->nullable(false)->change();
            $table->date('date_of_birth')->nullable(false)->change();
        });
    }
};
