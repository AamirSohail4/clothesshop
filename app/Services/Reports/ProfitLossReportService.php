<?php

namespace App\Services\Reports;

use App\Enums\SaleStatus;
use App\Models\SaleItem;
use App\Services\Accounting\AccountingReportService;
use Illuminate\Support\Facades\DB;

class ProfitLossReportService
{
    public function __construct(
        protected AccountingReportService $accountingReportService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $dateFrom, string $dateTo): array
    {
        $ledger = $this->accountingReportService->profitAndLoss($dateFrom, $dateTo);
        $operational = $this->operationalMetrics($dateFrom, $dateTo);

        return [
            'ledger' => $ledger,
            'operational' => $operational,
            'net_profit' => $ledger['net_profit'],
            'gross_profit' => $ledger['gross_profit'],
        ];
    }

    /**
     * @return array<string, float|int>
     */
    protected function operationalMetrics(string $dateFrom, string $dateTo): array
    {
        $statuses = [
            SaleStatus::Confirmed->value,
            SaleStatus::Delivered->value,
            SaleStatus::Paid->value,
        ];

        $lineStats = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.sale_date', [$dateFrom, $dateTo])
            ->whereIn('sales.status', $statuses)
            ->whereNull('sale_items.deleted_at')
            ->whereNull('sales.deleted_at')
            ->selectRaw('COALESCE(SUM(sale_items.line_total), 0) as revenue')
            ->selectRaw('COALESCE(SUM(sale_items.quantity * sale_items.cost_price), 0) as cogs')
            ->selectRaw('COUNT(DISTINCT sales.id) as invoice_count')
            ->first();

        $revenue = (float) ($lineStats->revenue ?? 0);
        $cogs = (float) ($lineStats->cogs ?? 0);
        $margin = round($revenue - $cogs, 2);
        $marginPercent = $revenue > 0 ? round(($margin / $revenue) * 100, 1) : 0.0;

        $expenseTotal = (float) DB::table('expenses')
            ->whereBetween('expense_date', [$dateFrom, $dateTo])
            ->sum('amount');

        return [
            'sales_revenue' => $revenue,
            'cost_of_goods' => $cogs,
            'gross_margin' => $margin,
            'margin_percent' => $marginPercent,
            'invoice_count' => (int) ($lineStats->invoice_count ?? 0),
            'expense_total' => $expenseTotal,
        ];
    }
}
