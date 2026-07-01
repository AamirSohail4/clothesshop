@php $formatMoney = fn ($a) => 'Rs '.number_format((float) $a, 0); @endphp

<x-erp.layout :title="bilingual_en('accounts.dashboard')">
    <x-erp.page-header title-key="accounts.dashboard" subtitle-key="accounts.dashboard_subtitle">
        <x-slot:actions>
            <a href="{{ route('expenses.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="menu.expense_list" />
            </a>
            <a href="{{ route('ledger.index') }}" class="btn btn-erp-primary btn-sm">
                <x-erp.bilingual-label key="accounts.general_ledger" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card label-key="accounts.cash" :value="$formatMoney($stats['cash'])" icon="bi-cash" variant="success" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card label-key="accounts.bank" :value="$formatMoney($stats['bank'])" icon="bi-bank" variant="primary" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card label-key="accounts.receivables" :value="$formatMoney($stats['receivables'])" icon="bi-people" variant="warning" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card label-key="accounts.payables" :value="$formatMoney($stats['payables'])" icon="bi-building" variant="danger" />
        </div>
    </div>

    <x-erp.card>
        <div class="p-3 d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div>
                <div class="text-muted small">
                    <x-erp.bilingual-label key="accounts.net_profit_month" />
                </div>
                <div class="fs-4 fw-semibold {{ $stats['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $formatMoney($stats['net_profit']) }}</div>
            </div>
            <div>
                @if ($stats['balanced'])
                    <span class="badge bg-success">
                        <x-erp.bilingual-label key="accounts.ledger_balanced" />
                    </span>
                @else
                    <span class="badge bg-danger">
                        <x-erp.bilingual-label key="accounts.ledger_imbalance" />
                    </span>
                @endif
            </div>
        </div>
    </x-erp.card>
</x-erp.layout>
t