<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opening_setups', function (Blueprint $table) {
            $table->id();
            $table->date('go_live_date')->nullable();
            $table->decimal('opening_cash', 15, 2)->default(0);
            $table->decimal('opening_bank', 15, 2)->default(0);
            $table->json('stock_lines')->nullable();
            $table->json('customer_lines')->nullable();
            $table->json('supplier_lines')->nullable();
            $table->json('loan_lines')->nullable();
            $table->json('fixed_asset_lines')->nullable();
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->string('status', 20)->default('draft');
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        if (! Schema::hasTable('accounts')) {
            return;
        }

        $now = now();
        $accounts = [
            ['code' => 'opening_equity', 'name' => 'Opening Balance Equity', 'type' => 'liability'],
            ['code' => 'loans_payable', 'name' => 'Loans Payable', 'type' => 'liability'],
            ['code' => 'loans_receivable', 'name' => 'Loans Receivable', 'type' => 'asset'],
            ['code' => 'fixed_assets', 'name' => 'Fixed Assets', 'type' => 'asset'],
        ];

        foreach ($accounts as $account) {
            if (! DB::table('accounts')->where('code', $account['code'])->exists()) {
                DB::table('accounts')->insert([
                    'code' => $account['code'],
                    'name' => $account['name'],
                    'type' => $account['type'],
                    'opening_balance' => 0,
                    'current_balance' => 0,
                    'is_system' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('opening_setups');

        if (Schema::hasTable('accounts')) {
            DB::table('accounts')->whereIn('code', [
                'opening_equity',
                'loans_payable',
                'loans_receivable',
                'fixed_assets',
            ])->delete();
        }
    }
};
