@php
    /** @var \App\Models\Payment $payment */
    $customer = $payment->customer;
    $balanceAfter = (float) ($customer?->balance ?? 0);
    $modeLabels = $payment->mode->bilingual();
@endphp

<article class="thermal-document">
    <x-print.thermal-header badge-key="customers.payment_receipt_badge" />

    <dl class="thermal-meta">
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.invoice_no" /></dt>
            <dd>{{ $payment->number }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="print.date" /></dt>
            <dd>{{ $payment->payment_date?->format('d M Y') }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="customers.received_from" /></dt>
            <dd>{{ $customer?->name ?? '—' }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="erp.phone" /></dt>
            <dd>{{ $customer?->phone ?? '—' }}</dd>
        </div>
        <div class="thermal-row">
            <dt><x-print.bilingual-label key="sales.payment_mode" /></dt>
            <dd><x-erp.bilingual-label :en="$modeLabels['en']" :ur="$modeLabels['ur']" /></dd>
        </div>
    </dl>

    <hr class="thermal-divider thermal-divider-solid">

    <section class="thermal-totals">
        <div class="thermal-row thermal-total-grand">
            <dt><x-print.bilingual-label key="customers.amount_received" /></dt>
            <dd>{{ $formatMoney($payment->amount) }}</dd>
        </div>
        <div class="thermal-row thermal-total-due">
            <dt><x-print.bilingual-label key="customers.remaining_balance_after" /></dt>
            <dd>
                {{ $formatMoney(abs($balanceAfter)) }}
                @if ($balanceAfter > 0)
                    (<x-print.bilingual-label key="customers.balance_due_label" />)
                @elseif ($balanceAfter < 0)
                    (<x-print.bilingual-label key="customers.balance_advance_label" />)
                @else
                    (<x-print.bilingual-label key="customers.balance_clear_label" />)
                @endif
            </dd>
        </div>
    </section>

    @if ($payment->notes)
        <hr class="thermal-divider">
        <section>
            <p class="thermal-section-title"><x-print.bilingual-label key="customers.remarks" /></p>
            <p class="mb-0">{{ $payment->notes }}</p>
        </section>
    @endif

    <hr class="thermal-divider">

    <x-print.verification-qr
        class="thermal-center"
        size="thermal"
        :qr-code-data-uri="$qrCodeDataUriThermal ?? ($qrCodeDataUri ?? null)"
        :verification-url="$verificationUrl ?? null"
    />

    <footer class="thermal-footer">
        <p><x-print.bilingual-label key="print.prepared_by" />: {{ $preparedBy }}</p>
        <p><x-print.bilingual-label key="print.thank_you" /></p>
    </footer>
</article>
