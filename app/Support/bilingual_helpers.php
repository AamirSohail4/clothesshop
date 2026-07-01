<?php

use App\Support\Bilingual;

if (! function_exists('bilingual')) {
    /**
     * @return array{en: string, ur: string}
     */
    function bilingual(?string $key = null, ?string $en = null, ?string $ur = null, array $replace = []): array
    {
        return Bilingual::labels($key, $en, $ur, $replace);
    }
}

if (! function_exists('bilingual_en')) {
    /**
     * @param  string|array<string, mixed>|null  $second  English override, or replacement values when using a key
     */
    function bilingual_en(?string $key = null, string|array|null $second = null, array $replace = []): string
    {
        if (is_array($second)) {
            return Bilingual::english($key, null, $second);
        }

        return Bilingual::english($key, $second, $replace);
    }
}

if (! function_exists('bilingual_show_urdu')) {
    function bilingual_show_urdu(): bool
    {
        return Bilingual::showUrdu();
    }
}
