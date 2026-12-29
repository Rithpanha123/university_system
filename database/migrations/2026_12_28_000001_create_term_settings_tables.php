<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Academic years + term settings (semester 1 / semester 2 / full year) with
     * months, start date, end date and the price per program (major) or class.
     *
     * Invoices snapshot the term they were created for and keep their own
     * amounts (invoice_items.amount / unit_amount), so changing a term or a
     * price later never rewrites an invoice that was already issued.
     */
    public function up(): void
    {
        if (! Schema::hasTable('academic_years')) {
            Schema::create('academic_years', function (Blueprint $table) {
                $table->increments('year_id');
                $table->string('name', 50)->unique();
                $table->boolean('is_current')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('term_settings')) {
            Schema::create('term_settings', function (Blueprint $table) {
                $table->increments('term_id');
                $table->unsignedInteger('academic_year_id');
                // sem1 | sem2 | year
                $table->string('period', 10);
                $table->unsignedSmallInteger('months')->default(6);
                $table->date('start_date');
                $table->date('end_date');
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['academic_year_id', 'period'], 'term_settings_year_period_unique');
                $table->index('academic_year_id', 'term_settings_year_idx');
            });
        }

        if (! Schema::hasTable('term_prices')) {
            Schema::create('term_prices', function (Blueprint $table) {
                $table->increments('price_id');
                $table->unsignedInteger('term_id');
                // all (default) | major (program) | class
                $table->string('target_type', 10)->default('all');
                $table->unsignedInteger('target_id')->nullable();
                $table->decimal('amount', 12, 2)->default(0);
                $table->timestamps();

                $table->index(['term_id', 'target_type', 'target_id'], 'term_prices_lookup_idx');
            });
        }

        // Which term an invoice was issued for (immutable snapshot reference).
        if (! Schema::hasColumn('invoices', 'term_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->unsignedInteger('academic_year_id')->nullable();
                $table->unsignedInteger('term_id')->nullable();
                $table->string('period', 10)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('invoices', 'term_id')) {
            Schema::table('invoices', function (Blueprint $table) {
                $table->dropColumn(['academic_year_id', 'term_id', 'period']);
            });
        }

        Schema::dropIfExists('term_prices');
        Schema::dropIfExists('term_settings');
        Schema::dropIfExists('academic_years');
    }
};
