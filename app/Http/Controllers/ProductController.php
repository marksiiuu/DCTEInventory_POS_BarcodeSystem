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
            ->with(['category', 'brand', 'barcodes', 'serials'])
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
        ]);
    }

    public function create()
    {
        return view('products.create', [
            'categories'       => Category::orderBy('name')->get(),
            'brands'           => Brand::orderBy('name')->get(),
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
            'serial_number'  => 'nullable|string|max:100|unique:product_serials,serial_number',
            'selling_price'       => 'required|numeric|min:0',
            'quantity'            => 'required|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
            'image'               => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'description'         => 'nullable|string',
        ], [
            'barcodes.*.distinct' => 'Each barcode on a product must be different.',
            'barcodes.*.unique'  => 'This barcode (:input) is already assigned to another product.',
            'serial_number.unique' => 'This serial number is already registered.',
        ]);

        $barcodes = BarcodeService::normalizeList($data['barcodes'] ?? []);
        $imagePath = $r->hasFile('image') ? $r->file('image')->store('products', 'public') : null;
        $threshold = (isset($data['low_stock_threshold']) && $data['low_stock_threshold'] !== null)
            ? (int) $data['low_stock_threshold']
            : (int) Setting::getValue('low_stock_threshold', 5);

        DB::transaction(function () use ($data, $barcodes, $imagePath, $threshold, $stock) {
            $product = Product::create(Arr::except($data, ['serial_number', 'quantity', 'barcodes', 'image']) + [
                'product_code'        => $this->nextProductCode(),
                'barcode'             => $barcodes[0] ?? null,
                'image_path'          => $imagePath,
                'low_stock_threshold' => $threshold,
                'quantity'            => 0,
            ]);

            $product->syncBarcodes($barcodes);

            if (!empty($data['serial_number'])) {
                $product->serials()->create(['serial_number' => $data['serial_number']]);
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
        $product->load(['category','brand','barcodes','serials','movements.user']);
        $currency = Setting::getValue('currency_symbol', '₱');
        return view('products.show', compact('product', 'currency'));
    }

    public function storeSerial(Request $r, Product $product)
    {
        $data = $r->validate([
            'serial_number' => ['required', 'string', 'max:100', 'unique:product_serials,serial_number'],
        ], [
            'serial_number.unique' => 'This serial number is already registered.',
        ]);

        $serial = trim($data['serial_number']);
        $product->serials()->create([
            'serial_number' => $serial,
            'status'        => 'in_stock',
        ]);

        return redirect()
            ->route('products.show', $product)
            ->with('success', "Serial number {$serial} registered.");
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
        ], [
            'barcodes.*.distinct' => 'Each barcode on a product must be different.',
            'barcodes.*.unique'  => 'This barcode (:input) is already assigned to another product.',
        ]);

        $barcodes = BarcodeService::normalizeList($data['barcodes'] ?? []);
        $oldImage = $product->image_path;
        $oldPrice = (float) $product->selling_price;
        $oldName = $product->name;
        $oldThreshold = (int) $product->low_stock_threshold;
        $newImage = $r->hasFile('image') ? $r->file('image')->store('products', 'public') : null;
        $removeImage = $r->boolean('remove_image');

        DB::transaction(function () use ($product, $data, $barcodes, $newImage, $removeImage, $oldPrice, $oldName, $oldThreshold) {
            $payload = Arr::except($data, ['barcodes', 'image', 'remove_image']);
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
            $product->serials()->delete();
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
