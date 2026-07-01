<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Business type UI profiles
    |--------------------------------------------------------------------------
    |
    | Business type only controls presentation layers — not module visibility.
    | Use BusinessTypeProfileService or business_type_profile() helpers in views.
    |
    */
    'business_type_profiles' => [
        'iron_store' => [
            'sales_interface' => 'iron_store',
            'dashboard_layout' => 'iron_store',
            'product_form' => 'iron_store',
        ],
        'cloth_shop' => [
            'sales_interface' => 'cloth_shop',
            'dashboard_layout' => 'cloth_shop',
            'product_form' => 'cloth_shop',
        ],
        'bakery' => [
            'sales_interface' => 'bakery',
            'dashboard_layout' => 'bakery',
            'product_form' => 'bakery',
        ],
    ],

];
