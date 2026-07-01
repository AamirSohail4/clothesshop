@props([
    'title' => 'Home',
    'module' => null,
    'home' => false,
])

<header class="erp-topbar">
    <div class="d-flex align-items-center gap-3">
        @unless ($home)
            <button type="button" id="erp-sidebar-toggle" class="btn btn-sm btn-erp-ghost d-lg-none" aria-label="Toggle menu">
                <x-erp.icon name="menu" :size="20" />
            </button>
        @endunless

        <a href="{{ route('home') }}" class="erp-topbar-apps d-none d-md-inline-flex" title="All Apps">
            <x-erp.icon name="layout-grid" :size="20" />
        </a>

        <div class="erp-topbar-divider d-none d-md-block"></div>

        <div>
            @if ($module && ! $home)
                <div class="text-muted erp-topbar-module">
                    <x-erp.bilingual-label :en="$module['label']" :ur="$module['label_ur'] ?? ''" />
                </div>
            @endif
            <strong class="erp-topbar-title">{{ $title }}</strong>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2">
        <button type="button" id="erp-theme-toggle" class="btn btn-sm btn-erp-ghost" aria-label="Toggle dark mode">
            <x-erp.icon name="moon" :size="18" id="erp-theme-icon" />
        </button>
        <div class="dropdown">
            <button class="btn btn-sm btn-erp-ghost dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                <span class="erp-user-avatar">{{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}</span>
                <span class="d-none d-sm-inline">{{ auth()->user()->name ?? 'User' }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2">
                            <x-erp.icon name="log-out" :size="16" />
                            <x-erp.bilingual-label key="erp.logout" />
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</header>
