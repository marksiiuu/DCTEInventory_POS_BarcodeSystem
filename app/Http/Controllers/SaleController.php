<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\StockService;
use App\Support\LikeSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function index(Request $r)
    {
        $sales = Sale::with('user')
            ->withCount('items')
            ->when($r->filled('q'), fn ($q) => $q->where(function ($w) use ($r) {
                LikeSearch::where($w, 'invoice_number', (string) $r->q);
                LikeSearch::where($w, 'customer_name', (string) $r->q, 'or');
            }))
            ->when($r->filled('payment_method'), fn ($q) => $q->where('payment_method', $r->payment_method))
            ->when($r->filled('status'), fn ($q) => $q->where('status', $r->status))
            ->when($r->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $r->from))
            ->when($r->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $r->to))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'today_total' => Sale::completed()->whereDate('created_at', today())->sum('total'),
            'today_count' => Sale::completed()->whereDate('created_at', today())->count(),
            'all_total' => Sale::completed()->sum('total'),
        ];

        $currency = Setting::getValue('currency_symbol', '₱');

        return view('sales.index', compact('sales', 'summary', 'currency'));
    }

    public function show(Sale $sale)
    {
        $sale->load(['user', 'voidedBy', 'items']);
        $settings = Setting::allKeyed();

        return view('sales.show', compact('sale', 'settings'));
    }

    public function void(Request $r, Sale $sale, StockService $stock)
    {
        $data = $r->validate([
            'void_reason' => ['required', 'string', 'max:255'],
        ]);

        if ($sale->isVoided()) {
            return redirect()->route('sales.show', $sale)->with('error', 'This sale has already been voided.');
        }

        DB::transaction(function () use ($sale, $data, $stock) {
            $locked = Sale::with('items')->lockForUpdate()->findOrFail($sale->id);
            if ($locked->isVoided()) {
                return;
            }

            foreach ($locked->items as $item) {
                if ($item->pc_bundle_id || ! empty($item->bundle_components)) {
                    foreach ((array) $item->bundle_components as $comp) {
                        $stock->stockIn(
                            (int) $comp['product_id'],
                            (int) $item->quantity * (int) $comp['qty_per_bundle'],
                            "Void/Return {$locked->invoice_number} (Bundle {$item->product_code}): {$data['void_reason']}",
                            auth()->id(),
                            null,
                            true
                        );
                    }
                } elseif ($item->product_id) {
                    $stock->stockIn(
                        $item->product_id,
                        $item->quantity,
                        "Void/Return {$locked->invoice_number}: {$data['void_reason']}",
                        auth()->id(),
                        null,
                        true
                    );
                }
            }

            $locked->update([
                'status' => 'voided',
                'void_reason' => $data['void_reason'],
                'voided_at' => now(),
                'voided_by' => auth()->id(),
            ]);

            AuditLog::record(
                'POS',
                'void',
                "Voided {$locked->invoice_number} (" . number_format((float) $locked->total, 2) . ") — {$data['void_reason']}"
            );
        });

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', "Sale {$sale->invoice_number} voided and stock restored.");
    }
}
