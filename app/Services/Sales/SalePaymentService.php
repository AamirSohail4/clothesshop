<?php

namespace App\Services\Sales;

use App\Enums\PaymentMode;
use App\Enums\PaymentType;
use App\Models\Sale;
use App\Models\SalePayment;

class SalePaymentService
{
    public function resolvePaymentType(Sale $sale): PaymentType
    {
        return PaymentType::resolve(
            $sale->payment_mode,
            (float) $sale->paid_amount,
            (float) $sale->grand_total,
        );
    }

    /**
     * @return array{paid_amount: float, balance_due: float, payment_status: string, payment_type: PaymentType}
     */
    public function normalizeAmounts(PaymentMode $mode, float $paidAmount, float $grandTotal): array
    {
        return $this->resolveWithCustomerAdvance($mode, $paidAmount, $grandTotal, 0);
    }

    /**
     * @return array{
     *     cash_paid: float,
     *     advance_applied: float,
     *     paid_amount: float,
     *     balance_due: float,
     *     payment_status: string,
     *     payment_type: PaymentType
     * }
     */
    public function resolveWithCustomerAdvance(
        PaymentMode $mode,
        float $cashPaidInput,
        float $grandTotal,
        float $customerAdvanceAvailable,
    ): array {
        if ($mode === PaymentMode::Credit) {
            $cashPaidInput = 0;
        }

        $advanceApplied = 0.0;

        if ($customerAdvanceAvailable > 0 && $grandTotal > 0) {
            $advanceApplied = round(min($customerAdvanceAvailable, $grandTotal), 2);
        }

        $remainingAfterAdvance = round(max(0, $grandTotal - $advanceApplied), 2);
        $cashPaid = round(max(0, $cashPaidInput), 2);

        if ($mode !== PaymentMode::Credit) {
            $cashPaid = round(min($cashPaid, $remainingAfterAdvance), 2);
        } else {
            $cashPaid = 0;
        }

        $paidAmount = round($cashPaid + $advanceApplied, 2);
        $balanceDue = round(max(0, $grandTotal - $paidAmount), 2);
        $paymentType = PaymentType::resolve($mode, $paidAmount, $grandTotal);

        return [
            'cash_paid' => $cashPaid,
            'advance_applied' => $advanceApplied,
            'paid_amount' => $paidAmount,
            'balance_due' => $balanceDue,
            'payment_status' => $this->resolvePaymentStatus($paidAmount, $grandTotal),
            'payment_type' => $paymentType,
        ];
    }

    public function cashPaidOnSale(Sale $sale): float
    {
        $sale->loadMissing('salePayments');

        if ($sale->salePayments->isNotEmpty()) {
            return round((float) $sale->salePayments
                ->reject(fn (SalePayment $payment) => $payment->payment_mode === PaymentMode::Advance)
                ->sum('amount'), 2);
        }

        return round((float) $sale->paid_amount, 2);
    }

    public function recordAdvanceApplication(Sale $sale, float $amount): SalePayment
    {
        return $this->recordPayment(
            $sale,
            $amount,
            PaymentMode::Advance,
            null,
            'Advance credit applied from customer balance',
        );
    }

    public function resolvePaymentStatus(float $paidAmount, float $grandTotal): string
    {
        if ($grandTotal <= 0 || $paidAmount >= $grandTotal) {
            return 'paid';
        }

        if ($paidAmount > 0) {
            return 'partial';
        }

        return 'unpaid';
    }

    public function recordPayment(
        Sale $sale,
        float $amount,
        PaymentMode $mode,
        ?string $referenceNo = null,
        ?string $notes = null,
    ): SalePayment {
        return SalePayment::query()->create([
            'sale_id' => $sale->id,
            'payment_number' => $this->generatePaymentNumber(),
            'amount' => round($amount, 2),
            'payment_mode' => $mode,
            'payment_date' => $sale->sale_date,
            'reference_no' => $referenceNo,
            'notes' => $notes,
            'created_by' => auth()->id(),
        ]);
    }

    public function syncSalePayments(
        Sale $sale,
        float $paidAmount,
        PaymentMode $mode,
        ?string $referenceNo = null,
    ): void {
        $sale->loadMissing('salePayments');

        $advancePayment = $sale->salePayments
            ->first(fn (SalePayment $payment) => $payment->payment_mode === PaymentMode::Advance);
        $advanceAmount = $advancePayment ? (float) $advancePayment->amount : 0;
        $cashAmount = round(max(0, $paidAmount - $advanceAmount), 2);

        $cashPayment = $sale->salePayments
            ->first(fn (SalePayment $payment) => $payment->payment_mode !== PaymentMode::Advance
                && ! $this->isReceiptAllocation($payment));

        if ($cashAmount <= 0) {
            $sale->salePayments()
                ->where('payment_mode', '!=', PaymentMode::Advance)
                ->where(function ($query) {
                    $query->whereNull('notes')
                        ->orWhere('notes', 'not like', 'Receipt %');
                })
                ->delete();

            return;
        }

        if ($cashPayment) {
            $cashPayment->update([
                'amount' => $cashAmount,
                'payment_mode' => $mode,
                'payment_date' => $sale->sale_date,
                'reference_no' => $referenceNo,
                'notes' => 'Updated via sale edit',
                'updated_by' => auth()->id(),
            ]);

            return;
        }

        $this->recordPayment(
            $sale,
            $cashAmount,
            $mode,
            $referenceNo,
            'Updated via sale edit',
        );
    }

    protected function isReceiptAllocation(SalePayment $payment): bool
    {
        return is_string($payment->notes) && str_starts_with($payment->notes, 'Receipt ');
    }

    public function generatePaymentNumber(): string
    {
        $year = (int) now()->format('Y');
        $prefix = 'SPAY-'.$year.'-';

        $last = SalePayment::query()
            ->withTrashed()
            ->where('payment_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->orderByDesc('payment_number')
            ->value('payment_number');

        $sequence = 1;

        if ($last !== null && preg_match('/^SPAY-'.preg_quote((string) $year, '/').'-(\d{6})$/', $last, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }

    public function requiresCustomer(PaymentType $paymentType): bool
    {
        return in_array($paymentType, [PaymentType::Partial, PaymentType::Credit], true);
    }
}
