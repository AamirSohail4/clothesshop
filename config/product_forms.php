<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Optional product fields per business type (form visibility only)
    |--------------------------------------------------------------------------
    */
    'optional_fields' => [
        'iron_store' => [],
        'cloth_shop' => ['sku', 'barcode', 'brand', 'color', 'size', 'image'],
        'bakery' => ['sku', 'barcode'],
    ],

    'default' => 'iron_store',

];
