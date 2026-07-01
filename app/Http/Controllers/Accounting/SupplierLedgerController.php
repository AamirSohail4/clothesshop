<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\SupplierLedger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierLedgerController extends Controller
{
    public function show(Request $request, Supplier $supplier): View
    {
        $filters = [
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
        ];

        $query = SupplierLedger::query()
            ->where('supplier_id', $supplier->id)
            ->with('reference')
            ->orderByDesc('entry_date')
            ->orderByDesc('id');

        if ($filters['date_from'] !== '') {
            $query->whereDate('entry_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('entry_date', '<=', $filters['date_to']);
        }

        /** @var LengthAwarePaginator $entries */
        $entries = $query->paginate(25)->withQueryString();

        return view('accounting.supplier-ledger', [
            'supplier' => $supplier,
            'entries' => $entries,
            'filters' => $filters,
        ]);
    }
}
