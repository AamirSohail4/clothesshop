<?php

namespace App\Services\BusinessConfiguration;

use App\Enums\BusinessType;
use App\Models\BusinessConfiguration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

class BusinessConfigurationService
{
    protected ?BusinessConfiguration $cached = null;

    public function current(): BusinessConfiguration
    {
        if ($this->cached !== null) {
            return $this->cached;
        }

        $configuration = BusinessConfiguration::query()->first();

        if ($configuration) {
            return $this->cached = $configuration;
        }

        return $this->cached = BusinessConfiguration::query()->create($this->defaults());
    }

    public function businessType(): BusinessType
    {
        return $this->current()->business_type;
    }

    /**
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        $company = config('company');

        return [
            'business_name' => $company['name'] ?? 'Iron Store',
            'business_type' => BusinessType::IronStore,
            'logo' => $company['logo'] ?? null,
            'currency' => $company['currency'] ?? 'PKR',
            'address' => $company['address'] ?? null,
            'phone' => $company['phone'] ?? null,
            'email' => $company['email'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data, ?UploadedFile $logo = null): BusinessConfiguration
    {
        $configuration = $this->current();

        if ($logo !== null) {
            $data['logo'] = $this->storeLogo($logo, $configuration->logo);
        }

        $configuration->update($data);
        $this->cached = $configuration->fresh();

        return $this->cached;
    }

    protected function storeLogo(UploadedFile $logo, ?string $previousLogo): string
    {
        $directory = public_path('images/business');
        File::ensureDirectoryExists($directory);

        if ($previousLogo && str_starts_with($previousLogo, 'images/business/')) {
            $previousPath = public_path($previousLogo);

            if (is_file($previousPath)) {
                File::delete($previousPath);
            }
        }

        $extension = $logo->getClientOriginalExtension() ?: $logo->guessExtension() ?: 'png';
        $filename = 'logo-'.now()->format('YmdHis').'.'.$extension;
        $logo->move($directory, $filename);

        return 'images/business/'.$filename;
    }
}
