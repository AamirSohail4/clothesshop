@php
    $isEdit = isset($unit);
    $action = $isEdit ? route('inventory.units.update', $unit) : route('inventory.units.store');
    $redirect = request('redirect');
@endphp

<x-erp.layout :title="bilingual_en($isEdit ? 'inventory.edit_unit' : 'inventory.add_unit')">
    <x-erp.page-header :title-key="$isEdit ? 'inventory.edit_unit' : 'inventory.add_unit'">
        <x-slot:actions>
            <a href="{{ $redirect ?: route('inventory.units.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="erp.back" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card>
        <form method="POST" action="{{ $action }}" class="p-3">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @elseif ($redirect)
                <input type="hidden" name="redirect" value="{{ $redirect }}">
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <x-erp.form-label key="inventory.unit_name" for="name" :required="true" />
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $unit->name ?? '') }}" required
                           placeholder="{{ bilingual_en('inventory.unit_name_placeholder') }}">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="inventory.unit_abbreviation" for="abbreviation" :required="true" />
                    <input type="text" name="abbreviation" id="abbreviation" class="form-control @error('abbreviation') is-invalid @enderror"
                           value="{{ old('abbreviation', $unit->abbreviation ?? '') }}" required
                           placeholder="{{ bilingual_en('inventory.unit_abbreviation_placeholder') }}"
                           maxlength="20" autocomplete="off">
                    <div class="form-text">
                        <x-erp.bilingual-label key="inventory.unit_abbreviation_help" />
                    </div>
                    @error('abbreviation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-erp-primary">
                        <i class="bi bi-check-lg me-1"></i>
                        <x-erp.bilingual-label :key="$isEdit ? 'inventory.update_unit' : 'inventory.save_unit'" />
                    </button>
                </div>
            </div>
        </form>
    </x-erp.card>
</x-erp.layout>
