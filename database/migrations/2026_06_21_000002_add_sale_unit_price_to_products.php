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
            $table->decimal('sale_unit_price', 15, 2)
                ->nullable()
                ->after('sale_price');
        });

        DB::table('products')
            ->whereNotNull('sale_unit_id')
            ->where('sale_unit_factor', '>', 1)
            ->whereNull('sale_unit_price')
            ->update([
                'sale_unit_price' => DB::raw('ROUND(sale_price / sale_unit_factor, 2)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('sale_unit_price');
        });
    }
};
