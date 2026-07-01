<?php

namespace App\Http\Requests\Settings;

use App\Services\OpeningSetup\OpeningSetupService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveOpeningSetupStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageUsers() === true;
    }

    protected function prepareForValidation(): void
    {
        $step = (int) $this->input('step', 0);

        if ($this->boolean('skip_step') && in_array($step, [7, 8], true)) {
            $this->merge($step === 7
                ? ['loan_lines' => []]
                : ['fixed_asset_lines' => []]);

            return;
        }

        if ($step === 7) {
            $this->merge(['loan_lines' => $this->filteredLoanLines()]);
        }

        if ($step === 8) {
            $this->merge(['fixed_asset_lines' => $this->filteredAssetLines()]);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function filteredLoanLines(): array
    {
        $lines = $this->input('loan_lines', []);

        if (! is_array($lines)) {
            return [];
        }

        return array_values(array_filter($lines, function ($line) {
            if (! is_array($line)) {
                return false;
            }

            $description = trim((string) ($line['description'] ?? ''));
            $amount = (float) ($line['amount'] ?? 0);

            return $description !== '' || $amount > 0;
        }));
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function filteredAssetLines(): array
    {
        $lines = $this->input('fixed_asset_lines', []);

        if (! is_array($lines)) {
            return [];
        }

        return array_values(array_filter($lines, function ($line) {
            if (! is_array($line)) {
                return false;
            }

            $description = trim((string) ($line['description'] ?? ''));
            $amount = (float) ($line['amount'] ?? 0);

            return $description !== '' || $amount > 0;
        }));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $step = (int) $this->input('step', 1);

        return match ($step) {
            1 => [
                'step' => ['required', 'integer', 'in:1'],
                'go_live_date' => ['required', 'date'],
            ],
            2 => [
                'step' => ['required', 'integer', 'in:2'],
                'opening_cash' => ['required', 'numeric', 'min:0'],
            ],
            3 => [
                'step' => ['required', 'integer', 'in:3'],
                'opening_bank' => ['required', 'numeric', 'min:0'],
            ],
            4 => [
                'step' => ['required', 'integer', 'in:4'],
                'stock_lines' => ['nullable', 'array'],
                'stock_lines.*.product_id' => ['required_with:stock_lines', 'integer', Rule::exists('products', 'id')],
                'stock_lines.*.warehouse_id' => ['required_with:stock_lines', 'integer', Rule::exists('warehouses', 'id')],
                'stock_lines.*.quantity' => ['required_with:stock_lines', 'numeric', 'min:0.001'],
                'stock_lines.*.unit_id' => ['nullable', 'integer', Rule::exists('units', 'id')],
            ],
            5 => [
                'step' => ['required', 'integer', 'in:5'],
                'customer_lines' => ['nullable', 'array'],
                'customer_lines.*.customer_id' => ['required_with:customer_lines', 'integer', Rule::exists('customers', 'id')],
                'customer_lines.*.amount' => ['required_with:customer_lines', 'numeric', 'min:0.01'],
            ],
            6 => [
                'step' => ['required', 'integer', 'in:6'],
                'supplier_lines' => ['nullable', 'array'],
                'supplier_lines.*.supplier_id' => ['required_with:supplier_lines', 'integer', Rule::exists('suppliers', 'id')],
                'supplier_lines.*.amount' => ['required_with:supplier_lines', 'numeric', 'min:0.01'],
            ],
            7 => [
                'step' => ['required', 'integer', 'in:7'],
                'skip_step' => ['sometimes', 'boolean'],
                'loan_lines' => ['nullable', 'array'],
                'loan_lines.*.description' => ['required', 'string', 'max:200'],
                'loan_lines.*.amount' => ['required', 'numeric', 'min:0.01'],
                'loan_lines.*.direction' => ['required', Rule::in(['payable', 'receivable'])],
            ],
            8 => [
                'step' => ['required', 'integer', 'in:8'],
                'skip_step' => ['sometimes', 'boolean'],
                'fixed_asset_lines' => ['nullable', 'array'],
                'fixed_asset_lines.*.description' => ['required', 'string', 'max:200'],
                'fixed_asset_lines.*.amount' => ['required', 'numeric', 'min:0.01'],
            ],
            default => [
                'step' => ['required', 'integer', 'min:1', 'max:'.OpeningSetupService::TOTAL_STEPS],
            ],
        };
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $step = (int) $this->input('step', 0);

            if ($step === 5) {
                $this->validateUniquePartyLines($validator, 'customer_lines', 'customer_id');
            }

            if ($step === 6) {
                $this->validateUniquePartyLines($validator, 'supplier_lines', 'supplier_id');
            }

            if ($step === 4) {
                $this->validateUniqueStockLines($validator);
            }
        });
    }

    protected function validateUniquePartyLines(Validator $validator, string $key, string $partyKey): void
    {
        $lines = $this->input($key, []);

        if (! is_array($lines)) {
            return;
        }

        $ids = array_column($lines, $partyKey);
        $duplicates = array_diff_assoc($ids, array_unique($ids));

        if ($duplicates !== []) {
            $validator->errors()->add($key, __('opening_setup.duplicate_party_line'));
        }
    }

    protected function validateUniqueStockLines(Validator $validator): void
    {
        $lines = $this->input('stock_lines', []);

        if (! is_array($lines)) {
            return;
        }

        $keys = [];

        foreach ($lines as $line) {
            if (! is_array($line)) {
                continue;
            }

            $key = ($line['product_id'] ?? '').'-'.($line['warehouse_id'] ?? '');

            if (isset($keys[$key])) {
                $validator->errors()->add('stock_lines', __('opening_setup.duplicate_stock_line'));

                return;
            }

            $keys[$key] = true;
        }
    }
}
