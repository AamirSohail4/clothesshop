<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErpModuleSetting extends Model
{
    protected $fillable = [
        'module_key',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
        ];
    }
}
