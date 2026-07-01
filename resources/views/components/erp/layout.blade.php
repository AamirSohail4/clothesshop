@props([
    'title' => 'Home',
    'home' => false,
])

@php
    $erp = app(\App\Services\Erp\ErpContextService::class);
    $module = $home ? null : $erp->currentModule();
    $menu = $home ? [] : $erp->currentMenu();
    $isHome = $home || request()->routeIs('home');
    $assetVersion = fn (string $path) => filemtime(public_path($path));
    $logoRelative = config('company.logo');
    $logoPath = $logoRelative ? public_path($logoRelative) : null;
    $faviconUrl = ($logoPath && is_file($logoPath)) ? asset($logoRelative).'?v='.filemtime($logoPath) : null;
    $erpI18n = \App\Support\Bilingual::pack([
        'save' => 'erp.save',
        'cancel' => 'erp.cancel',
        'search' => 'erp.search',
        'filter' => 'erp.filter',
        'reset' => 'erp.reset',
        'debit' => 'erp.debit',
        'credit' => 'erp.credit',
        'save_sale' => 'sales.save_sale',
        'advance_from_account' => 'sales.advance_from_account',
        'advance_credit' => 'sales.advance_credit',
        'remaining_balance' => 'sales.remaining_balance',
        'credit_balance' => 'sales.credit_balance',
        'out_of_stock' => 'sales.out_of_stock',
        'save_sale_confirm' => 'sales.save_sale_confirm',
    ]);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>{{ $title }} — {{ config('erp.brand') }}</title>

    @if ($faviconUrl)
        <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
        <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
    @endif

    <link href="{{ asset('css/inter.css') }}?v={{ $assetVersion('css/inter.css') }}" rel="stylesheet">
    <link href="{{ asset('css/urdu.css') }}?v={{ $assetVersion('css/urdu.css') }}" rel="stylesheet">
    <x-erp.vendor-styles />
    <link href="{{ asset('css/erp.css') }}?v={{ $assetVersion('css/erp.css') }}" rel="stylesheet">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="{{ config('erp.primary_color', '#714B67') }}">

    @stack('styles')
</head>
<body class="erp-body {{ $isHome ? 'erp-body--home' : '' }}">
    <div class="erp-shell {{ $isHome ? 'erp-shell--home' : '' }}">
        @unless ($isHome)
            <x-erp.sidebar :module="$module" :menu="$menu" />
        @endunless

        <div class="erp-main {{ $isHome ? 'erp-main--full' : '' }}">
            <x-erp.topbar :title="$title" :module="$module" :home="$isHome" />

            <main class="erp-content {{ $isHome ? 'erp-content--home' : '' }}">
                {{ $slot }}
            </main>
        </div>
    </div>

    @unless ($isHome)
        <div id="erp-sidebar-overlay" class="erp-sidebar-overlay"></div>
    @endunless

    <x-erp.vendor-scripts />
    <script>
        window.ERP_I18N = @json($erpI18n);
    </script>
    <script src="{{ asset('js/erp.js') }}?v={{ $assetVersion('js/erp.js') }}"></script>
    @if (config('erp.offline.enabled', true))
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
                });
            }
        </script>
    @endif
    @stack('scripts')
</body>
</html>
