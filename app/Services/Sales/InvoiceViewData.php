<?php

namespace App\Services\Sales;

use App\Models\Sale;
use App\Services\DocumentVerificationService;

class InvoiceViewData
{
    public function __construct(
        protected WalkInCustomerService $walkInCustomerService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function forSale(Sale $sale): array
    {
        $sale->loadMissing([
            'items' => fn ($query) => $query->orderBy('line_number'),
            'items.product.unit',
            'items.unit',
            'customer',
            'creator',
        ]);

        $company = config('company');
        $logoRelative = $company['logo'] ?? null;
        $logoPath = $logoRelative ? public_path($logoRelative) : null;
        $logoExists = $logoPath && is_file($logoPath);
        $logoUrl = $logoExists ? asset($logoRelative) : null;

        $customerPhone = $sale->customer?->phone;
        $isWalkIn = $customerPhone === WalkInCustomerService::PHONE;
        $verification = app(DocumentVerificationService::class)->forDocument(
            DocumentVerificationService::TYPE_SALE,
            $sale->id,
            $sale->sale_number,
        );
        $verificationThermal = app(DocumentVerificationService::class)->forDocument(
            DocumentVerificationService::TYPE_SALE,
            $sale->id,
            $sale->sale_number,
            88,
        );

        return [
            'sale' => $sale,
            'company' => $company,
            'logoUrl' => $logoUrl,
            'logoPdfPath' => $logoExists ? $logoPath : null,
            'verificationUrl' => $verification['verificationUrl'],
            'qrCodeDataUri' => $verification['qrCodeDataUri'],
            'qrCodeDataUriThermal' => $verificationThermal['qrCodeDataUri'],
            'customerPhone' => $isWalkIn ? null : $customerPhone,
            'preparedBy' => $sale->creator?->name ?? '—',
            'loadingCharges' => (float) $sale->loading_charges,
            'transportCharges' => (float) $sale->transport_charges,
            'formatMoney' => fn ($amount) => $company['currency_symbol'].' '.number_format((float) $amount, 2),
        ];
    }
}
