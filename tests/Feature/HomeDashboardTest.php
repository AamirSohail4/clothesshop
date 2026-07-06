<?php

namespace Tests\Feature;

use App\Enums\BusinessType;
use App\Models\BusinessConfiguration;
use App\Services\Erp\ErpModuleManagementService;
use App\Services\Home\HomeDashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_iron_store_dashboard_shows_sales_purchase_stock_cards(): void
    {
        $this->setBusinessType(BusinessType::IronStore);
        app(ErpModuleManagementService::class)->syncEnabled([
            'sales', 'purchases', 'inventory', 'settings',
        ]);

        $cards = app(HomeDashboardService::class)->cards();

        $this->assertCount(3, $cards);
        $this->assertSame('home.today_sales', $cards[0]['label_key']);
        $this->assertSame('home.purchases', $cards[1]['label_key']);
        $this->assertSame('home.stock', $cards[2]['label_key']);
    }

    public function test_bakery_dashboard_uses_bakery_labels(): void
    {
        $this->setBusinessType(BusinessType::Bakery);
        app(ErpModuleManagementService::class)->syncEnabled([
            'sales', 'accounts', 'settings',
        ]);

        $cards = app(HomeDashboardService::class)->cards();

        $this->assertCount(3, $cards);
        $this->assertSame('home.today_orders', $cards[0]['label_key']);
        $this->assertSame('home.cash', $cards[1]['label_key']);
        $this->assertSame('home.best_seller', $cards[2]['label_key']);
    }

    public function test_disabled_modules_are_excluded_but_minimum_three_cards_shown(): void
    {
        $this->setBusinessType(BusinessType::IronStore);
        app(ErpModuleManagementService::class)->syncEnabled(['sales', 'settings']);

        $cards = app(HomeDashboardService::class)->cards();

        $this->assertCount(3, $cards);
        $this->assertSame('home.today_sales', $cards[0]['label_key']);
    }

    public function test_cloth_shop_layout_uses_cloth_shop_cards_not_purchases(): void
    {
        $this->setBusinessType(BusinessType::ClothShop);
        app(ErpModuleManagementService::class)->syncEnabled([
            'sales', 'purchases', 'inventory', 'customers', 'settings',
        ]);

        $labelKeys = collect(app(HomeDashboardService::class)->cards())->pluck('label_key')->all();

        $this->assertSame(
            ['home.today_sales', 'home.low_stock', 'home.customers'],
            $labelKeys
        );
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
