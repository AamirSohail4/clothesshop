<?php

namespace App\Services\Sales;

use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Models\Sale;
use App\Models\SaleItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DailySalesReportService
{
    public function resolveDate(Request $request): Carbon
    {
        $date = $request->query('date');

        if (is_string($date) && $date !== '') {
            try {
                return Carbon::parse($date)->startOfDay();
            } catch (\Throwable) {
                // Fall through to today.
            }
        }

        return today();
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Carbon $date): array
    {
        $baseQuery = $this->salesQuery($date);

        $totals = (clone $baseQuery)
            ->selectRaw('COUNT(*) as invoice_count')
            ->selectRaw('COALESCE(SUM(grand_total), 0) as total_sales')
            ->selectRaw('COALESCE(SUM(paid_amount), 0) as paid_amount')
            ->selectRaw('COALESCE(SUM(balance_due), 0) as remaining_amount')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN payment_mode = ? THEN grand_total ELSE 0 END), 0) as credit_sales',
                [PaymentMode::Credit->value]
            )
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN payment_mode != ? THEN grand_total ELSE 0 END), 0) as cash_sales',
                [PaymentMode::Credit->value]
            )
            ->first();

        return [
            'date' => $date,
            'is_today' => $date->isToday(),
            'summary' => [
                'total_sales' => (float) ($totals->total_sales ?? 0),
                'cash_sales' => (float) ($totals->cash_sales ?? 0),
                'credit_sales' => (float) ($totals->credit_sales ?? 0),
                'total_invoices' => (int) ($totals->invoice_count ?? 0),
                'paid_amount' => (float) ($totals->paid_amount ?? 0),
                'remaining_amount' => (float) ($totals->remaining_amount ?? 0),
            ],
            'top_products' => $this->topProducts($date),
            'sales' => $this->salesForDate($date),
        ];
    }

    /**
     * @return list<list<string|int|float>>
     */
    public function excelRows(array $report): array
    {
        /** @var Carbon $date */
        $date = $report['date'];
        $summary = $report['summary'];
        $rows = [
            ['Daily Sales Report'],
            ['Date', $date->format('d M Y')],
            [],
            ['Summary'],
            ['Total Sales', number_format($summary['total_sales'], 2, '.', '')],
            ['Cash Sales', number_format($summary['cash_sales'], 2, '.', '')],
            ['Credit Sales', number_format($summary['credit_sales'], 2, '.', '')],
            ['Total Invoices', $summary['total_invoices']],
            ['Paid Amount', number_format($summary['paid_amount'], 2, '.', '')],
            ['Remaining Amount', number_format($summary['remaining_amount'], 2, '.', '')],
            [],
            ['Top Selling Products'],
            ['#', 'Product', 'SKU', 'Quantity', 'Amount'],
        ];

        foreach ($report['top_products'] as $index => $product) {
            $rows[] = [
                $index + 1,
                $product['product_name'],
                $product['product_sku'],
                number_format($product['quantity'], 3, '.', ''),
                number_format($product['amount'], 2, '.', ''),
            ];
        }

        $rows[] = [];
        $rows[] = ['Invoices'];
        $rows[] = ['Invoice', 'Customer', 'Payment Mode', 'Grand Total', 'Paid', 'Remaining', 'Status'];

        /** @var Collection<int, Sale> $sales */
        $sales = $report['sales'];

        foreach ($sales as $sale) {
            $rows[] = [
                $sale->sale_number,
                $sale->customer?->name ?? 'Walk-in',
                $sale->payment_mode->label(),
                number_format((float) $sale->grand_total, 2, '.', ''),
                number_format((float) $sale->paid_amount, 2, '.', ''),
                number_format((float) $sale->balance_due, 2, '.', ''),
                $sale->status->label(),
            ];
        }

        return $rows;
    }

    protected function salesQuery(Carbon $date): Builder
    {
        return Sale::query()
            ->whereDate('sale_date', $date)
            ->whereNotIn('status', [SaleStatus::Draft, SaleStatus::Cancelled]);
    }

    /**
     * @return Collection<int, Sale>
     */
    protected function salesForDate(Carbon $date): Collection
    {
        return $this->salesQuery($date)
            ->with(['customer:id,name'])
            ->orderBy('sale_number')
            ->get();
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function topProducts(Carbon $date, int $limit = 10): array
    {
        return SaleItem::query()
            ->select([
                'sale_items.product_id',
                'sale_items.product_name',
                'sale_items.product_sku',
            ])
            ->selectRaw('SUM(sale_items.quantity) as total_quantity')
            ->selectRaw('SUM(sale_items.line_total) as total_amount')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereDate('sales.sale_date', $date)
            ->whereNotIn('sales.status', [SaleStatus::Draft->value, SaleStatus::Cancelled->value])
            ->whereNull('sale_items.deleted_at')
            ->whereNull('sales.deleted_at')
            ->groupBy('sale_items.product_id', 'sale_items.product_name', 'sale_items.product_sku')
            ->orderByDesc(DB::raw('SUM(sale_items.quantity)'))
            ->limit($limit)
            ->get()
            ->map(fn ($row) => [
                'product_id' => (int) $row->product_id,
                'product_name' => $row->product_name,
                'product_sku' => $row->product_sku,
                'quantity' => (float) $row->total_quantity,
                'amount' => (float) $row->total_amount,
            ])
            ->all();
    }
}
