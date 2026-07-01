@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 2);
    $typeBadge = fn ($type) => match ($type->value ?? $type) {
        'asset' => 'primary',
        'liability' => 'warning',
        'income' => 'success',
        'expense' => 'danger',
        default => 'secondary',
    };
@endphp

<x-erp.layout :title="bilingual_en('accounts.chart_of_accounts')">
    <x-erp.page-header
        title-key="accounts.chart_of_accounts"
        subtitle-key="accounts.chart_of_accounts_subtitle"
    >
        <x-slot:actions>
            <a href="{{ route('ledger.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-journal-text me-1"></i>
                <x-erp.bilingual-label key="accounts.general_ledger" />
            </a>
            <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-list-ul me-1"></i>
                <x-erp.bilingual-label key="menu.expense_list" />
            </a>
            <a href="{{ route('expenses.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-receipt me-1"></i>
                <x-erp.bilingual-label key="accounts.record_expense" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-erp.stat-card
                label-key="accounts.total_debits_gl"
                :value="$formatMoney($balance['total_debit'])"
                icon="bi-arrow-down-circle"
                variant="success"
            />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card
                label-key="accounts.total_credits_gl"
                :value="$formatMoney($balance['total_credit'])"
                icon="bi-arrow-up-circle"
                variant="danger"
            />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card
                :label-key="$balance['balanced'] ? 'accounts.ledger_status' : 'accounts.ledger_status_mismatch'"
                :value="$balance['balanced'] ? bilingual_en('erp.balanced') : bilingual_en('erp.unbalanced')"
                icon="bi-shield-check"
                :variant="$balance['balanced'] ? 'success' : 'danger'"
            />
        </div>
    </div>

    <x-erp.card title-key="accounts.accounts">
        <x-erp.data-table :header-keys="['erp.code', 'accounts.col_account_name', 'erp.type', 'accounts.col_opening_balance', 'accounts.col_current_balance']">
            @foreach ($accounts as $account)
                <tr>
                    <td class="fw-semibold text-uppercase">{{ $account->code }}</td>
                    <td>{{ $account->name }}</td>
                    <td>
                        @php $typeLabels = $account->type->bilingual(); @endphp
                        <span class="badge bg-{{ $typeBadge($account->type) }}">
                            <x-erp.bilingual-label :en="$typeLabels['en']" :ur="$typeLabels['ur']" />
                        </span>
                    </td>
                    <td class="text-end">{{ $formatMoney($account->opening_balance) }}</td>
                    <td class="text-end fw-semibold">{{ $formatMoney($account->current_balance) }}</td>
                </tr>
            @endforeach
        </x-erp.data-table>
    </x-erp.card>
</x-erp.layout>
