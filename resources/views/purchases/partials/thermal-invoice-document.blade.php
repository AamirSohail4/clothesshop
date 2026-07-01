@php
    $paidAmount = (float) $purchase->paid_amount;
    $totalAmount = (float) $purchase->total_amount;
    $remainingAmount = (float) $purchase->remaining_amount;
    $unitService = app(\App\Services\ProductUnitService::class);
@endphp

<article class="thermal-document">
    <x-print.thermal-header badge-key="purchases.purchase_badge" />

    <dl class="thermal-meta">
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.invoice_no" /></dt>
            <dd>{{ $purchase->invoice_no }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.date" /></dt>
            <dd>{{ $purchase->purchase_date?->format('d M Y') }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="purchases.supplier" /></dt>
            <dd>{{ $purchase->supplier?->name ?? '—' }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="erp.phone" /></dt>
            <dd>{{ $purchase->supplier?->phone ?? '—' }}</dd>
        </div>
    </dl>

    <hr class="thermal-divider">

    <section>
        @foreach ($purchase->items as $index => $item)
            <div class="thermal-item">
                <span class="thermal-item-name">{{ $index + 1 }}. {{ $item->product_name }}</span>
                @if ($item->product_sku)
                    <span class="thermal-item-desc">{{ $item->product_sku }}</span>
                @endif
                <div class="thermal-item-line">
                    <span>{{ $unitService->formatPurchaseLineQuantity($item->product, (float) $item->quantity, (int) ($item->unit_id ?: $item->product->unit_id)) }} @ {{ $formatMoney($item->unit_price) }}</span>
                    <span>{{ $formatMoney($item->subtotal) }}</span>
                </div>
            </div>
        @endforeach
    </section>

    <hr class="thermal-divider thermal-divider-solid">

    <section class="thermal-totals">
        <div class="thermal-row thermal-total-grand">
            <dt><x-print.bilingual-label key="purchases.total_amount" /></dt>
            <dd>{{ $formatMoney($totalAmount) }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.paid_short" /></dt>
            <dd>{{ $formatMoney($paidAmount) }}</dd>
        </div>
        <div class="thermal-row thermal-total-due">
            <dt><x-print.bilingual-label key="purchases.remaining" /></dt>
            <dd>{{ $formatMoney($remainingAmount) }}</dd>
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
        <p>{{ $purchase->notes ?: $company['invoice_footer'] }}</p>
        <p><x-print.bilingual-label key="print.prepared_by" />: {{ $preparedBy }}</p>
    </footer>
</article>
