<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->string('currency_code', 3)->default('USD');
            $table->decimal('exchange_rate', 14, 2)->nullable();
            $table->string('payment_method', 20)->default('cash');
            $table->decimal('net_amount_usd', 12, 2)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->index(['student_id', 'status_id'], 'invoices_student_status_idx');
            $table->index(['status_id', 'expires_at'], 'invoices_status_expires_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedInteger('transaction_id')->nullable();
            $table->string('receipt_pdf_path', 255)->nullable();
            $table->timestamp('receipt_sent_at')->nullable();

            $table->index('transaction_id', 'payments_transaction_id_idx');
            $table->foreign('transaction_id')
                ->references('transaction_id')->on('payment_transactions')
                ->nullOnDelete();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->text('details')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['transaction_id']);
            $table->dropIndex('payments_transaction_id_idx');
            $table->dropColumn(['transaction_id', 'receipt_pdf_path', 'receipt_sent_at']);
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->dropIndex('invoices_student_status_idx');
            $table->dropIndex('invoices_status_expires_idx');
            $table->dropColumn([
                'currency_code',
                'exchange_rate',
                'payment_method',
                'net_amount_usd',
                'expires_at',
                'paid_at',
                'notes',
                'cancel_reason',
                'updated_at',
                'updated_by',
            ]);
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn('details');
        });
    }
};
