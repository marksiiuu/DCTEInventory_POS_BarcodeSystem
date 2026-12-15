<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\PcBundle;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Services\StockService;
use App\Support\Warranty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public const PER_PAGE = 24;

    public function index(Request $r)
    {
        $inStockOnly = $r->has('in_stock') ? $r->boolean('in_stock') : true;
        $scope = $this->resolveScope($r);

        $products = $scope === 'bundles'
            ? Product::whereRaw('1 = 0')->paginate(self::PER_PAGE)
            : $this->productQuery($r, $scope)->paginate(self::PER_PAGE);

        $bundles = ($scope === 'all' || $scope === 'bundles') && ! (filled($r->query('cat')) && $r->query('cat') !== 'all')
            ? $this->bundleList($r, $inStockOnly)
            : collect();

        $categories = Category::orderBy('name')->get(['id', 'name']);
        $settings = Setting::allKeyed();

        return view('pos.index', compact('products', 'bundles', 'categories', 'settings', 'inStockOnly', 'scope'));
    }

    public function products(Request $r)
    {
        $inStockOnly = $r->has('in_stock') ? $r->boolean('in_stock') : true;
        $scope = $this->resolveScope($r);

        if ($scope === 'bundles') {
            $bundleItems = $this->bundleList($r, $inStockOnly)->values();

            return response()->json([
                'items' => $bundleItems,
                'bundles' => [],
                'current_page' => 1,
                'last_page' => 1,
                'total' => $bundleItems->count(),
                'has_more' => false,
            ]);
        }

        $paginator = $this->productQuery($r, $scope)->paginate(self::PER_PAGE);

        $bundles = ($scope === 'all' && $paginator->currentPage() === 1 && (! filled($r->query('cat')) || $r->query('cat') === 'all'))
            ? $this->bundleList($r, $inStockOnly)->values()
            : collect();

        return response()->json([
            'items' => collect($paginator->items())->map(fn (Product $p) => [
                'kind' => 'product',
                'id' => $p->id,
                'product_code' => $p->product_code,
                'name' => $p->name,
                'condition' => $p->condition ?? 'brand_new',
                'condition_label' => $p->condition_label,
                'is_pre_owned' => $p->is_pre_owned,
                'category_id' => $p->category_id,
                'category' => $p->category?->name,
                'brand' => $p->brand?->name,
                'barcode' => $p->barcode,
                'image_url' => $p->image_url,
                'placeholder_icon' => $p->placeholder_icon,
                'selling_price' => (float) $p->selling_price,
                'quantity' => (int) $p->quantity,
                'status_badge' => $p->status_badge,
                'has_warranty' => $p->has_warranty,
                'warranty_label' => $p->warranty_label,
                'warranty_terms' => $p->warranty_terms,
            ])->values(),
            'bundles' => $bundles,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function store(Request $r, StockService $stock)
    {
        $data = $r->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['required', 'in:cash,gcash,card,bank_transfer'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.type' => ['nullable', 'in:product,bundle'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.bundle_id' => ['nullable', 'integer', 'exists:pc_bundles,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
        ], [
            'items.*.unit_price.numeric' => 'Each item price must be a valid number.',
            'items.*.unit_price.min' => 'An item price cannot be negative.',
            'items.*.unit_price.max' => 'An item price is too large.',
        ]);

        $taxRate = (float) Setting::getValue('tax_rate', '0');

        $sale = DB::transaction(function () use ($data, $stock, $taxRate) {
            $subtotal = 0;
            $preparedLines = [];
            $neededProductIds = [];

            foreach ($data['items'] as $index => $row) {
                $qty = (int) $row['quantity'];
                $type = $row['type'] ?? 'product';
                $override = array_key_exists('unit_price', $row) && $row['unit_price'] !== null && $row['unit_price'] !== ''
                    ? round((float) $row['unit_price'], 2)
                    : null;

                if ($type === 'bundle') {
                    $bundleId = $row['bundle_id'] ?? null;
                    if (! $bundleId) {
                        throw ValidationException::withMessages(["items.{$index}.bundle_id" => 'Bundle ID is required.']);
                    }

                    $bundle = PcBundle::with('items')->findOrFail($bundleId);
                    if (! $bundle->is_active || $bundle->trashed() || $bundle->items->isEmpty()) {
                        throw ValidationException::withMessages([
                            "items.{$index}.bundle_id" => "PC bundle {$bundle->name} is currently unavailable.",
                        ]);
                    }

                    foreach ($bundle->items as $component) {
                        $neededProductIds[] = (int) $component->product_id;
                    }

                    $masterPrice = round((float) $bundle->selling_price, 2);
                    $unitPrice = $override ?? $masterPrice;
                    $lineSubtotal = round($unitPrice * $qty, 2);
                    $subtotal += $lineSubtotal;

                    $preparedLines[] = [
                        'type' => 'bundle',
                        'bundle' => $bundle,
                        'quantity' => $qty,
                        'master_price' => $masterPrice,
                        'unit_price' => $unitPrice,
                        'price_overridden' => abs($unitPrice - $masterPrice) > 0.001,
                        'subtotal' => $lineSubtotal,
                    ];
                } else {
                    $productId = $row['product_id'] ?? null;
                    if (! $productId) {
                        throw ValidationException::withMessages(["items.{$index}.product_id" => 'Product ID is required.']);
                    }

                    $neededProductIds[] = (int) $productId;

                    $preparedLines[] = [
                        'type' => 'product',
                        'product_id' => (int) $productId,
                        'quantity' => $qty,
                        'override' => $override,
                    ];
                }
            }

            $uniqueIds = array_values(array_unique($neededProductIds));
            sort($uniqueIds);
            $lockedProducts = Product::whereIn('id', $uniqueIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($preparedLines as $idx => &$line) {
                if ($line['type'] === 'product') {
                    $product = $lockedProducts->get($line['product_id']);
                    if (! $product) {
                        throw ValidationException::withMessages(["items.{$idx}.product_id" => 'Selected product is no longer available.']);
                    }
                    $masterPrice = round((float) $product->selling_price, 2);
                    $unitPrice = $line['override'] ?? $masterPrice;
                    $line['product'] = $product;
                    $line['master_price'] = $masterPrice;
                    $line['unit_price'] = $unitPrice;
                    $line['price_overridden'] = abs($unitPrice - $masterPrice) > 0.001;
                    $line['subtotal'] = round($unitPrice * $line['quantity'], 2);
                    $subtotal += $line['subtotal'];
                }
            }
            unset($line);

            $discount = min((float) ($data['discount'] ?? 0), $subtotal);
            $taxable = max(0, $subtotal - $discount);
            $tax = round($taxable * ($taxRate / 100), 2);
            $total = round($taxable + $tax, 2);
            $amountPaid = (float) $data['amount_paid'];

            if ($amountPaid < $total) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'Amount paid cannot be less than the total due (' . number_format($total, 2) . ').',
                ]);
            }

            $invoice = $this->newInvoiceNumber();

            $sale = Sale::create([
                'invoice_number' => $invoice,
                'user_id' => auth()->id(),
                'customer_name' => ($data['customer_name'] ?? null) ?: 'Walk-in Customer',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => $tax,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'amount_paid' => $amountPaid,
                'change_amount' => round($amountPaid - $total, 2),
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($preparedLines as $line) {
                if ($line['type'] === 'bundle') {
                    /** @var PcBundle $bundle */
                    $bundle = $line['bundle'];
                    $snapshot = [];

                    foreach ($bundle->items as $component) {
                        $compProduct = $lockedProducts->get($component->product_id);
                        if (! $compProduct || $compProduct->trashed()) {
                            throw ValidationException::withMessages([
                                'items' => "A component required by {$bundle->name} is unavailable.",
                            ]);
                        }

                        $deductQty = $line['quantity'] * (int) $component->quantity;
                        $stock->stockOut(
                            $compProduct,
                            $deductQty,
                            "POS Bundle Sale {$invoice} ({$bundle->bundle_code})",
                            auth()->id()
                        );

                        $snapshot[] = [
                            'product_id' => $compProduct->id,
                            'product_name' => $compProduct->name,
                            'product_code' => $compProduct->product_code,
                            'qty_per_bundle' => (int) $component->quantity,
                        ];
                    }

                    $warrantyDays = (int) ($bundle->warranty_days ?? 0);
                    $warrantyValue = $bundle->warranty_value !== null ? (int) $bundle->warranty_value : null;
                    $warrantyUnit = $bundle->warranty_unit;

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => null,
                        'pc_bundle_id' => $bundle->id,
                        'product_name' => $bundle->name,
                        'product_code' => $bundle->bundle_code,
                        'condition' => $bundle->condition,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'original_unit_price' => $line['master_price'],
                        'price_overridden' => $line['price_overridden'],
                        'subtotal' => $line['subtotal'],
                        'bundle_components' => $snapshot,
                        'warranty_days' => $warrantyDays > 0 ? $warrantyDays : null,
                        'warranty_label' => $warrantyDays > 0 ? Warranty::label($warrantyValue, $warrantyUnit, $warrantyDays) : null,
                        'warranty_terms' => filled($bundle->warranty_terms) ? $bundle->warranty_terms : null,
                        'warranty_expires_at' => Warranty::expiresAt($warrantyValue, $warrantyUnit, $warrantyDays),
                    ]);
                } else {
                    /** @var Product $product */
                    $product = $line['product'];
                    $stock->stockOut(
                        $product,
                        $line['quantity'],
                        "POS Sale {$invoice}",
                        auth()->id()
                    );

                    $warrantyDays = (int) ($product->warranty_days ?? 0);
                    $warrantyValue = $product->warranty_value !== null ? (int) $product->warranty_value : null;
                    $warrantyUnit = $product->warranty_unit;

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'pc_bundle_id' => null,
                        'product_name' => $product->name,
                        'product_code' => $product->product_code,
                        'condition' => $product->condition ?? 'brand_new',
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'original_unit_price' => $line['master_price'],
                        'price_overridden' => $line['price_overridden'],
                        'subtotal' => $line['subtotal'],
                        'warranty_days' => $warrantyDays > 0 ? $warrantyDays : null,
                        'warranty_label' => $warrantyDays > 0 ? Warranty::label($warrantyValue, $warrantyUnit, $warrantyDays) : null,
                        'warranty_terms' => filled($product->warranty_terms) ? $product->warranty_terms : null,
                        'warranty_expires_at' => Warranty::expiresAt($warrantyValue, $warrantyUnit, $warrantyDays),
                    ]);
                }
            }

            $overriddenCount = collect($preparedLines)
                ->filter(fn (array $line) => $line['price_overridden'] ?? false)
                ->count();
            $overrideNote = $overriddenCount > 0 ? " with {$overriddenCount} price override(s)" : '';

            AuditLog::record(
                'POS',
                'sale',
                "Completed sale {$invoice} for {$sale->customer_name} totaling " . number_format($total, 2) . $overrideNote
            );

            return $sale;
        });

        if ($r->expectsJson()) {
            return response()->json([
                'success' => true,
                'sale_id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'redirect' => route('sales.show', $sale),
            ]);
        }

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', "Sale {$sale->invoice_number} completed successfully.");
    }

    private function resolveScope(Request $r): string
    {
        $scope = (string) $r->query('scope', 'all');

        return in_array($scope, ['all', 'brand_new', 'pre_owned', 'bundles'], true) ? $scope : 'all';
    }

    private function productQuery(Request $r, string $scope = 'all')
    {
        $term = trim((string) $r->query('q', ''));
        $cat = $r->query('cat');
        $inStockOnly = $r->has('in_stock') ? $r->boolean('in_stock') : true;

        return Product::with(['category', 'brand', 'barcodes'])
            ->search($term !== '' ? $term : null)
            ->when(in_array($scope, ['brand_new', 'pre_owned'], true), fn ($q) => $q->where('condition', $scope))
            ->when(filled($cat) && $cat !== 'all', fn ($q) => $q->where('category_id', $cat))
            ->when($inStockOnly, fn ($q) => $q->where('quantity', '>', 0))
            ->orderBy('name');
    }

    private function bundleList(Request $r, bool $inStockOnly)
    {
        $term = trim((string) $r->query('q', ''));

        return PcBundle::with('items.product')
            ->where('is_active', true)
            ->search($term !== '' ? $term : null)
            ->orderBy('name')
            ->get()
            ->filter(fn (PcBundle $b) => ! $inStockOnly || $b->available_quantity > 0)
            ->map(function (PcBundle $b) {
                $qty = $b->available_quantity;

                return [
                    'kind' => 'bundle',
                    'id' => $b->id,
                    'product_code' => $b->bundle_code,
                    'name' => $b->name,
                    'condition' => $b->condition,
                    'condition_label' => $b->condition_label,
                    'is_pre_owned' => $b->is_pre_owned,
                    'image_url' => $b->image_url,
                    'placeholder_icon' => 'bi-pc-display',
                    'selling_price' => (float) $b->selling_price,
                    'quantity' => $qty,
                    'status_badge' => $b->status_badge,
                    'has_warranty' => $b->has_warranty,
                    'warranty_label' => $b->warranty_label,
                    'warranty_terms' => $b->warranty_terms,
                    'components_summary' => $b->items->map(fn ($i) => "{$i->quantity}x " . ($i->product?->name ?? 'Part'))->implode(', '),
                    'components_count' => $b->items->count(),
                ];
            })
            ->values();
    }

    private function newInvoiceNumber(): string
    {
        do {
            $invoice = 'INV-' . now()->format('Ymd') . '-' . Str::upper(Str::random(5));
        } while (Sale::where('invoice_number', $invoice)->exists());

        return $invoice;
    }
}
