@php
    $enabledKeys = old(
        'modules',
        collect($modules)->where('is_enabled', true)->pluck('key')->all()
    );
@endphp

<x-erp.layout :title="bilingual_en('module_management.title')">
    <x-erp.page-header title-key="module_management.title" subtitle-key="module_management.subtitle">
        <x-slot:actions>
            <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="settings.back_to_settings" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card>
        <form method="POST" action="{{ route('settings.module-management.update') }}" class="p-3">
            @csrf
            @method('PUT')

            <p class="text-muted small mb-4">
                <x-erp.bilingual-label key="module_management.help" />
            </p>

            <div class="row g-3">
                @foreach ($modules as $module)
                    <div class="col-md-6">
                        <div class="border rounded p-3 h-100 d-flex align-items-start gap-3">
                            <div class="form-check form-switch mb-0">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    name="modules[]"
                                    id="module-{{ $module['key'] }}"
                                    value="{{ $module['key'] }}"
                                    @checked(in_array($module['key'], $enabledKeys, true))
                                >
                            </div>
                            <label for="module-{{ $module['key'] }}" class="flex-grow-1 mb-0">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded"
                                          style="width: 2rem; height: 2rem; background: color-mix(in srgb, {{ $module['color'] ?? 'var(--erp-primary)' }} 15%, white); color: {{ $module['color'] ?? 'var(--erp-primary)' }};">
                                        <x-erp.icon :name="$module['icon']" :size="18" />
                                    </span>
                                    <span class="fw-semibold">
                                        <x-erp.bilingual-label :en="$module['label']" :ur="$module['label_ur'] ?? ''" />
                                    </span>
                                </div>
                                <p class="text-muted small mb-0">
                                    <x-erp.bilingual-label :en="$module['description'] ?? ''" :ur="$module['description_ur'] ?? ''" />
                                </p>
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="mt-4">
                <button type="submit" class="btn btn-erp-primary">
                    <i class="bi bi-check2 me-1"></i>
                    <x-erp.bilingual-label key="module_management.save" />
                </button>
                <a href="{{ route('settings.index') }}" class="btn btn-outline-secondary">
                    <x-erp.bilingual-label key="erp.cancel" />
                </a>
            </div>
        </form>
    </x-erp.card>
</x-erp.layout>
