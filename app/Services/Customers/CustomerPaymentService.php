<?php

namespace App\Services\Customers;

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Services\LedgerService;
use App\Services\Sales\SalePaymentService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CustomerPaymentService
{
    public function __construct(
        protected LedgerService $ledgerService,
        protected SalePaymentService $salePaymentService,
        protected CustomerPaymentNumberService $numberService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function receivePayment(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($data['customer_id']);
            $amount = round((float) $data['amount'], 2);
            $mode = PaymentMode::from($data['mode']);

            if ($amount <= 0) {
                throw new InvalidArgumentException('Payment amount must be greater than zero.');
            }

            $payment = Payment::query()->create([
                'number' => $this->numberService->generate($data['payment_date']),
                'party_type' => PartyType::Customer,
                'party_id' => $customer->id,
                'amount' => $amount,
                'mode' => $mode,
                'payment_date' => $data['payment_date'],
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $this->ledgerService->recordCustomerPayment($payment);
            $this->allocateToOpenSales($customer, $payment, $amount, $mode);

            return $payment->fresh(['customer']);
        });
    }

    protected function allocateToOpenSales(
        Customer $customer,
        Payment $payment,
        float $amount,
        PaymentMode $mode,
    ): void {
        $remaining = $amount;

        $sales = Sale::query()
            ->where('customer_id', $customer->id)
            ->where('status', '!=', SaleStatus::Cancelled)
            ->where('balance_due', '>', 0)
            ->orderBy('sale_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($sales as $sale) {
            if ($remaining <= 0) {
                break;
            }

            $apply = min($remaining, (float) $sale->balance_due);
            $newPaid = round((float) $sale->paid_amount + $apply, 2);
            $newDue = max(0, round((float) $sale->grand_total - $newPaid, 2));

            $sale->update([
                'paid_amount' => $newPaid,
                'balance_due' => $newDue,
                'payment_status' => $this->salePaymentService->resolvePaymentStatus($newPaid, (float) $sale->grand_total),
                'status' => $newPaid >= (float) $sale->grand_total
                    ? SaleStatus::Paid
                    : $sale->status,
            ]);

            $this->salePaymentService->recordPayment(
                $sale,
                $apply,
                $mode,
                $payment->number,
                "Receipt {$payment->number}",
            );

            $remaining = round($remaining - $apply, 2);
        }
    }
}
