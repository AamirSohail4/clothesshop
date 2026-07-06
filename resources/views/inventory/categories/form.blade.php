@php
    $isEdit = isset($category);
    $action = $isEdit ? route('inventory.categories.update', $category) : route('inventory.categories.store');
    $redirect = request('redirect');
@endphp

<x-erp.layout :title="bilingual_en($isEdit ? 'inventory.edit_category' : 'inventory.add_category')">
    <x-erp.page-header :title-key="$isEdit ? 'inventory.edit_category' : 'inventory.add_category'">
        <x-slot:actions>
            <a href="{{ $redirect ?: route('inventory.categories.index') }}" class="btn btn-outline-secondary btn-sm">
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
                    <x-erp.form-label key="inventory.parent_category" for="parent_id" />
                    <select name="parent_id" id="parent_id" class="form-select @error('parent_id') is-invalid @enderror">
                        <option value="">{{ bilingual_en('inventory.top_level_category') }}</option>
                        @foreach ($parentCategories ?? [] as $parent)
                            @if (! isset($category) || $parent->id !== $category->id)
                                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category->parent_id ?? '') === (string) $parent->id)>
                                    {{ $parent->name }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                    <div class="form-text">
                        <x-erp.bilingual-label key="inventory.parent_category_help" />
                    </div>
                    @error('parent_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="inventory.category_name" for="name" :required="true" />
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $category->name ?? '') }}" required
                           placeholder="{{ bilingual_en('inventory.category_name_placeholder') }}">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="erp.status" for="is_active" />
                    <select name="is_active" id="is_active" class="form-select">
                        <option value="1" @selected((string) old('is_active', isset($category) ? (int) $category->is_active : 1) === '1')>{{ bilingual_en('inventory.active') }}</option>
                        <option value="0" @selected((string) old('is_active', isset($category) ? (int) $category->is_active : 1) === '0')>{{ bilingual_en('inventory.inactive') }}</option>
                    </select>
                </div>

                <div class="col-12">
                    <x-erp.form-label key="erp.description" for="description" />
                    <textarea name="description" id="description" rows="2" class="form-control @error('description') is-invalid @enderror">{{ old('description', $category->description ?? '') }}</textarea>
                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-erp-primary">
                        <i class="bi bi-check-lg me-1"></i>
                        <x-erp.bilingual-label :key="$isEdit ? 'inventory.update_category' : 'inventory.save_category'" />
                    </button>
                </div>
            </div>
        </form>
    </x-erp.card>
</x-erp.layout>
