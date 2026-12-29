<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Invoice Designer templates (Admin → Invoice Designer).
 *
 * A template is a plain HTML/CSS document split in three editable sections
 * (header / body / footer) plus the paper setup. Invoices that were already
 * issued keep their own rows (invoices / invoice_items / payments): editing a
 * template never changes an existing invoice number or amount.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_templates', function (Blueprint $table) {
            $table->increments('template_id');
            $table->string('name', 100);

            $table->longText('header_html')->nullable();
            $table->longText('body_html')->nullable();
            $table->longText('footer_html')->nullable();

            $table->string('paper_size', 20)->default('A4');
            $table->decimal('custom_width_mm', 6, 1)->nullable();
            $table->decimal('custom_height_mm', 6, 1)->nullable();
            $table->string('orientation', 10)->default('portrait');

            $table->decimal('margin_top', 5, 1)->default(12);
            $table->decimal('margin_right', 5, 1)->default(12);
            $table->decimal('margin_bottom', 5, 1)->default(12);
            $table->decimal('margin_left', 5, 1)->default(12);

            // Extra per-template options (reserved for later stages: default
            // font family, QR size, page-number style ...).
            $table->json('options')->nullable();

            $table->boolean('is_default')->default(false);

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_templates');
    }
};
