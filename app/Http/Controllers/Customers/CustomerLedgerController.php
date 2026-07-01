<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerLedger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerLedgerController extends Controller
{
    public function show(Request $request, Customer $customer): View
    {
        $filters = [
            'date_from' => (string) $request->query('date_from', ''),
            'date_to' => (string) $request->query('date_to', ''),
        ];

        $query = CustomerLedger::query()
            ->where('customer_id', $customer->id)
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
        $entries = $query->paginate(50)->withQueryString();

        return view('customers.khata', [
            'customer' => $customer->fresh(),
            'entries' => $entries,
            'filters' => $filters,
        ]);
    }
}
