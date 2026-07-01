<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $sale->sale_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        body { margin: 0; font-family: DejaVu Sans, sans-serif; }
    </style>
</head>
<body>
    @php
        if (! empty($logoPdfPath)) {
            $logoUrl = $logoPdfPath;
        }
    @endphp
    @include('invoices.partials.document')
</body>
</html>
