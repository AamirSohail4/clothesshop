<?php

namespace App\Models;

use App\Enums\BusinessType;
use Illuminate\Database\Eloquent\Model;

class BusinessConfiguration extends Model
{
    protected $fillable = [
        'business_name',
        'business_type',
        'logo',
        'currency',
        'address',
        'phone',
        'email',
    ];

    protected function casts(): array
    {
        return [
            'business_type' => BusinessType::class,
        ];
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo) {
            return null;
        }

        $path = public_path($this->logo);

        return is_file($path) ? asset($this->logo) : null;
    }
}
