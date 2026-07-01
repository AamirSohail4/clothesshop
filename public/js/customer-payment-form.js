(() => {
    const customerSelect = document.getElementById('customer_id');
    const balanceHint = document.getElementById('customer-balance-hint');
    const modeSelect = document.getElementById('mode');
    const bankWrap = document.getElementById('bank-reference-wrap');
    const bankInput = document.getElementById('reference_no');
    const paymentDateEl = document.getElementById('payment_date');
    const invoiceConfig = window.CUSTOMER_PAYMENT_CONFIG || {};
    const invoiceNumberEl = document.getElementById('next-invoice-number');
    let invoicePreviewTimer = null;

    if (! modeSelect || ! bankWrap) {
        return;
    }

    const formatMoney = (amount) => 'Rs ' + Math.round(amount).toLocaleString('en-PK');

    const updateBalanceHint = () => {
        if (! customerSelect || ! balanceHint) {
            return;
        }

        const option = customerSelect.selectedOptions[0];

        if (! option || ! option.value) {
            balanceHint.textContent = '';

            return;
        }

        const balance = parseFloat(option.dataset.balance || '0') || 0;
        balanceHint.textContent = balance > 0
            ? `Remaining balance: ${formatMoney(balance)}`
            : balance < 0
                ? `Advance credit: ${formatMoney(Math.abs(balance))}`
                : 'No remaining balance on account.';
    };

    const updateBankField = () => {
        const isBank = modeSelect.value === 'bank';

        bankWrap.classList.toggle('d-none', ! isBank);

        if (bankInput) {
            bankInput.required = isBank;

            if (! isBank) {
                bankInput.value = '';
            }
        }
    };

    const updateInvoiceNumberPreview = async (date) => {
        if (! invoiceNumberEl || ! invoiceConfig.previewUrl) {
            return;
        }

        const url = new URL(invoiceConfig.previewUrl, window.location.origin);

        if (date) {
            url.searchParams.set('date', date);
        }

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });

            if (! response.ok) {
                return;
            }

            const json = await response.json();
            invoiceNumberEl.textContent = json.number || invoiceNumberEl.textContent;
        } catch {
            // Keep current preview on network errors.
        }
    };

    customerSelect?.addEventListener('change', updateBalanceHint);
    modeSelect.addEventListener('change', updateBankField);
    paymentDateEl?.addEventListener('change', () => {
        clearTimeout(invoicePreviewTimer);
        invoicePreviewTimer = setTimeout(() => {
            updateInvoiceNumberPreview(paymentDateEl.value);
        }, 150);
    });

    updateBalanceHint();
    updateBankField();

    if (paymentDateEl?.value) {
        updateInvoiceNumberPreview(paymentDateEl.value);
    }
})();
