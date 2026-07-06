<?php

return [
    'brand' => env('APP_NAME', 'Iron Store'),
    'primary_color' => '#714B67',

    'offline' => [
        'enabled' => env('ERP_OFFLINE_ENABLED', true),
    ],

    'bilingual' => [
        'enabled' => true,
        'show_urdu' => true,
        'style' => 'stacked',
    ],

    /*
    |--------------------------------------------------------------------------
    | App launcher modules (Odoo-style home grid)
    |--------------------------------------------------------------------------
    */
    'modules' => [
        'sales' => [
            'label_key' => 'menu.sales',
            'description_key' => 'menu.sales_desc',
            'icon' => 'shopping-cart',
            'color' => '#714B67',
            'route' => 'sales.dashboard',
            'route_patterns' => ['sales.*'],
        ],
        'purchases' => [
            'label_key' => 'menu.purchases',
            'description_key' => 'menu.purchases_desc',
            'icon' => 'shopping-bag',
            'color' => '#2563eb',
            'route' => 'purchases.dashboard',
            'route_patterns' => ['purchases.*'],
        ],
        'inventory' => [
            'label_key' => 'menu.inventory',
            'description_key' => 'menu.inventory_desc',
            'icon' => 'package',
            'color' => '#ea580c',
            'route' => 'inventory.index',
            'route_patterns' => ['inventory.*', 'stock.*'],
        ],
        'accounts' => [
            'label_key' => 'menu.accounts',
            'description_key' => 'menu.accounts_desc',
            'icon' => 'landmark',
            'color' => '#059669',
            'route' => 'accounts.dashboard',
            'route_patterns' => ['accounts.*', 'ledger.*', 'trial-balance.*', 'supplier-ledger.*'],
        ],
        'reports' => [
            'label_key' => 'menu.reports',
            'description_key' => 'menu.reports_desc',
            'icon' => 'bar-chart-3',
            'color' => '#4f46e5',
            'route' => 'reports.index',
            'route_patterns' => ['reports.*'],
        ],
        'expenses' => [
            'label_key' => 'menu.expenses',
            'description_key' => 'menu.expenses_desc',
            'icon' => 'receipt',
            'color' => '#dc2626',
            'route' => 'expenses.index',
            'route_patterns' => ['expenses.*'],
        ],
        'customers' => [
            'label_key' => 'menu.customers',
            'description_key' => 'menu.customers_desc',
            'icon' => 'users',
            'color' => '#0d9488',
            'route' => 'customers.index',
            'route_patterns' => ['customers.*'],
        ],
        'suppliers' => [
            'label_key' => 'menu.suppliers',
            'description_key' => 'menu.suppliers_desc',
            'icon' => 'building-2',
            'color' => '#d97706',
            'route' => 'suppliers.index',
            'route_patterns' => ['suppliers.*'],
        ],
        'settings' => [
            'label_key' => 'menu.settings',
            'description_key' => 'menu.settings_desc',
            'icon' => 'settings',
            'color' => '#64748b',
            'route' => 'settings.index',
            'route_patterns' => ['settings.*'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Module sidebars (flat menus per module)
    |--------------------------------------------------------------------------
    */
    'menus' => [
        'sales' => [
            ['label_key' => 'menu.dashboard', 'route' => 'sales.dashboard', 'icon' => 'layout-dashboard'],
            ['label_key' => 'menu.new_sale', 'route' => 'sales.create', 'icon' => 'plus-circle'],
            ['label_key' => 'menu.sales_list', 'route' => 'sales.index', 'icon' => 'list'],
            ['label_key' => 'menu.daily_report', 'route' => 'sales.daily-report', 'icon' => 'calendar-days'],
            ['label_key' => 'menu.daily_cash_report', 'route' => 'reports.daily-cash', 'icon' => 'wallet'],
            ['label_key' => 'menu.sale_returns', 'route' => 'sales.returns.index', 'icon' => 'undo-2'],
        ],
        'purchases' => [
            ['label_key' => 'menu.dashboard', 'route' => 'purchases.dashboard', 'icon' => 'layout-dashboard'],
            ['label_key' => 'menu.new_purchase', 'route' => 'purchases.create', 'icon' => 'plus-circle'],
            ['label_key' => 'menu.purchase_list', 'route' => 'purchases.index', 'icon' => 'list'],
        ],
        'inventory' => [
            ['label_key' => 'menu.stock_overview', 'route' => 'inventory.index', 'icon' => 'archive'],
            ['label_key' => 'menu.add_product', 'route' => 'inventory.products.create', 'icon' => 'plus-circle'],
            ['label_key' => 'menu.manage_units', 'route' => 'inventory.units.index', 'icon' => 'ruler'],
            ['label_key' => 'menu.manage_categories', 'route' => 'inventory.categories.index', 'icon' => 'tags'],
            ['label_key' => 'menu.stock_history', 'route' => 'stock.history', 'icon' => 'history'],
            ['label_key' => 'menu.adjust_stock', 'route' => 'stock.adjust', 'icon' => 'sliders-horizontal'],
        ],
        'accounts' => [
            ['label_key' => 'menu.dashboard', 'route' => 'accounts.dashboard', 'icon' => 'layout-dashboard'],
            ['label_key' => 'menu.chart_of_accounts', 'route' => 'accounts.index', 'icon' => 'wallet'],
            ['label_key' => 'menu.general_ledger', 'route' => 'ledger.index', 'icon' => 'book-open'],
            ['label_key' => 'menu.trial_balance', 'route' => 'trial-balance.index', 'icon' => 'calculator'],
        ],
        'expenses' => [
            ['label_key' => 'menu.expense_list', 'route' => 'expenses.index', 'icon' => 'list'],
            ['label_key' => 'menu.record_expense', 'route' => 'expenses.create', 'icon' => 'receipt'],
        ],
        'reports' => [
            ['label_key' => 'menu.reports_hub', 'route' => 'reports.index', 'icon' => 'layout-grid'],
            ['label_key' => 'menu.profit_loss', 'route' => 'reports.profit-loss', 'icon' => 'trending-up'],
            ['label_key' => 'menu.sales_analysis', 'route' => 'reports.sales', 'icon' => 'shopping-cart'],
            ['label_key' => 'menu.purchase_analysis', 'route' => 'reports.purchases', 'icon' => 'shopping-bag', 'visibility_module' => 'purchases'],
            ['label_key' => 'menu.stock_valuation', 'route' => 'reports.stock-valuation', 'icon' => 'package'],
            ['label_key' => 'menu.cash_flow', 'route' => 'reports.cash-flow', 'icon' => 'banknote'],
            ['label_key' => 'menu.daily_cash_report', 'route' => 'reports.daily-cash', 'icon' => 'wallet'],
        ],
        'customers' => [
            ['label_key' => 'menu.all_customers', 'route' => 'customers.index', 'icon' => 'users'],
            ['label_key' => 'menu.receive_payment', 'route' => 'customers.payments.create', 'icon' => 'banknote'],
        ],
        'suppliers' => [
            ['label_key' => 'menu.all_suppliers', 'route' => 'suppliers.index', 'icon' => 'building-2'],
            ['label_key' => 'menu.add_supplier', 'route' => 'suppliers.create', 'icon' => 'user-plus'],
        ],
        'settings' => [
            ['label_key' => 'menu.general', 'route' => 'settings.index', 'icon' => 'settings'],
            ['label_key' => 'business_configuration.title', 'route' => 'settings.business-configuration.edit', 'icon' => 'building-2'],
            ['label_key' => 'module_management.title', 'route' => 'settings.module-management.edit', 'icon' => 'toggle-right'],
            ['label_key' => 'opening_setup.title', 'route' => 'settings.opening-setup.index', 'icon' => 'clipboard-check'],
            ['label_key' => 'settings.users_title', 'route' => 'settings.users.index', 'icon' => 'users'],
        ],
    ],
];
