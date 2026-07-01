<?php

namespace App\Services\Reports;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockValuationReportService
{
    /**
     * @return array{warehouse_id: string, category_id: string, search: string}
     */
    public function filters(Request $request): array
    {
        return [
            'warehouse_id' => (string) $request->query('warehouse_id', ''),
            'category_id' => (string) $request->query('category_id', ''),
            'search' => trim((string) $request->query('search', '')),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function build(Request $request): array
    {
        $filters = $this->filters($request);
        $warehouseId = $filters['warehouse_id'] !== '' ? (int) $filters['warehouse_id'] : null;

        $summary = $this->summary($warehouseId);
        $byCategory = $this->byCategory($warehouseId);
        $products = $this->productRows($request, $warehouseId);

        return [
            'filters' => $filters,
            'warehouse_id' => $warehouseId,
            'summary' => $summary,
            'by_category' => $byCategory,
            'products' => $products,
            'warehouses' => Warehouse::query()->active()->orderBy('name')->get(['id', 'name']),
            'categories' => ProductCategory::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    /**
     * @return array<string, float|int>
     */
    protected function summary(?int $warehouseId): array
    {
        if ($warehouseId) {
            $row = DB::table('stock_levels')
                ->join('products', 'products.id', '=', 'stock_levels.product_id')
                ->where('stock_levels.warehouse_id', $warehouseId)
                ->where('products.is_active', true)
                ->selectRaw('COALESCE(SUM(stock_levels.quantity), 0) as total_units')
                ->selectRaw('COALESCE(SUM(stock_levels.quantity * products.purchase_price), 0) as cost_value')
                ->selectRaw('COALESCE(SUM(stock_levels.quantity * products.sale_price), 0) as retail_value')
                ->selectRaw('COUNT(DISTINCT products.id) as product_count')
                ->first();

            $units = (float) ($row->total_units ?? 0);
            $cost = (float) ($row->cost_value ?? 0);
            $retail = (float) ($row->retail_value ?? 0);
        } else {
            $row = DB::table('products')
                ->where('is_active', true)
                ->selectRaw('COALESCE(SUM(current_stock), 0) as total_units')
                ->selectRaw('COALESCE(SUM(current_stock * purchase_price), 0) as cost_value')
                ->selectRaw('COALESCE(SUM(current_stock * sale_price), 0) as retail_value')
                ->selectRaw('COUNT(*) as product_count')
                ->first();

            $units = (float) ($row->total_units ?? 0);
            $cost = (float) ($row->cost_value ?? 0);
            $retail = (float) ($row->retail_value ?? 0);
        }

        return [
            'product_count' => (int) ($row->product_count ?? 0),
            'total_units' => $units,
            'cost_value' => round($cost, 2),
            'retail_value' => round($retail, 2),
            'potential_profit' => round($retail - $cost, 2),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function byCategory(?int $warehouseId): array
    {
        if ($warehouseId) {
            return DB::table('stock_levels')
                ->join('products', 'products.id', '=', 'stock_levels.product_id')
                ->leftJoin('product_categories', 'product_categories.id', '=', 'products.product_category_id')
                ->where('stock_levels.warehouse_id', $warehouseId)
                ->where('products.is_active', true)
                ->groupBy('products.product_category_id', 'product_categories.name')
                ->selectRaw('product_categories.name as category_name')
                ->selectRaw('COALESCE(SUM(stock_levels.quantity * products.purchase_price), 0) as cost_value')
                ->selectRaw('COALESCE(SUM(stock_levels.quantity), 0) as units')
                ->orderByDesc(DB::raw('SUM(stock_levels.quantity * products.purchase_price)'))
                ->get()
                ->map(fn ($row) => [
                    'category' => $row->category_name ?? 'Uncategorized',
                    'units' => (float) $row->units,
                    'cost_value' => round((float) $row->cost_value, 2),
                ])
                ->all();
        }

        return DB::table('products')
            ->leftJoin('product_categories', 'product_categories.id', '=', 'products.product_category_id')
            ->where('products.is_active', true)
            ->groupBy('products.product_category_id', 'product_categories.name')
            ->selectRaw('product_categories.name as category_name')
            ->selectRaw('COALESCE(SUM(products.current_stock * products.purchase_price), 0) as cost_value')
            ->selectRaw('COALESCE(SUM(products.current_stock), 0) as units')
            ->orderByDesc(DB::raw('SUM(products.current_stock * products.purchase_price)'))
            ->get()
            ->map(fn ($row) => [
                'category' => $row->category_name ?? 'Uncategorized',
                'units' => (float) $row->units,
                'cost_value' => round((float) $row->cost_value, 2),
            ])
            ->all();
    }

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator
     */
    protected function productRows(Request $request, ?int $warehouseId)
    {
        $filters = $this->filters($request);

        if ($warehouseId) {
            $query = Product::query()
                ->active()
                ->with(['category:id,name', 'unit:id,abbreviation', 'stockLevels' => fn ($q) => $q->where('warehouse_id', $warehouseId)])
                ->whereHas('stockLevels', fn ($q) => $q->where('warehouse_id', $warehouseId));
        } else {
            $query = Product::query()
                ->active()
                ->with(['category:id,name', 'unit:id,abbreviation'])
                ->where('current_stock', '>', 0);
        }

        if ($filters['search'] !== '') {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($filters['category_id'] !== '') {
            $query->where('product_category_id', (int) $filters['category_id']);
        }

        return $query->orderBy('name')->paginate(25)->withQueryString();
    }

    public function quantityForProduct(Product $product, ?int $warehouseId): float
    {
        if ($warehouseId) {
            return (float) ($product->stockLevels->first()?->quantity ?? 0);
        }

        return (float) $product->current_stock;
    }
}
