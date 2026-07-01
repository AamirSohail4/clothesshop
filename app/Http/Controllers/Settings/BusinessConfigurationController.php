<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateBusinessConfigurationRequest;
use App\Services\BusinessConfiguration\BusinessConfigurationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BusinessConfigurationController extends Controller
{
    public function __construct(
        protected BusinessConfigurationService $configurationService,
    ) {}

    public function edit(): View
    {
        return view('settings.business-configuration.edit', [
            'configuration' => $this->configurationService->current(),
        ]);
    }

    public function update(UpdateBusinessConfigurationRequest $request): RedirectResponse
    {
        $this->configurationService->update(
            $request->configurationData(),
            $request->file('logo'),
        );

        return redirect()
            ->route('settings.business-configuration.edit')
            ->with('success', __('business_configuration.saved'));
    }
}
