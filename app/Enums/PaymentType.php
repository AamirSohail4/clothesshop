<?php

namespace App\Enums;

enum PaymentType: string
{
    case Full = 'full';
    case Partial = 'partial';
    case Advance = 'advance';
    case Credit = 'credit';

    public function label(): string
    {
        return match ($this) {
            self::Full => 'Full Payment',
            self::Partial => 'Partial Payment',
            self::Advance => 'Advance Payment',
            self::Credit => 'Credit Sale',
        };
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Full => 'success',
            self::Partial => 'warning',
            self::Advance => 'info',
            self::Credit => 'danger',
        };
    }

    public static function resolve(PaymentMode $mode, float $paidAmount, float $grandTotal): self
    {
        if ($mode === PaymentMode::Credit) {
            return self::Credit;
        }

        if ($grandTotal <= 0) {
            return self::Full;
        }

        if ($paidAmount >= $grandTotal) {
            return $paidAmount > $grandTotal ? self::Advance : self::Full;
        }

        if ($paidAmount > 0) {
            return self::Partial;
        }

        return self::Credit;
    }
}
