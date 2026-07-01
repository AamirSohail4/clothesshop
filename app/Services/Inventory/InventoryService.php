<?php

namespace App\Services\Inventory;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    /**
     * @return array{search: string, warehouse_id: string, stock_status: string, category_id: string}
     */
    public function overviewFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'warehouse_id' => (string) $request->query('warehouse_id', ''),
            'stock_status' => (string) $request->query('stock_status', ''),
            'category_id' => (string) $request->query('category_id', ''),
        ];
    }

    public function overviewQuery(Request $request): Builder
    {
        $filters = $this->overviewFilters($request);
        $warehouseId = $filters['warehouse_id'] !== '' ? (int) $filters['warehouse_id'] : null;

        $query = Product::query()
            ->with(['category:id,name', 'unit:id,name,abbreviation', 'saleUnit:id,name,abbreviation']);

        if ($warehouseId) {
            $query->with(['stockLevels' => fn ($q) => $q->where('warehouse_id', $warehouseId)]);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        if ($filters['category_id'] !== '') {
            $query->where('product_category_id', (int) $filters['category_id']);
        }

        if ($warehouseId) {
            $this->applyWarehouseStockStatusFilter($query, $warehouseId, $filters['stock_status']);
        } elseif ($filters['stock_status'] === 'out') {
            $query->where('current_stock', '<=', 0);
        } elseif ($filters['stock_status'] === 'low') {
            $query->where('current_stock', '>', 0)
                ->whereColumn('current_stock', '<=', 'min_stock')
                ->where('min_stock', '>', 0);
        } elseif ($filters['stock_status'] === 'ok') {
            $query->where(function (Builder $q) {
                $q->where('current_stock', '>', 0)
                    ->where(function (Builder $inner) {
                        $inner->where('min_stock', '<=', 0)
                            ->orWhereColumn('current_stock', '>', 'min_stock');
                    });
            });
        }

        return $query->orderBy('name');
    }

    protected function applyWarehouseStockStatusFilter(Builder $query, int $warehouseId, string $status): void
    {
        if ($status === '') {
            return;
        }

        if ($status === 'out') {
            $query->where(function (Builder $q) use ($warehouseId) {
                $q->whereDoesntHave('stockLevels', fn (Builder $lq) => $lq->where('warehouse_id', $warehouseId))
                    ->orWhereHas('stockLevels', fn (Builder $lq) => $lq
                        ->where('warehouse_id', $warehouseId)
                        ->where('quantity', '<=', 0));
            });

            return;
        }

        if ($status === 'low') {
            $query->whereExists(function ($sub) use ($warehouseId) {
                $sub->select(DB::raw(1))
                    ->from('stock_levels')
                    ->whereColumn('stock_levels.product_id', 'products.id')
                    ->where('stock_levels.warehouse_id', $warehouseId)
                    ->where('stock_levels.quantity', '>', 0)
                    ->whereColumn('stock_levels.quantity', '<=', 'products.min_stock')
                    ->where('products.min_stock', '>', 0);
            });

            return;
        }

        if ($status === 'ok') {
            $query->whereExists(function ($sub) use ($warehouseId) {
                $sub->select(DB::raw(1))
                    ->from('stock_levels')
                    ->whereColumn('stock_levels.product_id', 'products.id')
                    ->where('stock_levels.warehouse_id', $warehouseId)
                    ->where(function ($q) {
                        $q->where('products.min_stock', '<=', 0)
                            ->orWhereColumn('stock_levels.quantity', '>', 'products.min_stock');
                    })
                    ->where('stock_levels.quantity', '>', 0);
            });
        }
    }

    public function paginatedOverview(Request $request): LengthAwarePaginator
    {
        return $this->overviewQuery($request)->paginate(20)->withQueryString();
    }

    public function quantityForProduct(Product $product, ?int $warehouseId): float
    {
        if ($warehouseId) {
            $level = $product->stockLevels->first();

            return (float) ($level?->quantity ?? 0);
        }

        return (float) $product->current_stock;
    }

    /**
     * @return array{search: string, product_id: string, type: string, date_from: string, date_to: string, warehouse_id: string}
     */
    public function historyFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'product_id' => (string) $request->query('product_id', ''),
            'type' => (string) $request->query('type', ''),
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
            'warehouse_id' => (string) $request->query('warehouse_id', ''),
        ];
    }

    public function historyQuery(Request $request): Builder
    {
        $filters = $this->historyFilters($request);

        $query = StockMovement::query()
            ->with([
                'product:id,name,sku,unit_id',
                'product.unit:id,abbreviation',
                'warehouse:id,name',
                'user:id,name',
            ])
            ->orderByDesc('moved_at')
            ->orderByDesc('id');

        if ($filters['product_id'] !== '') {
            $query->where('product_id', (int) $filters['product_id']);
        }

        if ($filters['warehouse_id'] !== '') {
            $query->where('warehouse_id', (int) $filters['warehouse_id']);
        }

        if ($filters['type'] === 'IN') {
            $query->whereIn('type', [
                StockMovementType::PurchaseIn,
                StockMovementType::Return,
                StockMovementType::CancelReversal,
            ]);
        } elseif ($filters['type'] === 'OUT') {
            $query->where('type', StockMovementType::SaleOut);
        } elseif ($filters['type'] === 'ADJUSTMENT') {
            $query->where('type', StockMovementType::Adjustment);
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('moved_at', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('moved_at', '<=', $filters['date_to']);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                    ->orWhereHas('product', fn (Builder $pq) => $pq
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%"));
            });
        }

        return $query;
    }

    public function paginatedHistory(Request $request): LengthAwarePaginator
    {
        return $this->historyQuery($request)->paginate(25)->withQueryString();
    }

    /**
     * @return array{total_products: int, out_of_stock: int, low_stock: int, total_units: float}
     */
    public function dashboardStats(?int $warehouseId = null): array
    {
        if ($warehouseId) {
            return $this->warehouseStats($warehouseId);
        }

        $totalProducts = Product::query()->active()->count();
        $outOfStock = Product::query()->active()->where('current_stock', '<=', 0)->count();
        $lowStock = Product::query()->active()
            ->where('current_stock', '>', 0)
            ->where('min_stock', '>', 0)
            ->whereColumn('current_stock', '<=', 'min_stock')
            ->count();
        $totalUnits = (float) Product::query()->active()->sum('current_stock');

        return [
            'total_products' => $totalProducts,
            'out_of_stock' => $outOfStock,
            'low_stock' => $lowStock,
            'total_units' => $totalUnits,
        ];
    }

    /**
     * @return array{total_products: int, out_of_stock: int, low_stock: int, total_units: float}
     */
    protected function warehouseStats(int $warehouseId): array
    {
        $products = Product::query()
            ->active()
            ->with(['stockLevels' => fn ($q) => $q->where('warehouse_id', $warehouseId)])
            ->get(['id', 'min_stock']);

        $outOfStock = 0;
        $lowStock = 0;
        $totalUnits = 0.0;

        foreach ($products as $product) {
            $qty = (float) ($product->stockLevels->first()?->quantity ?? 0);
            $totalUnits += $qty;
            $status = $product->stockStatus($qty);

            if ($status === 'out') {
                $outOfStock++;
            } elseif ($status === 'low') {
                $lowStock++;
            }
        }

        return [
            'total_products' => $products->count(),
            'out_of_stock' => $outOfStock,
            'low_stock' => $lowStock,
            'total_units' => $totalUnits,
        ];
    }

    public function warehouses(): Collection
    {
        return Warehouse::query()->active()->orderBy('name')->get(['id', 'name', 'is_default']);
    }
}
