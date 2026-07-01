@php
    $paidAmount = (float) $purchase->paid_amount;
    $totalAmount = (float) $purchase->total_amount;
    $remainingAmount = (float) $purchase->remaining_amount;
    $unitService = app(\App\Services\ProductUnitService::class);
@endphp

<article class="invoice-document">
    <header class="invoice-header">
        <div class="invoice-header-brand">
            @if (! empty($logoUrl))
                <img src="{{ $logoUrl }}" alt="{{ $company['name'] }}" class="invoice-logo">
            @else
                <div class="invoice-logo-fallback">{{ $company['name'] }}</div>
            @endif
            <div class="invoice-company">
                <h1 class="invoice-company-name">{{ $company['name'] }}</h1>
                @if (! empty($company['tagline']))
                    <p class="invoice-company-tagline">{{ $company['tagline'] }}</p>
                @endif
                <div class="invoice-company-contact">
                    @if (! empty($company['address']))
                        <span>{{ $company['address'] }}</span>
                    @endif
                    @if (! empty($company['phone']))
                        <span>Tel: {{ $company['phone'] }}</span>
                    @endif
                </div>
            </div>
        </div>
        <div class="invoice-header-meta">
            <div class="invoice-badge">
                <x-print.bilingual-label key="purchases.purchase_badge" />
            </div>
            <dl class="invoice-meta-list">
                <div class="invoice-meta-row">
                    <dt><x-print.bilingual-label key="print.invoice_no" /></dt>
                    <dd>{{ $purchase->invoice_no }}</dd>
                </div>
                <div class="invoice-meta-row">
                    <dt><x-print.bilingual-label key="print.date" /></dt>
                    <dd>{{ $purchase->purchase_date?->format('d M Y') }}</dd>
                </div>
            </dl>
        </div>
    </header>

    <section class="invoice-customer">
        <div class="invoice-customer-block">
            <span class="invoice-label"><x-print.bilingual-label key="purchases.supplier" /></span>
            <strong class="invoice-customer-name">{{ $purchase->supplier?->name }}</strong>
            @if ($purchase->supplier?->company_name)
                <span class="d-block text-muted small">{{ $purchase->supplier->company_name }}</span>
            @endif
        </div>
        <div class="invoice-customer-block">
            <span class="invoice-label"><x-print.bilingual-label key="erp.phone" /></span>
            <span class="invoice-customer-phone">{{ $purchase->supplier?->phone ?? '—' }}</span>
        </div>
    </section>

    <table class="invoice-items">
        <thead>
            <tr>
                <th class="col-num">#</th>
                <th class="col-product"><x-print.bilingual-label key="print.product" /></th>
                <th class="col-qty"><x-print.bilingual-label key="print.quantity" /></th>
                <th class="col-rate"><x-print.bilingual-label key="purchases.unit_price" /></th>
                <th class="col-amount"><x-print.bilingual-label key="purchases.subtotal" /></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($purchase->items as $index => $item)
                <tr>
                    <td class="col-num">{{ $index + 1 }}</td>
                    <td class="col-product">
                        <span class="invoice-product-name">{{ $item->product_name }}</span>
                        @if ($item->product_sku)
                            <span class="invoice-product-desc">{{ $item->product_sku }}</span>
                        @endif
                    </td>
                    <td class="col-qty">
                        {{ $unitService->formatPurchaseLineQuantity(
                            $item->product,
                            (float) $item->quantity,
                            (int) ($item->unit_id ?: $item->product->unit_id),
                        ) }}
                    </td>
                    <td class="col-rate">{{ $formatMoney($item->unit_price) }} / {{ $item->unit?->abbreviation ?? $item->product->unit?->abbreviation }}</td>
                    <td class="col-amount">{{ $formatMoney($item->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="invoice-summary">
        <table class="invoice-totals">
            <tbody>
                <tr class="invoice-totals-grand">
                    <th scope="row"><x-print.bilingual-label key="purchases.total_amount" /></th>
                    <td>{{ $formatMoney($totalAmount) }}</td>
                </tr>
                <tr>
                    <th scope="row"><x-print.bilingual-label key="print.paid_amount" /></th>
                    <td class="invoice-paid">{{ $formatMoney($paidAmount) }}</td>
                </tr>
                <tr class="invoice-totals-balance {{ $remainingAmount > 0 ? 'is-due' : 'is-clear' }}">
                    <th scope="row"><x-print.bilingual-label key="purchases.remaining_amount" /></th>
                    <td>{{ $formatMoney($remainingAmount) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <footer class="invoice-footer">
        <div class="invoice-footer-notes">
            <p>{{ $purchase->notes ?: $company['invoice_footer'] }}</p>
        </div>
        <x-print.verification-qr
            :qr-code-data-uri="$qrCodeDataUri ?? null"
            :verification-url="$verificationUrl ?? null"
        />
        <div class="invoice-prepared">
            <span class="invoice-label"><x-print.bilingual-label key="print.prepared_by" /></span>
            <div class="invoice-prepared-name">{{ $preparedBy }}</div>
            <div class="invoice-signature-line"></div>
        </div>
    </footer>
</article>
