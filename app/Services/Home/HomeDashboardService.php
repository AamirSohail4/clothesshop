<?php

namespace App\Services\Home;

use App\Enums\SaleStatus;
use App\Models\Account;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Purchase;
use App\Services\Erp\ErpModuleManagementService;
use App\Services\Inventory\InventoryService;
use App\Services\Reports\ReportsHubService;
use App\Services\Sales\SalesDashboardService;
use Illuminate\Support\Facades\DB;

class HomeDashboardService
{
    public function __construct(
        protected SalesDashboardService $salesDashboard,
        protected InventoryService $inventoryService,
        protected ReportsHubService $reportsHub,
        protected ErpModuleManagementService $moduleManagement,
    ) {}

    /**
     * @return list<array{label_key: string, value: string, icon: string, variant: string}>
     */
    public function cards(): array
    {
        $layout = business_dashboard_layout();
        $layoutCardIds = config("dashboard.layouts.{$layout}", config('dashboard.layouts.iron_store', []));
        $definitions = config('dashboard.cards', []);
        $usedCardIds = [];
        $cards = [];

        foreach ($layoutCardIds as $cardId) {
            $card = $this->buildCard($cardId, $layout, $definitions);

            if ($card === null) {
                continue;
            }

            $usedCardIds[] = $cardId;
            $cards[] = $card;
        }

        $minCards = (int) config('dashboard.min_cards', 3);

        foreach (config('dashboard.fallback_cards', []) as $cardId) {
            if (count($cards) >= $minCards) {
                break;
            }

            if (in_array($cardId, $usedCardIds, true)) {
                continue;
            }

            $card = $this->buildCard($cardId, $layout, $definitions);

            if ($card === null) {
                continue;
            }

            $usedCardIds[] = $cardId;
            $cards[] = $card;
        }

        return $cards;
    }

    /**
     * @param  array<string, mixed>  $definitions
     * @return array{label_key: string, value: string, icon: string, variant: string}|null
     */
    protected function buildCard(string $cardId, string $layout, array $definitions): ?array
    {
        $definition = $definitions[$cardId] ?? null;

        if (! $definition || ! $this->moduleManagement->isEnabled($definition['module'])) {
            return null;
        }

        $rawValue = $this->resolveValue((string) $definition['value']);
        $labelKey = $definition['labels'][$layout] ?? $definition['labels']['iron_store'] ?? 'home.today_sales';

        return [
            'label_key' => $labelKey,
            'value' => $this->formatValue($rawValue, (string) ($definition['format'] ?? 'text')),
            'icon' => (string) ($definition['icon'] ?? 'bi-graph-up'),
            'variant' => (string) ($definition['variant'] ?? 'primary'),
        ];
    }

    protected function resolveValue(string $resolver): mixed
    {
        return match ($resolver) {
            'sales.today_sales' => $this->salesDashboard->getStats()['today_sales'] ?? 0,
            'sales.monthly_sales' => $this->salesDashboard->getStats()['monthly_sales'] ?? 0,
            'sales.best_seller' => $this->bestSellerName(),
            'purchases.month_total' => (float) Purchase::query()
                ->where('purchase_date', '>=', now()->startOfMonth())
                ->sum('total_amount'),
            'inventory.low_stock' => $this->inventoryService->dashboardStats()['low_stock'] ?? 0,
            'inventory.total_units' => $this->inventoryService->dashboardStats()['total_units'] ?? 0,
            'customers.count' => Customer::query()->count(),
            'accounts.cash' => (float) (Account::query()->where('code', 'cash')->value('current_balance') ?? 0),
            'reports.net_profit' => $this->reportsHub->snapshot(
                now()->startOfMonth()->toDateString(),
                now()->toDateString()
            )['net_profit'] ?? 0,
            default => 0,
        };
    }

    protected function formatValue(mixed $value, string $format): string
    {
        return match ($format) {
            'money' => 'Rs '.number_format((float) $value, 0),
            'number' => number_format((float) $value, 0),
            'decimal' => number_format((float) $value, 0),
            default => (string) $value,
        };
    }

    protected function bestSellerName(): string
    {
        $excludedStatuses = [SaleStatus::Draft->value, SaleStatus::Cancelled->value];

        $productId = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereMonth('sales.sale_date', now()->month)
            ->whereYear('sales.sale_date', now()->year)
            ->whereNotIn('sales.status', $excludedStatuses)
            ->groupBy('sale_items.product_id')
            ->orderByDesc(DB::raw('SUM(sale_items.quantity)'))
            ->value('sale_items.product_id');

        if (! $productId) {
            return '—';
        }

        return Product::query()->whereKey($productId)->value('name') ?? '—';
    }
}
