<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_cash_closes', function (Blueprint $table) {
            $table->id();
            $table->date('closing_date')->unique();
            $table->decimal('opening_cash', 15, 2);
            $table->decimal('total_cash_in', 15, 2);
            $table->decimal('total_cash_out', 15, 2);
            $table->decimal('book_closing_cash', 15, 2);
            $table->decimal('counted_cash', 15, 2);
            $table->decimal('variance', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('journal_transaction_id')->nullable()->constrained('journal_transactions')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        if (Schema::hasTable('accounts') && ! DB::table('accounts')->where('code', 'cash_over_short')->exists()) {
            $now = now();

            DB::table('accounts')->insert([
                'code' => 'cash_over_short',
                'name' => 'Cash Over / Short',
                'type' => 'expense',
                'opening_balance' => 0,
                'current_balance' => 0,
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_cash_closes');

        if (Schema::hasTable('accounts')) {
            DB::table('accounts')->where('code', 'cash_over_short')->delete();
        }
    }
};
