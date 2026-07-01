<?php

namespace App\Services\Sales;

use App\Models\Sale;
use DateTimeInterface;
use Illuminate\Support\Carbon;

class SaleInvoiceNumberService
{
    public function generate(DateTimeInterface|string|null $date = null): string
    {
        return $this->nextNumber($this->resolveDate($date), lock: true);
    }

    public function preview(DateTimeInterface|string|null $date = null): string
    {
        return $this->nextNumber($this->resolveDate($date), lock: false);
    }

    protected function resolveDate(DateTimeInterface|string|null $date): Carbon
    {
        if ($date === null) {
            return now();
        }

        return Carbon::parse($date);
    }

    protected function prefix(Carbon $date): string
    {
        return sprintf('SAL-%s-%s-', $date->format('y'), $date->format('m'));
    }

    protected function nextNumber(Carbon $date, bool $lock): string
    {
        $prefix = $this->prefix($date);

        $query = Sale::query()
            ->withTrashed()
            ->where('sale_number', 'like', $prefix.'%');

        if ($lock) {
            $query->lockForUpdate();
        }

        $lastNumber = $query
            ->orderByDesc('sale_number')
            ->value('sale_number');

        $sequence = 1;

        if ($lastNumber !== null && preg_match('/^'.preg_quote($prefix, '/').'(\d{6})$/', $lastNumber, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
