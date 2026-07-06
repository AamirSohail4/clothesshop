<?php

namespace App\Http\Requests\Inventory\Concerns;

use App\Models\Product;
use App\Services\Inventory\ProductFormManager;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

trait ValidatesProductUnits
{
    protected function validateProductUnits(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $unitId = (int) $this->input('unit_id');
            $seen = [];

            foreach ($this->input('conversions', []) as $index => $row) {
                $conversionUnitId = (int) ($row['unit_id'] ?? 0);

                if ($conversionUnitId <= 0) {
                    continue;
                }

                if ($conversionUnitId === $unitId) {
                    $validator->errors()->add(
                        "conversions.{$index}.unit_id",
                        __('inventory.conversion_unit_must_differ'),
                    );
                }

                if (in_array($conversionUnitId, $seen, true)) {
                    $validator->errors()->add(
                        "conversions.{$index}.unit_id",
                        __('inventory.conversion_unit_duplicate'),
                    );
                }

                $seen[] = $conversionUnitId;

                if ((float) ($row['units_per_stock'] ?? 0) <= 0) {
                    $validator->errors()->add(
                        "conversions.{$index}.units_per_stock",
                        __('inventory.conversion_factor_required'),
                    );
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function optionalProductFieldRules(?Product $product = null): array
    {
        $manager = app(ProductFormManager::class);
        $productId = $product?->id;

        $skuRule = $manager->requiresSkuInput()
            ? ['required', 'string', 'max:100']
            : ['nullable', 'string', 'max:100'];

        if ($productId) {
            $skuRule[] = \Illuminate\Validation\Rule::unique('products', 'sku')->ignore($productId);
        } else {
            $skuRule[] = \Illuminate\Validation\Rule::unique('products', 'sku');
        }

        $barcodeRule = ['nullable', 'string', 'max:100'];
        if ($productId) {
            $barcodeRule[] = \Illuminate\Validation\Rule::unique('products', 'barcode')->ignore($productId);
        } else {
            $barcodeRule[] = \Illuminate\Validation\Rule::unique('products', 'barcode');
        }

        $rules = [
            'sku' => $manager->showsField('sku') ? $skuRule : ['nullable', 'string', 'max:100'],
            'barcode' => $manager->showsField('barcode') ? $barcodeRule : ['nullable', 'string', 'max:100'],
            'brand' => $manager->showsField('brand') ? ['nullable', 'string', 'max:100'] : ['prohibited'],
            'color' => $manager->showsField('color') ? ['nullable', 'string', 'max:50'] : ['prohibited'],
            'size' => $manager->showsField('size') ? ['nullable', 'string', 'max:50'] : ['prohibited'],
            'image' => $manager->showsField('image') ? ['nullable', 'image', 'max:2048'] : ['prohibited'],
        ];

        return $rules;
    }

    /**
     * @return array<string, list<string>>
     */
    protected function productCategoryRules(): array
    {
        if (app(ProductFormManager::class)->optionalCategory()) {
            return [
                'product_category_id' => ['nullable', 'exists:product_categories,id'],
            ];
        }

        return [
            'product_category_id' => ['required', 'exists:product_categories,id'],
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    protected function productPricingRules(): array
    {
        if (app(ProductFormManager::class)->relaxedPricing()) {
            return [
                'purchase_price' => ['nullable', 'numeric', 'min:0'],
                'sale_price' => ['nullable', 'numeric', 'min:0'],
            ];
        }

        return [
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
        ];
    }

    protected function resolveSku(): string
    {
        $input = trim((string) $this->input('sku', ''));

        if ($input !== '') {
            return $input;
        }

        $existing = $this->route('product');
        if ($existing instanceof Product && filled($existing->sku)) {
            return (string) $existing->sku;
        }

        if (app(ProductFormManager::class)->requiresSkuInput()) {
            return $input;
        }

        return $this->generateSku();
    }

    protected function generateSku(): string
    {
        $slug = Str::upper(Str::slug(Str::limit(trim((string) $this->input('name')), 24, ''), ''));
        $base = $slug !== '' ? $slug : 'PRD';

        do {
            $sku = $base.'-'.Str::upper(Str::random(4));
        } while (Product::query()->where('sku', $sku)->exists());

        return $sku;
    }

    protected function optionalProductAttribute(string $field): ?string
    {
        $manager = app(ProductFormManager::class);

        if (! $manager->showsField($field)) {
            $existing = $this->route('product');

            return $existing instanceof Product ? $existing->{$field} : null;
        }

        if (! $this->filled($field)) {
            return null;
        }

        return trim((string) $this->input($field));
    }

    /**
     * @return array<string, mixed>
     */
    protected function normalizedProductData(): array
    {
        return [
            'product_category_id' => $this->filled('product_category_id')
                ? (int) $this->input('product_category_id')
                : null,
            'unit_id' => (int) $this->input('unit_id'),
            'sale_unit_id' => null,
            'sale_unit_factor' => 1,
            'name' => trim((string) $this->input('name')),
            'sku' => $this->resolveSku(),
            'barcode' => $this->optionalProductAttribute('barcode'),
            'brand' => $this->optionalProductAttribute('brand'),
            'color' => $this->optionalProductAttribute('color'),
            'size' => $this->optionalProductAttribute('size'),
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'purchase_price' => round((float) ($this->input('purchase_price') ?? 0), 2),
            'sale_price' => round((float) ($this->input('sale_price') ?? 0), 2),
            'sale_unit_price' => null,
            'min_stock' => round((float) ($this->input('min_stock') ?? 0), 3),
            'is_active' => in_array((string) $this->input('is_active', '1'), ['1', 'true', 'on', 'yes'], true),
        ];
    }

    /**
     * @return list<array{unit_id: int, units_per_stock: float, sale_price: float|null}>
     */
    public function conversionRows(): array
    {
        return collect($this->input('conversions', []))
            ->map(function ($row) {
                $unitId = (int) ($row['unit_id'] ?? 0);

                if ($unitId <= 0) {
                    return null;
                }

                return [
                    'unit_id' => $unitId,
                    'units_per_stock' => (float) ($row['units_per_stock'] ?? 0),
                    'sale_price' => isset($row['sale_price']) && $row['sale_price'] !== ''
                        ? round((float) $row['sale_price'], 2)
                        : null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
