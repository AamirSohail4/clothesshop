(() => {
    const form = document.getElementById('sale-form');
    if (! form || ! window.SALE_FORM_CONFIG) {
        return;
    }

    const linesBody = document.getElementById('lines-body');
    const template = document.getElementById('line-row-template');
    const warehouseSelect = document.getElementById('warehouse_id');
    const discountInput = document.getElementById('discount');
    const taxInput = document.getElementById('tax');
    const addLineBtn = document.getElementById('add-line-btn');
    let lineIndex = linesBody.querySelectorAll('.line-row').length;

    const formatMoney = (n) => 'Rs ' + Math.round(n).toLocaleString('en-PK');

    const getWarehouseId = () => warehouseSelect?.value;

    const recalculateTotals = () => {
        let subtotal = 0;
        linesBody.querySelectorAll('.line-row').forEach((row) => {
            const qty = parseFloat(row.querySelector('.qty-input')?.value) || 0;
            const price = parseFloat(row.querySelector('.price-input')?.value) || 0;
            const lineTotal = Math.round(qty * price * 100) / 100;
            row.querySelector('.line-total').textContent = lineTotal.toFixed(2);
            subtotal += lineTotal;
        });

        const discount = parseFloat(discountInput?.value) || 0;
        const tax = parseFloat(taxInput?.value) || 0;
        const total = Math.max(0, subtotal - discount + tax);

        document.getElementById('display-subtotal').textContent = formatMoney(subtotal);
        document.getElementById('display-total').textContent = formatMoney(total);
    };

    const fetchStock = async (row) => {
        const productId = row.querySelector('.product-select')?.value;
        const hint = row.querySelector('.stock-hint');
        const qtyInput = row.querySelector('.qty-input');
        const warehouseId = getWarehouseId();

        if (! productId || ! warehouseId || ! hint) {
            if (hint) {
                hint.textContent = '';
            }

            return;
        }

        const url = window.SALE_FORM_CONFIG.productInfoUrl.replace('__ID__', productId) + '?warehouse_id=' + warehouseId;

        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            const product = data.product || data;
            const available = product.current_stock ?? product.available ?? 0;
            const unit = product.unit || '';
            const isLowStock = product.is_low_stock === true;
            const isOutOfStock = available <= 0 || product.is_out_of_stock === true;

            row.dataset.availableStock = String(available);

            if (isOutOfStock) {
                hint.innerHTML = '<span class="text-danger">Out of Stock</span>';
                qtyInput?.classList.add('is-invalid');
            } else if (isLowStock) {
                hint.innerHTML = `<span class="text-warning">Low stock: ${available} ${unit}</span>`;
                qtyInput?.classList.remove('is-invalid');
            } else {
                hint.textContent = `In stock: ${available} ${unit}`;
                qtyInput?.classList.remove('is-invalid');
            }

            if (qtyInput && parseFloat(qtyInput.value || '0') > available) {
                qtyInput.classList.add('is-invalid');
            }
        } catch {
            hint.textContent = '';
        }
    };

    const bindRow = (row) => {
        const productSelect = row.querySelector('.product-select');
        const qtyInput = row.querySelector('.qty-input');
        const priceInput = row.querySelector('.price-input');
        const removeBtn = row.querySelector('.remove-line-btn');

        productSelect?.addEventListener('change', () => {
            const option = productSelect.selectedOptions[0];

            if (option?.dataset.price) {
                priceInput.value = option.dataset.price;
            }

            fetchStock(row);
            recalculateTotals();
        });

        qtyInput?.addEventListener('input', () => {
            const available = parseFloat(row.dataset.availableStock || '0') || 0;
            const qty = parseFloat(qtyInput.value || '0') || 0;

            if (available > 0 && qty > available) {
                qtyInput.classList.add('is-invalid');
            } else {
                qtyInput.classList.remove('is-invalid');
            }

            recalculateTotals();
        });
        priceInput?.addEventListener('input', recalculateTotals);

        removeBtn?.addEventListener('click', () => {
            if (linesBody.querySelectorAll('.line-row').length <= 1) {
                return;
            }
            row.remove();
            recalculateTotals();
            linesBody.querySelectorAll('.line-row').forEach((r) => fetchStock(r));
        });

        fetchStock(row);
    };

    addLineBtn?.addEventListener('click', () => {
        const html = template.innerHTML.replace(/__INDEX__/g, String(lineIndex));
        linesBody.insertAdjacentHTML('beforeend', html);
        const row = linesBody.lastElementChild;
        bindRow(row);
        lineIndex++;
        recalculateTotals();
    });

    warehouseSelect?.addEventListener('change', () => {
        linesBody.querySelectorAll('.line-row').forEach((row) => fetchStock(row));
    });

    [discountInput, taxInput].forEach((el) => el?.addEventListener('input', recalculateTotals));

    linesBody.querySelectorAll('.line-row').forEach(bindRow);
    recalculateTotals();

    let isSubmitting = false;

    form.addEventListener('submit', (event) => {
        if (isSubmitting) {
            event.preventDefault();

            return;
        }

        window.SaleFieldErrors?.clearInvalid(form);
        form.querySelectorAll('.alert-danger.client-validation').forEach((alert) => alert.remove());

        const rows = linesBody.querySelectorAll('.line-row');
        const validRows = [];

        rows.forEach((row) => {
            const productId = row.querySelector('.product-select')?.value;
            const qty = parseFloat(row.querySelector('.qty-input')?.value || '0');
            const price = parseFloat(row.querySelector('.price-input')?.value || '0');

            if (! productId) {
                return;
            }

            validRows.push({ row, qty, price });
        });

        if (! validRows.length) {
            event.preventDefault();
            window.SaleFieldErrors?.markInvalid(linesBody);

            return;
        }

        for (const line of validRows) {
            if (! line.qty || line.qty <= 0) {
                event.preventDefault();
                window.SaleFieldErrors?.markInvalid(line.row.querySelector('.qty-input'));

                return;
            }

            if (line.price < 0) {
                event.preventDefault();
                window.SaleFieldErrors?.markInvalid(line.row.querySelector('.price-input'));

                return;
            }

            const available = parseFloat(line.row.dataset.availableStock || '0') || 0;

            if (available <= 0) {
                event.preventDefault();
                window.SaleFieldErrors?.markInvalid(line.row.querySelector('.product-select'));

                return;
            }

            if (line.qty > available) {
                event.preventDefault();
                window.SaleFieldErrors?.markInvalid(line.row.querySelector('.qty-input'));

                return;
            }
        }

        const discount = parseFloat(discountInput?.value || '0') || 0;

        if (discount < 0) {
            event.preventDefault();
            window.SaleFieldErrors?.markInvalid(discountInput);

            return;
        }

        isSubmitting = true;
        form.querySelectorAll('[type="submit"]').forEach((button) => {
            button.disabled = true;
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            isSubmitting = false;
            form.querySelectorAll('[type="submit"]').forEach((button) => {
                button.disabled = false;
            });
        }
    });
})();
