@php
    $isEdit = isset($supplier);
    $action = $isEdit ? route('suppliers.update', $supplier) : route('suppliers.store');
@endphp

<x-erp.layout :title="bilingual_en($isEdit ? 'suppliers.edit' : 'suppliers.create')">
    <x-erp.page-header :title-key="$isEdit ? 'suppliers.edit' : 'suppliers.create'">
        <x-slot:actions>
            <a href="{{ route('suppliers.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="erp.back" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>
    <x-erp.alerts />
    <x-erp.card>
        <form method="POST" action="{{ $action }}" class="p-3">
            @csrf
            @if ($isEdit) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <x-erp.form-label key="erp.name" for="name" :required="true" />
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $supplier->name ?? '') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6">
                    <x-erp.form-label key="suppliers.company_name" for="company_name" />
                    <input type="text" name="company_name" id="company_name" class="form-control"
                           value="{{ old('company_name', $supplier->company_name ?? '') }}">
                </div>
                <div class="col-md-6">
                    <x-erp.form-label key="erp.phone" for="phone" />
                    <input type="text" name="phone" id="phone" class="form-control"
                           value="{{ old('phone', $supplier->phone ?? '') }}">
                </div>
                <div class="col-md-6">
                    <x-erp.form-label key="erp.status" for="status" />
                    <select name="status" id="status" class="form-select">
                        <option value="active" @selected(old('status', $supplier->status ?? 'active') === 'active')>{{ bilingual_en('suppliers.active') }}</option>
                        <option value="inactive" @selected(old('status', $supplier->status ?? '') === 'inactive')>{{ bilingual_en('suppliers.inactive') }}</option>
                    </select>
                </div>
                <div class="col-12">
                    <x-erp.form-label key="erp.address" for="address" />
                    <textarea name="address" id="address" class="form-control" rows="2">{{ old('address', $supplier->address ?? '') }}</textarea>
                </div>
                @if (! $isEdit)
                    <div class="col-md-6">
                        <x-erp.form-label key="suppliers.opening_balance" for="opening_balance" />
                        <input type="number" name="opening_balance" id="opening_balance" class="form-control" min="0" step="0.01"
                               value="{{ old('opening_balance', 0) }}">
                    </div>
                @endif
                <div class="col-12">
                    <x-erp.form-label key="erp.notes" for="notes" />
                    <textarea name="notes" id="notes" class="form-control" rows="2">{{ old('notes', $supplier->notes ?? '') }}</textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-erp-primary">
                        <i class="bi bi-check2 me-1"></i>
                        @if ($isEdit)
                            <x-erp.bilingual-label key="suppliers.update_supplier" />
                        @else
                            <x-erp.bilingual-label key="suppliers.save" />
                        @endif
                    </button>
                </div>
            </div>
        </form>
    </x-erp.card>
</x-erp.layout>
