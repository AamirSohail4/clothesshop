<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ bilingual_en('purchases.purchase_invoice') }} {{ $purchase->invoice_no }} — {{ $company['name'] }}</title>
    <link href="{{ asset('css/assistant.css') }}" rel="stylesheet">
    <link href="{{ asset('css/urdu.css') }}" rel="stylesheet">
    <x-erp.vendor-styles :bootstrap="false" />
    <link href="{{ asset('css/invoice-print.css') }}" rel="stylesheet">
</head>
<body class="invoice-print-body">
    <div class="invoice-toolbar no-print">
        <div class="invoice-toolbar-title">
            <i class="bi bi-receipt me-1"></i>
            <x-erp.bilingual-label key="purchases.purchase_invoice" inline /> {{ $purchase->invoice_no }}
        </div>
        <div class="invoice-toolbar-actions">
            <a href="{{ route('purchases.show', $purchase) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>
                <x-erp.bilingual-label key="erp.back" />
            </a>
            <a href="{{ route('purchases.invoice.thermal', $purchase) }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                <i class="bi bi-receipt-cutoff me-1"></i>
                <x-erp.bilingual-label key="erp.thermal_print" />
            </a>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>
                <x-erp.bilingual-label key="erp.a4_print" />
            </button>
        </div>
    </div>
    <div class="invoice-page-wrap">
        <div class="invoice-sheet">
            @include('purchases.partials.invoice-document')
        </div>
    </div>
</body>
</html>
