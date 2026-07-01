<?php

namespace Database\Seeders;
use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Illuminate\Database\Seeder;
class IronStoreSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('SEED_ADMIN_PASSWORD');

        if ($adminPassword || ! app()->environment('production')) {
            User::query()->updateOrCreate(
                ['email' => env('SEED_ADMIN_EMAIL', 'admin@ironstore.com')],
                [
                    'name' => env('SEED_ADMIN_NAME', 'Admin'),
                    'password' => $adminPassword ?: 'password',
                    'role' => UserRole::Admin,
                ],
            );
        }

        $this->seedReferenceData();
    }

    protected function seedReferenceData(): void
    {
        $units = [
            ['name' => 'Kilogram', 'abbreviation' => 'kg'],
            ['name' => 'Ton', 'abbreviation' => 'ton'],
            ['name' => 'Bag', 'abbreviation' => 'bag'],
            ['name' => 'Cubic Feet', 'abbreviation' => 'cft'],
            ['name' => 'Piece', 'abbreviation' => 'pc'],
        ];

        foreach ($units as $unit) {
            Unit::query()->updateOrCreate(['abbreviation' => $unit['abbreviation']], $unit);
        }

        $categories = [
            ['name' => 'Iron / Sarya', 'slug' => 'iron'],
            ['name' => 'Cement', 'slug' => 'cement'],
            ['name' => 'Bujri / Sand', 'slug' => 'bujri'],
            ['name' => 'Other', 'slug' => 'other'],
        ];

        foreach ($categories as $category) {
            ProductCategory::query()->updateOrCreate(['slug' => $category['slug']], $category);
        }

        Warehouse::query()->updateOrCreate(
            ['code' => 'MAIN'],
            [
                'name' => 'Main Store',
                'address' => 'Main warehouse',
                'is_default' => true,
                'is_active' => true,
            ],
        );

        Customer::query()->updateOrCreate(
            ['phone' => '0000000000'],
            [
                'name' => 'Walk-in Customer',
                'email' => null,
                'address' => null,
                'credit_limit' => 0,
                'opening_balance' => 0,
                'balance' => 0,
                'is_active' => true,
            ],
        );

        Supplier::query()->updateOrCreate(
            ['name' => 'General Supplier'],
            [
                'phone' => '03001234567',
                'opening_balance' => 0,
                'balance' => 0,
                'is_active' => true,
            ],
        );

        $bag = Unit::query()->where('abbreviation', 'bag')->first();
        $ton = Unit::query()->where('abbreviation', 'ton')->first();
        $kg = Unit::query()->where('abbreviation', 'kg')->first();
        $cft = Unit::query()->where('abbreviation', 'cft')->first();
        $pc = Unit::query()->where('abbreviation', 'pc')->first();

        $iron = ProductCategory::query()->where('slug', 'iron')->first();
        $cement = ProductCategory::query()->where('slug', 'cement')->first();
        $bujri = ProductCategory::query()->where('slug', 'bujri')->first();

        $products = [
            ['category' => $iron, 'unit' => $ton, 'sale_unit' => $kg, 'sale_unit_factor' => 1000, 'name' => 'Sarya 10mm', 'sku' => 'SRY-10', 'purchase_price' => 220000, 'sale_price' => 235000, 'sale_unit_price' => 235, 'min_stock' => 1],
            ['category' => $iron, 'unit' => $ton, 'sale_unit' => $kg, 'sale_unit_factor' => 1000, 'name' => 'Sarya 12mm', 'sku' => 'SRY-12', 'purchase_price' => 215000, 'sale_price' => 230000, 'sale_unit_price' => 230, 'min_stock' => 1],
            ['category' => $iron, 'unit' => $ton, 'sale_unit' => $kg, 'sale_unit_factor' => 1000, 'name' => 'Sarya 16mm', 'sku' => 'SRY-16', 'purchase_price' => 210000, 'sale_price' => 225000, 'sale_unit_price' => 225, 'min_stock' => 1],
            ['category' => $cement, 'unit' => $bag, 'sale_unit' => null, 'sale_unit_factor' => 1, 'name' => 'Maple Cement 50kg', 'sku' => 'CEM-MAP', 'purchase_price' => 1150, 'sale_price' => 1250, 'min_stock' => 50],
            ['category' => $cement, 'unit' => $bag, 'sale_unit' => null, 'sale_unit_factor' => 1, 'name' => 'DG Cement 50kg', 'sku' => 'CEM-DG', 'purchase_price' => 1100, 'sale_price' => 1200, 'min_stock' => 50],
            ['category' => $bujri, 'unit' => $cft, 'sale_unit' => null, 'sale_unit_factor' => 1, 'name' => 'Local Bujri', 'sku' => 'BUJ-LOC', 'purchase_price' => 90, 'sale_price' => 110, 'min_stock' => 100],
            ['category' => $bujri, 'unit' => $cft, 'sale_unit' => null, 'sale_unit_factor' => 1, 'name' => 'Chenab Sand', 'sku' => 'SND-CHN', 'purchase_price' => 120, 'sale_price' => 140, 'min_stock' => 100],
            ['category' => $bujri, 'unit' => $pc, 'sale_unit' => null, 'sale_unit_factor' => 1, 'name' => 'Red Brick', 'sku' => 'BRK-RED', 'purchase_price' => 14, 'sale_price' => 18, 'min_stock' => 500],
        ];

        foreach ($products as $product) {
            Product::query()->updateOrCreate(
                ['sku' => $product['sku']],
                [
                    'product_category_id' => $product['category']->id,
                    'unit_id' => $product['unit']->id,
                    'sale_unit_id' => $product['sale_unit']?->id,
                    'sale_unit_factor' => $product['sale_unit_factor'],
                    'name' => $product['name'],
                    'purchase_price' => $product['purchase_price'],
                    'sale_price' => $product['sale_price'],
                    'sale_unit_price' => $product['sale_unit_price'] ?? null,
                    'min_stock' => $product['min_stock'],
                    'is_active' => true,
                ],
            );
        }

        $this->seedOpeningStock();
    }

    protected function seedOpeningStock(): void
    {
        $warehouse = Warehouse::query()->where('code', 'MAIN')->first();

        if (! $warehouse) {
            return;
        }

        $stockService = app(StockService::class);
        $opening = [
            'CEM-DG' => 500,
            'CEM-MAP' => 300,
            'BUJ-LOC' => 200,
            'SRY-10' => 2,
        ];

        foreach ($opening as $sku => $quantity) {
            $product = Product::query()->where('sku', $sku)->first();

            if (! $product || $stockService->getAvailableQuantity($product->id, $warehouse->id) > 0) {
                continue;
            }

            $stockService->increase(
                $product,
                $warehouse,
                $quantity,
                StockMovementType::Adjustment,
                null,
                'Opening stock (seed)',
            );
        }
    }
}
