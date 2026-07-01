<?php

namespace App\Services\Erp;

use App\Support\Bilingual;
use Illuminate\Support\Facades\Route;

class ErpContextService
{
    protected ?array $resolvedModule = null;

    public function currentModule(): ?array
    {
        if ($this->resolvedModule !== null) {
            return $this->resolvedModule ?: null;
        }

        $routeName = Route::currentRouteName() ?? '';

        if ($routeName === 'home') {
            $this->resolvedModule = [];

            return null;
        }

        foreach ($this->modules() as $key => $module) {
            foreach ($module['route_patterns'] ?? [] as $pattern) {
                if ($routeName !== '' && $this->matchesPattern($routeName, $pattern)) {
                    $this->resolvedModule = array_merge($module, ['key' => $key]);

                    return $this->resolvedModule;
                }
            }
        }

        $this->resolvedModule = [];

        return null;
    }

    public function currentMenu(): array
    {
        $module = $this->currentModule();

        if (! $module) {
            return [];
        }

        return $this->resolveMenu(config("erp.menus.{$module['key']}", []));
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function modules(): array
    {
        return collect(config('erp.modules', []))
            ->map(fn (array $module) => Bilingual::resolveModule($module))
            ->all();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function launcherModules(): array
    {
        return collect($this->modules())
            ->filter(fn (array $module) => ($module['show_in_launcher'] ?? true) && ! empty($module['route']))
            ->all();
    }

    public function moduleLabel(?array $module): string
    {
        return $module['label'] ?? bilingual_en('erp.home');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function resolveMenu(array $items): array
    {
        return collect($items)
            ->map(fn (array $item) => Bilingual::resolveMenuItem($item))
            ->all();
    }

    protected function matchesPattern(string $routeName, string $pattern): bool
    {
        if ($pattern === $routeName) {
            return true;
        }

        if (str_ends_with($pattern, '.*')) {
            $prefix = substr($pattern, 0, -1);

            return str_starts_with($routeName, $prefix);
        }

        return false;
    }
}
