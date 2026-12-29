<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ReportTemplate;
use App\Models\User;
use App\Services\ReportDesigner\ReportTemplateService;
use App\Services\Reports\PaymentReportExcel;
use App\Services\Reports\PaymentReportService;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

class ReportDesignerTest extends TestCase
{
    use BuildsTuitionSchema;

    private User $admin;

    private User $cashier;

    private array $fees;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildTuitionSchema();
        $this->admin = $this->createAdminUser();
        $this->cashier = $this->createCashierUser();
        $this->fees = $this->createStudentWithFees();

        // The real migration: the shared tuition test schema does not include it.
        $migration = require database_path('migrations/2026_12_29_000001_create_report_templates_table.php');
        $migration->up();
    }

    private function createTeacherUser(): User
    {
        $roleId = DB::table('roles')->insertGetId(['role_name' => 'Teacher', 'role_code' => 'TEACHER']);

        $userId = DB::table('users')->insertGetId([
            'username' => 'teacher1',
            'password_hash' => 'secret',
            'email' => 'teacher@example.test',
            'role_id' => $roleId,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::with('role')->findOrFail($userId);
    }

    private function pay(array $overrides = []): Payment
    {
        static $seq = 0;
        $seq++;

        return Payment::query()->create(array_merge([
            'receipt_number' => 'RCPT-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'invoice_id' => $this->fees['legacy_invoice']->invoice_id,
            'student_id' => $this->fees['student']->student_id,
            'paid_amount' => 100.00,
            'payment_date' => now(),
            'payment_method_id' => 1,
            'money_type_id' => 1,
            'created_at' => now(),
        ], $overrides));
    }

    private function payload(array $layout = [], string $name = 'Test report'): array
    {
        return [
            'name' => $name,
            'paper_size' => 'A4',
            'orientation' => 'landscape',
            'margin_top' => 10,
            'margin_right' => 10,
            'margin_bottom' => 10,
            'margin_left' => 10,
            'layout' => $layout,
        ];
    }

    private function zipEntry(string $path, string $entry): string
    {
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path) === true, 'Cannot open the generated xlsx file.');
        $content = $zip->getFromName($entry);
        $zip->close();

        $this->assertIsString($content, 'Missing zip entry: '.$entry);

        return (string) $content;
    }

    public function test_the_designer_is_admin_only_and_seeds_three_presets(): void
    {
        $this->actingAs($this->cashier)
            ->get(route('admin.report-designer.index'))
            ->assertStatus(403);

        $this->actingAs($this->admin)
            ->get(route('admin.report-designer.index'))
            ->assertOk()
            ->assertSee('Report Designer');

        $this->assertSame(3, ReportTemplate::query()->count());
        $this->assertSame(1, ReportTemplate::query()->where('is_default', true)->count());

        // The presets are structured layouts (blocks + columns), not HTML.
        $layout = ReportTemplate::query()->firstOrFail()->layout();
        $this->assertArrayHasKey('sections', $layout);
        $this->assertArrayHasKey('columns', $layout);
        $this->assertNotEmpty($layout['columns']['transactions']);
        $this->assertNotEmpty($layout['sections']['header']['blocks']);
    }

    public function test_edit_page_renders_the_box_button_editor_without_html_source(): void
    {
        $this->actingAs($this->admin)->get(route('admin.report-designer.index'));
        $template = ReportTemplate::query()->firstOrFail();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.report-designer.edit', ['template' => $template->report_template_id]));

        $response->assertOk()
            ->assertSee('ReportDesignerConfig', false)
            ->assertSee('report-designer.js', false)
            ->assertSee('data-columns="transactions"', false)
            ->assertSee('data-blocks="header"', false)
            ->assertSee('data-field="prepared_by"', false)
            ->assertSee('rpdSave', false)
            ->assertSee('rpdUndo', false)
            ->assertSee('rpdRedo', false)
            ->assertSee('rpdReset', false)
            // Khmer labels must stay proper UTF-8.
            ->assertSee('ព័ត៌មានសាលា')
            ->assertSee('ជួរឈរ — ប្រតិបត្តិការ');

        // No raw HTML editor / source code box is exposed to Admin.
        $response->assertDontSee('Source Code');
        $response->assertDontSee('rpdHtmlSource', false);
    }

    public function test_saving_normalises_and_sanitizes_the_layout(): void
    {
        $this->actingAs($this->admin)->get(route('admin.report-designer.index'));
        $template = ReportTemplate::query()->firstOrFail();
        $layout = $template->layout();

        // Columns: reorder, rename and try an unknown key + a huge width.
        $transactions = array_values(array_filter($layout['columns']['transactions'], fn ($c) => $c['key'] !== 'amount'));
        array_unshift($transactions, ['key' => 'evil_column', 'label' => '<b>x</b>', 'enabled' => true, 'width' => 10]);
        array_unshift($transactions, ['key' => 'amount', 'label' => 'ទឹកប្រាក់សរុប', 'enabled' => true, 'width' => 999, 'align' => 'right', 'bold' => true]);

        $headerBlocks = $layout['sections']['header']['blocks'];
        $headerBlocks[] = ['id' => 'evil_block', 'type' => 'script', 'enabled' => true];
        $headerBlocks[] = ['id' => 'evil_bound', 'type' => 'bound', 'key' => 'invoice_no', 'enabled' => true];

        $bodyBlocks = $layout['sections']['body']['blocks'];
        $bodyBlocks[] = ['id' => 'blk_bad', 'type' => 'bound', 'key' => 'school_name', 'enabled' => true];

        $response = $this->actingAs($this->admin)->putJson(
            route('admin.report-designer.update', ['template' => $template->report_template_id]),
            $this->payload([
                'theme' => ['font' => 'nope', 'font_size' => 99, 'text_color' => 'red;background:url(x)', 'accent_color' => '#0f766e', 'header_bg' => '#123456', 'header_color' => 'x', 'border' => true, 'gap' => 99],
                'fields' => ['school_name' => '<script>alert(1)</script>Bour Kry', 'prepared_by' => 'Admin'],
                'columns' => [
                    'transactions' => $transactions,
                    'summary' => $layout['columns']['summary'],
                ],
                'options' => ['show_totals_row' => false],
                'sections' => [
                    'header' => ['blocks' => $headerBlocks],
                    'body' => ['blocks' => $bodyBlocks],
                    'footer' => ['blocks' => $layout['sections']['footer']['blocks']],
                ],
            ])
        );

        $response->assertOk()->assertJsonPath('ok', true);

        $stored = $template->fresh()->layout();

        // Theme values are clamped / whitelisted.
        $this->assertSame('kh', $stored['theme']['font']);
        $this->assertSame(24.0, (float) $stored['theme']['font_size']);
        $this->assertSame('#1f2937', $stored['theme']['text_color']);
        $this->assertSame('#0f766e', $stored['theme']['accent_color']);
        $this->assertSame('#123456', $stored['theme']['header_bg']);
        $this->assertSame('#ffffff', $stored['theme']['header_color']);
        $this->assertSame(12.0, (float) $stored['theme']['gap']);

        // Text is stripped of tags; the unknown column / block are dropped.
        $this->assertSame('alert(1)Bour Kry', $stored['fields']['school_name']);

        $keys = array_column($stored['columns']['transactions'], 'key');
        $this->assertNotContains('evil_column', $keys);
        $this->assertSame(0, array_search('amount', $keys, true));
        $this->assertSame(80.0, (float) $stored['columns']['transactions'][0]['width']);
        $this->assertSame('ទឹកប្រាក់សរុប', $stored['columns']['transactions'][0]['label']);
        $this->assertTrue($stored['columns']['transactions'][0]['bold']);

        $headerKeys = array_map(fn ($b) => $b['id'], $stored['sections']['header']['blocks']);
        $this->assertNotContains('evil_block', $headerKeys);
        $this->assertNotContains('evil_bound', $headerKeys);

        $bodyIds = array_map(fn ($b) => $b['id'], $stored['sections']['body']['blocks']);
        $this->assertNotContains('blk_bad', $bodyIds);
        $this->assertFalse($stored['options']['show_totals_row']);
        $this->assertTrue($stored['options']['show_grand_total']);
    }

    public function test_preview_endpoint_renders_the_unsaved_layout_and_saves_nothing(): void
    {
        $this->actingAs($this->admin)->get(route('admin.report-designer.index'));
        $template = ReportTemplate::query()->firstOrFail();

        $layout = $template->layout();
        $layout['fields']['document_title'] = 'ចំណងជើងសាកល្បង <script>x</script>';

        $before = DB::table('report_templates')->where('report_template_id', $template->report_template_id)->value('options');

        $response = $this->actingAs($this->admin)
            ->postJson(route('admin.report-designer.preview', ['template' => $template->report_template_id]), $this->payload($layout));

        $response->assertOk()->assertJsonPath('ok', true);

        $html = (string) ($response->json('html') ?? '');
        $this->assertStringContainsString('ចំណងជើងសាកល្បង', $html);
        $this->assertStringNotContainsString('<script>x</script>', $html);

        $after = DB::table('report_templates')->where('report_template_id', $template->report_template_id)->value('options');
        $this->assertSame($before, $after);
    }

    public function test_print_endpoint_outputs_a_printable_document(): void
    {
        $this->actingAs($this->admin)->get(route('admin.report-designer.index'));
        $template = ReportTemplate::query()->firstOrFail();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.report-designer.print', ['template' => $template->report_template_id]));

        $response->assertOk();
        $html = (string) $response->getContent();

        $this->assertStringContainsString('@page', $html);
        $this->assertStringContainsString('rpd-table', $html);
        $this->assertStringContainsString('Kh Battambang', $html);
    }

    public function test_duplicate_default_and_delete_rules(): void
    {
        $this->actingAs($this->admin)->get(route('admin.report-designer.index'));

        $default = ReportTemplate::query()->where('is_default', true)->firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('admin.report-designer.duplicate', ['template' => $default->report_template_id]))
            ->assertRedirect(route('admin.report-designer.index'));

        $this->assertSame(4, ReportTemplate::query()->count());

        $copy = ReportTemplate::query()->orderByDesc('report_template_id')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('admin.report-designer.default', ['template' => $copy->report_template_id]))
            ->assertRedirect(route('admin.report-designer.index'));

        $this->assertSame(1, ReportTemplate::query()->where('is_default', true)->count());
        $this->assertTrue((bool) $copy->fresh()->is_default);

        // The default template can never be deleted.
        $this->actingAs($this->admin)
            ->delete(route('admin.report-designer.destroy', ['template' => $copy->report_template_id]))
            ->assertSessionHasErrors('template');

        $this->actingAs($this->admin)
            ->delete(route('admin.report-designer.destroy', ['template' => $default->report_template_id]))
            ->assertRedirect(route('admin.report-designer.index'));

        $this->assertSame(3, ReportTemplate::query()->count());
    }

    public function test_report_excel_export_is_allowed_for_admin_and_cashier_only(): void
    {
        $teacher = $this->createTeacherUser();
        $params = ['period' => 'day', 'date' => now()->toDateString()];

        $this->actingAs($teacher)->get(route('tuition.report-excel.index'))->assertStatus(403);
        $this->actingAs($teacher)->get(route('tuition.report-excel.download', $params))->assertStatus(403);

        // Cashier can open the page and download the designed Excel.
        $this->actingAs($this->cashier)
            ->get(route('tuition.report-excel.index'))
            ->assertOk()
            ->assertSee('ទាញយក Excel');

        $response = $this->actingAs($this->cashier)->get(route('tuition.report-excel.download', $params));
        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));

        $this->actingAs($this->admin)->get(route('tuition.report-excel.download', $params))->assertOk();

        $this->assertTrue(DB::table('audit_logs')->where('action', 'report.exported')->exists());
    }

    public function test_report_excel_export_matches_the_design_and_skips_cancelled_payments(): void
    {
        $this->actingAs($this->admin)->get(route('admin.report-designer.index'));

        // Student code with a leading zero must stay text in Excel.
        DB::table('university_students')
            ->where('student_id', $this->fees['student']->student_id)
            ->update(['student_code' => '007']);

        $this->pay(['paid_amount' => 100.00, 'payment_method_id' => 1, 'money_type_id' => 1]);
        $this->pay(['paid_amount' => 40000, 'payment_method_id' => 2, 'money_type_id' => 2]);

        // A payment on a cancelled invoice is never counted.
        $cancelled = Invoice::query()->create([
            'invoice_number' => 'INV-CANCEL-0001',
            'student_id' => $this->fees['student']->student_id,
            'fee_type_id' => $this->fees['tuition']->fee_type_id,
            'total_amount' => 999.00,
            'discount_amount' => 0,
            'net_amount' => 999.00,
            'due_date' => now()->toDateString(),
            'status_id' => 5,
            'created_at' => now(),
        ]);

        $this->pay(['invoice_id' => $cancelled->invoice_id, 'paid_amount' => 999.00]);

        $report = app(PaymentReportService::class)->build('day', now()->toDateString());

        $this->assertSame(2, $report['counts']['payments']);
        $this->assertEqualsWithDelta(100.0, $report['totals']['USD'], 0.001);
        $this->assertEqualsWithDelta(40000.0, $report['totals']['KHR'], 0.001);

        $template = app(ReportTemplateService::class)->forExport();
        $path = app(PaymentReportExcel::class)->export($template, $report);

        $sheet = $this->zipEntry($path, 'xl/worksheets/sheet1.xml');

        // Freeze header, auto filter, fit to 1 page wide, margins, page numbers.
        $this->assertStringContainsString('<pane', $sheet);
        $this->assertStringContainsString('<autoFilter', $sheet);
        $this->assertStringContainsString('fitToWidth="1"', $sheet);
        $this->assertStringContainsString('<pageMargins', $sheet);
        $this->assertStringContainsString('<headerFooter', $sheet);
        $this->assertStringContainsString('&amp;P', $sheet);

        // Totals are formulas (SUMIF per currency), not hard-coded numbers.
        $this->assertStringContainsString('<f>SUMIF(', $sheet);

        // Leading zero of the student code is kept as text.
        $this->assertStringContainsString('>007<', $sheet);

        $workbook = $this->zipEntry($path, 'xl/workbook.xml');
        $this->assertStringContainsString('_xlnm.Print_Titles', $workbook);

        $styles = $this->zipEntry($path, 'xl/styles.xml');
        $this->assertStringContainsString('Kh Battambang', $styles);
        $this->assertStringContainsString('formatCode="dd/mm/yyyy hh:mm"', $styles);
        // #,##0.00 (id 4), #,##0 (id 3) and @ / text (id 49) are Excel built-ins.
        $this->assertStringContainsString('numFmtId="4"', $styles);
        $this->assertStringContainsString('numFmtId="3"', $styles);
        $this->assertStringContainsString('numFmtId="49"', $styles);
    }

    public function test_report_excel_neutralises_formula_injection(): void
    {
        $this->actingAs($this->admin)->get(route('admin.report-designer.index'));

        DB::table('university_students')
            ->where('student_id', $this->fees['student']->student_id)
            ->update(['s_name_en' => '=HYPERLINK("http://evil.test","x")']);

        $this->pay(['paid_amount' => 50.00, 'remarks' => '=1+1']);

        $report = app(PaymentReportService::class)->build('day', now()->toDateString());
        $template = app(ReportTemplateService::class)->forExport();
        $path = app(PaymentReportExcel::class)->export($template, $report);

        $sheet = $this->zipEntry($path, 'xl/worksheets/sheet1.xml');

        // The dangerous text is stored with a leading apostrophe (XML-escaped as
        // &#039;) and is never written as a formula.
        $this->assertStringContainsString('&#039;=HYPERLINK', $sheet);
        $this->assertStringNotContainsString('<f>HYPERLINK', $sheet);
        $this->assertStringNotContainsString('<f>1+1', $sheet);
    }

    public function test_report_excel_export_supports_day_month_year_and_range(): void
    {
        $this->actingAs($this->admin)->get(route('admin.report-designer.index'));
        $this->pay(['paid_amount' => 120.00]);

        $cases = [
            ['period' => 'day', 'date' => now()->toDateString()],
            ['period' => 'month', 'date' => now()->format('Y-m')],
            ['period' => 'year', 'date' => now()->format('Y')],
            ['period' => 'range', 'from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()],
        ];

        foreach ($cases as $params) {
            $this->actingAs($this->cashier)
                ->get(route('tuition.report-excel.index', $params))
                ->assertOk();

            $this->actingAs($this->cashier)
                ->get(route('tuition.report-excel.download', $params))
                ->assertOk();
        }

        // Monthly = summary rows, plus the by-method and transactions sheets.
        $month = app(PaymentReportService::class)->build('month', now()->format('Y-m'));
        $this->assertSame('summary', $month['mode']);
        $this->assertSame('day', $month['bucket']);
        $this->assertNotEmpty($month['summary_rows']);

        $path = app(PaymentReportExcel::class)->export(app(ReportTemplateService::class)->forExport(), $month);

        $this->assertStringContainsString('<autoFilter', $this->zipEntry($path, 'xl/worksheets/sheet1.xml'));
        $this->assertStringContainsString('<autoFilter', $this->zipEntry($path, 'xl/worksheets/sheet2.xml'));
        $this->assertStringContainsString('RCPT-', $this->zipEntry($path, 'xl/worksheets/sheet3.xml'));

        // Yearly summarises per month; long ranges fall back to months too.
        $year = app(PaymentReportService::class)->build('year', now()->format('Y'));
        $this->assertSame('month', $year['bucket']);

        $shortRange = app(PaymentReportService::class)->build('range', null, now()->subDays(3)->toDateString(), now()->toDateString());
        $this->assertSame('summary', $shortRange['mode']);
        $this->assertSame('day', $shortRange['bucket']);

        $longRange = app(PaymentReportService::class)->build('range', null, now()->subDays(200)->toDateString(), now()->toDateString());
        $this->assertSame('month', $longRange['bucket']);

        // A single-day range is a transactions report.
        $singleDay = app(PaymentReportService::class)->build('range', null, now()->toDateString(), now()->toDateString());
        $this->assertSame('transactions', $singleDay['mode']);
    }

    public function test_card_fee_form_lists_only_students_who_paid_the_card_fee(): void
    {
        $this->actingAs($this->admin)->get(route('admin.report-designer.index'));

        // Before any card-fee fee type exists the page explains how to add it.
        $this->actingAs($this->cashier)
            ->get(route('tuition.report-excel.index'))
            ->assertOk()
            ->assertSee('មិនទាន់មាន fee type «ថ្លៃកាត»', false);

        // A card-fee type (ថ្លៃធ្វើកាត) — found by its code IDCARD or the name keyword.
        $cardFeeId = DB::table('fee_types')->insertGetId([
            'fee_type_code' => 'IDCARD',
            'fee_type_name' => 'ថ្លៃធ្វើកាតនិស្សិត',
            'default_amount' => 5.00,
            'is_active' => true,
        ]);

        $cardInvoice = Invoice::query()->create([
            'invoice_number' => 'INV-CARD-0001',
            'student_id' => $this->fees['student']->student_id,
            'fee_type_id' => $cardFeeId,
            'total_amount' => 5.00,
            'discount_amount' => 0,
            'net_amount' => 5.00,
            'due_date' => now()->toDateString(),
            'status_id' => 3,
            'created_at' => now(),
        ]);

        $this->pay(['invoice_id' => $cardInvoice->invoice_id, 'paid_amount' => 5.00]);

        // A plain tuition payment must never show up in the card-fee list.
        $this->pay(['paid_amount' => 250.00]);

        // A cancelled card-fee invoice is left out.
        $cancelled = Invoice::query()->create([
            'invoice_number' => 'INV-CARD-0002',
            'student_id' => $this->fees['student']->student_id,
            'fee_type_id' => $cardFeeId,
            'total_amount' => 5.00,
            'discount_amount' => 0,
            'net_amount' => 5.00,
            'due_date' => now()->toDateString(),
            'status_id' => 5,
            'created_at' => now(),
        ]);

        $this->pay(['invoice_id' => $cancelled->invoice_id, 'paid_amount' => 5.00]);

        $report = app(PaymentReportService::class)->cardFeeReport();

        $this->assertTrue($report['has_fee_type']);
        $this->assertSame('card_fee', $report['mode']);
        $this->assertSame(['ថ្លៃធ្វើកាតនិស្សិត'], $report['card_fee_types']);
        $this->assertCount(1, $report['rows']);
        $this->assertSame('STU-0001', $report['rows'][0]['student_code']);
        $this->assertSame('INV-CARD-0001', $report['rows'][0]['invoice_no']);
        $this->assertSame('USD', $report['rows'][0]['currency']);
        $this->assertEqualsWithDelta(5.0, $report['rows'][0]['amount'], 0.001);
        $this->assertEqualsWithDelta(5.0, $report['totals']['USD'], 0.001);
        $this->assertSame(1, $report['counts']['students']);

        // The date range narrows the list (all time when empty).
        $today = now()->toDateString();
        $this->assertCount(1, app(PaymentReportService::class)->cardFeeReport($today, $today)['rows']);
        $this->assertCount(0, app(PaymentReportService::class)->cardFeeReport(now()->subYear()->toDateString(), now()->subYear()->toDateString())['rows']);

        // Cashier sees the second form on the export page and can download it.
        $this->actingAs($this->cashier)
            ->get(route('tuition.report-excel.index'))
            ->assertOk()
            ->assertSee('សិស្សបានបង់ថ្លៃកាត')
            ->assertSee('ថ្លៃធ្វើកាតនិស្សិត')
            ->assertSee('STU-0001');

        $response = $this->actingAs($this->cashier)->get(route('tuition.report-excel.card-fee'));
        $response->assertOk();
        $this->assertStringContainsString('attachment', (string) $response->headers->get('content-disposition'));

        // A teacher still gets 403.
        $this->actingAs($this->createTeacherUser())
            ->get(route('tuition.report-excel.card-fee'))
            ->assertStatus(403);

        // The workbook is built from the card-fee columns + standard features.
        $path = app(PaymentReportExcel::class)->export(app(ReportTemplateService::class)->forExport(), $report);
        $sheet = $this->zipEntry($path, 'xl/worksheets/sheet1.xml');

        $this->assertStringContainsString('STU-0001', $sheet);
        $this->assertStringContainsString('សិស្សបានបង់ថ្លៃកាត', $sheet);
        $this->assertStringContainsString('>ថ្លៃកាត<', $sheet);
        $this->assertStringContainsString('<pane', $sheet);
        $this->assertStringContainsString('<autoFilter', $sheet);
        $this->assertStringContainsString('<f>SUMIF(', $sheet);
        $this->assertStringNotContainsString('INV-CANCEL', $sheet);

        // The designer can preview the card-fee period as well.
        $template = ReportTemplate::query()->firstOrFail();
        $this->actingAs($this->admin)
            ->get(route('admin.report-designer.edit', ['template' => $template->report_template_id, 'period' => 'card_fee']))
            ->assertOk()
            ->assertSee('data-columns="card_fee"', false);
    }
}
