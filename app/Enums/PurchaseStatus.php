<?php

namespace App\Enums;

enum PurchaseStatus: string
{
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function labelKey(): string
    {
        return 'enums.purchase_status.'.$this->value;
    }

    public function label(): string
    {
        return __($this->labelKey(), [], 'en');
    }

    public function bilingual(): array
    {
        return bilingual($this->labelKey());
    }
}
