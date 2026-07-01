<tr class="purchase-line" data-index="{{ $index }}">
    <td class="line-num-col text-center text-muted" data-label="#">
        <span class="line-number">{{ (int) ($index ?? 0) + 1 }}</span>
    </td>
    <td class="line-product-col" data-label="Product">
        <select class="line-product-select" name="lines[{{ $index }}][product_id]" placeholder="Type here ..." autocomplete="off"></select>
    </td>
    <td class="line-qty-col text-end" data-label="Quantity">
        <input type="number" class="form-control line-qty text-end"
               name="lines[{{ $index }}][quantity]" min="0.001" step="0.001"
               value="{{ $line['quantity'] ?? 1 }}">
        <span class="line-qty-hint small text-muted d-block mt-1 text-end"></span>
    </td>
    <td class="line-unit-col text-center" data-label="Unit">
        <input type="hidden" class="line-unit-id-hidden" name="lines[{{ $index }}][unit_id]" value="">
        <select class="form-select form-select-sm line-unit-select" disabled>
            <option value="">—</option>
        </select>
    </td>
    <td class="line-rate-col text-end" data-label="Purchase Rate">
        <input type="number" class="form-control line-rate text-end"
               name="lines[{{ $index }}][unit_price]" min="0.01" step="0.01"
               value="{{ $line['unit_price'] ?? '' }}" placeholder="0.00">
        <span class="line-purchase-rate-unit small text-muted d-block text-end">per stock unit</span>
    </td>
    <td class="line-sale-rate-col text-end" data-label="Sale Rate">
        <input type="number" class="form-control line-sale-rate text-end"
               name="lines[{{ $index }}][sale_unit_price]" min="0" step="0.01"
               value="{{ $line['sale_unit_price'] ?? '' }}" placeholder="Optional">
        <span class="line-sale-rate-unit small text-muted d-block text-end">optional</span>
    </td>
    <td class="line-amount-col text-end" data-label="Subtotal">
        <span class="line-subtotal line-amount fw-semibold">0.00</span>
    </td>
    <td class="text-center line-actions-col">
        <button type="button" class="btn btn-sm btn-outline-danger line-remove" title="Remove line">
            <i class="bi bi-trash"></i>
        </button>
    </td>
</tr>
