<?php

namespace Tests\Feature;

use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Models\BusinessConfiguration;
use App\Models\ErpModuleSetting;
use App\Models\User;
use App\Services\Erp\ErpContextService;
use App\Services\Erp\ErpModuleManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErpModuleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_module_management_page(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->get(route('settings.module-management.edit'));

        $response->assertOk();
        $response->assertSee('Module Management', false);
    }

    public function test_admin_can_disable_modules(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)->put(route('settings.module-management.update'), [
            'modules' => ['sales', 'inventory', 'settings'],
        ]);

        $response->assertRedirect(route('settings.module-management.edit'));
        $this->assertDatabaseHas('erp_module_settings', [
            'module_key' => 'purchases',
            'is_enabled' => false,
        ]);
        $this->assertDatabaseHas('erp_module_settings', [
            'module_key' => 'sales',
            'is_enabled' => true,
        ]);
    }

    public function test_disabled_modules_are_hidden_on_home_page(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);
        app(ErpModuleManagementService::class)->syncEnabled(['sales', 'inventory', 'settings']);

        $response = $this->actingAs($user)->get(route('home'));

        $response->assertOk();
        $response->assertSee(__('menu.sales', [], 'en'), false);
        $response->assertDontSee(__('menu.purchases', [], 'en'), false);
        $response->assertDontSee(__('menu.suppliers', [], 'en'), false);
    }

    public function test_disabled_module_routes_remain_accessible(): void
    {
        $user = User::factory()->create(['role' => UserRole::Manager]);
        app(ErpModuleManagementService::class)->syncEnabled(['sales', 'settings']);

        $response = $this->actingAs($user)->get(route('purchases.index'));

        $response->assertOk();
    }

    public function test_cloth_shop_business_type_does_not_hide_purchases_when_enabled(): void
    {
        BusinessConfiguration::query()->create([
            'business_name' => 'Cloth Shop',
            'business_type' => BusinessType::ClothShop,
            'currency' => 'PKR',
        ]);

        ErpModuleSetting::query()->updateOrCreate(
            ['module_key' => 'purchases'],
            ['is_enabled' => true]
        );

        app(ErpModuleManagementService::class)->clearCache();

        $modules = app(ErpContextService::class)->launcherModules();

        $this->assertArrayHasKey('purchases', $modules);
    }

    public function test_sales_sidebar_shows_only_sales_links(): void
    {
        app(ErpModuleManagementService::class)->syncEnabled(['sales', 'purchases', 'reports', 'settings']);
        $user = User::factory()->create(['role' => UserRole::Manager]);

        $response = $this->actingAs($user)->get(route('sales.dashboard'));

        $response->assertOk();
        $response->assertSee(__('menu.new_sale', [], 'en'), false);
        $response->assertSee(__('menu.sales_list', [], 'en'), false);
        $response->assertDontSee(__('menu.new_purchase', [], 'en'), false);
        $response->assertDontSee(__('menu.purchase_list', [], 'en'), false);
    }

    public function test_purchase_sidebar_shows_only_purchase_links(): void
    {
        app(ErpModuleManagementService::class)->syncEnabled(['sales', 'purchases', 'settings']);
        $user = User::factory()->create(['role' => UserRole::Manager]);

        $response = $this->actingAs($user)->get(route('purchases.dashboard'));

        $response->assertOk();
        $response->assertSee(__('menu.new_purchase', [], 'en'), false);
        $response->assertDontSee(__('menu.new_sale', [], 'en'), false);
    }

    public function test_reports_sidebar_hides_purchase_analysis_when_purchases_disabled(): void
    {
        app(ErpModuleManagementService::class)->syncEnabled([
            'sales', 'inventory', 'customers', 'accounts', 'reports', 'settings',
        ]);
        $user = User::factory()->create(['role' => UserRole::Manager]);

        $response = $this->actingAs($user)->get(route('reports.profit-loss'));

        $response->assertOk();
        $response->assertDontSee(route('reports.purchases'), false);
    }

    public function test_sidebar_hides_cross_module_items_when_target_module_disabled(): void
    {
        app(ErpModuleManagementService::class)->syncEnabled([
            'sales', 'inventory', 'customers', 'accounts', 'settings',
        ]);
        $user = User::factory()->create(['role' => UserRole::Manager]);

        $response = $this->actingAs($user)->get(route('sales.dashboard'));

        $response->assertOk();
        $response->assertDontSee(route('reports.daily-cash'), false);
    }

    public function test_business_type_profile_helpers_return_ui_variants(): void
    {
        BusinessConfiguration::query()->create([
            'business_name' => 'Bakery',
            'business_type' => BusinessType::Bakery,
            'currency' => 'PKR',
        ]);

        $this->assertSame('bakery', business_sales_interface());
        $this->assertSame('bakery', business_dashboard_layout());
        $this->assertSame('bakery', business_product_form());
    }
}
