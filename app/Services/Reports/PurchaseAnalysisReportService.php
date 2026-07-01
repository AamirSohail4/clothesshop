<?php

namespace App\Services\Reports;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PurchaseAnalysisReportService
{
    /**
     * @return array<string, mixed>
     */
    public function build(string $dateFrom, string $dateTo, string $groupBy = 'day'): array
    {
        $base = Purchase::query()->whereBetween('purchase_date', [$dateFrom, $dateTo]);

        $totals = (clone $base)
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(paid_amount), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(remaining_amount), 0) as remaining_amount')
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END), 0) as paid_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN payment_status = 'unpaid' THEN 1 ELSE 0 END), 0) as unpaid_count")
            ->first();

        return [
            'summary' => [
                'total_amount' => (float) ($totals->total_amount ?? 0),
                'paid_amount' => (float) ($totals->paid_amount ?? 0),
                'remaining_amount' => (float) ($totals->remaining_amount ?? 0),
                'invoice_count' => (int) ($totals->invoice_count ?? 0),
                'paid_count' => (int) ($totals->paid_count ?? 0),
                'unpaid_count' => (int) ($totals->unpaid_count ?? 0),
            ],
            'timeline' => $this->timeline($dateFrom, $dateTo, $groupBy),
            'top_products' => $this->topProducts($dateFrom, $dateTo),
            'top_suppliers' => $this->topSuppliers($dateFrom, $dateTo),
            'recent_purchases' => $this->recentPurchases($dateFrom, $dateTo),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function timeline(string $dateFrom, string $dateTo, string $groupBy): array
    {
        $format = $groupBy === 'month' ? '%Y-%m' : '%Y-%m-%d';
        $labelFormat = $groupBy === 'month' ? 'M Y' : 'd M Y';

        return Purchase::query()
            ->whereBetween('purchase_date', [$dateFrom, $dateTo])
            ->selectRaw("DATE_FORMAT(purchase_date, '{$format}') as period")
            ->selectRaw('COUNT(*) as invoices')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total')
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
        return PurchaseItem::query()
            ->select([
                'purchase_items.product_id',
                'purchase_items.product_name',
                'purchase_items.product_sku',
            ])
            ->selectRaw('SUM(purchase_items.quantity) as quantity')
            ->selectRaw('SUM(purchase_items.subtotal) as amount')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->whereBetween('purchases.purchase_date', [$dateFrom, $dateTo])
            ->groupBy('purchase_items.product_id', 'purchase_items.product_name', 'purchase_items.product_sku')
            ->orderByDesc(DB::raw('SUM(purchase_items.subtotal)'))
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'product_name' => $row->product_name,
                'product_sku' => $row->product_sku,
                'quantity' => (float) $row->quantity,
                'amount' => (float) $row->amount,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function topSuppliers(string $dateFrom, string $dateTo, int $limit = 10): array
    {
        return Purchase::query()
            ->select('supplier_id')
            ->selectRaw('COUNT(*) as invoices')
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total')
            ->with('supplier:id,name')
            ->whereBetween('purchase_date', [$dateFrom, $dateTo])
            ->groupBy('supplier_id')
            ->orderByDesc(DB::raw('SUM(total_amount)'))
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'supplier_name' => $row->supplier?->name ?? 'Unknown',
                'invoices' => (int) $row->invoices,
                'total' => (float) $row->total,
            ])
            ->all();
    }

    /**
     * @return Collection<int, Purchase>
     */
    protected function recentPurchases(string $dateFrom, string $dateTo): Collection
    {
        return Purchase::query()
            ->with('supplier:id,name')
            ->whereBetween('purchase_date', [$dateFrom, $dateTo])
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->limit(20)
            ->get();
    }
}
