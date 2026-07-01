@php
    $lines = $lines ?: [[]];
@endphp

<div class="erp-opening-lines" data-line-type="stock">
    <div class="table-responsive">
        <table class="table erp-table align-middle mb-2">
            <thead>
                <tr>
                    <th><x-erp.bilingual-label key="opening_setup.product" /></th>
                    <th><x-erp.bilingual-label key="opening_setup.warehouse" /></th>
                    <th style="width: 9rem;"><x-erp.bilingual-label key="opening_setup.quantity" /></th>
                    <th style="width: 7rem;"><x-erp.bilingual-label key="opening_setup.quantity_unit" /></th>
                    <th style="width: 5rem;"></th>
                </tr>
            </thead>
            <tbody id="stock_lines_body">
                @foreach ($lines as $index => $line)
                    @php
                        $lineProductId = (int) ($line['product_id'] ?? 0);
                        $lineUnitId = (int) ($line['unit_id'] ?? 0);
                        $allowedUnits = $productUnits[$lineProductId] ?? [];
                    @endphp
                    <tr class="erp-opening-line-row opening-stock-line">
                        <td>
                            <select name="stock_lines[{{ $index }}][product_id]"
                                    class="form-select form-select-sm opening-stock-product">
                                <option value="">—</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}"
                                        @selected($lineProductId === $product->id)>
                                        {{ $product->name }} ({{ $product->sku }})
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <select name="stock_lines[{{ $index }}][warehouse_id]" class="form-select form-select-sm">
                                <option value="">—</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ $warehouse->id }}"
                                        @selected((int) ($line['warehouse_id'] ?? 0) === $warehouse->id)>
                                        {{ $warehouse->name }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="number"
                                   name="stock_lines[{{ $index }}][quantity]"
                                   class="form-control form-control-sm opening-stock-qty"
                                   step="0.001"
                                   min="0.001"
                                   value="{{ $line['quantity'] ?? '' }}">
                            <span class="opening-stock-qty-hint small text-muted d-block mt-1 text-end"></span>
                        </td>
                        <td>
                            <select name="stock_lines[{{ $index }}][unit_id]"
                                    class="form-select form-select-sm opening-stock-unit"
                                    @disabled($lineProductId <= 0 && $allowedUnits === [])>
                                <option value="">—</option>
                                @foreach ($allowedUnits as $unit)
                                    <option value="{{ $unit['id'] }}"
                                        @selected($lineUnitId === (int) $unit['id'] || ($lineUnitId <= 0 && (int) $unit['id'] === (int) ($products->firstWhere('id', $lineProductId)?->unit_id)))>
                                        {{ $unit['abbreviation'] }}
                                    </option>
                                @endforeach
                            </select>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger erp-remove-line" title="Remove">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @error('stock_lines')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
    <button type="button" class="btn btn-sm btn-outline-primary" id="add_stock_line">
        <i class="bi bi-plus-lg me-1"></i>
        <x-erp.bilingual-label key="opening_setup.add_stock_line" />
    </button>
</div>

<template id="stock_line_template">
    <tr class="erp-opening-line-row opening-stock-line">
        <td>
            <select data-name="product_id" class="form-select form-select-sm opening-stock-product">
                <option value="">—</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }} ({{ $product->sku }})</option>
                @endforeach
            </select>
        </td>
        <td>
            <select data-name="warehouse_id" class="form-select form-select-sm">
                <option value="">—</option>
                @foreach ($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                @endforeach
            </select>
        </td>
        <td>
            <input type="number" data-name="quantity" class="form-control form-control-sm opening-stock-qty" step="0.001" min="0.001">
            <span class="opening-stock-qty-hint small text-muted d-block mt-1 text-end"></span>
        </td>
        <td>
            <select data-name="unit_id" class="form-select form-select-sm opening-stock-unit" disabled>
                <option value="">—</option>
            </select>
        </td>
        <td class="text-end">
            <button type="button" class="btn btn-sm btn-outline-danger erp-remove-line">
                <i class="bi bi-trash"></i>
            </button>
        </td>
    </tr>
</template>
