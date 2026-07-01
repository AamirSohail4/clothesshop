@php
    $s = $report['summary'];
    $filters = $report['filters'];
    $warehouseId = $report['warehouse_id'];
    $svc = app(\App\Services\Reports\StockValuationReportService::class);
    $formatMoney = fn ($a) => 'Rs '.number_format((float) $a, 0);
    $formatQty = fn ($q) => number_format((float) $q, 3);
@endphp

<x-erp.layout :title="bilingual_en('reports.stock_valuation')">
    <x-erp.page-header title-key="reports.stock_valuation" subtitle-key="reports.stock_valuation_subtitle">
        <x-slot:actions>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="reports.stock_overview" />
            </a>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="reports.hub" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3 erp-filter-form">
        <div class="p-3">
            <form method="GET" class="row g-3 align-items-end erp-filter-form">
                <div class="col-lg-3">
                    <x-erp.form-label key="sales.warehouse" for="warehouse_id" />
                    <select name="warehouse_id" id="warehouse_id" class="form-select">
                        <option value="">{{ bilingual_en('reports.all_warehouses') }}</option>
                        @foreach ($report['warehouses'] as $wh)
                            <option value="{{ $wh->id }}" @selected((string) $filters['warehouse_id'] === (string) $wh->id)>{{ $wh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3">
                    <x-erp.form-label key="reports.category" for="category_id" />
                    <select name="category_id" id="category_id" class="form-select">
                        <option value="">{{ bilingual_en('erp.all') }}</option>
                        @foreach ($report['categories'] as $cat)
                            <option value="{{ $cat->id }}" @selected((string) $filters['category_id'] === (string) $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-3">
                    <x-erp.form-label key="erp.search" for="search" />
                    <input type="text" name="search" id="search" class="form-control" value="{{ $filters['search'] }}" placeholder="{{ bilingual_en('reports.search_placeholder') }}">
                </div>
                <x-erp.filter-actions
                    show-reset
                    reset-url="{{ route('reports.stock-valuation') }}"
                    :reset-icon-only="false"
                    class="col-lg-3"
                    icon=""
                />
            </form>
        </div>
    </x-erp.card>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.products_in_stock" :value="number_format($s['product_count'])" icon="bi-box" variant="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.total_units" :value="$formatQty($s['total_units'])" icon="bi-stack" variant="info" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.cost_value" :value="$formatMoney($s['cost_value'])" icon="bi-currency-rupee" variant="warning" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.retail_value" :value="$formatMoney($s['retail_value'])" icon="bi-tag" variant="success" /></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <x-erp.card title-key="reports.value_by_category">
                <x-erp.data-table :header-keys="['reports.category', 'reports.units', 'reports.cost_value']">
                    @forelse ($report['by_category'] as $row)
                        <tr>
                            <td>{{ $row['category'] }}</td>
                            <td class="text-end">{{ $formatQty($row['units']) }}</td>
                            <td class="text-end fw-semibold">{{ $formatMoney($row['cost_value']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3"><x-erp.bilingual-label key="reports.no_stock_data" /></td></tr>
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-7">
            <x-erp.card title-key="reports.valuation_summary">
                <div class="p-3">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td><x-erp.bilingual-label key="reports.inventory_at_cost" inline /></td>
                            <td class="text-end fw-semibold">{{ $formatMoney($s['cost_value']) }}</td>
                        </tr>
                        <tr>
                            <td><x-erp.bilingual-label key="reports.inventory_at_retail" inline /></td>
                            <td class="text-end">{{ $formatMoney($s['retail_value']) }}</td>
                        </tr>
                        <tr class="border-top">
                            <td class="fw-semibold"><x-erp.bilingual-label key="reports.potential_gross_profit" inline /></td>
                            <td class="text-end fw-semibold text-success">{{ $formatMoney($s['potential_profit']) }}</td>
                        </tr>
                    </table>
                    <p class="text-muted small mt-3 mb-0"><x-erp.bilingual-label key="reports.valuation_note" inline /></p>
                </div>
            </x-erp.card>
        </div>
    </div>

    <x-erp.card title-key="reports.product_valuation">
        <x-erp.data-table :header-keys="['sales.product', 'reports.sku', 'sales.qty', 'reports.unit_cost', 'reports.cost_value', 'reports.retail_value']">
            @forelse ($report['products'] as $product)
                @php
                    $qty = $svc->quantityForProduct($product, $warehouseId);
                    $costVal = $qty * (float) $product->purchase_price;
                    $retailVal = $qty * (float) $product->sale_price;
                @endphp
                <tr>
                    <td class="fw-semibold">{{ $product->name }}</td>
                    <td>{{ $product->sku ?? '—' }}</td>
                    <td class="text-end">{{ $formatQty($qty) }} {{ $product->unit?->abbreviation }}</td>
                    <td class="text-end">{{ $formatMoney($product->purchase_price) }}</td>
                    <td class="text-end fw-semibold">{{ $formatMoney($costVal) }}</td>
                    <td class="text-end">{{ $formatMoney($retailVal) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4"><x-erp.bilingual-label key="reports.no_products_stock" /></td></tr>
            @endforelse
        </x-erp.data-table>
        @if ($report['products']->hasPages())
            <div class="p-3 border-top">{{ $report['products']->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>
