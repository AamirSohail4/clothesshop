@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 0);
    $outstanding = (float) ($profile['outstanding_balance'] ?? $customer->balance);
    $balanceKey = (float) $customer->balance < 0 ? 'customers.advance_credit' : 'customers.remaining_balance';
    $balanceAmount = abs($outstanding);
@endphp

<x-erp.layout :title="$customer->name">
    <x-erp.page-header :title="$customer->name" subtitle-key="customers.profile_subtitle">
        <x-slot:actions>
            <a href="{{ route('customers.khata', $customer) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-journal-text me-1"></i>
                <x-erp.bilingual-label key="customers.view_khata" />
            </a>
            <a href="{{ route('customers.payments.create', ['customer_id' => $customer->id]) }}" class="btn btn-success btn-sm">
                <i class="bi bi-cash-coin me-1"></i>
                <x-erp.bilingual-label key="customers.receive_payment" />
            </a>
            <a href="{{ route('customers.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="erp.back" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    @if (session('payment_saved'))
        <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0">
            <span>{{ session('payment_saved.message') }}</span>
            <a href="{{ route('customers.payments.receipt', session('payment_saved.payment_id')) }}" class="btn btn-sm btn-outline-success" target="_blank">
                <i class="bi bi-printer me-1"></i>
                <x-erp.bilingual-label key="customers.a4_receipt" />
            </a>
            <a href="{{ route('customers.payments.receipt.thermal', session('payment_saved.payment_id')) }}?auto=1" class="btn btn-sm btn-outline-success" target="_blank">
                <i class="bi bi-receipt-cutoff me-1"></i>
                <x-erp.bilingual-label key="customers.thermal_receipt" />
            </a>
        </div>
    @endif

    <x-erp.alerts />

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <x-erp.stat-card
                :label-key="$balanceKey"
                :value="$formatMoney($balanceAmount)"
                icon="bi-wallet2"
                :variant="$outstanding > 0 ? 'warning' : 'success'"
            />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="customers.credit_limit" :value="$formatMoney($customer->credit_limit)" icon="bi-shield-check" variant="info" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="customers.total_sales" :value="(string) $customer->sales->count()" icon="bi-receipt" variant="primary" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="customers.last_payment" :value="$profile['last_payment_date_formatted'] ?? '—'" icon="bi-calendar-check" variant="secondary" />
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <x-erp.card title-key="customers.contact">
                <div class="p-3">
                    <p class="mb-1">
                        <strong><x-erp.bilingual-label key="erp.phone" inline />:</strong>
                        {{ $customer->phone ?? '—' }}
                    </p>
                    <p class="mb-1">
                        <strong><x-erp.bilingual-label key="erp.address" inline />:</strong>
                        {{ $customer->address ?? '—' }}
                    </p>
                    @if ($customer->notes)
                        <p class="mb-0">
                            <strong><x-erp.bilingual-label key="erp.notes" inline />:</strong>
                            {{ $customer->notes }}
                        </p>
                    @endif
                </div>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="customers.recent_purchases">
                <x-erp.data-table :header-keys="['purchases.invoice', 'erp.date', 'erp.total', 'purchases.remaining']" empty-key="customers.no_sales_yet">
                    @forelse ($customer->sales as $sale)
                        <tr>
                            <td><a href="{{ route('sales.show', $sale) }}">{{ $sale->sale_number }}</a></td>
                            <td>{{ $sale->sale_date?->format('d M Y') }}</td>
                            <td class="text-end">{{ $formatMoney($sale->grand_total) }}</td>
                            <td class="text-end {{ (float) $sale->balance_due > 0 ? 'text-danger fw-semibold' : 'text-success' }}">
                                {{ $formatMoney($sale->balance_due) }}
                            </td>
                        </tr>
                    @empty
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="customers.recent_payment_receipts">
                <x-erp.data-table :header-keys="['print.invoice_no', 'erp.date', 'sales.payment_mode', 'erp.amount']" empty-key="customers.no_payment_receipts">
                    @forelse ($customer->payments as $payment)
                        <tr>
                            <td><a href="{{ route('customers.payments.receipt', $payment) }}">{{ $payment->number }}</a></td>
                            <td>{{ $payment->payment_date?->format('d M Y') }}</td>
                            <td>{{ $payment->mode->label() }}</td>
                            <td class="text-end">{{ $formatMoney($payment->amount) }}</td>
                        </tr>
                    @empty
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="customers.recent_khata_entries">
                <x-erp.data-table :header-keys="['erp.date', 'erp.description', 'erp.debit', 'erp.credit', 'accounts.col_balance']" empty-key="customers.no_ledger_entries">
                    @forelse ($customer->ledgerEntries as $entry)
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
                    <a href="{{ route('customers.khata', $customer) }}" class="small">
                        <x-erp.bilingual-label key="customers.view_full_khata" />
                    </a>
                </div>
            </x-erp.card>
        </div>
    </div>
</x-erp.layout>
