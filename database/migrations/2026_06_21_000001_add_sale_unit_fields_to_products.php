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
            $table->foreignId('sale_unit_id')
                ->nullable()
                ->after('unit_id')
                ->constrained('units')
                ->nullOnDelete();
            $table->decimal('sale_unit_factor', 15, 4)
                ->default(1)
                ->after('sale_unit_id');
        });

        $kgId = DB::table('units')->where('abbreviation', 'kg')->value('id');
        $tonId = DB::table('units')->where('abbreviation', 'ton')->value('id');

        if ($kgId && $tonId) {
            DB::table('products')
                ->where('unit_id', $tonId)
                ->update([
                    'sale_unit_id' => $kgId,
                    'sale_unit_factor' => 1000,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sale_unit_id');
            $table->dropColumn('sale_unit_factor');
        });
    }
};
