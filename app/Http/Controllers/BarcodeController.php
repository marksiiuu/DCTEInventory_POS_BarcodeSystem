<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Setting;
use App\Services\BarcodeService;
use App\Services\StockService;
use Illuminate\Http\Request;

class BarcodeController extends Controller
{
    public function index(Request $r)
    {
        $code = trim((string) $r->query('code', ''));
        $product = null;
        $matchedBarcode = null;
        $detectedType = null;
        $detectedTypeLabel = null;

        if ($code !== '') {
            $detectedType = BarcodeService::detectType($code);
            $detectedTypeLabel = BarcodeService::labelFor($detectedType);
            [$product, $matchedBarcode] = Product::resolveScannedCode(
                $code,
                ['category', 'brand', 'barcodes', 'movements.user']
            );
        }

        $recentProducts = Product::with(['category', 'brand', 'barcodes'])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        $currency = Setting::getValue('currency_symbol', '₱');

        return view('barcode.index', compact(
            'code',
            'product',
            'matchedBarcode',
            'detectedType',
            'detectedTypeLabel',
            'recentProducts',
            'currency'
        ));
    }

    public function lookup(Request $r)
    {
        $code = trim((string) $r->query('code', ''));
        if ($code === '') {
            return response()->json(['found' => false, 'message' => 'Enter a barcode or product code.'], 422);
        }

        $detectedType = BarcodeService::detectType($code);

        [$product, $matchedBarcode] = Product::resolveScannedCode(
            $code,
            ['category', 'brand', 'barcodes']
        );

        if (! $product) {
            return response()->json([
                'found' => false,
                'detected_type' => $detectedType,
                'detected_type_label' => BarcodeService::labelFor($detectedType),
                'message' => "No product matched \"{$code}\".",
            ], 404);
        }

        return response()->json([
            'found' => true,
            'detected_type' => $detectedType,
            'detected_type_label' => BarcodeService::labelFor($detectedType),
            'matched_barcode' => $matchedBarcode ? [
                'barcode' => $matchedBarcode->barcode,
                'type' => $matchedBarcode->type,
                'type_label' => $matchedBarcode->type_label,
                'is_primary' => $matchedBarcode->is_primary,
            ] : null,
            'product' => [
                'id' => $product->id,
                'product_code' => $product->product_code,
                'name' => $product->name,
                'model' => $product->model,
                'condition' => $product->condition ?? 'brand_new',
                'condition_label' => $product->condition_label,
                'is_pre_owned' => $product->is_pre_owned,
                'barcode' => $product->barcode,
                'image_url' => $product->image_url,
                'placeholder_icon' => $product->placeholder_icon,
                'barcodes' => $product->barcodes->map(fn ($b) => [
                    'barcode' => $b->barcode,
                    'type' => $b->type,
                    'type_label' => $b->type_label,
                    'is_primary' => $b->is_primary,
                ])->values(),
                'category' => $product->category?->name,
                'brand' => $product->brand?->name,
                'selling_price' => (float) $product->selling_price,
                'quantity' => (int) $product->quantity,
                'warranty_days' => $product->warranty_days,
                'warranty_label' => $product->warranty_label,
                'warranty_terms' => $product->warranty_terms,
                'low_stock_threshold' => (int) $product->low_stock_threshold,
                'stock_status' => $product->stock_status,
                'status_badge' => $product->status_badge,
                'show_url' => route('products.show', $product),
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
}
