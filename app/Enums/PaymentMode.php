<?php

namespace App\Enums;

enum PaymentMode: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Cheque = 'cheque';
    case JazzCash = 'jazzcash';
    case EasyPaisa = 'easypaisa';
    case Credit = 'credit';
    case Advance = 'advance';

    public function labelKey(): string
    {
        return 'enums.payment_mode.'.$this->value;
    }

    public function label(): string
    {
        return __($this->labelKey(), [], 'en');
    }

    public function bilingual(): array
    {
        return bilingual($this->labelKey());
    }

    public function requiresReference(): bool
    {
        return in_array($this, [
            self::Bank,
            self::Cheque,
            self::JazzCash,
            self::EasyPaisa,
        ], true);
    }

    public function isCustomerSelectable(): bool
    {
        return $this !== self::Advance;
    }

    public function referenceLabel(): string
    {
        return match ($this) {
            self::Bank => 'Bank / Transaction Reference',
            self::Cheque => 'Cheque Number',
            self::JazzCash => 'JazzCash Transaction ID',
            self::EasyPaisa => 'EasyPaisa Transaction ID',
            default => 'Payment Reference',
        };
    }
}
