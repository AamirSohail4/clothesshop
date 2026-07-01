<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\PurchaseAnalysisReportService;
use App\Services\Reports\ReportDateRangeService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseReportController extends Controller
{
    public function __construct(
        protected ReportDateRangeService $dateRange,
        protected PurchaseAnalysisReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $range = $this->dateRange->resolve($request);

        return view('reports.purchases', [
            'range' => $range,
            'presets' => $this->dateRange->presets(),
            'report' => $this->reportService->build(
                $range['date_from'],
                $range['date_to'],
                $range['group_by'],
            ),
        ]);
    }
}
