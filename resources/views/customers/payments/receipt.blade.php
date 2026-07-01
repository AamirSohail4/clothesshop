<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ bilingual_en('customers.payment_receipt_badge') }} {{ $payment->number }} — {{ $company['name'] }}</title>
    <link href="{{ asset('css/assistant.css') }}" rel="stylesheet">
    <link href="{{ asset('css/urdu.css') }}" rel="stylesheet">
    <x-erp.vendor-styles :bootstrap="false" />
    <link href="{{ asset('css/invoice-print.css') }}" rel="stylesheet">
</head>
<body class="invoice-print-body">
    <div class="invoice-toolbar no-print">
        <div class="invoice-toolbar-title">
            <i class="bi bi-receipt-cutoff me-1"></i>
            <x-erp.bilingual-label key="customers.payment_receipt_badge" inline /> {{ $payment->number }}
        </div>
        <div class="invoice-toolbar-actions">
            @if ($payment->customer)
                <a href="{{ route('customers.khata', $payment->customer) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-journal-text me-1"></i>
                    <x-erp.bilingual-label key="customers.khata" />
                </a>
                <a href="{{ route('customers.show', $payment->customer) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-person me-1"></i>
                    <x-erp.bilingual-label key="customers.profile" />
                </a>
            @endif
            <a href="{{ route('customers.payments.create', ['customer_id' => $payment->party_id]) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-plus-lg me-1"></i>
                <x-erp.bilingual-label key="customers.another_payment" />
            </a>
            <a href="{{ route('customers.payments.receipt.thermal', $payment) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                <i class="bi bi-receipt-cutoff me-1"></i>
                <x-erp.bilingual-label key="erp.thermal_print" />
            </a>
            <button type="button" class="btn btn-primary btn-sm" id="print-receipt-btn">
                <i class="bi bi-printer me-1"></i>
                <x-erp.bilingual-label key="erp.a4_print" />
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success mx-3 mt-3 no-print">{{ session('success') }}</div>
    @endif

    <div class="invoice-page-wrap">
        <div class="invoice-sheet">
            @include('customers.payments.partials.receipt-document')
        </div>
    </div>

    <script>
        document.getElementById('print-receipt-btn')?.addEventListener('click', () => window.print());
    </script>
</body>
</html>
