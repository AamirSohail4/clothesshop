<?php

namespace App\Models;

use App\Enums\OpeningSetupStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpeningSetup extends Model
{
    public const OPENING_BALANCE_LABEL = 'Opening Balance';

    protected $fillable = [
        'go_live_date',
        'opening_cash',
        'opening_bank',
        'stock_lines',
        'customer_lines',
        'supplier_lines',
        'loan_lines',
        'fixed_asset_lines',
        'current_step',
        'status',
        'completed_at',
        'completed_by',
    ];

    protected function casts(): array
    {
        return [
            'go_live_date' => 'date',
            'opening_cash' => 'decimal:2',
            'opening_bank' => 'decimal:2',
            'stock_lines' => 'array',
            'customer_lines' => 'array',
            'supplier_lines' => 'array',
            'loan_lines' => 'array',
            'fixed_asset_lines' => 'array',
            'status' => OpeningSetupStatus::class,
            'completed_at' => 'datetime',
        ];
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function isCompleted(): bool
    {
        return $this->status === OpeningSetupStatus::Completed;
    }

    public function isDraft(): bool
    {
        return $this->status === OpeningSetupStatus::Draft;
    }

    /**
     * @return list<array{product_id: int, warehouse_id: int, quantity: float, unit_id: int}>
     */
    public function normalizedStockLines(): array
    {
        $lines = [];

        foreach ($this->stock_lines ?? [] as $line) {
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

            $lines[] = [
                'product_id' => $productId,
                'warehouse_id' => $warehouseId,
                'quantity' => $quantity,
                'unit_id' => $unitId,
            ];
        }

        return $lines;
    }

    /**
     * @return list<array{customer_id: int, amount: float}>
     */
    public function normalizedCustomerLines(): array
    {
        return $this->normalizeLines($this->customer_lines ?? [], ['customer_id', 'amount']);
    }

    /**
     * @return list<array{supplier_id: int, amount: float}>
     */
    public function normalizedSupplierLines(): array
    {
        return $this->normalizeLines($this->supplier_lines ?? [], ['supplier_id', 'amount']);
    }

    /**
     * @return list<array{description: string, amount: float, direction: string}>
     */
    public function normalizedLoanLines(): array
    {
        $lines = [];

        foreach ($this->loan_lines ?? [] as $line) {
            if (! is_array($line)) {
                continue;
            }

            $amount = round((float) ($line['amount'] ?? 0), 2);
            $description = trim((string) ($line['description'] ?? ''));
            $direction = (string) ($line['direction'] ?? '');

            if ($amount <= 0 || $description === '' || ! in_array($direction, ['payable', 'receivable'], true)) {
                continue;
            }

            $lines[] = [
                'description' => $description,
                'amount' => $amount,
                'direction' => $direction,
            ];
        }

        return $lines;
    }

    /**
     * @return list<array{description: string, amount: float}>
     */
    public function normalizedFixedAssetLines(): array
    {
        $lines = [];

        foreach ($this->fixed_asset_lines ?? [] as $line) {
            if (! is_array($line)) {
                continue;
            }

            $amount = round((float) ($line['amount'] ?? 0), 2);
            $description = trim((string) ($line['description'] ?? ''));

            if ($amount <= 0 || $description === '') {
                continue;
            }

            $lines[] = [
                'description' => $description,
                'amount' => $amount,
            ];
        }

        return $lines;
    }

    /**
     * @param  list<mixed>  $raw
     * @param  list<string>  $keys
     * @return list<array<string, int|float>>
     */
    protected function normalizeLines(array $raw, array $keys): array
    {
        $lines = [];

        foreach ($raw as $line) {
            if (! is_array($line)) {
                continue;
            }

            $normalized = [];

            foreach ($keys as $key) {
                if (! array_key_exists($key, $line)) {
                    continue 2;
                }

                $normalized[$key] = in_array($key, ['product_id', 'warehouse_id', 'customer_id', 'supplier_id'], true)
                    ? (int) $line[$key]
                    : round((float) $line[$key], in_array($key, ['quantity'], true) ? 3 : 2);
            }

            if (($normalized['amount'] ?? $normalized['quantity'] ?? 0) <= 0) {
                continue;
            }

            $lines[] = $normalized;
        }

        return $lines;
    }
}
