<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->increments('item_id');
            $table->integer('invoice_id');
            $table->integer('fee_type_id');
            $table->integer('source_invoice_id')->nullable();
            $table->string('description', 200);
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_amount', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->decimal('amount_usd', 12, 2)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('invoice_id', 'invoice_items_invoice_id_idx');
            $table->index('fee_type_id', 'invoice_items_fee_type_id_idx');
            $table->foreign('invoice_id')
                ->references('invoice_id')->on('invoices')
                ->cascadeOnDelete();
            $table->foreign('fee_type_id')
                ->references('fee_type_id')->on('fee_types')
                ->restrictOnDelete();
            $table->foreign('source_invoice_id')
                ->references('invoice_id')->on('invoices')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
