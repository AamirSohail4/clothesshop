@props([
    'submitKey' => 'erp.filter',
    'resetUrl' => null,
    'showReset' => false,
    'resetIconOnly' => true,
    'icon' => 'bi-funnel',
    'colClass' => 'col-lg-2 col-md-6',
])

<div {{ $attributes->merge(['class' => trim('erp-filter-actions-col '.$colClass)]) }}>
    <label class="form-label erp-filter-label-spacer" aria-hidden="true">
        <x-erp.bilingual-label :key="$submitKey" />
    </label>
    <div class="d-flex gap-2 erp-filter-actions">
        <button type="submit" class="btn btn-erp-primary erp-filter-submit-btn flex-grow-1">
            @if ($icon)
                <i class="bi {{ $icon }}"></i>
            @endif
            <x-erp.bilingual-label :key="$submitKey" />
        </button>
        @if ($showReset && $resetUrl)
            <a href="{{ $resetUrl }}"
               class="btn btn-outline-secondary {{ $resetIconOnly ? 'erp-filter-reset-btn' : 'erp-filter-reset-text-btn' }}"
               title="{{ bilingual_en('erp.reset') }}">
                @if ($resetIconOnly)
                    <i class="bi bi-x-lg"></i>
                @else
                    <x-erp.bilingual-label key="erp.reset" />
                @endif
            </a>
        @endif
        @isset($after)
            {{ $after }}
        @endisset
    </div>
</div>
