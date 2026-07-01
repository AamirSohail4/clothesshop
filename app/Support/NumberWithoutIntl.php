<?php

namespace Illuminate\Support;

use Illuminate\Support\Traits\Macroable;

/**
 * Fallback Number formatter when the PHP intl extension is not available.
 */
class Number
{
    use Macroable;

    protected static string $locale = 'en';

    protected static string $currency = 'USD';

    public static function format(int|float $number, ?int $precision = null, ?int $maxPrecision = null, ?string $locale = null): string
    {
        $decimals = $precision ?? $maxPrecision ?? 0;

        return number_format($number, $decimals, '.', ',');
    }

    public static function currency(int|float $number, string $in = '', ?string $locale = null, ?int $precision = null): string
    {
        $code = $in !== '' ? $in : static::$currency;
        $decimals = $precision ?? 2;
        $formatted = number_format($number, $decimals, '.', ',');

        return match ($code) {
            'PKR' => 'Rs '.$formatted,
            'USD' => '$'.$formatted,
            default => $code.' '.$formatted,
        };
    }

    public static function fileSize(int|float $bytes, int $precision = 0, ?int $maxPrecision = null): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
        $unitCount = count($units);

        for ($i = 0; (abs($bytes) / 1024) > 0.9 && ($i < $unitCount - 1); $i++) {
            $bytes /= 1024;
        }

        return sprintf('%s %s', static::format($bytes, $precision, $maxPrecision), $units[$i]);
    }

    public static function percentage(int|float $number, int $precision = 0, ?int $maxPrecision = null, ?string $locale = null): string
    {
        return static::format($number, $precision, $maxPrecision).'%';
    }

    public static function useLocale(string $locale): void
    {
        static::$locale = $locale;
    }

    public static function useCurrency(string $currency): void
    {
        static::$currency = $currency;
    }

    public static function defaultLocale(): string
    {
        return static::$locale;
    }

    public static function defaultCurrency(): string
    {
        return static::$currency;
    }

    public static function withLocale(string $locale, callable $callback): mixed
    {
        $previousLocale = static::$locale;
        static::useLocale($locale);

        try {
            return $callback();
        } finally {
            static::useLocale($previousLocale);
        }
    }

    public static function withCurrency(string $currency, callable $callback): mixed
    {
        $previousCurrency = static::$currency;
        static::useCurrency($currency);

        try {
            return $callback();
        } finally {
            static::useCurrency($previousCurrency);
        }
    }
}
