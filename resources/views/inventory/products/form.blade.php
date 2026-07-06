@php
    $isEdit = isset($product);
    $action = $isEdit ? route('inventory.products.update', $product) : route('inventory.products.store');

    $conversionRows = old('conversions');
    if ($conversionRows === null) {
        if ($isEdit && $product->unitConversions->isNotEmpty()) {
            $conversionRows = $product->unitConversions->map(fn ($row) => [
                'unit_id' => $row->unit_id,
                'units_per_stock' => $row->units_per_stock,
                'sale_price' => $row->sale_price,
            ])->values()->all();
        } elseif ($isEdit && $product->sale_unit_id && (int) $product->sale_unit_id !== (int) $product->unit_id) {
            $conversionRows = [[
                'unit_id' => $product->sale_unit_id,
                'units_per_stock' => $product->sale_unit_factor,
                'sale_price' => $product->sale_unit_price,
            ]];
        } else {
            $conversionRows = [];
        }
    }
@endphp

<x-erp.layout :title="bilingual_en($isEdit ? 'inventory.edit_product' : 'inventory.add_product')">
    <x-erp.page-header :title-key="$isEdit ? 'inventory.edit_product' : 'inventory.add_product'">
        <x-slot:actions>
            <a href="{{ route('inventory.index') }}" class="btn btn-outline-secondary btn-sm">
                <x-erp.bilingual-label key="inventory.back_to_overview" />
            </a>
        </x-slot:actions>
    </x-erp.page-header>

    <x-erp.alerts />

    <x-erp.card>
        <form method="POST" action="{{ $action }}" class="p-3" id="product-form" enctype="multipart/form-data">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="row g-3">
                <div class="col-md-6">
                    <x-erp.form-label key="erp.name" for="name" :required="true" />
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $product->name ?? '') }}" required>
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                @include('inventory.products.partials.optional-fields')

                <div class="col-md-6">
                    <x-erp.form-label key="inventory.category" for="product_category_id" :required="! product_form_optional_category()" />
                    <select name="product_category_id" id="product_category_id" class="form-select @error('product_category_id') is-invalid @enderror" @if (! product_form_optional_category()) required @endif>
                        <option value="">{{ product_form_optional_category() ? bilingual_en('inventory.no_category') : bilingual_en('inventory.select_category') }}</option>
                        @foreach ($categoryTree as $parent)
                            @if ($parent->children->isEmpty())
                                <option value="{{ $parent->id }}" @selected((string) old('product_category_id', $product->product_category_id ?? '') === (string) $parent->id)>
                                    {{ $parent->name }}
                                </option>
                            @else
                                <optgroup label="{{ $parent->name }}">
                                    @foreach ($parent->children as $child)
                                        <option value="{{ $child->id }}" @selected((string) old('product_category_id', $product->product_category_id ?? '') === (string) $child->id)>
                                            {{ $child->name }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endif
                        @endforeach
                    </select>
                    <div class="form-text">
                        @if (product_form_optional_category())
                            <x-erp.bilingual-label key="inventory.category_help_cloth_shop" />
                            <br>
                        @endif
                        <a href="{{ route('inventory.categories.index') }}" class="text-decoration-none">
                            <i class="bi bi-tags"></i>
                            <x-erp.bilingual-label key="inventory.manage_categories" />
                        </a>
                        <a href="{{ route('inventory.categories.create', ['redirect' => url()->current()]) }}" class="text-decoration-none ms-2">
                            <i class="bi bi-plus-circle"></i>
                            <x-erp.bilingual-label key="inventory.add_category" />
                        </a>
                    </div>
                    @error('product_category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-6">
                    <x-erp.form-label key="erp.status" for="is_active" />
                    <select name="is_active" id="is_active" class="form-select">
                        <option value="1" @selected((string) old('is_active', isset($product) ? (int) $product->is_active : 1) === '1')>{{ bilingual_en('inventory.active') }}</option>
                        <option value="0" @selected((string) old('is_active', isset($product) ? (int) $product->is_active : 1) === '0')>{{ bilingual_en('inventory.inactive') }}</option>
                    </select>
                </div>

                <div class="col-12">
                    <x-erp.form-label key="erp.description" for="description" />
                    <textarea name="description" id="description" rows="2" class="form-control">{{ old('description', $product->description ?? '') }}</textarea>
                </div>

                <div class="col-12">
                    <hr class="my-1">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h3 class="h6 text-muted mb-0">
                                <x-erp.bilingual-label key="inventory.unit_settings" />
                            </h3>
                            <p class="small text-muted mb-0">
                                <x-erp.bilingual-label key="inventory.unit_settings_help" />
                            </p>
                        </div>
                        <a href="{{ route('inventory.units.index') }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-rulers me-1"></i>
                            <x-erp.bilingual-label key="inventory.manage_units" />
                        </a>
                    </div>
                </div>

                @if ($units->isEmpty())
                    <div class="col-12">
                        <div class="alert alert-warning mb-0">
                            <x-erp.bilingual-label key="inventory.no_units_for_product" />
                            <a href="{{ route('inventory.units.create', ['redirect' => url()->current()]) }}" class="alert-link ms-1">
                                <x-erp.bilingual-label key="inventory.add_unit_first" />
                            </a>
                        </div>
                    </div>
                @endif

                <div class="col-md-4">
                    <x-erp.form-label key="inventory.stock_unit" for="unit_id" :required="true" />
                    <select name="unit_id" id="unit_id" class="form-select @error('unit_id') is-invalid @enderror" required @disabled($units->isEmpty())>
                        @if ($units->isEmpty())
                            <option value="">{{ bilingual_en('inventory.no_units') }}</option>
                        @endif
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected((string) old('unit_id', $product->unit_id ?? '') === (string) $unit->id)>
                                {{ $unit->name }} ({{ $unit->abbreviation }})
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">
                        <x-erp.bilingual-label key="inventory.stock_unit_help" />
                        <a href="{{ route('inventory.units.create', ['redirect' => url()->current()]) }}" class="text-decoration-none ms-1">
                            <i class="bi bi-plus-circle"></i>
                            <x-erp.bilingual-label key="inventory.add_unit" />
                        </a>
                    </div>
                    @error('unit_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                @php
                    $priceRequired = ! product_form_relaxed_pricing();
                @endphp

                <div class="col-md-4">
                    <x-erp.form-label key="inventory.purchase_price_stock" for="purchase_price" :required="$priceRequired" />
                    <input type="number" name="purchase_price" id="purchase_price" class="form-control @error('purchase_price') is-invalid @enderror"
                           min="0" step="0.01" value="{{ old('purchase_price', $product->purchase_price ?? '') }}" @if ($priceRequired) required @endif>
                    @error('purchase_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-md-4">
                    <x-erp.form-label key="inventory.sale_price_stock" for="sale_price" :required="$priceRequired" />
                    <input type="number" name="sale_price" id="sale_price" class="form-control @error('sale_price') is-invalid @enderror"
                           min="0" step="0.01" value="{{ old('sale_price', $product->sale_price ?? '') }}" @if ($priceRequired) required @endif>
                    @if (product_form_relaxed_pricing())
                        <div class="form-text">
                            <x-erp.bilingual-label key="inventory.sale_price_help_cloth_shop" />
                        </div>
                    @endif
                    @error('sale_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <div class="border rounded p-3 bg-light-subtle">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <div>
                                <h4 class="h6 mb-0">
                                    <x-erp.bilingual-label key="inventory.other_units_optional" />
                                </h4>
                                <p class="small text-muted mb-0">
                                    <x-erp.bilingual-label key="inventory.other_units_help" />
                                </p>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="add-conversion-row">
                                <i class="bi bi-plus-lg me-1"></i>
                                <x-erp.bilingual-label key="inventory.add_conversion_unit" />
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0" id="conversion-rows-table">
                                <thead>
                                    <tr>
                                        <th><x-erp.bilingual-label key="inventory.unit" /></th>
                                        <th class="text-end"><x-erp.bilingual-label key="inventory.units_per_stock" /></th>
                                        <th class="text-end"><x-erp.bilingual-label key="inventory.sale_price_optional" /></th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="conversion-rows-body">
                                    @foreach ($conversionRows as $index => $row)
                                        <tr class="conversion-row">
                                            <td>
                                                <select name="conversions[{{ $index }}][unit_id]" class="form-select form-select-sm">
                                                    <option value="">{{ bilingual_en('inventory.select_unit') }}</option>
                                                    @foreach ($units as $unit)
                                                        <option value="{{ $unit->id }}" @selected((string) ($row['unit_id'] ?? '') === (string) $unit->id)>
                                                            {{ $unit->name }} ({{ $unit->abbreviation }})
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input type="number" name="conversions[{{ $index }}][units_per_stock]" class="form-control form-control-sm text-end"
                                                       min="0.0001" step="0.0001" value="{{ $row['units_per_stock'] ?? '' }}" placeholder="12">
                                            </td>
                                            <td>
                                                <input type="number" name="conversions[{{ $index }}][sale_price]" class="form-control form-control-sm text-end"
                                                       min="0" step="0.01" value="{{ $row['sale_price'] ?? '' }}" placeholder="{{ bilingual_en('inventory.auto_from_stock_price') }}">
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-danger conversion-remove">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <x-erp.form-label key="inventory.min_level" for="min_stock" />
                    <input type="number" name="min_stock" id="min_stock" class="form-control @error('min_stock') is-invalid @enderror"
                           min="0" step="0.001" value="{{ old('min_stock', $product->min_stock ?? 0) }}">
                    <div class="form-text">
                        <x-erp.bilingual-label key="inventory.min_stock_stock_unit" />
                    </div>
                    @error('min_stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-erp-primary" @disabled($units->isEmpty())>
                        <i class="bi bi-check-lg me-1"></i>
                        <x-erp.bilingual-label :key="$isEdit ? 'inventory.update_product' : 'inventory.save_product'" />
                    </button>
                </div>
            </div>
        </form>

        @if ($isEdit && ! $product->isInUse())
            <form method="POST" action="{{ route('inventory.products.destroy', $product) }}" class="px-3 pb-3"
                  onsubmit="return confirm(@json(bilingual_en('inventory.confirm_delete_product')));">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-outline-danger">
                    <i class="bi bi-trash me-1"></i>
                    <x-erp.bilingual-label key="inventory.delete_product" />
                </button>
            </form>
        @endif
    </x-erp.card>

    @push('scripts')
        <template id="conversion-row-template">
            <tr class="conversion-row">
                <td>
                    <select name="conversions[__INDEX__][unit_id]" class="form-select form-select-sm conversion-unit-select">
                        <option value="">{{ bilingual_en('inventory.select_unit') }}</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->abbreviation }})</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="number" name="conversions[__INDEX__][units_per_stock]" class="form-control form-control-sm text-end"
                           min="0.0001" step="0.0001" placeholder="12">
                </td>
                <td>
                    <input type="number" name="conversions[__INDEX__][sale_price]" class="form-control form-control-sm text-end"
                           min="0" step="0.01" placeholder="{{ bilingual_en('inventory.auto_from_stock_price') }}">
                </td>
                <td class="text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger conversion-remove">
                        <i class="bi bi-trash"></i>
                    </button>
                </td>
            </tr>
        </template>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const body = document.getElementById('conversion-rows-body');
                const template = document.getElementById('conversion-row-template');
                const addBtn = document.getElementById('add-conversion-row');
                let nextIndex = body?.querySelectorAll('.conversion-row').length || 0;

                const reindexRows = () => {
                    body.querySelectorAll('.conversion-row').forEach((row, index) => {
                        row.querySelectorAll('[name^="conversions["]').forEach((input) => {
                            input.name = input.name.replace(/conversions\[\d+]/, `conversions[${index}]`);
                        });
                    });
                    nextIndex = body.querySelectorAll('.conversion-row').length;
                };

                addBtn?.addEventListener('click', () => {
                    if (! template || ! body) return;
                    const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex));
                    body.insertAdjacentHTML('beforeend', html);
                    nextIndex += 1;
                });

                body?.addEventListener('click', (event) => {
                    const button = event.target.closest('.conversion-remove');
                    if (! button) return;
                    button.closest('.conversion-row')?.remove();
                    reindexRows();
                });
            });
        </script>
    @endpush
</x-erp.layout>
