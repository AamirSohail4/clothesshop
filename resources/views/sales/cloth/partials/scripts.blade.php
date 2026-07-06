<script>
    window.CLOTH_POS_CONFIG = {
        products: @json($clothCatalog),
        initialCart: @json($initialCart ?? []),
        initialDiscount: @json((float) ($initialDiscount ?? 0)),
        initialTax: @json((float) ($initialTax ?? 0)),
        walkInCustomerId: @json($walkInCustomerId),
        walkInLabel: @json(bilingual_en('sales.walk_in')),
        isEdit: @json($isEdit ?? false),
        productSearchUrl: @json(route('sales.products.index')),
        productShowUrl: @json(route('sales.products.show', ['product' => '__ID__'])),
        customerSearchUrl: @json(route('sales.customers.index')),
        customerShowUrl: @json(route('sales.customers.show', ['customer' => '__ID__'])),
        customerStoreUrl: @json(route('sales.customers.store')),
        newSaleUrl: @json(route('sales.create')),
        holdStorageKey: 'cloth_pos_held_orders_v1',
        csrfToken: @json(csrf_token()),
        currency: 'Rs',
        businessName: @json(business_configuration()?->business_name ?? config('erp.brand')),
    };
</script>
<script>
(() => {
    const config = window.CLOTH_POS_CONFIG;
    if (!config) return;

    const els = {
        form: document.getElementById('cloth-pos-form'),
        grid: document.getElementById('cloth-pos-product-grid'),
        emptyState: document.getElementById('cloth-pos-empty-state'),
        cartLines: document.getElementById('cloth-pos-cart-lines'),
        cartEmpty: document.getElementById('cloth-pos-cart-empty'),
        cartPill: document.getElementById('cloth-pos-cart-pill'),
        linesHost: document.getElementById('cloth-pos-lines'),
        barcodeInput: document.getElementById('cloth-pos-barcode'),
        searchInput: document.getElementById('cloth-pos-search'),
        categoryFilter: document.getElementById('cloth-pos-category'),
        brandFilter: document.getElementById('cloth-pos-brand'),
        warehouseSelect: document.getElementById('cloth-pos-warehouse-select'),
        warehouseHidden: document.getElementById('cloth-pos-warehouse-id'),
        customerSearch: document.getElementById('cloth-pos-customer-search'),
        customerIdInput: document.getElementById('cloth-pos-customer-id'),
        customerMeta: document.getElementById('cloth-pos-customer-meta'),
        customerResults: document.getElementById('cloth-pos-customer-results'),
        paymentModeInput: document.getElementById('cloth-pos-payment-mode'),
        paidAmountInput: document.getElementById('cloth-pos-paid-amount'),
        paymentReferenceInput: document.getElementById('cloth-pos-payment-reference'),
        invoiceDiscountInput: document.getElementById('cloth-pos-invoice-discount-input'),
        invoiceDiscountHidden: document.getElementById('cloth-pos-invoice-discount'),
        taxInput: document.getElementById('cloth-pos-tax-input'),
        taxHidden: document.getElementById('cloth-pos-tax'),
        subtotalEl: document.getElementById('cloth-pos-subtotal'),
        grandTotalEl: document.getElementById('cloth-pos-grand-total'),
        payBtnTotal: document.getElementById('cloth-pos-pay-btn-total'),
        paymentLabel: document.getElementById('cloth-pos-payment-label'),
        checkoutBtn: document.getElementById('cloth-pos-checkout-btn'),
        printBtn: document.getElementById('cloth-pos-print-btn'),
        saveEditBtn: document.getElementById('cloth-pos-save-edit-btn'),
        clearBtn: document.getElementById('cloth-pos-clear-btn'),
        holdOpenBtn: document.getElementById('cloth-pos-hold-open-btn'),
        heldBadge: document.getElementById('cloth-pos-held-badge'),
        processing: document.getElementById('cloth-pos-processing'),
        paymentModalEl: document.getElementById('cloth-pos-payment-modal'),
        payDue: document.getElementById('cloth-pos-pay-due'),
        payCustomerLabel: document.getElementById('cloth-pos-pay-customer-label'),
        payMethods: document.querySelectorAll('.cloth-pos-pay-method'),
        payCashPanel: document.getElementById('cloth-pos-pay-cash-panel'),
        payRefPanel: document.getElementById('cloth-pos-pay-ref-panel'),
        payCreditPanel: document.getElementById('cloth-pos-pay-credit-panel'),
        payCreditBtn: document.getElementById('cloth-pos-pay-credit-btn'),
        tenderInput: document.getElementById('cloth-pos-tender-input'),
        payRefInput: document.getElementById('cloth-pos-pay-ref-input'),
        payRefLabel: document.getElementById('cloth-pos-pay-ref-label'),
        changeRow: document.getElementById('cloth-pos-change-row'),
        changeDue: document.getElementById('cloth-pos-change-due'),
        balanceRow: document.getElementById('cloth-pos-balance-row'),
        balanceDue: document.getElementById('cloth-pos-balance-due'),
        payAdvanceNote: document.getElementById('cloth-pos-pay-advance-note'),
        completeSaleBtn: document.getElementById('cloth-pos-complete-sale-btn'),
        completePrintBtn: document.getElementById('cloth-pos-complete-print-btn'),
        holdDrawerEl: document.getElementById('cloth-pos-hold-drawer'),
        heldList: document.getElementById('cloth-pos-held-list'),
        heldEmpty: document.getElementById('cloth-pos-held-empty'),
        holdLabel: document.getElementById('cloth-pos-hold-label'),
        holdSaveBtn: document.getElementById('cloth-pos-hold-save-btn'),
        addCustomerForm: document.getElementById('cloth-pos-add-customer-form'),
        addCustomerError: document.getElementById('cloth-pos-add-customer-error'),
    };

    const paymentModal = els.paymentModalEl ? bootstrap.Modal.getOrCreateInstance(els.paymentModalEl) : null;
    const holdDrawer = els.holdDrawerEl ? bootstrap.Offcanvas.getOrCreateInstance(els.holdDrawerEl) : null;
    const customerModalEl = document.getElementById('cloth-pos-customer-modal');
    const customerModal = customerModalEl ? bootstrap.Modal.getOrCreateInstance(customerModalEl) : null;

    let catalog = [...config.products];
    let cart = Array.isArray(config.initialCart) ? config.initialCart.map(normalizeCartLine).filter(Boolean) : [];
    let customerProfile = null;
    let activePayMethod = els.payMethods?.[0] || null;
    let printAfterSubmit = false;
    let selectedPaymentMode = 'cash';
    let selectedRefLabel = '';

    const money = (value) => `${config.currency} ${Math.round(value).toLocaleString('en-PK')}`;
    const round2 = (value) => Math.round((value + Number.EPSILON) * 100) / 100;
    const escapeHtml = (value) => String(value ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;');

    function normalizeCartLine(line) {
        if (!line?.product_id) return null;
        const product = catalog.find((p) => String(p.id) === String(line.product_id));
        return {
            product_id: Number(line.product_id),
            name: line.name || product?.name || 'Product',
            sku: line.sku || product?.sku || '',
            size: line.size || product?.size || '',
            color: line.color || product?.color || '',
            quantity: parseFloat(line.quantity || 1) || 1,
            unit_id: Number(line.unit_id || product?.unit_id || 0),
            unit_price: parseFloat(line.unit_price ?? product?.sale_price ?? 0) || 0,
            discount_amount: parseFloat(line.discount_amount || 0) || 0,
        };
    }

    const getWarehouseId = () => els.warehouseHidden?.value || els.warehouseSelect?.value || '';
    const findProduct = (id) => catalog.find((item) => String(item.id) === String(id));
    const normalize = (value) => String(value || '').trim().toLowerCase();
    const isWalkIn = () => String(els.customerIdInput?.value) === String(config.walkInCustomerId);

    const getCartLineTotal = (line) => round2((line.quantity * line.unit_price) - line.discount_amount);
    const getSubtotal = () => round2(cart.reduce((sum, line) => sum + getCartLineTotal(line), 0));
    const getGrandTotal = () => {
        const discount = parseFloat(els.invoiceDiscountInput?.value || '0') || 0;
        const tax = parseFloat(els.taxInput?.value || '0') || 0;
        return Math.max(0, round2(getSubtotal() - discount + tax));
    };

    const customerAdvance = () => {
        if (!customerProfile || customerProfile.is_walk_in) return 0;
        return parseFloat(customerProfile.advance_credit || 0) || 0;
    };

    const amountDueAfterAdvance = () => Math.max(0, round2(getGrandTotal() - customerAdvance()));

    function updateTotals() {
        const subtotal = getSubtotal();
        const grandTotal = getGrandTotal();
        const due = amountDueAfterAdvance();

        els.subtotalEl.textContent = money(subtotal);
        els.grandTotalEl.textContent = money(grandTotal);
        els.payBtnTotal.textContent = money(grandTotal);
        els.invoiceDiscountHidden.value = String(parseFloat(els.invoiceDiscountInput?.value || '0') || 0);
        els.taxHidden.value = String(parseFloat(els.taxInput?.value || '0') || 0);

        const items = cart.reduce((sum, line) => sum + line.quantity, 0);
        els.cartPill.textContent = String(Math.round(items));

        updatePaymentPreview();
    }

    function updatePaymentPreview() {
        const mode = selectedPaymentMode;
        const labels = { cash: 'Cash', bank: 'Card / Bank', credit: 'Credit' };
        const grandTotal = getGrandTotal();
        let text = `${labels[mode] || 'Cash'}`;

        if (mode === 'credit') {
            text += ' — On account';
        } else if (mode === 'cash') {
            text += ' — Full payment';
        } else {
            text += ' — Full payment';
        }

        els.paymentLabel.textContent = text;

        if (mode === 'cash' && !isWalkIn()) {
            els.paidAmountInput.value = String(amountDueAfterAdvance());
        } else if (mode === 'cash') {
            els.paidAmountInput.value = String(grandTotal);
        }
    }

    function matchesFilters(product) {
        const query = normalize(els.searchInput?.value);
        const category = els.categoryFilter?.value || '';
        const brand = els.brandFilter?.value || '';
        if (category && String(product.category_id) !== String(category)) return false;
        if (brand && product.brand !== brand) return false;
        if (!query) return true;
        return [product.name, product.sku, product.barcode, product.brand, product.color, product.size]
            .some((field) => normalize(field).includes(query));
    }

    function renderProductCard(product) {
        const outOfStock = Number(product.stock) <= 0;
        const card = document.createElement('button');
        card.type = 'button';
        card.className = `cloth-pos__card${outOfStock ? ' cloth-pos__card--disabled' : ''}`;
        card.disabled = outOfStock;

        const metaChips = [product.sku, product.size, product.color].filter(Boolean)
            .map((text) => `<span class="cloth-pos__chip">${escapeHtml(text)}</span>`).join('');

        card.innerHTML = `
            <div class="cloth-pos__card-image">
                ${product.image ? `<img src="${escapeHtml(product.image)}" alt="${escapeHtml(product.name)}" loading="lazy">` : '<i class="bi bi-image"></i>'}
                ${product.brand ? `<span class="cloth-pos__card-badge">${escapeHtml(product.brand)}</span>` : ''}
            </div>
            <div class="cloth-pos__card-body">
                <div class="cloth-pos__card-title">${escapeHtml(product.name)}</div>
                <div class="cloth-pos__card-meta">${metaChips}</div>
                <div class="cloth-pos__card-footer">
                    <span class="cloth-pos__price">${money(product.sale_price)}</span>
                    <span class="cloth-pos__stock${outOfStock ? ' cloth-pos__stock--out' : ''}">
                        ${outOfStock ? 'Out of stock' : `${Number(product.stock).toLocaleString('en-PK', { maximumFractionDigits: 3 })} ${escapeHtml(product.unit)}`}
                    </span>
                </div>
            </div>`;

        if (!outOfStock) card.addEventListener('click', () => addToCart(product.id));
        return card;
    }

    function renderGrid() {
        if (!els.grid) return;
        els.grid.innerHTML = '';
        const visible = catalog.filter(matchesFilters);
        visible.forEach((product) => els.grid.appendChild(renderProductCard(product)));
        els.emptyState?.classList.toggle('d-none', visible.length > 0);
    }

    function renderCart() {
        els.cartEmpty.classList.toggle('d-none', cart.length > 0);
        els.cartLines.innerHTML = '';

        cart.forEach((line, index) => {
            const row = document.createElement('div');
            row.className = 'cloth-pos__line';
            row.innerHTML = `
                <div class="cloth-pos__line-head">
                    <div class="cloth-pos__line-name">${escapeHtml(line.name)}</div>
                    <button type="button" class="cloth-pos__line-remove" data-index="${index}"><i class="bi bi-trash"></i></button>
                </div>
                <div class="small text-secondary mb-2">${escapeHtml([line.sku, line.size, line.color].filter(Boolean).join(' · '))}</div>
                <div class="cloth-pos__qty-row">
                    <div class="cloth-pos__qty-controls">
                        <button type="button" class="cloth-pos__qty-btn" data-action="dec" data-index="${index}" aria-label="Decrease quantity">−</button>
                        <span class="cloth-pos__qty-value">${line.quantity}</span>
                        <button type="button" class="cloth-pos__qty-btn" data-action="inc" data-index="${index}" aria-label="Increase quantity">+</button>
                    </div>
                    <span class="cloth-pos__line-total">${money(getCartLineTotal(line))}</span>
                </div>
                <div class="cloth-pos__line-discount">
                    <input type="number" class="form-control form-control-sm line-discount-input" data-index="${index}"
                           min="0" step="0.01" value="${line.discount_amount}" placeholder="Line discount">
                </div>`;
            els.cartLines.appendChild(row);
        });

        updateTotals();
    }

    function syncHiddenLines() {
        els.linesHost.innerHTML = '';
        cart.forEach((line, index) => {
            const fields = {
                product_id: line.product_id,
                quantity: line.quantity,
                unit_id: line.unit_id,
                unit_price: line.unit_price,
                discount_amount: line.discount_amount,
                description: '',
            };
            Object.entries(fields).forEach(([key, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `lines[${index}][${key}]`;
                input.value = value;
                els.linesHost.appendChild(input);
            });
        });
    }

    function addToCart(productId, quantity = 1) {
        const product = findProduct(productId);
        if (!product || Number(product.stock) <= 0) return toast('Product is out of stock.', 'warning');

        const existing = cart.find((line) => String(line.product_id) === String(productId));
        const nextQty = (existing?.quantity || 0) + quantity;

        if (nextQty > Number(product.stock)) {
            return toast(`Only ${product.stock} ${product.unit} available.`, 'warning');
        }

        if (existing) existing.quantity = nextQty;
        else cart.push({
            product_id: product.id,
            name: product.name,
            sku: product.sku,
            size: product.size,
            color: product.color,
            quantity,
            unit_id: product.unit_id,
            unit_price: product.sale_price,
            discount_amount: 0,
        });

        renderCart();
        els.barcodeInput?.focus();
    }

    function setCartQuantity(index, quantity) {
        const line = cart[index];
        const product = findProduct(line.product_id);
        if (quantity <= 0) cart.splice(index, 1);
        else if (product && quantity > Number(product.stock)) {
            line.quantity = Number(product.stock);
            toast(`Only ${product.stock} ${product.unit} available.`, 'warning');
        } else line.quantity = quantity;
        renderCart();
    }

    function clearCart(force = false) {
        if (!force && cart.length && !confirm('Clear the current cart?')) return;
        cart = [];
        els.invoiceDiscountInput.value = 0;
        els.taxInput.value = 0;
        renderCart();
    }

    function toast(message, type = 'dark') {
        let el = document.getElementById('cloth-pos-toast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'cloth-pos-toast';
            el.className = 'alert cloth-pos__toast shadow';
            document.body.appendChild(el);
        }
        el.className = `alert alert-${type} cloth-pos__toast shadow`;
        el.textContent = message;
        el.classList.remove('d-none');
        clearTimeout(toast._t);
        toast._t = setTimeout(() => el.classList.add('d-none'), 3000);
    }

    async function lookupByBarcode(code) {
        const local = catalog.find((p) => normalize(p.barcode) === normalize(code) || normalize(p.sku) === normalize(code));
        if (local) return addToCart(local.id);

        const warehouseId = getWarehouseId();
        if (!warehouseId) return;

        try {
            const url = new URL(config.productSearchUrl, window.location.origin);
            url.searchParams.set('warehouse_id', warehouseId);
            url.searchParams.set('q', code);
            const response = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
            const payload = await response.json();
            const match = payload.data?.[0];
            if (match?.id) {
                mergeApiProduct(match);
                addToCart(match.id);
            } else toast('No product found for this barcode.', 'warning');
        } catch {
            toast('Could not search product.', 'danger');
        }
    }

    function mergeApiProduct(apiProduct) {
        const index = catalog.findIndex((item) => String(item.id) === String(apiProduct.id));
        const mapped = {
            id: apiProduct.id,
            name: apiProduct.name,
            sku: apiProduct.sku || '',
            barcode: apiProduct.barcode || '',
            brand: apiProduct.brand || '',
            color: apiProduct.color || '',
            size: apiProduct.size || '',
            category_id: apiProduct.category_id || '',
            category_name: apiProduct.category_name || '',
            sale_price: Number(apiProduct.sale_price || 0),
            unit_id: apiProduct.default_unit_id,
            unit: apiProduct.unit || '',
            stock: Number(apiProduct.stock_quantity ?? apiProduct.current_stock ?? 0),
            image: apiProduct.image || null,
        };
        if (index >= 0) catalog[index] = { ...catalog[index], ...mapped };
        else catalog.push(mapped);
        renderGrid();
    }

    async function refreshStockForWarehouse() {
        const warehouseId = getWarehouseId();
        if (!warehouseId) return;

        await Promise.all(catalog.map(async (product) => {
            try {
                const url = new URL(config.productShowUrl.replace('__ID__', product.id), window.location.origin);
                url.searchParams.set('warehouse_id', warehouseId);
                const response = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
                const payload = await response.json();
                if (payload.product) {
                    product.stock = Number(payload.product.stock_quantity ?? payload.product.current_stock ?? 0);
                    product.sale_price = Number(payload.product.sale_price ?? product.sale_price);
                }
            } catch { /* keep cached */ }
        }));

        renderGrid();
        renderCart();
    }

    async function loadCustomerProfile(customerId) {
        if (!customerId || String(customerId) === String(config.walkInCustomerId)) {
            customerProfile = { is_walk_in: true };
            els.customerMeta?.classList.add('d-none');
            els.payCreditBtn?.classList.add('d-none');
            return;
        }

        try {
            const url = config.customerShowUrl.replace('__ID__', customerId);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            const payload = await response.json();
            customerProfile = payload.customer || null;
            renderCustomerMeta();
            els.payCreditBtn?.classList.toggle('d-none', !customerProfile || customerProfile.is_walk_in);
        } catch {
            customerProfile = null;
            els.customerMeta?.classList.add('d-none');
        }
    }

    function renderCustomerMeta() {
        if (!customerProfile || customerProfile.is_walk_in) {
            els.customerMeta?.classList.add('d-none');
            return;
        }

        const parts = [];
        if (customerProfile.phone) parts.push(escapeHtml(customerProfile.phone));
        if (customerProfile.outstanding_balance > 0) parts.push(`Due: ${money(customerProfile.outstanding_balance)}`);
        if (customerProfile.advance_credit > 0) parts.push(`Advance: ${money(customerProfile.advance_credit)}`);

        els.customerMeta.innerHTML = parts.join(' · ');
        els.customerMeta?.classList.remove('d-none');
    }

    async function searchCustomers(query) {
        if (!query || query.length < 2) return els.customerResults?.classList.add('d-none');

        try {
            const url = new URL(config.customerSearchUrl, window.location.origin);
            url.searchParams.set('q', query);
            const response = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
            const payload = await response.json();
            const rows = payload.data || [];

            els.customerResults.innerHTML = rows.map((customer) => `
                <button type="button" class="list-group-item list-group-item-action"
                        data-customer-id="${customer.id}" data-customer-name="${escapeHtml(customer.name)}">
                    <div class="fw-semibold">${escapeHtml(customer.name)}</div>
                    <div class="small text-secondary">${escapeHtml(customer.phone || '')}</div>
                </button>`).join('');

            els.customerResults.classList.toggle('d-none', rows.length === 0);
        } catch {
            els.customerResults?.classList.add('d-none');
        }
    }

    function selectCustomer(id, name) {
        els.customerIdInput.value = String(id);
        if (els.customerSearch) els.customerSearch.value = name;
        els.customerResults?.classList.add('d-none');
        loadCustomerProfile(id);
        updatePaymentPreview();
    }

    function setWalkInCustomer() {
        selectCustomer(config.walkInCustomerId, config.walkInLabel);
    }

    function getHeldOrders() {
        try {
            return JSON.parse(localStorage.getItem(config.holdStorageKey) || '{"orders":[]}').orders || [];
        } catch {
            return [];
        }
    }

    function saveHeldOrders(orders) {
        localStorage.setItem(config.holdStorageKey, JSON.stringify({ orders }));
        updateHeldBadge();
    }

    function updateHeldBadge() {
        const count = getHeldOrders().length;
        els.heldBadge?.classList.toggle('d-none', count === 0);
        if (els.heldBadge) els.heldBadge.textContent = String(count);
    }

    function renderHeldOrders() {
        const orders = getHeldOrders();
        els.heldList.innerHTML = '';
        els.heldEmpty?.classList.toggle('d-none', orders.length > 0);

        orders.forEach((order) => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'list-group-item list-group-item-action';
            item.innerHTML = `
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-semibold">${escapeHtml(order.label || 'Held order')}</div>
                        <div class="small text-muted">${order.items || 0} items · ${money(order.total || 0)}</div>
                    </div>
                    <small class="text-muted">${new Date(order.savedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</small>
                </div>`;
            item.addEventListener('click', () => resumeHeldOrder(order.id));
            els.heldList.appendChild(item);
        });
    }

    function holdCurrentOrder() {
        if (!cart.length) return toast('Cart is empty — nothing to hold.', 'warning');

        const label = els.holdLabel?.value?.trim() || `Order ${new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}`;
        const orders = getHeldOrders();
        orders.unshift({
            id: crypto.randomUUID(),
            label,
            savedAt: new Date().toISOString(),
            items: cart.reduce((s, l) => s + l.quantity, 0),
            total: getGrandTotal(),
            cart: JSON.parse(JSON.stringify(cart)),
            discount: els.invoiceDiscountInput.value,
            tax: els.taxInput.value,
            customerId: els.customerIdInput.value,
            customerName: els.customerSearch?.value || config.walkInLabel,
        });

        saveHeldOrders(orders.slice(0, 20));
        clearCart(true);
        els.holdLabel.value = '';
        renderHeldOrders();
        holdDrawer?.hide();
        toast('Order held successfully.', 'success');
    }

    function resumeHeldOrder(orderId) {
        const order = getHeldOrders().find((o) => o.id === orderId);
        if (!order) return;

        if (cart.length && !confirm('Replace current cart with held order?')) return;

        cart = order.cart.map(normalizeCartLine).filter(Boolean);
        els.invoiceDiscountInput.value = order.discount || 0;
        els.taxInput.value = order.tax || 0;
        selectCustomer(order.customerId, order.customerName);
        renderCart();

        const remaining = getHeldOrders().filter((o) => o.id !== orderId);
        saveHeldOrders(remaining);
        renderHeldOrders();
        holdDrawer?.hide();
        toast('Held order restored.', 'success');
    }

    function openPaymentModal() {
        if (!cart.length) return toast('Add products to the cart first.', 'warning');
        if (getGrandTotal() <= 0) return toast('Grand total must be greater than zero.', 'warning');

        const due = amountDueAfterAdvance();
        els.payDue.textContent = money(due);
        els.payCustomerLabel.textContent = els.customerSearch?.value || config.walkInLabel;
        document.getElementById('cloth-pos-pay-subtotal').textContent = money(getSubtotal());
        document.getElementById('cloth-pos-pay-discount').textContent = money(parseFloat(els.invoiceDiscountInput.value || 0));
        document.getElementById('cloth-pos-pay-tax').textContent = money(parseFloat(els.taxInput.value || 0));

        const advance = customerAdvance();
        if (advance > 0) {
            els.payAdvanceNote.textContent = `Customer advance ${money(advance)} will be applied automatically.`;
            els.payAdvanceNote.classList.remove('d-none');
        } else {
            els.payAdvanceNote.classList.add('d-none');
        }

        els.tenderInput.value = String(Math.ceil(due));
        setPayMethod(activePayMethod || els.payMethods[0]);
        updatePaymentSummary();
        paymentModal?.show();
        setTimeout(() => els.tenderInput?.focus(), 250);
    }

    function setPayMethod(button) {
        if (!button) return;
        els.payMethods.forEach((btn) => btn.classList.remove('active'));
        button.classList.add('active');
        activePayMethod = button;

        selectedPaymentMode = button.dataset.mode;
        selectedRefLabel = button.dataset.refLabel || 'Payment reference';

        const isCash = selectedPaymentMode === 'cash';
        const isCredit = selectedPaymentMode === 'credit';
        const isBank = selectedPaymentMode === 'bank';

        els.payCashPanel.classList.toggle('d-none', !isCash);
        els.payRefPanel.classList.toggle('d-none', !isBank);
        els.payCreditPanel.classList.toggle('d-none', !isCredit);

        if (isBank && els.payRefLabel) els.payRefLabel.textContent = selectedRefLabel;

        updatePaymentSummary();
    }

    function updatePaymentSummary() {
        const grandTotal = getGrandTotal();
        const due = amountDueAfterAdvance();
        const mode = selectedPaymentMode;

        if (mode === 'credit') {
            els.changeRow.classList.add('d-none');
            els.balanceRow.classList.remove('d-none');
            els.balanceDue.textContent = money(grandTotal);
            return;
        }

        if (mode === 'bank') {
            els.changeRow.classList.add('d-none');
            els.balanceRow.classList.add('d-none');
            return;
        }

        const tender = parseFloat(els.tenderInput?.value || '0') || 0;
        const paidTowardSale = Math.min(tender, due);
        const change = Math.max(0, round2(tender - due));
        const balance = Math.max(0, round2(due - tender));

        if (balance > 0 && isWalkIn()) {
            els.changeRow.classList.add('d-none');
            els.balanceRow.classList.remove('d-none');
            els.balanceDue.textContent = money(balance);
            return;
        }

        if (balance > 0 && !isWalkIn()) {
            els.changeRow.classList.add('d-none');
            els.balanceRow.classList.remove('d-none');
            els.balanceDue.textContent = money(balance);
            return;
        }

        els.balanceRow.classList.add('d-none');
        els.changeRow.classList.remove('d-none');
        els.changeDue.textContent = money(change);
    }

    function applyPaymentToForm() {
        const grandTotal = getGrandTotal();
        const due = amountDueAfterAdvance();
        const mode = selectedPaymentMode;
        const tender = parseFloat(els.tenderInput?.value || '0') || 0;

        els.paymentModeInput.value = mode;

        if (mode === 'credit') {
            els.paidAmountInput.value = '0';
            els.paymentReferenceInput.value = '';
            return true;
        }

        if (mode === 'bank') {
            if (!els.payRefInput.value.trim()) {
                toast(selectedRefLabel + ' is required.', 'warning');
                els.payRefInput.focus();
                return false;
            }
            els.paidAmountInput.value = String(grandTotal);
            els.paymentReferenceInput.value = els.payRefInput.value.trim();
            return true;
        }

        if (tender < due && isWalkIn()) {
            toast('Amount received is less than total. Select a customer for partial payment.', 'warning');
            els.tenderInput.focus();
            return false;
        }

        els.paidAmountInput.value = String(Math.min(tender, grandTotal));
        els.paymentReferenceInput.value = '';
        return true;
    }

    function buildReceipt() {
        document.getElementById('receipt-date').textContent = new Date().toLocaleString();
        document.getElementById('receipt-customer').textContent = els.customerSearch?.value || config.walkInLabel;
        document.getElementById('receipt-lines').innerHTML = cart.map((line) => `
            <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                <span>${escapeHtml(line.name)} x${line.quantity}</span>
                <span>${money(getCartLineTotal(line))}</span>
            </div>`).join('');
        document.getElementById('receipt-totals').innerHTML = `
            <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><span>${money(getSubtotal())}</span></div>
            <div style="display:flex;justify-content:space-between;"><span>Discount</span><span>${money(parseFloat(els.invoiceDiscountInput.value || 0))}</span></div>
            <div style="display:flex;justify-content:space-between;"><span>Tax</span><span>${money(parseFloat(els.taxInput.value || 0))}</span></div>
            <div style="display:flex;justify-content:space-between;font-weight:bold;"><span>Total</span><span>${money(getGrandTotal())}</span></div>`;
    }

    function submitSale(printFirst = false) {
        if (!applyPaymentToForm()) return;

        syncHiddenLines();

        if (printFirst) {
            buildReceipt();
            const receipt = document.getElementById('cloth-pos-receipt');
            receipt?.classList.remove('d-none');
            window.print();
            receipt?.classList.add('d-none');
        }

        els.processing?.classList.remove('d-none');
        els.completeSaleBtn.disabled = true;
        els.completePrintBtn.disabled = true;
        paymentModal?.hide();
        els.form.requestSubmit();
    }

    function printReceiptPreview() {
        if (!cart.length) return toast('Cart is empty.', 'warning');
        buildReceipt();
        const receipt = document.getElementById('cloth-pos-receipt');
        receipt?.classList.remove('d-none');
        window.print();
        receipt?.classList.add('d-none');
    }

    // Events
    els.barcodeInput?.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const code = els.barcodeInput.value.trim();
        els.barcodeInput.value = '';
        if (code) lookupByBarcode(code);
    });

    els.searchInput?.addEventListener('input', renderGrid);
    els.categoryFilter?.addEventListener('change', renderGrid);
    els.brandFilter?.addEventListener('change', renderGrid);
    document.getElementById('cloth-pos-clear-filters')?.addEventListener('click', () => {
        els.searchInput.value = '';
        els.categoryFilter.value = '';
        els.brandFilter.value = '';
        renderGrid();
        els.searchInput.focus();
    });

    els.warehouseSelect?.addEventListener('change', () => {
        els.warehouseHidden.value = els.warehouseSelect.value;
        refreshStockForWarehouse();
    });

    els.cartLines?.addEventListener('click', (e) => {
        const removeBtn = e.target.closest('.cloth-pos__line-remove');
        const qtyBtn = e.target.closest('.cloth-pos__qty-btn');
        if (removeBtn) { cart.splice(Number(removeBtn.dataset.index), 1); renderCart(); return; }
        if (qtyBtn) {
            const index = Number(qtyBtn.dataset.index);
            setCartQuantity(index, cart[index].quantity + (qtyBtn.dataset.action === 'inc' ? 1 : -1));
        }
    });

    els.cartLines?.addEventListener('input', (e) => {
        const input = e.target.closest('.line-discount-input');
        if (!input) return;
        const line = cart[Number(input.dataset.index)];
        line.discount_amount = Math.min(line.quantity * line.unit_price, Math.max(0, parseFloat(input.value || '0') || 0));
        renderCart();
    });

    els.invoiceDiscountInput?.addEventListener('input', updateTotals);
    els.taxInput?.addEventListener('input', updateTotals);
    els.tenderInput?.addEventListener('input', updatePaymentSummary);

    els.payMethods.forEach((btn) => btn.addEventListener('click', () => setPayMethod(btn)));

    document.querySelectorAll('.cloth-pos-quick-tender').forEach((btn) => {
        btn.addEventListener('click', () => {
            const due = amountDueAfterAdvance();
            const current = parseFloat(els.tenderInput.value || '0') || 0;
            const amount = btn.dataset.amount;
            els.tenderInput.value = String(amount === 'exact' ? Math.ceil(due) : current + Number(amount));
            updatePaymentSummary();
        });
    });

    els.customerSearch?.addEventListener('input', () => searchCustomers(els.customerSearch.value.trim()));
    els.customerResults?.addEventListener('click', (e) => {
        const item = e.target.closest('[data-customer-id]');
        if (item) selectCustomer(item.dataset.customerId, item.dataset.customerName);
    });
    document.getElementById('cloth-pos-walk-in-btn')?.addEventListener('click', setWalkInCustomer);

    els.checkoutBtn?.addEventListener('click', openPaymentModal);
    els.saveEditBtn?.addEventListener('click', () => {
        selectedPaymentMode = els.paymentModeInput.value || 'cash';
        if (!cart.length) return toast('Cart is empty.', 'warning');
        syncHiddenLines();
        els.processing?.classList.remove('d-none');
        els.form.requestSubmit();
    });
    els.printBtn?.addEventListener('click', printReceiptPreview);
    els.clearBtn?.addEventListener('click', () => clearCart(false));
    els.holdOpenBtn?.addEventListener('click', () => { renderHeldOrders(); holdDrawer?.show(); });
    els.holdSaveBtn?.addEventListener('click', holdCurrentOrder);

    els.completeSaleBtn?.addEventListener('click', () => submitSale(false));
    els.completePrintBtn?.addEventListener('click', () => submitSale(true));

    document.getElementById('cloth-pos-new-sale-btn')?.addEventListener('click', (e) => {
        if (cart.length && !confirm('Start a new sale? Unsaved cart items will be lost.')) e.preventDefault();
    });

    els.addCustomerForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        els.addCustomerError?.classList.add('d-none');

        try {
            const response = await fetch(config.customerStoreUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken,
                },
                body: JSON.stringify({
                    name: document.getElementById('cloth-pos-new-customer-name').value,
                    phone: document.getElementById('cloth-pos-new-customer-phone').value,
                    address: document.getElementById('cloth-pos-new-customer-address').value,
                }),
            });

            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Could not save customer.');

            selectCustomer(payload.customer.id, payload.customer.name);
            customerModal?.hide();
            els.addCustomerForm.reset();
            toast('Customer added.', 'success');
        } catch (error) {
            els.addCustomerError.textContent = error.message || 'Could not save customer.';
            els.addCustomerError.classList.remove('d-none');
        }
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.cloth-pos__customer')) els.customerResults?.classList.add('d-none');
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'F9') { e.preventDefault(); openPaymentModal(); }
        if (e.key === 'F2') { e.preventDefault(); els.barcodeInput?.focus(); }
    });

    if (window.CLOTH_POS_ERRORS) {
        const messages = Object.values(window.CLOTH_POS_ERRORS).flat();
        if (messages.length) toast(messages[0], 'danger');
    }

    // Init
    els.invoiceDiscountInput.value = config.initialDiscount || 0;
    els.taxInput.value = config.initialTax || 0;
    renderGrid();
    renderCart();
    setWalkInCustomer();
    if (!isWalkIn()) loadCustomerProfile(els.customerIdInput.value);
    updateHeldBadge();

    if (!config.isEdit) els.barcodeInput?.focus();
})();
</script>
