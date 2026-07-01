@php $formatMoney = fn ($a) => 'Rs '.number_format((float) $a, 2); @endphp

<x-erp.layout :title="$supplier->name">
    <x-erp.page-header :title="$supplier->name" :subtitle="$supplier->company_name">
        <x-slot:actions>
            <a href="{{ route('supplier-ledger.show', $supplier) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-journal-text me-1"></i>
                <x-erp.bilingual-label key="suppliers.full_ledger" />
            </a>
            <a href="{{ route('suppliers.edit', $supplier) }}" class="btn btn-erp-primary btn-sm">
                <x-erp.bilingual-label key="erp.edit" />
            </a>
            <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="erp.back" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>
    <x-erp.alerts />
    <div class="row g-3">
        <div class="col-md-4">
            <x-erp.stat-card label-key="suppliers.balance" :value="$formatMoney($supplier->balance)" icon="bi-wallet2" variant="warning" />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card label-key="suppliers.purchases" :value="(string) $supplier->purchases->count()" icon="bi-bag" variant="primary" />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card label-key="erp.status" :value="ucfirst($supplier->status ?? 'active')" icon="bi-flag" variant="info" />
        </div>
    </div>
    <div class="row g-3 mt-1">
        <div class="col-lg-6">
            <x-erp.card title-key="suppliers.contact">
                <div class="p-3">
                    <p class="mb-1">
                        <strong><x-erp.bilingual-label key="erp.phone" inline />:</strong>
                        {{ $supplier->phone ?? '—' }}
                    </p>
                    <p class="mb-0">
                        <strong><x-erp.bilingual-label key="erp.address" inline />:</strong>
                        {{ $supplier->address ?? '—' }}
                    </p>
                </div>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="purchases.recent_purchases">
                <x-erp.data-table :header-keys="['purchases.invoice', 'erp.date', 'erp.total']" empty-key="purchases.no_purchases_yet">
                    @forelse ($supplier->purchases as $purchase)
                        <tr>
                            <td><a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->invoice_no }}</a></td>
                            <td>{{ $purchase->purchase_date?->format('d M Y') }}</td>
                            <td class="text-end">{{ $formatMoney($purchase->total_amount) }}</td>
                        </tr>
                    @empty
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="suppliers.recent_ledger_entries">
                <x-erp.data-table :header-keys="['erp.date', 'erp.description', 'erp.debit', 'erp.credit', 'accounts.col_balance']" empty-key="suppliers.no_ledger_entries">
                    @forelse ($supplier->ledgerEntries as $entry)
                        <tr>
                            <td>{{ $entry->entry_date?->format('d M Y') }}</td>
                            <td class="small">{{ $entry->description }}</td>
                            <td class="text-end">{{ $entry->debit > 0 ? $formatMoney($entry->debit) : '—' }}</td>
                            <td class="text-end">{{ $entry->credit > 0 ? $formatMoney($entry->credit) : '—' }}</td>
                            <td class="text-end fw-semibold">{{ $formatMoney($entry->balance) }}</td>
                        </tr>
                    @empty
                    @endforelse
                </x-erp.data-table>
                <div class="p-2 border-top text-end">
                    <a href="{{ route('supplier-ledger.show', $supplier) }}" class="small">
                        <x-erp.bilingual-label key="suppliers.view_full_ledger" />
                    </a>
                </div>
            </x-erp.card>
        </div>
    </div>
</x-erp.layout>
