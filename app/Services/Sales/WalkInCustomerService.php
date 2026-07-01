<?php

namespace App\Services\Sales;

use App\Models\Customer;

class WalkInCustomerService
{
    public const PHONE = '0000000000';

    public const NAME = 'Walk-in Customer';

    public function id(): int
    {
        return $this->findOrCreate()->id;
    }

    public function findOrCreate(): Customer
    {
        return Customer::query()->firstOrCreate(
            ['phone' => self::PHONE],
            [
                'name' => self::NAME,
                'email' => null,
                'address' => null,
                'credit_limit' => 0,
                'opening_balance' => 0,
                'balance' => 0,
                'is_active' => true,
            ],
        );
    }
}
