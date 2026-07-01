<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateModuleManagementRequest extends FormRequest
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
            'modules' => ['nullable', 'array'],
            'modules.*' => ['string', Rule::in(config('erp_modules.manageable', []))],
        ];
    }

    /**
     * @return list<string>
     */
    public function enabledModuleKeys(): array
    {
        return array_values(array_unique($this->input('modules', [])));
    }
}
