<?php

namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\View\View;

class PurchaseDashboardController extends Controller
{
    public function index(): View
    {
        $monthStart = now()->startOfMonth();

        return view('purchases.dashboard', [
            'stats' => [
                'month_total' => (float) Purchase::query()
                    ->where('purchase_date', '>=', $monthStart)
                    ->sum('total_amount'),
                'month_count' => Purchase::query()
                    ->where('purchase_date', '>=', $monthStart)
                    ->count(),
                'outstanding' => (float) Purchase::query()->sum('remaining_amount'),
                'suppliers' => Supplier::query()->count(),
            ],
            'recent' => Purchase::query()
                ->with('supplier:id,name')
                ->latest('purchase_date')
                ->limit(8)
                ->get(),
        ]);
    }
}
