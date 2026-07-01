(() => {
    const markInvalid = (element) => {
        if (! element) {
            return;
        }

        element.classList.add('is-invalid');

        if (element.classList.contains('ts-wrapper')) {
            element.classList.add('is-invalid');
        }
    };

    const clearInvalid = (root) => {
        root?.querySelectorAll('.is-invalid').forEach((element) => {
            element.classList.remove('is-invalid');
        });
    };

    const fieldMap = {
        customer_id: () => document.getElementById('customer_id')?.closest('.ts-wrapper') || document.getElementById('customer_id'),
        warehouse_id: () => document.getElementById('warehouse_id'),
        discount: () => document.getElementById('discount'),
        loading_charges: () => document.getElementById('loading_charges'),
        transport_charges: () => document.getElementById('transport_charges'),
        paid_amount: () => document.getElementById('paid_amount'),
        payment_reference: () => document.getElementById('payment_reference'),
        grand_total: () => document.getElementById('summary-grand-total')?.closest('.erp-summary-row'),
        lines: () => document.getElementById('lines-table'),
    };

    const lineFieldMap = {
        quantity: '.line-qty',
        unit_price: '.line-rate',
        discount_amount: '.line-discount',
        product_id: '.line-product-select',
    };

    const applyServerFieldErrors = () => {
        const errors = window.SALE_FIELD_ERRORS;

        if (! errors || typeof errors !== 'object') {
            return;
        }

        Object.entries(errors).forEach(([key, messages]) => {
            const lineMatch = key.match(/^lines\.(\d+)\.(\w+)$/);

            if (lineMatch) {
                const index = Number(lineMatch[1]);
                const field = lineMatch[2];
                const row = document.querySelectorAll('#lines-body .new-sale-line, #lines-body .line-row')[index];
                const selector = lineFieldMap[field];
                const target = selector ? row?.querySelector(selector) : row;

                markInvalid(target?.closest('.ts-wrapper') || target);

                return;
            }

            const resolver = fieldMap[key];
            const target = resolver ? resolver() : document.querySelector(`[name="${key}"]`);

            markInvalid(target?.closest('.ts-wrapper') || target);
        });
    };

    window.SaleFieldErrors = {
        clearInvalid,
        markInvalid,
        applyServerFieldErrors,
    };

    document.addEventListener('DOMContentLoaded', applyServerFieldErrors);
})();
