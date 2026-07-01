@php
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 0);
@endphp

<x-erp.layout :title="bilingual_en('opening_setup.completed_title')">
    <x-erp.page-header title-key="opening_setup.completed_title" subtitle-key="opening_setup.completed_subtitle">
        <x-slot:actions>
            <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="opening_setup.back_to_settings" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3">
        <div class="p-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <span class="text-success fs-2"><i class="bi bi-check-circle-fill"></i></span>
                <div>
                    <h5 class="fw-semibold mb-1">
                        <x-erp.bilingual-label key="opening_setup.opening_balance_label" />
                    </h5>
                    <p class="text-muted mb-0">
                        @if ($setup->completer)
                            @php $completedLabel = bilingual('opening_setup.completed_on', replace: [
                                'date' => $setup->completed_at?->format('d M Y H:i'),
                                'name' => $setup->completer->name,
                            ]); @endphp
                            <x-erp.bilingual-label :en="$completedLabel['en']" :ur="$completedLabel['ur']" inline />
                        @endif
                    </p>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-sm-4">
                    <div class="text-muted small"><x-erp.bilingual-label key="opening_setup.summary_go_live" inline /></div>
                    <div class="fw-semibold">{{ $setup->go_live_date?->format('d M Y') }}</div>
                </div>
                <div class="col-sm-4">
                    <div class="text-muted small"><x-erp.bilingual-label key="opening_setup.summary_cash" inline /></div>
                    <div class="fw-semibold">{{ $formatMoney($setup->opening_cash) }}</div>
                </div>
                <div class="col-sm-4">
                    <div class="text-muted small"><x-erp.bilingual-label key="opening_setup.summary_bank" inline /></div>
                    <div class="fw-semibold">{{ $formatMoney($setup->opening_bank) }}</div>
                </div>
            </div>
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
</x-erp.layout>
