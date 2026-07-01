<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Inventory\InventoryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockHistoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->inventoryService->historyFilters($request);

        return view('inventory.history', [
            'movements' => $this->inventoryService->paginatedHistory($request),
            'filters' => $filters,
            'warehouses' => $this->inventoryService->warehouses(),
            'products' => Product::query()->active()->orderBy('name')->get(['id', 'name', 'sku']),
        ]);
    }
}
