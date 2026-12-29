<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ReportTemplate;
use App\Services\InvoiceDesigner\InvoiceMediaStore;
use App\Services\ReportDesigner\ReportDocumentRenderer;
use App\Services\ReportDesigner\ReportLayoutFactory;
use App\Services\ReportDesigner\ReportTemplateService;
use App\Services\Reports\PaymentReportService;
use App\Services\Tuition\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Admin → Report Designer (visual box/button editor, no HTML).
 *
 * Admin chooses the layout of the payment report Excel: Header (logo, school,
 * title, period), Body (which columns, their order / label / width and the
 * table header colour) and Footer (prepared / checked / approved, signature,
 * stamp), plus paper size, orientation and margins.
 *
 * Editing is restricted to the Admin role (routes/web.php) + the
 * report_designer feature. The browser only sends the structured layout; the
 * server normalises / sanitises it and renders the preview HTML itself, so the
 * Live Preview, Print and the Excel export always use the same design.
 * Changing a template never rewrites a payment that was already recorded.
 */
class ReportDesignerController extends Controller
{
    public function __construct(
        private readonly ReportTemplateService $templates,
        private readonly PaymentReportService $reports,
        private readonly ReportDocumentRenderer $renderer,
        private readonly InvoiceMediaStore $media,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): View
    {
        $this->templates->ensureSeeded($this->userId());

        return view('layouts.admin.report-designer.index', [
            'templates' => $this->templates->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:'.(int) config('report_designer.limits.name', 100)],
        ]);

        $defaults = (array) config('report_designer.defaults', []);

        $template = $this->templates->create([
            'name' => $validated['name'],
            'paper_size' => $defaults['paper_size'] ?? 'A4',
            'orientation' => $defaults['orientation'] ?? 'landscape',
            'custom_width_mm' => $defaults['custom_width_mm'] ?? 297,
            'custom_height_mm' => $defaults['custom_height_mm'] ?? 210,
            'margin_top' => $defaults['margin_top'] ?? 10,
            'margin_right' => $defaults['margin_right'] ?? 10,
            'margin_bottom' => $defaults['margin_bottom'] ?? 10,
            'margin_left' => $defaults['margin_left'] ?? 10,
        ], $this->userId());

        $this->audit->log('report_designer.template_created', 'report_templates', (int) $template->report_template_id, [
            'name' => $template->name,
        ], $this->userId());

        return redirect()
            ->route('admin.report-designer.edit', ['template' => $template->report_template_id])
            ->with('success', 'បានបង្កើត template ថ្មី។');
    }

    public function edit(Request $request, ReportTemplate $template): View
    {
        $period = $this->period($request);
        $date = $this->date($request);
        $report = $this->reportFor($period, $date);

        $initialHtml = $this->renderer->render($template, $report, [
            'mode' => 'preview',
            'preview' => true,
        ]);

        $designerConfig = [
            'template' => $template->toDesignerArray(),
            'papers' => config('report_designer.papers'),
            'defaults' => config('report_designer.defaults'),
            'limits' => config('report_designer.limits'),
            'fonts' => ['khmer' => $this->renderer->khmerFontUrl()],
            'period' => $period,
            'date' => $date,
            'csrf' => csrf_token(),
            'urls' => [
                'update' => route('admin.report-designer.update', ['template' => $template->report_template_id]),
                'preview' => route('admin.report-designer.preview', ['template' => $template->report_template_id]),
                'print' => route('admin.report-designer.print', ['template' => $template->report_template_id]),
                'upload' => route('admin.report-designer.upload', ['template' => $template->report_template_id]),
                'media' => route('admin.report-designer.media', ['file' => '__FILE__']),
                'index' => route('admin.report-designer.index'),
            ],
        ];

        return view('layouts.admin.report-designer.edit', [
            'template' => $template,
            'initialHtml' => $initialHtml,
            'report' => $report,
            'designerConfig' => $designerConfig,
        ]);
    }

    /**
     * Save (JSON). The normalised template is returned so the browser shows
     * exactly what was stored.
     */
    public function update(Request $request, ReportTemplate $template): JsonResponse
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

        $this->audit->log('report_designer.template_updated', 'report_templates', (int) $template->report_template_id, [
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
    public function preview(Request $request, ReportTemplate $template): JsonResponse
    {
        $draft = $this->templates->draft($template, $request->all());
        $report = $this->reportFor($this->period($request), $this->date($request));

        $html = $this->renderer->render($draft, $report, [
            'mode' => 'preview',
            'preview' => true,
        ]);

        return response()->json(['ok' => true, 'html' => $html]);
    }

    /**
     * Print: the saved design as a standalone page (?autoprint=1 opens the
     * browser print dialog) — the same document as the Live Preview.
     */
    public function print(Request $request, ReportTemplate $template): Response
    {
        $report = $this->reportFor($this->period($request), $this->date($request));

        $html = $this->renderer->render($template, $report, [
            'mode' => 'print',
            'preview' => false,
            'autoprint' => $request->boolean('autoprint'),
        ]);

        $this->audit->log('report_designer.printed', 'report_templates', (int) $template->report_template_id, [
            'period' => $report['period'],
        ], $this->userId());

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Image upload for Logo / ហត្ថលេខា / ត្រា / custom images.
     */
    public function upload(Request $request, ReportTemplate $template): JsonResponse
    {
        $request->validate([
            'slot' => ['required', 'string', 'regex:/^[A-Za-z0-9_\-]{2,30}$/'],
            'file' => ['required', 'file', 'max:'.(int) config('invoice_designer.uploads.max_kb', 1536)],
        ]);

        $slot = (string) $request->input('slot');

        if (! in_array($slot, ReportLayoutFactory::UPLOAD_KEYS, true) && ! str_starts_with($slot, 'blk_')) {
            return response()->json(['ok' => false, 'message' => 'ទីតាំង Upload មិនត្រឹមត្រូវ។'], 422);
        }

        $stored = $this->media->store($request->file('file'));

        if ($stored === null) {
            return response()->json(['ok' => false, 'message' => 'សូមជ្រើសរូបភាព PNG, JPG ឬ WEBP តែប៉ុណ្ណោះ។'], 422);
        }

        $this->audit->log('report_designer.upload', 'report_templates', (int) $template->report_template_id, [
            'slot' => $slot,
            'file' => $stored['file'],
            'size' => $stored['size'],
        ], $this->userId());

        return response()->json([
            'ok' => true,
            'fileId' => $stored['file'],
            'url' => route('admin.report-designer.media', ['file' => $stored['file']]),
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

    public function duplicate(ReportTemplate $template): RedirectResponse
    {
        $copy = $this->templates->duplicate($template, $this->userId());

        $this->audit->log('report_designer.template_duplicated', 'report_templates', (int) $copy->report_template_id, [
            'from' => (int) $template->report_template_id,
            'name' => $copy->name,
        ], $this->userId());

        return redirect()
            ->route('admin.report-designer.index')
            ->with('success', 'បានចម្លង template «'.$copy->name.'»។');
    }

    public function setDefault(ReportTemplate $template): RedirectResponse
    {
        $this->templates->setDefault($template, $this->userId());

        $this->audit->log('report_designer.template_default', 'report_templates', (int) $template->report_template_id, [
            'name' => $template->name,
        ], $this->userId());

        return redirect()
            ->route('admin.report-designer.index')
            ->with('success', 'បានកំណត់ «'.$template->name.'» ជា template លំនាំដើម។');
    }

    public function destroy(ReportTemplate $template): RedirectResponse
    {
        $name = (string) $template->name;
        $id = (int) $template->report_template_id;

        $this->templates->delete($template);

        $this->audit->log('report_designer.template_deleted', 'report_templates', $id, [
            'name' => $name,
        ], $this->userId());

        return redirect()
            ->route('admin.report-designer.index')
            ->with('success', 'បានលុប template «'.$name.'»។');
    }

    /**
     * Preview period of the designer (day / month / year / card_fee).
     */
    private function period(Request $request): string
    {
        $period = (string) $request->input('period', 'month');

        return in_array($period, ['day', 'month', 'year', 'card_fee'], true) ? $period : 'month';
    }

    /**
     * Report bundle for the selected preview period. "card_fee" previews the
     * students who paid the card fee (all time).
     *
     * @return array<string, mixed>
     */
    private function reportFor(string $period, string $date): array
    {
        return $period === 'card_fee'
            ? $this->reports->cardFeeReport(null, null)
            : $this->reports->build($period, $date);
    }

    private function date(Request $request): string
    {
        $date = trim((string) $request->input('date', ''));

        if (preg_match('/^\d{4}-\d{2}$/', $date) === 1) {
            $date .= '-01';
        }

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 ? $date : now()->toDateString();
    }

    private function userId(): ?int
    {
        return Auth::id() !== null ? (int) Auth::id() : null;
    }
}
