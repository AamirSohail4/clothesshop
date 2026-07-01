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

        foreach ($this->allModules() as $key => $module) {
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

        return $this->resolveMenu(
            $this->visibleMenuItems(config("erp.menus.{$module['key']}", []))
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function modules(): array
    {
        return $this->filterModulesByVisibility($this->allModules());
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function allModules(): array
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

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function visibleMenuItems(array $items): array
    {
        $configuration = app(ErpModuleManagementService::class);

        return collect($items)
            ->filter(function (array $item) use ($configuration) {
                $route = (string) ($item['route'] ?? '');
                $moduleKey = $item['visibility_module'] ?? $this->moduleKeyForRoute($route);

                return $moduleKey === null || $configuration->isEnabled($moduleKey);
            })
            ->values()
            ->all();
    }

    protected function moduleKeyForRoute(string $routeName): ?string
    {
        if ($routeName === '') {
            return null;
        }

        foreach ($this->allModules() as $key => $module) {
            foreach ($module['route_patterns'] ?? [] as $pattern) {
                if ($this->matchesPattern($routeName, $pattern)) {
                    return $key;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, array<string, mixed>>  $modules
     * @return array<string, array<string, mixed>>
     */
    protected function filterModulesByVisibility(array $modules): array
    {
        $configuration = app(ErpModuleManagementService::class);

        return collect($modules)
            ->filter(fn (array $module, string $key) => $configuration->isEnabled($key))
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
