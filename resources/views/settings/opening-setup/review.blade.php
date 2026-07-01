@php
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 0);
@endphp

<x-erp.layout :title="bilingual_en('opening_setup.review_title')">
    <x-erp.page-header title-key="opening_setup.review_title" subtitle-key="opening_setup.review_subtitle">
        <x-slot:actions>
            <a href="{{ route('settings.opening-setup.wizard', ['step' => 8]) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="opening_setup.previous_step" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3">
        <div class="table-responsive p-3">
            <table class="table erp-table mb-0">
                <tbody>
                    <tr>
                        <td class="fw-semibold"><x-erp.bilingual-label key="opening_setup.summary_go_live" /></td>
                        <td class="text-end">{{ $setup->go_live_date?->format('d M Y') }}</td>
                    </tr>
                    <tr>
                        <td class="fw-semibold"><x-erp.bilingual-label key="opening_setup.summary_cash" /></td>
                        <td class="text-end">{{ $formatMoney($setup->opening_cash) }}</td>
                    </tr>
                    <tr>
                        <td class="fw-semibold"><x-erp.bilingual-label key="opening_setup.summary_bank" /></td>
                        <td class="text-end">{{ $formatMoney($setup->opening_bank) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-erp.card>

    @include('settings.opening-setup.partials.review-section', [
        'titleKey' => 'opening_setup.summary_stock_lines',
        'lines' => $setup->normalizedStockLines(),
        'columns' => ['product', 'warehouse', 'quantity', 'unit'],
        'products' => $products,
        'warehouses' => $warehouses,
        'units' => $units ?? [],
    ])

    @include('settings.opening-setup.partials.review-section', [
        'titleKey' => 'opening_setup.summary_customer_lines',
        'lines' => $setup->normalizedCustomerLines(),
        'columns' => ['customer', 'amount'],
        'customers' => $customers,
    ])

    @include('settings.opening-setup.partials.review-section', [
        'titleKey' => 'opening_setup.summary_supplier_lines',
        'lines' => $setup->normalizedSupplierLines(),
        'columns' => ['supplier', 'amount'],
        'suppliers' => $suppliers,
    ])

    @include('settings.opening-setup.partials.review-section', [
        'titleKey' => 'opening_setup.summary_loan_lines',
        'lines' => $setup->normalizedLoanLines(),
        'columns' => ['description', 'direction', 'amount'],
    ])

    @include('settings.opening-setup.partials.review-section', [
        'titleKey' => 'opening_setup.summary_asset_lines',
        'lines' => $setup->normalizedFixedAssetLines(),
        'columns' => ['description', 'amount'],
    ])

    <x-erp.card>
        <div class="p-3">
            <p class="text-muted mb-3">
                <x-erp.bilingual-label key="opening_setup.opening_balance_label" inline />
                — <x-erp.bilingual-label key="opening_setup.review_subtitle" inline />
            </p>
            <form method="POST" action="{{ route('settings.opening-setup.complete') }}">
                @csrf
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-check-circle me-1"></i>
                    <x-erp.bilingual-label key="opening_setup.complete_setup" />
                </button>
            </form>
        </div>
    </x-erp.card>
</x-erp.layout>
