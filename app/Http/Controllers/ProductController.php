<?php
namespace App\Http\Controllers;

use App\Models\{Brand, Category, Product, ProductBarcode};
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
        $sortable = ['product_code','name','quantity','purchase_price','selling_price'];
        $sort = in_array($r->sort, $sortable) ? $r->sort : 'name';
        $dir  = $r->dir === 'desc' ? 'desc' : 'asc';

        $products = Product::with(['category','brand','barcodes','serials'])
            ->search($r->q)
            ->when($r->category, fn ($q, $v) => $q->where('category_id', $v))
            ->when($r->brand,    fn ($q, $v) => $q->where('brand_id', $v))
            ->when($r->status === 'out', fn ($q) => $q->where('quantity', 0))
            ->when($r->status === 'low', fn ($q) => $q->where('quantity', '>', 0)
                  ->whereColumn('quantity', '<=', 'low_stock_threshold'))
            ->when($r->status === 'in',  fn ($q) => $q->whereColumn('quantity', '>', 'low_stock_threshold'))
            ->orderBy($sort, $dir)
            ->paginate(10)->withQueryString();

        return view('products.index', [
            'products'   => $products,
            'categories' => Category::orderBy('name')->get(),
            'brands'     => Brand::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('products.create', [
            'categories' => Category::orderBy('name')->get(),
            'brands'     => Brand::orderBy('name')->get(),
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
            'barcodes'       => 'required|array|min:1',
            'barcodes.*'     => [
                'required',
                'string',
                'max:50',
                'distinct:ignore_case',
                Rule::unique('product_barcodes', 'barcode'),
                Rule::unique('products', 'barcode'),
            ],
            'serial_number'  => 'nullable|string|max:100|unique:product_serials,serial_number',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price'  => 'required|numeric|gte:purchase_price',
            'quantity'       => 'required|integer|min:0',
            'image'          => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'description'    => 'nullable|string',
        ], [
            'barcodes.required'  => 'Enter at least one barcode (EAN or UPC).',
            'barcodes.min'       => 'Enter at least one barcode (EAN or UPC).',
            'barcodes.*.distinct' => 'Each barcode on a product must be different.',
            'barcodes.*.unique'  => 'This barcode (:input) is already assigned to another product.',
            'serial_number.unique' => 'This serial number is already registered.',
            'selling_price.gte'    => 'Selling price must not be lower than purchase price.',
        ]);

        $barcodes = BarcodeService::normalizeList($data['barcodes']);
        $imagePath = $r->hasFile('image') ? $r->file('image')->store('products', 'public') : null;

        DB::transaction(function () use ($data, $barcodes, $imagePath, $stock) {
            $product = Product::create(Arr::except($data, ['serial_number', 'quantity', 'barcodes', 'image']) + [
                'product_code' => 'DCTE-' . str_pad((Product::withTrashed()->max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT),
                'barcode'      => $barcodes[0],
                'image_path'   => $imagePath,
                'quantity'     => 0,
            ]);

            $product->syncBarcodes($barcodes);

            if (!empty($data['serial_number'])) {
                $product->serials()->create(['serial_number' => $data['serial_number']]);
            }

            // Initial stock is recorded as the first stock-in, like every other change.
            $stock->stockIn($product, (int) $data['quantity'], 'Initial stock', auth()->id());
        });

        return redirect()->route('products.index')->with('success', 'Product saved successfully.');
    }

    public function show(Product $product)
    {
        $product->load(['category','brand','barcodes','serials','movements.user']);
        return view('products.show', compact('product'));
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
            'barcodes'       => 'required|array|min:1',
            'barcodes.*'     => [
                'required',
                'string',
                'max:50',
                'distinct:ignore_case',
                Rule::unique('product_barcodes', 'barcode')->ignore($product->id, 'product_id'),
                Rule::unique('products', 'barcode')->ignore($product->id),
            ],
            'purchase_price' => 'required|numeric|min:0',
            'selling_price'  => 'required|numeric|gte:purchase_price',
            'low_stock_threshold' => 'required|integer|min:0',
            'image'          => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'remove_image'   => 'nullable|boolean',
            'description'    => 'nullable|string',
        ], [
            'barcodes.required'  => 'Enter at least one barcode (EAN or UPC).',
            'barcodes.min'       => 'Enter at least one barcode (EAN or UPC).',
            'barcodes.*.distinct' => 'Each barcode on a product must be different.',
            'barcodes.*.unique'  => 'This barcode (:input) is already assigned to another product.',
            'selling_price.gte'  => 'Selling price must not be lower than purchase price.',
        ]);

        $barcodes = BarcodeService::normalizeList($data['barcodes']);
        $oldImage = $product->image_path;
        $newImage = $r->hasFile('image') ? $r->file('image')->store('products', 'public') : null;
        $removeImage = $r->boolean('remove_image');

        DB::transaction(function () use ($product, $data, $barcodes, $newImage, $removeImage) {
            $payload = Arr::except($data, ['barcodes', 'image', 'remove_image']);
            if ($newImage !== null) {
                $payload['image_path'] = $newImage;
            } elseif ($removeImage) {
                $payload['image_path'] = null;
            }

            $product->update($payload);
            $product->syncBarcodes($barcodes);
        });

        if (($newImage !== null || $removeImage) && $oldImage && ! str_starts_with($oldImage, 'http')) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('products.show', $product)->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        $product->delete(); // soft delete: history and past sales stay intact
        return redirect()->route('products.index')->with('success', 'Product deleted.');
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
