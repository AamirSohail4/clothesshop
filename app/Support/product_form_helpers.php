<?php

use App\Services\Inventory\ProductFormManager;

if (! function_exists('product_form')) {
    function product_form(): string
    {
        return app(ProductFormManager::class)->current();
    }
}

if (! function_exists('product_form_shows')) {
    function product_form_shows(string $field): bool
    {
        return app(ProductFormManager::class)->showsField($field);
    }
}

if (! function_exists('product_form_relaxed_pricing')) {
    function product_form_relaxed_pricing(): bool
    {
        return app(ProductFormManager::class)->relaxedPricing();
    }
}

if (! function_exists('product_form_optional_category')) {
    function product_form_optional_category(): bool
    {
        return app(ProductFormManager::class)->optionalCategory();
    }
}

if (! function_exists('product_form_auto_sku')) {
    function product_form_auto_sku(): bool
    {
        return app(ProductFormManager::class)->autoGeneratesSkuWhenEmpty();
    }
}
