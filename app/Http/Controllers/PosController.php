<?php

namespace App\Http\Controllers;

use App\Http\Requests\OverridePriceRequest;
use App\Http\Requests\StorePosSaleRequest;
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
                'warranty_days' => $p->warranty_days,
                'warranty_label' => $p->warranty_label,
                'warranty_terms' => $p->warranty_terms,
                'status_badge' => $p->status_badge,
            ])->values(),
            'bundles' => $bundles,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'has_more' => $paginator->hasMorePages(),
        ]);
    }

    public function overridePrice(OverridePriceRequest $r)
    {
        $data = $r->validated();
        $type = $data['type'] ?? 'product';

        $item = $type === 'bundle'
            ? PcBundle::findOrFail($data['bundle_id'])
            : Product::findOrFail($data['product_id']);

        $originalPrice = round((float) $item->selling_price, 2);
        $currentPrice = isset($data['current_unit_price']) && $data['current_unit_price'] !== null
            ? round((float) $data['current_unit_price'], 2)
            : $originalPrice;
        $newPrice = round((float) $data['new_unit_price'], 2);

        if (abs($newPrice - $currentPrice) < 0.01 || abs($newPrice - $originalPrice) < 0.01) {
            throw ValidationException::withMessages([
                'new_unit_price' => 'New unit price must be different from the current price (' . number_format($currentPrice, 2) . ').',
            ]);
        }

        return response()->json([
            'success' => true,
            'original_unit_price' => $originalPrice,
            'override_unit_price' => $newPrice,
            'reason' => trim((string) $data['reason']),
        ]);
    }

    public function store(StorePosSaleRequest $r, StockService $stock)
    {
        $data = $r->validated();

        $taxRate = (float) Setting::getValue('tax_rate', '0');
        $saleDate = now()->startOfDay();
        $warrantyStartDate = $saleDate->toDateString();

        $sale = DB::transaction(function () use ($data, $stock, $taxRate, $saleDate, $warrantyStartDate) {
            $subtotal = 0;
            $preparedLines = [];
            $neededProductIds = [];

            foreach ($data['items'] as $index => $row) {
                $qty = (int) $row['quantity'];
                $type = $row['type'] ?? 'product';
                $overrideUnitPrice = isset($row['override_unit_price']) && $row['override_unit_price'] !== null
                    ? round((float) $row['override_unit_price'], 2)
                    : null;
                $legacyUnitPrice = array_key_exists('unit_price', $row) && $row['unit_price'] !== null && $row['unit_price'] !== ''
                    ? round((float) $row['unit_price'], 2)
                    : null;
                $overrideReason = filled($row['override_reason'] ?? null) ? trim((string) $row['override_reason']) : null;
                $explicitWarrantyDays = isset($row['warranty_days']) && $row['warranty_days'] !== null
                    ? (int) $row['warranty_days']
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

                    $pricing = $this->prepareLinePricing(
                        (float) $bundle->selling_price,
                        $qty,
                        $overrideUnitPrice,
                        $legacyUnitPrice,
                        $overrideReason,
                        $index,
                        $bundle->name
                    );
                    $warranty = $this->resolveWarrantySnapshot($bundle, $explicitWarrantyDays, $saleDate, $warrantyStartDate);
                    $subtotal += $pricing['final_price'];

                    $preparedLines[] = $pricing + $warranty + [
                        'type' => 'bundle',
                        'bundle' => $bundle,
                        'quantity' => $qty,
                    ];
                } else {
                    $productId = $row['product_id'] ?? null;
                    if (! $productId) {
                        throw ValidationException::withMessages(["items.{$index}.product_id" => 'Product ID is required.']);
                    }

                    $neededProductIds[] = (int) $productId;

                    $preparedLines[] = [
                        'index' => $index,
                        'type' => 'product',
                        'product_id' => (int) $productId,
                        'quantity' => $qty,
                        'override_unit_price' => $overrideUnitPrice,
                        'legacy_unit_price' => $legacyUnitPrice,
                        'override_reason' => $overrideReason,
                        'explicit_warranty_days' => $explicitWarrantyDays,
                    ];
                }
            }

            $uniqueIds = array_values(array_unique($neededProductIds));
            sort($uniqueIds);
            $lockedProducts = Product::whereIn('id', $uniqueIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($preparedLines as &$line) {
                if ($line['type'] === 'product') {
                    $idx = $line['index'];
                    $product = $lockedProducts->get($line['product_id']);
                    if (! $product) {
                        throw ValidationException::withMessages(["items.{$idx}.product_id" => 'Selected product is no longer available.']);
                    }

                    $pricing = $this->prepareLinePricing(
                        (float) $product->selling_price,
                        $line['quantity'],
                        $line['override_unit_price'],
                        $line['legacy_unit_price'],
                        $line['override_reason'],
                        $idx,
                        $product->name
                    );
                    $warranty = $this->resolveWarrantySnapshot($product, $line['explicit_warranty_days'], $saleDate, $warrantyStartDate);

                    $line = array_merge($line, $pricing, $warranty, ['product' => $product]);
                    $subtotal += $pricing['final_price'];
                }
            }
            unset($line);

            $subtotal = round($subtotal, 2);
            $tax = round($subtotal * ($taxRate / 100), 2);
            $total = round($subtotal + $tax, 2);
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
                'discount' => 0,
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

                    $saleItem = SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => null,
                        'pc_bundle_id' => $bundle->id,
                        'product_name' => $bundle->name,
                        'product_code' => $bundle->bundle_code,
                        'condition' => $bundle->condition,
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'original_unit_price' => $line['original_unit_price'],
                        'price_overridden' => $line['price_overridden'],
                        'override_unit_price' => $line['override_unit_price'],
                        'override_reason' => $line['override_reason'],
                        'overridden_by' => $line['overridden_by'],
                        'subtotal' => $line['final_price'],
                        'final_price' => $line['final_price'],
                        'warranty_days' => $line['warranty_days'],
                        'warranty_start_date' => $line['warranty_start_date'],
                        'warranty_end_date' => $line['warranty_end_date'],
                        'warranty_label' => $line['warranty_label'],
                        'warranty_terms' => $line['warranty_terms'],
                        'warranty_expires_at' => $line['warranty_expires_at'],
                        'bundle_components' => $snapshot,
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

                    $saleItem = SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $product->id,
                        'pc_bundle_id' => null,
                        'product_name' => $product->name,
                        'product_code' => $product->product_code,
                        'condition' => $product->condition ?? 'brand_new',
                        'quantity' => $line['quantity'],
                        'unit_price' => $line['unit_price'],
                        'original_unit_price' => $line['original_unit_price'],
                        'price_overridden' => $line['price_overridden'],
                        'override_unit_price' => $line['override_unit_price'],
                        'override_reason' => $line['override_reason'],
                        'overridden_by' => $line['overridden_by'],
                        'subtotal' => $line['final_price'],
                        'final_price' => $line['final_price'],
                        'warranty_days' => $line['warranty_days'],
                        'warranty_start_date' => $line['warranty_start_date'],
                        'warranty_end_date' => $line['warranty_end_date'],
                        'warranty_label' => $line['warranty_label'],
                        'warranty_terms' => $line['warranty_terms'],
                        'warranty_expires_at' => $line['warranty_expires_at'],
                    ]);
                }

                if ($saleItem->price_overridden || $saleItem->override_unit_price !== null) {
                    AuditLog::recordPriceOverride(
                        $sale,
                        $saleItem,
                        (float) $saleItem->original_unit_price,
                        (float) ($saleItem->override_unit_price ?? $saleItem->unit_price),
                        (string) ($saleItem->override_reason ?? 'POS unit price override'),
                        auth()->id()
                    );
                }
            }

            AuditLog::record(
                'POS',
                'sale',
                "Completed sale {$invoice} for {$sale->customer_name} totaling " . number_format($total, 2)
            );

            return $sale;
        });

        if ($r->expectsJson()) {
            return response()->json([
                'success' => true,
                'sale_id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'subtotal' => (float) $sale->subtotal,
                'total' => (float) $sale->total,
                'redirect' => route('sales.show', $sale),
            ]);
        }

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', "Sale {$sale->invoice_number} completed successfully.");
    }

    private function prepareLinePricing(
        float $originalUnitPrice,
        int $qty,
        ?float $overrideUnitPrice,
        ?float $legacyUnitPrice,
        ?string $overrideReason,
        int $index,
        string $label
    ): array {
        $originalUnitPrice = round($originalUnitPrice, 2);

        if ($overrideUnitPrice !== null) {
            abort_unless(auth()->user()?->can('override price'), 403);
            $overrideUnitPrice = round($overrideUnitPrice, 2);

            if (abs($overrideUnitPrice - $originalUnitPrice) < 0.01) {
                throw ValidationException::withMessages([
                    "items.{$index}.override_unit_price" => "Override price for {$label} must be different from the current price (" . number_format($originalUnitPrice, 2) . ').',
                ]);
            }

            $effectiveUnitPrice = $overrideUnitPrice;
            $priceOverridden = true;
            $reason = trim((string) $overrideReason);
            $overriddenBy = auth()->id();
        } elseif ($legacyUnitPrice !== null && abs($legacyUnitPrice - $originalUnitPrice) > 0.001) {
            abort_unless(auth()->user()?->can('override price'), 403);
            $overrideUnitPrice = round($legacyUnitPrice, 2);
            $effectiveUnitPrice = $overrideUnitPrice;
            $priceOverridden = true;
            $reason = $overrideReason ?: null;
            $overriddenBy = auth()->id();
        } else {
            $effectiveUnitPrice = $originalUnitPrice;
            $priceOverridden = false;
            $overrideUnitPrice = null;
            $reason = null;
            $overriddenBy = null;
        }

        $finalPrice = round($effectiveUnitPrice * $qty, 2);

        return [
            'original_unit_price' => $originalUnitPrice,
            'unit_price' => $effectiveUnitPrice,
            'price_overridden' => $priceOverridden,
            'override_unit_price' => $overrideUnitPrice,
            'override_reason' => $reason,
            'overridden_by' => $overriddenBy,
            'final_price' => $finalPrice,
        ];
    }

    private function resolveWarrantySnapshot(Product|PcBundle $entity, ?int $explicitDays, \Carbon\CarbonInterface $saleDate, string $warrantyStartDate): array
    {
        $entityDays = (int) ($entity->warranty_days ?? 0);
        $entityValue = $entity->warranty_value !== null ? (int) $entity->warranty_value : null;
        $entityUnit = $entity->warranty_unit;
        $terms = filled($entity->warranty_terms) ? (string) $entity->warranty_terms : null;

        if ($explicitDays !== null && $explicitDays >= 1) {
            $expiresAt = $explicitDays === $entityDays && $entityValue !== null && $entityUnit !== null
                ? Warranty::expiresAt($entityValue, $entityUnit, $explicitDays, $saleDate)
                : $saleDate->copy()->addDays($explicitDays)->toDateString();

            $label = $explicitDays === $entityDays && filled($entity->warranty_label)
                ? $entity->warranty_label
                : Warranty::label(null, null, $explicitDays);

            return [
                'warranty_days' => $explicitDays,
                'warranty_start_date' => $warrantyStartDate,
                'warranty_end_date' => $expiresAt,
                'warranty_label' => $label,
                'warranty_terms' => $terms,
                'warranty_expires_at' => $expiresAt,
            ];
        }

        if ($entityDays > 0) {
            $expiresAt = Warranty::expiresAt($entityValue, $entityUnit, $entityDays, $saleDate);

            return [
                'warranty_days' => $entityDays,
                'warranty_start_date' => $warrantyStartDate,
                'warranty_end_date' => $expiresAt,
                'warranty_label' => Warranty::label($entityValue, $entityUnit, $entityDays),
                'warranty_terms' => $terms,
                'warranty_expires_at' => $expiresAt,
            ];
        }

        return [
            'warranty_days' => null,
            'warranty_start_date' => null,
            'warranty_end_date' => null,
            'warranty_label' => null,
            'warranty_terms' => $terms,
            'warranty_expires_at' => null,
        ];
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
                    'warranty_days' => $b->warranty_days,
                    'warranty_label' => $b->warranty_label,
                    'warranty_terms' => $b->warranty_terms,
                    'status_badge' => $b->status_badge,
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
