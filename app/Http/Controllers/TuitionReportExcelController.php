<?php

namespace App\Http\Controllers;

use App\Services\ReportDesigner\ReportTemplateService;
use App\Services\Reports\PaymentReportExcel;
use App\Services\Reports\PaymentReportService;
use App\Services\Tuition\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Payment report Excel export (Admin designs it, Admin + Cashier download it).
 *
 * The report is chosen by period — day, month, year or a date range — and the
 * workbook is built from the Admin's Report Designer template, so the file
 * looks exactly like the Live Preview. Cancelled payments are never counted
 * and USD / KHR stay separated. Nothing is written to the database except the
 * audit log entry.
 */
class TuitionReportExcelController extends Controller
{
    public function __construct(
        private readonly PaymentReportService $reports,
        private readonly ReportTemplateService $templates,
        private readonly PaymentReportExcel $excel,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Small page with two forms: the payment report (day / month / year /
     * range) and the students who already paid the card fee.
     */
    public function index(Request $request): View
    {
        [$period, $date, $from, $to] = $this->params($request);
        $report = $this->reports->build($period, $date, $from, $to);

        $cardFrom = $this->dateParam($request->query('card_from'));
        $cardTo = $this->dateParam($request->query('card_to'));
        $card = $this->reports->cardFeeReport($cardFrom, $cardTo);

        return view('layouts.tuition.report-export', [
            'period' => $period,
            'date' => $date,
            'from' => $from,
            'to' => $to,
            'report' => $report,
            'cardFrom' => $cardFrom,
            'cardTo' => $cardTo,
            'card' => $card,
            'template' => $this->templates->defaultTemplate(),
        ]);
    }

    /**
     * Students who already paid the student-card fee (ថ្លៃធ្វើកាត) — Excel
     * built from the same Report Designer template.
     */
    public function downloadCardFee(Request $request): Response
    {
        $cardFrom = $this->dateParam($request->query('card_from'));
        $cardTo = $this->dateParam($request->query('card_to'));

        $report = $this->reports->cardFeeReport($cardFrom, $cardTo);
        $template = $this->templates->forExport();
        $path = $this->excel->export($template, $report);

        $this->audit->log('report.exported', 'reports', null, [
            'type' => 'card_fee_excel',
            'format' => 'xlsx',
            'from' => $cardFrom,
            'to' => $cardTo,
            'students' => $report['counts']['students'],
            'user_id' => Auth::id(),
        ]);

        return response()->download($path, $this->excel->fileName($report).'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function download(Request $request): Response
    {
        [$period, $date, $from, $to] = $this->params($request);
        $report = $this->reports->build($period, $date, $from, $to);

        $template = $this->templates->forExport();
        $path = $this->excel->export($template, $report);

        $this->audit->log('report.exported', 'reports', null, [
            'type' => 'payment_excel',
            'format' => 'xlsx',
            'period' => $period,
            'from' => $report['from']->toDateString(),
            'to' => $report['to']->toDateString(),
            'user_id' => Auth::id(),
        ]);

        return response()->download($path, $this->excel->fileName($report).'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * Strict Y-m-d query value, or null (= no bound, i.e. all time).
     */
    private function dateParam(mixed $value): ?string
    {
        $value = trim((string) $value);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1 ? $value : null;
    }

    /**
     * @return array{0: string, 1: string, 2: ?string, 3: ?string}
     */
    private function params(Request $request): array
    {
        $period = (string) $request->query('period', 'day');
        $period = in_array($period, PaymentReportService::PERIODS, true) ? $period : 'day';

        $date = trim((string) $request->query('date', ''));
        $date = preg_match('/^\d{4}(-\d{2}(-\d{2})?)?$/', $date) ? $date : now()->toDateString();

        // The period picker uses a date input: normalise "YYYY-MM" / "YYYY" so
        // the field is always a full date.
        if (strlen($date) === 7) {
            $date .= '-01';
        } elseif (strlen($date) === 4) {
            $date .= '-01-01';
        }

        $from = trim((string) $request->query('from', ''));
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : null;

        $to = trim((string) $request->query('to', ''));
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : null;

        if ($period === 'range' && ($from === null || $to === null)) {
            $from = $from ?? now()->startOfMonth()->toDateString();
            $to = $to ?? now()->toDateString();
        }

        // The picker always submits all fields: only a range uses from / to.
        if ($period !== 'range') {
            $from = null;
            $to = null;
        }

        return [$period, $date, $from, $to];
    }
}
