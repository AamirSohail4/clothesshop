<?php

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasFullAccess() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'abbreviation' => [
                'required',
                'string',
                'max:20',
                'regex:/^[a-zA-Z0-9][a-zA-Z0-9._\-]*$/',
                Rule::unique('units', 'abbreviation'),
            ],
            'redirect' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function unitData(): array
    {
        return [
            'name' => $this->input('name'),
            'abbreviation' => strtolower($this->input('abbreviation')),
        ];
    }
}
