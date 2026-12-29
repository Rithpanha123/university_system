<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The tuition module only charges the semester plans: ឆមាសទី១ (SEM1),
     * ឆមាសទី២ (SEM2) and ១ ឆ្នាំ (YEAR) — priced per class / program in
     * Admin → ឆ្នាំសិក្សា និងថ្លៃសិក្សា (term_prices).
     *
     * Legacy fee types (Examination, Laboratory, Library, Other, Registration,
     * Tuition Fee, IDCARD …) are removed from the pickers:
     *   - unused ones are deleted;
     *   - ones still referenced by an old invoice / invoice item / tuition rate
     *     are only deactivated (is_active = 0) so invoice history stays intact.
     */
    private const KEEP_CODES = ['SEM1', 'SEM2', 'YEAR'];

    public function up(): void
    {
        if (! Schema::hasTable('fee_types')) {
            return;
        }

        $keep = array_map('strtoupper', self::KEEP_CODES);

        // The three semester plans stay (or become) selectable.
        DB::table('fee_types')
            ->whereIn('fee_type_code', $keep)
            ->update(['is_active' => true]);

        $legacy = DB::table('fee_types')
            ->get(['fee_type_id', 'fee_type_code'])
            ->filter(fn ($row) => ! in_array(strtoupper((string) $row->fee_type_code), $keep, true));

        foreach ($legacy as $feeType) {
            $id = (int) $feeType->fee_type_id;

            if ($this->isReferenced($id)) {
                DB::table('fee_types')->where('fee_type_id', $id)->update(['is_active' => false]);

                continue;
            }

            DB::table('fee_types')->where('fee_type_id', $id)->delete();
        }
    }

    public function down(): void
    {
        // Deactivated rows become selectable again; rows that were deleted
        // (unused legacy fees) are not restored.
        if (Schema::hasTable('fee_types')) {
            DB::table('fee_types')->update(['is_active' => true]);
        }
    }

    /**
     * True when an old invoice / invoice item / tuition rate still points at
     * this fee type (those foreign keys must never be broken).
     */
    private function isReferenced(int $feeTypeId): bool
    {
        foreach ([
            ['invoices', 'fee_type_id'],
            ['invoice_items', 'fee_type_id'],
            ['tuition_rates', 'fee_type_id'],
        ] as [$table, $column]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            if (DB::table($table)->where($column, $feeTypeId)->exists()) {
                return true;
            }
        }

        return false;
    }
};
