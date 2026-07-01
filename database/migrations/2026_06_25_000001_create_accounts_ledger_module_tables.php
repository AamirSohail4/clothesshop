<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ledger_entries') && Schema::hasColumn('ledger_entries', 'party_type')) {
            Schema::rename('ledger_entries', 'party_ledger_entries');
        }

        Schema::create('customer_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('balance', 15, 2)->default(0);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description');
            $table->date('entry_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'entry_date']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('supplier_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained()->cascadeOnDelete();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('balance', 15, 2)->default(0);
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description');
            $table->date('entry_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['supplier_id', 'entry_date']);
            $table->index(['reference_type', 'reference_id']);
        });

        if (Schema::hasTable('party_ledger_entries')) {
            DB::table('party_ledger_entries')
                ->where('party_type', 'customer')
                ->orderBy('id')
                ->chunk(500, function ($rows) {
                    foreach ($rows as $row) {
                        DB::table('customer_ledger')->insert([
                            'customer_id' => $row->party_id,
                            'debit' => $row->debit,
                            'credit' => $row->credit,
                            'balance' => $row->balance_after,
                            'reference_type' => $row->reference_type,
                            'reference_id' => $row->reference_id,
                            'description' => $row->narration,
                            'entry_date' => $row->entry_date,
                            'created_by' => $row->created_by,
                            'created_at' => $row->created_at,
                            'updated_at' => $row->updated_at,
                        ]);
                    }
                });

            DB::table('party_ledger_entries')
                ->where('party_type', 'supplier')
                ->orderBy('id')
                ->chunk(500, function ($rows) {
                    foreach ($rows as $row) {
                        DB::table('supplier_ledger')->insert([
                            'supplier_id' => $row->party_id,
                            'debit' => $row->debit,
                            'credit' => $row->credit,
                            'balance' => $row->balance_after,
                            'reference_type' => $row->reference_type,
                            'reference_id' => $row->reference_id,
                            'description' => $row->narration,
                            'entry_date' => $row->entry_date,
                            'created_by' => $row->created_by,
                            'created_at' => $row->created_at,
                            'updated_at' => $row->updated_at,
                        ]);
                    }
                });

            Schema::dropIfExists('party_ledger_entries');
        }

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('type');
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->decimal('current_balance', 15, 2)->default(0);
            $table->boolean('is_system')->default(false);
            $table->timestamps();

            $table->index('type');
        });

        Schema::create('journal_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference_type');
            $table->unsignedBigInteger('reference_id');
            $table->string('description');
            $table->date('entry_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
            $table->index('entry_date');
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained();
            $table->string('type');
            $table->decimal('amount', 15, 2);
            $table->string('reference_type');
            $table->unsignedBigInteger('reference_id');
            $table->string('description');
            $table->date('entry_date');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['account_id', 'entry_date']);
            $table->index(['reference_type', 'reference_id']);
            $table->index('type');
            $table->index('entry_date');
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('expense_date');
            $table->decimal('amount', 15, 2);
            $table->string('category');
            $table->string('payment_method')->default('cash');
            $table->string('description');
            $table->string('reference_number')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('expense_date');
        });

        $now = now();

        DB::table('accounts')->insert([
            ['code' => 'cash', 'name' => 'Cash', 'type' => 'asset', 'opening_balance' => 0, 'current_balance' => 0, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'bank', 'name' => 'Bank', 'type' => 'asset', 'opening_balance' => 0, 'current_balance' => 0, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'customer', 'name' => 'Customer (Accounts Receivable)', 'type' => 'asset', 'opening_balance' => 0, 'current_balance' => 0, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'supplier', 'name' => 'Supplier (Accounts Payable)', 'type' => 'liability', 'opening_balance' => 0, 'current_balance' => 0, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'sales', 'name' => 'Sales Income', 'type' => 'income', 'opening_balance' => 0, 'current_balance' => 0, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'purchase', 'name' => 'Purchase Expense', 'type' => 'expense', 'opening_balance' => 0, 'current_balance' => 0, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'expense', 'name' => 'Operating Expenses', 'type' => 'expense', 'opening_balance' => 0, 'current_balance' => 0, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('ledger_entries');
        Schema::dropIfExists('journal_transactions');
        Schema::dropIfExists('accounts');
        Schema::dropIfExists('supplier_ledger');
        Schema::dropIfExists('customer_ledger');

        if (! Schema::hasTable('party_ledger_entries') && ! Schema::hasTable('ledger_entries')) {
            Schema::create('party_ledger_entries', function (Blueprint $table) {
                $table->id();
                $table->string('party_type');
                $table->unsignedBigInteger('party_id');
                $table->decimal('debit', 15, 2)->default(0);
                $table->decimal('credit', 15, 2)->default(0);
                $table->decimal('balance_after', 15, 2)->default(0);
                $table->string('narration');
                $table->string('reference_type')->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->date('entry_date');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }
};
