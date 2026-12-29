<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceTemplate;
use App\Models\Payment;
use App\Models\TelegramMessage;
use App\Services\InvoiceDesigner\InvoiceMediaStore;
use App\Services\InvoiceDesigner\InvoiceTemplateService;
use App\Services\Tuition\ReceiptService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

class TuitionReceiptPdfTest extends TestCase
{
    use BuildsTuitionSchema;

    private array $fees;

    /** @var string[] */
    private array $generated = [];

    /** @var string[] */
    private array $mediaFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildTuitionSchema();
        $this->fees = $this->createStudentWithFees();

        config([
            'tuition.receipt.disk_path' => 'testing/receipts',
            'tuition.receipt.organization' => 'Bour Kry University',
            'tuition.receipt.organization_kh' => 'សាកលវិទ្យាល័យ ប៊ួរគ្រី',
            'tuition.receipt.address' => 'Phnom Penh, Cambodia',
            'tuition.receipt.footer' => 'Thank you for your payment.',
        ]);

        // Invoice Designer: table + the 3 built-in visual templates.
        $migration = require database_path('migrations/2026_12_28_000005_create_invoice_templates_table.php');
        $migration->up();
        $this->app->make(InvoiceTemplateService::class)->ensureSeeded();
    }

    protected function tearDown(): void
    {
        foreach ($this->generated as $path) {
            File::delete($path);
        }

        foreach ($this->mediaFiles as $fileId) {
            $this->app->make(InvoiceMediaStore::class)->delete($fileId);
        }

        parent::tearDown();
    }

    private function paidPayment(string $receiptNumber = 'RCPT-20261227-9001'): Payment
    {
        $invoice = Invoice::query()->create([
            'invoice_number' => 'INV-20261227-9001',
            'student_id' => $this->fees['student']->student_id,
            'fee_type_id' => $this->fees['tuition']->fee_type_id,
            'total_amount' => 510.00,
            'discount_amount' => 0,
            'net_amount' => 510.00,
            'due_date' => now()->toDateString(),
            'status_id' => 3,
            'created_at' => now(),
        ]);

        $invoice->items()->create([
            'fee_type_id' => $this->fees['tuition']->fee_type_id,
            'description' => 'ថ្លៃសិក្សា ឆមាសទី១',
            'quantity' => 1,
            'unit_amount' => 500.00,
            'amount' => 500.00,
            'amount_usd' => 500.00,
            'created_at' => now(),
        ]);

        return Payment::query()->create([
            'receipt_number' => $receiptNumber,
            'invoice_id' => $invoice->invoice_id,
            'student_id' => $this->fees['student']->student_id,
            'paid_amount' => 510.00,
            'payment_date' => now(),
            'payment_method_id' => 1,
            'money_type_id' => 1,
            'bank_transaction_ref' => 'CASH-1',
            'remarks' => 'Tuition Cash CASH-1',
            'created_at' => now(),
        ]);
    }

    private function service(): ReceiptService
    {
        return $this->app->make(ReceiptService::class);
    }

    private function updateDefaultTemplate(callable $mutate): InvoiceTemplate
    {
        $service = $this->app->make(InvoiceTemplateService::class);
        $template = $service->defaultTemplate();
        $layout = $template->layout();
        $mutate($layout);

        return $service->update($template, [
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

    /**
     * @return array{0: float, 1: float} [width mm, height mm]
     */
    private function mediaBox(string $pdf): array
    {
        preg_match('#/MediaBox\s*\[\s*0\s+0\s+([0-9.]+)\s+([0-9.]+)\s*\]#', $pdf, $match);

        return [
            ((float) ($match[1] ?? 0)) / 72 * 25.4,
            ((float) ($match[2] ?? 0)) / 72 * 25.4,
        ];
    }

    public function test_pdf_is_built_from_the_invoice_designer_template(): void
    {
        $media = $this->app->make(InvoiceMediaStore::class);
        $logo = $media->store(UploadedFile::fake()->image('logo.png', 90, 90));
        $this->mediaFiles[] = $logo['file'];

        $this->updateDefaultTemplate(function (array &$layout) use ($logo) {
            $layout['uploads']['logo'] = $logo['file'];
            $layout['fields']['school_name'] = 'Design School';
        });

        $payment = $this->paidPayment();

        $path = $this->service()->generatePdf($payment, 'a5');
        $this->generated[] = $path;

        $pdf = (string) file_get_contents($path);

        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(1, preg_match_all('#/Type\s*/Page\b#', $pdf));

        // A4 from the default template (CSS @page honoured by headless Chrome).
        [$widthMm, $heightMm] = $this->mediaBox($pdf);
        $this->assertEqualsWithDelta(210, $widthMm, 2.5);
        $this->assertEqualsWithDelta(297, $heightMm, 2.5);

        // Khmer font + uploaded logo are embedded in the PDF.
        $this->assertMatchesRegularExpression('~Kh[- ]?Battambang~', $pdf);
        $this->assertMatchesRegularExpression('#/FontFile[23]?#', $pdf);
        $this->assertMatchesRegularExpression('#/Subtype\s*/Image#', $pdf);

        $payment->refresh();
        $this->assertSame('testing/receipts/RCPT-20261227-9001.pdf', $payment->receipt_pdf_path);

        // The receipt HTML is the template document and carries the receipt data.
        $html = $this->service()->html($payment->fresh(), 'a5');
        $this->assertStringContainsString('Design School', $html);
        $this->assertStringContainsString('RCPT-20261227-9001', $html);
        $this->assertStringContainsString('INV-20261227-9001', $html);
        $this->assertStringContainsString('@page {', $html);
    }

    public function test_80mm_roll_uses_the_thermal_template_and_never_replaces_the_a5_file(): void
    {
        $payment = $this->paidPayment('RCPT-20261227-9002');
        $service = $this->service();

        $a5 = $service->generatePdf($payment, 'a5');
        $roll = $service->generatePdf($payment, '80mm');
        $this->generated[] = $a5;
        $this->generated[] = $roll;

        $this->assertSame('testing/receipts/RCPT-20261227-9002.pdf', $payment->fresh()->receipt_pdf_path);
        $this->assertSame($a5, $service->pdfAbsolutePath($payment->fresh()));
        $this->assertFileExists($roll);

        $rollPdf = (string) file_get_contents($roll);
        [$widthMm] = $this->mediaBox($rollPdf);
        $this->assertEqualsWithDelta(80, $widthMm, 2.5);
    }

    public function test_receipt_can_be_resent_to_the_staff_telegram_groups(): void
    {
        $cashier = $this->createCashierUser();

        config([
            'tuition.telegram.enabled' => true,
            'tuition.telegram.bot_token' => '123:TEST-TOKEN',
            'tuition.telegram.cashier_chat_id' => '-100111',
            'tuition.telegram.admin_chat_id' => '-100222',
        ]);

        Http::fake([
            'https://api.telegram.org/bot123:TEST-TOKEN/sendDocument' => Http::response(['ok' => true, 'result' => ['message_id' => 501]], 200),
        ]);

        $payment = $this->paidPayment('RCPT-20261227-9004');
        $this->generated[] = storage_path('app/private/testing/receipts/RCPT-20261227-9004.pdf');

        $response = $this->actingAs($cashier)->postJson(
            route('tuition.receipt.telegram', ['payment' => $payment->payment_id, 'staff' => 1])
        );

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('result.staff.sent', 2);

        $messages = TelegramMessage::query()->where('type', TelegramMessage::TYPE_STAFF_RECEIPT)->get();

        $this->assertCount(2, $messages);
        $this->assertEqualsCanonicalizing(
            ['-100111', '-100222'],
            $messages->pluck('chat_id')->map(fn ($id) => (string) $id)->all()
        );
        $this->assertTrue($messages->every(fn ($message) => $message->status === 'sent'));

        // The PDF that was sent is the designer template document.
        $sentPdf = (string) file_get_contents(storage_path('app/private/testing/receipts/RCPT-20261227-9004.pdf'));
        $this->assertStringStartsWith('%PDF', $sentPdf);
    }

    public function test_receipt_rendered_by_an_older_template_is_regenerated(): void
    {
        $payment = $this->paidPayment('RCPT-20261227-9003');
        $service = $this->service();

        $path = $service->generatePdf($payment, 'a5');
        $this->generated[] = $path;

        $this->assertSame($path, $service->pdfAbsolutePath($payment->fresh()));

        // Simulate a PDF produced before the template was last edited.
        touch($path, time() - 86400 * 30);

        $this->assertNull($service->pdfAbsolutePath($payment->fresh()));

        // Editing the designer template also invalidates the cached PDF.
        $this->updateDefaultTemplate(function (array &$layout) {
            $layout['fields']['school_name'] = 'Edited School';
        });

        $fresh = $service->generatePdf($payment->fresh(), 'a5');
        $this->generated[] = $fresh;
        $this->assertSame($fresh, $service->pdfAbsolutePath($payment->fresh()));
    }
}
