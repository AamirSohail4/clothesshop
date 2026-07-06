@push('styles')
<style>
    .erp-content:has(.cloth-pos) {
        padding: 0;
        max-width: none;
    }

    .cloth-pos {
        --cloth-pos-accent: var(--erp-primary, #714B67);
        --cloth-pos-accent-hover: var(--erp-primary-dark, #5a3c52);
        --cloth-pos-accent-light: var(--erp-primary-light, #8f6283);
        --cloth-pos-accent-soft: rgba(113, 75, 103, 0.16);
        --cloth-pos-cart-bg: #ffffff;
        --cloth-pos-cart-surface: #f8fafc;
        --cloth-pos-cart-border: #e2e8f0;
        --cloth-pos-cart-text: #1e293b;
        --cloth-pos-cart-muted: #64748b;
        --cloth-pos-border: #e2e8f0;
        --cloth-pos-radius: 0.75rem;
        min-height: calc(100vh - 3.5rem);
        display: flex;
        flex-direction: column;
        background: #f8fafc;
        font-family: Inter, system-ui, sans-serif;
    }

    .cloth-pos__topbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        background: #fff;
        border-bottom: 1px solid var(--cloth-pos-border);
    }

    .cloth-pos__brand {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        font-weight: 700;
        font-size: 1.05rem;
        color: #0f172a;
    }

    .cloth-pos__brand-icon {
        width: 2.25rem;
        height: 2.25rem;
        border-radius: 0.625rem;
        background: linear-gradient(135deg, var(--cloth-pos-accent), var(--cloth-pos-accent-light));
        color: #fff;
        display: grid;
        place-items: center;
        font-size: 1.1rem;
    }

    .cloth-pos__meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.8125rem;
        color: #64748b;
    }

    .cloth-pos__layout {
        flex: 1;
        display: grid;
        grid-template-columns: minmax(0, 1fr) 22rem;
        min-height: 0;
    }

    @media (max-width: 1199.98px) {
        .cloth-pos__layout {
            grid-template-columns: 1fr;
            grid-template-rows: 1fr auto;
        }
    }

    .cloth-pos__catalog {
        display: flex;
        flex-direction: column;
        min-height: 0;
        border-right: 1px solid var(--cloth-pos-border);
    }

    .cloth-pos__toolbar {
        padding: 1rem 1rem 0.875rem;
        background: #fff;
        border-bottom: 1px solid var(--cloth-pos-border);
    }

    .cloth-pos__search-bar {
        display: grid;
        gap: 0.875rem;
    }

    .cloth-pos__field-label {
        display: block;
        font-size: 0.6875rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
        margin-bottom: 0.35rem;
    }

    .cloth-pos__field-row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 0.625rem;
    }

    .cloth-pos__field--filter {
        min-width: 9.5rem;
        flex: 0 1 9.5rem;
    }

    .cloth-pos__field--clear {
        flex: 0 0 auto;
        min-width: auto;
    }

    .cloth-pos__input-group {
        border-radius: 0.625rem;
        overflow: hidden;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
    }

    .cloth-pos__input-group .form-control,
    .cloth-pos__input-group .input-group-text {
        border-color: #cbd5e1;
    }

    .cloth-pos__input-group .form-control {
        padding-left: 0.875rem;
        padding-right: 0.875rem;
        font-size: 0.9375rem;
    }

    .cloth-pos__input-group .form-control:focus {
        border-color: var(--cloth-pos-accent);
        box-shadow: none;
    }

    .cloth-pos__input-group:focus-within {
        box-shadow: 0 0 0 0.2rem var(--cloth-pos-accent-soft);
        border-radius: 0.625rem;
    }

    .cloth-pos__input-addon {
        background: #f8fafc;
        color: var(--cloth-pos-accent);
        border-color: #cbd5e1;
        min-width: 2.75rem;
        justify-content: center;
        font-size: 1.05rem;
    }

    .cloth-pos__input-hint {
        background: #f8fafc;
        color: #94a3b8;
        font-size: 0.75rem;
        border-color: #cbd5e1;
    }

    .cloth-pos__input-hint kbd {
        font-size: 0.6875rem;
        padding: 0.15rem 0.4rem;
        background: #e2e8f0;
        border-radius: 0.25rem;
    }

    .cloth-pos__field--barcode .input-group-lg .form-control {
        font-size: 1.0625rem;
        font-weight: 600;
        letter-spacing: 0.02em;
        min-height: 3rem;
    }

    .cloth-pos__field--barcode .input-group-lg .input-group-text {
        min-height: 3rem;
    }

    .cloth-pos__barcode-input::placeholder {
        color: #94a3b8;
        font-weight: 500;
    }

    .cloth-pos__filter-select {
        height: 2.5rem;
        border-radius: 0.625rem;
        border-color: #cbd5e1;
        font-size: 0.875rem;
    }

    .cloth-pos__filter-select:focus {
        border-color: var(--cloth-pos-accent);
        box-shadow: 0 0 0 0.2rem var(--cloth-pos-accent-soft);
    }

    .cloth-pos__clear-btn {
        height: 2.5rem;
        border-radius: 0.625rem;
        padding-left: 0.75rem;
        padding-right: 0.75rem;
    }

    @media (max-width: 767.98px) {
        .cloth-pos__field-row {
            flex-direction: column;
            align-items: stretch;
        }

        .cloth-pos__field--filter,
        .cloth-pos__field--search {
            min-width: 100%;
            flex: 1 1 100%;
        }
    }

    .cloth-pos__grid-wrap {
        flex: 1;
        overflow: auto;
        padding: 1rem;
    }

    .cloth-pos__grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(11.5rem, 1fr));
        gap: 0.875rem;
    }

    .cloth-pos__card {
        background: #fff;
        border: 1px solid var(--cloth-pos-border);
        border-radius: var(--cloth-pos-radius);
        overflow: hidden;
        cursor: pointer;
        transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        display: flex;
        flex-direction: column;
        text-align: left;
    }

    .cloth-pos__card:hover:not(.cloth-pos__card--disabled) {
        transform: translateY(-2px);
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
        border-color: #c7d2fe;
    }

    .cloth-pos__card--disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .cloth-pos__card-image {
        aspect-ratio: 1;
        background: linear-gradient(145deg, #f1f5f9, #e2e8f0);
        display: grid;
        place-items: center;
        overflow: hidden;
        position: relative;
    }

    .cloth-pos__card-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .cloth-pos__card-image .bi {
        font-size: 2rem;
        color: #94a3b8;
    }

    .cloth-pos__card-badge {
        position: absolute;
        top: 0.5rem;
        left: 0.5rem;
        background: rgba(15, 23, 42, 0.78);
        color: #fff;
        font-size: 0.6875rem;
        padding: 0.15rem 0.45rem;
        border-radius: 999px;
    }

    .cloth-pos__card-body {
        padding: 0.75rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        flex: 1;
    }

    .cloth-pos__card-title {
        font-size: 0.875rem;
        font-weight: 600;
        color: #0f172a;
        line-height: 1.3;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .cloth-pos__card-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.25rem;
    }

    .cloth-pos__chip {
        font-size: 0.6875rem;
        padding: 0.1rem 0.4rem;
        border-radius: 999px;
        background: #f1f5f9;
        color: #475569;
    }

    .cloth-pos__card-footer {
        margin-top: auto;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding-top: 0.35rem;
    }

    .cloth-pos__price {
        font-weight: 700;
        color: var(--cloth-pos-accent);
        font-size: 0.9375rem;
    }

    .cloth-pos__stock {
        font-size: 0.6875rem;
        color: #64748b;
        text-align: right;
    }

    .cloth-pos__stock--out {
        color: #dc2626;
        font-weight: 600;
    }

    .cloth-pos__sidebar {
        background: var(--cloth-pos-cart-bg);
        color: var(--cloth-pos-cart-text);
        display: flex;
        flex-direction: column;
        min-height: 0;
        border-left: 1px solid var(--cloth-pos-cart-border);
        box-shadow: -4px 0 24px rgba(15, 23, 42, 0.04);
    }

    @media (max-width: 1199.98px) {
        .cloth-pos__sidebar {
            max-height: 28rem;
        }
    }

    .cloth-pos__customer {
        padding: 0.875rem 1rem;
        border-bottom: 1px solid var(--cloth-pos-cart-border);
        background: var(--cloth-pos-cart-bg);
    }

    .cloth-pos__customer label {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--cloth-pos-cart-muted);
        margin-bottom: 0.35rem;
    }

    .cloth-pos__customer .form-control,
    .cloth-pos__customer .form-select {
        background: #fff;
        border-color: var(--cloth-pos-cart-border);
        color: var(--cloth-pos-cart-text);
        font-size: 0.875rem;
    }

    .cloth-pos__customer .form-control:focus {
        border-color: var(--cloth-pos-accent);
        box-shadow: 0 0 0 0.15rem var(--cloth-pos-accent-soft);
    }

    .cloth-pos__cart {
        flex: 1;
        overflow: auto;
        padding: 0.75rem 1rem;
        background: var(--cloth-pos-cart-surface);
    }

    .cloth-pos__cart-empty {
        text-align: center;
        padding: 2rem 1rem;
        color: #64748b;
    }

    .cloth-pos__cart-empty .bi {
        font-size: 2.5rem;
        display: block;
        margin-bottom: 0.5rem;
        opacity: 0.5;
    }

    .cloth-pos__line {
        background: #fff;
        border: 1px solid var(--cloth-pos-cart-border);
        border-radius: 0.625rem;
        padding: 0.75rem;
        margin-bottom: 0.625rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .cloth-pos__line-head {
        display: flex;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.5rem;
    }

    .cloth-pos__line-name {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--cloth-pos-cart-text);
    }

    .cloth-pos__line-remove {
        background: #fef2f2;
        border: none;
        color: #dc2626;
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 0.375rem;
        display: grid;
        place-items: center;
        line-height: 1;
    }

    .cloth-pos__line-remove:hover {
        background: #fee2e2;
        color: #b91c1c;
    }

    .cloth-pos__qty-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .cloth-pos__qty-controls {
        display: inline-flex;
        align-items: stretch;
        border-radius: 0.5rem;
        overflow: hidden;
        border: 1px solid var(--cloth-pos-cart-border);
        background: #fff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    }

    .cloth-pos__qty-btn {
        width: 2.375rem;
        height: 2.375rem;
        border: none;
        background: #f1f5f9;
        color: #475569;
        display: grid;
        place-items: center;
        font-size: 1.125rem;
        font-weight: 700;
        line-height: 1;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .cloth-pos__qty-btn:hover {
        background: #e2e8f0;
        color: #1e293b;
    }

    .cloth-pos__qty-btn[data-action="inc"] {
        background: var(--cloth-pos-accent);
        color: #fff;
    }

    .cloth-pos__qty-btn[data-action="inc"]:hover {
        background: var(--cloth-pos-accent-hover);
        color: #fff;
    }

    .cloth-pos__qty-value {
        min-width: 2.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        font-weight: 700;
        font-size: 0.9375rem;
        color: var(--cloth-pos-cart-text);
        background: #fff;
        border-left: 1px solid var(--cloth-pos-cart-border);
        border-right: 1px solid var(--cloth-pos-cart-border);
    }

    .cloth-pos__line-discount {
        margin-top: 0.5rem;
    }

    .cloth-pos__qty-btn:active {
        transform: scale(0.96);
    }

    .cloth-pos__line-discount .form-control {
        background: #fff;
        border-color: var(--cloth-pos-cart-border);
        color: var(--cloth-pos-cart-text);
        font-size: 0.8125rem;
    }

    .cloth-pos__line-total {
        font-weight: 700;
        color: var(--cloth-pos-accent);
        font-size: 0.875rem;
    }

    .cloth-pos__checkout {
        padding: 1rem;
        border-top: 1px solid var(--cloth-pos-cart-border);
        background: var(--cloth-pos-cart-bg);
    }

    .cloth-pos__totals {
        display: grid;
        gap: 0.45rem;
        margin-bottom: 0.875rem;
        font-size: 0.875rem;
    }

    .cloth-pos__totals-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
        color: var(--cloth-pos-cart-muted);
    }

    .cloth-pos__totals-row input.form-control {
        width: 6.5rem;
        text-align: right;
        background: #fff;
        border-color: var(--cloth-pos-cart-border);
        color: var(--cloth-pos-cart-text);
        font-size: 0.8125rem;
        padding: 0.25rem 0.5rem;
    }

    .cloth-pos__grand-total {
        font-size: 1.25rem;
        font-weight: 800;
        color: var(--cloth-pos-cart-text);
        padding-top: 0.35rem;
        border-top: 1px dashed var(--cloth-pos-cart-border);
        margin-top: 0.25rem;
    }

    .cloth-pos__payments {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 0.5rem;
        margin-bottom: 0.75rem;
    }

    .cloth-pos__pay-btn {
        border: 1px solid #334155;
        background: #0f172a;
        color: #e2e8f0;
        border-radius: 0.625rem;
        padding: 0.55rem 0.35rem;
        font-size: 0.75rem;
        font-weight: 600;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.2rem;
    }

    .cloth-pos__pay-btn .bi {
        font-size: 1.1rem;
    }

    .cloth-pos__pay-btn.active {
        border-color: var(--cloth-pos-accent);
        background: var(--cloth-pos-accent-soft);
        color: #f3e8f0;
    }

    .cloth-pos__actions {
        display: grid;
        gap: 0.5rem;
    }

    .cloth-pos__btn-checkout {
        background: linear-gradient(135deg, #22c55e, #16a34a);
        border: none;
        color: #fff;
        font-weight: 700;
        padding: 0.8rem 1rem;
        border-radius: 0.75rem;
    }

    .cloth-pos__btn-checkout:hover {
        filter: brightness(1.05);
        color: #fff;
    }

    .cloth-pos__btn-print {
        background: #fff;
        border: 1px solid var(--cloth-pos-cart-border);
        color: var(--cloth-pos-cart-text);
        border-radius: 0.75rem;
        padding: 0.55rem 1rem;
        font-size: 0.875rem;
    }

    .cloth-pos__btn-print:hover {
        background: var(--cloth-pos-cart-surface);
        border-color: #cbd5e1;
        color: var(--cloth-pos-cart-text);
    }

    .cloth-pos__shell {
        display: flex;
        flex-direction: column;
        flex: 1;
        min-height: 0;
    }

    .cloth-pos__customer-results {
        position: absolute;
        z-index: 20;
        left: 0;
        right: 0;
        top: calc(100% + 0.25rem);
        max-height: 12rem;
        overflow: auto;
        background: #fff;
        border: 1px solid var(--cloth-pos-cart-border);
        border-radius: 0.5rem;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.1);
    }

    .cloth-pos__customer-results .list-group-item {
        background: #fff;
        border-color: var(--cloth-pos-cart-border);
        color: var(--cloth-pos-cart-text);
        cursor: pointer;
        font-size: 0.875rem;
    }

    .cloth-pos__customer-results .list-group-item:hover {
        background: var(--cloth-pos-cart-surface);
    }

    .cloth-pos__toast {
        position: fixed;
        bottom: 1rem;
        right: 1rem;
        z-index: 1080;
        min-width: 16rem;
    }

    .cloth-pos__btn-secondary {
        background: #fff;
        border: 1px solid var(--cloth-pos-cart-border);
        color: var(--cloth-pos-cart-text);
        border-radius: 0.75rem;
        padding: 0.55rem 1rem;
        font-size: 0.875rem;
    }

    .cloth-pos__topbar-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.35rem;
    }

    .cloth-pos__cart-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.625rem 1rem;
        color: var(--cloth-pos-cart-text);
        font-size: 0.875rem;
        font-weight: 600;
        background: var(--cloth-pos-cart-surface);
        border-bottom: 1px solid var(--cloth-pos-cart-border);
    }

    .cloth-pos__cart-pill {
        background: var(--cloth-pos-accent);
        color: #fff;
        font-size: 0.75rem;
        font-weight: 700;
        min-width: 1.5rem;
        height: 1.5rem;
        padding: 0 0.4rem;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .cloth-pos__customer .btn-link {
        color: var(--cloth-pos-accent);
    }

    .cloth-pos__customer .btn-link:hover {
        color: var(--cloth-pos-accent-hover);
    }

    .cloth-pos__customer .btn-outline-secondary:hover {
        background: var(--cloth-pos-accent);
        border-color: var(--cloth-pos-accent);
        color: #fff;
    }

    .cloth-pos__customer-meta {
        font-size: 0.75rem;
        color: var(--cloth-pos-cart-muted);
        line-height: 1.4;
    }

    .cloth-pos__payment-preview {
        background: var(--cloth-pos-cart-surface);
        border: 1px solid var(--cloth-pos-cart-border);
        border-radius: 0.5rem;
        padding: 0.5rem 0.75rem;
    }

    .cloth-pos__payment-preview .text-secondary {
        color: var(--cloth-pos-cart-muted) !important;
    }

    .cloth-pos__payment-preview .fw-semibold {
        color: var(--cloth-pos-cart-text);
    }

    .cloth-pos-modal {
        border: none;
        border-radius: 1rem;
        overflow: hidden;
    }

    .cloth-pos-pay-total__amount {
        font-size: 2.5rem;
        font-weight: 900;
        color: #0f172a;
        line-height: 1.1;
    }

    .cloth-pos-pay-methods {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.5rem;
    }

    .cloth-pos-pay-method {
        border: 2px solid #e2e8f0;
        background: #fff;
        border-radius: 0.75rem;
        padding: 0.65rem 0.35rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.2rem;
        font-size: 0.75rem;
        font-weight: 700;
        color: #475569;
    }

    .cloth-pos-pay-method .bi {
        font-size: 1.25rem;
    }

    .cloth-pos-pay-method.active {
        border-color: var(--cloth-pos-accent);
        background: var(--cloth-pos-accent-soft);
        color: var(--cloth-pos-accent-hover);
    }

    .cloth-pos-pay-summary {
        background: #f8fafc;
        border-radius: 0.75rem;
        padding: 0.75rem 1rem;
    }

    .cloth-pos-pay-summary__row {
        display: flex;
        justify-content: space-between;
        font-size: 0.875rem;
        padding: 0.2rem 0;
        color: #64748b;
    }

    .cloth-pos-pay-summary__row--highlight {
        font-size: 1rem;
        color: #0f172a;
        padding-top: 0.35rem;
        margin-top: 0.25rem;
        border-top: 1px dashed #cbd5e1;
    }

    .cloth-pos-processing {
        position: fixed;
        inset: 0;
        z-index: 2000;
        background: rgba(15, 23, 42, 0.72);
        display: grid;
        place-items: center;
    }

    .cloth-pos-processing__card {
        text-align: center;
    }

    #cloth-pos-held-list .list-group-item {
        cursor: pointer;
    }

    #cloth-pos-held-list .list-group-item:hover {
        background: #f8fafc;
    }

    @media print {
        body * {
            visibility: hidden;
        }

        #cloth-pos-receipt,
        #cloth-pos-receipt * {
            visibility: visible;
        }

        #cloth-pos-receipt {
            position: absolute;
            left: 0;
            top: 0;
            width: 80mm;
        }
    }
</style>
@endpush
