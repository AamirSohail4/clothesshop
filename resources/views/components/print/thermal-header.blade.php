@props([
    'badge' => 'RECEIPT',
    'badgeKey' => null,
])

@php
    $company = config('company');
    $logoRelative = $company['logo'] ?? null;
    $logoPath = $logoRelative ? public_path($logoRelative) : null;
    $logoUrl = ($logoPath && is_file($logoPath))
        ? asset($logoRelative).'?v='.filemtime($logoPath)
        : null;
@endphp

<header class="thermal-center">
    @if (! empty($logoUrl))
        <img src="{{ $logoUrl }}" alt="{{ $company['name'] }}" class="thermal-logo">
    @endif

    <h1 class="thermal-company-name">{{ $company['name'] }}</h1>

    @if (! empty($company['tagline']))
        <p class="thermal-company-tagline">{{ $company['tagline'] }}</p>
    @endif

    <div class="thermal-company-contact">
        @if (! empty($company['address']))
            <div>{{ $company['address'] }}</div>
        @endif
        @if (! empty($company['phone']))
            <div>Tel: {{ $company['phone'] }}</div>
        @endif
    </div>

    <hr class="thermal-divider">

    <div class="thermal-badge">
        @if ($badgeKey)
            <x-print.bilingual-label :key="$badgeKey" />
        @else
            {{ $badge }}
        @endif
    </div>
</header>
