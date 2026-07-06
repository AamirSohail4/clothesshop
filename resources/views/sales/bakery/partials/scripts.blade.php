<script>
    window.BAKERY_POS_CONFIG = {
        products: @json($bakeryCatalog),
        categories: @json($bakeryCategories),
        productShowUrl: @json(route('sales.products.show', ['product' => '__ID__'])),
        holdStorageKey: 'bakery_pos_held_order',
        currency: 'Rs',
    };
</script>
<script>
(() => {
    const config = window.BAKERY_POS_CONFIG;
    if (!config) return;

    const form = document.getElementById('bakery-pos-form');
    const grid = document.getElementById('bakery-pos-grid');
    const emptyState = document.getElementById('bakery-pos-empty');
    const cartLines = document.getElementById('bakery-pos-cart-lines');
    const cartEmpty = document.getElementById('bakery-pos-cart-empty');
    const itemCount = document.getElementById('bakery-pos-item-count');
    const linesHost = document.getElementById('bakery-pos-lines');
    const categoryTitle = document.getElementById('bakery-pos-category-title');
    const searchInput = document.getElementById('bakery-pos-search');
    const warehouseSelect = document.getElementById('bakery-pos-warehouse-select');
    const warehouseHidden = document.getElementById('bakery-pos-warehouse-id');
    const paymentModeInput = document.getElementById('bakery-pos-payment-mode');
    const paidAmountInput = document.getElementById('bakery-pos-paid-amount');
    const paymentReferenceInput = document.getElementById('bakery-pos-payment-reference');
    const notesInput = document.getElementById('bakery-pos-notes');
    const discountInput = document.getElementById('bakery-pos-discount');
    const discountHidden = document.getElementById('bakery-pos-discount-hidden');
    const taxInput = document.getElementById('bakery-pos-tax');
    const taxHidden = document.getElementById('bakery-pos-tax-hidden');
    const subtotalEl = document.getElementById('bakery-pos-subtotal');
    const grandTotalEl = document.getElementById('bakery-pos-grand-total');
    const splitPanel = document.getElementById('bakery-pos-split-panel');
    const refPanel = document.getElementById('bakery-pos-ref-panel');
    const refInput = document.getElementById('bakery-pos-ref-input');
    const refLabel = document.getElementById('bakery-pos-ref-label');
    const splitCash = document.getElementById('bakery-pos-split-cash');
    const splitCard = document.getElementById('bakery-pos-split-card');
    const splitRef = document.getElementById('bakery-pos-split-ref');
    const paymentButtons = document.querySelectorAll('.bakery-pos__pay-btn');
    const categoryButtons = document.querySelectorAll('.bakery-pos__category-btn');

    let catalog = [...config.products];
    let cart = [];
    let activeCategory = '';
    let activePaymentBtn = paymentButtons[0];
    let isSplitPayment = false;
    let requiresReference = false;
    let referenceLabel = '';

    const money = (value) => `${config.currency} ${Math.round(value).toLocaleString('en-PK')}`;
    const round2 = (value) => Math.round((value + Number.EPSILON) * 100) / 100;
    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;');

    const getWarehouseId = () => warehouseHidden?.value || warehouseSelect?.value || '';

    const findProduct = (id) => catalog.find((item) => String(item.id) === String(id));

    const getLineTotal = (line) => round2(line.quantity * line.unit_price);

    const getSubtotal = () => round2(cart.reduce((sum, line) => sum + getLineTotal(line), 0));

    const getGrandTotal = () => {
        const discount = parseFloat(discountInput?.value || '0') || 0;
        const tax = parseFloat(taxInput?.value || '0') || 0;

        return Math.max(0, round2(getSubtotal() - discount + tax));
    };

    const updateTotals = () => {
        const subtotal = getSubtotal();
        const grandTotal = getGrandTotal();

        subtotalEl.textContent = money(subtotal);
        grandTotalEl.textContent = money(grandTotal);
        discountHidden.value = String(parseFloat(discountInput?.value || '0') || 0);
        taxHidden.value = String(parseFloat(taxInput?.value || '0') || 0);

        const items = cart.reduce((sum, line) => sum + line.quantity, 0);
        itemCount.textContent = `${items} item${items === 1 ? '' : 's'}`;

        if (!isSplitPayment && paymentModeInput.value === 'cash') {
            paidAmountInput.value = String(grandTotal);
        }
    };

    const matchesFilters = (product) => {
        const query = (searchInput?.value || '').trim().toLowerCase();

        if (activeCategory && String(product.category_id) !== String(activeCategory)) {
            return false;
        }

        if (!query) return true;

        return product.name.toLowerCase().includes(query)
            || (product.category_name || '').toLowerCase().includes(query);
    };

    const renderGrid = () => {
        grid.innerHTML = '';
        const visible = catalog.filter(matchesFilters);

        visible.forEach((product) => {
            const outOfStock = Number(product.stock) <= 0;
            const card = document.createElement('button');
            card.type = 'button';
            card.className = 'bakery-pos__card';
            card.disabled = outOfStock;
            card.innerHTML = `
                <div class="bakery-pos__card-image">
                    ${product.image
                        ? `<img src="${escapeHtml(product.image)}" alt="${escapeHtml(product.name)}" loading="lazy">`
                        : '<i class="bi bi-cake2"></i>'}
                </div>
                <div class="bakery-pos__card-body">
                    <div class="bakery-pos__card-name">${escapeHtml(product.name)}</div>
                    <div class="bakery-pos__card-price">${money(product.sale_price)}</div>
                </div>
            `;

            if (!outOfStock) {
                card.addEventListener('click', () => addToCart(product.id));
            }

            grid.appendChild(card);
        });

        emptyState.classList.toggle('d-none', visible.length > 0);
    };

    const renderCart = () => {
        cartEmpty.classList.toggle('d-none', cart.length > 0);
        cartLines.innerHTML = '';

        cart.forEach((line, index) => {
            const row = document.createElement('div');
            row.className = 'bakery-pos__line';
            row.innerHTML = `
                <div>
                    <div class="bakery-pos__line-name">${escapeHtml(line.name)}</div>
                    <div class="bakery-pos__line-price">${money(line.unit_price)} each</div>
                </div>
                <div class="bakery-pos__line-actions">
                    <div class="bakery-pos__qty-pill">
                        <button type="button" class="bakery-pos__qty-btn" data-action="dec" data-index="${index}"><i class="bi bi-dash"></i></button>
                        <span class="bakery-pos__qty-val">${line.quantity}</span>
                        <button type="button" class="bakery-pos__qty-btn" data-action="inc" data-index="${index}"><i class="bi bi-plus"></i></button>
                    </div>
                    <button type="button" class="bakery-pos__line-remove" data-index="${index}"><i class="bi bi-x-lg"></i></button>
                </div>
            `;
            cartLines.appendChild(row);
        });

        updateTotals();
    };

    const syncHiddenLines = () => {
        linesHost.innerHTML = '';

        cart.forEach((line, index) => {
            const fields = {
                product_id: line.product_id,
                quantity: line.quantity,
                unit_id: line.unit_id,
                unit_price: line.unit_price,
                discount_amount: 0,
                description: '',
            };

            Object.entries(fields).forEach(([key, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `lines[${index}][${key}]`;
                input.value = value;
                linesHost.appendChild(input);
            });
        });
    };

    const addToCart = (productId) => {
        const product = findProduct(productId);
        if (!product || Number(product.stock) <= 0) {
            toast('Item is out of stock.');
            return;
        }

        const existing = cart.find((line) => line.product_id === product.id);
        const nextQty = (existing?.quantity || 0) + 1;

        if (nextQty > Number(product.stock)) {
            toast(`Only ${product.stock} available.`);
            return;
        }

        if (existing) {
            existing.quantity = nextQty;
        } else {
            cart.push({
                product_id: product.id,
                name: product.name,
                quantity: 1,
                unit_id: product.unit_id,
                unit_price: product.sale_price,
            });
        }

        renderCart();
    };

    const setQuantity = (index, qty) => {
        const line = cart[index];
        const product = findProduct(line.product_id);

        if (qty <= 0) {
            cart.splice(index, 1);
        } else if (product && qty > Number(product.stock)) {
            line.quantity = Number(product.stock);
            toast(`Only ${product.stock} available.`);
        } else {
            line.quantity = qty;
        }

        renderCart();
    };

    const setCategory = (button) => {
        categoryButtons.forEach((btn) => btn.classList.remove('active'));
        button.classList.add('active');
        activeCategory = button.dataset.category || '';

        const label = button.querySelector('span')?.textContent?.trim() || 'All Items';
        categoryTitle.textContent = activeCategory ? label : 'All Items';
        renderGrid();
    };

    const setPayment = (button) => {
        paymentButtons.forEach((btn) => btn.classList.remove('active'));
        button.classList.add('active');
        activePaymentBtn = button;

        isSplitPayment = button.dataset.split === 'true';
        requiresReference = !isSplitPayment && button.dataset.mode === 'bank';
        referenceLabel = button.dataset.refLabel || 'Payment reference';

        splitPanel.classList.toggle('d-none', !isSplitPayment);
        refPanel.classList.toggle('d-none', !requiresReference);

        if (requiresReference && refLabel) {
            refLabel.textContent = referenceLabel;
            refInput.placeholder = referenceLabel;
        }

        paymentModeInput.value = button.dataset.mode;

        if (isSplitPayment) {
            paidAmountInput.value = String(getGrandTotal());
        } else if (button.dataset.mode === 'cash') {
            paidAmountInput.value = String(getGrandTotal());
            paymentReferenceInput.value = '';
        } else {
            paidAmountInput.value = String(getGrandTotal());
        }
    };

    const applySplitPayment = () => {
        const cash = parseFloat(splitCash?.value || '0') || 0;
        const card = parseFloat(splitCard?.value || '0') || 0;
        const grandTotal = getGrandTotal();
        const paid = round2(cash + card);

        if (Math.abs(paid - grandTotal) > 0.01) {
            toast('Split amounts must equal the grand total.');
            return false;
        }

        if (card > 0 && cash < card && !splitRef?.value?.trim()) {
            toast('Card/bank reference is required when card portion is larger.');
            splitRef?.focus();
            return false;
        }

        paymentModeInput.value = cash >= card ? 'cash' : 'bank';
        paidAmountInput.value = String(paid);
        paymentReferenceInput.value = splitRef?.value?.trim() || '';
        notesInput.value = `Split payment — Cash: ${money(cash)}, Card/Bank: ${money(card)}`;

        return true;
    };

    const validateCheckout = () => {
        if (cart.length === 0) {
            toast('Add at least one item.');
            return false;
        }

        if (getGrandTotal() <= 0) {
            toast('Grand total must be greater than zero.');
            return false;
        }

        if (isSplitPayment && !applySplitPayment()) {
            return false;
        }

        if (requiresReference && !refInput?.value.trim()) {
            toast(referenceLabel + ' is required.');
            refInput?.focus();
            return false;
        }

        if (!isSplitPayment) {
            paidAmountInput.value = String(getGrandTotal());
            paymentReferenceInput.value = requiresReference ? refInput.value.trim() : '';
            notesInput.value = '';
        }

        return true;
    };

    const holdOrder = () => {
        if (cart.length === 0) {
            toast('Nothing to hold.');
            return;
        }

        const payload = {
            cart,
            discount: discountInput.value,
            tax: taxInput.value,
            savedAt: new Date().toISOString(),
        };

        localStorage.setItem(config.holdStorageKey, JSON.stringify(payload));
        cart = [];
        renderCart();
        toast('Order held.');
    };

    const resumeOrder = () => {
        const raw = localStorage.getItem(config.holdStorageKey);
        if (!raw) {
            toast('No held order.');
            return;
        }

        try {
            const payload = JSON.parse(raw);
            cart = payload.cart || [];
            discountInput.value = payload.discount || 0;
            taxInput.value = payload.tax || 0;
            renderCart();
            localStorage.removeItem(config.holdStorageKey);
            toast('Order resumed.');
        } catch (error) {
            toast('Could not resume held order.');
        }
    };

    const clearCart = () => {
        if (cart.length && !confirm('Clear the current cart?')) {
            return;
        }

        cart = [];
        discountInput.value = 0;
        taxInput.value = 0;
        renderCart();
    };

    const buildReceipt = () => {
        document.getElementById('bakery-receipt-date').textContent = new Date().toLocaleString();
        document.getElementById('bakery-receipt-lines').innerHTML = cart.map((line) => `
            <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                <span>${escapeHtml(line.name)} x${line.quantity}</span>
                <span>${money(getLineTotal(line))}</span>
            </div>
        `).join('');
        document.getElementById('bakery-receipt-totals').innerHTML = `
            <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><span>${money(getSubtotal())}</span></div>
            <div style="display:flex;justify-content:space-between;"><span>Discount</span><span>${money(parseFloat(discountInput.value || 0))}</span></div>
            <div style="display:flex;justify-content:space-between;"><span>Tax</span><span>${money(parseFloat(taxInput.value || 0))}</span></div>
            <div style="display:flex;justify-content:space-between;font-weight:bold;"><span>Total</span><span>${money(getGrandTotal())}</span></div>
        `;
    };

    const printReceipt = () => {
        if (cart.length === 0) {
            toast('Cart is empty.');
            return;
        }

        buildReceipt();
        const receipt = document.getElementById('bakery-pos-receipt');
        receipt.classList.remove('d-none');
        window.print();
        receipt.classList.add('d-none');
    };

    const refreshStock = async () => {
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
            } catch (error) {
                // Keep cached values.
            }
        }));

        renderGrid();
        renderCart();
    };

    const toast = (message) => {
        let el = document.getElementById('bakery-pos-toast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'bakery-pos-toast';
            el.className = 'alert alert-dark bakery-pos__toast shadow';
            document.body.appendChild(el);
        }

        el.textContent = message;
        el.classList.remove('d-none');
        clearTimeout(toast._t);
        toast._t = setTimeout(() => el.classList.add('d-none'), 2600);
    };

    categoryButtons.forEach((button) => {
        button.addEventListener('click', () => setCategory(button));
    });

    searchInput?.addEventListener('input', renderGrid);

    warehouseSelect?.addEventListener('change', () => {
        warehouseHidden.value = warehouseSelect.value;
        refreshStock();
    });

    cartLines.addEventListener('click', (event) => {
        const remove = event.target.closest('.bakery-pos__line-remove');
        const qtyBtn = event.target.closest('.bakery-pos__qty-btn');

        if (remove) {
            cart.splice(Number(remove.dataset.index), 1);
            renderCart();
            return;
        }

        if (qtyBtn) {
            const index = Number(qtyBtn.dataset.index);
            const delta = qtyBtn.dataset.action === 'inc' ? 1 : -1;
            setQuantity(index, cart[index].quantity + delta);
        }
    });

    discountInput?.addEventListener('input', updateTotals);
    taxInput?.addEventListener('input', updateTotals);
    splitCash?.addEventListener('input', updateTotals);
    splitCard?.addEventListener('input', updateTotals);

    paymentButtons.forEach((button) => {
        button.addEventListener('click', () => setPayment(button));
    });

    document.getElementById('bakery-pos-hold-btn')?.addEventListener('click', holdOrder);
    document.getElementById('bakery-pos-resume-btn')?.addEventListener('click', resumeOrder);
    document.getElementById('bakery-pos-clear-btn')?.addEventListener('click', clearCart);
    document.getElementById('bakery-pos-print-btn')?.addEventListener('click', printReceipt);

    document.getElementById('bakery-pos-checkout-btn')?.addEventListener('click', () => {
        if (!validateCheckout()) return;
        syncHiddenLines();
        form.requestSubmit();
    });

    renderGrid();
    renderCart();
    setPayment(activePaymentBtn);
})();
</script>
