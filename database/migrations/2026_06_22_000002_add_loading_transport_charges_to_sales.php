<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('loading_charges', 15, 2)->default(0)->after('shipping_amount');
            $table->decimal('transport_charges', 15, 2)->default(0)->after('loading_charges');
        });

        DB::table('sales')
            ->where('shipping_amount', '>', 0)
            ->update(['loading_charges' => DB::raw('shipping_amount')]);
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['loading_charges', 'transport_charges']);
        });
    }
};
