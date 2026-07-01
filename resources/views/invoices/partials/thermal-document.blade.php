@php
    /** @var \App\Models\Sale $sale */
    $balanceDue = (float) $sale->balance_due;
    $paidAmount = (float) $sale->paid_amount;
    $grandTotal = (float) $sale->grand_total;
    $customerName = $sale->customer?->name ?? 'Walk-In Customer';
@endphp

<article class="thermal-document">
    <x-print.thermal-header badge="INVOICE" />

    <dl class="thermal-meta">
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.invoice_no" /></dt>
            <dd>{{ $sale->sale_number }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.date" /></dt>
            <dd>{{ $sale->sale_date?->format('d M Y') }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.customer" /></dt>
            <dd>{{ $customerName }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="erp.phone" /></dt>
            <dd>{{ $customerPhone ?? '—' }}</dd>
        </div>
    </dl>

    <hr class="thermal-divider">

    <section>
        @forelse ($sale->items as $item)
            @php
                $unit = $item->unitAbbreviation();
            @endphp
            <div class="thermal-item">
                <span class="thermal-item-name">{{ $item->line_number }}. {{ $item->product_name ?? $item->product?->name }}</span>
                @if ($item->description)
                    <span class="thermal-item-desc">{{ $item->description }}</span>
                @endif
                <div class="thermal-item-line">
                    <span>{{ number_format((float) $item->quantity, 3) }}{{ $unit ? ' '.$unit : '' }} @ {{ $formatMoney($item->unit_price) }}</span>
                    <span>{{ $formatMoney($item->line_total) }}</span>
                </div>
            </div>
        @empty
            <p class="thermal-center">No line items.</p>
        @endforelse
    </section>

    <hr class="thermal-divider thermal-divider-solid">

    <section class="thermal-totals">
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.subtotal" /></dt>
            <dd>{{ $formatMoney($sale->subtotal) }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.discount" /></dt>
            <dd>{{ (float) $sale->discount_amount > 0 ? '- '.$formatMoney($sale->discount_amount) : $formatMoney(0) }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.loading_short" /></dt>
            <dd>{{ $formatMoney($loadingCharges) }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.transport_short" /></dt>
            <dd>{{ $formatMoney($transportCharges) }}</dd>
        </div>
        <div class="thermal-row thermal-total-grand">
            <dt><x-print.bilingual-label key="print.grand_total" /></dt>
            <dd>{{ $formatMoney($grandTotal) }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.paid_short" /></dt>
            <dd>{{ $formatMoney($paidAmount) }}</dd>
        </div>
        <div class="thermal-row thermal-total-due">
            <dt><x-print.bilingual-label key="print.balance_due" /></dt>
            <dd>{{ $formatMoney($balanceDue) }}</dd>
        </div>
    </section>

    <hr class="thermal-divider">

    <x-print.verification-qr
        class="thermal-center"
        size="thermal"
        :qr-code-data-uri="$qrCodeDataUriThermal ?? ($qrCodeDataUri ?? null)"
        :verification-url="$verificationUrl ?? null"
    />

    <footer class="thermal-footer">
        <p>{{ $company['invoice_footer'] }}</p>
        <p><x-print.bilingual-label key="print.prepared_by" />: {{ $preparedBy }}</p>
        <p><x-print.bilingual-label key="print.thank_you" /></p>
    </footer>
</article>
