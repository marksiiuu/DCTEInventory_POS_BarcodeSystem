<?php
namespace App\Http\Controllers;

use App\Models\{AuditLog, Brand, Category, Product, ProductBarcode, Setting};
use App\Services\{BarcodeService, StockService};
use App\Support\Warranty;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $r)
    {
        return $this->listInventory($r, 'brand_new');
    }

    public function preOwned(Request $r)
    {
        return $this->listInventory($r, 'pre_owned');
    }

    private function listInventory(Request $r, string $condition)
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
            ->where('condition', $condition)
            ->with(['category', 'brand', 'barcodes'])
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
            'products'       => $products,
            'categories'     => Category::orderBy('name')->get(),
            'brands'         => Brand::orderBy('name')->get(),
            'currency'       => Setting::getValue('currency_symbol', '₱'),
            'archivedCount'  => Product::onlyTrashed()->where('condition', $condition)->count(),
            'addedFilter'    => $addedFilter,
            'isArchived'     => $isArchived,
            'isPreOwnedPage' => $condition === 'pre_owned',
            'conditionScope' => $condition,
        ]);
    }

    public function create(Request $r)
    {
        $requestedCondition = $r->query('condition');
        $defaultCondition = array_key_exists((string) $requestedCondition, Product::CONDITIONS)
            ? $requestedCondition
            : null;

        return view('products.create', [
            'categories'       => Category::orderBy('name')->get(),
            'brands'           => Brand::orderBy('name')->get(),
            'defaultThreshold' => (int) Setting::getValue('low_stock_threshold', 5),
            'defaultCondition' => $defaultCondition,
            'warrantyDefaults' => Warranty::defaults(),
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
            'condition'      => ['nullable', Rule::in(array_keys(Product::CONDITIONS))],
            'condition_notes'=> 'nullable|string|max:255',
            'barcodes'       => 'nullable|array',
            'barcodes.*'     => [
                'nullable',
                'string',
                'max:50',
                'distinct:ignore_case',
                Rule::unique('product_barcodes', 'barcode'),
                Rule::unique('products', 'barcode'),
            ],
            'selling_price'       => 'required|numeric|min:0|max:99999999.99',
            ...Warranty::rules(),
            'quantity'            => 'required|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'description'         => 'nullable|string',
        ], [
            'barcodes.*.distinct' => 'Each barcode on a product must be different.',
            'barcodes.*.unique'  => 'This barcode (:input) is already assigned to another product.',
            'selling_price.required' => 'Enter the selling price.',
            'selling_price.numeric'  => 'The selling price must be a valid number.',
            'selling_price.min'      => 'The selling price cannot be negative.',
            'selling_price.max'      => 'The selling price is too large.',
            'warranty_unit.in'      => 'Select Days, Months, or Years for the warranty.',
            'warranty_value.required_with' => 'Enter the warranty duration.',
            'warranty_value.integer' => 'The warranty duration must be a whole number.',
            'warranty_value.min'    => 'The warranty duration must be at least 1.',
            'warranty_terms.max'    => 'The warranty terms cannot be more than 255 characters.',
        ]);

        $warranty = Warranty::normalize($data['warranty_value'] ?? null, $data['warranty_unit'] ?? null);
        $barcodes = BarcodeService::normalizeList($data['barcodes'] ?? []);
        $imagePath = $r->hasFile('image') ? $r->file('image')->store('products', 'public') : null;
        $condition = $data['condition'] ?? 'brand_new';
        $threshold = (isset($data['low_stock_threshold']) && $data['low_stock_threshold'] !== null)
            ? (int) $data['low_stock_threshold']
            : (int) Setting::getValue('low_stock_threshold', 5);

        $product = DB::transaction(function () use ($data, $barcodes, $imagePath, $threshold, $condition, $stock, $warranty) {
            $product = Product::create(Arr::except($data, ['quantity', 'barcodes', 'image', 'warranty_value', 'warranty_unit']) + $warranty + [
                'product_code'        => $this->nextProductCode(),
                'condition'           => $condition,
                'condition_notes'     => filled($data['condition_notes'] ?? null) ? trim((string) $data['condition_notes']) : null,
                'barcode'             => $barcodes[0] ?? null,
                'image_path'          => $imagePath,
                'low_stock_threshold' => $threshold,
                'quantity'            => 0,
            ]);

            $product->syncBarcodes($barcodes);

            // Initial stock is recorded as the first stock-in, like every other change.
            $stock->stockIn($product, (int) $data['quantity'], $condition === 'pre_owned' ? 'Initial trade-in / pre-owned stock' : 'Initial stock', auth()->id());

            AuditLog::record(
                'Inventory',
                'created',
                "Added {$product->condition_label} product {$product->name} ({$product->product_code}) at " . number_format((float) $product->selling_price, 2) . " with {$data['quantity']} unit(s)"
            );

            return $product;
        });

        return redirect()
            ->route($product->is_pre_owned ? 'pre-owned.index' : 'products.index')
            ->with('success', $product->is_pre_owned ? 'Pre-owned product saved to Pre-Owned Inventory.' : 'Product saved successfully.');
    }

    public function show(Product $product)
    {
        $product->load(['category','brand','barcodes','movements.user']);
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
        $product->load('barcodes');

        return view('products.edit', [
            'product'    => $product,
            'categories' => Category::orderBy('name')->get(),
            'brands'     => Brand::orderBy('name')->get(),
            'warrantyDefaults' => Warranty::defaults(),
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
            'condition'      => ['nullable', Rule::in(array_keys(Product::CONDITIONS))],
            'condition_notes'=> 'nullable|string|max:255',
            'barcodes'       => 'nullable|array',
            'barcodes.*'     => [
                'nullable',
                'string',
                'max:50',
                'distinct:ignore_case',
                Rule::unique('product_barcodes', 'barcode')->ignore($product->id, 'product_id'),
                Rule::unique('products', 'barcode')->ignore($product->id),
            ],
            'selling_price'  => 'required|numeric|min:0|max:99999999.99',
            ...Warranty::rules(),
            'low_stock_threshold' => 'required|integer|min:0',
            'image'          => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'remove_image'   => 'nullable|boolean',
            'description'    => 'nullable|string',
        ], [
            'barcodes.*.distinct' => 'Each barcode on a product must be different.',
            'barcodes.*.unique'  => 'This barcode (:input) is already assigned to another product.',
            'selling_price.required' => 'Enter the selling price.',
            'selling_price.numeric'  => 'The selling price must be a valid number.',
            'selling_price.min'      => 'The selling price cannot be negative.',
            'selling_price.max'      => 'The selling price is too large.',
            'warranty_unit.in'      => 'Select Days, Months, or Years for the warranty.',
            'warranty_value.required_with' => 'Enter the warranty duration.',
            'warranty_value.integer' => 'The warranty duration must be a whole number.',
            'warranty_value.min'    => 'The warranty duration must be at least 1.',
            'warranty_terms.max'    => 'The warranty terms cannot be more than 255 characters.',
        ]);

        $warranty = Warranty::normalize($data['warranty_value'] ?? null, $data['warranty_unit'] ?? null);
        $barcodes = BarcodeService::normalizeList($data['barcodes'] ?? []);
        $oldImage = $product->image_path;
        $oldPrice = (float) $product->selling_price;
        $oldName = $product->name;
        $oldThreshold = (int) $product->low_stock_threshold;
        $oldWarranty = $product->warranty_label;
        $newImage = $r->hasFile('image') ? $r->file('image')->store('products', 'public') : null;
        $removeImage = $r->boolean('remove_image');

        DB::transaction(function () use ($product, $data, $barcodes, $newImage, $removeImage, $oldPrice, $oldName, $oldThreshold, $oldWarranty, $warranty) {
            $payload = Arr::except($data, ['barcodes', 'image', 'remove_image', 'warranty_value', 'warranty_unit']) + $warranty;
            if ($newImage !== null) {
                $payload['image_path'] = $newImage;
            } elseif ($removeImage) {
                $payload['image_path'] = null;
            }

            $product->update($payload);
            $product->syncBarcodes($barcodes);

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
            if ($oldWarranty !== $product->warranty_label) {
                $changes[] = "warranty {$oldWarranty} → {$product->warranty_label}";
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
        $redirectRoute = $product->is_pre_owned ? 'pre-owned.index' : 'products.index';
        $product->delete(); // soft delete: archives product while keeping history and past sales intact
        AuditLog::record('Inventory', 'archived', "Archived product {$product->name} ({$product->product_code})");

        return redirect()->route($redirectRoute)->with('success', "Product {$product->name} archived.");
    }

    public function restore(int $id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $product->restore();
        $redirectRoute = $product->is_pre_owned ? 'pre-owned.index' : 'products.index';

        AuditLog::record('Inventory', 'restored', "Restored product {$product->name} ({$product->product_code}) from archive");

        return redirect()
            ->route($redirectRoute, ['status' => 'archived'])
            ->with('success', "Product {$product->name} restored to active inventory.");
    }

    public function forceDestroy(int $id)
    {
        $product = Product::onlyTrashed()->findOrFail($id);
        $redirectRoute = $product->is_pre_owned ? 'pre-owned.index' : 'products.index';

        if ($product->saleItems()->exists() || $product->movements()->exists() || $product->bundleItems()->exists()) {
            return redirect()
                ->route($redirectRoute, ['status' => 'archived'])
                ->with('error', "Cannot permanently delete {$product->name} because it is referenced by stock, sales, or a PC bundle. Keep it archived instead.");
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
            ->route($redirectRoute, ['status' => 'archived'])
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
