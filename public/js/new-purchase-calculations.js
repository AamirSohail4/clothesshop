(() => {
    const formatMoney = (amount) => 'Rs ' + Math.round(amount).toLocaleString('en-PK');

    const getTotal = () => {
        let total = 0;

        document.querySelectorAll('#purchase-lines-body .purchase-line').forEach((row) => {
            const qty = parseFloat(row.querySelector('.line-qty')?.value || '0') || 0;
            const rate = parseFloat(row.querySelector('.line-rate')?.value || '0') || 0;
            total += qty * rate;
        });

        return Math.round(total * 100) / 100;
    };

    const updateSummary = () => {
        const total = getTotal();
        const paid = parseFloat(document.getElementById('paid_amount')?.value || '0') || 0;
        const remaining = Math.max(0, Math.round((total - paid) * 100) / 100);

        const setText = (id, value) => {
            const el = document.getElementById(id);

            if (el) {
                el.textContent = formatMoney(value);
            }
        };

        setText('purchase-total', total);
        setText('payment-total-display', total);
        setText('payment-paid-display', paid);
        setText('payment-remaining', remaining);
    };

    window.addEventListener('purchase-lines:changed', updateSummary);
    document.getElementById('paid_amount')?.addEventListener('input', updateSummary);
    updateSummary();
})();
