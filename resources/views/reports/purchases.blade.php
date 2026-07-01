@php
    $s = $report['summary'];
    $formatMoney = fn ($a) => 'Rs '.number_format((float) $a, 0);
    $formatQty = fn ($q) => number_format((float) $q, 3);
    $query = request()->only(['preset', 'date_from', 'date_to']);
    $breakdownKey = $range['group_by'] === 'month' ? 'reports.monthly_breakdown' : 'reports.daily_breakdown';
@endphp

<x-erp.layout :title="bilingual_en('reports.purchase_analysis')">
    <x-erp.page-header title-key="reports.purchase_analysis" subtitle-key="reports.purchase_analysis_subtitle">
        <x-slot:actions>
            <a href="{{ route('reports.index', $query) }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="reports.hub" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    @include('reports.partials.date-filter', ['action' => route('reports.purchases'), 'range' => $range, 'presets' => $presets])

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.total_purchases" :value="$formatMoney($s['total_amount'])" icon="bi-bag" variant="primary" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.paid" :value="$formatMoney($s['paid_amount'])" icon="bi-check-circle" variant="success" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.outstanding" :value="$formatMoney($s['remaining_amount'])" icon="bi-hourglass" variant="warning" /></div>
        <div class="col-sm-6 col-xl-3"><x-erp.stat-card label-key="reports.invoices" :value="number_format($s['invoice_count'])" icon="bi-receipt" variant="info" /></div>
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
                        <tr><td colspan="4" class="text-center text-muted py-3"><x-erp.bilingual-label key="reports.no_purchases_period" /></td></tr>
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="reports.top_products_purchased">
                <x-erp.data-table :header-keys="['sales.product', 'sales.qty', 'erp.amount']">
                    @forelse ($report['top_products'] as $p)
                        <tr>
                            <td><div class="fw-semibold">{{ $p['product_name'] }}</div><small class="text-muted">{{ $p['product_sku'] }}</small></td>
                            <td class="text-end">{{ $formatQty($p['quantity']) }}</td>
                            <td class="text-end">{{ $formatMoney($p['amount']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3"><x-erp.bilingual-label key="reports.no_data" /></td></tr>
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="reports.top_suppliers">
                <x-erp.data-table :header-keys="['reports.supplier', 'reports.invoices', 'erp.total']">
                    @forelse ($report['top_suppliers'] as $sup)
                        <tr>
                            <td>{{ $sup['supplier_name'] }}</td>
                            <td>{{ $sup['invoices'] }}</td>
                            <td class="text-end">{{ $formatMoney($sup['total']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3"><x-erp.bilingual-label key="reports.no_data" /></td></tr>
                    @endforelse
                </x-erp.data-table>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="reports.recent_purchases">
                <x-erp.data-table :header-keys="['purchases.invoice', 'purchases.supplier', 'erp.date', 'erp.total']">
                    @foreach ($report['recent_purchases'] as $purchase)
                        <tr>
                            <td><a href="{{ route('purchases.show', $purchase) }}">{{ $purchase->invoice_no }}</a></td>
                            <td>{{ $purchase->supplier?->name }}</td>
                            <td>{{ $purchase->purchase_date?->format('d M Y') }}</td>
                            <td class="text-end">{{ $formatMoney($purchase->total_amount) }}</td>
                        </tr>
                    @endforeach
                </x-erp.data-table>
            </x-erp.card>
        </div>
    </div>
</x-erp.layout>
