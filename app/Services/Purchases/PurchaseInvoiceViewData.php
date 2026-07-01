<?php

namespace App\Services\Purchases;

use App\Models\Purchase;
use App\Services\DocumentVerificationService;

class PurchaseInvoiceViewData
{
    /**
     * @return array<string, mixed>
     */
    public function forPurchase(Purchase $purchase): array
    {
        $purchase->loadMissing([
            'items' => fn ($query) => $query->orderBy('id'),
            'items.product.unit',
            'items.product.saleUnit',
            'items.unit',
            'supplier',
            'warehouse',
            'creator',
            'supplierPayments',
        ]);

        $company = config('company');
        $logoRelative = $company['logo'] ?? null;
        $logoPath = $logoRelative ? public_path($logoRelative) : null;
        $logoUrl = ($logoPath && is_file($logoPath)) ? asset($logoRelative) : null;
        $logoExists = $logoPath && is_file($logoPath);
        $verification = app(DocumentVerificationService::class)->forDocument(
            DocumentVerificationService::TYPE_PURCHASE,
            $purchase->id,
            $purchase->invoice_no,
        );
        $verificationThermal = app(DocumentVerificationService::class)->forDocument(
            DocumentVerificationService::TYPE_PURCHASE,
            $purchase->id,
            $purchase->invoice_no,
            88,
        );

        return [
            'purchase' => $purchase,
            'company' => $company,
            'logoUrl' => $logoUrl,
            'logoPdfPath' => $logoExists ? $logoPath : null,
            'verificationUrl' => $verification['verificationUrl'],
            'qrCodeDataUri' => $verification['qrCodeDataUri'],
            'qrCodeDataUriThermal' => $verificationThermal['qrCodeDataUri'],
            'preparedBy' => $purchase->creator?->name ?? '—',
            'formatMoney' => fn ($amount) => $company['currency_symbol'].' '.number_format((float) $amount, 2),
        ];
    }
}
