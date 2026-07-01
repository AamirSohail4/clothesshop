@php
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 0);
@endphp

<x-erp.layout :title="bilingual_en('sales.dashboard')">
    <x-erp.page-header title-key="sales.dashboard" subtitle-key="sales.dashboard_subtitle">
        <x-slot:actions>
            <a href="{{ route('sales.create') }}" class="btn btn-erp-primary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="sales.new_sale" />
            </a>
            <a href="{{ route('sales.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-list-ul me-1"></i>
                <x-erp.bilingual-label key="sales.sales_list" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.today_sales" :value="$formatMoney($stats['today_sales'])" icon="bi-cash-stack" variant="success" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.monthly_sales" :value="$formatMoney($stats['monthly_sales'])" icon="bi-calendar3" variant="primary" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.pending_payments" :value="$formatMoney($stats['pending_payments'])" icon="bi-hourglass-split" variant="warning" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.total_credit_sales" :value="$formatMoney($stats['credit_sales'])" icon="bi-journal-text" variant="info" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.paid_invoices" :value="number_format($stats['paid_invoices'])" icon="bi-check2-circle" variant="success" />
        </div>
        <div class="col-sm-6 col-xl-4">
            <x-erp.stat-card label-key="sales.unpaid_invoices" :value="number_format($stats['unpaid_invoices'])" icon="bi-exclamation-circle" variant="danger" />
        </div>
    </div>

    <x-erp.card title-key="sales.recent_sales">
        <x-erp.data-table :header-keys="['sales.invoice', 'sales.customer', 'erp.date', 'erp.status', 'erp.total', 'sales.paid_amount']">
            @forelse ($recentSales as $sale)
                <tr>
                    <td><a href="{{ route('sales.show', $sale) }}" class="text-decoration-none fw-semibold">{{ $sale->sale_number }}</a></td>
                    <td>{{ $sale->customer?->name ?? bilingual_en('sales.walk_in') }}</td>
                    <td class="text-end">{{ $sale->sale_date?->format('d M Y') }}</td>
                    <td>
                        @php
                            $badgeColor = match ($sale->status->color()) {
                                'success' => 'success',
                                'danger' => 'danger',
                                'warning' => 'warning',
                                'info' => 'info',
                                default => 'secondary',
                            };
                        @endphp
                        <x-erp.badge :color="$badgeColor">{{ $sale->status->label() }}</x-erp.badge>
                    </td>
                    <td class="text-end">{{ $formatMoney($sale->total) }}</td>
                    <td class="text-end">{{ $formatMoney($sale->paid_amount) }}</td>
                </tr>
            @empty
            @endforelse
        </x-erp.data-table>

        @if ($recentSales->isNotEmpty())
            <div class="p-3 border-top text-end">
                <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">
                    <x-erp.bilingual-label key="sales.view_all_sales" />
                    <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        @endif
    </x-erp.card>
</x-erp.layout>
