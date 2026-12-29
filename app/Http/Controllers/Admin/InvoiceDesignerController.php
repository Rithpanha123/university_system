<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\InvoiceTemplate;
use App\Services\InvoiceDesigner\DocumentContext;
use App\Services\InvoiceDesigner\InvoiceDocumentRenderer;
use App\Services\InvoiceDesigner\InvoiceLayoutFactory;
use App\Services\InvoiceDesigner\InvoiceMediaStore;
use App\Services\InvoiceDesigner\InvoiceTemplateService;
use App\Services\Tuition\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Admin → Invoice Designer (visual box/button editor, no HTML).
 *
 * Editing is restricted to the Admin role (routes/web.php) + the
 * invoice_designer feature. The browser only sends the structured layout;
 * the server normalises / sanitises it and renders the preview HTML itself,
 * so Preview, Print and (next stage) PDF always use the same document.
 * Changing a template never rewrites an invoice that was already issued.
 */
class InvoiceDesignerController extends Controller
{
    public function __construct(
        private readonly InvoiceTemplateService $templates,
        private readonly DocumentContext $context,
        private readonly InvoiceDocumentRenderer $renderer,
        private readonly InvoiceMediaStore $media,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): View
    {
        $this->templates->ensureSeeded($this->userId());

        return view('layouts.admin.invoice-designer.index', [
            'templates' => $this->templates->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:'.(int) config('invoice_designer.limits.name', 100)],
        ]);

        $defaults = (array) config('invoice_designer.defaults', []);
        $paper = (string) ($defaults['paper_size'] ?? 'A4');

        $template = $this->templates->create([
            'name' => $validated['name'],
            'paper_size' => $paper,
            'orientation' => $defaults['orientation'] ?? 'portrait',
            'custom_width_mm' => $defaults['custom_width_mm'] ?? 210,
            'custom_height_mm' => $defaults['custom_height_mm'] ?? 297,
            'margin_top' => $defaults['margin_top'] ?? 12,
            'margin_right' => $defaults['margin_right'] ?? 12,
            'margin_bottom' => $defaults['margin_bottom'] ?? 12,
            'margin_left' => $defaults['margin_left'] ?? 12,
        ], $this->userId());

        $this->audit->log('invoice_designer.template_created', 'invoice_templates', (int) $template->template_id, [
            'name' => $template->name,
        ], $this->userId());

        return redirect()
            ->route('admin.invoice-designer.edit', ['template' => $template->template_id])
            ->with('success', 'បានបង្កើត template ថ្មី។');
    }

    public function edit(Request $request, InvoiceTemplate $template): View
    {
        [$invoice, $bundle] = $this->resolveBundle((int) $request->query('invoice', 0));

        $initialHtml = $this->renderer->render($template, $bundle, [
            'mode' => 'preview',
            'preview' => true,
        ]);

        $recentInvoices = Invoice::query()
            ->orderByDesc('invoice_id')
            ->limit(50)
            ->get(['invoice_id', 'invoice_number', 'student_id', 'created_at']);

        $designerConfig = [
            'template' => $template->toDesignerArray(),
            'papers' => config('invoice_designer.papers'),
            'defaults' => config('invoice_designer.defaults'),
            'limits' => config('invoice_designer.limits'),
            'fonts' => ['khmer' => $this->renderer->khmerFontUrl()],
            'chips' => $this->chips(),
            'contextSource' => $invoice ? ('invoice:'.$invoice->invoice_number) : 'sample',
            'selectedInvoiceId' => $invoice?->invoice_id,
            'tinymceBase' => asset('vendor/tinymce'),
            'csrf' => csrf_token(),
            'urls' => [
                'update' => route('admin.invoice-designer.update', ['template' => $template->template_id]),
                'preview' => route('admin.invoice-designer.preview', ['template' => $template->template_id]),
                'print' => route('admin.invoice-designer.print', ['template' => $template->template_id]),
                'upload' => route('admin.invoice-designer.upload', ['template' => $template->template_id]),
                'media' => route('admin.invoice-designer.media', ['file' => '__FILE__']),
                'index' => route('admin.invoice-designer.index'),
            ],
        ];

        return view('layouts.admin.invoice-designer.edit', [
            'template' => $template,
            'recentInvoices' => $recentInvoices,
            'initialHtml' => $initialHtml,
            'designerConfig' => $designerConfig,
        ]);
    }

    /**
     * Save (JSON). The normalised template is returned so the browser shows
     * exactly what was stored.
     */
    public function update(Request $request, InvoiceTemplate $template): JsonResponse
    {
        $payload = $request->all();

        $template = $this->templates->update($template, [
            'name' => $payload['name'] ?? $template->name,
            'paper_size' => $payload['paper_size'] ?? $template->paper_size,
            'orientation' => $payload['orientation'] ?? $template->orientation,
            'custom_width_mm' => $payload['custom_width_mm'] ?? null,
            'custom_height_mm' => $payload['custom_height_mm'] ?? null,
            'margin_top' => $payload['margin_top'] ?? $template->margin_top,
            'margin_right' => $payload['margin_right'] ?? $template->margin_right,
            'margin_bottom' => $payload['margin_bottom'] ?? $template->margin_bottom,
            'margin_left' => $payload['margin_left'] ?? $template->margin_left,
            'layout' => $payload['layout'] ?? null,
        ], $this->userId());

        $this->audit->log('invoice_designer.template_updated', 'invoice_templates', (int) $template->template_id, [
            'name' => $template->name,
            'paper_size' => $template->paper_size,
            'orientation' => $template->orientation,
        ], $this->userId());

        return response()->json([
            'ok' => true,
            'message' => 'បានរក្សាទុកដោយជោគជ័យ។',
            'template' => $template->fresh()->toDesignerArray(),
        ]);
    }

    /**
     * Live preview (debounced fetch from the editor). Nothing is saved.
     */
    public function preview(Request $request, InvoiceTemplate $template): JsonResponse
    {
        $draft = $this->templates->draft($template, $request->all());
        [, $bundle] = $this->resolveBundle((int) $request->input('invoice_id', 0));

        $html = $this->renderer->render($draft, $bundle, [
            'mode' => 'preview',
            'preview' => true,
        ]);

        return response()->json(['ok' => true, 'html' => $html]);
    }

    /**
     * Print: the saved template as a standalone page (?autoprint=1 opens the
     * browser print dialog). The PDF stage reuses the same document.
     */
    public function print(Request $request, InvoiceTemplate $template): Response
    {
        [$invoice, $bundle] = $this->resolveBundle((int) $request->query('invoice', 0));

        $html = $this->renderer->render($template, $bundle, [
            'mode' => 'print',
            'preview' => false,
            'autoprint' => $request->boolean('autoprint'),
        ]);

        $this->audit->log('invoice_designer.printed', 'invoice_templates', (int) $template->template_id, [
            'invoice_id' => $invoice?->invoice_id,
        ], $this->userId());

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Image upload for Logo / QR / ហត្ថលេខា / ត្រា / custom images.
     */
    public function upload(Request $request, InvoiceTemplate $template): JsonResponse
    {
        $request->validate([
            'slot' => ['required', 'string', 'regex:/^[A-Za-z0-9_\-]{2,30}$/'],
            'file' => ['required', 'file', 'max:'.(int) config('invoice_designer.uploads.max_kb', 1536)],
        ]);

        $slot = (string) $request->input('slot');

        if (! in_array($slot, InvoiceLayoutFactory::UPLOAD_KEYS, true) && ! str_starts_with($slot, 'blk_')) {
            return response()->json(['ok' => false, 'message' => 'ទីតាំង Upload មិនត្រឹមត្រូវ។'], 422);
        }

        $stored = $this->media->store($request->file('file'));

        if ($stored === null) {
            return response()->json(['ok' => false, 'message' => 'សូមជ្រើសរូបភាព PNG, JPG ឬ WEBP តែប៉ុណ្ណោះ។'], 422);
        }

        $this->audit->log('invoice_designer.upload', 'invoice_templates', (int) $template->template_id, [
            'slot' => $slot,
            'file' => $stored['file'],
            'size' => $stored['size'],
        ], $this->userId());

        return response()->json([
            'ok' => true,
            'fileId' => $stored['file'],
            'url' => route('admin.invoice-designer.media', ['file' => $stored['file']]),
        ]);
    }

    /**
     * Serves an uploaded image to the admin panel thumbnail (admin only).
     */
    public function media(string $file): Response
    {
        $path = $this->media->path($file);

        abort_if($path === null, 404);

        return response()->file($path, [
            'Content-Type' => $this->media->mime($file),
            'Cache-Control' => 'private, max-age=600',
        ]);
    }

    public function duplicate(InvoiceTemplate $template): RedirectResponse
    {
        $copy = $this->templates->duplicate($template, $this->userId());

        $this->audit->log('invoice_designer.template_duplicated', 'invoice_templates', (int) $copy->template_id, [
            'from' => (int) $template->template_id,
            'name' => $copy->name,
        ], $this->userId());

        return redirect()
            ->route('admin.invoice-designer.index')
            ->with('success', 'បានចម្លង template «'.$copy->name.'»។');
    }

    public function setDefault(InvoiceTemplate $template): RedirectResponse
    {
        $this->templates->setDefault($template, $this->userId());

        $this->audit->log('invoice_designer.template_default', 'invoice_templates', (int) $template->template_id, [
            'name' => $template->name,
        ], $this->userId());

        return redirect()
            ->route('admin.invoice-designer.index')
            ->with('success', 'បានកំណត់ «'.$template->name.'» ជា template លំនាំដើម។');
    }

    public function destroy(InvoiceTemplate $template): RedirectResponse
    {
        $name = (string) $template->name;
        $id = (int) $template->template_id;

        $this->templates->delete($template);

        $this->audit->log('invoice_designer.template_deleted', 'invoice_templates', $id, [
            'name' => $name,
        ], $this->userId());

        return redirect()
            ->route('admin.invoice-designer.index')
            ->with('success', 'បានលុប template «'.$name.'»។');
    }

    /**
     * @return array{0: ?Invoice, 1: array<string, mixed>}
     */
    private function resolveBundle(int $invoiceId): array
    {
        $invoice = $invoiceId > 0 ? Invoice::query()->find($invoiceId) : null;

        return [$invoice, $invoice ? $this->context->forInvoiceBundle($invoice) : $this->context->sampleBundle()];
    }

    /**
     * @return array<int, array{key: string, label: string}>
     */
    private function chips(): array
    {
        $labels = [];

        foreach ((array) config('invoice_designer.placeholders', []) as $group) {
            foreach ((array) ($group['items'] ?? []) as $key => $label) {
                $labels[(string) $key] = (string) $label;
            }
        }

        $chips = [];

        foreach ((array) config('invoice_designer.chips', []) as $key) {
            $chips[] = ['key' => (string) $key, 'label' => $labels[(string) $key] ?? (string) $key];
        }

        return $chips;
    }

    private function userId(): ?int
    {
        return Auth::id() !== null ? (int) Auth::id() : null;
    }
}
