<?php

namespace Tests\Feature;

use App\Enums\RefundType;
use App\Enums\SaleReturnStatus;
use App\Enums\SaleStatus;
use App\Enums\PaymentMode;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\SaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SaleReturnProtectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmed_sale_with_returns_cannot_be_cancelled(): void
    {
        $sale = $this->createSale();

        SaleReturn::query()->create([
            'number' => 'SR-TEST-001',
            'sale_id' => $sale->id,
            'customer_id' => $sale->customer_id,
            'warehouse_id' => $sale->warehouse_id,
            'return_date' => today(),
            'status' => SaleReturnStatus::Confirmed,
            'subtotal' => 100,
            'total' => 100,
            'refund_type' => RefundType::AdjustBalance,
            'confirmed_at' => now(),
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(SaleService::class)->cancel($sale->fresh());
    }

    protected function createSale(): Sale
    {
        $user = User::factory()->create();
        $warehouse = Warehouse::query()->create([
            'name' => 'Main',
            'code' => 'MAIN',
            'is_default' => true,
        ]);
        $customer = Customer::query()->create(['name' => 'Test Customer']);

        return Sale::query()->create([
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'sale_date' => today(),
            'status' => SaleStatus::Confirmed,
            'payment_mode' => PaymentMode::Cash,
            'grand_total' => 1000,
            'paid_amount' => 1000,
            'balance_due' => 0,
            'created_by' => $user->id,
        ]);
    }
}
