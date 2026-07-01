@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 2);
@endphp

<x-erp.layout :title="bilingual_en('accounts.trial_balance')">
    <x-erp.page-header
        title-key="accounts.trial_balance"
        subtitle-key="accounts.trial_balance_subtitle"
    >
        <x-slot:actions>
            <a href="{{ route('profit-loss.index', $filters) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="accounts.profit_loss" />
            </a>
            <a href="{{ route('ledger.index', $filters) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="accounts.general_ledger" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3 erp-filter-form">
        <div class="p-3">
            <form method="GET" class="row g-3 align-items-end erp-filter-form">
                <div class="col-lg-3">
                    <x-erp.form-label key="erp.from" for="date_from" />
                    <input type="date" name="date_from" id="date_from" class="form-control" value="{{ $filters['date_from'] }}" required>
                </div>
                <div class="col-lg-3">
                    <x-erp.form-label key="erp.to" for="date_to" />
                    <input type="date" name="date_to" id="date_to" class="form-control" value="{{ $filters['date_to'] }}" required>
                </div>
                <x-erp.filter-actions submit-key="erp.generate_report" class="col-lg-3" icon="bi-file-earmark-bar-graph" />
            </form>
        </div>
    </x-erp.card>

    @if ($report['balanced'])
        <div class="alert alert-success">
            <i class="bi bi-check-circle me-2"></i>
            {{ __('accounts.trial_balanced', ['amount' => $formatMoney($report['total_debit'])], 'en') }}
            @if (bilingual_show_urdu())
                <div class="erp-label-ur mt-1">{{ __('accounts.trial_balanced', ['amount' => $formatMoney($report['total_debit'])], 'ur') }}</div>
            @endif
        </div>
    @else
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            {{ __('accounts.trial_mismatch', [
                'debit' => $formatMoney($report['total_debit']),
                'credit' => $formatMoney($report['total_credit']),
            ], 'en') }}
            @if (bilingual_show_urdu())
                <div class="erp-label-ur mt-1">{{ __('accounts.trial_mismatch', [
                    'debit' => $formatMoney($report['total_debit']),
                    'credit' => $formatMoney($report['total_credit']),
                ], 'ur') }}</div>
            @endif
        </div>
    @endif

    <x-erp.card title-key="accounts.trial_balance_report">
        <x-erp.data-table :header-keys="['erp.account', 'erp.type', 'erp.debit', 'erp.credit']" empty-key="accounts.no_account_activity">
            @forelse ($report['rows'] as $row)
                <tr>
                    <td class="fw-semibold">{{ $row['account']->name }}</td>
                    <td>
                        @php $typeLabels = $row['account']->type->bilingual(); @endphp
                        <x-erp.bilingual-label :en="$typeLabels['en']" :ur="$typeLabels['ur']" />
                    </td>
                    <td class="text-end">{{ $row['debit'] > 0 ? $formatMoney($row['debit']) : '—' }}</td>
                    <td class="text-end">{{ $row['credit'] > 0 ? $formatMoney($row['credit']) : '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="text-center text-muted py-4">
                        <x-erp.bilingual-label key="accounts.no_account_activity" />
                    </td>
                </tr>
            @endforelse
            @if (count($report['rows']) > 0)
                <tr class="table-light fw-bold">
                    <td colspan="2" class="text-end">
                        <x-erp.bilingual-label key="erp.totals" />
                    </td>
                    <td class="text-end">{{ $formatMoney($report['total_debit']) }}</td>
                    <td class="text-end">{{ $formatMoney($report['total_credit']) }}</td>
                </tr>
            @endif
        </x-erp.data-table>
    </x-erp.card>

    <div class="small text-muted mt-2">
        {{ __('accounts.global_ledger_status', [
            'debit' => $formatMoney($globalBalance['total_debit']),
            'credit' => $formatMoney($globalBalance['total_credit']),
            'status' => $globalBalance['balanced'] ? bilingual_en('erp.balanced') : bilingual_en('erp.unbalanced'),
        ], 'en') }}
        @if (bilingual_show_urdu())
            <div class="erp-label-ur">{{ __('accounts.global_ledger_status', [
                'debit' => $formatMoney($globalBalance['total_debit']),
                'credit' => $formatMoney($globalBalance['total_credit']),
                'status' => $globalBalance['balanced'] ? __('erp.balanced', [], 'ur') : __('erp.unbalanced', [], 'ur'),
            ], 'ur') }}</div>
        @endif
    </div>
</x-erp.layout>
