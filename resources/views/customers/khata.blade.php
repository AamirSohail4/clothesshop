@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 0);
    $referenceLabel = function ($entry) {
        $ref = $entry->reference;
        if ($ref instanceof \App\Models\Sale) {
            return $ref->sale_number;
        }
        if ($ref instanceof \App\Models\Payment) {
            return $ref->number ?? 'Payment #'.$ref->id;
        }
        return $entry->reference_type ? class_basename($entry->reference_type).' #'.$entry->reference_id : '—';
    };
    $referenceUrl = function ($entry) {
        $ref = $entry->reference;
        if ($ref instanceof \App\Models\Sale) {
            return route('sales.show', $ref);
        }
        if ($ref instanceof \App\Models\Payment) {
            return route('customers.payments.receipt', $ref);
        }
        return null;
    };
    $printedHeader = bilingual('customers.printed_header', replace: ['company' => config('company.name')]);
    $printedBalance = bilingual('customers.printed_balance', replace: [
        'date' => now()->format('d M Y, h:i A'),
        'balance' => $formatMoney($customer->balance),
    ]);
@endphp

<x-erp.layout :title="$customer->name.' — '.bilingual_en('customers.khata')">
    <x-erp.page-header :title="$customer->name" subtitle-key="customers.khata_subtitle">
        <x-slot:actions>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>
                <x-erp.bilingual-label key="customers.print_khata" />
            </button>
            <a href="{{ route('customers.payments.create', ['customer_id' => $customer->id]) }}" class="btn btn-success btn-sm">
                <i class="bi bi-cash-coin me-1"></i>
                <x-erp.bilingual-label key="customers.receive_payment" />
            </a>
            <a href="{{ route('customers.show', $customer) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="customers.profile" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row g-3 mb-4 khata-screen-only">
        <div class="col-md-4">
            <x-erp.stat-card
                label-key="customers.remaining_balance"
                :value="$formatMoney($customer->balance)"
                icon="bi-wallet2"
                :variant="(float) $customer->balance > 0 ? 'warning' : 'success'"
            />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card label-key="erp.phone" :value="$customer->phone ?? '—'" icon="bi-telephone" variant="primary" />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card label-key="customers.credit_limit" :value="$formatMoney($customer->credit_limit)" icon="bi-shield-check" variant="info" />
        </div>
    </div>

    <x-erp.card class="mb-3 khata-screen-only erp-filter-form">
        <div class="p-3">
            <form method="GET" class="row g-3 align-items-end erp-filter-form">
                <div class="col-lg-3">
                    <x-erp.form-label key="erp.from" for="date_from" />
                    <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                </div>
                <div class="col-lg-3">
                    <x-erp.form-label key="erp.to" for="date_to" />
                    <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                </div>
                <x-erp.filter-actions
                    show-reset
                    reset-url="{{ route('customers.khata', $customer) }}"
                    :reset-icon-only="false"
                    class="col-lg-4"
                    icon=""
                />
            </form>
        </div>
    </x-erp.card>

    <div class="khata-print-header d-none">
        <h1 class="h4 mb-1">
            <x-erp.bilingual-label :en="$printedHeader['en']" :ur="$printedHeader['ur']" />
        </h1>
        <p class="mb-0"><strong>{{ $customer->name }}</strong>@if($customer->phone) · {{ $customer->phone }}@endif</p>
        <p class="mb-0 text-muted small">
            <x-erp.bilingual-label :en="$printedBalance['en']" :ur="$printedBalance['ur']" />
        </p>
    </div>

    <x-erp.card title-key="customers.account_statement">
        <x-erp.data-table :header-keys="['erp.date', 'erp.description', 'erp.reference', 'erp.debit', 'erp.credit', 'accounts.col_balance']" empty-key="customers.no_khata_entries">
            @forelse ($entries as $entry)
                @php
                    $refLabel = $referenceLabel($entry);
                    $refUrl = $referenceUrl($entry);
                @endphp
                <tr>
                    <td>{{ $entry->entry_date?->format('d M Y') }}</td>
                    <td>{{ $entry->description }}</td>
                    <td>
                        @if ($refUrl)
                            <a href="{{ $refUrl }}" class="text-decoration-none khata-screen-only">{{ $refLabel }}</a>
                            <span class="d-none khata-print-only">{{ $refLabel }}</span>
                        @else
                            {{ $refLabel }}
                        @endif
                    </td>
                    <td class="text-end">{{ $entry->debit > 0 ? $formatMoney($entry->debit) : '—' }}</td>
                    <td class="text-end">{{ $entry->credit > 0 ? $formatMoney($entry->credit) : '—' }}</td>
                    <td class="text-end fw-semibold">{{ $formatMoney($entry->balance) }}</td>
                </tr>
            @empty
            @endforelse
        </x-erp.data-table>

        @if ($entries->hasPages())
            <div class="p-3 border-top khata-screen-only">{{ $entries->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>

@push('styles')
<style>
    @media print {
        .erp-sidebar, .erp-topbar, .khata-screen-only, .erp-form-actions { display: none !important; }
        .erp-main { margin-left: 0 !important; }
        .khata-print-header, .khata-print-only { display: block !important; }
        .erp-content { padding: 0 !important; }
    }
    .khata-print-header { margin-bottom: 1rem; }
</style>
@endpush
