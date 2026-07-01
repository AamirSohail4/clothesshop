<?php

namespace Tests\Unit;

use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\JournalTransaction;
use App\Models\Sale;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Accounting\AccountingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleAdjustmentJournalTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_sale_adjustments_create_separate_journals(): void
    {
        $user = User::factory()->create();
        $warehouse = Warehouse::query()->create([
            'name' => 'Main',
            'code' => 'MAIN',
            'is_default' => true,
        ]);
        $customer = Customer::query()->create(['name' => 'Test Customer']);
        $sale = Sale::query()->create([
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

        $service = app(AccountingService::class);

        $service->recordSaleAdjustment($sale, 100, 0);
        $service->recordSaleAdjustment($sale, 50, 0);

        $this->assertSame(
            2,
            JournalTransaction::query()
                ->where('reference_type', $sale->getMorphClass())
                ->where('reference_id', $sale->id)
                ->where('description', 'like', "Sale {$sale->sale_number} adjustment%")
                ->count()
        );
    }
}
