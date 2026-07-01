<?php

namespace App\Enums;

enum BusinessType: string
{
    case IronStore = 'iron_store';
    case ClothShop = 'cloth_shop';
    case Bakery = 'bakery';

    public function labelKey(): string
    {
        return 'enums.business_type.'.$this->value;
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
     * @return list<self>
     */
    public static function options(): array
    {
        return [
            self::IronStore,
            self::ClothShop,
            self::Bakery,
        ];
    }
}
