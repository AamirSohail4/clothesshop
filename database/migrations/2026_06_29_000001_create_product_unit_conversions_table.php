<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_unit_conversions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained();
            $table->decimal('units_per_stock', 16, 6);
            $table->decimal('sale_price', 12, 2)->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'unit_id']);
        });

        DB::table('products')
            ->whereNotNull('sale_unit_id')
            ->whereColumn('sale_unit_id', '!=', 'unit_id')
            ->where('sale_unit_factor', '>', 1)
            ->orderBy('id')
            ->get()
            ->each(function (object $product) {
                DB::table('product_unit_conversions')->insert([
                    'product_id' => $product->id,
                    'unit_id' => $product->sale_unit_id,
                    'units_per_stock' => $product->sale_unit_factor,
                    'sale_price' => $product->sale_unit_price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_unit_conversions');
    }
};
