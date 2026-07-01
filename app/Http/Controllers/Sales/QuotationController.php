<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class QuotationController extends Controller
{
    public function index(): View
    {
        return view('sales.quotations.index', [
            'title' => 'Quotations',
            'description' => 'Create and manage customer quotations for iron, cement, and building materials.',
            'features' => [
                'Convert quotations to confirmed sales',
                'Track validity dates and customer approvals',
                'Print professional quotation PDFs',
            ],
        ]);
    }
}
