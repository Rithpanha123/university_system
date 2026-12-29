<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fee types used by the student self-service portal: semester 1 / semester 2
     * / 1 year tuition plans plus add-ons (student card fee, other fee).
     * fee_types.fee_type_code is unique, so existing rows (e.g. OTHER) are kept.
     */
    public function up(): void
    {
        $inserted = 0;

        foreach ((array) config('tuition.fee_plans', []) as $code => $plan) {
            $exists = DB::table('fee_types')
                ->whereRaw('LOWER(fee_type_code) = ?', [mb_strtolower($code)])
                ->exists();

            if ($exists) {
                continue;
            }

            // The legacy table was seeded with explicit ids, so the serial
            // sequence can be behind the data — insert with an explicit id.
            $nextId = ((int) DB::table('fee_types')->max('fee_type_id')) + 1;

            // fee_types.fee_type_code is limited to 20 characters.
            DB::table('fee_types')->insert([
                'fee_type_id' => $nextId,
                'fee_type_code' => mb_substr($code, 0, 20),
                'fee_type_name' => mb_substr((string) ($plan['label'] ?? $code), 0, 100),
                'default_amount' => round((float) ($plan['default_amount'] ?? 0), 2),
                'description' => ($plan['group'] ?? 'plan') === 'addon'
                    ? 'Add-on fee selectable in the student payment portal'
                    : 'Tuition plan selectable in the student payment portal',
                'is_active' => true,
            ]);

            $inserted++;
        }

        if ($inserted > 0 && DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('fee_types', 'fee_type_id'), (SELECT COALESCE(MAX(fee_type_id), 1) FROM fee_types))");
        }

        if (! Schema::hasColumn('invoices', 'reminded_at')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->timestamp('reminded_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoices', 'reminded_at')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn('reminded_at');
            });
        }

        DB::table('fee_types')
            ->whereIn(DB::raw('LOWER(fee_type_code)'), array_map('mb_strtolower', array_keys((array) config('tuition.fee_plans', []))))
            ->whereIn('fee_type_code', ['SEM1', 'SEM2', 'YEAR', 'IDCARD'])
            ->delete();
    }
};
