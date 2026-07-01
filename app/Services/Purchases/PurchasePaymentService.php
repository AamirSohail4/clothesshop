<?php

namespace App\Services\Purchases;

class PurchasePaymentService
{
    /**
     * @return array{paid_amount: float, remaining_amount: float, payment_status: string}
     */
    public function normalizeAmounts(float $paidAmount, float $totalAmount): array
    {
        $paidAmount = round(max(0, $paidAmount), 2);
        $remainingAmount = round(max(0, $totalAmount - $paidAmount), 2);

        return [
            'paid_amount' => $paidAmount,
            'remaining_amount' => $remainingAmount,
            'payment_status' => $this->resolvePaymentStatus($paidAmount, $totalAmount),
        ];
    }

    public function resolvePaymentStatus(float $paidAmount, float $totalAmount): string
    {
        if ($totalAmount <= 0 || $paidAmount >= $totalAmount) {
            return 'paid';
        }

        if ($paidAmount > 0) {
            return 'partial';
        }

        return 'unpaid';
    }
}
