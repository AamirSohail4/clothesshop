(() => {
    const root = document.getElementById('new-sale-form');

    if (! root) {
        return;
    }

    const config = window.SALE_CUSTOMER_CONFIG || {};
    let currentCreditProfile = null;

    const formatMoney = (amount) => 'Rs ' + Math.round(amount).toLocaleString('en-PK');

    const formatCreditLimit = (amount) => {
        if (! amount || amount <= 0) {
            return 'No credit limit';
        }

        return formatMoney(amount);
    };

    const setText = (id, value) => {
        const el = document.getElementById(id);

        if (el) {
            el.textContent = value;
        }
    };

    const toggleVisible = (id, visible) => {
        document.getElementById(id)?.classList.toggle('d-none', ! visible);
    };

    const fetchCreditProfile = async (customerId) => {
        if (! customerId || customerId === config.walkInValue) {
            return null;
        }

        const url = config.showUrl?.replace('__ID__', customerId);

        if (! url) {
            return null;
        }

        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });

            if (! response.ok) {
                return null;
            }

            const json = await response.json();

            return json.customer || null;
        } catch {
            return null;
        }
    };

    const updateProjectedOutstanding = (detail) => {
        const wrap = document.getElementById('customer-total-outstanding-wrap');
        const amountEl = document.getElementById('customer-total-outstanding');

        if (! wrap || ! amountEl || ! currentCreditProfile || currentCreditProfile.is_walk_in) {
            wrap?.classList.add('d-none');

            return;
        }

        const invoiceRemaining = detail?.grandTotal ?? window.saleCalculations?.getGrandTotal?.() ?? 0;
        const paidAmount = parseFloat(document.getElementById('paid_amount')?.value || '0') || 0;
        const mode = document.getElementById('payment_mode')?.value || 'cash';
        const advanceCredit = parseFloat(currentCreditProfile.advance_credit ?? 0)
            || Math.max(0, -(parseFloat(currentCreditProfile.outstanding_balance || 0) || 0));
        const advanceApplied = Math.min(advanceCredit, invoiceRemaining);
        const cashPaid = mode === 'credit' ? 0 : paidAmount;
        const totalOutstanding = (currentCreditProfile.outstanding_balance || 0)
            + invoiceRemaining
            - advanceApplied
            - cashPaid;

        if (totalOutstanding < 0) {
            amountEl.textContent = `Advance ${formatMoney(Math.abs(totalOutstanding))}`;
            amountEl.classList.remove('text-danger');
            amountEl.classList.add('text-success');
        } else {
            amountEl.textContent = formatMoney(totalOutstanding);
            amountEl.classList.toggle('text-danger', totalOutstanding > 0);
            amountEl.classList.toggle('text-success', totalOutstanding <= 0);
        }
        wrap.classList.remove('d-none');
    };

    const isWalkInCustomer = (customer) => {
        if (! customer) {
            return true;
        }

        if (customer.is_walk_in === true) {
            return true;
        }

        return String(customer.id) === String(config.walkInValue);
    };

    const applyCreditProfile = (profile) => {
        currentCreditProfile = profile;
        window.saleCustomerCredit = profile;

        const phone = document.getElementById('customer_phone');
        const address = document.getElementById('customer_address');
        const creditLimit = document.getElementById('customer_credit_limit');
        const balanceEl = document.getElementById('customer_balance');
        const balanceWrap = document.getElementById('customer-balance-wrap');
        const warningText = document.getElementById('customer-unpaid-warning-text');

        if (! phone || ! address || ! creditLimit || ! balanceEl) {
            return;
        }

        if (! profile || isWalkInCustomer(profile)) {
            phone.value = '';
            phone.placeholder = '—';
            address.value = '';
            address.placeholder = '—';
            creditLimit.value = '';
            creditLimit.placeholder = '—';
            toggleVisible('customer-credit-panel', false);
            toggleVisible('customer-history-panel', false);
            toggleVisible('customer-unpaid-warning', false);
            toggleVisible('customer-total-outstanding-wrap', false);

            return;
        }

        phone.value = profile.phone || '';
        phone.placeholder = profile.phone ? '' : '—';
        address.value = profile.address || '';
        address.placeholder = profile.address ? '' : '—';
        creditLimit.value = formatCreditLimit(profile.credit_limit || 0);

        const balance = parseFloat(profile.outstanding_balance || 0) || 0;
        const advanceCredit = parseFloat(profile.advance_credit ?? 0) || Math.max(0, -balance);

        if (advanceCredit > 0) {
            document.getElementById('customer-balance-label')?.replaceChildren(document.createTextNode('Advance Credit'));
            balanceEl.textContent = formatMoney(advanceCredit);
            balanceEl.classList.remove('text-danger');
            balanceEl.classList.add('text-success');
            balanceWrap?.classList.remove('erp-customer-balance--due');
            balanceWrap?.classList.add('erp-customer-balance--clear');
        } else {
            document.getElementById('customer-balance-label')?.replaceChildren(document.createTextNode('Remaining Balance'));
            balanceEl.textContent = formatMoney(balance);
            balanceEl.classList.toggle('text-danger', balance > 0);
            balanceEl.classList.toggle('text-success', balance <= 0);
            balanceWrap?.classList.toggle('erp-customer-balance--due', balance > 0);
            balanceWrap?.classList.toggle('erp-customer-balance--clear', balance <= 0);
        }

        setText('customer_last_payment', profile.last_payment_date_formatted || '—');
        setText('customer_last_purchase', profile.last_purchase_date_formatted || '—');

        toggleVisible('customer-credit-panel', true);
        toggleVisible('customer-history-panel', true);
        toggleVisible('customer-unpaid-warning', profile.has_unpaid_balance === true);

        if (warningText && balance > 0) {
            warningText.textContent = `This customer has a previous unpaid balance of ${formatMoney(balance)}. Credit sale is allowed.`;
        }

        updateProjectedOutstanding();
    };

    const normalizeCustomerProfile = (customer) => {
        const outstandingBalance = parseFloat(customer.outstanding_balance ?? customer.balance ?? 0) || 0;
        const advanceCredit = parseFloat(customer.advance_credit ?? 0) || Math.max(0, -outstandingBalance);

        return {
            ...customer,
            id: String(customer.id),
            is_walk_in: false,
            phone: customer.phone || '',
            address: customer.address || '',
            credit_limit: parseFloat(customer.credit_limit ?? 0) || 0,
            outstanding_balance: outstandingBalance,
            balance: outstandingBalance,
            advance_credit: advanceCredit,
            has_advance_credit: customer.has_advance_credit ?? (advanceCredit > 0),
            has_unpaid_balance: customer.has_unpaid_balance ?? (outstandingBalance > 0),
            last_payment_date_formatted: customer.last_payment_date_formatted ?? '—',
            last_purchase_date_formatted: customer.last_purchase_date_formatted ?? '—',
        };
    };

    const updateCustomerFields = async (customer) => {
        if (isWalkInCustomer(customer)) {
            applyCreditProfile({ is_walk_in: true });

            return;
        }

        let profile = customer;

        if (customer.last_payment_date_formatted === undefined) {
            profile = await fetchCreditProfile(customer.id) || customer;
        }

        applyCreditProfile(normalizeCustomerProfile(profile));
    };

    window.addEventListener('sale-customer:changed', (event) => {
        updateCustomerFields(event.detail);
    });

    window.addEventListener('sale-totals:changed', (event) => {
        updateProjectedOutstanding(event.detail);
    });
    document.getElementById('paid_amount')?.addEventListener('input', updateProjectedOutstanding);
    document.getElementById('payment_mode')?.addEventListener('change', updateProjectedOutstanding);

    window.saleCustomerCreditUi = {
        updateProjectedOutstanding,
        getProfile: () => currentCreditProfile,
        applyCustomerProfile: (customer) => {
            if (isWalkInCustomer(customer)) {
                applyCreditProfile({ is_walk_in: true });

                return;
            }

            applyCreditProfile(normalizeCustomerProfile(customer));
        },
        updateCustomerFields,
    };

    window.dispatchEvent(new CustomEvent('sale-customer:changed', {
        detail: { is_walk_in: true, id: config.walkInValue },
    }));

    const invoiceConfig = window.SALE_INVOICE_CONFIG || {};
    const invoiceNumberEl = document.getElementById('next-invoice-number');
    const saleDateEl = document.getElementById('sale_date');
    let invoicePreviewTimer = null;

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

    saleDateEl?.addEventListener('change', () => {
        clearTimeout(invoicePreviewTimer);
        invoicePreviewTimer = setTimeout(() => {
            updateInvoiceNumberPreview(saleDateEl.value);
        }, 150);
    });

    if (saleDateEl?.value) {
        updateInvoiceNumberPreview(saleDateEl.value);
    }
})();
