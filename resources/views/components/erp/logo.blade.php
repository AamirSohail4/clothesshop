@props([
    'height' => '36',
    'width' => null,
    'class' => '',
])

@php
    $relative = config('company.logo');
    $fullPath = $relative ? public_path($relative) : null;
    $exists = $fullPath && is_file($fullPath);
    $url = $exists ? asset($relative).'?v='.filemtime($fullPath) : null;
    $alt = config('company.name', config('erp.brand'));
@endphp

@if ($url)
    <img
        src="{{ $url }}"
        alt="{{ $alt }}"
        {{ $attributes->merge(['class' => 'erp-logo '.$class]) }}
        @if ($width) width="{{ $width }}" @endif
        height="{{ $height }}"
        loading="lazy"
    >
@endif
