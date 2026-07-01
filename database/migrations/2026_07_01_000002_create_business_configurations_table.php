<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('business_name');
            $table->string('business_type', 30)->default('iron_store');
            $table->string('logo')->nullable();
            $table->string('currency', 10)->default('PKR');
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_configurations');
    }
};
