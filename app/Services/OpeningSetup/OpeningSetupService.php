<?php

namespace App\Services\OpeningSetup;

use App\Enums\OpeningSetupStatus;
use App\Enums\PartyType;
use App\Models\Customer;
use App\Models\OpeningSetup;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\Accounting\AccountingService;
use App\Services\LedgerService;
use App\Services\ProductUnitService;
use App\Services\StockService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class OpeningSetupService
{
    public const TOTAL_STEPS = 8;

    public function __construct(
        protected AccountingService $accountingService,
        protected LedgerService $ledgerService,
        protected StockService $stockService,
        protected ProductUnitService $unitService,
    ) {}

    public function current(): OpeningSetup
    {
        $completed = $this->completed();

        if ($completed) {
            return $completed;
        }

        $draft = $this->draft();

        if ($draft) {
            return $draft;
        }

        return OpeningSetup::query()->create([
            'status' => OpeningSetupStatus::Draft,
            'current_step' => 1,
        ]);
    }

    public function draft(): ?OpeningSetup
    {
        return OpeningSetup::query()
            ->where('status', OpeningSetupStatus::Draft)
            ->latest('id')
            ->first();
    }

    public function completed(): ?OpeningSetup
    {
        return OpeningSetup::query()
            ->where('status', OpeningSetupStatus::Completed)
            ->latest('id')
            ->first();
    }

    public function isReadyForTransactions(): bool
    {
        return $this->completed() !== null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveStep(OpeningSetup $setup, int $step, array $data, bool $advance = true): OpeningSetup
    {
        if ($setup->isCompleted()) {
            throw new RuntimeException('Opening setup is already completed.');
        }

        if ($step < 1 || $step > self::TOTAL_STEPS) {
            throw new InvalidArgumentException('Invalid setup step.');
        }

        return DB::transaction(function () use ($setup, $step, $data, $advance) {
            match ($step) {
                1 => $setup->go_live_date = Carbon::parse($data['go_live_date'])->toDateString(),
                2 => $setup->opening_cash = round((float) $data['opening_cash'], 2),
                3 => $setup->opening_bank = round((float) $data['opening_bank'], 2),
                4 => $setup->stock_lines = $this->sanitizeStockLines($data['stock_lines'] ?? []),
                5 => $setup->customer_lines = $this->sanitizePartyLines($data['customer_lines'] ?? [], 'customer_id'),
                6 => $setup->supplier_lines = $this->sanitizePartyLines($data['supplier_lines'] ?? [], 'supplier_id'),
                7 => $setup->loan_lines = $this->sanitizeLoanLines($data['loan_lines'] ?? []),
                8 => $setup->fixed_asset_lines = $this->sanitizeFixedAssetLines($data['fixed_asset_lines'] ?? []),
            };

            if ($advance && $setup->current_step <= $step) {
                $setup->current_step = min($step + 1, self::TOTAL_STEPS + 1);
            }

            $setup->save();

            return $setup->fresh();
        });
    }

    public function complete(OpeningSetup $setup): OpeningSetup
    {
        if ($setup->isCompleted()) {
            throw new RuntimeException('Opening setup is already completed.');
        }

        if (! $setup->go_live_date) {
            throw new InvalidArgumentException('Go-live date is required before completing setup.');
        }

        return DB::transaction(function () use ($setup) {
            $date = Carbon::parse($setup->go_live_date)->startOfDay();
            $label = OpeningSetup::OPENING_BALANCE_LABEL;
            $referenceType = $setup->getMorphClass();
            $referenceId = $setup->id;

            $this->applyStockOpeningBalances($setup, $date, $label);
            $this->applyPartyOpeningBalances($setup, $date, $label, $referenceType, $referenceId);
            $this->postOpeningJournal($setup, $date, $label);

            $setup->update([
                'status' => OpeningSetupStatus::Completed,
                'current_step' => self::TOTAL_STEPS + 1,
                'completed_at' => now(),
                'completed_by' => Auth::id(),
            ]);

            return $setup->fresh(['completer']);
        });
    }

    /**
     * @param  list<mixed>  $lines
     * @return list<array{product_id: int, warehouse_id: int, quantity: float, unit_id: int}>
     */
    protected function sanitizeStockLines(array $lines): array
    {
        $sanitized = [];

        foreach ($lines as $line) {
            if (! is_array($line)) {
                continue;
            }

            $productId = (int) ($line['product_id'] ?? 0);
            $warehouseId = (int) ($line['warehouse_id'] ?? 0);
            $quantity = round((float) ($line['quantity'] ?? 0), 3);
            $unitId = (int) ($line['unit_id'] ?? 0);

            if ($productId <= 0 || $warehouseId <= 0 || $quantity <= 0) {
                continue;
            }

            $product = Product::query()->find($productId);

            if (! $product || ! Warehouse::query()->whereKey($warehouseId)->exists()) {
                continue;
            }

            if ($unitId <= 0) {
                $unitId = (int) $product->unit_id;
            }

            if (! $this->unitService->isAllowedUnit($product, $unitId)) {
                continue;
            }

            $sanitized[] = [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'quantity' => $quantity,
                'unit_id' => $unitId,
            ];
        }

        return $sanitized;
    }

    /**
     * @param  list<mixed>  $lines
     * @return list<array<string, int|float>>
     */
    protected function sanitizePartyLines(array $lines, string $partyKey): array
    {
        $sanitized = [];
        $model = $partyKey === 'customer_id' ? Customer::class : Supplier::class;

        foreach ($lines as $line) {
            if (! is_array($line)) {
                continue;
            }

            $partyId = (int) ($line[$partyKey] ?? 0);
            $amount = round((float) ($line['amount'] ?? 0), 2);

            if ($partyId <= 0 || $amount <= 0) {
                continue;
            }

            if (! $model::query()->whereKey($partyId)->exists()) {
                continue;
            }

            $sanitized[] = [
                $partyKey => $partyId,
                'amount' => $amount,
            ];
        }

        return $sanitized;
    }

    /**
     * @param  list<mixed>  $lines
     * @return list<array{description: string, amount: float, direction: string}>
     */
    protected function sanitizeLoanLines(array $lines): array
    {
        $sanitized = [];

        foreach ($lines as $line) {
            if (! is_array($line)) {
                continue;
            }

            $description = trim((string) ($line['description'] ?? ''));
            $amount = round((float) ($line['amount'] ?? 0), 2);
            $direction = (string) ($line['direction'] ?? '');

            if ($description === '' || $amount <= 0 || ! in_array($direction, ['payable', 'receivable'], true)) {
                continue;
            }

            $sanitized[] = [
                'description' => $description,
                'amount' => $amount,
                'direction' => $direction,
            ];
        }

        return $sanitized;
    }

    /**
     * @param  list<mixed>  $lines
     * @return list<array{description: string, amount: float}>
     */
    protected function sanitizeFixedAssetLines(array $lines): array
    {
        $sanitized = [];

        foreach ($lines as $line) {
            if (! is_array($line)) {
                continue;
            }

            $description = trim((string) ($line['description'] ?? ''));
            $amount = round((float) ($line['amount'] ?? 0), 2);

            if ($description === '' || $amount <= 0) {
                continue;
            }

            $sanitized[] = [
                'description' => $description,
                'amount' => $amount,
            ];
        }

        return $sanitized;
    }

    protected function applyStockOpeningBalances(OpeningSetup $setup, Carbon $date, string $label): void
    {
        foreach ($setup->normalizedStockLines() as $line) {
            $product = Product::query()->findOrFail($line['product_id']);
            $warehouse = Warehouse::query()->findOrFail($line['warehouse_id']);
            $stockQuantity = $this->unitService->toStockQuantityFromUnit(
                $product,
                (float) $line['quantity'],
                (int) $line['unit_id'],
            );
            $current = $this->stockService->getAvailableQuantity($product->id, $warehouse->id);

            if (round($stockQuantity, 3) === round($current, 3)) {
                continue;
            }

            $this->stockService->adjustToQuantity(
                $product,
                $warehouse,
                $stockQuantity,
                $label.' as of '.$date->toDateString(),
            );
        }
    }

    protected function applyPartyOpeningBalances(
        OpeningSetup $setup,
        Carbon $date,
        string $label,
        string $referenceType,
        int $referenceId,
    ): void {
        foreach ($setup->normalizedCustomerLines() as $line) {
            $customer = Customer::query()->findOrFail($line['customer_id']);

            $this->ledgerService->postEntry(
                PartyType::Customer,
                $customer->id,
                (float) $line['amount'],
                0,
                $label.' — '.$customer->name,
                $referenceType,
                $referenceId,
                $date,
            );

            $customer->update([
                'opening_balance' => (float) $line['amount'],
            ]);
        }

        foreach ($setup->normalizedSupplierLines() as $line) {
            $supplier = Supplier::query()->findOrFail($line['supplier_id']);

            $this->ledgerService->postEntry(
                PartyType::Supplier,
                $supplier->id,
                0,
                (float) $line['amount'],
                $label.' — '.$supplier->name,
                $referenceType,
                $referenceId,
                $date,
            );

            $supplier->update([
                'opening_balance' => (float) $line['amount'],
            ]);
        }
    }

    protected function postOpeningJournal(OpeningSetup $setup, Carbon $date, string $label): void
    {
        $lines = [];
        $cash = round((float) $setup->opening_cash, 2);
        $bank = round((float) $setup->opening_bank, 2);

        if ($cash > 0) {
            $lines[] = ['account' => 'cash', 'type' => 'debit', 'amount' => $cash];
        }

        if ($bank > 0) {
            $lines[] = ['account' => 'bank', 'type' => 'debit', 'amount' => $bank];
        }

        $customerTotal = round(array_sum(array_column($setup->normalizedCustomerLines(), 'amount')), 2);

        if ($customerTotal > 0) {
            $lines[] = ['account' => 'customer', 'type' => 'debit', 'amount' => $customerTotal];
        }

        $supplierTotal = round(array_sum(array_column($setup->normalizedSupplierLines(), 'amount')), 2);

        if ($supplierTotal > 0) {
            $lines[] = ['account' => 'supplier', 'type' => 'credit', 'amount' => $supplierTotal];
        }

        foreach ($setup->normalizedLoanLines() as $loan) {
            if ($loan['direction'] === 'receivable') {
                $lines[] = ['account' => 'loans_receivable', 'type' => 'debit', 'amount' => $loan['amount']];
            } else {
                $lines[] = ['account' => 'loans_payable', 'type' => 'credit', 'amount' => $loan['amount']];
            }
        }

        foreach ($setup->normalizedFixedAssetLines() as $asset) {
            $lines[] = ['account' => 'fixed_assets', 'type' => 'debit', 'amount' => $asset['amount']];
        }

        if ($lines === []) {
            return;
        }

        $debits = round(array_sum(array_map(
            fn (array $line) => $line['type'] === 'debit' ? $line['amount'] : 0,
            $lines
        )), 2);

        $credits = round(array_sum(array_map(
            fn (array $line) => $line['type'] === 'credit' ? $line['amount'] : 0,
            $lines
        )), 2);

        $equityAmount = round($debits - $credits, 2);

        if ($equityAmount > 0) {
            $lines[] = ['account' => 'opening_equity', 'type' => 'credit', 'amount' => $equityAmount];
        } elseif ($equityAmount < 0) {
            $lines[] = ['account' => 'opening_equity', 'type' => 'debit', 'amount' => abs($equityAmount)];
        }

        $this->accountingService->postJournal(
            $lines,
            $label,
            $setup,
            $date,
        );
    }
}
