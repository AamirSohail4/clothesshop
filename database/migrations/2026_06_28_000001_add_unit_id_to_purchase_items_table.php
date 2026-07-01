<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->foreignId('unit_id')
                ->nullable()
                ->after('quantity')
                ->constrained('units')
                ->nullOnDelete();
        });

        DB::table('purchase_items')
            ->join('products', 'purchase_items.product_id', '=', 'products.id')
            ->whereNull('purchase_items.unit_id')
            ->update([
                'purchase_items.unit_id' => DB::raw('products.unit_id'),
            ]);
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_id');
        });
    }
};
