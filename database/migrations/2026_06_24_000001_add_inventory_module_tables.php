<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'current_stock')) {
                $table->decimal('current_stock', 15, 3)->default(0)->after('min_stock');
            }
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('warehouse_id')->constrained();
            $table->decimal('old_quantity', 15, 3);
            $table->decimal('new_quantity', 15, 3);
            $table->decimal('difference', 15, 3);
            $table->string('reason');
            $table->foreignId('stock_movement_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
        });

        if (Schema::hasTable('stock_movements')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                if (! $this->indexExists('stock_movements', 'stock_movements_product_id_moved_at_index')) {
                    $table->index(['product_id', 'moved_at']);
                }
            });
        }

        DB::table('products')->update([
            'current_stock' => DB::raw('COALESCE((SELECT SUM(quantity) FROM stock_levels WHERE stock_levels.product_id = products.id), 0)'),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'current_stock')) {
                $table->dropColumn('current_stock');
            }
        });
    }

    protected function indexExists(string $table, string $index): bool
    {
        $indexes = DB::select("SHOW INDEX FROM {$table} WHERE Key_name = ?", [$index]);

        return count($indexes) > 0;
    }
};
