@props([
    'module' => null,
    'menu' => [],
])

<aside id="erp-sidebar" class="erp-sidebar erp-sidebar--module">
    <div class="erp-sidebar-head">
        <a href="{{ route('home') }}" class="erp-sidebar-brand" title="{{ config('company.name') }}">
            <x-erp.logo class="erp-logo--sidebar" height="40" />
        </a>
        <a href="{{ route('home') }}" class="erp-sidebar-apps" title="{{ bilingual_en('erp.all_apps') }}">
            <x-erp.icon name="layout-grid" :size="20" />
            <span>
                <x-erp.bilingual-label key="erp.apps" />
            </span>
        </a>
    </div>

    @if ($module)
        <div class="erp-sidebar-module">
            <span class="erp-sidebar-module-dot" style="background: {{ $module['color'] ?? 'var(--erp-primary)' }}"></span>
            <span class="erp-sidebar-module-name">
                <x-erp.bilingual-label :en="$module['label']" :ur="$module['label_ur'] ?? ''" />
            </span>
        </div>
    @endif

    <nav class="erp-sidebar-nav erp-sidebar-nav--flat">
        @foreach ($menu as $item)
            @php $isActive = request()->routeIs($item['route']); @endphp
            <a href="{{ route($item['route']) }}" class="erp-nav-link {{ $isActive ? 'active' : '' }}">
                <x-erp.icon :name="$item['icon']" :size="18" class="erp-nav-link-icon" />
                <span>
                    <x-erp.bilingual-label :en="$item['label']" :ur="$item['label_ur'] ?? ''" />
                </span>
                @if (! empty($item['badge']))
                    <span class="badge-soon">{{ $item['badge'] }}</span>
                @endif
            </a>
        @endforeach
    </nav>
</aside>
