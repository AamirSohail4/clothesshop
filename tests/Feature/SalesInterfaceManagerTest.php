<?php

namespace Tests\Feature;

use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Models\BusinessConfiguration;
use App\Models\User;
use App\Services\Sales\SalesInterfaceManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesInterfaceManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_iron_store_loads_invoice_sales_views(): void
    {
        $this->setBusinessType(BusinessType::IronStore);
        $manager = app(SalesInterfaceManager::class);

        $this->assertSame('iron_store', $manager->current());
        $this->assertFalse($manager->isPos());
        $this->assertSame('sales.interfaces.iron_store.create', $manager->view('create'));
        $this->assertSame('sales.interfaces.iron_store.form', $manager->view('form'));
    }

    public function test_cloth_shop_loads_cloth_pos_views(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        $manager = app(SalesInterfaceManager::class);

        $this->assertTrue($manager->isPos());
        $this->assertSame('sales.interfaces.cloth_shop.create', $manager->view('create'));
        $this->assertSame('sales.interfaces.cloth_shop.form', $manager->view('form'));
    }

    public function test_bakery_loads_bakery_pos_views(): void
    {
        $this->setBusinessType(BusinessType::Bakery);
        $manager = app(SalesInterfaceManager::class);

        $this->assertTrue($manager->isPos());
        $this->assertSame('sales.interfaces.bakery.create', $manager->view('create'));
    }

    public function test_sales_create_page_uses_cloth_pos_for_cloth_shop(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        $user = User::factory()->create(['role' => UserRole::Manager]);

        $response = $this->actingAs($user)->get(route('sales.create'));

        $response->assertOk();
        $response->assertSee('Cloth POS', false);
        $response->assertSee('pos-interface--cloth-shop', false);
    }

    public function test_sales_create_page_uses_invoice_ui_for_iron_store(): void
    {
        $this->setBusinessType(BusinessType::IronStore);
        $user = User::factory()->create(['role' => UserRole::Manager]);

        $response = $this->actingAs($user)->get(route('sales.create'));

        $response->assertOk();
        $response->assertSee(__('sales.new_sale', [], 'en'), false);
        $response->assertDontSee('pos-interface--cloth-shop', false);
    }

    protected function setBusinessType(BusinessType $type): void
    {
        BusinessConfiguration::query()->create([
            'business_name' => 'Test Shop',
            'business_type' => $type,
            'currency' => 'PKR',
        ]);
    }
}
