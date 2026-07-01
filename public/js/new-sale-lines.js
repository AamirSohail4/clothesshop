(() => {
    const linesBody = document.getElementById('lines-body');
    const lineTemplate = document.getElementById('new-sale-line-template');
    const addLineBtn = document.getElementById('add-line-btn');

    if (! linesBody || ! lineTemplate) {
        return;
    }

    let lineIndex = linesBody.querySelectorAll('.new-sale-line').length;

    const fieldOrder = ['product', 'description', 'qty', 'rate', 'discount'];

    const formatAmount = (amount) => Number(amount).toLocaleString('en-PK', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    const parseNumber = (value) => {
        const parsed = parseFloat(value);

        return Number.isFinite(parsed) ? parsed : 0;
    };

    const recalculateRow = (row) => {
        const qty = parseNumber(row.querySelector('.line-qty')?.value);
        const rate = parseNumber(row.querySelector('.line-rate')?.value);
        const discount = parseNumber(row.querySelector('.line-discount')?.value);
        const amount = Math.max(0, Math.round((qty * rate - discount) * 100) / 100);
        const amountEl = row.querySelector('.line-amount');

        if (amountEl) {
            amountEl.textContent = formatAmount(amount);
        }

        window.dispatchEvent(new CustomEvent('sale-lines:changed'));

        return amount;
    };

    const renumberRows = () => {
        linesBody.querySelectorAll('.new-sale-line').forEach((row, index) => {
            const numberEl = row.querySelector('.line-number');

            if (numberEl) {
                numberEl.textContent = String(index + 1);
            }

            row.dataset.index = String(index);
        });
    };

    const focusField = (row, field) => {
        if (! row) {
            return;
        }

        if (field === 'product') {
            row._productTomSelect?.focus();

            return;
        }

        const selector = {
            description: '.line-description',
            qty: '.line-qty',
            rate: '.line-rate',
            discount: '.line-discount',
        }[field];

        const input = row.querySelector(selector);

        if (input) {
            input.focus();
            input.select?.();
        }
    };

    const focusNextField = (row, currentField) => {
        const currentIndex = fieldOrder.indexOf(currentField);

        if (currentIndex === -1 || currentIndex === fieldOrder.length - 1) {
            addRow('product');

            return;
        }

        focusField(row, fieldOrder[currentIndex + 1]);
    };

    const bindRow = (row) => {
        if (row.dataset.bound === '1') {
            return;
        }

        row.dataset.bound = '1';

        row.querySelector('.line-qty')?.addEventListener('input', () => {
            window.saleProductLines?.validateRowQuantity?.(row);
            recalculateRow(row);
        });
        row.querySelector('.line-rate')?.addEventListener('input', () => recalculateRow(row));
        row.querySelector('.line-discount')?.addEventListener('input', () => recalculateRow(row));

        row.querySelector('.line-description')?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                focusField(row, 'qty');
            }
        });

        row.querySelector('.line-qty')?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                focusField(row, 'rate');
            }
        });

        row.querySelector('.line-rate')?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                focusField(row, 'discount');
            }
        });

        row.querySelector('.line-discount')?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                addRow('product');
            }
        });

        row.querySelector('.line-remove')?.addEventListener('click', () => {
            removeRow(row);
        });

        row.querySelector('.line-remove')?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                removeRow(row);
            }
        });

        recalculateRow(row);
    };

    const clearRow = (row) => {
        row._productTomSelect?.clear(true);
        row.querySelector('.line-description').value = '';
        row.querySelector('.line-qty').value = '1';
        row.querySelector('.line-rate').value = '';
        row.querySelector('.line-discount').value = '0';
        row.querySelector('.line-unit').textContent = '—';
        row.querySelector('.line-current-stock')?.classList.add('d-none');
        row.querySelector('.line-low-stock')?.classList.add('d-none');
        recalculateRow(row);
    };

    const removeRow = (row) => {
        const rows = linesBody.querySelectorAll('.new-sale-line');

        if (rows.length <= 1) {
            clearRow(row);
            focusField(row, 'product');

            return;
        }

        const rowIndex = Array.from(rows).indexOf(row);
        row._productTomSelect?.destroy();
        row.remove();
        renumberRows();

        const nextRow = linesBody.querySelectorAll('.new-sale-line')[Math.min(rowIndex, rows.length - 2)];
        focusField(nextRow, 'product');
    };

    const addRow = (focusFieldName = 'product') => {
        const html = lineTemplate.innerHTML.replace(/__INDEX__/g, String(lineIndex));
        linesBody.insertAdjacentHTML('beforeend', html);

        const row = linesBody.lastElementChild;
        window.saleProductLines?.initRow(row);
        bindRow(row);
        renumberRows();
        lineIndex += 1;
        focusField(row, focusFieldName);
    };

    window.saleInvoiceLines = {
        bindRow,
        clearRow,
        recalculateRow,
        renumberRows,
        addRow,
        removeRow,
        focusField,
    };

    linesBody.querySelectorAll('.new-sale-line').forEach((row) => {
        bindRow(row);
    });

    renumberRows();

    addLineBtn?.addEventListener('click', () => addRow('product'));

    document.getElementById('new-sale-form')?.addEventListener('keydown', (event) => {
        if (! (event.ctrlKey || event.metaKey) || event.key !== 'Enter') {
            return;
        }

        if (! event.target.closest('#lines-table, .erp-invoice-items-footer, #add-line-btn')) {
            return;
        }

        event.preventDefault();
        addRow('product');
    });
})();
