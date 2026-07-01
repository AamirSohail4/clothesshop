<?php

namespace App\Services\BusinessConfiguration;

use App\Enums\BusinessType;

class BusinessTypeProfileService
{
    public function __construct(
        protected BusinessConfigurationService $configurationService,
    ) {}

    /**
     * @return array{sales_interface: string, dashboard_layout: string, product_form: string}
     */
    public function profile(): array
    {
        $type = $this->configurationService->businessType()->value;
        $profiles = config('business_configuration.business_type_profiles', []);

        return $profiles[$type] ?? $profiles[BusinessType::IronStore->value] ?? [
            'sales_interface' => BusinessType::IronStore->value,
            'dashboard_layout' => BusinessType::IronStore->value,
            'product_form' => BusinessType::IronStore->value,
        ];
    }

    public function salesInterface(): string
    {
        return $this->profile()['sales_interface'];
    }

    public function dashboardLayout(): string
    {
        return $this->profile()['dashboard_layout'];
    }

    public function productForm(): string
    {
        return $this->profile()['product_form'];
    }
}
