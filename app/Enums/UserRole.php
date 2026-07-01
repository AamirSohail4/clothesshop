<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Manager = 'manager';
    case Cashier = 'cashier';
    case Warehouse = 'warehouse';

    public function labelKey(): string
    {
        return 'enums.user_role.'.$this->value;
    }

    public function label(): string
    {
        return __($this->labelKey(), [], 'en');
    }

    public function bilingual(): array
    {
        return bilingual($this->labelKey());
    }

    /**
     * Roles shown when creating shop users (single-owner setup).
     *
     * @return list<self>
     */
    public static function assignable(): array
    {
        return [self::Admin, self::Manager];
    }

    public function isShopOwner(): bool
    {
        return $this === self::Admin || $this === self::Manager;
    }
}
