<?php

namespace Tests\Feature;

use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Purchase;
use App\Models\StockLevel;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Purchases\PurchaseService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseVoidTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_void_purchase_and_stock_is_reduced(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $warehouse = Warehouse::query()->create(['name' => 'Main', 'code' => 'MAIN', 'is_default' => true]);
        $supplier = Supplier::query()->create(['name' => 'Steel Co', 'balance' => 0]);
        $unit = Unit::query()->create(['name' => 'Kilogram', 'abbreviation' => 'kg']);
        $category = ProductCategory::query()->create(['name' => 'Steel', 'slug' => 'steel']);
        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Rod',
            'sku' => 'ROD-001',
            'purchase_price' => 100,
            'sale_price' => 120,
        ]);

        $this->actingAs($admin);

        $purchase = app(PurchaseService::class)->storePurchase([
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'purchase_date' => today()->toDateString(),
            'payment_method' => 'cash',
            'paid_amount' => 500,
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 5,
                'unit_id' => $unit->id,
                'unit_price' => 100,
            ]],
        ]);

        $stockBeforeVoid = app(StockService::class)->getAvailableQuantity($product->id, $warehouse->id);
        $this->assertSame(5.0, $stockBeforeVoid);

        $voided = app(PurchaseService::class)->voidPurchase($purchase);

        $this->assertSame(PurchaseStatus::Cancelled, $voided->status);
        $this->assertNotNull($voided->cancelled_at);
        $this->assertSame(0.0, app(StockService::class)->getAvailableQuantity($product->id, $warehouse->id));
    }

    public function test_cashier_cannot_void_purchase_route(): void
    {
        $cashier = User::factory()->create(['role' => UserRole::Cashier]);
        $purchase = Purchase::query()->create([
            'supplier_id' => Supplier::query()->create(['name' => 'S', 'balance' => 0])->id,
            'warehouse_id' => Warehouse::query()->create(['name' => 'W', 'code' => 'W1'])->id,
            'invoice_no' => 'PUR-TEST-001',
            'purchase_date' => today(),
            'total_amount' => 100,
            'paid_amount' => 100,
            'remaining_amount' => 0,
            'payment_status' => 'paid',
            'payment_method' => 'cash',
            'status' => PurchaseStatus::Confirmed,
        ]);

        $response = $this->actingAs($cashier)->post(route('purchases.void', $purchase));

        $response->assertForbidden();
    }
}
