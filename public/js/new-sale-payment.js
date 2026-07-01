(() => {
    const config = window.SALE_PAYMENT_CONFIG;
    const root = document.getElementById('new-sale-form');

    if (! config || ! root) {
        return;
    }

    const paymentModeSelect = document.getElementById('payment_mode');
    const paidAmountInput = document.getElementById('paid_amount');
    const paidAmountWrap = document.getElementById('paid-amount-wrap');
    const paymentReferenceWrap = document.getElementById('payment-reference-wrap');
    const paymentReferenceLabel = document.getElementById('payment-reference-label');
    const paymentReferenceInput = document.getElementById('payment_reference');
    const paidAmountHint = document.getElementById('paid-amount-hint');
    const paymentTypeBadge = document.getElementById('payment-type-badge');
    const remainingWrap = document.getElementById('remaining-balance-wrap');
    const advanceWrap = document.getElementById('advance-balance-wrap');
    const remainingLabel = document.getElementById('remaining-balance-label');
    const advanceFromAccountWrap = document.getElementById('advance-from-account-wrap');

    const formatMoney = (amount) => 'Rs ' + Math.round(amount).toLocaleString('en-PK');

    const setBilingualText = (element, key) => {
        if (! element) {
            return;
        }

        const pack = window.ERP_I18N?.[key];

        if (! pack?.en) {
            return;
        }

        if (pack.ur) {
            element.innerHTML = `<span class="erp-label-en">${pack.en}</span><span class="erp-label-ur">${pack.ur}</span>`;
            return;
        }

        element.textContent = pack.en;
    };

    const customerAdvanceAvailable = () => {
        const profile = window.saleCustomerCreditUi?.getProfile?.();

        if (! profile || profile.is_walk_in) {
            return 0;
        }

        return parseFloat(profile.advance_credit ?? 0) || Math.max(0, -(parseFloat(profile.outstanding_balance || 0) || 0));
    };

    const advanceAppliedToSale = (grandTotal) => {
        const advance = customerAdvanceAvailable();

        if (advance <= 0 || grandTotal <= 0) {
            return 0;
        }

        return Math.min(advance, grandTotal);
    };

    const suggestedCashPayment = (grandTotal) => {
        return Math.max(0, grandTotal - advanceAppliedToSale(grandTotal));
    };

    const getSelectedMode = () => config.modes.find((mode) => mode.value === paymentModeSelect?.value)
        || config.modes[0];

    const resolvePaymentType = (mode, paidAmount, grandTotal) => {
        if (mode === 'credit') {
            return 'credit';
        }

        if (grandTotal <= 0) {
            return 'full';
        }

        if (paidAmount >= grandTotal) {
            return paidAmount > grandTotal ? 'advance' : 'full';
        }

        if (paidAmount > 0) {
            return 'partial';
        }

        return 'credit';
    };

    const updatePaymentTypeBadge = (type) => {
        if (! paymentTypeBadge) {
            return;
        }

        const color = config.typeColors[type] || 'secondary';
        paymentTypeBadge.textContent = config.typeLabels[type] || type;
        paymentTypeBadge.className = `erp-badge bg-${color} text-white`;
    };

    const updatePaymentFields = () => {
        const mode = getSelectedMode();
        const isCredit = mode.value === 'credit';
        const advance = customerAdvanceAvailable();
        const grandTotal = window.saleCalculations?.getGrandTotal?.() || 0;

        if (isCredit) {
            paidAmountInput.value = '0';
            paidAmountInput.readOnly = true;
            paidAmountWrap?.classList.add('opacity-75');
            paidAmountHint.textContent = advance > 0
                ? 'Credit sale. Customer advance will be applied first; the rest stays on account.'
                : 'Credit sale — full amount will remain on customer account.';
        } else {
            paidAmountInput.readOnly = false;
            paidAmountWrap?.classList.remove('opacity-75');
            paidAmountHint.textContent = advance > 0
                ? 'Customer advance is applied first. Enter cash only for any remaining amount.'
                : mode.value === 'cash'
                    ? 'Cash sales default to full payment. Reduce amount for partial payment.'
                    : 'Enter amount received for this sale.';
        }

        if (mode.requiresReference) {
            paymentReferenceWrap?.classList.remove('d-none');
            paymentReferenceLabel.textContent = mode.referenceLabel;
            paymentReferenceInput.placeholder = mode.referenceLabel;
        } else {
            paymentReferenceWrap?.classList.add('d-none');
            paymentReferenceInput.value = '';
        }

        if (! isCredit && mode.value === 'cash' && document.activeElement !== paidAmountInput && grandTotal > 0) {
            paidAmountInput.value = String(suggestedCashPayment(grandTotal));
        }

        window.saleCalculations?.recalculate();
    };

    const updatePaymentSummary = (detail) => {
        const grandTotal = detail.grandTotal || 0;
        const paidAmount = detail.paidAmount || 0;
        const advanceFromAccount = advanceAppliedToSale(grandTotal);
        const effectivePaid = paidAmount + advanceFromAccount;
        const remaining = Math.max(0, grandTotal - effectivePaid);
        const advance = Math.max(0, paidAmount - Math.max(0, grandTotal - advanceFromAccount));
        const mode = paymentModeSelect?.value || 'cash';
        const paymentType = resolvePaymentType(mode, effectivePaid, grandTotal);

        document.getElementById('payment-grand-total').textContent = formatMoney(grandTotal);
        document.getElementById('payment-paid-display').textContent = formatMoney(paidAmount);

        if (advanceFromAccount > 0) {
            advanceFromAccountWrap?.classList.remove('d-none');
            document.getElementById('advance-from-account').textContent = formatMoney(advanceFromAccount);
        } else {
            advanceFromAccountWrap?.classList.add('d-none');
        }

        updatePaymentTypeBadge(paymentType);

        if (paymentType === 'advance') {
            remainingWrap?.classList.add('d-none');
            advanceWrap?.classList.remove('d-none');
            document.getElementById('advance-balance').textContent = formatMoney(advance);
        } else {
            advanceWrap?.classList.add('d-none');
            remainingWrap?.classList.remove('d-none');
            document.getElementById('balance-due').textContent = formatMoney(remaining);
            setBilingualText(remainingLabel, paymentType === 'credit' ? 'credit_balance' : 'remaining_balance');
            document.getElementById('balance-due').classList.toggle('text-success', remaining <= 0);
            document.getElementById('balance-due').classList.toggle('text-danger', remaining > 0);
        }
    };

    paymentModeSelect?.addEventListener('change', () => {
        updatePaymentFields();
        window.saleCustomerSelect?.preserveSelection?.();
    });
    paidAmountInput?.addEventListener('input', () => window.saleCalculations?.recalculate());

    window.addEventListener('sale-customer:changed', () => {
        updatePaymentFields();
    });

    window.addEventListener('sale-totals:changed', (event) => {
        const grandTotal = event.detail.grandTotal || 0;
        const mode = paymentModeSelect?.value;

        if (mode === 'cash' && document.activeElement !== paidAmountInput) {
            const nextPaid = String(suggestedCashPayment(grandTotal));

            if (paidAmountInput.value !== nextPaid) {
                paidAmountInput.value = nextPaid;
            }
        }

        const paidAmount = parseFloat(paidAmountInput?.value || '0') || 0;
        updatePaymentSummary({ ...event.detail, paidAmount });
    });

    window.salePayment = {
        updatePaymentFields,
        updatePaymentSummary,
        suggestedCashPayment,
        advanceAppliedToSale,
    };

    updatePaymentFields();
})();
