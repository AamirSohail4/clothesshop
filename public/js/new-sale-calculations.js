(() => {
    const root = document.getElementById('new-sale-form');

    if (! root) {
        return;
    }

    const summaryFields = ['discount', 'loading_charges', 'transport_charges', 'tax', 'paid_amount'];

    const formatMoney = (amount) => 'Rs ' + Math.round(amount).toLocaleString('en-PK');

    const parseNumber = (value) => {
        const parsed = parseFloat(value);

        return Number.isFinite(parsed) ? parsed : 0;
    };

    const roundMoney = (amount) => Math.round(amount * 100) / 100;

    let lastTotals = {
        subtotal: 0,
        discount: 0,
        loadingCharges: 0,
        transportCharges: 0,
        tax: 0,
        grandTotal: 0,
        paidAmount: 0,
        remainingBalance: 0,
        advanceBalance: 0,
    };

    const getLinesSubtotal = () => {
        let subtotal = 0;

        document.querySelectorAll('#lines-body .new-sale-line').forEach((row) => {
            const qty = parseNumber(row.querySelector('.line-qty')?.value);
            const rate = parseNumber(row.querySelector('.line-rate')?.value);
            const lineDiscount = parseNumber(row.querySelector('.line-discount')?.value);

            subtotal += Math.max(0, qty * rate - lineDiscount);
        });

        return roundMoney(subtotal);
    };

    const recalculate = () => {
        const subtotal = getLinesSubtotal();
        const discount = parseNumber(document.getElementById('discount')?.value);
        const loadingCharges = parseNumber(document.getElementById('loading_charges')?.value);
        const transportCharges = parseNumber(document.getElementById('transport_charges')?.value);
        const tax = parseNumber(document.getElementById('tax')?.value);
        const paidAmount = parseNumber(document.getElementById('paid_amount')?.value);

        const grandTotal = roundMoney(
            Math.max(0, subtotal - discount + loadingCharges + transportCharges + tax)
        );
        const remainingBalance = roundMoney(Math.max(0, grandTotal - paidAmount));
        const advanceBalance = roundMoney(Math.max(0, paidAmount - grandTotal));

        const subtotalEl = document.getElementById('summary-subtotal');
        const grandTotalEl = document.getElementById('summary-grand-total');

        if (subtotalEl) {
            subtotalEl.textContent = formatMoney(subtotal);
        }

        if (grandTotalEl) {
            grandTotalEl.textContent = formatMoney(grandTotal);
        }

        lastTotals = {
            subtotal,
            discount,
            loadingCharges,
            transportCharges,
            tax,
            grandTotal,
            paidAmount,
            remainingBalance,
            advanceBalance,
        };

        window.dispatchEvent(new CustomEvent('sale-totals:changed', {
            detail: lastTotals,
        }));
    };

    summaryFields.forEach((fieldId) => {
        document.getElementById(fieldId)?.addEventListener('input', recalculate);
    });

    window.addEventListener('sale-lines:changed', recalculate);

    window.saleCalculations = {
        recalculate,
        getGrandTotal: () => lastTotals.grandTotal,
        getTotals: () => ({ ...lastTotals }),
    };

    recalculate();
})();
