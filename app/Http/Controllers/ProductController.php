<?php
namespace App\Http\Controllers;

use App\Models\{Brand, Category, Product, ProductSerial, StockMovement};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $r)
    {
        $sortable = ['product_code','name','quantity','purchase_price','selling_price'];
        $sort = in_array($r->sort, $sortable) ? $r->sort : 'name';
        $dir  = $r->dir === 'desc' ? 'desc' : 'asc';

        $products = Product::with(['category','brand','serials'])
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

    public function store(Request $r)
    {
        $data = $r->validate([
            'name'           => 'required|string|max:150',
            'category_id'    => 'required|exists:categories,id',
            'brand_id'       => 'required|exists:brands,id',
            'model'          => 'required|string|max:100',
            'barcode'        => 'required|string|max:50|unique:products,barcode',
            'serial_number'  => 'nullable|string|max:100|unique:product_serials,serial_number',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price'  => 'required|numeric|gte:purchase_price',
            'quantity'       => 'required|integer|min:0',
            'description'    => 'nullable|string',
        ], [
            'serial_number.unique' => 'This serial number is already registered.',
            'selling_price.gte'    => 'Selling price must not be lower than purchase price.',
        ]);

        DB::transaction(function () use ($data) {
            $product = Product::create($data + [
                'product_code' => 'DCTE-' . str_pad((Product::withTrashed()->max('id') ?? 0) + 1, 4, '0', STR_PAD_LEFT),
            ]);

            if (!empty($data['serial_number'])) {
                $product->serials()->create(['serial_number' => $data['serial_number']]);
            }

            StockMovement::create([
                'product_id' => $product->id, 'user_id' => auth()->id(),
                'type' => 'in', 'quantity' => $data['quantity'],
                'balance_after' => $data['quantity'], 'reason' => 'Initial stock',
                'reference' => 'SI-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4)),
            ]);
        });

        return redirect()->route('products.index')->with('success', 'Product saved successfully.');
    }

    public function show(Product $product)
    {
        $product->load(['category','brand','serials','movements.user']);
        return view('products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        return view('products.edit', [
            'product'    => $product,
            'categories' => Category::orderBy('name')->get(),
            'brands'     => Brand::orderBy('name')->get(),
        ]);
    }

    public function update(Request $r, Product $product)
    {
        // Quantity is NOT editable here. Stock changes go through stock movements.
        $data = $r->validate([
            'name'           => 'required|string|max:150',
            'category_id'    => 'required|exists:categories,id',
            'brand_id'       => 'required|exists:brands,id',
            'model'          => 'required|string|max:100',
            'barcode'        => ['required','string','max:50', Rule::unique('products')->ignore($product->id)],
            'purchase_price' => 'required|numeric|min:0',
            'selling_price'  => 'required|numeric|gte:purchase_price',
            'low_stock_threshold' => 'required|integer|min:0',
            'description'    => 'nullable|string',
        ]);

        $product->update($data);
        return redirect()->route('products.show', $product)->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        $product->delete(); // soft delete: history and past sales stay intact
        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }
}
