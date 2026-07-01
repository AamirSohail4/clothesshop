<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_return_lines', function (Blueprint $table) {
            $table->foreignId('sale_item_id')
                ->nullable()
                ->after('sale_return_id')
                ->constrained('sale_items')
                ->nullOnDelete();
            $table->string('product_name')->nullable()->after('product_id');
            $table->string('product_sku', 50)->nullable()->after('product_name');
            $table->foreignId('unit_id')
                ->nullable()
                ->after('product_sku')
                ->constrained('units')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sale_return_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sale_item_id');
            $table->dropConstrainedForeignId('unit_id');
            $table->dropColumn(['product_name', 'product_sku']);
        });
    }
};
