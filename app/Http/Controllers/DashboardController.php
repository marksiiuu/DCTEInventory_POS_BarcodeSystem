<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;

class DashboardController extends Controller
{
    public function __invoke()
    {
        // One query for all the headline numbers. Deleted products are left out automatically.
        $row = Product::query()->toBase()->selectRaw(
            'COUNT(*) AS products,
             COALESCE(SUM(quantity), 0) AS units,
             COALESCE(SUM(quantity * purchase_price), 0) AS cost_value,
             COALESCE(SUM(quantity * selling_price), 0) AS retail_value,
             COALESCE(SUM(CASE WHEN quantity = 0 THEN 1 ELSE 0 END), 0) AS out_count,
             COALESCE(SUM(CASE WHEN quantity > 0 AND quantity <= low_stock_threshold THEN 1 ELSE 0 END), 0) AS low_count'
        )->first();

        $totals = [
            'products'     => (int) $row->products,
            'units'        => (int) $row->units,
            'cost_value'   => (float) $row->cost_value,
            'retail_value' => (float) $row->retail_value,
            'out'          => (int) $row->out_count,
            'low'          => (int) $row->low_count,
        ];
        $totals['in'] = $totals['products'] - $totals['out'] - $totals['low'];

        $restock = Product::with('category')->needsRestock()
            ->orderBy('quantity')->orderBy('name')->limit(8)->get();

        $categories = Category::withSum('products as units', 'quantity')
            ->withCount('products')
            ->orderByDesc('units')->orderBy('name')->get();

        $recent = StockMovement::with(['product', 'user'])
            ->latest()->latest('id')->limit(8)->get();

        return view('dashboard', [
            'totals'     => $totals,
            'restock'    => $restock,
            'categories' => $categories,
            'recent'     => $recent,
            'flow'       => $this->lastSevenDays(),
        ]);
    }

    /** Units added and removed per day for the last 7 days (today included). */
    private function lastSevenDays(): array
    {
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = now()->subDays($i);
            $days[$d->toDateString()] = ['label' => $d->format('M j'), 'in' => 0, 'out' => 0];
        }

        StockMovement::where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->get(['type', 'quantity', 'balance_before', 'balance_after', 'created_at'])
            ->each(function (StockMovement $m) use (&$days) {
                $key = $m->created_at->toDateString();
                if (! isset($days[$key])) {
                    return;
                }
                $delta = $m->delta;
                if ($delta > 0) {
                    $days[$key]['in'] += $delta;
                } elseif ($delta < 0) {
                    $days[$key]['out'] += -$delta;
                }
            });

        return array_values($days);
    }
}
