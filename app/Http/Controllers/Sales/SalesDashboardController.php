<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Services\Sales\SalesDashboardService;
use Illuminate\View\View;

class SalesDashboardController extends Controller
{
    public function __construct(
        protected SalesDashboardService $dashboardService,
    ) {}

    public function index(): View
    {
        return view('sales.dashboard', [
            'stats' => $this->dashboardService->getStats(),
            'recentSales' => $this->dashboardService->getRecentSales(),
        ]);
    }
}
