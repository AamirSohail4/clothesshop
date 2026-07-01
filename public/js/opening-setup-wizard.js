(function () {
    'use strict';

    const form = document.getElementById('opening_setup_form');
    const saveOnlyField = document.getElementById('save_only_field');
    const skipStepField = document.getElementById('skip_step_field');
    const saveLaterBtn = document.getElementById('save_later_btn');
    const skipStepBtn = document.getElementById('skip_step_btn');

    if (!form) {
        return;
    }

    const lineConfigs = {
        stock: { bodyId: 'stock_lines_body', templateId: 'stock_line_template', prefix: 'stock_lines', addBtnId: 'add_stock_line', tableWrapId: null, emptyId: null },
        customer: { bodyId: 'customer_lines_body', templateId: 'customer_line_template', prefix: 'customer_lines', addBtnId: 'add_customer_line', tableWrapId: null, emptyId: null },
        supplier: { bodyId: 'supplier_lines_body', templateId: 'supplier_line_template', prefix: 'supplier_lines', addBtnId: 'add_supplier_line', tableWrapId: null, emptyId: null },
        loan: { bodyId: 'loan_lines_body', templateId: 'loan_line_template', prefix: 'loan_lines', addBtnId: 'add_loan_line', tableWrapId: 'loan_lines_table_wrap', emptyId: 'loan_lines_empty' },
        asset: { bodyId: 'asset_lines_body', templateId: 'asset_line_template', prefix: 'fixed_asset_lines', addBtnId: 'add_asset_line', tableWrapId: 'asset_lines_table_wrap', emptyId: 'asset_lines_empty' },
    };

    function reindexRows(body, prefix) {
        body.querySelectorAll('.erp-opening-line-row').forEach((row, index) => {
            row.querySelectorAll('[name]').forEach((input) => {
                const field = input.getAttribute('name').replace(/\[\d+\]/, `[${index}]`);
                input.setAttribute('name', field);
            });
        });
    }

    function showOptionalTable(type) {
        const config = lineConfigs[type];

        if (!config) {
            return;
        }

        if (config.tableWrapId) {
            document.getElementById(config.tableWrapId)?.classList.remove('d-none');
        }

        if (config.emptyId) {
            document.getElementById(config.emptyId)?.classList.add('d-none');
        }
    }

    function hideOptionalTableIfEmpty(type) {
        const config = lineConfigs[type];
        const body = document.getElementById(config?.bodyId ?? '');

        if (!config || !body || body.querySelectorAll('.erp-opening-line-row').length > 0) {
            return;
        }

        if (config.tableWrapId) {
            document.getElementById(config.tableWrapId)?.classList.add('d-none');
        }

        if (config.emptyId) {
            document.getElementById(config.emptyId)?.classList.remove('d-none');
        }
    }

    function addLine(type) {
        const config = lineConfigs[type];
        if (!config) {
            return;
        }

        const body = document.getElementById(config.bodyId);
        const template = document.getElementById(config.templateId);

        if (!body || !template) {
            return;
        }

        showOptionalTable(type);

        const index = body.querySelectorAll('.erp-opening-line-row').length;
        const row = template.content.firstElementChild.cloneNode(true);

        row.querySelectorAll('[data-name]').forEach((input) => {
            const field = input.getAttribute('data-name');
            input.setAttribute('name', `${config.prefix}[${index}][${field}]`);
            input.removeAttribute('data-name');
        });

        body.appendChild(row);

        if (type === 'stock' && window.openingSetupStock) {
            window.openingSetupStock.initRow(row);
        }
    }

    function clearOptionalLines(type) {
        const config = lineConfigs[type];
        const body = document.getElementById(config?.bodyId ?? '');

        if (body) {
            body.innerHTML = '';
        }

        hideOptionalTableIfEmpty(type);
    }

    document.addEventListener('click', (event) => {
        const removeBtn = event.target.closest('.erp-remove-line');
        if (removeBtn) {
            const row = removeBtn.closest('.erp-opening-line-row');
            const body = row?.parentElement;
            const container = body?.closest('.erp-opening-lines');
            const type = container?.dataset.lineType;
            const config = lineConfigs[type];
            const allowEmpty = container?.dataset.allowEmpty === '1';
            const rowCount = body?.querySelectorAll('.erp-opening-line-row').length ?? 0;

            if (row && body && config && (allowEmpty || rowCount > 1)) {
                row.remove();
                reindexRows(body, config.prefix);
                hideOptionalTableIfEmpty(type);
            }
        }

        Object.entries(lineConfigs).forEach(([type, config]) => {
            if (event.target.closest(`#${config.addBtnId}`)) {
                event.preventDefault();
                addLine(type);
            }
        });
    });

    if (saveLaterBtn && saveOnlyField) {
        saveLaterBtn.addEventListener('click', () => {
            if (skipStepField) {
                skipStepField.value = '0';
            }
            saveOnlyField.value = '1';
            form.submit();
        });
    }

    if (skipStepBtn && skipStepField) {
        skipStepBtn.addEventListener('click', () => {
            const step = Number(window.OPENING_SETUP_CONFIG?.step || 0);

            if (step === 7) {
                clearOptionalLines('loan');
            }

            if (step === 8) {
                clearOptionalLines('asset');
            }

            saveOnlyField.value = '0';
            skipStepField.value = '1';
            form.submit();
        });
    }

    form.addEventListener('submit', () => {
        if (skipStepField && skipStepField.value !== '1') {
            skipStepField.value = '0';
        }
    });
})();
