<?php

namespace App\Http\Controllers;

use App\Services\Erp\ErpContextService;
use App\Services\Reports\ReportsHubService;
use App\Services\Sales\SalesDashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        protected ErpContextService $erpContext,
        protected SalesDashboardService $salesDashboard,
        protected ReportsHubService $reportsHub,
    ) {}

    public function index(Request $request): View
    {
        $monthStart = now()->startOfMonth()->toDateString();
        $today = now()->toDateString();

        $stats = $this->salesDashboard->getStats();

        return view('home.index', [
            'modules' => $this->erpContext->launcherModules(),
            'quickStats' => [
                'today_sales' => $stats['today_sales'] ?? 0,
                'monthly_sales' => $stats['monthly_sales'] ?? 0,
                'net_profit' => $this->reportsHub->snapshot($monthStart, $today)['net_profit'] ?? 0,
            ],
        ]);
    }
}
