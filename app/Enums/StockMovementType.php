<?php

namespace App\Enums;

enum StockMovementType: string
{
    case PurchaseIn = 'purchase_in';
    case SaleOut = 'sale_out';
    case Adjustment = 'adjustment';
    case Return = 'return';
    case CancelReversal = 'cancel_reversal';
    case PurchaseVoid = 'purchase_void';

    public function label(): string
    {
        return match ($this) {
            self::PurchaseIn => 'Purchase In',
            self::SaleOut => 'Sale Out',
            self::Adjustment => 'Adjustment',
            self::Return => 'Return',
            self::CancelReversal => 'Cancel Reversal',
            self::PurchaseVoid => 'Purchase Void',
        };
    }

    public function direction(): string
    {
        return match ($this) {
            self::PurchaseIn, self::Return, self::CancelReversal => 'IN',
            self::SaleOut, self::PurchaseVoid => 'OUT',
            self::Adjustment => 'ADJUSTMENT',
        };
    }

    public function referenceCategory(): string
    {
        return match ($this) {
            self::PurchaseIn, self::PurchaseVoid => 'purchase',
            self::SaleOut, self::CancelReversal => 'sale',
            self::Adjustment => 'manual',
            self::Return => 'sale',
        };
    }
}
