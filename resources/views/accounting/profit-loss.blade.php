@php
    $formatMoney = fn ($amount) => 'Rs '.number_format((float) $amount, 2);
@endphp

<x-erp.layout :title="bilingual_en('accounts.profit_loss')">
    <x-erp.page-header
        title-key="accounts.profit_loss_statement"
        subtitle-key="accounts.profit_loss_subtitle"
    >
        <x-slot:actions>
            <a href="{{ route('trial-balance.index', $filters) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="accounts.trial_balance" />
            </a>
            <a href="{{ route('expenses.create') }}" class="btn btn-erp-primary btn-sm">
                <x-erp.bilingual-label key="accounts.record_expense" />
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

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <x-erp.stat-card label-key="accounts.sales_income" :value="$formatMoney($report['sales_income'])" icon="bi-cart-check" variant="success" />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card label-key="accounts.purchase_expense" :value="$formatMoney($report['purchase_expense'])" icon="bi-bag" variant="warning" />
        </div>
        <div class="col-md-4">
            <x-erp.stat-card label-key="accounts.operating_expenses" :value="$formatMoney($report['operating_expenses'])" icon="bi-receipt" variant="danger" />
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <x-erp.stat-card label-key="accounts.gross_profit" :value="$formatMoney($report['gross_profit'])" icon="bi-graph-up" variant="primary" />
        </div>
        <div class="col-md-6">
            <x-erp.stat-card
                label-key="accounts.net_profit"
                :value="$formatMoney($report['net_profit'])"
                icon="bi-currency-rupee"
                :variant="$report['net_profit'] >= 0 ? 'success' : 'danger'"
            />
        </div>
    </div>

    <x-erp.card title-key="accounts.cash_bank_flow">
        <div class="p-3">
            <div class="row g-3">
                <div class="col-md-6">
                    <h6 class="text-muted mb-3">
                        <x-erp.bilingual-label key="accounts.cash" />
                    </h6>
                    <p class="mb-1 d-flex justify-content-between">
                        <span><x-erp.bilingual-label key="accounts.inflow_debits" /></span>
                        <strong class="text-success">{{ $formatMoney($report['cash_inflow']) }}</strong>
                    </p>
                    <p class="mb-0 d-flex justify-content-between">
                        <span><x-erp.bilingual-label key="accounts.outflow_credits" /></span>
                        <strong class="text-danger">{{ $formatMoney($report['cash_outflow']) }}</strong>
                    </p>
                </div>
                <div class="col-md-6">
                    <h6 class="text-muted mb-3">
                        <x-erp.bilingual-label key="accounts.bank" />
                    </h6>
                    <p class="mb-1 d-flex justify-content-between">
                        <span><x-erp.bilingual-label key="accounts.inflow_debits" /></span>
                        <strong class="text-success">{{ $formatMoney($report['bank_inflow']) }}</strong>
                    </p>
                    <p class="mb-0 d-flex justify-content-between">
                        <span><x-erp.bilingual-label key="accounts.outflow_credits" /></span>
                        <strong class="text-danger">{{ $formatMoney($report['bank_outflow']) }}</strong>
                    </p>
                </div>
            </div>
        </div>
    </x-erp.card>

    <x-erp.card title-key="accounts.pl_summary" class="mt-3">
        <div class="p-3">
            <table class="table table-borderless mb-0">
                <tbody>
                    <tr>
                        <td><x-erp.bilingual-label key="accounts.sales_income" /></td>
                        <td class="text-end text-success fw-semibold">{{ $formatMoney($report['sales_income']) }}</td>
                    </tr>
                    <tr>
                        <td><x-erp.bilingual-label key="accounts.less_purchase" /></td>
                        <td class="text-end text-danger">({{ $formatMoney($report['purchase_expense']) }})</td>
                    </tr>
                    <tr class="border-top">
                        <td class="fw-semibold"><x-erp.bilingual-label key="accounts.gross_profit" /></td>
                        <td class="text-end fw-semibold">{{ $formatMoney($report['gross_profit']) }}</td>
                    </tr>
                    <tr>
                        <td><x-erp.bilingual-label key="accounts.less_operating" /></td>
                        <td class="text-end text-danger">({{ $formatMoney($report['operating_expenses']) }})</td>
                    </tr>
                    <tr class="border-top">
                        <td class="fw-bold"><x-erp.bilingual-label key="accounts.net_profit_loss" /></td>
                        <td class="text-end fw-bold {{ $report['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $formatMoney($report['net_profit']) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </x-erp.card>
</x-erp.layout>
