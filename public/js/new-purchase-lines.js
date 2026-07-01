(() => {
    const linesBody = document.getElementById('purchase-lines-body');
    const lineTemplate = document.getElementById('purchase-line-template');
    const addLineBtn = document.getElementById('add-purchase-line-btn');

    if (! linesBody || ! lineTemplate) {
        return;
    }

    let lineIndex = linesBody.querySelectorAll('.purchase-line').length;

    const parseNumber = (value) => {
        const parsed = parseFloat(value);

        return Number.isFinite(parsed) ? parsed : 0;
    };

    const recalculateRow = (row) => {
        const qty = parseNumber(row.querySelector('.line-qty')?.value);
        const rate = parseNumber(row.querySelector('.line-rate')?.value);
        const subtotal = Math.max(0, Math.round(qty * rate * 100) / 100);
        const subtotalEl = row.querySelector('.line-subtotal');

        if (subtotalEl) {
            subtotalEl.textContent = subtotal.toLocaleString('en-PK', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        }

        window.dispatchEvent(new CustomEvent('purchase-lines:changed'));

        return subtotal;
    };

    const renumberRows = () => {
        linesBody.querySelectorAll('.purchase-line').forEach((row, index) => {
            const numberEl = row.querySelector('.line-number');

            if (numberEl) {
                numberEl.textContent = String(index + 1);
            }

            row.dataset.index = String(index);
        });
    };

    const reindexFieldNames = () => {
        linesBody.querySelectorAll('.purchase-line').forEach((row, index) => {
            row.querySelector('.line-qty')?.setAttribute('name', `lines[${index}][quantity]`);
            row.querySelector('.line-unit-id-hidden')?.setAttribute('name', `lines[${index}][unit_id]`);
            row.querySelector('.line-rate')?.setAttribute('name', `lines[${index}][unit_price]`);
            row.querySelector('.line-sale-rate')?.setAttribute('name', `lines[${index}][sale_unit_price]`);

            const productSelect = row.querySelector('.line-product-select');

            if (productSelect) {
                productSelect.setAttribute('name', `lines[${index}][product_id]`);
            }
        });
    };

    const bindRow = (row) => {
        if (row.dataset.bound === '1') {
            return;
        }

        row.dataset.bound = '1';

        row.querySelector('.line-qty')?.addEventListener('input', () => recalculateRow(row));
        row.querySelector('.line-rate')?.addEventListener('input', () => recalculateRow(row));
        row.querySelector('.line-remove')?.addEventListener('click', () => removeRow(row));
        recalculateRow(row);
    };

    const clearRow = (row) => {
        row._productTomSelect?.clear(true);
        row.querySelector('.line-qty').value = '1';
        row.querySelector('.line-rate').value = '';
        row.querySelector('.line-sale-rate').value = '';
        const unitSelect = row.querySelector('.line-unit-select');
        const unitHidden = row.querySelector('.line-unit-id-hidden');

        if (unitSelect) {
            unitSelect.innerHTML = '<option value="">—</option>';
            unitSelect.disabled = true;
        }

        if (unitHidden) {
            unitHidden.value = '';
        }

        const hintEl = row.querySelector('.line-qty-hint');

        if (hintEl) {
            hintEl.textContent = '';
        }

        recalculateRow(row);
    };

    const removeRow = (row) => {
        const rows = linesBody.querySelectorAll('.purchase-line');

        if (rows.length <= 1) {
            clearRow(row);

            return;
        }

        row._productTomSelect?.destroy();
        row.remove();
        renumberRows();
        reindexFieldNames();
        window.dispatchEvent(new CustomEvent('purchase-lines:changed'));
    };

    const addRow = () => {
        const html = lineTemplate.innerHTML.replace(/__INDEX__/g, String(lineIndex));
        linesBody.insertAdjacentHTML('beforeend', html);

        const row = linesBody.lastElementChild;
        window.purchaseProductLines?.initRow(row);
        bindRow(row);
        renumberRows();
        reindexFieldNames();
        lineIndex += 1;
        row._productTomSelect?.focus();
    };

    window.purchaseInvoiceLines = { bindRow, recalculateRow, addRow };

    linesBody.querySelectorAll('.purchase-line').forEach(bindRow);
    renumberRows();

    addLineBtn?.addEventListener('click', addRow);
})();
