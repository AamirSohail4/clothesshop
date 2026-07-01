<?php

namespace App\Http\Requests\Inventory\Concerns;

use Illuminate\Validation\Validator;

trait ValidatesProductUnits
{
    protected function validateProductUnits(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $unitId = (int) $this->input('unit_id');
            $seen = [];

            foreach ($this->input('conversions', []) as $index => $row) {
                $conversionUnitId = (int) ($row['unit_id'] ?? 0);

                if ($conversionUnitId <= 0) {
                    continue;
                }

                if ($conversionUnitId === $unitId) {
                    $validator->errors()->add(
                        "conversions.{$index}.unit_id",
                        __('inventory.conversion_unit_must_differ'),
                    );
                }

                if (in_array($conversionUnitId, $seen, true)) {
                    $validator->errors()->add(
                        "conversions.{$index}.unit_id",
                        __('inventory.conversion_unit_duplicate'),
                    );
                }

                $seen[] = $conversionUnitId;

                if ((float) ($row['units_per_stock'] ?? 0) <= 0) {
                    $validator->errors()->add(
                        "conversions.{$index}.units_per_stock",
                        __('inventory.conversion_factor_required'),
                    );
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function normalizedProductData(): array
    {
        return [
            'product_category_id' => (int) $this->input('product_category_id'),
            'unit_id' => (int) $this->input('unit_id'),
            'sale_unit_id' => null,
            'sale_unit_factor' => 1,
            'name' => trim((string) $this->input('name')),
            'sku' => trim((string) $this->input('sku')),
            'barcode' => $this->filled('barcode') ? trim((string) $this->input('barcode')) : null,
            'description' => $this->filled('description') ? trim((string) $this->input('description')) : null,
            'purchase_price' => round((float) $this->input('purchase_price'), 2),
            'sale_price' => round((float) $this->input('sale_price'), 2),
            'sale_unit_price' => null,
            'min_stock' => round((float) ($this->input('min_stock') ?? 0), 3),
            'is_active' => in_array((string) $this->input('is_active', '1'), ['1', 'true', 'on', 'yes'], true),
        ];
    }

    /**
     * @return list<array{unit_id: int, units_per_stock: float, sale_price: float|null}>
     */
    protected function conversionRows(): array
    {
        return collect($this->input('conversions', []))
            ->map(function ($row) {
                $unitId = (int) ($row['unit_id'] ?? 0);

                if ($unitId <= 0) {
                    return null;
                }

                return [
                    'unit_id' => $unitId,
                    'units_per_stock' => (float) ($row['units_per_stock'] ?? 0),
                    'sale_price' => isset($row['sale_price']) && $row['sale_price'] !== ''
                        ? round((float) $row['sale_price'], 2)
                        : null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
