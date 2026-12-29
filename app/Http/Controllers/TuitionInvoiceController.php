<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\InvoiceDesigner\DocumentContext;
use App\Services\InvoiceDesigner\InvoiceDocumentPdf;
use App\Services\InvoiceDesigner\InvoiceTemplateService;
use App\Services\Tuition\AuditLogger;
use App\Services\Tuition\TuitionCatalog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class TuitionInvoiceController extends Controller
{
    public function __construct(
        private readonly TuitionCatalog $catalog,
        private readonly DocumentContext $context,
        private readonly InvoiceTemplateService $templates,
        private readonly InvoiceDocumentPdf $documents,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request)
    {
        $status = (string) $request->query('status', '');

        $invoices = Invoice::query()
            ->with(['student', 'items', 'status', 'payments', 'latestTransaction'])
            ->when($status === 'pending', fn ($query) => $query->whereIn('status_id', $this->catalog->openStatusIds()))
            ->when($status === 'paid', fn ($query) => $query->where('status_id', $this->catalog->statusId('paid')))
            ->when($status === 'cancelled', fn ($query) => $query->where('status_id', $this->catalog->statusId('cancelled')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%'.mb_strtolower($request->string('search')->toString()).'%';

                $query->where(function ($invoiceQuery) use ($search) {
                    $invoiceQuery->whereRaw('LOWER(invoice_number) LIKE ?', [$search])
                        ->orWhereHas('student', function ($studentQuery) use ($search) {
                            $studentQuery->whereRaw('LOWER(student_code) LIKE ?', [$search])
                                ->orWhereRaw("LOWER(COALESCE(s_name_kh, '')) LIKE ?", [$search])
                                ->orWhereRaw("LOWER(COALESCE(s_name_en, '')) LIKE ?", [$search]);
                        });
                });
            })
            ->orderByDesc('invoice_id')
            ->paginate(20)
            ->withQueryString();

        return view('layouts.tuition.invoices', compact('invoices', 'status'));
    }

    /**
     * Printable invoice (browser print) using the Invoice Designer default
     * template — the same document as the designer Preview.
     */
    public function print(Request $request, Invoice $invoice): Response
    {
        $template = $this->templates->forPaper('a4');

        abort_if($template === null, 503, 'Invoice Designer template is not set up yet.');

        $html = $this->documents->html($template, $this->context->forInvoiceBundle($invoice), false, [
            'title' => 'Invoice '.$invoice->invoice_number,
            'autoprint' => $request->boolean('autoprint'),
        ]);

        $this->audit->log('invoice.printed', 'invoices', (int) $invoice->invoice_id, [], $this->userId());

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * Invoice PDF (Chrome headless, Dompdf fallback) from the same template.
     */
    public function pdf(Request $request, Invoice $invoice)
    {
        $template = $this->templates->forPaper('a4');

        abort_if($template === null, 503, 'Invoice Designer template is not set up yet.');

        $directory = storage_path('app/temp/invoice-pdf');
        File::ensureDirectoryExists($directory);

        $path = $directory.DIRECTORY_SEPARATOR.'invoice-'.$invoice->invoice_number.'-'.bin2hex(random_bytes(4)).'.pdf';

        $this->documents->generatePdf($template, $this->context->forInvoiceBundle($invoice), $path);

        $this->audit->log('invoice.pdf_downloaded', 'invoices', (int) $invoice->invoice_id, [
            'inline' => $request->boolean('inline'),
        ], $this->userId());

        $filename = 'Invoice-'.$invoice->invoice_number.'.pdf';

        if ($request->boolean('inline')) {
            return response()->file($path, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
            ])->deleteFileAfterSend(true);
        }

        return response()->download($path, $filename, ['Content-Type' => 'application/pdf'])
            ->deleteFileAfterSend(true);
    }

    private function userId(): ?int
    {
        return Auth::id() !== null ? (int) Auth::id() : null;
    }
}
