<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_list_units(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('inventory.units.store'), [
                'name' => 'Bundle',
                'abbreviation' => 'bdl',
            ])
            ->assertRedirect(route('inventory.units.index'));

        $this->assertDatabaseHas('units', [
            'name' => 'Bundle',
            'abbreviation' => 'bdl',
        ]);

        $this->actingAs($admin)
            ->get(route('inventory.units.index'))
            ->assertOk()
            ->assertSee('Bundle')
            ->assertSee('bdl');
    }

    public function test_cannot_delete_unit_linked_to_product(): void
    {
        $admin = User::factory()->create();
        $unit = Unit::query()->create(['name' => 'Ton', 'abbreviation' => 'ton']);
        $category = ProductCategory::query()->create(['name' => 'Iron', 'slug' => 'iron']);

        Product::query()->create([
            'product_category_id' => $category->id,
            'unit_id' => $unit->id,
            'sale_unit_id' => null,
            'sale_unit_factor' => 1,
            'name' => 'Sarya',
            'sku' => 'SRY-01',
            'purchase_price' => 100,
            'sale_price' => 120,
            'min_stock' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->delete(route('inventory.units.destroy', $unit))
            ->assertRedirect(route('inventory.units.index'));

        $this->assertDatabaseHas('units', ['id' => $unit->id]);
    }
}
