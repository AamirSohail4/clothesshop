@php
    $formatMoney = fn ($a) => 'Rs '.number_format((float) $a, 0);
    $ledger = $report['ledger'];
    $ops = $report['operational'];
    $query = request()->only(['preset', 'date_from', 'date_to']);
@endphp

<x-erp.layout :title="bilingual_en('reports.profit_loss_report')">
    <x-erp.page-header title-key="reports.profit_loss" subtitle-key="reports.profit_loss_subtitle">
        <x-slot:actions>
            <a href="{{ route('reports.index', $query) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="reports.hub" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    @include('reports.partials.date-filter', [
        'action' => route('reports.profit-loss'),
        'range' => $range,
        'presets' => $presets,
    ])

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card label-key="reports.sales_income_gl" :value="$formatMoney($ledger['sales_income'])" icon="bi-cash-stack" variant="success" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card label-key="reports.purchase_expense" :value="$formatMoney($ledger['purchase_expense'])" icon="bi-bag" variant="warning" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card label-key="reports.operating_expenses" :value="$formatMoney($ledger['operating_expenses'])" icon="bi-receipt" variant="danger" />
        </div>
        <div class="col-sm-6 col-xl-3">
            <x-erp.stat-card label-key="reports.net_profit" :value="$formatMoney($report['net_profit'])" icon="bi-graph-up" :variant="$report['net_profit'] >= 0 ? 'success' : 'danger'" />
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <x-erp.card title-key="reports.operational_margin">
                <div class="p-3">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td><x-erp.bilingual-label key="reports.sales_revenue" inline /></td>
                            <td class="text-end fw-semibold">{{ $formatMoney($ops['sales_revenue']) }}</td>
                        </tr>
                        <tr>
                            <td><x-erp.bilingual-label key="reports.cost_of_goods" inline /></td>
                            <td class="text-end text-danger">({{ $formatMoney($ops['cost_of_goods']) }})</td>
                        </tr>
                        <tr class="border-top">
                            <td class="fw-semibold"><x-erp.bilingual-label key="reports.gross_margin" inline /></td>
                            <td class="text-end fw-semibold">{{ $formatMoney($ops['gross_margin']) }} <span class="text-muted small">({{ $ops['margin_percent'] }}%)</span></td>
                        </tr>
                        <tr>
                            <td><x-erp.bilingual-label key="reports.invoices" inline /></td>
                            <td class="text-end">{{ number_format($ops['invoice_count']) }}</td>
                        </tr>
                        <tr>
                            <td><x-erp.bilingual-label key="reports.recorded_expenses" inline /></td>
                            <td class="text-end">({{ $formatMoney($ops['expense_total']) }})</td>
                        </tr>
                    </table>
                </div>
            </x-erp.card>
        </div>
        <div class="col-md-6">
            <x-erp.card title-key="reports.ledger_pl_summary">
                <div class="p-3">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td><x-erp.bilingual-label key="reports.gross_profit_gl" inline /></td>
                            <td class="text-end fw-semibold">{{ $formatMoney($ledger['gross_profit']) }}</td>
                        </tr>
                        <tr>
                            <td><x-erp.bilingual-label key="reports.less_operating_expenses" inline /></td>
                            <td class="text-end text-danger">({{ $formatMoney($ledger['operating_expenses']) }})</td>
                        </tr>
                        <tr class="border-top">
                            <td class="fw-bold"><x-erp.bilingual-label key="reports.net_profit_loss" inline /></td>
                            <td class="text-end fw-bold {{ $report['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $formatMoney($report['net_profit']) }}</td>
                        </tr>
                    </table>
                </div>
            </x-erp.card>
        </div>
    </div>
</x-erp.layout>
