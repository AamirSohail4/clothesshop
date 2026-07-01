<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Services\Reports\StockValuationReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockValuationReportController extends Controller
{
    public function __construct(
        protected StockValuationReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        return view('reports.stock-valuation', [
            'report' => $this->reportService->build($request),
        ]);
    }
}
