<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\Accounting\AccountingReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrialBalanceController extends Controller
{
    public function __construct(
        protected AccountingReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->reportService->reportFilters($request);
        $report = $this->reportService->trialBalance($filters['date_from'], $filters['date_to']);

        return view('accounting.trial-balance', [
            'filters' => $filters,
            'report' => $report,
            'globalBalance' => $this->reportService->globalLedgerBalance(),
        ]);
    }
}
