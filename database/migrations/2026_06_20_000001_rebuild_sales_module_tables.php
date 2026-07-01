<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dropLegacySalesDependencies();

        Schema::dropIfExists('sale_lines');
        Schema::dropIfExists('sales');

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('sale_number', 50)->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained();
            $table->date('sale_date');
            $table->date('due_date')->nullable();
            $table->string('status', 30)->default('draft');
            $table->string('payment_status', 30)->default('unpaid');
            $table->string('payment_mode', 30)->default('cash');
            $table->char('currency', 3)->default('PKR');
            $table->decimal('exchange_rate', 12, 6)->default(1);
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('discount_percent', 8, 4)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('tax_percent', 8, 4)->default(0);
            $table->decimal('shipping_amount', 15, 2)->default(0);
            $table->decimal('grand_total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);
            $table->string('customer_reference', 100)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index('sale_date');
            $table->index('status');
            $table->index('payment_status');
            $table->index(['customer_id', 'sale_date']);
            $table->index(['warehouse_id', 'sale_date']);
            $table->index('due_date');
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('line_number')->default(1);
            $table->foreignId('product_id')->constrained();
            $table->string('product_name');
            $table->string('product_sku', 50);
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('discount_amount', 15, 2)->default(0);
            $table->decimal('tax_amount', 15, 2)->default(0);
            $table->decimal('line_total', 15, 2);
            $table->decimal('cost_price', 15, 2)->default(0);
            $table->decimal('delivered_quantity', 15, 3)->default(0);
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sale_id', 'line_number']);
            $table->index('product_id');
        });

        Schema::create('sale_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('payment_number', 50)->unique();
            $table->decimal('amount', 15, 2);
            $table->string('payment_mode', 30)->default('cash');
            $table->date('payment_date');
            $table->string('reference_no', 100)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sale_id', 'payment_date']);
            $table->index('payment_date');
            $table->index('payment_mode');
        });

        Schema::create('sale_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['sale_id', 'created_at']);
            $table->index('to_status');
        });

        Schema::create('sale_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->string('note_type', 30)->default('internal');
            $table->text('content');
            $table->boolean('is_pinned')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['sale_id', 'note_type']);
            $table->index(['sale_id', 'is_pinned']);
        });

        $this->restoreSalesForeignKeys();
    }

    public function down(): void
    {
        $this->dropLegacySalesDependencies();

        Schema::dropIfExists('sale_notes');
        Schema::dropIfExists('sale_status_history');
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained();
            $table->date('sale_date');
            $table->string('status')->default('draft');
            $table->string('payment_mode')->default('cash');
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();

            $table->index('sale_date');
            $table->index('status');
        });

        Schema::create('sale_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->decimal('quantity', 15, 3);
            $table->decimal('unit_price', 15, 2);
            $table->decimal('line_total', 15, 2);
            $table->decimal('delivered_quantity', 15, 3)->default(0);
            $table->timestamps();
        });

        $this->restoreSalesForeignKeys();
    }

    protected function dropLegacySalesDependencies(): void
    {
        if (Schema::hasTable('delivery_challans')) {
            Schema::table('delivery_challans', function (Blueprint $table) {
                $table->dropForeign(['sale_id']);
            });
        }

        if (Schema::hasTable('quotations')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->dropForeign(['converted_sale_id']);
            });
        }

        if (Schema::hasTable('sale_returns')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                $table->dropForeign(['sale_id']);
            });
        }
    }

    protected function restoreSalesForeignKeys(): void
    {
        if (Schema::hasTable('delivery_challans') && Schema::hasTable('sales')) {
            Schema::table('delivery_challans', function (Blueprint $table) {
                $table->foreign('sale_id')->references('id')->on('sales')->cascadeOnDelete();
            });
        }

        if (Schema::hasTable('quotations') && Schema::hasTable('sales')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->foreign('converted_sale_id')->references('id')->on('sales')->nullOnDelete();
            });
        }

        if (Schema::hasTable('sale_returns') && Schema::hasTable('sales')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                $table->foreign('sale_id')->references('id')->on('sales')->nullOnDelete();
            });
        }
    }
};
