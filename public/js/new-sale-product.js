(() => {
    const config = window.SALE_PRODUCT_CONFIG;
    const search = window.SaleInstantSearch;

    if (! config || ! search || typeof TomSelect === 'undefined') {
        return;
    }

    const getWarehouseId = () => document.getElementById('warehouse_id')?.value || '';

    const formatMoney = (amount) => 'Rs ' + Math.round(amount).toLocaleString('en-PK');

    const formatRate = (amount, product) => {
        const decimals = product?.uses_alternate_sale_unit ? 2 : 0;
        const formatted = Number(amount).toLocaleString('en-PK', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        });
        const unit = product?.unit ? `/${product.unit}` : '';

        return `Rs ${formatted}${unit}`;
    };

    const formatStock = (quantity, unitOrProduct) => {
        const unit = typeof unitOrProduct === 'string'
            ? unitOrProduct
            : (unitOrProduct?.unit || unitOrProduct?.abbreviation);
        const formatted = Number(quantity).toLocaleString('en-PK', {
            maximumFractionDigits: 3,
        });

        if (Number(quantity) <= 0) {
            return 'Out of Stock';
        }

        let text = unit ? `${formatted} ${unit} in stock` : `${formatted} in stock`;

        if (typeof unitOrProduct === 'object' && unitOrProduct?.uses_alternate_sale_unit && unitOrProduct?.stock_quantity != null) {
            const stockFormatted = Number(unitOrProduct.stock_quantity).toLocaleString('en-PK', {
                maximumFractionDigits: 3,
            });
            text += ` (${stockFormatted} ${unitOrProduct.stock_unit})`;
        }

        return text;
    };

    const loadProducts = search.createLoader({
        buildUrl: (query) => {
            const url = new URL(config.searchUrl, window.location.origin);
            url.searchParams.set('warehouse_id', getWarehouseId());
            url.searchParams.set('q', query);

            return url;
        },
    });

    const getUnitMeta = (product, unitId) => {
        if (! product?.allowed_units?.length) {
            return null;
        }

        const id = String(unitId ?? product.default_unit_id ?? '');

        return product.allowed_units.find((unit) => String(unit.id) === id) || product.allowed_units[0];
    };

    const toStockQuantity = (product, quantity, unitId) => {
        const unit = getUnitMeta(product, unitId);
        const factor = unit?.units_per_stock || 1;

        return (parseFloat(quantity || '0') || 0) / factor;
    };

    const fromStockQuantity = (product, stockQuantity, unitId) => {
        const unit = getUnitMeta(product, unitId);
        const factor = unit?.units_per_stock || 1;

        return (parseFloat(stockQuantity || '0') || 0) * factor;
    };

    const getLineUnitId = (row, product) => {
        const select = row.querySelector('.line-unit-select');

        if (select?.value) {
            return select.value;
        }

        return product?.default_unit_id || '';
    };

    const getUsedQuantityForProduct = (productId, excludeRow = null) => {
        let usedStock = 0;

        document.querySelectorAll('#lines-body .new-sale-line').forEach((row) => {
            if (row === excludeRow) {
                return;
            }

            if (String(row._productTomSelect?.getValue()) !== String(productId)) {
                return;
            }

            const product = row._productTomSelect?.options[productId];
            const qty = parseFloat(row.querySelector('.line-qty')?.value || '0') || 0;
            usedStock += toStockQuantity(product, qty, getLineUnitId(row, product));
        });

        return usedStock;
    };

    const getRemainingStock = (row, product) => {
        if (! product) {
            return 0;
        }

        const productId = product.id;
        const usedElsewhere = getUsedQuantityForProduct(productId, row);
        const stockAvailable = Math.max(0, (product.stock_quantity ?? product.current_stock ?? 0) - usedElsewhere);

        return fromStockQuantity(product, stockAvailable, getLineUnitId(row, product));
    };

    const applyQtyLimit = (row, product) => {
        const qtyInput = row.querySelector('.line-qty');

        if (! qtyInput) {
            return;
        }

        const remaining = getRemainingStock(row, product);
        qtyInput.max = remaining > 0 ? String(remaining) : '0';
        qtyInput.dataset.availableStock = String(remaining);

        if (remaining <= 0 && product) {
            qtyInput.value = '0';
        }
    };

    const validateRowQuantity = (row) => {
        const productId = row._productTomSelect?.getValue();
        const qtyInput = row.querySelector('.line-qty');
        const product = productId ? row._productTomSelect?.options[productId] : null;

        if (! product || ! qtyInput) {
            qtyInput?.classList.remove('is-invalid');

            return true;
        }

        const remaining = getRemainingStock(row, product);
        const qty = parseFloat(qtyInput.value || '0') || 0;
        const unit = getUnitMeta(product, getLineUnitId(row, product));
        const unitLabel = unit?.abbreviation ? ` ${unit.abbreviation}` : '';

        if (qty > remaining) {
            qtyInput.classList.add('is-invalid');
            qtyInput.setCustomValidity(`Only ${remaining}${unitLabel} available in stock.`);

            return false;
        }

        qtyInput.classList.remove('is-invalid');
        qtyInput.setCustomValidity('');

        return true;
    };

    const refreshRowStockDisplay = (row, product) => {
        const stockEl = row.querySelector('.line-current-stock');

        if (! stockEl || ! product) {
            return;
        }

        const isOutOfStock = (product.stock_quantity ?? product.current_stock ?? 0) <= 0 || product.is_out_of_stock;
        const unit = getUnitMeta(product, getLineUnitId(row, product));
        const stockQty = fromStockQuantity(product, product.stock_quantity ?? product.current_stock ?? 0, unit?.id);

        stockEl.textContent = formatStock(stockQty, unit?.abbreviation || product.unit);
        stockEl.classList.toggle('text-danger', isOutOfStock);
        stockEl.classList.toggle('text-warning', ! isOutOfStock && product.is_low_stock);
        stockEl.classList.remove('d-none');
    };

    const onLineUnitChange = (row, product) => {
        applyQtyLimit(row, product);
        refreshRowStockDisplay(row, product);
        validateRowQuantity(row);

        document.querySelectorAll('#lines-body .new-sale-line').forEach((otherRow) => {
            if (otherRow === row) {
                return;
            }

            const otherProductId = otherRow._productTomSelect?.getValue();

            if (otherProductId && String(otherProductId) === String(product?.id)) {
                const otherProduct = otherRow._productTomSelect?.options[otherProductId];
                applyQtyLimit(otherRow, otherProduct);
                validateRowQuantity(otherRow);
            }
        });

        window.saleInvoiceLines?.recalculateRow(row);
    };

    const populateUnitSelect = (row, product) => {
        const select = row.querySelector('.line-unit-select');
        const rateInput = row.querySelector('.line-rate');

        if (! select) {
            return;
        }

        if (! product?.allowed_units?.length) {
            select.innerHTML = '<option value="">—</option>';
            select.disabled = true;

            return;
        }

        const hasMultiple = product.has_multiple_units || product.allowed_units.length > 1;
        select.innerHTML = product.allowed_units.map((unit) => {
            return `<option value="${unit.id}">${unit.abbreviation}</option>`;
        }).join('');
        select.disabled = ! hasMultiple;
        select.value = String(product.default_unit_id || product.allowed_units[0].id);

        const applyRateForUnit = () => {
            const unit = getUnitMeta(product, select.value);
            if (rateInput && unit) {
                rateInput.value = unit.sale_price ?? product.sale_price ?? '';
            }
            rateInput.step = hasMultiple ? '0.01' : '1';
        };

        select.onchange = () => {
            applyRateForUnit();
            onLineUnitChange(row, product);
        };

        applyRateForUnit();
    };

    const applyProductToRow = (row, product) => {
        const rateInput = row.querySelector('.line-rate');
        const descriptionInput = row.querySelector('.line-description');
        const stockEl = row.querySelector('.line-current-stock');
        const lowStockEl = row.querySelector('.line-low-stock');
        const outOfStockEl = row.querySelector('.line-out-of-stock');
        const qtyInput = row.querySelector('.line-qty');

        if (! product) {
            populateUnitSelect(row, null);
            if (stockEl) {
                stockEl.textContent = '';
                stockEl.classList.add('d-none');
            }
            lowStockEl?.classList.add('d-none');
            outOfStockEl?.classList.add('d-none');
            qtyInput?.classList.remove('is-invalid');
            window.saleInvoiceLines?.recalculateRow(row);

            return;
        }

        const isOutOfStock = (product.stock_quantity ?? product.current_stock ?? 0) <= 0 || product.is_out_of_stock;

        populateUnitSelect(row, product);

        if (rateInput && ! rateInput.value) {
            rateInput.value = product.sale_price ?? '';
        }

        if (descriptionInput && ! descriptionInput.value.trim() && product.description) {
            descriptionInput.value = product.description;
        }

        if (stockEl) {
            refreshRowStockDisplay(row, product);
        }

        outOfStockEl?.classList.toggle('d-none', ! isOutOfStock);
        lowStockEl?.classList.toggle('d-none', isOutOfStock || ! product.is_low_stock);

        applyQtyLimit(row, product);
        validateRowQuantity(row);
        window.saleInvoiceLines?.recalculateRow(row);
    };

    const withEditStockAddBack = (product) => {
        if (! product || window.SALE_FORM_MODE !== 'edit') {
            return product;
        }

        const addBack = parseFloat(window.SALE_EDIT_STOCK_ADDBACK?.[String(product.id)] || '0') || 0;

        if (addBack <= 0) {
            return product;
        }

        const current = product.current_stock ?? product.stock_quantity ?? 0;

        return {
            ...product,
            current_stock: current + addBack,
            stock_quantity: current + addBack,
        };
    };

    const fetchProduct = async (productId) => {
        const warehouseId = getWarehouseId();

        if (! productId || ! warehouseId) {
            return null;
        }

        const url = config.showUrl.replace('__ID__', productId) + '?warehouse_id=' + warehouseId;

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });

            if (! response.ok) {
                return null;
            }

            const json = await response.json();

            return withEditStockAddBack(json.product || null);
        } catch {
            return null;
        }
    };

    const isProductOutOfStock = (product) => {
        if (! product) {
            return false;
        }

        return (product.stock_quantity ?? product.current_stock ?? 0) <= 0 || product.is_out_of_stock;
    };

    const formatOptionStockLabel = (data) => {
        if (isProductOutOfStock(data)) {
            return { text: 'Out of Stock', className: 'text-danger' };
        }

        const stockQty = Number(data.current_stock ?? 0);
        const stockUnit = data.stock_unit || data.unit || 'unit';
        const formatted = stockQty.toLocaleString('en-PK', { maximumFractionDigits: 3 });

        return {
            text: `${formatted} ${stockUnit} in stock`,
            className: data.is_low_stock ? 'text-warning' : 'text-muted',
        };
    };

    const formatOptionSaleLabel = (data) => {
        const unitMeta = getUnitMeta(data, data.default_unit_id) || data.allowed_units?.[0];
        const salePrice = unitMeta?.sale_price ?? data.sale_price ?? 0;
        const unit = unitMeta?.abbreviation || data.unit || 'unit';
        const decimals = (unitMeta?.units_per_stock ?? 1) > 1 ? 2 : 0;

        return `Sell: Rs ${Number(salePrice).toLocaleString('en-PK', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals,
        })} / ${unit}`;
    };

    const mapProductResults = (items) => items || [];

    const initRow = (row) => {
        const selectEl = row.querySelector('.line-product-select');

        if (! selectEl || selectEl.tomselect) {
            return;
        }

        let lastQuery = '';

        const tomSelect = new TomSelect(selectEl, {
            ...search.instantSelectOptions,
            hideSelected: true,
            valueField: 'id',
            labelField: 'name',
            searchField: ['name', 'sku', 'barcode'],
            preload: 'focus',
            placeholder: 'Type here ...',
            load: (query, callback) => {
                const warehouseId = getWarehouseId();

                if (! warehouseId) {
                    callback();

                    return;
                }

                lastQuery = query;

                loadProducts(query, (items) => {
                    const mapped = mapProductResults(items).map(withEditStockAddBack);
                    callback(mapped);

                    if (search.tryAutoSelect(tomSelect, lastQuery, mapped, ['barcode', 'sku'])) {
                        return;
                    }

                    tomSelect.wrapper?.classList.remove('erp-search-loading');
                });
            },
            render: {
                option: (data, escape) => {
                    const query = tomSelect.control_input?.value || '';
                    const stock = formatOptionStockLabel(data);
                    const saleLabel = formatOptionSaleLabel(data);
                    const isOut = isProductOutOfStock(data);

                    return `<div class="py-1${isOut ? ' option--out-of-stock' : ''}">
                        <div class="fw-medium">${search.highlight(data.name, query)}</div>
                        <div class="small text-muted">SKU: ${search.highlight(data.sku || '—', query)}</div>
                        <div class="small ${stock.className}">${escape(stock.text)} · ${escape(saleLabel)}</div>
                    </div>`;
                },
                item: (data, escape) => `<div>${escape(data.name)}</div>`,
                no_results: () => '<div class="py-2 px-2 text-muted small">No product found. Try name, SKU, or barcode.</div>',
                loading: () => '<div class="py-2 px-2 text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Searching…</div>',
            },
            onChange(value) {
                const product = value ? tomSelect.options[value] : null;

                if (product && ((product.current_stock ?? 0) <= 0 || product.is_out_of_stock)) {
                    tomSelect.clear(true);
                    applyProductToRow(row, null);
                    const outOfStock = window.ERP_I18N?.out_of_stock?.en || ':name is out of stock and cannot be sold.';
                    window.alert(outOfStock.replace(':name', product.name));

                    return;
                }

                applyProductToRow(row, product);

                if (product) {
                    document.querySelectorAll('#lines-body .new-sale-line').forEach((otherRow) => {
                        if (otherRow !== row && String(otherRow._productTomSelect?.getValue()) === String(product.id)) {
                            applyQtyLimit(otherRow, otherRow._productTomSelect.options[product.id]);
                            validateRowQuantity(otherRow);
                        }
                    });
                    window.saleInvoiceLines?.focusField(row, 'description');
                }
            },
            onLoad() {
                tomSelect.wrapper?.classList.remove('erp-search-loading');
            },
        });

        const handleOptionSelect = tomSelect.onOptionSelect.bind(tomSelect);

        tomSelect.hook('instead', 'onOptionSelect', (evt, optionEl) => {
            const value = optionEl?.dataset?.value;
            const product = value ? tomSelect.options[value] : null;

            if (isProductOutOfStock(product)) {
                const outOfStock = window.ERP_I18N?.out_of_stock?.en || ':name is out of stock and cannot be sold.';
                window.alert(outOfStock.replace(':name', product.name));

                return;
            }

            return handleOptionSelect(evt, optionEl);
        });

        tomSelect.on('type', () => {
            tomSelect.wrapper?.classList.add('erp-search-loading');
        });

        selectEl.tomselect = tomSelect;
        row._productTomSelect = tomSelect;
    };

    const clearRow = (row) => {
        window.saleInvoiceLines?.clearRow(row);
    };

    const refreshRowStock = async (row) => {
        const productId = row._productTomSelect?.getValue();

        if (! productId) {
            return;
        }

        const product = await fetchProduct(productId);

        if (! product) {
            return;
        }

        if ((product.current_stock ?? 0) <= 0 || product.is_out_of_stock) {
            row._productTomSelect.clear(true);
            applyProductToRow(row, null);

            return;
        }

        row._productTomSelect.addOption(product);
        row._productTomSelect.refreshOptions(false);
        applyProductToRow(row, product);
    };

    const refreshAllStocks = () => {
        document.querySelectorAll('#lines-body .new-sale-line').forEach((row) => {
            refreshRowStock(row);
        });
    };

    const restoreInitialLine = async (row, line, index) => {
        if (! line?.product_id) {
            return;
        }

        while (document.querySelectorAll('#lines-body .new-sale-line').length <= index) {
            window.saleInvoiceLines?.addRow('product');
        }

        const targetRow = document.querySelectorAll('#lines-body .new-sale-line')[index];

        if (! targetRow) {
            return;
        }

        if (! targetRow._productTomSelect) {
            initRow(targetRow);
        }

        if (! targetRow._productTomSelect) {
            return;
        }

        const product = await fetchProduct(line.product_id);

        if (! product) {
            return;
        }

        const tomSelect = targetRow._productTomSelect;
        tomSelect.addOption(product);
        tomSelect.setValue(String(line.product_id), true);
        applyProductToRow(targetRow, product);

        const unitSelect = targetRow.querySelector('.line-unit-select');

        if (line.unit_id && unitSelect) {
            unitSelect.value = String(line.unit_id);
            onLineUnitChange(targetRow, product);
        }

        const qtyInput = targetRow.querySelector('.line-qty');
        const rateInput = targetRow.querySelector('.line-rate');
        const discountInput = targetRow.querySelector('.line-discount');
        const descriptionInput = targetRow.querySelector('.line-description');

        if (qtyInput && line.quantity != null) {
            qtyInput.value = String(line.quantity);
        }

        if (rateInput && line.unit_price != null) {
            rateInput.value = String(line.unit_price);
        }

        if (discountInput) {
            discountInput.value = String(line.discount_amount ?? line.discount ?? 0);
        }

        if (descriptionInput && line.description) {
            descriptionInput.value = line.description;
        }

        applyQtyLimit(targetRow, product);
        validateRowQuantity(targetRow);
        window.saleInvoiceLines?.recalculateRow(targetRow);
    };

    const restoreInitialLines = async () => {
        const lines = window.SALE_INITIAL_LINES || [];

        if (! lines.length || window.SALE_FORM_MODE !== 'edit') {
            return;
        }

        for (let index = 0; index < lines.length; index++) {
            await restoreInitialLine(null, lines[index], index);
        }

        window.dispatchEvent(new CustomEvent('sale-lines:changed'));
    };

    const bootProductLines = () => {
        initAllRows();
        restoreInitialLines();
    };

    const initAllRows = () => {
        document.querySelectorAll('#lines-body .new-sale-line').forEach(initRow);
    };

    window.saleProductLines = {
        initRow,
        clearRow,
        refreshAllStocks,
        validateRowQuantity,
        getRemainingStock,
        getUsedQuantityForProduct,
        restoreInitialLines,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootProductLines);
    } else {
        bootProductLines();
    }

    document.getElementById('warehouse_id')?.addEventListener('change', refreshAllStocks);

    document.getElementById('lines-body')?.addEventListener('input', (event) => {
        if (! event.target.classList.contains('line-qty')) {
            return;
        }

        const row = event.target.closest('.new-sale-line');

        validateRowQuantity(row);
        document.querySelectorAll('#lines-body .new-sale-line').forEach((otherRow) => {
            if (otherRow === row) {
                return;
            }

            const productId = otherRow._productTomSelect?.getValue();
            const rowProductId = row._productTomSelect?.getValue();

            if (productId && rowProductId && String(productId) === String(rowProductId)) {
                const otherProduct = otherRow._productTomSelect?.options[productId];
                applyQtyLimit(otherRow, otherProduct);
            }

            validateRowQuantity(otherRow);
        });
    });
})();
