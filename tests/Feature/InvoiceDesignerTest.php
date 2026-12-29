<?php

namespace Tests\Feature;

use App\Models\InvoiceTemplate;
use App\Models\User;
use App\Services\InvoiceDesigner\DocumentContext;
use App\Services\InvoiceDesigner\InvoiceDocumentRenderer;
use App\Services\InvoiceDesigner\InvoiceMediaStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsTuitionSchema;
use Tests\TestCase;

class InvoiceDesignerTest extends TestCase
{
    use BuildsTuitionSchema;

    private User $admin;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildTuitionSchema();
        $this->admin = $this->createAdminUser();
        $this->cashier = $this->createCashierUser();

        // The real migration: the shared tuition test schema does not include it.
        $migration = require database_path('migrations/2026_12_28_000005_create_invoice_templates_table.php');
        $migration->up();
    }

    private function paperPayload(array $layout = [], string $name = 'Test template'): array
    {
        return [
            'name' => $name,
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'margin_top' => 12,
            'margin_right' => 12,
            'margin_bottom' => 12,
            'margin_left' => 12,
            'layout' => $layout,
        ];
    }

    public function test_the_designer_is_admin_only_and_seeds_three_visual_presets(): void
    {
        $this->actingAs($this->cashier)
            ->get(route('admin.invoice-designer.index'))
            ->assertStatus(403);

        $this->actingAs($this->admin)
            ->get(route('admin.invoice-designer.index'))
            ->assertOk()
            ->assertSee('Invoice Designer');

        $this->assertSame(3, InvoiceTemplate::query()->count());
        $this->assertSame(1, InvoiceTemplate::query()->where('is_default', true)->count());

        // The presets are structured layouts, not HTML.
        $layout = InvoiceTemplate::query()->firstOrFail()->layout();
        $this->assertArrayHasKey('sections', $layout);
        $this->assertNotEmpty($layout['sections']['header']['blocks']);
        $this->assertSame('items_table', $layout['sections']['body']['blocks'][1]['type']);
    }

    public function test_edit_page_renders_the_box_button_editor_without_html_source(): void
    {
        $this->actingAs($this->admin)->get(route('admin.invoice-designer.index'));
        $template = InvoiceTemplate::query()->firstOrFail();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.invoice-designer.edit', ['template' => $template->template_id]));

        $response->assertOk()
            ->assertSee('InvoiceDesignerConfig', false)
            ->assertSee('invoice-designer.js', false)
            ->assertSee('tinymce.min.js', false)
            ->assertSee('idzNotes', false)
            ->assertSee('data-field="school_name"', false)
            ->assertSee('data-add="text"', false)
            ->assertSee('idzPrint', false)
            // Khmer labels must stay proper UTF-8 (no mojibake in the view).
            ->assertSee('ព័ត៌មានសាលា')
            ->assertSee('កំណត់ចំណាំ')
            ->assertSee('ធាតុក្នុង Footer');

        // No raw HTML editor / Source Code button is exposed to Admin.
        $response->assertDontSee('idzEditor', false);
        $response->assertDontSee('Source Code');
        $response->assertDontSee('idzPlaceholder', false);
    }

    public function test_saving_normalises_and_sanitizes_the_visual_layout(): void
    {
        $this->actingAs($this->admin)->get(route('admin.invoice-designer.index'));
        $template = InvoiceTemplate::query()->firstOrFail();

        $payload = $this->paperPayload([
            'theme' => ['font' => 'serif', 'font_size' => 99, 'text_color' => 'red', 'accent_color' => '#0f766e', 'gap' => 2],
            'fields' => [
                'school_name' => '<b>My</b> School',
                'notes' => '<p onclick="x()">Hi</p><script>alert(1)</script>',
                'document_title' => 'T',
            ],
            'columns' => ['index' => false, 'description' => true, 'quantity' => true, 'unit' => true, 'amount' => true],
            'uploads' => ['logo' => '../../../etc/passwd', 'qr' => 'aaaaaaaaaaaaaaaa.png'],
            'sections' => [
                'header' => ['blocks' => [
                    ['id' => 'h1', 'type' => 'bound', 'key' => 'school_name', 'enabled' => true, 'style' => ['bold' => true, 'size' => 100, 'color' => 'javascript:alert(1)']],
                    ['id' => 'h2', 'type' => 'evil_type'],
                    ['id' => 'h3', 'type' => 'text', 'text' => '<p>Hello</p><script>alert(2)</script><img src="x" onerror="alert(3)">'],
                ]],
                'body' => ['blocks' => [['id' => 'b1', 'type' => 'bound', 'key' => 'not_a_key']]],
                'footer' => ['blocks' => []],
            ],
        ]);

        $response = $this->actingAs($this->admin)->putJson(
            route('admin.invoice-designer.update', ['template' => $template->template_id]),
            $payload
        );

        $response->assertOk()->assertJsonPath('ok', true);

        $fresh = $template->fresh();
        $layout = $fresh->layout();

        $this->assertSame('Test template', $fresh->name);
        $this->assertSame('serif', $layout['theme']['font']);
        $this->assertEqualsWithDelta(24.0, (float) $layout['theme']['font_size'], 0.001);
        $this->assertSame('#1f2937', $layout['theme']['text_color']);
        $this->assertSame('#0f766e', $layout['theme']['accent_color']);

        $this->assertSame('My School', $layout['fields']['school_name']);
        $this->assertStringNotContainsString('<script', $layout['fields']['notes']);
        $this->assertStringNotContainsString('onclick', $layout['fields']['notes']);
        $this->assertStringContainsString('Hi', $layout['fields']['notes']);

        $this->assertFalse($layout['columns']['index']);
        $this->assertTrue($layout['columns']['description']);

        $this->assertNull($layout['uploads']['logo']);
        $this->assertNull($layout['uploads']['qr']);

        $headerBlocks = $layout['sections']['header']['blocks'];
        $this->assertCount(2, $headerBlocks);
        $this->assertSame('bound', $headerBlocks[0]['type']);
        $this->assertEqualsWithDelta(28.0, (float) $headerBlocks[0]['style']['size'], 0.001);
        $this->assertNull($headerBlocks[0]['style']['color']);
        $this->assertTrue($headerBlocks[0]['style']['bold']);

        $this->assertSame('text', $headerBlocks[1]['type']);
        $this->assertStringNotContainsString('<script', $headerBlocks[1]['text']);
        $this->assertStringNotContainsString('onerror', $headerBlocks[1]['text']);
        $this->assertStringContainsString('Hello', $headerBlocks[1]['text']);

        $this->assertSame([], $layout['sections']['body']['blocks']);
    }

    public function test_editing_a_template_never_changes_an_issued_invoice(): void
    {
        $fees = $this->createStudentWithFees();
        $invoice = $fees['legacy_invoice'];

        $before = (array) DB::table('invoices')->where('invoice_id', $invoice->invoice_id)->first();

        $this->actingAs($this->admin)->get(route('admin.invoice-designer.index'));
        $template = InvoiceTemplate::query()->firstOrFail();
        $layout = $template->layout();
        $layout['fields']['school_name'] = 'Renamed School';

        $this->actingAs($this->admin)->putJson(
            route('admin.invoice-designer.update', ['template' => $template->template_id]),
            $this->paperPayload($layout, 'Renamed template')
        )->assertOk();

        $after = (array) DB::table('invoices')->where('invoice_id', $invoice->invoice_id)->first();

        $this->assertSame($before, $after);
        $this->assertSame('INV-LEGACY-0001', $after['invoice_number']);
        $this->assertEqualsWithDelta(500.0, (float) $after['net_amount'], 0.001);
    }

    private function sampleLayout(): array
    {
        $block = fn (string $id, string $type, array $extra = []) => array_replace([
            'id' => $id, 'type' => $type, 'enabled' => true, 'key' => null, 'text' => '',
            'width_mm' => null, 'thickness' => 1, 'gap' => null, 'caption' => null,
            'style' => ['bold' => false, 'italic' => false, 'align' => 'left', 'font' => null, 'size' => null, 'color' => null],
            'options' => [],
        ], $extra);

        return [
            'theme' => ['font' => 'kh', 'font_size' => 10.5, 'text_color' => '#111827', 'accent_color' => '#7a1424', 'gap' => 2],
            'fields' => [
                'school_name' => 'Test University', 'school_name_kh' => '', 'school_address' => '',
                'school_phone' => '', 'document_title' => 'TEST TITLE', 'notes' => '',
                'bank_name' => 'ABA Bank', 'bank_account_name' => '', 'bank_account_number' => '', 'footer_note' => '',
            ],
            'columns' => ['index' => true, 'description' => true, 'quantity' => false, 'unit' => true, 'amount' => true],
            'uploads' => ['logo' => null, 'qr' => null, 'signature' => null, 'stamp' => null],
            'sections' => [
                'header' => ['blocks' => [
                    $block('a', 'bound', ['key' => 'school_name', 'style' => ['bold' => true, 'align' => 'center', 'size' => 14.5, 'color' => '#7a1424', 'font' => 'kh', 'italic' => false]]),
                    $block('b', 'bound', ['key' => 'document_title', 'enabled' => false]),
                    $block('c', 'line', ['thickness' => 2]),
                ]],
                'body' => ['blocks' => [
                    $block('d', 'text', ['text' => '<p>{{student_name}} {{unknown_token}}</p><script>alert(1)</script>']),
                    $block('e', 'items_table'),
                    $block('f', 'totals', ['options' => [
                        'subtotal' => false, 'discount' => true, 'total' => true, 'paid' => true, 'balance' => true,
                        'balance_usd' => false, 'balance_khr' => false, 'words_en' => false, 'words_kh' => true,
                    ]]),
                ]],
                'footer' => ['blocks' => [
                    $block('g', 'bound', ['key' => 'bank_name']),
                    $block('h', 'page_number'),
                ]],
            ],
        ];
    }

    private function draftTemplate(array $layout): InvoiceTemplate
    {
        $template = new InvoiceTemplate;
        $template->forceFill([
            'name' => 'Draft',
            'paper_size' => 'A4',
            'orientation' => 'portrait',
            'margin_top' => 12,
            'margin_right' => 12,
            'margin_bottom' => 12,
            'margin_left' => 12,
            'options' => ['layout' => $layout],
        ]);

        return $template;
    }

    public function test_renderer_builds_the_html_from_the_visual_layout(): void
    {
        $renderer = app(InvoiceDocumentRenderer::class);
        $bundle = app(DocumentContext::class)->sampleBundle();

        $html = $renderer->render($this->draftTemplate($this->sampleLayout()), $bundle, ['mode' => 'print']);

        $this->assertStringContainsString('Test University', $html);
        $this->assertStringNotContainsString('TEST TITLE', $html);
        $this->assertStringContainsString('Sok Samut', $html);
        $this->assertStringContainsString('{{unknown_token}}', $html);
        $this->assertStringNotContainsString('alert(1)', $html);

        $this->assertStringContainsString('<thead>', $html);
        $this->assertStringContainsString('Description', $html);
        $this->assertStringNotContainsString('ចំនួន', $html);

        $this->assertStringNotContainsString('សរុបរង', $html);
        $this->assertStringContainsString('ត្រូវបង់ / Total', $html);

        $this->assertStringContainsString('ABA Bank', $html);
        $this->assertStringContainsString('ទំព័រ 1', $html);
        $this->assertStringContainsString('@page { size: 210mm 297mm; margin: 12mm 12mm 12mm 12mm; }', $html);
        $this->assertStringContainsString('font-size:14.5pt', $html);
    }

    public function test_preview_mode_uses_the_same_document_as_print(): void
    {
        $renderer = app(InvoiceDocumentRenderer::class);
        $bundle = app(DocumentContext::class)->sampleBundle();

        $preview = $renderer->render($this->draftTemplate($this->sampleLayout()), $bundle, ['mode' => 'preview']);
        $print = $renderer->render($this->draftTemplate($this->sampleLayout()), $bundle, ['mode' => 'print']);

        $this->assertStringContainsString('padding: 12mm 12mm 12mm 12mm', $preview);
        $this->assertStringContainsString('Test University', $preview);
        $this->assertStringNotContainsString('@page {', $preview);
        $this->assertStringContainsString('@page {', $print);
        $this->assertStringNotContainsString('padding: 12mm', $print);
    }

    public function test_preview_endpoint_renders_the_unsaved_layout(): void
    {
        $this->actingAs($this->admin)->get(route('admin.invoice-designer.index'));
        $template = InvoiceTemplate::query()->firstOrFail();

        $payload = $this->paperPayload($this->sampleLayout());
        $payload['invoice_id'] = 0;

        $this->actingAs($this->admin)
            ->postJson(route('admin.invoice-designer.preview', ['template' => $template->template_id]), $payload)
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertSee('Test University', false);

        // Preview never writes to the database.
        $this->assertStringNotContainsString(
            'Test University',
            (string) json_encode($template->fresh()->layout(), JSON_UNESCAPED_UNICODE)
        );

        $this->actingAs($this->cashier)
            ->postJson(route('admin.invoice-designer.preview', ['template' => $template->template_id]), $payload)
            ->assertStatus(403);
    }

    public function test_print_endpoint_outputs_a_printable_document(): void
    {
        $this->actingAs($this->admin)->get(route('admin.invoice-designer.index'));
        $template = InvoiceTemplate::query()->firstOrFail();

        $response = $this->actingAs($this->admin)
            ->get(route('admin.invoice-designer.print', ['template' => $template->template_id, 'autoprint' => 1]));

        $response->assertOk();
        $this->assertStringContainsString('text/html', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('@page {', (string) $response->getContent());
        $this->assertStringContainsString('window.print()', (string) $response->getContent());

        $this->actingAs($this->cashier)
            ->get(route('admin.invoice-designer.print', ['template' => $template->template_id]))
            ->assertStatus(403);
    }

    public function test_duplicate_default_and_delete_rules(): void
    {
        $this->actingAs($this->admin)->get(route('admin.invoice-designer.index'));

        $default = InvoiceTemplate::query()->where('is_default', true)->firstOrFail();

        $this->actingAs($this->admin)
            ->delete(route('admin.invoice-designer.destroy', ['template' => $default->template_id]))
            ->assertSessionHasErrors('template');
        $this->assertNotNull($default->fresh());

        $this->actingAs($this->admin)
            ->post(route('admin.invoice-designer.duplicate', ['template' => $default->template_id]))
            ->assertRedirect(route('admin.invoice-designer.index'));

        $this->assertSame(4, InvoiceTemplate::query()->count());

        $copy = InvoiceTemplate::query()->where('is_default', false)->orderByDesc('template_id')->firstOrFail();
        $this->assertNotEmpty($copy->layout()['sections']['header']['blocks']);

        $this->actingAs($this->admin)
            ->put(route('admin.invoice-designer.default', ['template' => $copy->template_id]))
            ->assertRedirect(route('admin.invoice-designer.index'));

        $this->assertSame(1, InvoiceTemplate::query()->where('is_default', true)->count());
        $this->assertTrue((bool) $copy->fresh()->is_default);

        $this->actingAs($this->admin)
            ->delete(route('admin.invoice-designer.destroy', ['template' => $default->template_id]))
            ->assertRedirect(route('admin.invoice-designer.index'));
        $this->assertSame(3, InvoiceTemplate::query()->count());
    }

    public function test_upload_accepts_only_real_images_and_valid_slots(): void
    {
        $this->actingAs($this->admin)->get(route('admin.invoice-designer.index'));
        $template = InvoiceTemplate::query()->firstOrFail();

        $response = $this->actingAs($this->admin)->post(
            route('admin.invoice-designer.upload', ['template' => $template->template_id]),
            ['slot' => 'logo', 'file' => UploadedFile::fake()->image('logo.png', 120, 60)]
        );

        $response->assertOk()->assertJsonPath('ok', true);

        $fileId = (string) $response->json('fileId');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}\.png$/', $fileId);

        $media = app(InvoiceMediaStore::class);
        $this->assertTrue($media->exists($fileId));
        $this->assertStringStartsWith('data:image/png;base64,', (string) $media->dataUri($fileId));

        // A renamed PHP/SVG file is rejected (content is checked, not the name).
        $bad = UploadedFile::fake()->createWithContent('evil.png', '<?php echo 1; ?>');
        $this->actingAs($this->admin)->post(
            route('admin.invoice-designer.upload', ['template' => $template->template_id]),
            ['slot' => 'logo', 'file' => $bad]
        )->assertStatus(422);

        // Unknown slot is rejected.
        $this->actingAs($this->admin)->post(
            route('admin.invoice-designer.upload', ['template' => $template->template_id]),
            ['slot' => 'avatar', 'file' => UploadedFile::fake()->image('x.png', 20, 20)]
        )->assertStatus(422);

        // Cashier cannot upload.
        $this->actingAs($this->cashier)->post(
            route('admin.invoice-designer.upload', ['template' => $template->template_id]),
            ['slot' => 'logo', 'file' => UploadedFile::fake()->image('x.png', 20, 20)]
        )->assertStatus(403);

        $media->delete($fileId);
    }

    public function test_sample_bundle_covers_every_placeholder_and_the_items_table(): void
    {
        $bundle = app(DocumentContext::class)->sampleBundle();

        foreach ((array) config('invoice_designer.placeholders') as $group) {
            foreach (array_keys((array) $group['items']) as $key) {
                $this->assertArrayHasKey($key, $bundle['placeholders'], 'Missing placeholder: '.$key);
                $this->assertIsString($bundle['placeholders'][$key]);
            }
        }

        $this->assertSame('USD', $bundle['currency']);
        $this->assertNotEmpty($bundle['items']);
        $this->assertArrayHasKey('description', $bundle['items'][0]);
        $this->assertArrayHasKey('amount', $bundle['items'][0]);
    }
}
