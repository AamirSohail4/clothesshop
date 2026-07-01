<tr class="new-sale-line" data-index="{{ $index }}">
    <td class="line-num-col text-center text-muted" data-label="#">
        <span class="line-number">{{ (int) ($index ?? 0) + 1 }}</span>
    </td>
    <td class="line-product-col" data-label="Product">
        <select class="line-product-select" placeholder="Type here ..." autocomplete="off"></select>
        <div class="line-product-meta mt-1">
            <span class="line-current-stock text-muted small d-none"></span>
            <span class="line-out-of-stock badge bg-danger d-none">
                <i class="bi bi-x-circle me-1"></i>Out of Stock
            </span>
            <span class="line-low-stock badge bg-warning text-dark d-none">
                <i class="bi bi-exclamation-triangle me-1"></i>Low stock
            </span>
        </div>
    </td>
    <td data-label="Description">
        <input type="text"
               class="form-control line-description"
               placeholder="Optional"
               value="{{ $line['description'] ?? '' }}">
    </td>
    <td data-label="Quantity">
        <input type="number"
               class="form-control line-qty"
               min="0.001"
               step="0.001"
               value="{{ $line['quantity'] ?? 1 }}">
    </td>
    <td class="line-unit-col text-center" data-label="Unit">
        <select class="form-select form-select-sm line-unit-select" disabled>
            <option value="">—</option>
        </select>
    </td>
    <td data-label="Rate">
        <input type="number"
               class="form-control line-rate"
               min="0"
               step="0.01"
               value="{{ $line['unit_price'] ?? $line['rate'] ?? '' }}"
               placeholder="0.00">
    </td>
    <td data-label="Discount">
        <input type="number"
               class="form-control line-discount"
               min="0"
               step="0.01"
               value="{{ $line['discount_amount'] ?? $line['discount'] ?? 0 }}">
    </td>
    <td class="text-end" data-label="Amount">
        <span class="line-amount fw-semibold">0.00</span>
    </td>
    <td class="text-end line-actions-col">
        <button type="button"
                class="btn btn-sm btn-outline-danger line-remove"
                title="Remove line (Delete)"
                aria-label="Remove line">
            <i class="bi bi-trash"></i>
        </button>
    </td>
</tr>
