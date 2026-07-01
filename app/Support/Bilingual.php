<?php

namespace App\Support;

class Bilingual
{
    public static function enabled(): bool
    {
        return (bool) config('erp.bilingual.enabled', true);
    }

    public static function showUrdu(): bool
    {
        return self::enabled() && (bool) config('erp.bilingual.show_urdu', true);
    }

    /**
     * @return array{en: string, ur: string}
     */
    public static function labels(?string $key = null, ?string $en = null, ?string $ur = null, array $replace = []): array
    {
        if ($key !== null) {
            $en = __($key, $replace, 'en');
            $ur = __($key, $replace, 'ur');
        }

        return [
            'en' => (string) ($en ?? ''),
            'ur' => (string) ($ur ?? ''),
        ];
    }

    public static function english(?string $key = null, ?string $en = null, array $replace = []): string
    {
        return self::labels($key, $en, replace: $replace)['en'];
    }

    /**
     * @return array<string, array{en: string, ur: string}>
     */
    public static function pack(array $keys): array
    {
        $packed = [];

        foreach ($keys as $alias => $key) {
            $packed[$alias] = self::labels($key);
        }

        return $packed;
    }

    public static function resolveMenuItem(array $item): array
    {
        if (! empty($item['label_key'])) {
            $labels = self::labels($item['label_key']);
            $item['label'] = $labels['en'];
            $item['label_ur'] = $labels['ur'];
        }

        return $item;
    }

    public static function resolveModule(array $module): array
    {
        if (! empty($module['label_key'])) {
            $labels = self::labels($module['label_key']);
            $module['label'] = $labels['en'];
            $module['label_ur'] = $labels['ur'];
        }

        if (! empty($module['description_key'])) {
            $labels = self::labels($module['description_key']);
            $module['description'] = $labels['en'];
            $module['description_ur'] = $labels['ur'];
        }

        return $module;
    }
}
