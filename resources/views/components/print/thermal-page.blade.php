@props([
    'title',
    'toolbarTitle',
    'backUrl' => null,
    'a4Url' => null,
    'autoPrint' => false,
])

@php
    $assetVersion = filemtime(public_path('css/thermal-print.css'));
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <link href="{{ asset('css/urdu.css') }}" rel="stylesheet">
    <x-erp.vendor-styles :bootstrap="false" />
    <link href="{{ asset('css/thermal-print.css') }}?v={{ $assetVersion }}" rel="stylesheet">
</head>
<body class="thermal-print-body">
    <div class="thermal-toolbar no-print">
        <div class="thermal-toolbar-title">
            <i class="bi bi-receipt-cutoff me-1"></i>
            {{ $toolbarTitle }}
        </div>
        <div class="thermal-toolbar-actions">
            @if ($backUrl)
                <a href="{{ $backUrl }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            @endif
            @if ($a4Url)
                <a href="{{ $a4Url }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-file-earmark me-1"></i> A4 Print
                </a>
            @endif
            <button type="button" class="btn btn-primary btn-sm" id="thermal-print-btn">
                <i class="bi bi-printer me-1"></i> Thermal Print
            </button>
        </div>
    </div>

    <div class="thermal-page-wrap">
        <div class="thermal-sheet">
            {{ $slot }}
        </div>
    </div>

    <script>
        const printBtn = document.getElementById('thermal-print-btn');
        printBtn?.addEventListener('click', () => window.print());

        @if ($autoPrint || request()->boolean('auto'))
            window.addEventListener('load', () => {
                setTimeout(() => window.print(), 250);
            });
        @endif
    </script>
</body>
</html>
