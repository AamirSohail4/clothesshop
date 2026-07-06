<?php

namespace App\Services\Inventory;

use App\Services\BusinessConfiguration\BusinessTypeProfileService;

class ProductFormManager
{
    public function __construct(
        protected BusinessTypeProfileService $profileService,
    ) {}

    public function current(): string
    {
        return $this->profileService->productForm();
    }

    /**
     * @return list<string>
     */
    public function visibleOptionalFields(): array
    {
        $form = $this->current();

        return config("product_forms.optional_fields.{$form}")
            ?? config('product_forms.optional_fields.'.config('product_forms.default', 'iron_store'), []);
    }

    public function showsField(string $field): bool
    {
        return in_array($field, $this->visibleOptionalFields(), true);
    }

    public function requiresSkuInput(): bool
    {
        return $this->showsField('sku') && ! $this->autoGeneratesSkuWhenEmpty();
    }

    /**
     * When true, purchase/sale price are optional (default 0). Customer discounts apply at POS.
     */
    public function relaxedPricing(): bool
    {
        return $this->current() === 'cloth_shop';
    }

    public function optionalCategory(): bool
    {
        return $this->current() === 'cloth_shop';
    }

    /**
     * Cloth shop: leave SKU blank and the system generates one. Bakery still requires manual SKU.
     */
    public function autoGeneratesSkuWhenEmpty(): bool
    {
        return $this->current() === 'cloth_shop';
    }
}
