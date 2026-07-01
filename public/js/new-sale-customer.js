(() => {
    const config = window.SALE_CUSTOMER_CONFIG;
    const search = window.SaleInstantSearch;
    const selectEl = document.getElementById('customer_id');

    if (! config || ! selectEl || ! search || typeof TomSelect === 'undefined') {
        return;
    }

    const walkInOption = {
        id: config.walkInValue,
        name: config.walkInLabel,
        phone: '',
        address: '',
        balance: 0,
        credit_limit: 0,
        outstanding_balance: 0,
        has_unpaid_balance: false,
    };

    const initialOptions = [walkInOption];

    Array.from(selectEl.options).forEach((option) => {
        if (option.value && option.value !== config.walkInValue) {
            initialOptions.push({
                id: String(option.value),
                name: option.textContent.trim(),
                phone: option.dataset.phone || '',
                address: option.dataset.address || '',
                balance: parseFloat(option.dataset.balance) || 0,
                outstanding_balance: parseFloat(option.dataset.balance) || 0,
                advance_credit: Math.max(0, -(parseFloat(option.dataset.balance) || 0)),
                has_advance_credit: (parseFloat(option.dataset.balance) || 0) < 0,
                credit_limit: parseFloat(option.dataset.creditLimit) || 0,
            });
        }
    });

    const initialValue = selectEl.querySelector('[selected]')?.value
        || selectEl.value
        || config.walkInValue;

    let selectedCustomerSnapshot = initialOptions.find((option) => String(option.id) === String(initialValue))
        || walkInOption;
    let skipRestoreUntil = 0;

    const mapCustomerResults = (items) => (items || [])
        .filter((item) => ! item.is_walk_in && String(item.id) !== String(config.walkInValue))
        .map((item) => ({
            ...item,
            id: String(item.id),
        }));

    const searchInput = document.getElementById('customer_search_query');
    const searchBtn = document.getElementById('customer-search-btn');
    const searchFeedback = document.getElementById('customer-search-feedback');
    const searchResultsEl = document.getElementById('customer-search-results');

    const formatMoney = (amount) => 'Rs ' + Math.round(amount).toLocaleString('en-PK');

    const rememberSelection = (data) => {
        if (! data || String(data.id) === config.walkInValue) {
            selectedCustomerSnapshot = walkInOption;

            return;
        }

        const outstandingBalance = parseFloat(data.outstanding_balance ?? data.balance ?? 0) || 0;
        const advanceCredit = parseFloat(data.advance_credit ?? 0) || Math.max(0, -outstandingBalance);

        selectedCustomerSnapshot = {
            id: String(data.id),
            name: data.name,
            phone: data.phone || '',
            address: data.address || '',
            balance: outstandingBalance,
            outstanding_balance: outstandingBalance,
            advance_credit: advanceCredit,
            has_advance_credit: advanceCredit > 0,
            credit_limit: parseFloat(data.credit_limit ?? 0) || 0,
            has_unpaid_balance: data.has_unpaid_balance ?? (outstandingBalance > 0),
        };
    };

    const ensureSelectedOption = () => {
        const value = tomSelect.getValue();

        if (! value || String(value) === String(config.walkInValue)) {
            return;
        }

        const key = String(value);

        if (tomSelect.options[key]) {
            return;
        }

        if (selectedCustomerSnapshot && String(selectedCustomerSnapshot.id) === key) {
            tomSelect.addOption(selectedCustomerSnapshot);
            tomSelect.refreshOptions(false);
            tomSelect.setValue(key, true);
        }
    };

    const restoreSelectionIfLost = () => {
        if (Date.now() < skipRestoreUntil) {
            return;
        }

        const value = tomSelect.getValue();
        const expected = selectedCustomerSnapshot?.id;

        if (! expected || expected === config.walkInValue) {
            return;
        }

        if (String(value) === String(expected)) {
            ensureSelectedOption();

            return;
        }

        ensureSelectedOption();
        tomSelect.setValue(String(expected), true);
        window.dispatchEvent(new CustomEvent('sale-customer:changed', {
            detail: tomSelect.options[String(expected)] || selectedCustomerSnapshot,
        }));
    };

    const tomSelect = new TomSelect(selectEl, {
        ...search.instantSelectOptions,
        valueField: 'id',
        labelField: 'name',
        searchField: ['name', 'phone'],
        options: initialOptions,
        items: [initialValue],
        openOnFocus: false,
        shouldLoad: () => false,
        placeholder: 'Selected customer',
        render: {
            option: (data, escape) => `<div>${escape(data.name)}</div>`,
            item: (data, escape) => `<div>${escape(data.name)}</div>`,
        },
        onChange(value) {
            const data = String(value) === String(config.walkInValue)
                ? walkInOption
                : (tomSelect.options[String(value)] || selectedCustomerSnapshot || walkInOption);

            rememberSelection(data);

            if (searchInput) {
                if (! value || String(value) === String(config.walkInValue)) {
                    searchInput.value = '';
                    clearSearchResults();
                } else if (data?.name) {
                    searchInput.value = data.name;
                }
            }

            window.dispatchEvent(new CustomEvent('sale-customer:changed', { detail: data }));
        },
        onLoad() {
            tomSelect.wrapper?.classList.remove('erp-search-loading');
            ensureSelectedOption();
        },
        onBlur() {
            window.setTimeout(restoreSelectionIfLost, 0);
        },
    });

    const buildCustomerProfile = (customer) => {
        const id = String(customer.id);
        const outstandingBalance = parseFloat(customer.outstanding_balance ?? customer.balance ?? 0) || 0;
        const advanceCredit = parseFloat(customer.advance_credit ?? 0) || Math.max(0, -outstandingBalance);

        return {
            id,
            name: customer.name,
            phone: customer.phone || '',
            address: customer.address || '',
            balance: outstandingBalance,
            outstanding_balance: outstandingBalance,
            advance_credit: advanceCredit,
            has_advance_credit: advanceCredit > 0,
            credit_limit: parseFloat(customer.credit_limit ?? 0) || 0,
            has_unpaid_balance: customer.has_unpaid_balance ?? (outstandingBalance > 0),
            is_walk_in: false,
            last_payment_date_formatted: customer.last_payment_date_formatted ?? '—',
            last_purchase_date_formatted: customer.last_purchase_date_formatted ?? '—',
        };
    };

    const showSearchFeedback = (message, isError = true) => {
        if (! searchFeedback) {
            return;
        }

        if (! message) {
            searchFeedback.textContent = '';
            searchFeedback.classList.add('d-none');

            return;
        }

        searchFeedback.textContent = message;
        searchFeedback.classList.toggle('text-danger', isError);
        searchFeedback.classList.toggle('text-muted', ! isError);
        searchFeedback.classList.remove('d-none');
    };

    const clearSearchResults = () => {
        if (! searchResultsEl) {
            return;
        }

        searchResultsEl.innerHTML = '';
        searchResultsEl.classList.add('d-none');
    };

    const renderSearchResults = (results, query) => {
        if (! searchResultsEl) {
            return;
        }

        searchResultsEl.innerHTML = '';

        results.forEach((item) => {
            const button = document.createElement('button');
            const balance = parseFloat(item.outstanding_balance ?? item.balance ?? 0) || 0;
            const phone = item.phone
                ? `<span class="text-muted ms-2 small">${search.escapeHtml(item.phone)}</span>`
                : '';
            const balanceLabel = balance > 0
                ? `<span class="text-danger small">${formatMoney(balance)} due</span>`
                : '';

            button.type = 'button';
            button.className = 'list-group-item list-group-item-action';
            button.innerHTML = `<div class="d-flex justify-content-between align-items-center gap-2">
                <span><span class="fw-medium">${search.highlight(item.name, query)}</span>${phone}</span>
                ${balanceLabel}
            </div>`;

            button.addEventListener('click', async () => {
                clearSearchResults();
                const profile = await fetchCustomerProfile(item.id) || item;
                selectCustomerFromSearch(profile);
            });

            searchResultsEl.appendChild(button);
        });

        searchResultsEl.classList.remove('d-none');
    };

    const addCustomerToSelect = (customer) => {
        const profile = buildCustomerProfile(customer);
        skipRestoreUntil = Date.now() + 600;

        clearSearchResults();
        rememberSelection(profile);
        tomSelect.addOption(profile);
        tomSelect.refreshOptions(false);
        tomSelect.setValue(profile.id, true);

        window.saleCustomerCreditUi?.applyCustomerProfile?.(profile);

        window.dispatchEvent(new CustomEvent('sale-customer:changed', {
            detail: profile,
        }));
    };

    const selectCustomerFromSearch = (customer) => {
        const profile = buildCustomerProfile(customer);
        skipRestoreUntil = Date.now() + 600;

        clearSearchResults();
        rememberSelection(profile);
        tomSelect.addOption(profile);
        tomSelect.refreshOptions(false);
        tomSelect.setValue(profile.id, true);

        if (searchInput) {
            searchInput.value = profile.name;
        }

        showSearchFeedback('');

        window.saleCustomerCreditUi?.applyCustomerProfile?.(profile);

        window.dispatchEvent(new CustomEvent('sale-customer:changed', {
            detail: profile,
        }));
    };

    const fetchCustomerProfile = async (customerId) => {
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

    const fetchCustomerSearch = async (query) => {
        const url = new URL(config.searchUrl, window.location.origin);
        url.searchParams.set('q', query);

        const response = await fetch(url, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (! response.ok) {
            return [];
        }

        const json = await response.json();

        return mapCustomerResults(json.data || []);
    };

    const findAutoSelectMatch = (results, query) => {
        const needle = query.toLowerCase();

        const exact = results.find((item) => {
            const name = String(item.name || '').toLowerCase();
            const phone = String(item.phone || '').toLowerCase();

            return name === needle || phone === needle;
        });

        if (exact) {
            return exact;
        }

        if (results.length === 1) {
            return results[0];
        }

        const partialMatches = results.filter((item) => {
            const name = String(item.name || '').toLowerCase();
            const phone = String(item.phone || '').toLowerCase();

            return name.includes(needle) || phone.includes(needle);
        });

        return partialMatches.length === 1 ? partialMatches[0] : null;
    };

    const runCustomerSearch = async () => {
        const query = searchInput?.value.trim() || '';

        if (! query) {
            showSearchFeedback('Type a customer name or phone number.');
            searchInput?.focus();

            return;
        }

        showSearchFeedback('');
        clearSearchResults();
        skipRestoreUntil = Date.now() + 2000;
        searchBtn?.setAttribute('disabled', 'disabled');
        tomSelect.wrapper?.classList.add('erp-search-loading');

        try {
            const results = await fetchCustomerSearch(query);

            results.forEach((item) => {
                tomSelect.addOption(item);
            });
            tomSelect.refreshOptions(false);

            if (results.length === 0) {
                showSearchFeedback('No customer found. Try another name or phone.');

                return;
            }

            const autoMatch = findAutoSelectMatch(results, query);

            if (autoMatch) {
                const profile = await fetchCustomerProfile(autoMatch.id) || autoMatch;
                selectCustomerFromSearch(profile);

                return;
            }

            renderSearchResults(results, query);
            showSearchFeedback(`${results.length} customers found. Select one.`, false);
        } catch {
            showSearchFeedback('Could not search customers. Please try again.');
        } finally {
            tomSelect.wrapper?.classList.remove('erp-search-loading');
            searchBtn?.removeAttribute('disabled');
        }
    };

    searchBtn?.addEventListener('click', runCustomerSearch);

    searchInput?.addEventListener('input', () => {
        clearSearchResults();
    });

    searchInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            runCustomerSearch();
        }
    });

    window.saleCustomerSelect = {
        getValue: () => tomSelect.getValue(),
        setWalkIn: () => tomSelect.setValue(config.walkInValue, true),
        addCustomer: addCustomerToSelect,
        focus: () => searchInput?.focus() || tomSelect.focus(),
        preserveSelection: restoreSelectionIfLost,
        search: runCustomerSearch,
    };

    document.getElementById('payment_mode')?.addEventListener('change', () => {
        window.setTimeout(restoreSelectionIfLost, 0);
    });

    document.addEventListener('keydown', (event) => {
        if (event.altKey && ! event.ctrlKey && ! event.metaKey && event.key.toLowerCase() === 'c') {
            if (! event.target.closest('input, textarea, select, .ts-control')) {
                event.preventDefault();
                searchInput?.focus();
            }
        }
    });

    const modalEl = document.getElementById('addCustomerModal');
    const form = document.getElementById('add-customer-form');
    const alertEl = document.getElementById('add-customer-alert');
    const submitBtn = document.getElementById('add-customer-submit');
    const submitLabel = submitBtn?.querySelector('.submit-label');
    const submitLoading = submitBtn?.querySelector('.submit-loading');

    const showAlert = (message) => {
        if (! alertEl) {
            return;
        }

        alertEl.textContent = message;
        alertEl.classList.remove('d-none');
    };

    const hideAlert = () => {
        alertEl?.classList.add('d-none');
    };

    const setSubmitting = (isSubmitting) => {
        submitBtn.disabled = isSubmitting;
        submitLabel?.classList.toggle('d-none', isSubmitting);
        submitLoading?.classList.toggle('d-none', ! isSubmitting);
    };

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        hideAlert();
        setSubmitting(true);

        const formData = new FormData(form);

        try {
            const response = await fetch(config.storeUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken,
                },
                body: formData,
            });

            const json = await response.json();

            if (! response.ok) {
                const message = json.message
                    || Object.values(json.errors || {}).flat().join(' ')
                    || 'Could not save customer.';

                showAlert(message);
                setSubmitting(false);

                return;
            }

            addCustomerToSelect(json.customer);
            if (searchInput) {
                searchInput.value = json.customer.name || '';
            }
            form.reset();
            document.getElementById('new_customer_credit_limit').value = '0';

            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.hide();
        } catch {
            showAlert('Network error. Please try again.');
        }

        setSubmitting(false);
    });

    modalEl?.addEventListener('hidden.bs.modal', () => {
        hideAlert();
        form?.reset();
        document.getElementById('new_customer_credit_limit').value = '0';
        setSubmitting(false);
    });

    rememberSelection(selectedCustomerSnapshot);

    if (searchInput && selectedCustomerSnapshot?.name && String(selectedCustomerSnapshot.id) !== String(config.walkInValue)) {
        searchInput.value = selectedCustomerSnapshot.name;
    }
})();
