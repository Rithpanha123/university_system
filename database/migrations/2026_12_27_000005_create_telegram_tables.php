<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_link_codes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('code', 64)->unique();
            $table->integer('student_id');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index('student_id', 'telegram_link_codes_student_idx');
            $table->foreign('student_id')
                ->references('student_id')->on('university_students')
                ->cascadeOnDelete();
        });

        Schema::create('telegram_chat_links', function (Blueprint $table) {
            $table->increments('id');
            $table->bigInteger('chat_id')->unique();
            $table->integer('student_id')->nullable();
            $table->string('display_name', 200)->nullable();
            $table->string('username', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->timestamp('linked_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index('student_id', 'telegram_chat_links_student_idx');
            $table->foreign('student_id')
                ->references('student_id')->on('university_students')
                ->nullOnDelete();
        });

        Schema::create('telegram_messages', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('invoice_id')->nullable();
            $table->integer('payment_id')->nullable();
            $table->bigInteger('chat_id')->nullable();
            $table->string('type', 30);
            $table->bigInteger('telegram_message_id')->nullable();
            $table->string('status', 20)->default('sent');
            $table->text('error')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index('invoice_id', 'telegram_messages_invoice_idx');
            $table->index('payment_id', 'telegram_messages_payment_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_messages');
        Schema::dropIfExists('telegram_chat_links');
        Schema::dropIfExists('telegram_link_codes');
    }
};
