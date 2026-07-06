<?php

namespace App\Services\Sales;

use App\Services\BusinessConfiguration\BusinessTypeProfileService;

class SalesInterfaceManager
{
    public function __construct(
        protected BusinessTypeProfileService $profileService,
    ) {}

    public function current(): string
    {
        return $this->profileService->salesInterface();
    }

    public function type(): string
    {
        return config("sales_interfaces.interfaces.{$this->current()}.type", 'invoice');
    }

    public function isPos(): bool
    {
        return $this->type() === 'pos';
    }

    public function labelKey(): string
    {
        return config("sales_interfaces.interfaces.{$this->current()}.label_key", 'sales_interfaces.iron_store');
    }

    public function view(string $screen): string
    {
        $interface = $this->current();
        $path = "sales.interfaces.{$interface}.{$screen}";

        if (view()->exists($path)) {
            return $path;
        }

        $fallback = config('sales_interfaces.default', 'iron_store');

        return "sales.interfaces.{$fallback}.{$screen}";
    }
}
