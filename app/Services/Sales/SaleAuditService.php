<?php

namespace App\Services\Sales;

use App\Models\Sale;
use App\Models\SaleAuditLog;
use Illuminate\Support\Facades\Auth;

class SaleAuditService
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>|null  $changes
     */
    public function log(Sale $sale, string $action, ?array $before = null, ?array $after = null, ?array $changes = null): SaleAuditLog
    {
        return SaleAuditLog::query()->create([
            'sale_id' => $sale->id,
            'action' => $action,
            'user_id' => Auth::id(),
            'before' => $before,
            'after' => $after,
            'changes' => $changes,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(Sale $sale): array
    {
        $sale->loadMissing(['items', 'salePayments']);

        return [
            'customer_id' => $sale->customer_id,
            'warehouse_id' => $sale->warehouse_id,
            'sale_date' => $sale->sale_date?->format('Y-m-d'),
            'payment_mode' => $sale->payment_mode->value,
            'subtotal' => (float) $sale->subtotal,
            'discount_amount' => (float) $sale->discount_amount,
            'tax_amount' => (float) $sale->tax_amount,
            'shipping_amount' => (float) $sale->shipping_amount,
            'grand_total' => (float) $sale->grand_total,
            'paid_amount' => (float) $sale->paid_amount,
            'balance_due' => (float) $sale->balance_due,
            'status' => $sale->status->value,
            'items' => $sale->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'quantity' => (float) $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'discount_amount' => (float) $item->discount_amount,
                'line_total' => (float) $item->line_total,
            ])->values()->all(),
            'payments' => $sale->salePayments->map(fn ($payment) => [
                'payment_number' => $payment->payment_number,
                'amount' => (float) $payment->amount,
                'payment_mode' => $payment->payment_mode->value,
            ])->values()->all(),
        ];
    }
}
