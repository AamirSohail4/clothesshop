@php
    $s = $report['summary'];
    $formatMoney = fn ($a) => 'Rs '.number_format((float) $a, 0);
    $query = request()->only(['preset', 'date_from', 'date_to']);
@endphp

<x-erp.layout :title="bilingual_en('reports.cash_flow_title')">
    <x-erp.page-header title-key="reports.cash_flow_title" subtitle-key="reports.cash_flow_subtitle">
        <x-slot:actions>
            <a href="{{ route('accounts.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="reports.accounts" />
            </a>
            <a href="{{ route('reports.index', $query) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="reports.hub" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    @include('reports.partials.date-filter', ['action' => route('reports.cash-flow'), 'range' => $range, 'presets' => $presets])

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.cash_balance" :value="$formatMoney($s['cash_balance'])" icon="bi-cash" variant="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.bank_balance" :value="$formatMoney($s['bank_balance'])" icon="bi-bank" variant="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.total_liquid" :value="$formatMoney($s['total_liquid'])" icon="bi-wallet2" variant="info" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.net_movement" :value="$formatMoney($s['net_movement'])" icon="bi-arrow-left-right" :variant="$s['net_movement'] >= 0 ? 'success' : 'danger'" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.period_inflow" :value="$formatMoney($s['period_inflow'])" icon="bi-arrow-down-circle" variant="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.period_outflow" :value="$formatMoney($s['period_outflow'])" icon="bi-arrow-up-circle" variant="danger" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.receivables_ar" :value="$formatMoney($s['receivables'])" icon="bi-people" variant="warning" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.payables_ap" :value="$formatMoney($s['payables'])" icon="bi-building" variant="danger" /></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <x-erp.card title-key="reports.account_summary">
                <x-erp.data-table :header-keys="['erp.account', 'reports.current_balance', 'reports.period_debit', 'reports.period_credit']">
                    @foreach ($report['accounts'] as $row)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $row['account']->name }}</div>
                                <small class="text-muted">{{ $row['account']->type->label() }}</small>
                            </td>
                            <td class="text-end fw-semibold">{{ $formatMoney($row['current_balance']) }}</td>
                            <td class="text-end text-success">{{ $formatMoney($row['period_debit']) }}</td>
                            <td class="text-end text-danger">{{ $formatMoney($row['period_credit']) }}</td>
                        </tr>
                    @endforeach
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-5">
            <x-erp.card title-key="reports.recent_cash_bank">
                <x-erp.data-table :header-keys="['erp.date', 'erp.account', 'erp.type', 'erp.amount']">
                    @forelse ($report['cash_ledger'] as $entry)
                        <tr>
                            <td>{{ $entry->entry_date?->format('d M Y') }}</td>
                            <td>{{ $entry->account?->name }}</td>
                            @php $typeLabels = $entry->type->bilingual(); @endphp
                            <td>
                                <span class="badge bg-{{ $entry->type->value === 'debit' ? 'success' : 'danger' }}">
                                    <x-erp.bilingual-label :en="strtoupper($typeLabels['en'])" :ur="$typeLabels['ur']" />
                                </span>
                            </td>
                            <td class="text-end">{{ $formatMoney($entry->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3"><x-erp.bilingual-label key="reports.no_entries_period" /></td></tr>
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
    </div>
</x-erp.layout>
