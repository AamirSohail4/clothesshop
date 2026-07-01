<?php

namespace App\Http\Requests\Settings;

use App\Enums\BusinessType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBusinessConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canManageUsers() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255'],
            'business_type' => ['required', Rule::in(array_map(
                fn (BusinessType $type) => $type->value,
                BusinessType::options()
            ))],
            'logo' => ['nullable', 'image', 'max:2048'],
            'currency' => ['required', 'string', 'max:10'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function configurationData(): array
    {
        return [
            'business_name' => $this->input('business_name'),
            'business_type' => BusinessType::from($this->input('business_type')),
            'currency' => strtoupper($this->input('currency')),
            'address' => $this->input('address'),
            'phone' => $this->input('phone'),
            'email' => $this->input('email'),
        ];
    }
}
