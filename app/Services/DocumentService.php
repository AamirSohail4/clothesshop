<?php

namespace App\Services;

use App\Models\DeliveryChallan;
use App\Models\Sale;
use App\Services\Sales\InvoiceViewData;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class DocumentService
{
    public function generateInvoicePdf(Sale $sale): Response
    {
        $data = app(InvoiceViewData::class)->forSale($sale);

        return Pdf::loadView('invoices.pdf', $data)
            ->setPaper('a4', 'portrait')
            ->stream("invoice-{$sale->sale_number}.pdf");
    }

    public function generateChallanPdf(DeliveryChallan $challan): Response
    {
        $challan->load(['lines.product.unit', 'sale.customer', 'sale.warehouse']);

        return Pdf::loadView('pdf.challan', ['challan' => $challan])
            ->stream("challan-{$challan->challan_no}.pdf");
    }
}
