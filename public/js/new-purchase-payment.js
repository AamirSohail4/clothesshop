(() => {
    const paymentMethodSelect = document.getElementById('payment_method');
    const paymentReferenceWrap = document.getElementById('payment-reference-wrap');
    const paymentReferenceInput = document.getElementById('payment_reference');
    const supplierSelect = document.getElementById('supplier_id');

    let lastSupplierId = supplierSelect?.value || '';

    supplierSelect?.addEventListener('change', () => {
        lastSupplierId = supplierSelect.value || '';
    });

    const restoreSupplierSelection = () => {
        if (! supplierSelect || ! lastSupplierId) {
            return;
        }

        if (supplierSelect.value !== lastSupplierId) {
            supplierSelect.value = lastSupplierId;
        }
    };

    const updatePaymentReferenceField = () => {
        const isBank = paymentMethodSelect?.value === 'bank';

        if (isBank) {
            paymentReferenceWrap?.classList.remove('d-none');
        } else {
            paymentReferenceWrap?.classList.add('d-none');

            if (paymentReferenceInput) {
                paymentReferenceInput.value = '';
                paymentReferenceInput.required = false;
            }
        }

        if (paymentReferenceInput) {
            paymentReferenceInput.required = isBank;
        }

        window.setTimeout(restoreSupplierSelection, 0);
    };

    paymentMethodSelect?.addEventListener('change', updatePaymentReferenceField);
    updatePaymentReferenceField();
})();
