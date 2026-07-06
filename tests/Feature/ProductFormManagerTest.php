<?php

namespace Tests\Feature;

use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Models\BusinessConfiguration;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Unit;
use App\Models\User;
use App\Services\Inventory\ProductFormManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductFormManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_iron_store_hides_optional_product_fields(): void
    {
        $this->setBusinessType(BusinessType::IronStore);
        $manager = app(ProductFormManager::class);

        $this->assertSame([], $manager->visibleOptionalFields());
        $this->assertFalse($manager->showsField('sku'));
        $this->assertFalse($manager->showsField('barcode'));
        $this->assertFalse($manager->showsField('brand'));
    }

    public function test_cloth_shop_shows_all_optional_product_fields(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        $manager = app(ProductFormManager::class);

        $this->assertSame(
            ['sku', 'barcode', 'brand', 'color', 'size', 'image'],
            $manager->visibleOptionalFields(),
        );
        $this->assertTrue($manager->showsField('brand'));
        $this->assertTrue($manager->showsField('size'));
        $this->assertTrue($manager->showsField('image'));
        $this->assertTrue($manager->relaxedPricing());
        $this->assertTrue($manager->optionalCategory());
        $this->assertTrue($manager->autoGeneratesSkuWhenEmpty());
        $this->assertFalse($manager->requiresSkuInput());
    }

    public function test_bakery_shows_sku_and_barcode_only(): void
    {
        $this->setBusinessType(BusinessType::Bakery);
        $manager = app(ProductFormManager::class);

        $this->assertSame(['sku', 'barcode'], $manager->visibleOptionalFields());
        $this->assertFalse($manager->showsField('brand'));
    }

    public function test_iron_store_product_form_hides_sku_field(): void
    {
        $this->setBusinessType(BusinessType::IronStore);
        $user = User::factory()->create(['role' => UserRole::Manager]);
        $this->seedProductPrerequisites();

        $response = $this->actingAs($user)->get(route('inventory.products.create'));

        $response->assertOk();
        $response->assertDontSee('name="sku"', false);
        $response->assertDontSee(__('inventory.brand', [], 'en'), false);
    }

    public function test_cloth_shop_product_form_shows_all_optional_fields(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        $user = User::factory()->create(['role' => UserRole::Manager]);
        $this->seedProductPrerequisites();

        $response = $this->actingAs($user)->get(route('inventory.products.create'));

        $response->assertOk();
        $response->assertSee('name="sku"', false);
        $response->assertSee('name="barcode"', false);
        $response->assertSee(__('inventory.brand', [], 'en'), false);
        $response->assertSee(__('inventory.color', [], 'en'), false);
        $response->assertSee(__('inventory.size', [], 'en'), false);
        $response->assertSee('name="image"', false);
        $response->assertSee(__('inventory.sale_price_help_cloth_shop', [], 'en'), false);
    }

    public function test_cloth_shop_can_create_product_without_prices(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        $user = User::factory()->create(['role' => UserRole::Manager]);
        [$category, $unit] = $this->seedProductPrerequisites();

        $this->actingAs($user)->post(route('inventory.products.store'), [
            'product_category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Plain Fabric',
            'sku' => 'FAB-001',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'sku' => 'FAB-001',
            'sale_price' => 0,
            'purchase_price' => 0,
        ]);
    }

    public function test_cloth_shop_can_upload_product_image(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        $user = User::factory()->create(['role' => UserRole::Manager]);
        [$category, $unit] = $this->seedProductPrerequisites();

        $this->actingAs($user)->post(route('inventory.products.store'), [
            'product_category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Printed Kurta',
            'sku' => 'KUR-001',
            'sale_price' => 2500,
            'purchase_price' => 1800,
            'image' => \Illuminate\Http\UploadedFile::fake()->image('kurta.jpg'),
            'is_active' => 1,
        ])->assertRedirect();

        $product = Product::query()->where('sku', 'KUR-001')->first();
        $this->assertNotNull($product);
        $this->assertNotNull($product->image);
        $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('public')->exists($product->image));
    }

    public function test_cloth_shop_auto_generates_sku_when_blank(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        $user = User::factory()->create(['role' => UserRole::Manager]);
        [$category, $unit] = $this->seedProductPrerequisites();

        $this->actingAs($user)->post(route('inventory.products.store'), [
            'product_category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Cotton Shirt',
            'is_active' => 1,
        ])->assertRedirect();

        $product = Product::query()->where('name', 'Cotton Shirt')->first();
        $this->assertNotNull($product);
        $this->assertNotSame('', $product->sku);
        $this->assertMatchesRegularExpression('/COTTONSHIRT-[A-Z0-9]{4}/', $product->sku);
    }

    public function test_cloth_shop_subcategories_and_optional_category(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        $user = User::factory()->create(['role' => UserRole::Manager]);
        [, $unit] = $this->seedProductPrerequisites();

        $men = ProductCategory::query()->create(['name' => 'Men', 'slug' => 'men']);
        $shirts = ProductCategory::query()->create([
            'name' => 'Shirts',
            'slug' => 'men-shirts',
            'parent_id' => $men->id,
        ]);

        $this->actingAs($user)->post(route('inventory.products.store'), [
            'unit_id' => $unit->id,
            'name' => 'Formal Shirt Blue',
            'product_category_id' => $shirts->id,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'name' => 'Formal Shirt Blue',
            'product_category_id' => $shirts->id,
        ]);

        $this->actingAs($user)->post(route('inventory.products.store'), [
            'unit_id' => $unit->id,
            'name' => 'Unsorted Item',
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'name' => 'Unsorted Item',
            'product_category_id' => null,
        ]);
    }

    public function test_category_subcategory_crud(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        $user = User::factory()->create(['role' => UserRole::Manager]);

        $this->actingAs($user)->post(route('inventory.categories.store'), [
            'name' => 'Women',
            'is_active' => 1,
        ])->assertRedirect(route('inventory.categories.index'));

        $women = ProductCategory::query()->where('name', 'Women')->first();
        $this->assertNotNull($women);

        $this->actingAs($user)->post(route('inventory.categories.store'), [
            'name' => 'Shirts',
            'parent_id' => $women->id,
            'is_active' => 1,
        ])->assertRedirect(route('inventory.categories.index'));

        $shirts = ProductCategory::query()->where('name', 'Shirts')->where('parent_id', $women->id)->first();
        $this->assertNotNull($shirts);
        $this->assertSame('women-shirts', $shirts->slug);
        $this->assertSame('Women → Shirts', $shirts->fullName());
    }

    public function test_bakery_product_form_shows_sku_and_barcode_only(): void
    {
        $this->setBusinessType(BusinessType::Bakery);
        $user = User::factory()->create(['role' => UserRole::Manager]);
        $this->seedProductPrerequisites();

        $response = $this->actingAs($user)->get(route('inventory.products.create'));

        $response->assertOk();
        $response->assertSee('name="sku"', false);
        $response->assertSee('name="barcode"', false);
        $response->assertDontSee(__('inventory.brand', [], 'en'), false);
    }

    public function test_iron_store_creates_product_with_auto_generated_sku(): void
    {
        $this->setBusinessType(BusinessType::IronStore);
        $user = User::factory()->create(['role' => UserRole::Manager]);
        [$category, $unit] = $this->seedProductPrerequisites();

        $response = $this->actingAs($user)->post(route('inventory.products.store'), [
            'product_category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Angle Iron 2x2',
            'purchase_price' => 100,
            'sale_price' => 150,
            'is_active' => 1,
        ]);

        $response->assertRedirect();

        $product = Product::query()->where('name', 'Angle Iron 2x2')->first();
        $this->assertNotNull($product);
        $this->assertNotSame('', $product->sku);
        $this->assertNull($product->brand);
    }

    public function test_cloth_shop_stores_optional_product_attributes(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        $user = User::factory()->create(['role' => UserRole::Manager]);
        [$category, $unit] = $this->seedProductPrerequisites();

        $this->actingAs($user)->post(route('inventory.products.store'), [
            'product_category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Cotton Shirt',
            'sku' => 'SHIRT-001',
            'barcode' => '8901234567890',
            'brand' => 'UrbanWear',
            'color' => 'Navy',
            'size' => 'L',
            'purchase_price' => 500,
            'sale_price' => 900,
            'is_active' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('products', [
            'sku' => 'SHIRT-001',
            'barcode' => '8901234567890',
            'brand' => 'UrbanWear',
            'color' => 'Navy',
            'size' => 'L',
        ]);
    }

    protected function setBusinessType(BusinessType $type): void
    {
        BusinessConfiguration::query()->create([
            'business_name' => 'Test Shop',
            'business_type' => $type,
            'currency' => 'PKR',
        ]);
    }

    /**
     * @return array{0: ProductCategory, 1: Unit}
     */
    protected function seedProductPrerequisites(): array
    {
        $category = ProductCategory::query()->create(['name' => 'General', 'slug' => 'general']);
        $unit = Unit::query()->create(['name' => 'Piece', 'abbreviation' => 'pc']);

        return [$category, $unit];
    }
}
