<?php

use App\Services\Erp\ErpModuleManagementService;

if (! function_exists('is_module_enabled')) {
    function is_module_enabled(string $moduleKey): bool
    {
        return app(ErpModuleManagementService::class)->isEnabled($moduleKey);
    }
}

if (! function_exists('is_module_visible')) {
    function is_module_visible(string $moduleKey): bool
    {
        return is_module_enabled($moduleKey);
    }
}
