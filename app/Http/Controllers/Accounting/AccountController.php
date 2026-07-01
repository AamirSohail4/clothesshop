<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Http\Requests\Accounting\StoreExpenseRequest;
use App\Services\Accounting\AccountingReportService;
use App\Services\Accounting\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class AccountController extends Controller
{
    public function __construct(
        protected AccountingReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $balance = $this->reportService->globalLedgerBalance();

        return view('accounting.accounts', [
            'accounts' => $this->reportService->accountsWithBalances(),
            'balance' => $balance,
        ]);
    }
}
