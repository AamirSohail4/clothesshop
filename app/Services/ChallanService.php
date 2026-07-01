<?php

namespace App\Services;

use App\Enums\DeliveryChallanStatus;
use App\Enums\SaleStatus;
use App\Models\DeliveryChallan;
use App\Models\Sale;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ChallanService
{
    public function generateNumber(): string
    {
        $datePrefix = 'DC-'.now()->format('Ymd').'-';
        $last = DeliveryChallan::query()
            ->where('challan_no', 'like', $datePrefix.'%')
            ->orderByDesc('challan_no')
            ->value('challan_no');

        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $datePrefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<int, float>  $lines  product_id => quantity
     */
    public function createFromSale(Sale $sale, array $lines): DeliveryChallan
    {
        return DB::transaction(function () use ($sale, $lines) {
            if ($sale->status !== SaleStatus::Confirmed && $sale->status !== SaleStatus::Delivered) {
                throw new InvalidArgumentException('Challan can only be created for confirmed sales.');
            }

            if (empty($lines)) {
                throw new InvalidArgumentException('Challan must have at least one line item.');
            }

            $sale->load('lines');

            foreach ($lines as $productId => $qty) {
                $this->validateDeliveryQuantity($sale, (int) $productId, (float) $qty);
            }

            $challan = DeliveryChallan::query()->create([
                'challan_no' => $this->generateNumber(),
                'sale_id' => $sale->id,
                'challan_date' => now(),
                'status' => DeliveryChallanStatus::Draft,
                'created_by' => Auth::id(),
            ]);

            foreach ($lines as $productId => $qty) {
                $challan->lines()->create([
                    'product_id' => $productId,
                    'quantity' => $qty,
                ]);
            }

            return $challan->load(['lines.product', 'sale.customer']);
        });
    }

    public function markDispatched(DeliveryChallan $challan): DeliveryChallan
    {
        return DB::transaction(function () use ($challan) {
            if ($challan->status !== DeliveryChallanStatus::Draft) {
                throw new InvalidArgumentException('Only draft challans can be dispatched.');
            }

            $challan->update(['status' => DeliveryChallanStatus::Dispatched]);

            return $challan->fresh(['lines.product', 'sale']);
        });
    }

    public function markDelivered(DeliveryChallan $challan): DeliveryChallan
    {
        return DB::transaction(function () use ($challan) {
            if ($challan->status !== DeliveryChallanStatus::Dispatched) {
                throw new InvalidArgumentException('Only dispatched challans can be marked delivered.');
            }

            $challan->load(['lines', 'sale.lines']);

            foreach ($challan->lines as $line) {
                $saleLine = $challan->sale->lines->firstWhere('product_id', $line->product_id);

                if (! $saleLine) {
                    throw new InvalidArgumentException("Product {$line->product_id} not found on sale.");
                }

                $this->validateDeliveryQuantity(
                    $challan->sale,
                    $line->product_id,
                    (float) $line->quantity,
                );

                $saleLine->increment('delivered_quantity', $line->quantity);
            }

            $challan->update(['status' => DeliveryChallanStatus::Delivered]);

            $challan->sale->refresh()->load('lines');

            $fullyDelivered = $challan->sale->lines->every(
                fn ($saleLine) => (float) $saleLine->delivered_quantity >= (float) $saleLine->quantity
            );

            if ($fullyDelivered) {
                $challan->sale->update(['status' => SaleStatus::Delivered]);
            }

            return $challan->fresh(['lines.product', 'sale.lines']);
        });
    }

    protected function validateDeliveryQuantity(Sale $sale, int $productId, float $qty): void
    {
        if ($qty <= 0) {
            throw new InvalidArgumentException("Delivery quantity must be greater than zero for product {$productId}.");
        }

        $saleLine = $sale->lines->firstWhere('product_id', $productId);

        if (! $saleLine) {
            throw new InvalidArgumentException("Product {$productId} is not on sale {$sale->number}.");
        }

        $remaining = (float) $saleLine->quantity - (float) $saleLine->delivered_quantity;

        if ($qty > $remaining) {
            throw new InvalidArgumentException(
                "Delivery quantity ({$qty}) exceeds remaining quantity ({$remaining}) for product {$productId}."
            );
        }
    }
}
