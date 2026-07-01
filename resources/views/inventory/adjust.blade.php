@php
    $formatQty = fn ($qty) => number_format((float) $qty, 3);
@endphp

<x-erp.layout :title="bilingual_en('inventory.adjust_stock')">
    <x-erp.page-header
        title-key="inventory.manual_adjustment"
        subtitle-key="inventory.manual_adjustment_subtitle"
    >
        <x-slot:actions>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>
                <x-erp.bilingual-label key="inventory.back_to_overview" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <x-erp.card title-key="inventory.adjustment_form">
                <form method="POST" action="{{ route('stock.adjust.store') }}" class="p-3" id="stock-adjust-form">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <x-erp.form-label key="inventory.warehouse" for="warehouse_id" :required="true" />
                            <select name="warehouse_id" id="warehouse_id" class="form-select @error('warehouse_id') is-invalid @enderror" required>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}" @selected(old('warehouse_id', $defaultWarehouseId) == $warehouse->id)>
                                        {{ $warehouse->name }}{{ $warehouse->is_default ? ' '.bilingual_en('inventory.default_suffix') : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('warehouse_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <x-erp.form-label key="erp.product" for="product_id" :required="true" />
                            <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror" required>
                                <option value="">{{ bilingual_en('inventory.select_product') }}</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}"
                                            data-unit="{{ $product->unit?->abbreviation ?? '' }}"
                                            @selected(old('product_id') == $product->id)>
                                        {{ $product->name }} @if($product->sku)({{ $product->sku }})@endif
                                    </option>
                                @endforeach
                            </select>
                            @error('product_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <x-erp.form-label key="inventory.current_stock" />
                            <div class="form-control bg-light" id="current-stock-display">—</div>
                        </div>

                        <div class="col-md-4">
                            <x-erp.form-label key="inventory.new_quantity" for="new_quantity" :required="true" />
                            <div class="input-group">
                                <input type="number"
                                       name="new_quantity"
                                       id="new_quantity"
                                       class="form-control @error('new_quantity') is-invalid @enderror"
                                       value="{{ old('new_quantity') }}"
                                       min="0"
                                       step="0.001"
                                       required>
                                <span class="input-group-text" id="unit-label">—</span>
                            </div>
                            @error('new_quantity')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <x-erp.form-label key="inventory.difference" />
                            <div class="form-control bg-light" id="difference-display">—</div>
                        </div>

                        <div class="col-12">
                            <x-erp.form-label key="inventory.reason" for="reason" :required="true" />
                            <textarea name="reason"
                                      id="reason"
                                      rows="3"
                                      class="form-control @error('reason') is-invalid @enderror"
                                      placeholder="{{ bilingual_en('inventory.reason_placeholder') }}"
                                      required>{{ old('reason') }}</textarea>
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-erp-primary">
                                <i class="bi bi-check-lg me-1"></i>
                                <x-erp.bilingual-label key="inventory.apply_adjustment" />
                            </button>
                            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary">
                                <x-erp.bilingual-label key="erp.cancel" />
                            </a>
                        </div>
                    </div>
                </form>
            </x-erp.card>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const warehouseSelect = document.getElementById('warehouse_id');
                const productSelect = document.getElementById('product_id');
                const newQtyInput = document.getElementById('new_quantity');
                const currentDisplay = document.getElementById('current-stock-display');
                const diffDisplay = document.getElementById('difference-display');
                const unitLabel = document.getElementById('unit-label');
                const productShowUrl = @json(route('stock.products.show', ['product' => '__ID__']));

                let currentStock = null;

                async function loadCurrentStock() {
                    const productId = productSelect.value;
                    const warehouseId = warehouseSelect.value;
                    const selected = productSelect.selectedOptions[0];
                    const unit = selected?.dataset.unit || '—';
                    unitLabel.textContent = unit;

                    if (!productId || !warehouseId) {
                        currentStock = null;
                        currentDisplay.textContent = '—';
                        updateDifference();
                        return;
                    }

                    currentDisplay.textContent = 'Loading…';

                    try {
                        const url = productShowUrl.replace('__ID__', productId) + '?warehouse_id=' + warehouseId;
                        const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        const data = await response.json();
                        const product = data.product ?? data;
                        currentStock = parseFloat(product.stock_quantity ?? product.current_stock ?? product.stock ?? product.available_quantity ?? 0);

                        if (product.uses_alternate_sale_unit) {
                            const saleQty = parseFloat(product.current_stock ?? 0);
                            currentDisplay.textContent = `${currentStock.toFixed(3)} ${product.stock_unit} (${saleQty.toFixed(3)} ${product.unit})`;
                        } else {
                            currentDisplay.textContent = currentStock.toFixed(3) + ' ' + unit;
                        }
                    } catch (e) {
                        currentStock = null;
                        currentDisplay.textContent = '—';
                    }

                    updateDifference();
                }

                function updateDifference() {
                    const newQty = parseFloat(newQtyInput.value);
                    if (currentStock === null || Number.isNaN(newQty)) {
                        diffDisplay.textContent = '—';
                        return;
                    }

                    const diff = newQty - currentStock;
                    const sign = diff > 0 ? '+' : '';
                    diffDisplay.textContent = sign + diff.toFixed(3);
                    diffDisplay.classList.toggle('text-success', diff > 0);
                    diffDisplay.classList.toggle('text-danger', diff < 0);
                }

                warehouseSelect.addEventListener('change', loadCurrentStock);
                productSelect.addEventListener('change', loadCurrentStock);
                newQtyInput.addEventListener('input', updateDifference);

                if (productSelect.value) {
                    loadCurrentStock();
                }
            });
        </script>
    @endpush
</x-erp.layout>
