@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 2);
@endphp

<x-erp.layout :title="bilingual_en('accounts.general_ledger')">
    <x-erp.page-header
        title-key="accounts.general_ledger"
        subtitle-key="accounts.general_ledger_subtitle"
    >
        <x-slot:actions>
            <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="accounts.accounts" />
            </a>
            <a href="{{ route('trial-balance.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="accounts.trial_balance" />
            </a>
            <a href="{{ route('expenses.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-receipt me-1"></i>
                <x-erp.bilingual-label key="accounts.record_expense" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    @unless ($balance['balanced'])
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            {{ __('accounts.ledger_imbalance_alert', [
                'debit' => $formatMoney($balance['total_debit']),
                'credit' => $formatMoney($balance['total_credit']),
            ], 'en') }}
            @if (bilingual_show_urdu())
                <div class="erp-label-ur mt-1">
                    {{ __('accounts.ledger_imbalance_alert', [
                        'debit' => $formatMoney($balance['total_debit']),
                        'credit' => $formatMoney($balance['total_credit']),
                    ], 'ur') }}
                </div>
            @endif
        </div>
    @endunless

    <x-erp.card class="mb-3 erp-filter-form">
        <div class="p-3">
            <form method="GET" class="row g-3 align-items-end erp-filter-form">
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.from" for="date_from" />
                    <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}">
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.to" for="date_to" />
                    <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}">
                </div>
                <div class="col-lg-3">
                    <x-erp.form-label key="erp.account" for="account_id" />
                    <select name="account_id" id="account_id" class="form-select">
                        <option value="">{{ bilingual_en('accounts.all_accounts') }}</option>
                        @foreach ($accounts as $account)
                            <option value="{{ $account->id }}" @selected((string) $filters['account_id'] === (string) $account->id)>
                                {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.type" for="type" />
                    <select name="type" id="type" class="form-select">
                        <option value="">{{ bilingual_en('accounts.debit_and_credit') }}</option>
                        <option value="debit" @selected($filters['type'] === 'debit')>{{ bilingual_en('erp.debit') }}</option>
                        <option value="credit" @selected($filters['type'] === 'credit')>{{ bilingual_en('erp.credit') }}</option>
                    </select>
                </div>
                <div class="col-lg-2">
                    <x-erp.form-label key="erp.search" for="search" />
                    <input type="text" name="search" id="search" class="form-control" value="{{ $filters['search'] }}" placeholder="{{ bilingual_en('erp.description') }}">
                </div>
                <x-erp.filter-actions
                    show-reset
                    reset-url="{{ route('ledger.index') }}"
                    :reset-icon-only="false"
                    class="col-lg-3"
                    icon=""
                />
            </form>
        </div>
    </x-erp.card>

    <x-erp.card title-key="accounts.journal_entries">
        <x-erp.data-table :header-keys="['erp.date', 'erp.account', 'erp.type', 'erp.amount', 'erp.reference', 'erp.description']" empty-key="accounts.no_ledger_entries">
            @forelse ($entries as $entry)
                <tr>
                    <td>{{ $entry->entry_date?->format('d M Y') }}</td>
                    <td>
                        <div class="fw-semibold">{{ $entry->account?->name }}</div>
                        <small class="text-muted">{{ $entry->account?->code }}</small>
                    </td>
                    <td>
                        @php $typeLabels = $entry->type->bilingual(); @endphp
                        <span class="badge bg-{{ $entry->type->value === 'debit' ? 'success' : 'danger' }}">
                            <x-erp.bilingual-label :en="strtoupper($typeLabels['en'])" :ur="$typeLabels['ur']" />
                        </span>
                    </td>
                    <td class="fw-semibold text-end">{{ $formatMoney($entry->amount) }}</td>
                    <td>
                        <div class="small">{{ $entry->reference_label }}</div>
                        <small class="text-muted">#{{ $entry->reference_id }}</small>
                    </td>
                    <td class="small">{{ $entry->description }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        <x-erp.bilingual-label key="accounts.no_ledger_entries" />
                    </td>
                </tr>
            @endforelse
        </x-erp.data-table>

        @if ($entries->hasPages())
            <div class="p-3 border-top">{{ $entries->links() }}</div>
        @endif
    </x-erp.card>
</x-erp.layout>
