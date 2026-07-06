<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Home dashboard cards
    |--------------------------------------------------------------------------
    |
    | Cards are filtered by enabled modules (Module Management).
    | Business type layout controls labels and which cards to prefer — not
    | module availability.
    |
    */
    'cards' => [
        'today_sales' => [
            'module' => 'sales',
            'value' => 'sales.today_sales',
            'icon' => 'bi-cash-stack',
            'variant' => 'success',
            'format' => 'money',
            'labels' => [
                'iron_store' => 'home.today_sales',
                'cloth_shop' => 'home.today_sales',
                'bakery' => 'home.today_orders',
            ],
        ],
        'monthly_sales' => [
            'module' => 'sales',
            'value' => 'sales.monthly_sales',
            'icon' => 'bi-calendar3',
            'variant' => 'primary',
            'format' => 'money',
            'labels' => [
                'iron_store' => 'home.this_month',
                'cloth_shop' => 'home.this_month',
                'bakery' => 'home.this_month',
            ],
        ],
        'month_purchases' => [
            'module' => 'purchases',
            'value' => 'purchases.month_total',
            'icon' => 'bi-bag',
            'variant' => 'primary',
            'format' => 'money',
            'labels' => [
                'iron_store' => 'home.purchases',
                'cloth_shop' => 'home.purchases',
                'bakery' => 'home.purchases',
            ],
        ],
        'total_stock' => [
            'module' => 'inventory',
            'value' => 'inventory.total_units',
            'icon' => 'bi-box-seam',
            'variant' => 'info',
            'format' => 'decimal',
            'labels' => [
                'iron_store' => 'home.stock',
                'cloth_shop' => 'home.stock',
                'bakery' => 'home.stock',
            ],
        ],
        'low_stock' => [
            'module' => 'inventory',
            'value' => 'inventory.low_stock',
            'icon' => 'bi-exclamation-triangle',
            'variant' => 'warning',
            'format' => 'number',
            'labels' => [
                'iron_store' => 'home.low_stock',
                'cloth_shop' => 'home.low_stock',
                'bakery' => 'home.low_stock',
            ],
        ],
        'customer_count' => [
            'module' => 'customers',
            'value' => 'customers.count',
            'icon' => 'bi-people',
            'variant' => 'info',
            'format' => 'number',
            'labels' => [
                'iron_store' => 'home.customers',
                'cloth_shop' => 'home.customers',
                'bakery' => 'home.customers',
            ],
        ],
        'cash' => [
            'module' => 'accounts',
            'value' => 'accounts.cash',
            'icon' => 'bi-wallet2',
            'variant' => 'success',
            'format' => 'money',
            'labels' => [
                'iron_store' => 'home.cash',
                'cloth_shop' => 'home.cash',
                'bakery' => 'home.cash',
            ],
        ],
        'best_seller' => [
            'module' => 'sales',
            'value' => 'sales.best_seller',
            'icon' => 'bi-star',
            'variant' => 'primary',
            'format' => 'text',
            'labels' => [
                'iron_store' => 'home.best_seller',
                'cloth_shop' => 'home.best_seller',
                'bakery' => 'home.best_seller',
            ],
        ],
        'net_profit' => [
            'module' => 'reports',
            'value' => 'reports.net_profit',
            'icon' => 'bi-graph-up-arrow',
            'variant' => 'success',
            'format' => 'money',
            'labels' => [
                'iron_store' => 'home.net_profit_mtd',
                'cloth_shop' => 'home.net_profit_mtd',
                'bakery' => 'home.net_profit_mtd',
            ],
        ],
    ],

    'layouts' => [
        'iron_store' => [
            'today_sales',
            'month_purchases',
            'total_stock',
        ],
        'cloth_shop' => [
            'today_sales',
            'low_stock',
            'customer_count',
        ],
        'bakery' => [
            'today_sales',
            'cash',
            'best_seller',
        ],
    ],

    'min_cards' => 3,

    'fallback_cards' => [
        'today_sales',
        'monthly_sales',
        'month_purchases',
        'total_stock',
        'low_stock',
        'customer_count',
        'cash',
        'best_seller',
        'net_profit',
    ],

];
