(() => {
    const form = document.getElementById('sale-store-form');
    const dynamicLines = document.getElementById('sale-dynamic-lines');

    if (! form || ! dynamicLines) {
        return;
    }

    let isSubmitting = false;

    const showError = (message, targets = []) => {
        window.SaleFieldErrors?.clearInvalid(form);

        targets.forEach((target) => {
            window.SaleFieldErrors?.markInvalid(target?.closest?.('.ts-wrapper') || target);
        });

        const alert = document.createElement('div');
        alert.className = 'alert alert-danger alert-dismissible fade show mt-3';
        alert.setAttribute('role', 'alert');
        alert.innerHTML = `<i class="bi bi-exclamation-triangle me-2"></i>${message}<button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
        form.prepend(alert);
        alert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    };

    const clearClientAlert = () => {
        form.querySelectorAll('.alert-danger').forEach((alert) => {
            if (! alert.textContent.includes('Please fix the following')) {
                alert.remove();
            }
        });
    };

    const collectLines = () => {
        const lines = [];

        document.querySelectorAll('#lines-body .new-sale-line').forEach((row) => {
            const productId = row._productTomSelect?.getValue();

            if (! productId) {
                return;
            }

            lines.push({
                row,
                product_id: productId,
                description: row.querySelector('.line-description')?.value || '',
                quantity: parseFloat(row.querySelector('.line-qty')?.value || '0'),
                unit_id: row.querySelector('.line-unit-select')?.value
                    || row._productTomSelect?.options[productId]?.default_unit_id
                    || '',
                unit_price: parseFloat(row.querySelector('.line-rate')?.value || '0'),
                discount_amount: parseFloat(row.querySelector('.line-discount')?.value || '0'),
                qtyInput: row.querySelector('.line-qty'),
                rateInput: row.querySelector('.line-rate'),
                discountInput: row.querySelector('.line-discount'),
            });
        });

        return lines;
    };

    const estimateGrandTotal = (lines) => {
        const subtotal = lines.reduce((sum, line) => {
            return sum + Math.max(0, (line.quantity * line.unit_price) - line.discount_amount);
        }, 0);

        const discount = parseFloat(document.getElementById('discount')?.value || '0') || 0;
        const loading = parseFloat(document.getElementById('loading_charges')?.value || '0') || 0;
        const transport = parseFloat(document.getElementById('transport_charges')?.value || '0') || 0;
        const tax = parseFloat(document.getElementById('tax')?.value || '0') || 0;

        return Math.max(0, Math.round((subtotal - discount + loading + transport + tax) * 100) / 100);
    };

    const validateClient = (lines) => {
        clearClientAlert();
        window.SaleFieldErrors?.clearInvalid(form);

        if (! lines.length) {
            showError('Add at least one product before saving the sale.', [document.getElementById('lines-table')]);

            return false;
        }

        const warehouse = document.getElementById('warehouse_id');

        if (! warehouse?.value) {
            showError('Select a warehouse before saving.', [warehouse]);

            return false;
        }

        for (const line of lines) {
            if (! line.quantity || line.quantity <= 0) {
                showError('Quantity must be greater than zero for every product line.', [line.qtyInput]);

                return false;
            }

            if (line.unit_price < 0) {
                showError('Selling price cannot be negative.', [line.rateInput]);

                return false;
            }

            if (line.discount_amount < 0) {
                showError('Line discount cannot be negative.', [line.discountInput]);

                return false;
            }
        }

        const numericFields = [
            { id: 'discount', label: 'Discount' },
            { id: 'loading_charges', label: 'Loading charges' },
            { id: 'transport_charges', label: 'Transport charges' },
        ];

        for (const field of numericFields) {
            const input = document.getElementById(field.id);
            const value = parseFloat(input?.value || '0') || 0;

            if (value < 0) {
                showError(`${field.label} cannot be negative.`, [input]);

                return false;
            }
        }

        if (estimateGrandTotal(lines) <= 0) {
            showError('Grand total must be greater than zero. Check product quantities, prices, and discounts.', [
                document.getElementById('summary-grand-total'),
            ]);

            return false;
        }

        for (const line of lines) {
            const product = line.row._productTomSelect?.options[line.product_id];
            const stockAvailable = product?.current_stock ?? product?.stock_quantity ?? 0;

            if (stockAvailable <= 0 || product?.is_out_of_stock) {
                showError(`${product?.name || 'Product'} is out of stock.`, [line.row.querySelector('.line-product-select')]);

                return false;
            }

            if (! window.saleProductLines?.validateRowQuantity?.(line.row)) {
                const remaining = window.saleProductLines?.getRemainingStock?.(line.row, product) ?? 0;
                const unitLabel = line.row.querySelector('.line-unit-select')?.selectedOptions?.[0]?.textContent?.trim() || '';

                showError(
                    `Cannot sell more than available stock for ${product?.name || 'product'}. Available: ${remaining}${unitLabel ? ` ${unitLabel}` : ''}.`,
                    [line.qtyInput],
                );

                return false;
            }
        }

        return true;
    };

    const appendHidden = (name, value) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        dynamicLines.appendChild(input);
    };

    const setSubmitting = (submitting) => {
        isSubmitting = submitting;
        form.querySelectorAll('[type="submit"]').forEach((button) => {
            button.disabled = submitting;
        });
    };

    form.addEventListener('submit', (event) => {
        if (isSubmitting) {
            event.preventDefault();

            return;
        }

        dynamicLines.innerHTML = '';

        const lines = collectLines();

        if (! validateClient(lines)) {
            event.preventDefault();

            return;
        }

        lines.forEach((line, index) => {
            appendHidden(`lines[${index}][product_id]`, line.product_id);
            appendHidden(`lines[${index}][description]`, line.description);
            appendHidden(`lines[${index}][quantity]`, line.quantity);
            if (line.unit_id) {
                appendHidden(`lines[${index}][unit_id]`, line.unit_id);
            }
            appendHidden(`lines[${index}][unit_price]`, line.unit_price);
            appendHidden(`lines[${index}][discount_amount]`, line.discount_amount);
        });

        setSubmitting(true);
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            setSubmitting(false);
        }
    });
})();
