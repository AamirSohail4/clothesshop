<?php

namespace Tests\Feature;

use App\Enums\PaymentMode;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ProductUnitService;
use App\Services\Purchases\PurchaseService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseUnitConversionTest extends TestCase
{
    use RefreshDatabase;

    protected Warehouse $warehouse;

    protected Supplier $supplier;

    protected Unit $ton;

    protected Unit $kg;

    protected ProductCategory $category;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->warehouse = Warehouse::query()->create(['name' => 'Main', 'code' => 'MAIN', 'is_default' => true]);
        $this->supplier = Supplier::query()->create(['name' => 'Steel Co', 'balance' => 0]);
        $this->ton = Unit::query()->create(['name' => 'Ton', 'abbreviation' => 'ton']);
        $this->kg = Unit::query()->create(['name' => 'Kilogram', 'abbreviation' => 'kg']);
        $this->category = ProductCategory::query()->create(['name' => 'Iron', 'slug' => 'iron']);

        $this->actingAs($this->admin);
    }

    protected function createSaryaProduct(): Product
    {
        return Product::query()->create([
            'product_category_id' => $this->category->id,
            'unit_id' => $this->ton->id,
            'sale_unit_id' => $this->kg->id,
            'sale_unit_factor' => 1000,
            'name' => 'Sarya 10mm',
            'sku' => 'SRY-10',
            'purchase_price' => 220000,
            'sale_price' => 235000,
            'sale_unit_price' => 235,
            'min_stock' => 1,
        ]);
    }

    public function test_purchase_in_ton_increases_stock_in_tons(): void
    {
        $product = $this->createSaryaProduct();

        app(PurchaseService::class)->storePurchase([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'purchase_date' => today()->toDateString(),
            'payment_method' => 'cash',
            'paid_amount' => 220000,
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_id' => $this->ton->id,
                'unit_price' => 220000,
            ]],
        ]);

        $this->assertSame(1.0, app(StockService::class)->getAvailableQuantity($product->id, $this->warehouse->id));
    }

    public function test_purchase_in_kg_converts_to_stock_tons(): void
    {
        $product = $this->createSaryaProduct();

        app(PurchaseService::class)->storePurchase([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'purchase_date' => today()->toDateString(),
            'payment_method' => 'cash',
            'paid_amount' => 110000,
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 500,
                'unit_id' => $this->kg->id,
                'unit_price' => 220,
            ]],
        ]);

        $this->assertSame(0.5, app(StockService::class)->getAvailableQuantity($product->id, $this->warehouse->id));

        $product->refresh();
        $this->assertSame(220000.0, (float) $product->purchase_price);
    }

    public function test_sale_in_kg_deducts_stock_in_tons(): void
    {
        $product = $this->createSaryaProduct();

        app(PurchaseService::class)->storePurchase([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'purchase_date' => today()->toDateString(),
            'payment_method' => 'cash',
            'paid_amount' => 220000,
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_id' => $this->ton->id,
                'unit_price' => 220000,
            ]],
        ]);

        $customer = Customer::query()->create(['name' => 'Walk-in', 'balance' => 0]);

        app(SaleService::class)->storeSale([
            'customer_id' => $customer->id,
            'warehouse_id' => $this->warehouse->id,
            'sale_date' => today()->toDateString(),
            'payment_mode' => PaymentMode::Cash->value,
            'paid_amount' => 23500,
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 100,
                'unit_price' => 235,
                'discount_amount' => 0,
            ]],
        ]);

        $this->assertSame(0.9, app(StockService::class)->getAvailableQuantity($product->id, $this->warehouse->id));
    }

    public function test_voiding_kg_purchase_reduces_stock_correctly(): void
    {
        $product = $this->createSaryaProduct();

        $purchase = app(PurchaseService::class)->storePurchase([
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'purchase_date' => today()->toDateString(),
            'payment_method' => 'cash',
            'paid_amount' => 110000,
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 500,
                'unit_id' => $this->kg->id,
                'unit_price' => 220,
            ]],
        ]);

        $this->assertSame(0.5, app(StockService::class)->getAvailableQuantity($product->id, $this->warehouse->id));

        app(PurchaseService::class)->voidPurchase($purchase);

        $this->assertSame(0.0, app(StockService::class)->getAvailableQuantity($product->id, $this->warehouse->id));
    }

    public function test_product_unit_service_converts_between_ton_and_kg(): void
    {
        $product = $this->createSaryaProduct();
        $unitService = app(ProductUnitService::class);

        $this->assertSame(0.5, $unitService->toStockQuantityFromUnit($product, 500, $this->kg->id));
        $this->assertSame(500.0, $unitService->fromStockQuantityToUnit($product, 0.5, $this->kg->id));
        $this->assertSame(220000.0, $unitService->normalizePurchasePricePerStockUnit($product, 220, $this->kg->id));
    }

    public function test_purchase_request_rejects_invalid_unit(): void
    {
        $product = $this->createSaryaProduct();
        $bag = Unit::query()->create(['name' => 'Bag', 'abbreviation' => 'bag']);

        $response = $this->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'purchase_date' => today()->toDateString(),
            'payment_method' => 'cash',
            'paid_amount' => 1000,
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_id' => $bag->id,
                'unit_price' => 1000,
            ]],
        ]);

        $response->assertSessionHasErrors('lines.0.unit_id');
        $this->assertSame(0.0, app(StockService::class)->getAvailableQuantity($product->id, $this->warehouse->id));
    }

    public function test_purchase_without_unit_id_defaults_to_stock_unit(): void
    {
        $bag = Unit::query()->create(['name' => 'Bag', 'abbreviation' => 'bag']);
        $product = Product::query()->create([
            'product_category_id' => $this->category->id,
            'unit_id' => $bag->id,
            'name' => 'Maple Cement 50kg',
            'sku' => 'CEM-MAP-TEST',
            'purchase_price' => 1150,
            'sale_price' => 1250,
            'min_stock' => 50,
        ]);

        $response = $this->post(route('purchases.store'), [
            'supplier_id' => $this->supplier->id,
            'warehouse_id' => $this->warehouse->id,
            'purchase_date' => today()->toDateString(),
            'payment_method' => 'cash',
            'paid_amount' => 1150,
            'lines' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => 1150,
            ]],
        ]);

        $response->assertRedirect();
        $this->assertSame(1.0, app(StockService::class)->getAvailableQuantity($product->id, $this->warehouse->id));
    }
}
