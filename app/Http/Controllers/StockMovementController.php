<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    /** Stock Management: the full history of stock in, stock out and counts. */
    public function index(Request $r)
    {
        $type = in_array($r->type, StockMovement::TYPES, true) ? $r->type : null;

        $movements = StockMovement::with(['product', 'user'])
            ->when($type, fn ($q, $v) => $q->where('type', $v))
            ->when($r->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('reference', 'like', "%{$r->q}%")
                ->orWhereHas('product', fn ($p) => $p->search($r->q))))
            ->when($r->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $r->from))
            ->when($r->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $r->to))
            ->latest()->latest('id')
            ->paginate(15)->withQueryString();

        return view('stock.index', compact('movements'));
    }

    public function create(Request $r)
    {
        return view('stock.create', [
            'product'  => $r->filled('product') ? Product::find($r->product) : null,
            'type'     => in_array($r->type, StockMovement::TYPES, true) ? $r->type : 'in',
            'products' => Product::with('barcodes:id,product_id,barcode,type,is_primary')->orderBy('name')->get(['id', 'product_code', 'name', 'quantity', 'barcode']),
            'reasons'  => StockMovement::REASONS,
        ]);
    }

    public function store(Request $r, StockService $stock)
    {
        $type = $r->input('type');

        $data = $r->validate([
            'type'           => ['required', Rule::in(StockMovement::TYPES)],
            'product_id'     => ['required', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'quantity'       => ['required', 'integer', $type === 'adjustment' ? 'min:0' : 'min:1', 'max:100000'],
            'reason'         => ['required', Rule::in(StockMovement::REASONS[$type] ?? [])],
            'note'           => ['nullable', 'string', 'max:120', Rule::requiredIf($r->input('reason') === 'Other')],
            'serial_numbers' => ['nullable', 'string', 'max:2000'],
        ], [
            'reason.in'     => 'Choose one of the listed reasons.',
            'note.required' => 'Add a short note when the reason is "Other".',
        ]);

        $serials = [];
        if ($data['type'] === 'in' && filled($data['serial_numbers'] ?? null)) {
            $serials = array_values(array_unique(array_filter(array_map(
                'trim',
                preg_split('/[\r\n,]+/', $data['serial_numbers']) ?: []
            ))));

            if ($serials !== []) {
                $existing = ProductSerial::whereIn('serial_number', $serials)->pluck('serial_number')->all();
                if ($existing !== []) {
                    throw ValidationException::withMessages([
                        'serial_numbers' => 'Already registered serial number(s): ' . implode(', ', $existing),
                    ]);
                }
            }
        }

        $reason = $data['reason'] . (filled($data['note'] ?? null) ? ' — ' . trim($data['note']) : '');
        $qty    = (int) $data['quantity'];
        $userId = auth()->id();

        // A ValidationException from the service (removing more than is on hand) goes back to the form.
        $movement = DB::transaction(function () use ($data, $stock, $qty, $reason, $userId, $serials) {
            $movement = match ($data['type']) {
                'in'         => $stock->stockIn($data['product_id'], $qty, $reason, $userId),
                'out'        => $stock->stockOut($data['product_id'], $qty, $reason, $userId),
                'adjustment' => $stock->adjust($data['product_id'], $qty, $reason, $userId),
            };

            foreach ($serials as $sn) {
                ProductSerial::create([
                    'product_id'    => $data['product_id'],
                    'serial_number' => $sn,
                    'status'        => 'in_stock',
                ]);
            }

            return $movement;
        });
        $movement->load('product');

        AuditLog::record(
            'Stock Management',
            $movement->type,
            "{$movement->product->name} ({$movement->product->product_code}) {$movement->type_label} ({$movement->delta_label}, {$movement->balance_before} → {$movement->balance_after}) — {$movement->reason} [Ref {$movement->reference}]"
        );

        $message = match ($movement->type) {
            'adjustment' => $movement->delta === 0
                ? "Count recorded for {$movement->product->name}: no difference from the system ({$movement->balance_after} on hand)."
                : "Count recorded for {$movement->product->name}: stock changed by {$movement->delta_label} to {$movement->balance_after}.",
            default => "{$movement->type_label} recorded for {$movement->product->name}: {$movement->delta_label}, now {$movement->balance_after} on hand.",
        };

        return redirect()->route('stock.index')->with('success', $message . " Ref. {$movement->reference}");
    }

    /**
     * Barcode scanners type the code and press Enter, so this works with the scanner
     * the shop already has. A barcode, product ID or serial number all find the product.
     */
    public function find(Request $r)
    {
        $code = trim((string) $r->query('code'));

        if ($code === '') {
            return back()->with('error', 'Scan a barcode or type a serial number first.');
        }

        [$product] = Product::resolveScannedCode($code);

        if (! $product || $product->trashed()) {
            return back()->with('error', "No product found for \"{$code}\".");
        }

        return redirect()->route('stock.create', ['product' => $product->id, 'type' => 'in']);
    }
}
