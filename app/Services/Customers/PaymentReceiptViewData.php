<?php

namespace App\Services\Customers;

use App\Models\Payment;
use App\Services\DocumentVerificationService;

class PaymentReceiptViewData
{
    /**
     * @return array<string, mixed>
     */
    public function forPayment(Payment $payment): array
    {
        $payment->loadMissing(['customer', 'creator']);
        $customer = $payment->customer?->fresh();

        $company = config('company');
        $logoRelative = $company['logo'] ?? null;
        $logoPath = $logoRelative ? public_path($logoRelative) : null;
        $logoExists = $logoPath && is_file($logoPath);
        $verification = app(DocumentVerificationService::class)->forDocument(
            DocumentVerificationService::TYPE_PAYMENT,
            $payment->id,
            $payment->number,
        );
        $verificationThermal = app(DocumentVerificationService::class)->forDocument(
            DocumentVerificationService::TYPE_PAYMENT,
            $payment->id,
            $payment->number,
            88,
        );

        return [
            'payment' => $payment,
            'customer' => $customer,
            'company' => $company,
            'logoUrl' => $logoExists ? asset($logoRelative) : null,
            'logoPdfPath' => $logoExists ? $logoPath : null,
            'verificationUrl' => $verification['verificationUrl'],
            'qrCodeDataUri' => $verification['qrCodeDataUri'],
            'qrCodeDataUriThermal' => $verificationThermal['qrCodeDataUri'],
            'preparedBy' => $payment->creator?->name ?? '—',
            'formatMoney' => fn ($amount) => $company['currency_symbol'].' '.number_format((float) $amount, 2),
        ];
    }
}
