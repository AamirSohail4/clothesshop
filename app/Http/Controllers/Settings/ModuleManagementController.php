<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateModuleManagementRequest;
use App\Services\Erp\ErpModuleManagementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ModuleManagementController extends Controller
{
    public function __construct(
        protected ErpModuleManagementService $moduleManagement,
    ) {}

    public function edit(): View
    {
        return view('settings.module-management.edit', [
            'modules' => $this->moduleManagement->manageableModules(),
        ]);
    }

    public function update(UpdateModuleManagementRequest $request): RedirectResponse
    {
        $this->moduleManagement->syncEnabled($request->enabledModuleKeys());

        return redirect()
            ->route('settings.module-management.edit')
            ->with('success', __('module_management.saved'));
    }
}
