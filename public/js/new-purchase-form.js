(function () {
    const invoiceConfig = window.PURCHASE_INVOICE_CONFIG || {};
    const invoiceNumberEl = document.getElementById('next-invoice-number');
    const purchaseDateEl = document.getElementById('purchase_date');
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

    purchaseDateEl?.addEventListener('change', () => {
        clearTimeout(invoicePreviewTimer);
        invoicePreviewTimer = setTimeout(() => {
            updateInvoiceNumberPreview(purchaseDateEl.value);
        }, 150);
    });

    if (purchaseDateEl?.value) {
        updateInvoiceNumberPreview(purchaseDateEl.value);
    }
})();
