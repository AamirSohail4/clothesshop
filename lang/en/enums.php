<?php

return [
    'account_type' => [
        'asset' => 'Asset',
        'liability' => 'Liability',
        'income' => 'Income',
        'expense' => 'Expense',
    ],
    'entry_type' => [
        'debit' => 'Debit',
        'credit' => 'Credit',
    ],
    'payment_mode' => [
        'cash' => 'Cash',
        'bank' => 'Bank Transfer',
        'cheque' => 'Cheque',
        'jazzcash' => 'JazzCash',
        'easypaisa' => 'EasyPaisa',
        'credit' => 'Credit Sale (Udhaar)',
        'advance' => 'Advance Credit',
    ],
    'refund_type' => [
        'cash' => 'Cash Refund',
        'bank' => 'Bank Refund',
        'adjust_balance' => 'Adjust to Customer Balance',
    ],
    'purchase_status' => [
        'confirmed' => 'Confirmed',
        'cancelled' => 'Voided',
    ],
    'user_role' => [
        'admin' => 'Admin',
        'manager' => 'Manager',
        'cashier' => 'Cashier',
        'warehouse' => 'Warehouse',
    ],
    'business_type' => [
        'iron_store' => 'Iron Store',
        'cloth_shop' => 'Cloth Shop',
        'bakery' => 'Bakery',
    ],
];
