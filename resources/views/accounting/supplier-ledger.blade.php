@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 2);
    $referenceLabel = function ($entry) {
        $ref = $entry->reference;
        if ($ref instanceof \App\Models\Purchase) {
            return $ref->invoice_no;
        }
        if ($ref instanceof \App\Models\SupplierPayment) {
            return $ref->purchase?->invoice_no ?? 'Payment #'.$ref->id;
        }
        if ($ref instanceof \App\Models\Payment) {
            return $ref->number ?? 'Payment #'.$ref->id;
        }
        return $entry->reference_type ? class_basename($entry->reference_type).' #'.$entry->reference_id : '—';
    };
@endphp

<x-erp.layout :title="$supplier->name.' '.bilingual_en('accounts.general_ledger')">
    <x-erp.page-header :title="$supplier->name" subtitle-key="accounts.supplier_ledger_subtitle">
        <x-slot:actions>
            <a href="{{ route('suppliers.show', $supplier) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="accounts.supplier_profile" />
            </a>
            <a href="{{ route('purchases.index', ['supplier_id' => $supplier->id]) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="accounts.purchases" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-erp.stat-card label-key="accounts.outstanding_balance" :value="$formatMoney($supplier->balance)" icon="bi-wallet2" variant="warning" />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card label-key="accounts.company" :value="$supplier->company_name ?? '—'" icon="bi-building" variant="primary" />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card label-key="erp.status" :value="ucfirst($supplier->status ?? 'active')" icon="bi-flag" variant="info" />
        </div>
    </div>

    <x-erp.card class="mb-3 erp-filter-form">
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
                    reset-url="{{ route('supplier-ledger.show', $supplier) }}"
                    :reset-icon-only="false"
                    class="col-lg-4"
                    icon=""
                />
            </form>
        </div>
    </x-erp.card>

    <x-erp.card title-key="accounts.transaction_history">
        <x-erp.data-table :header-keys="['erp.date', 'erp.description', 'erp.reference', 'erp.debit', 'erp.credit', 'accounts.col_balance']" empty-key="accounts.no_supplier_entries">
            @forelse ($entries as $entry)
                <tr>
                    <td>{{ $entry->entry_date?->format('d M Y') }}</td>
                    <td>{{ $entry->description }}</td>
                    <td>{{ $referenceLabel($entry) }}</td>
                    <td class="text-end">{{ $entry->debit > 0 ? $formatMoney($entry->debit) : '—' }}</td>
                    <td class="text-end">{{ $entry->credit > 0 ? $formatMoney($entry->credit) : '—' }}</td>
                    <td class="text-end fw-semibold">{{ $formatMoney($entry->balance) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        <x-erp.bilingual-label key="accounts.no_supplier_entries" />
                    </td>
                </tr>
            @endforelse
        </x-erp.data-table>

        @if ($entries->hasPages())
            <div class="p-3 border-top">{{ $entries->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>
