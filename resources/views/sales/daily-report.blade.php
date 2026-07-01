@php
    $summary = $report['summary'];
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 0);
    $formatQty = fn ($qty) => number_format((float) $qty, 3);
    $dateLabel = $report['date']->format('d M Y');
    $exportQuery = http_build_query(['date' => $selectedDate]);
    $salesLabelKey = $report['is_today'] ? 'sales.today_sales' : 'sales.total_sales';
    $invoicesTitle = bilingual_en('sales.invoices_for_date', ['date' => $dateLabel]);
@endphp

<x-erp.layout :title="bilingual_en('sales.daily_report')">
    <x-erp.page-header
        title-key="sales.daily_report"
        :subtitle="bilingual_en('sales.daily_report_subtitle', ['date' => $dateLabel])"
    >
        <x-slot:actions>
            <a href="{{ route('sales.daily-report.export') }}{{ $exportQuery ? '?' . $exportQuery : '' }}"
               class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-file-earmark-excel me-1"></i>
                <x-erp.bilingual-label key="sales.export_excel" />
            </a>
            <a href="{{ route('sales.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="sales.new_sale" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card class="mb-3 erp-filter-form">
        <div class="p-3">
            <form method="GET" action="{{ route('sales.daily-report') }}" class="row g-3 align-items-end erp-filter-form">
                <div class="col-md-4 col-lg-3">
                    <x-erp.form-label key="sales.report_date" for="report_date" />
                    <input type="date"
                           id="report_date"
                           name="date"
                           class="form-control"
                           value="{{ $selectedDate }}"
                           max="{{ now()->format('Y-m-d') }}">
                </div>
                <x-erp.filter-actions submit-key="sales.apply" class="col-md-4 col-lg-3" />
                <div class="col-md-4 col-lg-3 erp-filter-actions-col">
                    <label class="form-label erp-filter-label-spacer" aria-hidden="true">
                        <x-erp.bilingual-label key="sales.today" />
                    </label>
                    <a href="{{ route('sales.daily-report') }}" class="btn btn-outline-secondary erp-filter-submit-btn w-100">
                        <x-erp.bilingual-label key="sales.today" />
                    </a>
                </div>
            </form>
        </div>
    </x-erp.card>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card :label-key="$salesLabelKey" :value="$formatMoney($summary['total_sales'])" icon="bi-cash-stack" variant="primary" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.cash_sales" :value="$formatMoney($summary['cash_sales'])" icon="bi-cash-coin" variant="success" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.credit_sales" :value="$formatMoney($summary['credit_sales'])" icon="bi-journal-text" variant="warning" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.total_invoices" :value="number_format($summary['total_invoices'])" icon="bi-receipt" variant="info" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.paid_amount" :value="$formatMoney($summary['paid_amount'])" icon="bi-check2-circle" variant="success" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.remaining_amount" :value="$formatMoney($summary['remaining_amount'])" icon="bi-hourglass-split" variant="danger" />
        </div>
    </div>

    <x-erp.card title-key="sales.top_selling_products" class="mb-4">
        <div class="table-responsive">
            <table class="table erp-table erp-report-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="erp-report-rank-col">#</th>
                        <th><x-erp.bilingual-label key="sales.product" /></th>
                        <th class="text-end"><x-erp.bilingual-label key="sales.quantity" /></th>
                        <th class="text-end"><x-erp.bilingual-label key="sales.amount" /></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['top_products'] as $index => $product)
                        <tr>
                            <td class="erp-report-rank-col text-muted">{{ $index + 1 }}</td>
                            <td>
                                <span class="fw-semibold">{{ $product['product_name'] }}</span>
                                @if ($product['product_sku'])
                                    <span class="text-muted small d-block">{{ $product['product_sku'] }}</span>
                                @endif
                            </td>
                            <td class="text-end">{{ $formatQty($product['quantity']) }}</td>
                            <td class="text-end fw-semibold">{{ $formatMoney($product['amount']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-5">
                                <x-erp.bilingual-label key="sales.no_products_sold" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-erp.card>

    <x-erp.card :title="$invoicesTitle">
        <div class="table-responsive">
            <table class="table erp-table erp-report-table align-middle mb-0">
                <thead>
                    <tr>
                        <th><x-erp.bilingual-label key="sales.invoice" /></th>
                        <th><x-erp.bilingual-label key="sales.customer" /></th>
                        <th><x-erp.bilingual-label key="sales.payment" /></th>
                        <th class="text-end"><x-erp.bilingual-label key="sales.grand_total" /></th>
                        <th class="text-end"><x-erp.bilingual-label key="sales.paid_amount" /></th>
                        <th class="text-end"><x-erp.bilingual-label key="sales.remaining" /></th>
                        <th><x-erp.bilingual-label key="erp.status" /></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($report['sales'] as $sale)
                        @php
                            $badgeColor = match ($sale->status->color()) {
                                'success' => 'success',
                                'danger' => 'danger',
                                'warning' => 'warning',
                                'info' => 'info',
                                default => 'secondary',
                            };
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('sales.show', $sale) }}" class="text-decoration-none fw-semibold">
                                    {{ $sale->sale_number }}
                                </a>
                            </td>
                            <td>{{ $sale->customer?->name ?? bilingual_en('sales.walk_in') }}</td>
                            <td>{{ $sale->payment_mode->label() }}</td>
                            <td class="text-end">{{ $formatMoney($sale->grand_total) }}</td>
                            <td class="text-end">{{ $formatMoney($sale->paid_amount) }}</td>
                            <td class="text-end {{ (float) $sale->balance_due > 0 ? 'text-danger fw-semibold' : '' }}">
                                {{ $formatMoney($sale->balance_due) }}
                            </td>
                            <td>
                                <x-erp.badge :color="$badgeColor">{{ $sale->status->label() }}</x-erp.badge>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <x-erp.bilingual-label key="sales.no_invoices_for_date" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-erp.card>
</x-erp.layout>
