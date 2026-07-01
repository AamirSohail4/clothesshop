<?php

namespace App\Http\Requests\Purchases;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierRequest extends StoreSupplierRequest
{
    /**
     * @return array<string, mixed>
     */
    public function supplierData(): array
    {
        $data = parent::supplierData();
        unset($data['balance']);

        return $data;
    }
}
