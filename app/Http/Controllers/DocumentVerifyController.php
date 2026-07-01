<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Services\DocumentVerificationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DocumentVerifyController extends Controller
{
    public function __construct(
        protected DocumentVerificationService $verification,
    ) {}

    public function show(Request $request, string $type, int $id, string $sig): View
    {
        $document = $this->resolveDocument($type, $id);

        if ($document === null) {
            return view('documents.verify', [
                'valid' => false,
                'typeLabel' => $this->verification->labelForType($type),
                'message' => 'Document not found.',
            ]);
        }

        $number = $document['number'];
        $valid = $this->verification->isValid($type, $id, $number, $sig);

        return view('documents.verify', [
            'valid' => $valid,
            'typeLabel' => $this->verification->labelForType($type),
            'message' => $valid
                ? 'This document is authentic and was issued by '.config('company.name').'.'
                : 'This document could not be verified. The QR code may be invalid or tampered.',
            'document' => $valid ? $document : null,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function resolveDocument(string $type, int $id): ?array
    {
        $currency = config('company.currency_symbol', 'Rs');
        $formatMoney = fn ($amount) => $currency.' '.number_format((float) $amount, 2);

        return match ($type) {
            DocumentVerificationService::TYPE_SALE => $this->saleDocument($id, $formatMoney),
            DocumentVerificationService::TYPE_PAYMENT => $this->paymentDocument($id, $formatMoney),
            DocumentVerificationService::TYPE_PURCHASE => $this->purchaseDocument($id, $formatMoney),
            default => null,
        };
    }

    /**
     * @param  callable(float|int|string): string  $formatMoney
     * @return array<string, mixed>|null
     */
    protected function saleDocument(int $id, callable $formatMoney): ?array
    {
        $sale = Sale::query()->with('customer')->find($id);

        if (! $sale) {
            return null;
        }

        return [
            'number' => $sale->sale_number,
            'date' => $sale->sale_date?->format('d M Y'),
            'party_label' => 'Customer',
            'party_name' => $sale->customer?->name ?? 'Walk-In Customer',
            'amount_label' => 'Grand Total',
            'amount' => $formatMoney($sale->grand_total),
            'status' => $sale->status->label(),
        ];
    }

    /**
     * @param  callable(float|int|string): string  $formatMoney
     * @return array<string, mixed>|null
     */
    protected function paymentDocument(int $id, callable $formatMoney): ?array
    {
        $payment = Payment::query()->with('customer')->find($id);

        if (! $payment || $payment->party_type->value !== 'customer') {
            return null;
        }

        return [
            'number' => $payment->number,
            'date' => $payment->payment_date?->format('d M Y'),
            'party_label' => 'Received From',
            'party_name' => $payment->customer?->name ?? '—',
            'amount_label' => 'Amount Received',
            'amount' => $formatMoney($payment->amount),
            'status' => $payment->mode->label(),
        ];
    }

    /**
     * @param  callable(float|int|string): string  $formatMoney
     * @return array<string, mixed>|null
     */
    protected function purchaseDocument(int $id, callable $formatMoney): ?array
    {
        $purchase = Purchase::query()->with('supplier')->find($id);

        if (! $purchase) {
            return null;
        }

        return [
            'number' => $purchase->invoice_no,
            'date' => $purchase->purchase_date?->format('d M Y'),
            'party_label' => 'Supplier',
            'party_name' => $purchase->supplier?->name ?? '—',
            'amount_label' => 'Total Amount',
            'amount' => $formatMoney($purchase->total_amount),
            'status' => ucfirst($purchase->payment_status),
        ];
    }
}
