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
    <div class="pos-interface pos-interface--bakery pos-interface--show">
        <x-erp.page-header
            :title="$sale->number"
            :subtitle="bilingual_en('sales_interfaces.bakery_pos_receipt').' · '.$sale->sale_date->format('d M Y')"
        >
            <x-slot:actions>
                @include('sales.interfaces.partials.show-actions', ['sale' => $sale])
            </x-slot:actions>
        </x-erp.page-header>

        <x-erp.alerts />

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
