<?php

namespace App\Services\Customers;

use App\Models\Payment;
use DateTimeInterface;
use Illuminate\Support\Carbon;

class CustomerPaymentNumberService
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
        return sprintf('RCP-%s-%s-', $date->format('y'), $date->format('m'));
    }

    protected function nextNumber(Carbon $date, bool $lock): string
    {
        $prefix = $this->prefix($date);

        $query = Payment::query()
            ->where('number', 'like', $prefix.'%');

        if ($lock) {
            $query->lockForUpdate();
        }

        $lastNumber = $query
            ->orderByDesc('number')
            ->value('number');

        $sequence = 1;

        if ($lastNumber !== null && preg_match('/^'.preg_quote($prefix, '/').'(\d{6})$/', $lastNumber, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        return $prefix.str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
    }
}
