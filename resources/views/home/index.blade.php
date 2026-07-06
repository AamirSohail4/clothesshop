@php
    $dashboardLayout = business_dashboard_layout();
@endphp

<x-erp.layout :title="bilingual_en('erp.home')" :home="true">
    <div class="erp-home erp-home-dashboard--{{ $dashboardLayout }}">
        <div class="erp-home-header mb-4">
            <a href="{{ route('home') }}" class="erp-home-brand d-inline-block mb-3" title="{{ config('company.name') }}">
                <x-erp.logo class="erp-logo--home" height="56" />
            </a>
            <h1 class="erp-home-greeting">
                <x-erp.bilingual-label
                    :en="__('home.welcome', ['name' => auth()->user()->name ?? 'User'], 'en')"
                    :ur="__('home.welcome', ['name' => auth()->user()->name ?? 'User'], 'ur')"
                />
            </h1>
            <p class="text-muted mb-1">{{ business_configuration()->business_name }}</p>
            <p class="text-muted mb-0 small">
                <x-erp.bilingual-label key="home.select_app" />
            </p>
        </div>

        @if ($dashboardCards !== [])
            <div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
                @foreach ($dashboardCards as $card)
                    <div class="col">
                        <x-erp.stat-card
                            :label-key="$card['label_key']"
                            :value="$card['value']"
                            :icon="$card['icon']"
                            :variant="$card['variant']"
                            class="h-100"
                        />
                    </div>
                @endforeach
            </div>
        @endif

        <h2 class="erp-home-section-title mb-3">
            <x-erp.bilingual-label key="home.apps" />
        </h2>

        <div class="row row-cols-1 row-cols-md-3 g-3 erp-apps-grid">
            @foreach ($modules as $key => $module)
                <div class="col">
                    <a href="{{ route($module['route']) }}" class="erp-app-card h-100" style="--app-color: {{ $module['color'] }}">
                        <div class="erp-app-card-icon">
                            <x-erp.icon :name="$module['icon']" :size="28" :stroke="1.75" />
                        </div>
                        <div class="erp-app-card-body">
                            <div class="erp-app-card-title">
                                <x-erp.bilingual-label :en="$module['label']" :ur="$module['label_ur'] ?? ''" />
                            </div>
                            <div class="erp-app-card-desc">
                                <x-erp.bilingual-label :en="$module['description'] ?? ''" :ur="$module['description_ur'] ?? ''" />
                            </div>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</x-erp.layout>
