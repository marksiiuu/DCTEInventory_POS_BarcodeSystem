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
    public function index()
    {
        $products = Product::with(['category', 'brand', 'barcodes', 'serials' => fn ($q) => $q->where('status', 'in_stock')])
            ->orderBy('name')
            ->get();

        $categories = Category::orderBy('name')->get(['id', 'name']);
        $settings = Setting::allKeyed();

        return view('pos.index', compact('products', 'categories', 'settings'));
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
        ]);

        $taxRate = (float) Setting::getValue('tax_rate', '0');

        $sale = DB::transaction(function () use ($data, $stock, $taxRate) {
            $subtotal = 0;
            $preparedItems = [];

            foreach ($data['items'] as $row) {
                $product = Product::lockForUpdate()->findOrFail($row['product_id']);
                $qty = (int) $row['quantity'];
                $lineSubtotal = round((float) $product->selling_price * $qty, 2);
                $subtotal += $lineSubtotal;

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'unit_price' => (float) $product->selling_price,
                    'subtotal' => $lineSubtotal,
                    'serial_number' => filled($row['serial_number'] ?? null) ? trim($row['serial_number']) : null,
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
                'customer_name' => $data['customer_name'] ?: 'Walk-in Customer',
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

                if ($item['serial_number']) {
                    ProductSerial::where('product_id', $item['product']->id)
                        ->where('serial_number', $item['serial_number'])
                        ->update(['status' => 'sold']);
                }

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'product_code' => $item['product']->product_code,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $item['subtotal'],
                    'serial_number' => $item['serial_number'],
                ]);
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

    private function newInvoiceNumber(): string
    {
        do {
            $invoice = 'INV-' . now()->format('Ymd') . '-' . Str::upper(Str::random(5));
        } while (Sale::where('invoice_number', $invoice)->exists());

        return $invoice;
    }
}
