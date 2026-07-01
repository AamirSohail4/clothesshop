<?php

namespace App\Http\Requests\Inventory;

use App\Http\Requests\Inventory\Concerns\ValidatesProductUnits;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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

        return [
            'product_category_id' => ['required', 'exists:product_categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'conversions' => ['nullable', 'array'],
            'conversions.*.unit_id' => ['nullable', 'exists:units,id'],
            'conversions.*.units_per_stock' => ['nullable', 'numeric', 'gt:0'],
            'conversions.*.sale_price' => ['nullable', 'numeric', 'min:0'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product->id)],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->ignore($product->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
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
