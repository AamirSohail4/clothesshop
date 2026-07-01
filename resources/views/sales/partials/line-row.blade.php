<tr class="line-row" data-index="{{ $index }}">
    <td>
        <select name="lines[{{ $index }}][product_id]" class="form-select form-select-sm product-select" required>
            <option value="">Select product</option>
            @foreach ($products as $product)
                <option value="{{ $product->id }}"
                        data-price="{{ $product->sale_price }}"
                        data-unit="{{ $product->saleUnit?->abbreviation ?? $product->unit?->abbreviation }}"
                        @selected(($line['product_id'] ?? '') == $product->id)>
                    {{ $product->name }}
                </option>
            @endforeach
        </select>
    </td>
    <td>
        <input type="number" name="lines[{{ $index }}][quantity]"
               class="form-control form-control-sm qty-input @error("lines.{$index}.quantity") is-invalid @enderror"
               min="0.001" step="0.001" required
               value="{{ $line['quantity'] ?? 1 }}">
        @error("lines.{$index}.quantity")
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
        <small class="text-muted stock-hint d-block mt-1"></small>
    </td>
    <td>
        <input type="number" name="lines[{{ $index }}][unit_price]"
               class="form-control form-control-sm price-input" min="0" step="0.01" required
               value="{{ $line['unit_price'] ?? '' }}">
    </td>
    <td>
        <span class="line-total fw-semibold">0.00</span>
    </td>
    <td>
        <button type="button" class="btn btn-sm btn-outline-danger remove-line-btn" title="Remove">
            <i class="bi bi-trash"></i>
        </button>
    </td>
</tr>
