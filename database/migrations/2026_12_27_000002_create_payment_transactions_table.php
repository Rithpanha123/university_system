<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->increments('transaction_id');
            $table->integer('invoice_id');
            $table->string('gateway', 20);
            $table->string('tran_id', 40)->nullable()->unique();
            $table->string('md5', 64)->nullable()->unique();
            $table->text('qr_payload')->nullable();
            $table->string('qr_image_path', 255)->nullable();
            $table->string('deep_link', 500)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('currency_code', 3)->default('USD');
            $table->string('status', 20)->default('pending');
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->string('gateway_ref', 120)->nullable();
            $table->text('gateway_response')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['invoice_id', 'status'], 'payment_transactions_invoice_status_idx');
            $table->index(['status', 'expires_at'], 'payment_transactions_status_expires_idx');
            $table->foreign('invoice_id')
                ->references('invoice_id')->on('invoices')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
    }
};
