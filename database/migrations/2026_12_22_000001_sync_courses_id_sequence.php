<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("
            SELECT setval(
                pg_get_serial_sequence('courses', 'course_id'),
                COALESCE(MAX(course_id), 1),
                MAX(course_id) IS NOT NULL
            )
            FROM courses
        ");
    }

};
