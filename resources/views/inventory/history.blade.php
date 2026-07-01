@php
    $formatQty = fn ($qty) => number_format((float) $qty, 3);
    $directionBadge = fn ($direction) => match ($direction) {
        'IN' => 'success',
        'OUT' => 'danger',
        default => 'secondary',
    };
    $referenceBadge = fn ($category) => match ($category) {
        'purchase' => 'primary',
        'sale' => 'info',
        default => 'dark',
    };
@endphp

<x-erp.layout :title="bilingual_en('inventory.stock_history')">
    <x-erp.page-header
        title-key="inventory.movement_history"
        subtitle-key="inventory.movement_history_subtitle"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-archive me-1"></i>
                <x-erp.bilingual-label key="inventory.stock_overview" />
            </a>
            <a href="{{ route('stock.adjust') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-sliders me-1"></i>
                <x-erp.bilingual-label key="inventory.adjust_stock" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3 erp-filter-form">
        <div class="p-3">
            <form method="GET" class="row g-3 align-items-end erp-filter-form">
                <div class="col-lg-3">
                    <x-erp.form-label key="erp.search" for="search" />
                    <input type="text" name="search" id="search" class="form-control" value="{{ $filters['search'] }}"
                           placeholder="{{ bilingual_en('inventory.history_search_placeholder') }}">
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.product" for="product_id" />
                    <select name="product_id" id="product_id" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id }}" @selected((string) $filters['product_id'] === (string) $product->id)>
                                {{ $product->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.type" for="type" />
                    <select name="type" id="type" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        <option value="IN" @selected($filters['type'] === 'IN')>IN</option>
                        <option value="OUT" @selected($filters['type'] === 'OUT')>OUT</option>
                        <option value="ADJUSTMENT" @selected($filters['type'] === 'ADJUSTMENT')>ADJUSTMENT</option>
                    </select>
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.from" for="date_from" />
                    <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.to" for="date_to" />
                    <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="inventory.warehouse" for="warehouse_id" />
                    <select name="warehouse_id" id="warehouse_id" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        @foreach ($warehouses as $warehouse)
                            <option value="{{ $warehouse->id }}" @selected((string) $filters['warehouse_id'] === (string) $warehouse->id)>
                                {{ $warehouse->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <x-erp.filter-actions
                    show-reset
                    reset-url="{{ route('stock.history') }}"
                    :reset-icon-only="false"
                    class="col-lg-3"
                    icon=""
                />
            </form>
        </div>
    </x-erp.card>

    <x-erp.card title-key="inventory.movements">
        <x-erp.data-table :header-keys="['erp.date', 'erp.product', 'inventory.warehouse', 'erp.type', 'inventory.quantity', 'inventory.before', 'inventory.after', 'erp.reference', 'inventory.remarks', 'inventory.user']" empty-key="inventory.no_history">
            @forelse ($movements as $movement)
                <tr>
                    <td>{{ $movement->moved_at?->format('d M Y H:i') }}</td>
                    <td>
                        <div class="fw-semibold">{{ $movement->product?->name }}</div>
                        <small class="text-muted">{{ $movement->product?->sku }}</small>
                    </td>
                    <td>{{ $movement->warehouse?->name }}</td>
                    <td>
                        <span class="badge bg-{{ $directionBadge($movement->direction) }}">
                            {{ $movement->direction }}
                        </span>
                        <div class="small text-muted">{{ $movement->type->label() }}</div>
                    </td>
                    <td class="fw-semibold">{{ $formatQty($movement->quantity) }} {{ $movement->product?->unit?->abbreviation }}</td>
                    <td>{{ $formatQty($movement->quantity_before) }}</td>
                    <td>{{ $formatQty($movement->quantity_after) }}</td>
                    <td>
                        <span class="badge bg-{{ $referenceBadge($movement->reference_category) }}">
                            {{ ucfirst($movement->reference_category) }}
                        </span>
                        <div class="small">{{ $movement->reference_label }}</div>
                    </td>
                    <td class="small">{{ $movement->notes ?? '—' }}</td>
                    <td>{{ $movement->user?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center text-muted py-4">
                        <x-erp.bilingual-label key="inventory.no_history" />
                    </td>
                </tr>
            @endforelse
        </x-erp.data-table>

        @if ($movements->hasPages())
            <div class="p-3 border-top">
                {{ $movements->links() }}
            </div>
        @endif
    </x-erp.card>
</x-erp.layout>
