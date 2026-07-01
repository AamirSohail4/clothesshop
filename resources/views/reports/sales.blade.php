@php
    $s = $report['summary'];
    $formatMoney = fn ($a) => 'Rs '.number_format((float) $a, 0);
    $formatQty = fn ($q) => number_format((float) $q, 3);
    $query = request()->only(['preset', 'date_from', 'date_to']);
    $breakdownKey = $range['group_by'] === 'month' ? 'reports.monthly_breakdown' : 'reports.daily_breakdown';
@endphp

<x-erp.layout :title="bilingual_en('reports.sales_analysis')">
    <x-erp.page-header title-key="reports.sales_analysis" subtitle-key="reports.sales_analysis_subtitle">
        <x-slot:actions>
            <a href="{{ route('sales.daily-report') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="reports.daily_report" />
            </a>
            <a href="{{ route('reports.index', $query) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="reports.hub" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    @include('reports.partials.date-filter', ['action' => route('reports.sales'), 'range' => $range, 'presets' => $presets])

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.total_sales" :value="$formatMoney($s['total_sales'])" icon="bi-cash-stack" variant="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.cash_sales" :value="$formatMoney($s['cash_sales'])" icon="bi-cash-coin" variant="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.credit_sales" :value="$formatMoney($s['credit_sales'])" icon="bi-journal-text" variant="warning" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.invoices" :value="number_format($s['invoice_count'])" icon="bi-receipt" variant="info" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.gross_margin" :value="$formatMoney($s['gross_margin'])" icon="bi-percent" variant="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.margin_percent" :value="$s['margin_percent'].'%'" icon="bi-graph-up" variant="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.collected" :value="$formatMoney($s['paid_amount'])" icon="bi-check-circle" variant="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.outstanding" :value="$formatMoney($s['balance_due'])" icon="bi-hourglass" variant="danger" /></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <x-erp.card :title-key="$breakdownKey">
                <x-erp.data-table :header-keys="['reports.period', 'reports.invoices', 'erp.total', 'reports.paid']">
                    @forelse ($report['timeline'] as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td>{{ $row['invoices'] }}</td>
                            <td class="text-end">{{ $formatMoney($row['total']) }}</td>
                            <td class="text-end">{{ $formatMoney($row['paid']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3"><x-erp.bilingual-label key="reports.no_sales_period" /></td></tr>
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="reports.top_products">
                <x-erp.data-table :header-keys="['sales.product', 'sales.qty', 'reports.revenue', 'reports.margin']">
                    @forelse ($report['top_products'] as $p)
                        <tr>
                            <td><div class="fw-semibold">{{ $p['product_name'] }}</div><small class="text-muted">{{ $p['product_sku'] }}</small></td>
                            <td class="text-end">{{ $formatQty($p['quantity']) }}</td>
                            <td class="text-end">{{ $formatMoney($p['revenue']) }}</td>
                            <td class="text-end">{{ $formatMoney($p['margin']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-3"><x-erp.bilingual-label key="reports.no_data" /></td></tr>
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="reports.top_customers">
                <x-erp.data-table :header-keys="['sales.customer', 'reports.invoices', 'erp.total']">
                    @forelse ($report['top_customers'] as $c)
                        <tr>
                            <td>{{ $c['customer_name'] }}</td>
                            <td>{{ $c['invoices'] }}</td>
                            <td class="text-end">{{ $formatMoney($c['total']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3"><x-erp.bilingual-label key="reports.no_data" /></td></tr>
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="reports.recent_invoices">
                <x-erp.data-table :header-keys="['sales.invoice', 'sales.customer', 'erp.date', 'erp.total']">
                    @foreach ($report['recent_sales'] as $sale)
                        <tr>
                            <td><a href="{{ route('sales.show', $sale) }}">{{ $sale->sale_number }}</a></td>
                            <td>{{ $sale->customer?->name ?? bilingual_en('sales.walk_in') }}</td>
                            <td>{{ $sale->sale_date?->format('d M Y') }}</td>
                            <td class="text-end">{{ $formatMoney($sale->grand_total) }}</td>
                        </tr>
                    @endforeach
                </x-erp.data-table>
            </x-erp.card>
        </div>
    </div>
</x-erp.layout>
