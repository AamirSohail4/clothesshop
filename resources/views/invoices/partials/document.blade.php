@php
    /** @var \App\Models\Sale $sale */
    $balanceDue = (float) $sale->balance_due;
    $paidAmount = (float) $sale->paid_amount;
    $grandTotal = (float) $sale->grand_total;
    $customerName = $sale->customer?->name ?? 'Walk-In Customer';
@endphp

<article class="invoice-document">
    {{-- Header --}}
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
                    @if (! empty($company['email']))
                        <span>{{ $company['email'] }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="invoice-header-meta">
            <div class="invoice-badge">
                <x-print.bilingual-label key="print.invoice" />
            </div>
            <dl class="invoice-meta-list">
                <div class="invoice-meta-row">
                    <dt><x-print.bilingual-label key="print.invoice_no" /></dt>
                    <dd>{{ $sale->sale_number }}</dd>
                </div>
                <div class="invoice-meta-row">
                    <dt><x-print.bilingual-label key="print.date" /></dt>
                    <dd>{{ $sale->sale_date?->format('d M Y') }}</dd>
                </div>
            </dl>
        </div>
    </header>

    {{-- Customer --}}
    <section class="invoice-customer">
        <div class="invoice-customer-block">
            <span class="invoice-label"><x-print.bilingual-label key="print.customer" /></span>
            <strong class="invoice-customer-name">{{ $customerName }}</strong>
        </div>
        <div class="invoice-customer-block">
            <span class="invoice-label"><x-print.bilingual-label key="erp.phone" /></span>
            <span class="invoice-customer-phone">{{ $customerPhone ?? '—' }}</span>
        </div>
    </section>

    {{-- Line items --}}
    <table class="invoice-items">
        <thead>
            <tr>
                <th class="col-num">#</th>
                <th class="col-product"><x-print.bilingual-label key="print.product" /></th>
                <th class="col-qty"><x-print.bilingual-label key="print.quantity" /></th>
                <th class="col-rate"><x-print.bilingual-label key="print.rate" /></th>
                <th class="col-amount"><x-print.bilingual-label key="print.amount" /></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($sale->items as $item)
                <tr>
                    <td class="col-num">{{ $item->line_number }}</td>
                    <td class="col-product">
                        <span class="invoice-product-name">{{ $item->product_name ?? $item->product?->name }}</span>
                        @if ($item->description)
                            <span class="invoice-product-desc">{{ $item->description }}</span>
                        @endif
                    </td>
                    <td class="col-qty">
                        {{ number_format((float) $item->quantity, 3) }}
                        @if ($item->unitAbbreviation() !== '—')
                            <span class="invoice-unit">{{ $item->unitAbbreviation() }}</span>
                        @endif
                    </td>
                    <td class="col-rate">{{ $formatMoney($item->unit_price) }}</td>
                    <td class="col-amount">{{ $formatMoney($item->line_total) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="invoice-empty">No line items.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Totals --}}
    <div class="invoice-summary">
        <table class="invoice-totals">
            <tbody>
                <tr>
                    <th scope="row"><x-print.bilingual-label key="print.subtotal" /></th>
                    <td>{{ $formatMoney($sale->subtotal) }}</td>
                </tr>
                <tr>
                    <th scope="row"><x-print.bilingual-label key="print.discount" /></th>
                    <td>{{ (float) $sale->discount_amount > 0 ? '- '.$formatMoney($sale->discount_amount) : $formatMoney(0) }}</td>
                </tr>
                <tr>
                    <th scope="row"><x-print.bilingual-label key="print.loading_charges" /></th>
                    <td>{{ $formatMoney($loadingCharges) }}</td>
                </tr>
                <tr>
                    <th scope="row"><x-print.bilingual-label key="print.transport_charges" /></th>
                    <td>{{ $formatMoney($transportCharges) }}</td>
                </tr>
                <tr class="invoice-totals-grand">
                    <th scope="row"><x-print.bilingual-label key="print.grand_total" /></th>
                    <td>{{ $formatMoney($grandTotal) }}</td>
                </tr>
                <tr>
                    <th scope="row"><x-print.bilingual-label key="print.paid_amount" /></th>
                    <td class="invoice-paid">{{ $formatMoney($paidAmount) }}</td>
                </tr>
                <tr class="invoice-totals-balance {{ $balanceDue > 0 ? 'is-due' : 'is-clear' }}">
                    <th scope="row"><x-print.bilingual-label key="print.remaining_balance" /></th>
                    <td>{{ $formatMoney($balanceDue) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Footer --}}
    <footer class="invoice-footer">
        <div class="invoice-footer-notes">
            <p>{{ $company['invoice_footer'] }}</p>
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
