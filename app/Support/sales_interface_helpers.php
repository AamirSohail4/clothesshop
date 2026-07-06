<?php

use App\Services\Sales\SalesInterfaceManager;

if (! function_exists('sales_interface_view')) {
    function sales_interface_view(string $screen): string
    {
        return app(SalesInterfaceManager::class)->view($screen);
    }
}

if (! function_exists('sales_interface')) {
    function sales_interface(): string
    {
        return app(SalesInterfaceManager::class)->current();
    }
}

if (! function_exists('sales_interface_is_pos')) {
    function sales_interface_is_pos(): bool
    {
        return app(SalesInterfaceManager::class)->isPos();
    }
}
