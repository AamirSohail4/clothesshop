@php
    $inventoryService = app(\App\Services\Inventory\InventoryService::class);
    $unitService = app(\App\Services\ProductUnitService::class);
    $stockBadge = function ($product, ?int $warehouseId) use ($inventoryService) {
        $qty = $inventoryService->quantityForProduct($product, $warehouseId);
        $status = $product->stockStatus($qty);

        return match ($status) {
            'out' => ['key' => 'inventory.out_of_stock', 'class' => 'danger'],
            'low' => ['key' => 'inventory.low_stock', 'class' => 'warning'],
            default => null,
        };
    };
    $formatQty = fn ($qty) => number_format((float) $qty, 3);
@endphp

<x-erp.layout :title="bilingual_en('inventory.stock_overview')">
    <x-erp.page-header
        title-key="inventory.stock_overview"
        subtitle-key="inventory.stock_overview_subtitle"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.products.create') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="inventory.add_product" />
            </a>
            <a href="{{ route('stock.history') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-clock-history me-1"></i>
                <x-erp.bilingual-label key="inventory.stock_history" />
            </a>
            <a href="{{ route('stock.adjust') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-sliders me-1"></i>
                <x-erp.bilingual-label key="inventory.adjust_stock" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card
                label-key="inventory.active_products"
                :value="number_format($stats['total_products'])"
                icon="bi-box-seam"
                variant="primary"
            />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card
                label-key="inventory.out_of_stock"
                :value="number_format($stats['out_of_stock'])"
                icon="bi-x-circle"
                variant="danger"
            />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card
                label-key="inventory.low_stock"
                :value="number_format($stats['low_stock'])"
                icon="bi-exclamation-triangle"
                variant="warning"
            />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card
                label-key="inventory.total_units"
                :value="$formatQty($stats['total_units'])"
                icon="bi-stack"
                variant="info"
            />
        </div>
    </div>

    <x-erp.card class="mb-3 erp-filter-form">
        <div class="p-3">
            <form method="GET" class="row g-3 align-items-end erp-filter-form">
                <div class="col-lg-3">
                    <x-erp.form-label key="erp.search" for="search" />
                    <input type="text" name="search" id="search" class="form-control" value="{{ $filters['search'] }}"
                           placeholder="{{ bilingual_en('inventory.search_placeholder') }}">
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="inventory.warehouse" for="warehouse_id" />
                    <select name="warehouse_id" id="warehouse_id" class="form-select">
                        <option value="">{{ bilingual_en('inventory.all_total_stock') }}</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((string) $filters['warehouse_id'] === (string) $warehouse->id)>
                                {{ $warehouse->name }}{{ $warehouse->is_default ? ' '.bilingual_en('inventory.default_suffix') : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="inventory.category" for="category_id" />
                    <select name="category_id" id="category_id" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) $filters['category_id'] === (string) $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="inventory.stock_status" for="stock_status" />
                    <select name="stock_status" id="stock_status" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        <option value="ok" @selected($filters['stock_status'] === 'ok')>{{ bilingual_en('inventory.in_stock') }}</option>
                        <option value="low" @selected($filters['stock_status'] === 'low')>{{ bilingual_en('inventory.low_stock') }}</option>
                        <option value="out" @selected($filters['stock_status'] === 'out')>{{ bilingual_en('inventory.out_of_stock') }}</option>
                    </select>
                </div>
                <x-erp.filter-actions
                    show-reset
                    reset-url="{{ route('inventory.index') }}"
                    :reset-icon-only="false"
                    class="col-lg-3"
                    icon=""
                />
            </form>
        </div>
    </x-erp.card>

    <x-erp.card title-key="inventory.product_stock">
        <x-erp.data-table :header-keys="['erp.product', 'inventory.sku', 'inventory.category', 'inventory.unit', 'inventory.current_stock', 'inventory.min_level', 'erp.status']" empty-key="inventory.no_products">
            @forelse ($products as $product)
                @php
                    $qty = $inventoryService->quantityForProduct($product, $warehouseId);
                    $badge = $stockBadge($product, $warehouseId);
                    $rowClass = match ($product->stockStatus($qty)) {
                        'out' => 'table-danger',
                        'low' => 'table-warning',
                        default => '',
                    };
                @endphp
                <tr class="{{ $rowClass }}">
                    <td class="fw-semibold">{{ $product->name }}</td>
                    <td>{{ $product->sku ?? '—' }}</td>
                    <td>{{ $product->category?->name ?? '—' }}</td>
                    <td>{{ $product->unit_type }}</td>
                    <td class="fw-semibold">{{ $unitService->formatStockAvailability($product, $qty) }}</td>
                    <td>{{ $formatQty($product->min_stock_level) }} {{ $product->unit_type }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-1 align-items-center">
                            @unless ($product->is_active)
                                <span class="badge bg-secondary">
                                    <x-erp.bilingual-label key="inventory.inactive" />
                                </span>
                            @endunless
                            @if ($badge)
                                <span class="badge bg-{{ $badge['class'] }}">
                                    <x-erp.bilingual-label :key="$badge['key']" />
                                </span>
                            @else
                                <span class="badge bg-success">
                                    <x-erp.bilingual-label key="inventory.status_ok" />
                                </span>
                            @endif
                            <a href="{{ route('inventory.products.edit', $product) }}" class="btn btn-sm btn-outline-secondary">
                                <x-erp.bilingual-label key="erp.edit" />
                            </a>
                            @unless ($product->isInUse())
                                <form method="POST" action="{{ route('inventory.products.destroy', $product) }}" class="d-inline"
                                      onsubmit="return confirm(@json(bilingual_en('inventory.confirm_delete_product')));">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <x-erp.bilingual-label key="erp.delete" />
                                    </button>
                                </form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
                        <x-erp.bilingual-label key="inventory.no_products" />
                    </td>
                </tr>
            @endforelse
        </x-erp.data-table>

        @if ($products->hasPages())
            <div class="p-3 border-top">
                {{ $products->links() }}
            </div>
        @endif
    </x-erp.card>
</x-erp.layout>
