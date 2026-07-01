<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StoreStockAdjustmentRequest;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Warehouse;
use App\Services\Inventory\InventoryService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->inventoryService->overviewFilters($request);
        $warehouseId = $filters['warehouse_id'] !== '' ? (int) $filters['warehouse_id'] : null;

        return view('inventory.index', [
            'products' => $this->inventoryService->paginatedOverview($request),
            'filters' => $filters,
            'warehouses' => $this->inventoryService->warehouses(),
            'categories' => ProductCategory::query()->orderBy('name')->get(['id', 'name']),
            'stats' => $this->inventoryService->dashboardStats($warehouseId),
            'warehouseId' => $warehouseId,
        ]);
    }
}
