<x-erp.layout :title="bilingual_en('settings.settings')">
    <x-erp.page-header title-key="settings.settings" subtitle-key="settings.subtitle" />

    <x-erp.alerts />

    <div class="row g-3">
        @if ($canManageUsers)
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('settings.users.index') }}" class="text-decoration-none">
                    <x-erp.card class="h-100 erp-settings-tile">
                        <div class="p-4">
                            <div class="d-flex align-items-start gap-3">
                                <span class="erp-settings-tile__icon">
                                    <i class="bi bi-people"></i>
                                </span>
                                <div>
                                    <h5 class="fw-semibold mb-1">
                                        <x-erp.bilingual-label key="settings.users_title" />
                                    </h5>
                                    <p class="text-muted small mb-0">
                                        <x-erp.bilingual-label key="settings.users_desc" />
                                    </p>
                                </div>
                            </div>
                        </div>
                    </x-erp.card>
                </a>
            </div>
        @endif

        @if ($canManageUsers)
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('settings.opening-setup.index') }}" class="text-decoration-none">
                    <x-erp.card class="h-100 erp-settings-tile">
                        <div class="p-4">
                            <div class="d-flex align-items-start gap-3">
                                <span class="erp-settings-tile__icon">
                                    <i class="bi bi-clipboard-check"></i>
                                </span>
                                <div>
                                    <h5 class="fw-semibold mb-1">
                                        <x-erp.bilingual-label key="opening_setup.settings_tile_title" />
                                    </h5>
                                    <p class="text-muted small mb-0">
                                        <x-erp.bilingual-label key="opening_setup.settings_tile_desc" />
                                    </p>
                                </div>
                            </div>
                        </div>
                    </x-erp.card>
                </a>
            </div>
        @endif

        @if ($canManageUsers)
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('settings.module-management.edit') }}" class="text-decoration-none">
                    <x-erp.card class="h-100 erp-settings-tile">
                        <div class="p-4">
                            <div class="d-flex align-items-start gap-3">
                                <span class="erp-settings-tile__icon">
                                    <i class="bi bi-toggle2-on"></i>
                                </span>
                                <div>
                                    <h5 class="fw-semibold mb-1">
                                        <x-erp.bilingual-label key="module_management.settings_tile_title" />
                                    </h5>
                                    <p class="text-muted small mb-0">
                                        <x-erp.bilingual-label key="module_management.settings_tile_desc" />
                                    </p>
                                </div>
                            </div>
                        </div>
                    </x-erp.card>
                </a>
            </div>
        @endif

        @if ($canManageUsers)
            <div class="col-md-6 col-lg-4">
                <a href="{{ route('settings.business-configuration.edit') }}" class="text-decoration-none">
                    <x-erp.card class="h-100 erp-settings-tile">
                        <div class="p-4">
                            <div class="d-flex align-items-start gap-3">
                                <span class="erp-settings-tile__icon">
                                    <i class="bi bi-building"></i>
                                </span>
                                <div>
                                    <h5 class="fw-semibold mb-1">
                                        <x-erp.bilingual-label key="business_configuration.settings_tile_title" />
                                    </h5>
                                    <p class="text-muted small mb-0">
                                        <x-erp.bilingual-label key="business_configuration.settings_tile_desc" />
                                    </p>
                                </div>
                            </div>
                        </div>
                    </x-erp.card>
                </a>
            </div>
        @endif
    </div>

    <x-erp.card class="mt-4">
        <div class="p-4">
            <h6 class="fw-semibold mb-2">
                <x-erp.bilingual-label key="settings.roles_help_title" />
            </h6>
            <ul class="small text-muted mb-0 ps-3">
                <li class="mb-1"><x-erp.bilingual-label key="settings.role_admin_help" inline /></li>
                <li><x-erp.bilingual-label key="settings.role_manager_help" inline /></li>
            </ul>
        </div>
    </x-erp.card>
</x-erp.layout>
