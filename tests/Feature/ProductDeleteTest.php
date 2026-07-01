<?php

namespace Tests\Feature;

use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_delete_unused_product(): void
    {
        $admin = User::factory()->create();
        $category = ProductCategory::query()->create(['name' => 'Other', 'slug' => 'other']);
        $unit = Unit::query()->create(['name' => 'Piece', 'abbreviation' => 'pc']);

        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'unit_id' => $unit->id,
            'sale_unit_id' => null,
            'sale_unit_factor' => 1,
            'name' => 'Test Flush',
            'sku' => 'TEST-FLUSH',
            'purchase_price' => 100,
            'sale_price' => 120,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('inventory.products.destroy', $product))
            ->assertRedirect(route('inventory.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_cannot_delete_product_used_in_sale(): void
    {
        $admin = User::factory()->create();
        $category = ProductCategory::query()->create(['name' => 'Other', 'slug' => 'other']);
        $unit = Unit::query()->create(['name' => 'Piece', 'abbreviation' => 'pc']);

        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'unit_id' => $unit->id,
            'sale_unit_id' => null,
            'sale_unit_factor' => 1,
            'name' => 'Sold Item',
            'sku' => 'SOLD-01',
            'purchase_price' => 100,
            'sale_price' => 120,
            'is_active' => true,
        ]);

        $sale = Sale::query()->create([
            'customer_id' => Customer::query()->create(['name' => 'Walk-in'])->id,
            'warehouse_id' => Warehouse::query()->create(['name' => 'Main', 'code' => 'MAIN', 'is_default' => true])->id,
            'sale_date' => today(),
            'status' => SaleStatus::Confirmed,
            'payment_mode' => PaymentMode::Cash,
            'grand_total' => 120,
            'paid_amount' => 120,
            'balance_due' => 0,
            'created_by' => $admin->id,
        ]);

        SaleItem::query()->create([
            'sale_id' => $sale->id,
            'line_number' => 1,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'unit_id' => $unit->id,
            'quantity' => 1,
            'unit_price' => 120,
            'discount_amount' => 0,
            'line_total' => 120,
            'cost_price' => 100,
        ]);

        $this->actingAs($admin)
            ->delete(route('inventory.products.destroy', $product))
            ->assertRedirect(route('inventory.products.edit', $product));

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
