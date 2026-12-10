<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Services\StockService;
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
        $products = $this->productQuery($r)->paginate(self::PER_PAGE);
        $categories = Category::orderBy('name')->get(['id', 'name']);
        $settings = Setting::allKeyed();

        return view('pos.index', compact('products', 'categories', 'settings', 'inStockOnly'));
    }

    public function products(Request $r)
    {
        $paginator = $this->productQuery($r)->paginate(self::PER_PAGE);

        return response()->json([
            'items' => collect($paginator->items())->map(fn (Product $p) => [
                'id' => $p->id,
                'product_code' => $p->product_code,
                'name' => $p->name,
                'category_id' => $p->category_id,
                'category' => $p->category?->name,
                'brand' => $p->brand?->name,
                'barcode' => $p->barcode,
                'image_url' => $p->image_url,
                'placeholder_icon' => $p->placeholder_icon,
                'selling_price' => (float) $p->selling_price,
                'quantity' => (int) $p->quantity,
                'status_badge' => $p->status_badge,
                'serials' => $p->serials->pluck('serial_number')->values(),
            ])->values(),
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
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'items.*.serial_number' => ['nullable', 'string', 'max:255'],
            'items.*.serial_numbers' => ['nullable', 'array'],
            'items.*.serial_numbers.*' => ['nullable', 'string', 'max:255'],
        ]);

        $taxRate = (float) Setting::getValue('tax_rate', '0');

        $sale = DB::transaction(function () use ($data, $stock, $taxRate) {
            $subtotal = 0;
            $preparedItems = [];

            foreach ($data['items'] as $index => $row) {
                $product = Product::lockForUpdate()->findOrFail($row['product_id']);
                $qty = (int) $row['quantity'];
                $lineSubtotal = round((float) $product->selling_price * $qty, 2);
                $subtotal += $lineSubtotal;

                $serials = $this->extractSerials($row);
                $this->validateProductSerials($product, $serials, $qty, $index);

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => (float) $product->selling_price,
                    'subtotal' => $lineSubtotal,
                    'serials' => $serials,
                ];
            }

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

            foreach ($preparedItems as $item) {
                $stock->stockOut(
                    $item['product'],
                    $item['quantity'],
                    "POS Sale {$invoice}",
                    auth()->id()
                );

                if ($item['serials'] !== []) {
                    ProductSerial::where('product_id', $item['product']->id)
                        ->whereIn('serial_number', $item['serials'])
                        ->update(['status' => 'sold']);

                    foreach ($item['serials'] as $sn) {
                        SaleItem::create([
                            'sale_id' => $sale->id,
                            'product_id' => $item['product']->id,
                            'product_name' => $item['product']->name,
                            'product_code' => $item['product']->product_code,
                            'quantity' => 1,
                            'unit_price' => $item['unit_price'],
                            'subtotal' => $item['unit_price'],
                            'serial_number' => $sn,
                        ]);
                    }

                    $remainingQty = $item['quantity'] - count($item['serials']);
                    if ($remainingQty > 0) {
                        SaleItem::create([
                            'sale_id' => $sale->id,
                            'product_id' => $item['product']->id,
                            'product_name' => $item['product']->name,
                            'product_code' => $item['product']->product_code,
                            'quantity' => $remainingQty,
                            'unit_price' => $item['unit_price'],
                            'subtotal' => round($item['unit_price'] * $remainingQty, 2),
                            'serial_number' => null,
                        ]);
                    }
                } else {
                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $item['product']->id,
                        'product_name' => $item['product']->name,
                        'product_code' => $item['product']->product_code,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'subtotal' => $item['subtotal'],
                        'serial_number' => null,
                    ]);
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
                'redirect' => route('sales.show', $sale),
            ]);
        }

        return redirect()
            ->route('sales.show', $sale)
            ->with('success', "Sale {$sale->invoice_number} completed successfully.");
    }

    private function productQuery(Request $r)
    {
        $term = trim((string) $r->query('q', ''));
        $cat = $r->query('cat');
        $inStockOnly = $r->has('in_stock') ? $r->boolean('in_stock') : true;

        return Product::with(['category', 'brand', 'barcodes', 'serials' => fn ($q) => $q->where('status', 'in_stock')])
            ->search($term !== '' ? $term : null)
            ->when(filled($cat) && $cat !== 'all', fn ($q) => $q->where('category_id', $cat))
            ->when($inStockOnly, fn ($q) => $q->where('quantity', '>', 0))
            ->orderBy('name');
    }

    /**
     * @return list<string>
     */
    private function extractSerials(array $row): array
    {
        if (isset($row['serial_numbers']) && is_array($row['serial_numbers'])) {
            return array_values(array_filter(
                array_map(fn ($v) => trim((string) $v), $row['serial_numbers']),
                fn ($v) => $v !== ''
            ));
        }

        if (filled($row['serial_number'] ?? null)) {
            return [trim((string) $row['serial_number'])];
        }

        return [];
    }

    private function validateProductSerials(Product $product, array $serials, int $qty, int $index): void
    {
        if ($serials === []) {
            return;
        }

        if (count($serials) > $qty) {
            throw ValidationException::withMessages([
                "items.{$index}.serial_numbers" => "Selected more serial numbers than quantity ({$qty}) for {$product->name}.",
            ]);
        }

        if (count(array_unique($serials)) !== count($serials)) {
            throw ValidationException::withMessages([
                "items.{$index}.serial_numbers" => "Duplicate serial numbers selected for {$product->name}.",
            ]);
        }

        $available = ProductSerial::where('product_id', $product->id)
            ->whereIn('serial_number', $serials)
            ->where('status', 'in_stock')
            ->lockForUpdate()
            ->pluck('serial_number')
            ->all();

        $invalid = array_values(array_diff($serials, $available));
        if ($invalid !== []) {
            throw ValidationException::withMessages([
                "items.{$index}.serial_numbers" => 'Serial number(s) unavailable for ' . $product->name . ': ' . implode(', ', $invalid),
            ]);
        }
    }

    private function newInvoiceNumber(): string
    {
        do {
            $invoice = 'INV-' . now()->format('Ymd') . '-' . Str::upper(Str::random(5));
        } while (Sale::where('invoice_number', $invoice)->exists());

        return $invoice;
    }
}
