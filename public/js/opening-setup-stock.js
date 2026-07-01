(function () {
    'use strict';

    const config = window.OPENING_SETUP_CONFIG;

    if (!config) {
        return;
    }

    const productMap = Object.fromEntries(
        (config.products || []).map((product) => [String(product.id), product]),
    );

    const parseNumber = (value) => {
        const parsed = parseFloat(value);

        return Number.isFinite(parsed) ? parsed : 0;
    };

    const productUnits = (product) => product?.allowed_units || [];

    const stockUnitMeta = (product) => productUnits(product).find((unit) => unit.is_stock_unit) ?? null;

    const alternateUnitMeta = (product, excludeUnitId = null) => {
        return productUnits(product).find((unit) => {
            return !unit.is_stock_unit && String(unit.id) !== String(excludeUnitId ?? '');
        }) ?? null;
    };

    const getUnitMeta = (product, unitId) => {
        const units = productUnits(product);

        if (!units.length) {
            return null;
        }

        const id = String(unitId ?? product.default_unit_id ?? '');

        return units.find((unit) => String(unit.id) === id)
            || units.find((unit) => unit.is_stock_unit)
            || units[0];
    };

    const populateUnitSelect = (row, product, selectedUnitId = null) => {
        const unitSelect = row.querySelector('.opening-stock-unit');

        if (!unitSelect) {
            return;
        }

        const previous = selectedUnitId ?? unitSelect.value;
        unitSelect.innerHTML = '';
        const units = productUnits(product);

        if (!product || !units.length) {
            const option = document.createElement('option');
            option.value = '';
            option.textContent = '—';
            unitSelect.appendChild(option);
            unitSelect.disabled = true;

            return;
        }

        units.forEach((unit) => {
            const option = document.createElement('option');
            option.value = String(unit.id);
            option.textContent = unit.abbreviation;
            unitSelect.appendChild(option);
        });

        unitSelect.disabled = units.length <= 1;

        const defaultId = String(product.default_unit_id || units[0].id);
        const hasPrevious = units.some((unit) => String(unit.id) === String(previous));

        unitSelect.value = hasPrevious ? String(previous) : defaultId;
    };

    const updateQtyHint = (row, product) => {
        const hintEl = row.querySelector('.opening-stock-qty-hint');
        const qty = parseNumber(row.querySelector('.opening-stock-qty')?.value);
        const unitSelect = row.querySelector('.opening-stock-unit');
        const unitMeta = getUnitMeta(product, unitSelect?.value);
        const stockMeta = stockUnitMeta(product);

        if (!hintEl || !product || !unitMeta || !stockMeta || qty <= 0 || productUnits(product).length <= 1) {
            if (hintEl) {
                hintEl.textContent = '';
            }

            return;
        }

        if (unitMeta.is_stock_unit) {
            const alternate = alternateUnitMeta(product);

            if (!alternate) {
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

    const applyProductToRow = (row, productId, preserveUnitId = null) => {
        const product = productMap[String(productId)] || null;
        populateUnitSelect(row, product, preserveUnitId);
        updateQtyHint(row, product);
    };

    function initRow(row) {
        if (row.dataset.stockInit === '1') {
            return;
        }

        row.dataset.stockInit = '1';

        const productSelect = row.querySelector('.opening-stock-product');
        const unitSelect = row.querySelector('.opening-stock-unit');
        const qtyInput = row.querySelector('.opening-stock-qty');

        productSelect?.addEventListener('change', () => {
            applyProductToRow(row, productSelect.value, null);
        });

        unitSelect?.addEventListener('change', () => {
            updateQtyHint(row, productMap[String(productSelect?.value || '')] || null);
        });

        qtyInput?.addEventListener('input', () => {
            updateQtyHint(row, productMap[String(productSelect?.value || '')] || null);
        });

        if (productSelect?.value) {
            applyProductToRow(row, productSelect.value, unitSelect?.value || null);
        }
    }

    window.openingSetupStock = {
        initRow,
        initAll() {
            document.querySelectorAll('#stock_lines_body .opening-stock-line').forEach(initRow);
        },
    };

    if (document.getElementById('stock_lines_body')) {
        window.openingSetupStock.initAll();
    }
})();
