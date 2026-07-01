<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockAdjustmentRequest;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class StockAdjustController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
        protected StockService $stockService,
    ) {}

    public function create(): View
    {
        $defaultWarehouse = $this->stockService->getDefaultWarehouse();

        return view('inventory.adjust', [
            'warehouses' => $this->inventoryService->warehouses(),
            'defaultWarehouseId' => $defaultWarehouse->id,
            'products' => Product::query()
                ->active()
                ->with(['unit:id,abbreviation', 'stockLevels'])
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'current_stock', 'unit_id']),
        ]);
    }

    public function store(StoreStockAdjustmentRequest $request): RedirectResponse
    {
        $product = Product::query()->findOrFail($request->integer('product_id'));
        $warehouse = Warehouse::query()->findOrFail($request->integer('warehouse_id'));

        try {
            $this->stockService->adjustToQuantity(
                $product,
                $warehouse,
                (float) $request->input('new_quantity'),
                trim((string) $request->input('reason')),
            );
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', 'Stock adjustment failed. Please try again.');
        }

        return redirect()
            ->route('inventory.index')
            ->with('success', "Stock updated for {$product->name}.");
    }
}
