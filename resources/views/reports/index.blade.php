@php
    $formatMoney = fn ($a) => 'Rs '.number_format((float) $a, 0);
@endphp

<x-erp.layout :title="bilingual_en('reports.reports')">
    <x-erp.page-header title-key="reports.hub" subtitle-key="reports.hub_subtitle" />

    <x-erp.alerts />

    @include('reports.partials.date-filter', [
        'action' => route('reports.index'),
        'range' => $range,
        'presets' => $presets,
    ])

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="reports.net_profit" :value="$formatMoney($snapshot['net_profit'])" icon="bi-graph-up-arrow" :variant="$snapshot['net_profit'] >= 0 ? 'success' : 'danger'" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="reports.sales" :value="$formatMoney($snapshot['sales_total'])" icon="bi-cart-check" variant="primary" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="reports.purchases" :value="$formatMoney($snapshot['purchase_total'])" icon="bi-bag" variant="warning" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="reports.stock_value" :value="$formatMoney($snapshot['stock_value'])" icon="bi-box-seam" variant="info" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="reports.receivables" :value="$formatMoney($snapshot['receivables'])" icon="bi-people" variant="warning" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="reports.payables" :value="$formatMoney($snapshot['payables'])" icon="bi-building" variant="danger" />
        </div>
    </div>

    <div class="row g-3">
        @foreach ([
            ['route' => 'reports.profit-loss', 'icon' => 'bi-graph-up-arrow', 'titleKey' => 'reports.profit_loss', 'descKey' => 'reports.profit_loss_desc'],
            ['route' => 'reports.sales', 'icon' => 'bi-cart-check', 'titleKey' => 'reports.sales_analysis', 'descKey' => 'reports.sales_analysis_desc'],
            ['route' => 'reports.purchases', 'icon' => 'bi-bag', 'titleKey' => 'reports.purchase_analysis', 'descKey' => 'reports.purchase_analysis_desc'],
            ['route' => 'reports.stock-valuation', 'icon' => 'bi-box-seam', 'titleKey' => 'reports.stock_valuation', 'descKey' => 'reports.stock_valuation_desc'],
            ['route' => 'reports.cash-flow', 'icon' => 'bi-cash-coin', 'titleKey' => 'reports.cash_flow', 'descKey' => 'reports.cash_flow_desc'],
            ['route' => 'reports.daily-cash', 'icon' => 'bi-wallet2', 'titleKey' => 'reports.daily_cash_title', 'descKey' => 'reports.daily_cash_subtitle_hub'],
        ] as $card)
            <div class="col-md-6 col-xl-4">
                <a href="{{ route($card['route'], request()->only(['preset', 'date_from', 'date_to'])) }}" class="text-decoration-none">
                    <x-erp.card class="h-100 report-hub-card">
                        <div class="p-3">
                            <div class="d-flex align-items-start gap-3">
                                <div class="report-hub-icon"><i class="bi {{ $card['icon'] }}"></i></div>
                                <div>
                                    <div class="fw-semibold text-dark"><x-erp.bilingual-label :key="$card['titleKey']" inline /></div>
                                    <div class="text-muted small"><x-erp.bilingual-label :key="$card['descKey']" inline /></div>
                                </div>
                            </div>
                        </div>
                    </x-erp.card>
                </a>
            </div>
        @endforeach
    </div>
</x-erp.layout>

@push('styles')
    <style>
        .report-hub-card { transition: transform .15s, box-shadow .15s; }
        .report-hub-card:hover { transform: translateY(-2px); box-shadow: 0 4px 14px rgba(0,0,0,.08); }
        .report-hub-icon {
            width: 40px; height: 40px; border-radius: .45rem;
            background: rgba(113,75,103,.12); color: var(--erp-primary);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
    </style>
@endpush
