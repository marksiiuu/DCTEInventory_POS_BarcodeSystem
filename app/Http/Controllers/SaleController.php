<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Setting;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function index(Request $r)
    {
        $sales = Sale::with('user')
            ->withCount('items')
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('invoice_number', 'like', "%{$r->q}%")
                ->orWhere('customer_name', 'like', "%{$r->q}%")))
            ->when($r->filled('payment_method'), fn ($q) => $q->where('payment_method', $r->payment_method))
            ->when($r->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $r->from))
            ->when($r->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $r->to))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'today_total' => Sale::whereDate('created_at', today())->sum('total'),
            'today_count' => Sale::whereDate('created_at', today())->count(),
            'all_total' => Sale::sum('total'),
        ];

        $currency = Setting::getValue('currency_symbol', '₱');

        return view('sales.index', compact('sales', 'summary', 'currency'));
    }

    public function show(Sale $sale)
    {
        $sale->load(['user', 'items']);
        $settings = Setting::allKeyed();

        return view('sales.show', compact('sale', 'settings'));
    }
}
