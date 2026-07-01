<?php

namespace App\Services\Reports;

use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SalesAnalysisReportService
{
    /**
     * @return array<string, mixed>
     */
    public function build(string $dateFrom, string $dateTo, string $groupBy = 'day'): array
    {
        $statuses = $this->activeStatuses();
        $base = Sale::query()
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->whereIn('status', $statuses);

        $totals = (clone $base)
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(grand_total), 0) as total_sales')
            ->selectRaw('COALESCE(SUM(paid_amount), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(balance_due), 0) as balance_due')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN payment_mode = ? THEN grand_total ELSE 0 END), 0) as credit_sales',
                [PaymentMode::Credit->value]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN payment_mode != ? THEN grand_total ELSE 0 END), 0) as cash_sales',
                [PaymentMode::Credit->value]
            )
            ->first();

        $lineStats = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.sale_date', [$dateFrom, $dateTo])
            ->whereIn('sales.status', $statuses)
            ->whereNull('sale_items.deleted_at')
            ->whereNull('sales.deleted_at')
            ->selectRaw('COALESCE(SUM(sale_items.line_total), 0) as revenue')
            ->selectRaw('COALESCE(SUM(sale_items.quantity * sale_items.cost_price), 0) as cogs')
            ->first();

        $revenue = (float) ($lineStats->revenue ?? 0);
        $cogs = (float) ($lineStats->cogs ?? 0);

        return [
            'summary' => [
                'total_sales' => (float) ($totals->total_sales ?? 0),
                'cash_sales' => (float) ($totals->cash_sales ?? 0),
                'credit_sales' => (float) ($totals->credit_sales ?? 0),
                'invoice_count' => (int) ($totals->invoice_count ?? 0),
                'paid_amount' => (float) ($totals->paid_amount ?? 0),
                'balance_due' => (float) ($totals->balance_due ?? 0),
                'revenue' => $revenue,
                'cogs' => $cogs,
                'gross_margin' => round($revenue - $cogs, 2),
                'margin_percent' => $revenue > 0 ? round((($revenue - $cogs) / $revenue) * 100, 1) : 0.0,
            ],
            'timeline' => $this->timeline($dateFrom, $dateTo, $groupBy),
            'top_products' => $this->topProducts($dateFrom, $dateTo),
            'top_customers' => $this->topCustomers($dateFrom, $dateTo),
            'recent_sales' => $this->recentSales($dateFrom, $dateTo),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function timeline(string $dateFrom, string $dateTo, string $groupBy): array
    {
        $statuses = $this->activeStatuses();
        $format = $groupBy === 'month' ? '%Y-%m' : '%Y-%m-%d';
        $labelFormat = $groupBy === 'month' ? 'M Y' : 'd M Y';

        return Sale::query()
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->whereIn('status', $statuses)
            ->selectRaw("DATE_FORMAT(sale_date, '{$format}') as period")
            ->selectRaw('COUNT(*) as invoices')
            ->selectRaw('COALESCE(SUM(grand_total), 0) as total')
            ->selectRaw('COALESCE(SUM(paid_amount), 0) as paid')
            ->groupBy('period')
            ->orderBy('period')
            ->get()
            ->map(function ($row) use ($labelFormat) {
                $date = $row->period.($labelFormat === 'd M Y' ? '' : '-01');

                return [
                    'period' => $row->period,
                    'label' => \Carbon\Carbon::parse($date)->format($labelFormat),
                    'invoices' => (int) $row->invoices,
                    'total' => (float) $row->total,
                    'paid' => (float) $row->paid,
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function topProducts(string $dateFrom, string $dateTo, int $limit = 10): array
    {
        $statuses = $this->activeStatuses();

        return SaleItem::query()
            ->select([
                'sale_items.product_id',
                'sale_items.product_name',
                'sale_items.product_sku',
            ])
            ->selectRaw('SUM(sale_items.quantity) as quantity')
            ->selectRaw('SUM(sale_items.line_total) as revenue')
            ->selectRaw('SUM(sale_items.quantity * sale_items.cost_price) as cogs')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.sale_date', [$dateFrom, $dateTo])
            ->whereIn('sales.status', $statuses)
            ->whereNull('sale_items.deleted_at')
            ->whereNull('sales.deleted_at')
            ->groupBy('sale_items.product_id', 'sale_items.product_name', 'sale_items.product_sku')
            ->orderByDesc(DB::raw('SUM(sale_items.line_total)'))
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'product_name' => $row->product_name,
                'product_sku' => $row->product_sku,
                'quantity' => (float) $row->quantity,
                'revenue' => (float) $row->revenue,
                'margin' => round((float) $row->revenue - (float) $row->cogs, 2),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function topCustomers(string $dateFrom, string $dateTo, int $limit = 10): array
    {
        $statuses = $this->activeStatuses();

        return Sale::query()
            ->select('customer_id')
            ->selectRaw('COUNT(*) as invoices')
            ->selectRaw('COALESCE(SUM(grand_total), 0) as total')
            ->with('customer:id,name')
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->whereIn('status', $statuses)
            ->whereNotNull('customer_id')
            ->groupBy('customer_id')
            ->orderByDesc(DB::raw('SUM(grand_total)'))
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'customer_name' => $row->customer?->name ?? 'Unknown',
                'invoices' => (int) $row->invoices,
                'total' => (float) $row->total,
            ])
            ->all();
    }

    /**
     * @return Collection<int, Sale>
     */
    protected function recentSales(string $dateFrom, string $dateTo): Collection
    {
        return Sale::query()
            ->with('customer:id,name')
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->whereIn('status', $this->activeStatuses())
            ->orderByDesc('sale_date')
            ->orderByDesc('id')
            ->limit(20)
            ->get();
    }

    /**
     * @return list<string>
     */
    protected function activeStatuses(): array
    {
        return [
            SaleStatus::Confirmed->value,
            SaleStatus::Delivered->value,
            SaleStatus::Paid->value,
        ];
    }
}
