(() => {
    const config = window.PURCHASE_PRODUCT_CONFIG;
    const search = window.SaleInstantSearch;

    if (! config || ! search || typeof TomSelect === 'undefined') {
        return;
    }

    const getWarehouseId = () => document.getElementById('warehouse_id')?.value || '';

    const loadProducts = search.createLoader({
        buildUrl: (query) => {
            const url = new URL(config.searchUrl, window.location.origin);
            url.searchParams.set('warehouse_id', getWarehouseId());
            url.searchParams.set('q', query);

            return url;
        },
    });

    const parseNumber = (value) => {
        const parsed = parseFloat(value);

        return Number.isFinite(parsed) ? parsed : 0;
    };

    const productUnits = (product) => product?.allowed_units?.length
        ? product.allowed_units
        : (product?.allowed_purchase_units ?? []);

    const getSelectedUnitId = (row) => {
        const hidden = row.querySelector('.line-unit-id-hidden');
        const select = row.querySelector('.line-unit-select');

        if (hidden?.value) {
            return parseInt(hidden.value, 10);
        }

        return select?.value ? parseInt(select.value, 10) : 0;
    };

    const syncUnitIdField = (row, unitId) => {
        const hidden = row.querySelector('.line-unit-id-hidden');

        if (hidden) {
            hidden.value = unitId ? String(unitId) : '';
        }
    };

    const getProductForRow = (row) => {
        const selectEl = row.querySelector('.line-product-select');
        const value = selectEl?.tomselect?.getValue();

        return value ? selectEl.tomselect.options[value] : null;
    };

    const getUnitMeta = (product, unitId) => {
        const units = productUnits(product);

        if (! units.length) {
            return null;
        }

        const id = String(unitId ?? product.default_purchase_unit_id ?? '');

        return units.find((unit) => String(unit.id) === id)
            || units.find((unit) => unit.is_stock_unit)
            || units[0];
    };

    const stockUnitMeta = (product) => productUnits(product).find((unit) => unit.is_stock_unit) ?? null;

    const alternateUnitMeta = (product, excludeUnitId = null) => {
        return productUnits(product).find((unit) => {
            return ! unit.is_stock_unit && String(unit.id) !== String(excludeUnitId ?? '');
        }) ?? null;
    };

    const populateUnitSelect = (row, product) => {
        const unitSelect = row.querySelector('.line-unit-select');

        if (! unitSelect) {
            return;
        }

        const previous = getSelectedUnitId(row);
        unitSelect.innerHTML = '';
        const units = productUnits(product);

        if (! product || ! units.length) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = '—';
            unitSelect.appendChild(option);
            unitSelect.disabled = true;
            syncUnitIdField(row, '');

            return;
        }

        units.forEach((unit) => {
            const option = document.createElement('option');
            option.value = String(unit.id);
            option.textContent = unit.abbreviation;
            option.dataset.isStockUnit = unit.is_stock_unit ? '1' : '0';
            unitSelect.appendChild(option);
        });

        unitSelect.disabled = units.length <= 1;

        const defaultId = String(product.default_purchase_unit_id || units[0].id);
        const hasPrevious = units.some((unit) => String(unit.id) === String(previous));

        unitSelect.value = hasPrevious ? String(previous) : defaultId;
        syncUnitIdField(row, unitSelect.value);
    };

    const purchasePriceForUnit = (product, unitMeta) => {
        if (! product || ! unitMeta) {
            return '';
        }

        if (unitMeta.purchase_price != null) {
            return unitMeta.purchase_price;
        }

        const stockPrice = product.purchase_price_per_stock_unit ?? product.purchase_price ?? 0;
        const factor = unitMeta.units_per_stock || 1;

        return Math.round((stockPrice / factor) * 100) / 100;
    };

    const updateQtyHint = (row, product) => {
        const hintEl = row.querySelector('.line-qty-hint');
        const qty = parseNumber(row.querySelector('.line-qty')?.value);
        const unitMeta = getUnitMeta(product, getSelectedUnitId(row));
        const stockMeta = stockUnitMeta(product);

        if (! hintEl || ! product || ! unitMeta || ! stockMeta || qty <= 0 || productUnits(product).length <= 1) {
            if (hintEl) {
                hintEl.textContent = '';
            }

            return;
        }

        if (unitMeta.is_stock_unit) {
            const alternate = alternateUnitMeta(product);

            if (! alternate) {
                hintEl.textContent = '';

                return;
            }

            const altQty = Math.round(qty * alternate.units_per_stock * 1000) / 1000;
            hintEl.textContent = `= ${altQty.toLocaleString('en-PK')} ${alternate.abbreviation}`;

            return;
        }

        const stockQty = Math.round((qty / unitMeta.units_per_stock) * 1000) / 1000;
        hintEl.textContent = `= ${stockQty.toLocaleString('en-PK')} ${stockMeta.abbreviation}`;
    };

    const updateUnitLabels = (row, product) => {
        const purchaseRateUnitEl = row.querySelector('.line-purchase-rate-unit');
        const saleRateUnitEl = row.querySelector('.line-sale-rate-unit');
        const saleRateInput = row.querySelector('.line-sale-rate');
        const unitMeta = getUnitMeta(product, getSelectedUnitId(row));

        if (! product || ! unitMeta) {
            if (purchaseRateUnitEl) {
                purchaseRateUnitEl.textContent = 'per stock unit';
            }
            if (saleRateUnitEl) {
                saleRateUnitEl.textContent = 'optional';
            }

            return;
        }

        if (purchaseRateUnitEl) {
            purchaseRateUnitEl.textContent = `per ${unitMeta.abbreviation}`;
        }

        if (saleRateUnitEl) {
            saleRateUnitEl.textContent = `per ${unitMeta.abbreviation} (optional)`;
        }

        if (saleRateInput) {
            const example = unitMeta.sale_price != null
                ? Number(unitMeta.sale_price).toLocaleString('en-PK', {
                    minimumFractionDigits: unitMeta.units_per_stock > 1 ? 2 : 0,
                    maximumFractionDigits: unitMeta.units_per_stock > 1 ? 2 : 0,
                })
                : null;
            saleRateInput.placeholder = example
                ? `e.g. ${example} per ${unitMeta.abbreviation}`
                : 'Optional';
            saleRateInput.step = unitMeta.units_per_stock > 1 ? '0.01' : '1';
        }

        updateQtyHint(row, product);
    };

    const applyUnitToRow = (row, product, { resetRates = true } = {}) => {
        const rateInput = row.querySelector('.line-rate');
        const unitMeta = getUnitMeta(product, getSelectedUnitId(row));

        syncUnitIdField(row, getSelectedUnitId(row));
        updateUnitLabels(row, product);

        if (! product || ! unitMeta || ! rateInput) {
            window.purchaseInvoiceLines?.recalculateRow(row);

            return;
        }

        if (resetRates) {
            rateInput.value = String(purchasePriceForUnit(product, unitMeta));
            rateInput.step = unitMeta.units_per_stock > 1 ? '0.01' : '1';
        }

        window.purchaseInvoiceLines?.recalculateRow(row);
    };

    const applyProductToRow = (row, product) => {
        populateUnitSelect(row, product);
        applyUnitToRow(row, product, { resetRates: true });
    };

    const initRow = (row) => {
        const selectEl = row.querySelector('.line-product-select');

        if (! selectEl || selectEl.tomselect) {
            return;
        }

        const unitSelect = row.querySelector('.line-unit-select');

        unitSelect?.addEventListener('change', () => {
            syncUnitIdField(row, unitSelect.value);
            applyUnitToRow(row, getProductForRow(row), { resetRates: true });
        });

        row.querySelector('.line-qty')?.addEventListener('input', () => {
            updateQtyHint(row, getProductForRow(row));
            window.purchaseInvoiceLines?.recalculateRow(row);
        });

        const tomSelect = new TomSelect(selectEl, {
            ...search.instantSelectOptions,
            valueField: 'id',
            labelField: 'name',
            searchField: ['name', 'sku', 'barcode'],
            preload: 'focus',
            placeholder: 'Type here ...',
            load: (query, callback) => {
                if (! getWarehouseId()) {
                    callback();

                    return;
                }

                loadProducts(query, callback);
            },
            render: {
                option: (data, escape) => {
                    const query = tomSelect.control_input?.value || '';
                    const stockUnit = data.stock_unit || data.unit;
                    const stockMeta = data.allowed_units?.find((unit) => unit.is_stock_unit);
                    const alternateMeta = data.allowed_units?.find((unit) => ! unit.is_stock_unit);
                    const purchaseLabel = stockMeta
                        ? `Buy: Rs ${Number(stockMeta.purchase_price ?? data.purchase_price_per_stock_unit ?? data.purchase_price ?? 0).toLocaleString('en-PK')} / ${stockMeta.abbreviation}`
                        : (stockUnit
                            ? `Buy: Rs ${Number(data.purchase_price_per_stock_unit || data.purchase_price || 0).toLocaleString('en-PK')} / ${stockUnit}`
                            : '');
                    const saleLabel = alternateMeta?.sale_price != null
                        ? `Sell: Rs ${Number(alternateMeta.sale_price).toLocaleString('en-PK', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} / ${alternateMeta.abbreviation}`
                        : '';

                    return `<div class="py-1">
                        <div class="fw-medium">${search.highlight(data.name, query)}</div>
                        <div class="small text-muted">SKU: ${escape(data.sku || '—')}</div>
                        ${purchaseLabel || saleLabel ? `<div class="small text-muted">${escape([purchaseLabel, saleLabel].filter(Boolean).join(' · '))}</div>` : ''}
                    </div>`;
                },
                item: (data, escape) => `<div>${escape(data.name)}</div>`,
            },
            onChange(value) {
                applyProductToRow(row, value ? tomSelect.options[value] : null);
            },
        });

        selectEl.tomselect = tomSelect;
        row._productTomSelect = tomSelect;
    };

    window.purchaseProductLines = { initRow };

    document.querySelectorAll('#purchase-lines-body .purchase-line').forEach(initRow);
})();
