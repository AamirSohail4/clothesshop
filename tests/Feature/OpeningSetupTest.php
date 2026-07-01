<?php

namespace Tests\Feature;

use App\Enums\OpeningSetupStatus;
use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Models\Customer;
use App\Models\JournalTransaction;
use App\Models\OpeningSetup;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OpeningSetup\OpeningSetupService;
use App\Services\Reports\DailyCashReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpeningSetupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_admin_can_save_steps_and_complete_opening_setup(): void
    {
        $warehouse = Warehouse::query()->create([
            'name' => 'Main',
            'code' => 'MAIN',
            'is_default' => true,
            'is_active' => true,
        ]);

        $category = ProductCategory::query()->create(['name' => 'Iron', 'slug' => 'iron']);
        $unit = Unit::query()->create(['name' => 'Ton', 'abbreviation' => 'ton']);

        $product = Product::query()->create([
            'product_category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Test Steel',
            'sku' => 'TST-01',
            'purchase_price' => 1000,
            'sale_price' => 1200,
            'is_active' => true,
        ]);

        $customer = Customer::query()->create(['name' => 'Opening Customer']);
        $supplier = Supplier::query()->create(['name' => 'Opening Supplier']);

        $service = app(OpeningSetupService::class);
        $setup = $service->current();

        $service->saveStep($setup, 1, ['go_live_date' => '2026-06-01']);
        $service->saveStep($setup->fresh(), 2, ['opening_cash' => 5000]);
        $service->saveStep($setup->fresh(), 3, ['opening_bank' => 20000]);
        $service->saveStep($setup->fresh(), 4, [
            'stock_lines' => [
                ['product_id' => $product->id, 'warehouse_id' => $warehouse->id, 'quantity' => 2, 'unit_id' => $unit->id],
            ],
        ]);
        $service->saveStep($setup->fresh(), 5, [
            'customer_lines' => [
                ['customer_id' => $customer->id, 'amount' => 1500],
            ],
        ]);
        $service->saveStep($setup->fresh(), 6, [
            'supplier_lines' => [
                ['supplier_id' => $supplier->id, 'amount' => 800],
            ],
        ]);
        $service->saveStep($setup->fresh(), 7, [
            'loan_lines' => [
                ['description' => 'Shop loan', 'amount' => 1000, 'direction' => 'payable'],
            ],
        ]);
        $service->saveStep($setup->fresh(), 8, [
            'fixed_asset_lines' => [
                ['description' => 'Weighbridge', 'amount' => 3000],
            ],
        ]);

        $completed = $service->complete($setup->fresh());

        $this->assertTrue($completed->isCompleted());
        $this->assertSame(OpeningSetupStatus::Completed, $completed->status);
        $this->assertSame(1500.0, (float) $customer->fresh()->balance);
        $this->assertSame(800.0, (float) $supplier->fresh()->balance);
        $this->assertSame(2.0, app(\App\Services\StockService::class)->getAvailableQuantity($product->id, $warehouse->id));

        $journal = JournalTransaction::query()->where('description', OpeningSetup::OPENING_BALANCE_LABEL)->first();
        $this->assertNotNull($journal);

        $cashBalance = app(DailyCashReportService::class)->cashBalanceAtEndOf(now()->parse('2026-06-01'));
        $this->assertSame(5000.0, $cashBalance);
    }

    public function test_completed_setup_blocks_new_draft_completion(): void
    {
        $service = app(OpeningSetupService::class);
        $setup = $service->current();

        $service->saveStep($setup, 1, ['go_live_date' => '2026-06-01']);
        $service->saveStep($setup->fresh(), 2, ['opening_cash' => 100]);
        $service->saveStep($setup->fresh(), 3, ['opening_bank' => 0]);
        $service->complete($setup->fresh());

        $this->expectException(\RuntimeException::class);
        $service->complete($service->current());
    }

    public function test_can_skip_optional_loan_step_without_validation_errors(): void
    {
        $service = app(OpeningSetupService::class);
        $setup = $service->current();

        $service->saveStep($setup, 1, ['go_live_date' => '2026-06-01']);
        $service->saveStep($setup->fresh(), 2, ['opening_cash' => 0]);
        $service->saveStep($setup->fresh(), 3, ['opening_bank' => 0]);
        $service->saveStep($setup->fresh(), 4, ['stock_lines' => []]);
        $service->saveStep($setup->fresh(), 5, ['customer_lines' => []]);
        $service->saveStep($setup->fresh(), 6, ['supplier_lines' => []]);

        $response = $this->post(route('settings.opening-setup.step'), [
            'step' => 7,
            'skip_step' => 1,
            'loan_lines' => [
                ['description' => '', 'amount' => '', 'direction' => 'payable'],
            ],
        ]);

        $response->assertRedirect(route('settings.opening-setup.wizard', ['step' => 8]));
        $this->assertSame([], $setup->fresh()->loan_lines);
    }

    public function test_opening_setup_wizard_requires_admin(): void
    {
        $user = User::factory()->create(['role' => \App\Enums\UserRole::Manager]);
        $this->actingAs($user);

        $this->get(route('settings.opening-setup.wizard'))->assertForbidden();
    }
}
