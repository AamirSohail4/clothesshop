@php
    $formatMoney = fn ($amount) => 'Rs ' . number_format((float) $amount, 2);
@endphp

<x-erp.layout :title="$saleReturn->number">
    <x-erp.page-header
        :title="$saleReturn->number"
        :subtitle="bilingual_en('sales.return_date_label').': '.$saleReturn->return_date->format('d M Y')"
    >
        <x-slot:actions>
            @if ($saleReturn->sale)
                <a href="{{ route('sales.show', $saleReturn->sale) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-receipt me-1"></i>
                    <x-erp.bilingual-label key="sales.view_sale" />
                </a>
            @endif
            <a href="{{ route('sales.returns.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="sales.back_to_list" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <x-erp.stat-card label-key="erp.status" :value="$saleReturn->status->label()" icon="bi-flag" variant="success" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="sales.return_total_label" :value="$formatMoney($saleReturn->total)" icon="bi-cash" variant="primary" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="sales.sale_invoice" :value="$saleReturn->sale?->sale_number ?? '—'" icon="bi-receipt" variant="primary" />
        </div>
        <div class="col-md-3">
            <x-erp.stat-card label-key="sales.refund_type" :value="$saleReturn->refund_type->label()" icon="bi-arrow-repeat" variant="info" />
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <x-erp.card title-key="sales.return_details">
                <div class="p-3">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.customer" inline /></dt>
                        <dd class="col-sm-8">{{ $saleReturn->customer?->name ?? bilingual_en('sales.walk_in') }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.warehouse" inline /></dt>
                        <dd class="col-sm-8">{{ $saleReturn->warehouse?->name ?? '—' }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.created_by" inline /></dt>
                        <dd class="col-sm-8">{{ $saleReturn->creator?->name ?? '—' }}</dd>
                        <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.confirmed_at" inline /></dt>
                        <dd class="col-sm-8">{{ $saleReturn->confirmed_at?->format('d M Y, h:i A') ?? '—' }}</dd>
                        @if ($saleReturn->reason)
                            <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.reason" inline /></dt>
                            <dd class="col-sm-8">{{ $saleReturn->reason }}</dd>
                        @endif
                    </dl>
                </div>
            </x-erp.card>
        </div>
        <div class="col-lg-6">
            <x-erp.card title-key="sales.sale_reference">
                <div class="p-3">
                    @if ($saleReturn->sale)
                        <dl class="row mb-0">
                            <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.invoice" inline /></dt>
                            <dd class="col-sm-8">
                                <a href="{{ route('sales.show', $saleReturn->sale) }}">{{ $saleReturn->sale->sale_number }}</a>
                            </dd>
                            <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.sale_date" inline /></dt>
                            <dd class="col-sm-8">{{ $saleReturn->sale->sale_date?->format('d M Y') }}</dd>
                            <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.sale_total" inline /></dt>
                            <dd class="col-sm-8">{{ $formatMoney($saleReturn->sale->grand_total) }}</dd>
                            <dt class="col-sm-4 text-muted"><x-erp.bilingual-label key="sales.invoice_balance" inline /></dt>
                            <dd class="col-sm-8">{{ $formatMoney($saleReturn->sale->balance_due) }}</dd>
                        </dl>
                    @else
                        <p class="text-muted mb-0"><x-erp.bilingual-label key="sales.original_sale_unavailable" inline /></p>
                    @endif
                </div>
            </x-erp.card>
        </div>
    </div>

    <x-erp.card title-key="sales.returned_items">
        <x-erp.data-table :header-keys="['sales.product', 'sales.qty', 'sales.unit_price', 'sales.line_total']">
            @foreach ($saleReturn->lines as $line)
                <tr>
                    <td>
                        <div>{{ $line->product_name ?? $line->product?->name }}</div>
                        @if ($line->product_sku)
                            <div class="text-muted small">{{ $line->product_sku }}</div>
                        @endif
                    </td>
                    <td class="text-end">{{ number_format((float) $line->quantity, 3) }} {{ $line->unit?->abbreviation ?? '—' }}</td>
                    <td class="text-end">{{ $formatMoney($line->unit_price) }}</td>
                    <td class="text-end fw-semibold">{{ $formatMoney($line->line_total) }}</td>
                </tr>
            @endforeach
        </x-erp.data-table>
        <div class="p-3 border-top d-flex justify-content-end">
            <div class="text-end">
                <div class="text-muted small"><x-erp.bilingual-label key="sales.subtotal" inline /></div>
                <div class="fw-bold">{{ $formatMoney($saleReturn->subtotal) }}</div>
            </div>
        </div>
    </x-erp.card>

    @if ($saleReturn->notes)
        <x-erp.card title-key="sales.notes" class="mt-3">
            <div class="p-3">{{ $saleReturn->notes }}</div>
        </x-erp.card>
    @endif
</x-erp.layout>
