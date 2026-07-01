@props([
    'title' => null,
    'subtitle' => null,
    'titleKey' => null,
    'subtitleKey' => null,
])

@php
    $titleLabels = $titleKey ? bilingual($titleKey) : ['en' => $title, 'ur' => ''];
    $subtitleLabels = $subtitleKey
        ? bilingual($subtitleKey)
        : ($subtitle ? ['en' => $subtitle, 'ur' => ''] : null);
@endphp

<div {{ $attributes->merge(['class' => 'erp-page-header d-flex flex-wrap align-items-start justify-content-between gap-3']) }}>
    <div>
        <h1>
            <x-erp.bilingual-label :en="$titleLabels['en']" :ur="$titleLabels['ur']" />
        </h1>
        @if ($subtitleLabels)
            <p class="text-muted mb-0">
                <x-erp.bilingual-label :en="$subtitleLabels['en']" :ur="$subtitleLabels['ur']" />
            </p>
        @endif
    </div>

    @if (isset($actions))
        <div class="d-flex flex-wrap gap-2">
            {{ $actions }}
        </div>
    @endif
</div>
