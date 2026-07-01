@props([
    'title' => null,
    'titleKey' => null,
])

@php
    $titleLabels = $titleKey ? bilingual($titleKey) : ($title ? ['en' => $title, 'ur' => ''] : null);
@endphp

<div {{ $attributes->merge(['class' => 'erp-card']) }}>
    @if ($titleLabels || isset($header))
        <div class="erp-card-header">
            @if ($titleLabels)
                <span>
                    <x-erp.bilingual-label :en="$titleLabels['en']" :ur="$titleLabels['ur']" />
                </span>
            @endif
            @isset($header)
                {{ $header }}
            @endisset
        </div>
    @endif

    <div class="erp-card-body">
        {{ $slot }}
    </div>
</div>
