<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sales UI interfaces (Blade only — controllers/routes unchanged)
    |--------------------------------------------------------------------------
    */
    'interfaces' => [
        'iron_store' => [
            'label_key' => 'sales_interfaces.iron_store',
            'type' => 'invoice',
        ],
        'cloth_shop' => [
            'label_key' => 'sales_interfaces.cloth_shop',
            'type' => 'pos',
        ],
        'bakery' => [
            'label_key' => 'sales_interfaces.bakery',
            'type' => 'pos',
        ],
    ],

    'default' => 'iron_store',

    'screens' => [
        'create',
        'edit',
        'show',
        'form',
        'line-row',
    ],

];
