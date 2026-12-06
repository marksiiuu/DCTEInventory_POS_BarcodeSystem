<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Services\StockService;
use Illuminate\Http\Request;

class BarcodeController extends Controller
{
    public function index(Request $r)
    {
        $code = trim((string) $r->query('code', ''));
        $product = null;
        $matchedSerial = null;

        if ($code !== '') {
            [$product, $matchedSerial] = $this->findByCode($code);
        }

        $recentProducts = Product::with(['category', 'brand'])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        return view('barcode.index', compact('code', 'product', 'matchedSerial', 'recentProducts'));
    }

    public function lookup(Request $r)
    {
        $code = trim((string) $r->query('code', ''));
        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'Enter a barcode or serial number.'], 422);
        }

        [$product, $matchedSerial] = $this->findByCode($code);

        if (! $product) {
            return response()->json(['found' => false, 'message' => "No product or serial matched \"{$code}\"."], 404);
        }

        return response()->json([
            'found' => true,
            'matched_serial' => $matchedSerial?->serial_number,
            'product' => [
                'id' => $product->id,
                'product_code' => $product->product_code,
                'name' => $product->name,
                'model' => $product->model,
                'barcode' => $product->barcode,
                'category' => $product->category?->name,
                'brand' => $product->brand?->name,
                'purchase_price' => (float) $product->purchase_price,
                'selling_price' => (float) $product->selling_price,
                'quantity' => (int) $product->quantity,
                'low_stock_threshold' => (int) $product->low_stock_threshold,
                'stock_status' => $product->stock_status,
                'status_badge' => $product->status_badge,
                'show_url' => route('products.show', $product),
                'available_serials' => $product->serials()->where('status', 'in_stock')->pluck('serial_number'),
            ],
        ]);
    }

    public function quickStock(Request $r, StockService $stock)
    {
        $data = $r->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'reason' => ['nullable', 'string', 'max:120'],
        ]);

        $reason = $data['reason'] ?: ($data['type'] === 'in' ? 'Barcode quick restock' : 'Barcode quick stock-out');
        $movement = $data['type'] === 'in'
            ? $stock->stockIn($data['product_id'], (int) $data['quantity'], $reason, auth()->id())
            : $stock->stockOut($data['product_id'], (int) $data['quantity'], $reason, auth()->id());

        $product = Product::find($data['product_id']);
        AuditLog::record(
            'Barcode Scanner',
            $data['type'] === 'in' ? 'stock_in' : 'stock_out',
            "{$product->name} ({$product->product_code}) {$data['type']} {$data['quantity']} unit(s) via scanner. Ref {$movement->reference}"
        );

        return redirect()
            ->route('barcode.index', ['code' => $product->barcode])
            ->with('success', "Stock updated for {$product->name}. Now {$movement->balance_after} on hand (Ref. {$movement->reference}).");
    }

    private function findByCode(string $code): array
    {
        $serial = ProductSerial::with('product.category', 'product.brand')
            ->where('serial_number', $code)
            ->first();

        if ($serial?->product) {
            return [$serial->product, $serial];
        }

        $product = Product::with(['category', 'brand', 'serials', 'movements.user'])
            ->where('barcode', $code)
            ->orWhere('product_code', $code)
            ->first();

        return [$product, null];
    }
}
