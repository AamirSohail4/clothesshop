<?php

namespace Tests\Feature;

use App\Enums\PartyType;
use App\Enums\PaymentMode;
use App\Models\Account;
use App\Models\Customer;
use App\Models\DailyCashClose;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\User;
use App\Services\Accounting\AccountingService;
use App\Services\Accounting\ExpenseService;
use App\Services\Reports\DailyCashCloseService;
use App\Services\Reports\DailyCashReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyCashCloseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_close_with_matching_count_posts_no_variance_journal(): void
    {
        $customer = Customer::query()->create(['name' => 'Cash Customer']);
        $payment = Payment::query()->create([
            'number' => 'PAY-CLOSE-001',
            'party_type' => PartyType::Customer,
            'party_id' => $customer->id,
            'amount' => 500,
            'mode' => PaymentMode::Cash,
            'payment_date' => today(),
            'created_by' => auth()->id(),
        ]);
        app(AccountingService::class)->recordCustomerPayment($payment);

        $report = app(DailyCashReportService::class)->build(today());
        $bookClosing = $report['summary']['closing_cash'];

        $close = app(DailyCashCloseService::class)->close(today(), $bookClosing);

        $this->assertSame($bookClosing, (float) $close->counted_cash);
        $this->assertSame(0.0, (float) $close->variance);
        $this->assertNull($close->journal_transaction_id);
    }

    public function test_close_with_shortage_posts_journal_and_matches_ledger_cash(): void
    {
        $customer = Customer::query()->create(['name' => 'Short Customer']);
        $payment = Payment::query()->create([
            'number' => 'PAY-CLOSE-002',
            'party_type' => PartyType::Customer,
            'party_id' => $customer->id,
            'amount' => 1000,
            'mode' => PaymentMode::Cash,
            'payment_date' => today(),
            'created_by' => auth()->id(),
        ]);
        app(AccountingService::class)->recordCustomerPayment($payment);

        $reportService = app(DailyCashReportService::class);
        $bookClosing = $reportService->build(today())['summary']['closing_cash'];
        $counted = $bookClosing - 50;

        $close = app(DailyCashCloseService::class)->close(today(), $counted);

        $this->assertSame(-50.0, (float) $close->variance);
        $this->assertNotNull($close->journal_transaction_id);
        $this->assertSame($counted, $reportService->cashBalanceAtEndOf(today()));
    }

    public function test_close_with_surplus_posts_journal_and_matches_ledger_cash(): void
    {
        Account::query()->where('code', 'cash')->update([
            'opening_balance' => 500,
            'current_balance' => 500,
        ]);

        app(ExpenseService::class)->record([
            'expense_date' => today()->toDateString(),
            'amount' => 100,
            'category' => 'Miscellaneous',
            'payment_method' => 'cash',
            'description' => 'Misc expense',
        ]);

        $reportService = app(DailyCashReportService::class);
        $bookClosing = $reportService->build(today())['summary']['closing_cash'];
        $counted = $bookClosing + 25;

        $close = app(DailyCashCloseService::class)->close(today(), $counted);

        $this->assertSame(25.0, (float) $close->variance);
        $this->assertSame($counted, $reportService->cashBalanceAtEndOf(today()));
    }

    public function test_reclose_reverses_previous_journal_and_applies_new_variance(): void
    {
        $customer = Customer::query()->create(['name' => 'Reclose Customer']);
        $payment = Payment::query()->create([
            'number' => 'PAY-CLOSE-003',
            'party_type' => PartyType::Customer,
            'party_id' => $customer->id,
            'amount' => 800,
            'mode' => PaymentMode::Cash,
            'payment_date' => today(),
            'created_by' => auth()->id(),
        ]);
        app(AccountingService::class)->recordCustomerPayment($payment);

        $reportService = app(DailyCashReportService::class);
        $closeService = app(DailyCashCloseService::class);
        $bookClosing = $reportService->build(today())['summary']['closing_cash'];

        $first = $closeService->close(today(), $bookClosing - 20);
        $firstJournalId = $first->journal_transaction_id;

        $second = $closeService->close(today(), $bookClosing);

        $this->assertSame(0.0, (float) $second->variance);
        $this->assertNull($second->journal_transaction_id);
        $this->assertDatabaseMissing('journal_transactions', ['id' => $firstJournalId]);
        $this->assertSame(1, DailyCashClose::query()->whereDate('closing_date', today())->count());
        $this->assertSame($bookClosing, $reportService->cashBalanceAtEndOf(today()));
    }
}
