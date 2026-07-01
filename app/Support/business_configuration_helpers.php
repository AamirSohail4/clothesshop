<?php

use App\Enums\BusinessType;
use App\Models\BusinessConfiguration;
use App\Services\BusinessConfiguration\BusinessConfigurationService;
use App\Services\BusinessConfiguration\BusinessTypeProfileService;

if (! function_exists('business_configuration')) {
    function business_configuration(): BusinessConfiguration
    {
        return app(BusinessConfigurationService::class)->current();
    }
}

if (! function_exists('business_type')) {
    function business_type(): BusinessType
    {
        return app(BusinessConfigurationService::class)->businessType();
    }
}

if (! function_exists('business_type_profile')) {
    /**
     * @return array{sales_interface: string, dashboard_layout: string, product_form: string}
     */
    function business_type_profile(): array
    {
        return app(BusinessTypeProfileService::class)->profile();
    }
}

if (! function_exists('business_sales_interface')) {
    function business_sales_interface(): string
    {
        return app(BusinessTypeProfileService::class)->salesInterface();
    }
}

if (! function_exists('business_dashboard_layout')) {
    function business_dashboard_layout(): string
    {
        return app(BusinessTypeProfileService::class)->dashboardLayout();
    }
}

if (! function_exists('business_product_form')) {
    function business_product_form(): string
    {
        return app(BusinessTypeProfileService::class)->productForm();
    }
}
