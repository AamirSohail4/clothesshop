<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\CashFlowReportService;
use App\Services\Reports\ReportDateRangeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashFlowReportController extends Controller
{
    public function __construct(
        protected ReportDateRangeService $dateRange,
        protected CashFlowReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $range = $this->dateRange->resolve($request);

        return view('reports.cash-flow', [
            'range' => $range,
            'presets' => $this->dateRange->presets(),
            'report' => $this->reportService->build($range['date_from'], $range['date_to']),
        ]);
    }
}
