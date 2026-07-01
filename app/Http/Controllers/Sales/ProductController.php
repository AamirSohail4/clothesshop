<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductUnitService;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        protected StockService $stockService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('q', ''));
        $warehouseId = (int) $request->query('warehouse_id');

        if (! $warehouseId) {
            return response()->json(['data' => []]);
        }

        $products = Product::query()
            ->with(['unit:id,abbreviation', 'saleUnit:id,abbreviation', 'unitConversions.unit:id,abbreviation'])
            ->where('is_active', true)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->orderByRaw(
                    'CASE
                        WHEN barcode = ? THEN 0
                        WHEN sku = ? THEN 1
                        WHEN barcode LIKE ? THEN 2
                        WHEN sku LIKE ? THEN 3
                        WHEN name LIKE ? THEN 4
                        ELSE 5
                    END',
                    [$search, $search, $search.'%', $search.'%', $search.'%']
                );
            }, fn ($query) => $query->orderBy('name'))
            ->limit(30)
            ->get();

        $stockByProduct = $this->stockService->getAvailableQuantities(
            $products->pluck('id')->all(),
            $warehouseId
        );

        return response()->json([
            'data' => $products->map(
                fn (Product $product) => $this->productPayload(
                    $product,
                    $warehouseId,
                    $stockByProduct[$product->id] ?? 0.0
                )
            ),
        ]);
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        $warehouseId = (int) $request->query('warehouse_id');

        if (! $warehouseId) {
            return response()->json(['error' => 'Warehouse required'], 422);
        }

        if (! $product->is_active) {
            return response()->json(['error' => 'Product not available'], 404);
        }

        $product->loadMissing('unit:id,abbreviation');

        return response()->json([
            'product' => $this->productPayload(
                $product,
                $warehouseId,
                $this->stockService->getAvailableQuantity($product->id, $warehouseId)
            ),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function productPayload(Product $product, int $warehouseId, float $currentStock): array
    {
        $minStock = (float) $product->min_stock;
        $unitService = app(ProductUnitService::class);
        $allowedUnits = $unitService->allowedUnits($product);
        $defaultUnitId = (int) $product->unit_id;
        $isOutOfStock = $currentStock <= 0;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'barcode' => $product->barcode ?? '',
            'sale_price' => $unitService->salePricePerUnit($product, $defaultUnitId),
            'sale_unit_price' => null,
            'sale_price_stock_unit' => (float) $product->sale_price,
            'purchase_price' => (float) $product->purchase_price,
            'description' => $product->description ?? '',
            'unit' => $unitService->stockUnitAbbreviation($product),
            'stock_unit' => $unitService->stockUnitAbbreviation($product),
            'default_unit_id' => $defaultUnitId,
            'allowed_units' => $allowedUnits,
            'has_multiple_units' => count($allowedUnits) > 1,
            'sale_unit_factor' => $unitService->unitsPerStock($product, $defaultUnitId),
            'uses_alternate_sale_unit' => $unitService->hasUnitConversions($product),
            'allowed_purchase_units' => $unitService->allowedPurchaseUnits($product),
            'default_purchase_unit_id' => $unitService->defaultPurchaseUnitId($product),
            'purchase_price_per_stock_unit' => (float) $product->purchase_price,
            'purchase_price_per_sale_unit' => $unitService->purchasePricePerUnit($product, $defaultUnitId),
            'current_stock' => $currentStock,
            'stock_quantity' => $currentStock,
            'min_stock' => $minStock,
            'is_out_of_stock' => $isOutOfStock,
            'is_selectable' => ! $isOutOfStock,
            'is_low_stock' => ! $isOutOfStock && $minStock > 0 && $currentStock < $minStock,
        ];
    }
}
