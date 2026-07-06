@push('styles')
<style>
    .erp-content:has(.bakery-pos) {
        padding: 0;
        max-width: none;
    }

    .bakery-pos {
        --bakery-accent: #ea580c;
        --bakery-accent-soft: #ffedd5;
        --bakery-accent-hover: #c2410c;
        --bakery-sidebar: #1c1917;
        --bakery-cart-bg: #ffffff;
        --bakery-surface: #faf7f2;
        --bakery-border: #e7e5e4;
        --bakery-radius: 1rem;
        min-height: calc(100vh - 3.5rem);
        display: flex;
        flex-direction: column;
        background: var(--bakery-surface);
        font-family: Inter, system-ui, sans-serif;
    }

    .bakery-pos__shell {
        display: flex;
        flex-direction: column;
        flex: 1;
        min-height: 0;
    }

    .bakery-pos__topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.65rem 1rem;
        background: #fff;
        border-bottom: 1px solid var(--bakery-border);
    }

    .bakery-pos__brand {
        display: flex;
        align-items: center;
        gap: 0.625rem;
        font-weight: 800;
        font-size: 1.05rem;
        color: #292524;
    }

    .bakery-pos__brand-icon {
        width: 2.25rem;
        height: 2.25rem;
        border-radius: 0.75rem;
        background: linear-gradient(135deg, #f97316, #ea580c);
        color: #fff;
        display: grid;
        place-items: center;
    }

    .bakery-pos__layout {
        flex: 1;
        display: grid;
        grid-template-columns: 11rem minmax(0, 1fr) 22rem;
        min-height: 0;
    }

    @media (max-width: 1199.98px) {
        .bakery-pos__layout {
            grid-template-columns: 9rem minmax(0, 1fr) 20rem;
        }
    }

    @media (max-width: 991.98px) {
        .bakery-pos__layout {
            grid-template-columns: 1fr;
            grid-template-rows: auto 1fr auto;
        }

        .bakery-pos__categories {
            border-right: none !important;
            border-bottom: 1px solid var(--bakery-border);
            flex-direction: row !important;
            overflow-x: auto;
            padding: 0.5rem !important;
        }

        .bakery-pos__category-btn {
            min-width: 6.5rem;
            flex-shrink: 0;
        }

        .bakery-pos__cart {
            max-height: 22rem;
            border-left: none !important;
            border-top: 1px solid var(--bakery-border);
        }
    }

    .bakery-pos__categories {
        background: var(--bakery-sidebar);
        padding: 0.75rem 0.5rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        overflow-y: auto;
        border-right: 1px solid #292524;
    }

    .bakery-pos__category-btn {
        border: none;
        background: transparent;
        color: #d6d3d1;
        border-radius: 0.75rem;
        padding: 0.75rem 0.5rem;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.75rem;
        font-weight: 600;
        transition: background 0.15s ease, color 0.15s ease;
    }

    .bakery-pos__category-btn .bi {
        font-size: 1.35rem;
    }

    .bakery-pos__category-btn:hover {
        background: rgba(255, 255, 255, 0.06);
        color: #fff;
    }

    .bakery-pos__category-btn.active {
        background: var(--bakery-accent);
        color: #fff;
        box-shadow: 0 8px 20px rgba(234, 88, 12, 0.35);
    }

    .bakery-pos__catalog {
        display: flex;
        flex-direction: column;
        min-height: 0;
        padding: 1rem;
        overflow: hidden;
    }

    .bakery-pos__catalog-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.875rem;
    }

    .bakery-pos__catalog-title {
        font-size: 1.25rem;
        font-weight: 800;
        color: #292524;
        margin: 0;
    }

    .bakery-pos__search {
        max-width: 16rem;
        border-radius: 999px;
        border-color: var(--bakery-border);
        padding-left: 2.25rem;
    }

    .bakery-pos__search-wrap {
        position: relative;
    }

    .bakery-pos__search-wrap .bi {
        position: absolute;
        left: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        color: #a8a29e;
    }

    .bakery-pos__grid-wrap {
        flex: 1;
        overflow: auto;
    }

    .bakery-pos__grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(9.5rem, 1fr));
        gap: 0.875rem;
    }

    @media (min-width: 1200px) {
        .bakery-pos__grid {
            grid-template-columns: repeat(auto-fill, minmax(10.5rem, 1fr));
        }
    }

    .bakery-pos__card {
        background: #fff;
        border: 2px solid transparent;
        border-radius: var(--bakery-radius);
        overflow: hidden;
        cursor: pointer;
        transition: transform 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
        display: flex;
        flex-direction: column;
        text-align: center;
        padding: 0;
        box-shadow: 0 2px 8px rgba(28, 25, 23, 0.06);
    }

    .bakery-pos__card:hover:not(:disabled) {
        transform: translateY(-3px) scale(1.02);
        box-shadow: 0 14px 28px rgba(28, 25, 23, 0.12);
        border-color: #fed7aa;
    }

    .bakery-pos__card:active:not(:disabled) {
        transform: scale(0.98);
    }

    .bakery-pos__card:disabled {
        opacity: 0.45;
        cursor: not-allowed;
    }

    .bakery-pos__card-image {
        aspect-ratio: 1.1;
        background: linear-gradient(160deg, #fff7ed, #ffedd5);
        display: grid;
        place-items: center;
        overflow: hidden;
    }

    .bakery-pos__card-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .bakery-pos__card-image .bi {
        font-size: 2.25rem;
        color: #fdba74;
    }

    .bakery-pos__card-body {
        padding: 0.75rem 0.5rem 0.875rem;
    }

    .bakery-pos__card-name {
        font-size: 0.875rem;
        font-weight: 700;
        color: #292524;
        line-height: 1.25;
        margin-bottom: 0.25rem;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .bakery-pos__card-price {
        font-size: 1rem;
        font-weight: 800;
        color: var(--bakery-accent);
    }

    .bakery-pos__cart {
        background: var(--bakery-cart-bg);
        border-left: 1px solid var(--bakery-border);
        display: flex;
        flex-direction: column;
        min-height: 0;
    }

    .bakery-pos__cart-header {
        padding: 0.875rem 1rem;
        border-bottom: 1px solid var(--bakery-border);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .bakery-pos__cart-title {
        font-weight: 800;
        font-size: 1rem;
        margin: 0;
        color: #292524;
    }

    .bakery-pos__cart-count {
        background: var(--bakery-accent-soft);
        color: var(--bakery-accent);
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.15rem 0.5rem;
        border-radius: 999px;
    }

    .bakery-pos__cart-body {
        flex: 1;
        overflow: auto;
        padding: 0.75rem 1rem;
    }

    .bakery-pos__cart-empty {
        text-align: center;
        color: #a8a29e;
        padding: 2rem 1rem;
    }

    .bakery-pos__line {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 0.5rem;
        padding: 0.75rem 0;
        border-bottom: 1px solid #f5f5f4;
    }

    .bakery-pos__line-name {
        font-weight: 700;
        font-size: 0.875rem;
        color: #292524;
    }

    .bakery-pos__line-price {
        font-size: 0.8125rem;
        color: #78716c;
    }

    .bakery-pos__line-actions {
        display: flex;
        align-items: center;
        gap: 0.35rem;
    }

    .bakery-pos__qty-pill {
        display: inline-flex;
        align-items: center;
        background: #f5f5f4;
        border-radius: 999px;
        overflow: hidden;
    }

    .bakery-pos__qty-btn {
        width: 1.75rem;
        height: 1.75rem;
        border: none;
        background: transparent;
        color: #57534e;
        display: grid;
        place-items: center;
    }

    .bakery-pos__qty-btn:hover {
        background: #e7e5e4;
    }

    .bakery-pos__qty-val {
        min-width: 1.5rem;
        text-align: center;
        font-weight: 700;
        font-size: 0.8125rem;
    }

    .bakery-pos__line-remove {
        border: none;
        background: #fef2f2;
        color: #dc2626;
        width: 1.75rem;
        height: 1.75rem;
        border-radius: 0.5rem;
        display: grid;
        place-items: center;
    }

    .bakery-pos__totals {
        padding: 0.75rem 1rem;
        border-top: 1px solid var(--bakery-border);
        display: grid;
        gap: 0.4rem;
        font-size: 0.875rem;
    }

    .bakery-pos__totals-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.5rem;
    }

    .bakery-pos__totals-row input {
        width: 5.5rem;
        text-align: right;
        font-size: 0.8125rem;
        border-radius: 0.5rem;
    }

    .bakery-pos__grand {
        font-size: 1.2rem;
        font-weight: 900;
        color: #292524;
        padding-top: 0.35rem;
        margin-top: 0.15rem;
        border-top: 2px dashed var(--bakery-border);
    }

    .bakery-pos__payments {
        padding: 0 1rem 0.5rem;
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.35rem;
    }

    .bakery-pos__pay-btn {
        border: 1px solid var(--bakery-border);
        background: #fff;
        border-radius: 0.625rem;
        padding: 0.45rem 0.25rem;
        font-size: 0.6875rem;
        font-weight: 700;
        color: #57534e;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.15rem;
    }

    .bakery-pos__pay-btn .bi {
        font-size: 1rem;
    }

    .bakery-pos__pay-btn.active {
        border-color: var(--bakery-accent);
        background: var(--bakery-accent-soft);
        color: var(--bakery-accent-hover);
    }

    .bakery-pos__footer {
        padding: 0.75rem 1rem 1rem;
        border-top: 1px solid var(--bakery-border);
        display: grid;
        gap: 0.5rem;
    }

    .bakery-pos__footer-row {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 0.5rem;
    }

    .bakery-pos__btn {
        border-radius: 0.75rem;
        font-weight: 700;
        font-size: 0.8125rem;
        padding: 0.6rem 0.75rem;
        border: 1px solid var(--bakery-border);
        background: #fff;
        color: #44403c;
    }

    .bakery-pos__btn:hover {
        background: #fafaf9;
    }

    .bakery-pos__btn--primary {
        background: linear-gradient(135deg, #22c55e, #16a34a);
        border-color: transparent;
        color: #fff;
        grid-column: 1 / -1;
        padding: 0.85rem;
        font-size: 0.9375rem;
    }

    .bakery-pos__btn--primary:hover {
        filter: brightness(1.04);
        color: #fff;
    }

    .bakery-pos__btn--hold {
        background: #fffbeb;
        border-color: #fde68a;
        color: #b45309;
    }

    .bakery-pos__toast {
        position: fixed;
        bottom: 1rem;
        left: 50%;
        transform: translateX(-50%);
        z-index: 1080;
        min-width: 14rem;
        text-align: center;
    }

    .bakery-pos__split-panel {
        padding: 0 1rem 0.5rem;
    }

    .bakery-pos__split-panel .form-control {
        font-size: 0.8125rem;
        border-radius: 0.5rem;
    }

    @media print {
        body * { visibility: hidden; }
        #bakery-pos-receipt, #bakery-pos-receipt * { visibility: visible; }
        #bakery-pos-receipt {
            position: absolute;
            left: 0;
            top: 0;
            width: 80mm;
        }
    }
</style>
@endpush
