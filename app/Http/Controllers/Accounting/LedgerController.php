<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\Accounting\AccountingReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerController extends Controller
{
    public function __construct(
        protected AccountingReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        return view('accounting.ledger', [
            'entries' => $this->reportService->paginatedLedger($request),
            'filters' => $this->reportService->ledgerFilters($request),
            'accounts' => $this->reportService->accountsWithBalances(),
            'balance' => $this->reportService->globalLedgerBalance(),
        ]);
    }
}
