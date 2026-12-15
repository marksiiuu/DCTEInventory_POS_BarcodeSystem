<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\StockMovement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function sales(Request $r)
    {
        [$from, $to] = $this->resolveDateRange($r);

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

        if ($r->query('export') === 'pdf') {
            $settings = Setting::allKeyed();
            $pdf = Pdf::loadView('reports.pdf.sales', [
                'from' => $from,
                'to' => $to,
                'currency' => $currency,
                'kpis' => $kpis,
                'dailySales' => $dailySales,
                'topProducts' => $topProducts,
                'paymentBreakdown' => $paymentBreakdown,
                'companyName' => $settings['company_name'] ?? 'DCTE',
                'branchName' => $settings['branch_name'] ?? '',
            ])->setPaper('a4', 'portrait');

            return $pdf->download("sales-report-{$from}-to-{$to}.pdf");
        }

        return view('reports.sales', compact('from', 'to', 'currency', 'kpis', 'dailySales', 'topProducts', 'paymentBreakdown'));
    }

    public function inventory(Request $r)
    {
        [$from, $to] = $this->resolveDateRange($r);
        $r->validate([
            'movement_type' => ['nullable', Rule::in(StockMovement::TYPES)],
        ]);
        $movementType = $r->filled('movement_type') ? (string) $r->query('movement_type') : null;

        $currency = Setting::getValue('currency_symbol', '₱');
        $products = Product::with(['category', 'brand', 'barcodes'])->orderBy('name')->get();

        if ($r->query('export') === 'csv') {
            return response()->streamDownload(function () use ($products) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Code', 'Name', 'Condition', 'Category', 'Brand', 'Barcode', 'Qty', 'Threshold', 'Status', 'Selling Price', 'Stock Value (Retail)']);
                foreach ($products as $p) {
                    fputcsv($out, [
                        $p->product_code,
                        $p->name,
                        $p->condition_label,
                        $p->category?->name,
                        $p->brand?->name,
                        $p->barcodes->pluck('barcode')->implode(' | ') ?: $p->barcode,
                        $p->quantity,
                        $p->low_stock_threshold,
                        $p->stock_status,
                        $p->selling_price,
                        $p->quantity * $p->selling_price,
                    ]);
                }
                fclose($out);
            }, 'inventory-report-' . now()->format('Y-m-d') . '.csv');
        }

        $movementBaseQuery = StockMovement::query()
            ->when($movementType, fn ($q, $v) => $q->where('type', $v))
            ->whereDate('created_at', '>=', $from)
            ->whereDate('created_at', '<=', $to);

        if ($r->query('export') === 'movements_csv') {
            $rows = (clone $movementBaseQuery)->with(['product', 'user'])->latest()->latest('id')->get();

            return response()->streamDownload(function () use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Date', 'Reference', 'Product Code', 'Product', 'Type', 'Change', 'Before', 'After', 'Reason', 'Employee']);
                foreach ($rows as $m) {
                    fputcsv($out, [
                        $m->created_at->format('Y-m-d H:i'),
                        $m->reference,
                        $m->product?->product_code ?? '',
                        $m->product?->name ?? 'Deleted product',
                        $m->type_label,
                        $m->delta,
                        $m->balance_before ?? '',
                        $m->balance_after,
                        $m->reason ?? '',
                        $m->user?->name ?? 'System',
                    ]);
                }
                fclose($out);
            }, "stock-movements-{$from}-to-{$to}.csv");
        }

        $kpis = [
            'total_skus' => $products->count(),
            'total_units' => $products->sum('quantity'),
            'retail_value' => $products->sum(fn ($p) => $p->quantity * (float) $p->selling_price),
            'low_or_out' => $products->filter(fn ($p) => $p->quantity <= $p->low_stock_threshold)->count(),
            'brand_new_skus' => $products->where('condition', 'brand_new')->count(),
            'pre_owned_skus' => $products->where('condition', 'pre_owned')->count(),
        ];

        $categoryBreakdown = Category::with('products')->orderBy('name')->get()->map(function ($cat) {
            return [
                'name' => $cat->name,
                'skus' => $cat->products->count(),
                'units' => $cat->products->sum('quantity'),
                'retail_value' => $cat->products->sum(fn ($p) => $p->quantity * (float) $p->selling_price),
            ];
        });

        $inUnits = 0;
        $outUnits = 0;
        $countOps = 0;
        $totalMovements = 0;

        (clone $movementBaseQuery)
            ->get(['type', 'quantity', 'balance_before', 'balance_after'])
            ->each(function (StockMovement $m) use (&$inUnits, &$outUnits, &$countOps, &$totalMovements) {
                $totalMovements++;
                if ($m->type === 'adjustment') {
                    $countOps++;
                }
                $delta = $m->delta;
                if ($delta > 0) {
                    $inUnits += $delta;
                } elseif ($delta < 0) {
                    $outUnits += abs($delta);
                }
            });

        $movementSummary = [
            'total' => $totalMovements,
            'in_units' => $inUnits,
            'out_units' => $outUnits,
            'net_units' => $inUnits - $outUnits,
            'counts' => $countOps,
        ];

        if ($r->query('export') === 'pdf') {
            $settings = Setting::allKeyed();
            $stockMovements = (clone $movementBaseQuery)
                ->with(['product', 'user'])
                ->latest()
                ->latest('id')
                ->limit(100)
                ->get();

            $pdf = Pdf::loadView('reports.pdf.inventory', [
                'currency' => $currency,
                'products' => $products,
                'kpis' => $kpis,
                'categoryBreakdown' => $categoryBreakdown,
                'from' => $from,
                'to' => $to,
                'movementType' => $movementType,
                'movementSummary' => $movementSummary,
                'stockMovements' => $stockMovements,
                'companyName' => $settings['company_name'] ?? 'DCTE',
                'branchName' => $settings['branch_name'] ?? '',
            ])->setPaper('a4', 'landscape');

            return $pdf->download('inventory-report-' . now()->format('Y-m-d') . '.pdf');
        }

        $restockAlerts = Product::with('category')
            ->needsRestock()
            ->orderBy('quantity')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $stockMovements = (clone $movementBaseQuery)
            ->with(['product', 'user'])
            ->latest()
            ->latest('id')
            ->paginate(10, ['*'], 'movements_page')
            ->withQueryString();

        return view('reports.inventory', compact(
            'currency',
            'products',
            'kpis',
            'categoryBreakdown',
            'restockAlerts',
            'from',
            'to',
            'movementType',
            'movementSummary',
            'stockMovements'
        ));
    }

    private function resolveDateRange(Request $r): array
    {
        $validated = $r->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_values(array_filter([
                'nullable',
                'date_format:Y-m-d',
                ($r->filled('from') && $r->filled('to')) ? 'after_or_equal:from' : null,
            ])),
        ], [
            'from.date_format' => 'The start date must be a valid date (YYYY-MM-DD).',
            'to.date_format' => 'The end date must be a valid date (YYYY-MM-DD).',
            'to.after_or_equal' => 'The end date must be the same as or later than the start date.',
        ]);

        $from = $validated['from'] ?? now()->subDays(29)->toDateString();
        $to = $validated['to'] ?? now()->toDateString();

        if ($to < $from) {
            throw ValidationException::withMessages([
                'to' => 'The end date must be the same as or later than the start date.',
            ]);
        }

        return [$from, $to];
    }
}
