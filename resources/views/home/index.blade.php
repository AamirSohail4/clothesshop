@php
    $formatMoney = fn ($a) => 'Rs '.number_format((float) $a, 0);
@endphp

<x-erp.layout :title="bilingual_en('erp.home')" :home="true">
    <div class="erp-home">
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
            <p class="text-muted mb-1">{{ config('erp.brand') }}</p>
            <p class="text-muted mb-0 small">
                <x-erp.bilingual-label key="home.select_app" />
            </p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-4">
                <x-erp.stat-card
                    label-key="home.today_sales"
                    :value="$formatMoney($quickStats['today_sales'])"
                    icon="bi-cash-stack"
                    variant="success"
                />
            </div>
            <div class="col-sm-4">
                <x-erp.stat-card
                    label-key="home.this_month"
                    :value="$formatMoney($quickStats['monthly_sales'])"
                    icon="bi-calendar3"
                    variant="primary"
                />
            </div>
            <div class="col-sm-4">
                <x-erp.stat-card
                    label-key="home.net_profit_mtd"
                    :value="$formatMoney($quickStats['net_profit'])"
                    icon="bi-graph-up-arrow"
                    :variant="$quickStats['net_profit'] >= 0 ? 'success' : 'danger'"
                />
            </div>
        </div>

        <h2 class="erp-home-section-title mb-3">
            <x-erp.bilingual-label key="home.apps" />
        </h2>

        <div class="erp-apps-grid">
            @foreach ($modules as $key => $module)
                <a href="{{ route($module['route']) }}" class="erp-app-card" style="--app-color: {{ $module['color'] }}">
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
            @endforeach
        </div>
    </div>
</x-erp.layout>
