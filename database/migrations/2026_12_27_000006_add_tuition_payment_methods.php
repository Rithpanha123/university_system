<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * payment_methods.payment_method_name is limited to 20 characters in the
     * existing schema, so the names below are kept short on purpose.
     */
    private const METHODS = ['Bakong KHQR', 'ABA PayWay'];

    public function up(): void
    {
        foreach (self::METHODS as $name) {
            $exists = DB::table('payment_methods')
                ->whereRaw('LOWER(payment_method_name) = ?', [mb_strtolower($name)])
                ->exists();

            if ($exists) {
                continue;
            }

            // The legacy table was seeded with explicit ids, so the serial
            // sequence can be behind the data — insert with an explicit id.
            $nextId = ((int) DB::table('payment_methods')->max('payment_method_id')) + 1;

            DB::table('payment_methods')->insert([
                'payment_method_id' => $nextId,
                'payment_method_name' => $name,
                'is_active' => true,
            ]);
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::statement("SELECT setval(pg_get_serial_sequence('payment_methods', 'payment_method_id'), (SELECT COALESCE(MAX(payment_method_id), 1) FROM payment_methods))");
        }
    }

    public function down(): void
    {
        DB::table('payment_methods')
            ->whereIn(DB::raw('LOWER(payment_method_name)'), array_map('mb_strtolower', self::METHODS))
            ->delete();
    }
};
