<?php

use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SupplierPayment;
use App\Services\Accounting\AccountingService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $accounting = app(AccountingService::class);

        Sale::query()->orderBy('id')->each(function (Sale $sale) use ($accounting) {
            $accounting->recordSale($sale);
        });

        Purchase::query()->orderBy('id')->each(function (Purchase $purchase) use ($accounting) {
            $accounting->recordPurchase($purchase);
        });

        SupplierPayment::query()->orderBy('id')->each(function (SupplierPayment $payment) use ($accounting) {
            $accounting->recordSupplierPayment($payment);
        });

        Payment::query()->orderBy('id')->each(function (Payment $payment) use ($accounting) {
            if ($payment->party_type->value === 'customer') {
                $accounting->recordCustomerPayment($payment);
            } else {
                $accounting->recordStandaloneSupplierPayment($payment);
            }
        });

        Expense::query()->orderBy('id')->each(function (Expense $expense) use ($accounting) {
            $accounting->recordExpense($expense);
        });
    }

    public function down(): void
    {
        // Backfill is not reversed automatically.
    }
};
