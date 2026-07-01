<?php

namespace App\Services\Sales;

use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Models\Sale;
use Illuminate\Support\Collection;

class SalesDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function getStats(): array
    {
        $activeSales = Sale::query()
            ->whereNotIn('status', [SaleStatus::Draft, SaleStatus::Cancelled]);

        $todaySales = (clone $activeSales)
            ->whereDate('sale_date', today())
            ->sum('grand_total');

        $monthlySales = (clone $activeSales)
            ->whereMonth('sale_date', now()->month)
            ->whereYear('sale_date', now()->year)
            ->sum('grand_total');

        $pendingPayments = Sale::query()
            ->whereNotIn('status', [SaleStatus::Draft, SaleStatus::Cancelled])
            ->sum('balance_due');

        $creditSales = Sale::query()
            ->whereNotIn('status', [SaleStatus::Draft, SaleStatus::Cancelled])
            ->where(function ($query) {
                $query->where('payment_mode', PaymentMode::Credit)
                    ->orWhereColumn('paid_amount', '<', 'grand_total');
            })
            ->sum('grand_total');

        $paidInvoices = Sale::query()
            ->whereNotIn('status', [SaleStatus::Draft, SaleStatus::Cancelled])
            ->where(function ($query) {
                $query->where('status', SaleStatus::Paid)
                    ->orWhereColumn('paid_amount', '>=', 'grand_total');
            })
            ->count();

        $unpaidInvoices = Sale::query()
            ->whereNotIn('status', [SaleStatus::Draft, SaleStatus::Cancelled])
            ->whereColumn('paid_amount', '<', 'grand_total')
            ->count();

        return [
            'today_sales' => (float) $todaySales,
            'monthly_sales' => (float) $monthlySales,
            'pending_payments' => (float) ($pendingPayments ?? 0),
            'credit_sales' => (float) $creditSales,
            'paid_invoices' => (int) $paidInvoices,
            'unpaid_invoices' => (int) $unpaidInvoices,
        ];
    }

    public function getRecentSales(int $limit = 10): Collection
    {
        return Sale::query()
            ->with(['customer:id,name', 'creator:id,name'])
            ->latest('sale_date')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
