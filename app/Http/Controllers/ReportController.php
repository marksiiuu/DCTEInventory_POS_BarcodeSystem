<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function sales(Request $r)
    {
        $from = $r->input('from', now()->subDays(29)->toDateString());
        $to = $r->input('to', now()->toDateString());
        $currency = Setting::getValue('currency_symbol', '₱');

        $baseQuery = Sale::completed()
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to);

        if ($r->query('export') === 'csv') {
            $rows = (clone $baseQuery)->with('user')->latest()->get();

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Invoice', 'Date', 'Customer', 'Cashier', 'Payment Method', 'Subtotal', 'Discount', 'Tax', 'Total']);
                foreach ($rows as $s) {
                    fputcsv($out, [
                        $s->invoice_number,
                        $s->created_at->format('Y-m-d H:i'),
                        $s->customer_name,
                        $s->user?->name ?? 'System',
                        $s->payment_method,
                        $s->subtotal,
                        $s->discount,
                        $s->tax,
                        $s->total,
                    ]);
                }
                fclose($out);
            }, "sales-report-{$from}-to-{$to}.csv");
        }

        $kpis = [
            'revenue' => (clone $baseQuery)->sum('total'),
            'transactions' => (clone $baseQuery)->count(),
            'avg_order' => (clone $baseQuery)->avg('total') ?? 0,
            'units_sold' => SaleItem::whereHas('sale', fn ($q) => $q->completed()
                ->whereDate('created_at', '>=', $from)
                ->whereDate('created_at', '<=', $to))->sum('quantity'),
        ];

        $dailySales = (clone $baseQuery)
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(total) as revenue'))
            ->groupBy('day')
            ->orderByDesc('day')
            ->get();

        $topProducts = SaleItem::select(
            'product_code',
            'product_name',
            DB::raw('SUM(quantity) as units'),
            DB::raw('SUM(subtotal) as revenue')
        )
            ->whereHas('sale', fn ($q) => $q->completed()
                ->whereDate('created_at', '>=', $from)
                ->whereDate('created_at', '<=', $to))
            ->groupBy('product_code', 'product_name')
            ->orderByDesc('revenue')
            ->limit(10)
            ->get();

        $paymentBreakdown = (clone $baseQuery)
            ->select('payment_method', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(total) as revenue'))
            ->groupBy('payment_method')
            ->get();

        return view('reports.sales', compact('from', 'to', 'currency', 'kpis', 'dailySales', 'topProducts', 'paymentBreakdown'));
    }

    public function inventory(Request $r)
    {
        $currency = Setting::getValue('currency_symbol', '₱');
        $products = Product::with(['category', 'brand', 'barcodes'])->orderBy('name')->get();

        if ($r->query('export') === 'csv') {
            return response()->streamDownload(function () use ($products) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Code', 'Name', 'Category', 'Brand', 'Barcode', 'Qty', 'Threshold', 'Status', 'Cost Price', 'Selling Price', 'Stock Value (Cost)', 'Stock Value (Retail)']);
                foreach ($products as $p) {
                    fputcsv($out, [
                        $p->product_code,
                        $p->name,
                        $p->category?->name,
                        $p->brand?->name,
                        $p->barcodes->pluck('barcode')->implode(' | ') ?: $p->barcode,
                        $p->quantity,
                        $p->low_stock_threshold,
                        $p->stock_status,
                        $p->purchase_price,
                        $p->selling_price,
                        $p->quantity * $p->purchase_price,
                        $p->quantity * $p->selling_price,
                    ]);
                }
                fclose($out);
            }, 'inventory-report-' . now()->format('Y-m-d') . '.csv');
        }

        $kpis = [
            'total_skus' => $products->count(),
            'total_units' => $products->sum('quantity'),
            'cost_value' => $products->sum(fn ($p) => $p->quantity * (float) $p->purchase_price),
            'retail_value' => $products->sum(fn ($p) => $p->quantity * (float) $p->selling_price),
            'low_or_out' => $products->filter(fn ($p) => $p->quantity <= $p->low_stock_threshold)->count(),
        ];

        $categoryBreakdown = Category::with('products')->orderBy('name')->get()->map(function ($cat) {
            return [
                'name' => $cat->name,
                'skus' => $cat->products->count(),
                'units' => $cat->products->sum('quantity'),
                'retail_value' => $cat->products->sum(fn ($p) => $p->quantity * (float) $p->selling_price),
            ];
        });

        $restockAlerts = $products->filter(fn ($p) => $p->quantity <= $p->low_stock_threshold)->sortBy('quantity');

        return view('reports.inventory', compact('currency', 'products', 'kpis', 'categoryBreakdown', 'restockAlerts'));
    }
}
