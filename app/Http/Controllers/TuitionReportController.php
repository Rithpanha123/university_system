<?php

namespace App\Http\Controllers;

use App\Services\Tuition\AuditLogger;
use App\Services\Tuition\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class TuitionReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request)
    {
        [$from, $to] = $this->range($request);

        return view('layouts.tuition.reports', [
            'from' => $from,
            'to' => $to,
            'report' => $this->reports->incomeReport($from, $to),
            'yearly' => $this->reports->yearlyIncome(),
            'paid' => $this->reports->paidStudents($from, $to),
            'unpaid' => $this->reports->unpaidStudents(),
            'shortcuts' => [
                'today' => [now()->startOfDay(), now()->endOfDay(), 'ថ្ងៃនេះ'],
                'month' => [now()->startOfMonth(), now()->endOfDay(), 'ខែនេះ'],
                'year' => [now()->startOfYear(), now()->endOfDay(), 'ឆ្នាំនេះ'],
            ],
        ]);
    }

    public function export(Request $request)
    {
        $type = (string) $request->query('type', 'income');
        [$from, $to] = $this->range($request);

        if ($type === 'unpaid') {
            $path = $this->reports->exportUnpaid();
            $name = 'unpaid-students-'.now()->format('Ymd-His').'.xlsx';
        } elseif ($type === 'paid') {
            $path = $this->reports->exportPaidStudents($from, $to);
            $name = 'paid-students-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx';
        } else {
            $type = 'income';
            $path = $this->reports->exportIncome($from, $to);
            $name = 'tuition-income-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx';
        }

        $this->audit->log('report.exported', 'reports', null, [
            'type' => $type,
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'user_id' => Auth::id(),
        ]);

        return response()->download($path, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function range(Request $request): array
    {
        try {
            $from = $request->filled('from') ? Carbon::parse((string) $request->query('from')) : now()->startOfMonth();
            $to = $request->filled('to') ? Carbon::parse((string) $request->query('to')) : now();
        } catch (Throwable) {
            $from = now()->startOfMonth();
            $to = now();
        }

        if ($from->gt($to)) {
            [$from, $to] = [$to->copy(), $from->copy()];
        }

        return [$from->startOfDay(), $to->endOfDay()];
    }
}
