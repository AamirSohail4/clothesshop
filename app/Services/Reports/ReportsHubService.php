<?php

namespace App\Services\Reports;

use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Services\Accounting\AccountingReportService;
use Illuminate\Support\Facades\DB;

class ReportsHubService
{
    public function __construct(
        protected AccountingReportService $accountingReportService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function snapshot(string $dateFrom, string $dateTo): array
    {
        $saleStatuses = $this->activeSaleStatuses();
        $pnl = $this->accountingReportService->profitAndLoss($dateFrom, $dateTo);

        $salesTotal = (float) Sale::query()
            ->whereBetween('sale_date', [$dateFrom, $dateTo])
            ->whereIn('status', $saleStatuses)
            ->sum('grand_total');

        $purchaseTotal = (float) Purchase::query()
            ->whereBetween('purchase_date', [$dateFrom, $dateTo])
            ->sum('total_amount');

        $stockValue = (float) DB::table('products')
            ->where('is_active', true)
            ->selectRaw('COALESCE(SUM(current_stock * purchase_price), 0) as value')
            ->value('value');

        $receivables = (float) Customer::query()->sum('balance');
        $payables = (float) Supplier::query()->sum('balance');

        return [
            'net_profit' => $pnl['net_profit'],
            'sales_total' => $salesTotal,
            'purchase_total' => $purchaseTotal,
            'stock_value' => $stockValue,
            'receivables' => $receivables,
            'payables' => $payables,
            'cash_inflow' => $pnl['cash_inflow'] + $pnl['bank_inflow'],
            'cash_outflow' => $pnl['cash_outflow'] + $pnl['bank_outflow'],
        ];
    }

    /**
     * @return list<string>
     */
    protected function activeSaleStatuses(): array
    {
        return [
            SaleStatus::Confirmed->value,
            SaleStatus::Delivered->value,
            SaleStatus::Paid->value,
        ];
    }
}
