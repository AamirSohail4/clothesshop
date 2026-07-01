<?php

namespace Tests\Feature;

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Enums\SaleStatus;
use App\Models\Account;
use App\Models\Customer;
use App\Models\DailyCashClose;
use App\Models\Expense;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\Reports\DailyCashCloseService;
use App\Services\Reports\DailyCashReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyCashReportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_receipt_allocations_are_not_counted_as_cash_sales(): void
    {
        $user = User::factory()->create();
        $warehouse = Warehouse::query()->create([
            'name' => 'Main',
            'code' => 'MAIN',
            'is_default' => true,
        ]);
        $customer = Customer::query()->create(['name' => 'Test Customer']);
        $sale = Sale::query()->create([
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'sale_date' => today(),
            'status' => SaleStatus::Confirmed,
            'payment_mode' => PaymentMode::Cash,
            'grand_total' => 1000,
            'paid_amount' => 0,
            'balance_due' => 1000,
            'created_by' => $user->id,
        ]);

        Payment::query()->create([
            'number' => 'PAY-TEST-001',
            'party_type' => PartyType::Customer,
            'party_id' => $customer->id,
            'amount' => 500,
            'mode' => PaymentMode::Cash,
            'payment_date' => today(),
            'created_by' => $user->id,
        ]);

        SalePayment::query()->create([
            'sale_id' => $sale->id,
            'payment_number' => 'SPAY-TEST-001',
            'amount' => 500,
            'payment_mode' => PaymentMode::Cash,
            'payment_date' => today(),
            'notes' => 'Receipt PAY-TEST-001',
            'created_by' => $user->id,
        ]);

        SalePayment::query()->create([
            'sale_id' => $sale->id,
            'payment_number' => 'SPAY-TEST-002',
            'amount' => 200,
            'payment_mode' => PaymentMode::Cash,
            'payment_date' => today(),
            'notes' => 'Cash sale',
            'created_by' => $user->id,
        ]);

        $report = app(DailyCashReportService::class)->build(today());

        $this->assertSame(500.0, $report['summary']['customer_recoveries']);
        $this->assertSame(200.0, $report['summary']['cash_sales']);
        $this->assertSame(700.0, $report['totals']['cash_in']);
        $this->assertCount(2, $report['cash_in']);
        $this->assertSame('in', $report['cash_in'][0]['direction']);
    }

    public function test_excel_rows_use_side_by_side_columns(): void
    {
        $customer = Customer::query()->create(['name' => 'Excel Customer']);

        Payment::query()->create([
            'number' => 'PAY-EXCEL-001',
            'party_type' => PartyType::Customer,
            'party_id' => $customer->id,
            'amount' => 100,
            'mode' => PaymentMode::Cash,
            'payment_date' => today(),
            'created_by' => User::factory()->create()->id,
        ]);

        Expense::query()->create([
            'expense_date' => today(),
            'amount' => 40,
            'category' => 'Tea',
            'payment_method' => 'cash',
            'description' => 'Tea expense',
            'created_by' => User::factory()->create()->id,
        ]);

        $service = app(DailyCashReportService::class);
        $report = $service->build(today());
        $rows = $service->excelRows($report);

        $this->assertSame(['Cash received', 'Amount', 'Cash paid out', 'Amount'], $rows[5]);

        $detailRow = collect($rows)->first(fn (array $row) => str_contains((string) ($row[2] ?? ''), 'Shop expense'));

        $this->assertNotNull($detailRow);
        $this->assertSame('100.00', $detailRow[1]);
        $this->assertSame('40.00', $detailRow[3]);
    }
}
