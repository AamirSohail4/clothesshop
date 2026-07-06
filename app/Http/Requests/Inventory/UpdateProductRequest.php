<?php

namespace App\Http\Requests\Inventory;

use App\Http\Requests\Inventory\Concerns\ValidatesProductUnits;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    use ValidatesProductUnits;

    public function authorize(): bool
    {
        return $this->user()?->hasFullAccess() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Product $product */
        $product = $this->route('product');

        return array_merge([
            'unit_id' => ['required', 'exists:units,id'],
            'conversions' => ['nullable', 'array'],
            'conversions.*.unit_id' => ['nullable', 'exists:units,id'],
            'conversions.*.units_per_stock' => ['nullable', 'numeric', 'gt:0'],
            'conversions.*.sale_price' => ['nullable', 'numeric', 'min:0'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ], $this->productCategoryRules(), $this->productPricingRules(), $this->optionalProductFieldRules($product));
    }

    public function withValidator($validator): void
    {
        $this->validateProductUnits($validator);
    }

    /**
     * @return array<string, mixed>
     */
    public function productData(): array
    {
        return $this->normalizedProductData();
    }
}
