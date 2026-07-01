<?php

namespace App\Enums;

enum RefundType: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case AdjustBalance = 'adjust_balance';

    public function labelKey(): string
    {
        return 'enums.refund_type.'.$this->value;
    }

    public function label(): string
    {
        return __($this->labelKey(), [], 'en');
    }

    public function bilingual(): array
    {
        return bilingual($this->labelKey());
    }

    public function affectsCashDrawer(): bool
    {
        return $this === self::Cash;
    }

    public function adjustsCustomerBalance(): bool
    {
        return $this === self::AdjustBalance;
    }
}
