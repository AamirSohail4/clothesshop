@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 0);
    $balance = max(0, (float) $sale->balance_due);
    $customerOutstanding = $customerCredit['outstanding_balance'] ?? 0;
    $isWalkInCustomer = $customerCredit['is_walk_in'] ?? ! $sale->customer;
    $badgeColor = match ($sale->status->color()) {
        'success' => 'success',
        'danger' => 'danger',
        'warning' => 'warning',
        'info' => 'info',
        default => 'secondary',
    };
@endphp

<x-erp.layout :title="$sale->number">
    <div class="pos-interface pos-interface--cloth-shop pos-interface--show">
        <x-erp.page-header
            :title="$sale->number"
            :subtitle="bilingual_en('sales_interfaces.cloth_pos_receipt').' · '.$sale->sale_date->format('d M Y')"
        >
            <x-slot:actions>
                @include('sales.interfaces.partials.show-actions', ['sale' => $sale])
            </x-slot:actions>
        </x-erp.page-header>

        <x-erp.alerts />

        <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
            <div>
                <strong>Sale completed.</strong>
                <span class="ms-1">Invoice <strong>{{ $sale->sale_number }}</strong> is saved. Stock and payment are updated.</span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('sales.create') }}" class="btn btn-erp-primary">
                    <i class="bi bi-plus-circle me-1"></i>Next customer
                </a>
                @if ($sale->status !== \App\Enums\SaleStatus::Draft && $sale->status !== \App\Enums\SaleStatus::Cancelled)
                    <a href="{{ route('sales.invoice.thermal', $sale) }}?auto=1" class="btn btn-outline-secondary" target="_blank">
                        <i class="bi bi-receipt-cutoff me-1"></i>Print receipt
                    </a>
                @endif
            </div>
        </div>

        @include('sales.interfaces.partials.show-body', [
            'sale' => $sale,
            'customerCredit' => $customerCredit,
            'formatMoney' => $formatMoney,
            'balance' => $balance,
            'customerOutstanding' => $customerOutstanding,
            'isWalkInCustomer' => $isWalkInCustomer,
            'badgeColor' => $badgeColor,
        ])
    </div>
</x-erp.layout>
