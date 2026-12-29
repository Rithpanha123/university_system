<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tuition plan amounts are set by the Admin in Payment Settings — there are
     * no defaults. Migration 000008 inserted the old env defaults (300/300/600/5);
     * this clears them so the admin enters the school's real prices.
     *
     * Only fee types that were created by 000008 (identified by their description)
     * are cleared; OTHER is a legacy fee type and keeps its existing amount.
     */
    private const CODES = ['SEM1', 'SEM2', 'YEAR', 'IDCARD'];

    private const DESCRIPTIONS = [
        'Tuition plan selectable in the student payment portal',
        'Add-on fee selectable in the student payment portal',
    ];

    public function up(): void
    {
        DB::table('fee_types')
            ->whereIn('fee_type_code', self::CODES)
            ->whereIn('description', self::DESCRIPTIONS)
            ->where('default_amount', '>', 0)
            ->update(['default_amount' => 0]);
    }

    public function down(): void
    {
        // Nothing to restore: the old defaults were placeholders only.
    }
};
