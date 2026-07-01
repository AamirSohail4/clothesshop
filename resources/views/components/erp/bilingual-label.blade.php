@props([
    'key' => null,
    'en' => null,
    'ur' => null,
    'tag' => 'span',
    'inline' => false,
])

@php
    $labels = bilingual($key, $en, $ur);
    $showUrdu = bilingual_show_urdu() && filled($labels['ur']);
    $classes = trim('erp-bilingual-label'.($inline ? ' erp-bilingual-label--inline' : '').' '.($attributes->get('class') ?? ''));
@endphp

@if ($showUrdu)
    <{{ $tag }} {{ $attributes->except('class')->merge(['class' => $classes]) }}>
        <span class="erp-label-en">{{ $labels['en'] }}</span>
        <span class="erp-label-ur">{{ $labels['ur'] }}</span>
    </{{ $tag }}>
@else
    <{{ $tag }} {{ $attributes->except('class')->merge(['class' => trim('erp-label-en '.($attributes->get('class') ?? ''))]) }}>
        {{ $labels['en'] }}
    </{{ $tag }}>
@endif
