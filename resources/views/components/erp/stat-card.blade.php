@props([
    'label' => null,
    'labelKey' => null,
    'value',
    'icon' => 'bi-graph-up',
    'variant' => 'primary',
    'prefix' => '',
])

@php
    $labelData = $labelKey ? bilingual($labelKey) : ['en' => $label, 'ur' => ''];
@endphp

<div {{ $attributes->merge(['class' => "erp-stat-card stat-{$variant}"]) }}>
    <div class="d-flex align-items-start justify-content-between gap-3">
        <div>
            <div class="stat-label">
                <x-erp.bilingual-label :en="$labelData['en']" :ur="$labelData['ur']" />
            </div>
            <div class="stat-value">{{ $prefix }}{{ $value }}</div>
        </div>
        <div class="stat-icon">
            <i class="bi {{ $icon }}"></i>
        </div>
    </div>
</div>
