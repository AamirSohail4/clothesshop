@if (product_form_shows('sku'))
    <div class="col-md-3">
        <x-erp.form-label key="inventory.sku" for="sku" :required="! product_form_auto_sku()" />
        <input type="text" name="sku" id="sku" class="form-control @error('sku') is-invalid @enderror"
               value="{{ old('sku', $product->sku ?? '') }}" @if (! product_form_auto_sku()) required @endif>
        @if (product_form_auto_sku())
            <div class="form-text">
                <x-erp.bilingual-label key="inventory.sku_help_cloth_shop" />
            </div>
        @endif
        @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endif

@if (product_form_shows('barcode'))
    <div class="col-md-3">
        <x-erp.form-label key="inventory.barcode" for="barcode" />
        <input type="text" name="barcode" id="barcode" class="form-control @error('barcode') is-invalid @enderror"
               value="{{ old('barcode', $product->barcode ?? '') }}">
        @if (product_form_shows('barcode'))
            <div class="form-text">
                <x-erp.bilingual-label key="inventory.barcode_help_cloth_shop" />
            </div>
        @endif
        @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endif

@if (product_form_shows('brand'))
    <div class="col-md-4">
        <x-erp.form-label key="inventory.brand" for="brand" />
        <input type="text" name="brand" id="brand" class="form-control @error('brand') is-invalid @enderror"
               value="{{ old('brand', $product->brand ?? '') }}">
        @error('brand')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endif

@if (product_form_shows('color'))
    <div class="col-md-4">
        <x-erp.form-label key="inventory.color" for="color" />
        <input type="text" name="color" id="color" class="form-control @error('color') is-invalid @enderror"
               value="{{ old('color', $product->color ?? '') }}">
        @error('color')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endif

@if (product_form_shows('size'))
    <div class="col-md-4">
        <x-erp.form-label key="inventory.size" for="size" />
        <input type="text" name="size" id="size" class="form-control @error('size') is-invalid @enderror"
               value="{{ old('size', $product->size ?? '') }}">
        @error('size')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endif

@if (product_form_shows('image'))
    <div class="col-md-6">
        <x-erp.form-label key="inventory.product_image" for="image" />
        <input type="file" name="image" id="image" class="form-control @error('image') is-invalid @enderror"
               accept="image/jpeg,image/png,image/webp,image/gif">
        <div class="form-text">
            <x-erp.bilingual-label key="inventory.product_image_help" />
        </div>
        @if (isset($product) && $product->imageUrl())
            <div class="mt-2">
                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="img-thumbnail" style="max-height: 120px;">
            </div>
        @endif
        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
@endif
