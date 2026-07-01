@props([
    'title',
    'description' => null,
    'features' => [],
    'icon' => 'bi-tools',
])

<x-erp.card>
    <div class="erp-coming-soon">
        <div class="erp-coming-soon-icon">
            <i class="bi {{ $icon }}"></i>
        </div>
        <h2 class="h4 mb-2">{{ $title }}</h2>
        <p class="text-muted mx-auto mb-4" style="max-width: 520px;">
            {{ $description ?? bilingual_en('erp.coming_soon') }}
        </p>
        <x-erp.badge color="warning" class="mb-4">
            <x-erp.bilingual-label key="erp.coming_soon" />
        </x-erp.badge>

        @if (! empty($features))
            <div class="row g-3 justify-content-center text-start" style="max-width: 720px; margin: 0 auto;">
                @foreach ($features as $feature)
                    <div class="col-md-6">
                        <div class="d-flex gap-2 align-items-start p-3 rounded border">
                            <i class="bi bi-check-circle text-success mt-1"></i>
                            <span>{{ $feature }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="mt-4">
            <a href="{{ route('home') }}" class="btn btn-erp-primary">
                <i class="bi bi-arrow-left me-1"></i>
                <x-erp.bilingual-label key="erp.back_to_home" />
            </a>
        </div>
    </div>
</x-erp.card>
