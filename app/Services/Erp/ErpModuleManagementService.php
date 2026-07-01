<?php

namespace App\Services\Erp;

use App\Models\ErpModuleSetting;
use App\Support\Bilingual;
use Illuminate\Support\Facades\DB;

class ErpModuleManagementService
{
    /** @var array<string, bool>|null */
    protected ?array $enabledState = null;

    /**
     * @return list<string>
     */
    public function manageableModuleKeys(): array
    {
        return config('erp_modules.manageable', []);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function manageableModules(): array
    {
        $erpModules = config('erp.modules', []);

        return collect($this->manageableModuleKeys())
            ->filter(fn (string $key) => isset($erpModules[$key]))
            ->mapWithKeys(function (string $key) use ($erpModules) {
                return [
                    $key => array_merge(
                        Bilingual::resolveModule($erpModules[$key]),
                        [
                            'key' => $key,
                            'is_enabled' => $this->isEnabled($key),
                        ]
                    ),
                ];
            })
            ->all();
    }

    public function isEnabled(string $moduleKey): bool
    {
        if (! in_array($moduleKey, $this->manageableModuleKeys(), true)) {
            return true;
        }

        return $this->enabledState()[$moduleKey] ?? (bool) config("erp_modules.defaults.{$moduleKey}", true);
    }

    /**
     * @return list<string>
     */
    public function enabledModuleKeys(): array
    {
        return collect($this->manageableModuleKeys())
            ->filter(fn (string $key) => $this->isEnabled($key))
            ->values()
            ->all();
    }

    /**
     * @param  list<string>  $enabledModuleKeys
     */
    public function syncEnabled(array $enabledModuleKeys): void
    {
        $enabledModuleKeys = array_values(array_unique($enabledModuleKeys));
        $manageable = $this->manageableModuleKeys();

        DB::transaction(function () use ($enabledModuleKeys, $manageable) {
            foreach ($manageable as $moduleKey) {
                ErpModuleSetting::query()->updateOrCreate(
                    ['module_key' => $moduleKey],
                    ['is_enabled' => in_array($moduleKey, $enabledModuleKeys, true)]
                );
            }
        });

        $this->enabledState = null;
    }

    public function clearCache(): void
    {
        $this->enabledState = null;
    }

    /**
     * @return array<string, bool>
     */
    protected function enabledState(): array
    {
        if ($this->enabledState !== null) {
            return $this->enabledState;
        }

        $stored = ErpModuleSetting::query()
            ->whereIn('module_key', $this->manageableModuleKeys())
            ->pluck('is_enabled', 'module_key');

        if ($stored->isEmpty()) {
            $this->seedDefaults();

            $stored = ErpModuleSetting::query()
                ->whereIn('module_key', $this->manageableModuleKeys())
                ->pluck('is_enabled', 'module_key');
        }

        $state = [];

        foreach ($this->manageableModuleKeys() as $moduleKey) {
            $state[$moduleKey] = (bool) ($stored[$moduleKey] ?? config("erp_modules.defaults.{$moduleKey}", true));
        }

        return $this->enabledState = $state;
    }

    protected function seedDefaults(): void
    {
        $now = now();

        foreach ($this->manageableModuleKeys() as $moduleKey) {
            ErpModuleSetting::query()->firstOrCreate(
                ['module_key' => $moduleKey],
                [
                    'is_enabled' => (bool) config("erp_modules.defaults.{$moduleKey}", true),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
