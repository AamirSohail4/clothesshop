<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Supplier;
use App\Services\Accounting\AccountingReportService;
use Illuminate\View\View;

class AccountsDashboardController extends Controller
{
    public function __construct(
        protected AccountingReportService $reportService,
    ) {}

    public function index(): View
    {
        $from = now()->startOfMonth()->toDateString();
        $to = now()->toDateString();
        $pnl = $this->reportService->profitAndLoss($from, $to);
        $balance = $this->reportService->globalLedgerBalance();

        return view('accounting.dashboard', [
            'stats' => [
                'cash' => (float) (Account::query()->where('code', 'cash')->value('current_balance') ?? 0),
                'bank' => (float) (Account::query()->where('code', 'bank')->value('current_balance') ?? 0),
                'receivables' => (float) Customer::query()->sum('balance'),
                'payables' => (float) Supplier::query()->sum('balance'),
                'net_profit' => $pnl['net_profit'],
                'balanced' => $balance['balanced'],
            ],
        ]);
    }
}
