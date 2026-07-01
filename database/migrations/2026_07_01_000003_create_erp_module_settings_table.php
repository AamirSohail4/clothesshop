<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erp_module_settings', function (Blueprint $table) {
            $table->id();
            $table->string('module_key')->unique();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        $now = now();
        $defaults = config('erp_modules.defaults', []);

        foreach (config('erp_modules.manageable', []) as $moduleKey) {
            DB::table('erp_module_settings')->insert([
                'module_key' => $moduleKey,
                'is_enabled' => (bool) ($defaults[$moduleKey] ?? true),
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('erp_module_settings');
    }
};
