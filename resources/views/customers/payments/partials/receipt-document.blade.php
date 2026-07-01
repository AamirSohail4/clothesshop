@php
    /** @var \App\Models\Payment $payment */
    $customer = $payment->customer;
    $balanceAfter = (float) ($customer?->balance ?? 0);
    $modeLabels = $payment->mode->bilingual();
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
                <x-print.bilingual-label key="customers.payment_receipt_badge" />
            </div>
            <dl class="invoice-meta-list">
                <div class="invoice-meta-row">
                    <dt><x-print.bilingual-label key="print.invoice_no" /></dt>
                    <dd>{{ $payment->number }}</dd>
                </div>
                <div class="invoice-meta-row">
                    <dt><x-print.bilingual-label key="print.date" /></dt>
                    <dd>{{ $payment->payment_date?->format('d M Y') }}</dd>
                </div>
            </dl>
        </div>
    </header>

    <section class="invoice-customer">
        <div class="invoice-customer-block">
            <span class="invoice-label"><x-print.bilingual-label key="customers.received_from" /></span>
            <strong class="invoice-customer-name">{{ $customer?->name ?? '—' }}</strong>
        </div>
        <div class="invoice-customer-block">
            <span class="invoice-label"><x-print.bilingual-label key="erp.phone" /></span>
            <span>{{ $customer?->phone ?? '—' }}</span>
        </div>
        <div class="invoice-customer-block">
            <span class="invoice-label"><x-print.bilingual-label key="sales.payment_mode" /></span>
            <span><x-erp.bilingual-label :en="$modeLabels['en']" :ur="$modeLabels['ur']" /></span>
        </div>
    </section>

    <section class="invoice-summary mt-4">
        <table class="invoice-totals-table">
            <tbody>
                <tr class="invoice-total-row">
                    <th><x-print.bilingual-label key="customers.amount_received" /></th>
                    <td>{{ $formatMoney($payment->amount) }}</td>
                </tr>
                <tr>
                    <th><x-print.bilingual-label key="customers.remaining_balance_after" /></th>
                    <td class="{{ $balanceAfter > 0 ? 'text-danger' : 'text-success' }}">
                        {{ $formatMoney(abs($balanceAfter)) }}
                        @if ($balanceAfter > 0)
                            <span class="small">(<x-print.bilingual-label key="customers.balance_due_label" />)</span>
                        @elseif ($balanceAfter < 0)
                            <span class="small">(<x-print.bilingual-label key="customers.balance_advance_label" />)</span>
                        @else
                            <span class="small">(<x-print.bilingual-label key="customers.balance_clear_label" />)</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </section>

    @if ($payment->notes)
        <section class="invoice-notes mt-4">
            <span class="invoice-label"><x-print.bilingual-label key="customers.remarks" /></span>
            <p class="mb-0">{{ $payment->notes }}</p>
        </section>
    @endif

    <footer class="invoice-footer invoice-footer--receipt mt-4">
        <x-print.verification-qr
            :qr-code-data-uri="$qrCodeDataUri ?? null"
            :verification-url="$verificationUrl ?? null"
        />
        <div class="invoice-footer-row">
            <span><x-print.bilingual-label key="print.prepared_by" />: {{ $preparedBy }}</span>
            <span><x-print.bilingual-label key="print.thank_you" /></span>
        </div>
    </footer>
</article>
