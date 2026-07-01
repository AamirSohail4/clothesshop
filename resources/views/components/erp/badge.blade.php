@props([
    'color' => 'secondary',
])

<span {{ $attributes->merge(['class' => "badge erp-badge bg-{$color} text-white"]) }}>
    {{ $slot }}
</span>
