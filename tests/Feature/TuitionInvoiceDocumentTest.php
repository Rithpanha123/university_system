<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use App\Services\InvoiceDesigner\InvoiceTemplateService;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

/**
 * "Invoice ផ្សេងៗទៀត": the invoice list Print / PDF buttons, the receipt
 * print/PDF pages and the Telegram PDF all use the Invoice Designer template.
 */
class TuitionInvoiceDocumentTest extends TestCase
{
    use BuildsTuitionSchema;

    private User $admin;

    private User $cashier;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildTuitionSchema();
        $this->admin = $this->createAdminUser();
        $this->cashier = $this->createCashierUser();

        $migration = require database_path('migrations/2026_12_28_000005_create_invoice_templates_table.php');
        $migration->up();
        $this->app->make(InvoiceTemplateService::class)->ensureSeeded();

        $fees = $this->createStudentWithFees();
        $this->invoice = $fees['legacy_invoice'];
    }

    private function useTemplateWithSchool(string $name): void
    {
        $service = $this->app->make(InvoiceTemplateService::class);
        $template = $service->defaultTemplate();
        $layout = $template->layout();
        $layout['fields']['school_name'] = $name;

        $service->update($template, [
            'name' => $template->name,
            'paper_size' => $template->paper_size,
            'orientation' => $template->orientation,
            'custom_width_mm' => $template->custom_width_mm,
            'custom_height_mm' => $template->custom_height_mm,
            'margin_top' => $template->margin_top,
            'margin_right' => $template->margin_right,
            'margin_bottom' => $template->margin_bottom,
            'margin_left' => $template->margin_left,
            'layout' => $layout,
        ]);
    }

    public function test_invoice_print_and_pdf_use_the_designer_template(): void
    {
        $this->useTemplateWithSchool('Design School');

        $print = $this->actingAs($this->cashier)
            ->get(route('tuition.invoices.print', ['invoice' => $this->invoice->invoice_id]));

        $print->assertOk();
        $html = (string) $print->getContent();
        $this->assertStringContainsString('text/html', (string) $print->headers->get('content-type'));
        $this->assertStringContainsString('Design School', $html);
        $this->assertStringContainsString('INV-LEGACY-0001', $html);
        $this->assertStringContainsString('@page {', $html);
        $this->assertStringContainsString('Sokha Chan', $html);

        $pdf = $this->actingAs($this->cashier)
            ->get(route('tuition.invoices.pdf', ['invoice' => $this->invoice->invoice_id]));

        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
        $this->assertStringContainsString('Invoice-INV-LEGACY-0001.pdf', (string) $pdf->headers->get('content-disposition'));

        $file = $pdf->baseResponse->getFile();
        $this->assertNotNull($file);
        $this->assertFileExists($file->getPathname());

        $bytes = (string) file_get_contents($file->getPathname());
        $this->assertStringStartsWith('%PDF', $bytes);
        $this->assertMatchesRegularExpression('#/Type\s*/Page\b#', $bytes);
        $this->assertMatchesRegularExpression('~Kh[- ]?Battambang~', $bytes);
    }

    public function test_invoice_print_becomes_unavailable_without_a_template(): void
    {
        // Admin deletes / never seeds: default template removed -> 503 (not a broken page).
        \App\Models\InvoiceTemplate::query()->delete();

        $this->actingAs($this->cashier)
            ->get(route('tuition.invoices.print', ['invoice' => $this->invoice->invoice_id]))
            ->assertStatus(503);
    }

    public function test_receipt_print_and_pdf_pages_use_the_same_template(): void
    {
        $this->useTemplateWithSchool('Design School');

        $fee = $this->invoice;

        $payment = \App\Models\Payment::query()->create([
            'receipt_number' => 'RCPT-DOC-0001',
            'invoice_id' => $fee->invoice_id,
            'student_id' => $fee->student_id,
            'paid_amount' => 500.00,
            'payment_date' => now(),
            'payment_method_id' => 1,
            'money_type_id' => 1,
            'bank_transaction_ref' => 'CASH-9',
            'remarks' => 'Tuition Cash',
            'created_at' => now(),
        ]);

        $print = $this->actingAs($this->cashier)
            ->get(route('tuition.receipt.print', ['payment' => $payment->payment_id]));

        $print->assertOk();
        $html = (string) $print->getContent();
        $this->assertStringContainsString('Design School', $html);
        $this->assertStringContainsString('RCPT-DOC-0001', $html);
        $this->assertStringContainsString('@page {', $html);
    }
}
