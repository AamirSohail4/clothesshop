<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin-manageable ERP modules
    |--------------------------------------------------------------------------
    |
    | Order is used on the Module Management page. Enabled state is stored in
    | the database; these defaults apply on first install.
    |
    */
    'manageable' => [
        'sales',
        'purchases',
        'inventory',
        'customers',
        'suppliers',
        'accounts',
        'reports',
        'expenses',
        'settings',
    ],

    'defaults' => [
        'sales' => true,
        'purchases' => true,
        'inventory' => true,
        'customers' => true,
        'suppliers' => true,
        'accounts' => true,
        'reports' => true,
        'expenses' => true,
        'settings' => true,
    ],

];
