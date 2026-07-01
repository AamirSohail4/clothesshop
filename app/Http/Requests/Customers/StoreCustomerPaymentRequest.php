<?php

namespace App\Http\Requests\Customers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCustomerPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canReceiveCustomerPayments() === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'mode' => ['required', 'in:cash,bank'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_id' => 'customer',
            'reference_no' => 'payment receipt number',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('mode') !== 'bank') {
                return;
            }

            if (! trim((string) $this->input('reference_no'))) {
                $validator->errors()->add(
                    'reference_no',
                    'Bank / transaction reference is required for bank payments.',
                );
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function paymentData(): array
    {
        $notes = trim((string) ($this->input('notes') ?? ''));

        if ($this->input('mode') === 'bank' && $this->input('reference_no')) {
            $bankRef = 'Bank ref: '.$this->input('reference_no');
            $notes = $notes !== '' ? $bankRef.' — '.$notes : $bankRef;
        }

        return [
            'customer_id' => (int) $this->input('customer_id'),
            'payment_date' => $this->input('payment_date'),
            'amount' => (float) $this->input('amount'),
            'mode' => $this->input('mode'),
            'notes' => $notes !== '' ? $notes : null,
        ];
    }
}
