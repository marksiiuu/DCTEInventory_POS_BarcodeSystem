<?php
namespace App\Http\Controllers;

use App\Models\{AuditLog, Brand, Category, Product, ProductBarcode, Setting};
use App\Services\{BarcodeService, StockService};
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $r)
    {
        return $this->listing($r, 'new');
    }

    public function preOwned(Request $r)
    {
        return $this->listing($r, 'pre_owned');
    }

    private function listing(Request $r, string $condition)
    {
        $sortable = ['product_code', 'name', 'quantity', 'selling_price', 'created_at'];
        $addedFilter = in_array($r->added, ['7d', 'today'], true)
            ? $r->added
            : ($r->boolean('recent') ? '7d' : null);

        $defaultSort = $addedFilter !== null ? 'created_at' : 'name';
        $defaultDir = $addedFilter !== null ? 'desc' : 'asc';

        $sort = in_array($r->sort, $sortable, true) ? $r->sort : $defaultSort;
        $dir  = $r->has('dir') ? ($r->dir === 'desc' ? 'desc' : 'asc') : $defaultDir;

        $isArchived = $r->status === 'archived';

        $products = ($isArchived ? Product::onlyTrashed() : Product::query())
            ->with(['category', 'brand', 'barcodes'])
            ->where('condition', $condition)
            ->search($r->q)
            ->when($r->category, fn ($q, $v) => $q->where('category_id', $v))
            ->when($r->brand,    fn ($q, $v) => $q->where('brand_id', $v))
            ->when(!$isArchived && $r->status === 'out', fn ($q) => $q->where('quantity', 0))
            ->when(!$isArchived && $r->status === 'low', fn ($q) => $q->where('quantity', '>', 0)
                  ->whereColumn('quantity', '<=', 'low_stock_threshold'))
            ->when(!$isArchived && $r->status === 'in',  fn ($q) => $q->whereColumn('quantity', '>', 'low_stock_threshold'))
            ->when($addedFilter === 'today', fn ($q) => $q->whereDate('created_at', today()))
            ->when($addedFilter === '7d', fn ($q) => $q->where('created_at', '>=', now()->subDays(7)))
            ->orderBy($sort, $dir)
            ->orderByDesc('id')
            ->paginate(10)->withQueryString();

        return view('products.index', [
            'products'      => $products,
            'categories'    => Category::orderBy('name')->get(),
            'brands'        => Brand::orderBy('name')->get(),
            'currency'      => Setting::getValue('currency_symbol', '₱'),
            'archivedCount' => Product::onlyTrashed()->count(),
            'addedFilter'   => $addedFilter,
            'isArchived'    => $isArchived,
            'condition'     => $condition,
            'archivedCount' => Product::onlyTrashed()->where('condition', $condition)->count(),
        ]);
    }

    public function create()
    {
        return view('products.create', [
            'categories'       => Category::orderBy('name')->get(),
            'brands'           => Brand::orderBy('name')->get(),
            'products'         => Product::orderBy('name')->get(['id', 'product_code', 'name']),
            'defaultThreshold' => (int) Setting::getValue('low_stock_threshold', 5),
        ]);
    }

    public function store(Request $r, StockService $stock)
    {
        $this->normalizeBarcodeInput($r);

        $data = $r->validate([
            'name'           => 'required|string|max:150',
            'category_id'    => 'required|exists:categories,id',
            'brand_id'       => 'required|exists:brands,id',
            'model'          => 'required|string|max:100',
            'barcodes'       => 'nullable|array',
            'barcodes.*'     => [
                'nullable',
                'string',
                'max:50',
                'distinct:ignore_case',
                Rule::unique('product_barcodes', 'barcode'),
                Rule::unique('products', 'barcode'),
            ],
            'selling_price'       => 'required|numeric|min:0',
            'quantity'            => 'required|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'description'         => 'nullable|string',
            'condition'           => 'nullable|in:new,pre_owned',
            'condition_notes'     => 'nullable|string',
            'is_bundle'           => 'nullable|boolean',
            'components'          => 'nullable|array',
            'components.*.product_id' => 'nullable|exists:products,id',
            'components.*.quantity'  => 'nullable|integer|min:1',
            'bundle_components'   => 'nullable|array',
            'bundle_components.*.product_id' => 'nullable|exists:products,id',
            'bundle_components.*.quantity'  => 'nullable|integer|min:1',
        ], [
            'barcodes.*.distinct' => 'Each barcode on a product must be different.',
            'barcodes.*.unique'  => 'This barcode (:input) is already assigned to another product.',
        ]);

        $barcodes = BarcodeService::normalizeList($data['barcodes'] ?? []);
        $components = $this->normalizeBundleComponents($r);
        $data['condition'] = $data['condition'] ?? 'new';
        $data['is_bundle'] = $r->boolean('is_bundle');
        $imagePath = $r->hasFile('image') ? $r->file('image')->store('products', 'public') : null;
        $threshold = (isset($data['low_stock_threshold']) && $data['low_stock_threshold'] !== null)
            ? (int) $data['low_stock_threshold']
            : (int) Setting::getValue('low_stock_threshold', 5);

        DB::transaction(function () use ($data, $barcodes, $components, $imagePath, $threshold, $stock) {
            $product = Product::create(Arr::except($data, ['quantity', 'barcodes', 'image', 'components', 'bundle_components', 'component_product_id', 'component_quantity', 'component_products', 'component_quantities']) + [
                'product_code'        => $this->nextProductCode(),
                'barcode'             => $barcodes[0] ?? null,
                'image_path'          => $imagePath,
                'low_stock_threshold' => $threshold,
                'quantity'            => 0,
            ]);

            $product->syncBarcodes($barcodes);

            if ($product->is_bundle) {
                $product->bundleComponents()->delete();
                foreach ($components as $comp) {
                    $product->bundleComponents()->create([
                        'component_product_id' => $comp['component_product_id'],
                        'quantity' => $comp['quantity'],
                    ]);
                }
            }

            // Initial stock is recorded as the first stock-in, like every other change.
            $stock->stockIn($product, (int) $data['quantity'], 'Initial stock', auth()->id());

            AuditLog::record(
                'Inventory',
                'created',
                "Added product {$product->name} ({$product->product_code}) at " . number_format((float) $product->selling_price, 2) . " with {$data['quantity']} unit(s)"
            );
        });

        return redirect()->route('products.index')->with('success', 'Product saved successfully.');
    }

    public function show(Product $product)
    {
        $product->load(['category','brand','barcodes','movements.user','bundleComponents.componentProduct']);
        $currency = Setting::getValue('currency_symbol', '₱');
        return view('products.show', compact('product', 'currency'));
    }

    public function storeBarcode(Request $r, Product $product)
    {
        $r->merge(['barcode' => trim((string) $r->input('barcode'))]);

        $data = $r->validate([
            'barcode' => [
                'required',
                'string',
                'max:50',
                Rule::unique('product_barcodes', 'barcode'),
                Rule::unique('products', 'barcode'),
            ],
        ], [
            'barcode.unique' => 'This barcode is already assigned to a product.',
        ]);

        $row = DB::transaction(function () use ($product, $data) {
            $hasAny = $product->barcodes()->exists();
            $row = $product->barcodes()->create([
                'barcode'    => $data['barcode'],
                'type'       => BarcodeService::detectType($data['barcode']),
                'is_primary' => ! $hasAny,
            ]);

            if (! $hasAny || blank($product->barcode)) {
                $product->forceFill(['barcode' => $row->barcode])->saveQuietly();
            }

            return $row;
        });

        return redirect()
            ->route('products.show', $product)
            ->with('success', "Barcode {$row->barcode} ({$row->type_label}) added.");
    }

    public function makePrimaryBarcode(Product $product, ProductBarcode $barcode)
    {
        abort_unless($barcode->product_id === $product->id, 404);

        DB::transaction(function () use ($product, $barcode) {
            $product->barcodes()->update(['is_primary' => false]);
            $barcode->update(['is_primary' => true]);
            $product->forceFill(['barcode' => $barcode->barcode])->saveQuietly();
        });

        return redirect()
            ->route('products.show', $product)
            ->with('success', "{$barcode->barcode} ({$barcode->type_label}) set as primary barcode.");
    }

    public function destroyBarcode(Product $product, ProductBarcode $barcode)
    {
        abort_unless($barcode->product_id === $product->id, 404);

        if ($product->barcodes()->count() <= 1) {
            return redirect()
                ->route('products.show', $product)
                ->with('error', 'A product must keep at least one barcode.');
        }

        $removed = $barcode->barcode;

        DB::transaction(function () use ($product, $barcode) {
            $wasPrimary = $barcode->is_primary;
            $barcode->delete();

            if ($wasPrimary) {
                $next = $product->barcodes()->orderBy('id')->first();
                if ($next) {
                    $next->update(['is_primary' => true]);
                    $product->forceFill(['barcode' => $next->barcode])->saveQuietly();
                }
            }
        });

        return redirect()
            ->route('products.show', $product)
            ->with('success', "Barcode {$removed} removed.");
    }

    public function edit(Product $product)
    {
        $product->load(['barcodes', 'bundleComponents']);

        return view('products.edit', [
            'product'    => $product,
            'categories' => Category::orderBy('name')->get(),
            'brands'     => Brand::orderBy('name')->get(),
            'products'   => Product::where('id', '!=', $product->id)->orderBy('name')->get(['id', 'product_code', 'name']),
        ]);
    }

    public function update(Request $r, Product $product)
    {
        $this->normalizeBarcodeInput($r);

        // Quantity is NOT editable here. Stock changes go through stock movements.
        $data = $r->validate([
            'name'           => 'required|string|max:150',
            'category_id'    => 'required|exists:categories,id',
            'brand_id'       => 'required|exists:brands,id',
            'model'          => 'required|string|max:100',
            'barcodes'       => 'nullable|array',
            'barcodes.*'     => [
                'nullable',
                'string',
                'max:50',
                'distinct:ignore_case',
                Rule::unique('product_barcodes', 'barcode')->ignore($product->id, 'product_id'),
                Rule::unique('products', 'barcode')->ignore($product->id),
            ],
            'selling_price'  => 'required|numeric|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'image'          => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'remove_image'   => 'nullable|boolean',
            'description'    => 'nullable|string',
            'condition'      => 'nullable|in:new,pre_owned',
            'condition_notes'=> 'nullable|string',
            'is_bundle'     => 'nullable|boolean',
            'components'    => 'nullable|array',
            'components.*.product_id' => 'nullable|exists:products,id',
            'components.*.quantity'  => 'nullable|integer|min:1',
            'bundle_components' => 'nullable|array',
            'bundle_components.*.product_id' => 'nullable|exists:products,id',
            'bundle_components.*.quantity'  => 'nullable|integer|min:1',
        ], [
            'barcodes.*.distinct' => 'Each barcode on a product must be different.',
            'barcodes.*.unique'  => 'This barcode (:input) is already assigned to another product.',
        ]);

        $barcodes = BarcodeService::normalizeList($data['barcodes'] ?? []);
        $components = $this->normalizeBundleComponents($r);
        $oldImage = $product->image_path;
        $oldPrice = (float) $product->selling_price;
        $oldName = $product->name;
        $oldThreshold = (int) $product->low_stock_threshold;
        $newImage = $r->hasFile('image') ? $r->file('image')->store('products', 'public') : null;
        $removeImage = $r->boolean('remove_image');
        if (array_key_exists('condition', $data) && $data['condition'] === null) {
            unset($data['condition']);
        }
        $data['is_bundle'] = $r->boolean('is_bundle');

        DB::transaction(function () use ($product, $data, $barcodes, $components, $newImage, $removeImage, $oldPrice, $oldName, $oldThreshold) {
            $payload = Arr::except($data, ['barcodes', 'image', 'remove_image', 'components', 'bundle_components', 'component_product_id', 'component_quantity', 'component_products', 'component_quantities']);
            if ($newImage !== null) {
                $payload['image_path'] = $newImage;
            } elseif ($removeImage) {
                $payload['image_path'] = null;
            }

            $product->update($payload);
            $product->syncBarcodes($barcodes);

            if ($product->is_bundle) {
                $product->bundleComponents()->delete();
                foreach ($components as $comp) {
                    $product->bundleComponents()->create([
                        'component_product_id' => $comp['component_product_id'],
                        'quantity' => $comp['quantity'],
                    ]);
                }
            } else {
                $product->bundleComponents()->delete();
            }

            $changes = [];
            if ($oldName !== $product->name) {
                $changes[] = "name {$oldName} → {$product->name}";
            }
            if (abs($oldPrice - (float) $product->selling_price) > 0.001) {
                $changes[] = 'price ' . number_format($oldPrice, 2) . ' → ' . number_format((float) $product->selling_price, 2);
            }
            if ($oldThreshold !== (int) $product->low_stock_threshold) {
                $changes[] = "low-stock limit {$oldThreshold} → {$product->low_stock_threshold}";
            }
            $summary = $changes !== [] ? ' (' . implode(', ', $changes) . ')' : '';

            AuditLog::record('Inventory', 'updated', "Updated product {$product->name} ({$product->product_code}){$summary}");
        });

        if (($newImage !== null || $removeImage) && $oldImage && ! str_starts_with($oldImage, 'http')) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('products.show', $product)->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        $product->delete(); // soft delete: archives product while keeping history and past sales intact
        AuditLog::record('Inventory', 'archived', "Archived product {$product->name} ({$product->product_code})");

        return redirect()->route('products.index')->with('success', "Product {$product->name} archived.");
    }

    public function restore(int $id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();

        AuditLog::record('Inventory', 'restored', "Restored product {$product->name} ({$product->product_code}) from archive");

        return redirect()
            ->route('products.index', ['status' => 'archived'])
            ->with('success', "Product {$product->name} restored to active inventory.");
    }

    public function forceDestroy(int $id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);

        if ($product->saleItems()->exists() || $product->movements()->exists()) {
            return redirect()
                ->route('products.index', ['status' => 'archived'])
                ->with('error', "Cannot permanently delete {$product->name} because it has stock or sales history. Keep it archived instead.");
        }

        $name = $product->name;
        $code = $product->product_code;
        $oldImage = $product->image_path;

        DB::transaction(function () use ($product) {
            $product->barcodes()->delete();
            $product->forceDelete();
        });

        if ($oldImage && ! str_starts_with($oldImage, 'http')) {
            Storage::disk('public')->delete($oldImage);
        }

        AuditLog::record('Inventory', 'deleted', "Permanently deleted product {$name} ({$code})");

        return redirect()
            ->route('products.index', ['status' => 'archived'])
            ->with('success', "Product {$name} permanently deleted.");
    }

    private function nextProductCode(): string
    {
        $maxNumeric = (int) Product::withTrashed()
            ->lockForUpdate()
            ->pluck('product_code')
            ->map(fn (string $c) => preg_match('/^DCTE-(\d+)$/i', $c, $m) ? (int) $m[1] : 0)
            ->max();

        $candidate = max($maxNumeric, (int) (Product::withTrashed()->max('id') ?? 0)) + 1;

        do {
            $code = 'DCTE-' . str_pad($candidate, 4, '0', STR_PAD_LEFT);
            $candidate++;
        } while (Product::withTrashed()->where('product_code', $code)->exists());

        return $code;
    }

    private function normalizeBundleComponents(Request $r): array
    {
        $rows = [];

        foreach (['components', 'bundle_components'] as $key) {
            $val = $r->input($key);
            if (is_array($val)) {
                foreach ($val as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $pid = $row['product_id'] ?? $row['component_product_id'] ?? $row['component_id'] ?? null;
                    $qty = $row['quantity'] ?? $row['qty'] ?? null;
                    if (filled($pid) && filled($qty)) {
                        $rows[] = [
                            'component_product_id' => (int) $pid,
                            'quantity' => (int) $qty,
                        ];
                    }
                }
            }
        }

        // Parallel array style.
        $ids = $r->input('component_product_id', $r->input('component_products', $r->input('bundle_component_id', [])));
        $qtys = $r->input('component_quantity', $r->input('component_quantities', $r->input('bundle_component_quantity', [])));
        if (is_array($ids)) {
            foreach (array_values($ids) as $i => $pid) {
                $qty = is_array($qtys) ? ($qtys[$i] ?? null) : null;
                if (filled($pid) && filled($qty)) {
                    $rows[] = [
                        'component_product_id' => (int) $pid,
                        'quantity' => (int) $qty,
                    ];
                }
            }
        }

        // De-duplicate by component, summing quantities.
        $merged = [];
        foreach ($rows as $row) {
            $id = $row['component_product_id'];
            if (isset($merged[$id])) {
                $merged[$id]['quantity'] += $row['quantity'];
            } else {
                $merged[$id] = $row;
            }
        }

        return array_values($merged);
    }

    private function normalizeBarcodeInput(Request $r): void
    {
        if ($r->has('barcodes')) {
            $trimmed = array_values(array_filter(
                array_map(fn ($v) => trim((string) $v), (array) $r->input('barcodes', [])),
                fn ($v) => $v !== ''
            ));
            $r->merge(['barcodes' => $trimmed]);
            return;
        }

        $single = trim((string) $r->input('barcode', ''));
        $r->merge(['barcodes' => $single !== '' ? [$single] : []]);
    }
}
