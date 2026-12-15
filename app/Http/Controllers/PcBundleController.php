<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PcBundle;
use App\Models\Product;
use App\Models\Setting;
use App\Support\Warranty;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PcBundleController extends Controller
{
    public function index(Request $r)
    {
        $isArchived = $r->status === 'archived';

        $bundles = ($isArchived ? PcBundle::onlyTrashed() : PcBundle::query())
            ->with(['items.product'])
            ->search($r->q)
            ->when(in_array($r->condition, array_keys(PcBundle::CONDITIONS), true), fn ($q) => $q->where('condition', $r->condition))
            ->when(!$isArchived && $r->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when(!$isArchived && $r->status === 'active', fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('bundles.index', [
            'bundles' => $bundles,
            'currency' => Setting::getValue('currency_symbol', '₱'),
            'archivedCount' => PcBundle::onlyTrashed()->count(),
            'isArchived' => $isArchived,
        ]);
    }

    public function create()
    {
        return view('bundles.create', [
            'products' => $this->componentOptions(),
            'currency' => Setting::getValue('currency_symbol', '₱'),
            'warrantyDefaults' => Warranty::defaults(),
        ]);
    }

    public function store(Request $r)
    {
        $data = $this->validated($r);
        $warranty = Warranty::normalize($data['warranty_value'] ?? null, $data['warranty_unit'] ?? null);
        $imagePath = $r->hasFile('image') ? $r->file('image')->store('bundles', 'public') : null;

        $bundle = DB::transaction(function () use ($data, $imagePath, $warranty) {
            $bundle = PcBundle::create([
                'bundle_code' => $this->nextBundleCode(),
                'name' => trim($data['name']),
                'condition' => $data['condition'],
                'selling_price' => $data['selling_price'],
                'image_path' => $imagePath,
                'description' => $data['description'] ?? null,
                'warranty_value' => $warranty['warranty_value'],
                'warranty_unit' => $warranty['warranty_unit'],
                'warranty_days' => $warranty['warranty_days'],
                'warranty_terms' => filled($data['warranty_terms'] ?? null) ? trim((string) $data['warranty_terms']) : null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            foreach ($data['items'] as $row) {
                $bundle->items()->create([
                    'product_id' => $row['product_id'],
                    'quantity' => $row['quantity'],
                ]);
            }

            AuditLog::record(
                'PC Bundles',
                'created',
                "Created PC bundle {$bundle->name} ({$bundle->bundle_code}) with " . count($data['items']) . ' component(s)'
            );

            return $bundle;
        });

        return redirect()
            ->route('bundles.show', $bundle)
            ->with('success', "PC bundle {$bundle->name} created.");
    }

    public function show(PcBundle $bundle)
    {
        $bundle->load('items.product.category', 'items.product.brand');
        $currency = Setting::getValue('currency_symbol', '₱');

        return view('bundles.show', compact('bundle', 'currency'));
    }

    public function edit(PcBundle $bundle)
    {
        $bundle->load('items');

        return view('bundles.edit', [
            'bundle' => $bundle,
            'products' => $this->componentOptions(),
            'currency' => Setting::getValue('currency_symbol', '₱'),
            'warrantyDefaults' => Warranty::defaults(),
        ]);
    }

    public function update(Request $r, PcBundle $bundle)
    {
        $data = $this->validated($r);
        $warranty = Warranty::normalize($data['warranty_value'] ?? null, $data['warranty_unit'] ?? null);
        $oldImage = $bundle->image_path;
        $newImage = $r->hasFile('image') ? $r->file('image')->store('bundles', 'public') : null;
        $removeImage = $r->boolean('remove_image');

        DB::transaction(function () use ($bundle, $data, $newImage, $removeImage, $warranty) {
            $payload = [
                'name' => trim($data['name']),
                'condition' => $data['condition'],
                'selling_price' => $data['selling_price'],
                'description' => $data['description'] ?? null,
                'warranty_value' => $warranty['warranty_value'],
                'warranty_unit' => $warranty['warranty_unit'],
                'warranty_days' => $warranty['warranty_days'],
                'warranty_terms' => filled($data['warranty_terms'] ?? null) ? trim((string) $data['warranty_terms']) : null,
                'is_active' => (bool) ($data['is_active'] ?? false),
            ];

            if ($newImage !== null) {
                $payload['image_path'] = $newImage;
            } elseif ($removeImage) {
                $payload['image_path'] = null;
            }

            $bundle->update($payload);
            $bundle->items()->delete();
            foreach ($data['items'] as $row) {
                $bundle->items()->create([
                    'product_id' => $row['product_id'],
                    'quantity' => $row['quantity'],
                ]);
            }

            AuditLog::record(
                'PC Bundles',
                'updated',
                "Updated PC bundle {$bundle->name} ({$bundle->bundle_code})"
            );
        });

        if (($newImage !== null || $removeImage) && $oldImage && ! str_starts_with($oldImage, 'http')) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()
            ->route('bundles.show', $bundle)
            ->with('success', "PC bundle {$bundle->name} updated.");
    }

    public function destroy(PcBundle $bundle)
    {
        $bundle->delete();
        AuditLog::record('PC Bundles', 'archived', "Archived PC bundle {$bundle->name} ({$bundle->bundle_code})");

        return redirect()->route('bundles.index')->with('success', "PC bundle {$bundle->name} archived.");
    }

    public function restore(int $id)
    {
        $bundle = PcBundle::onlyTrashed()->findOrFail($id);
        $bundle->restore();
        AuditLog::record('PC Bundles', 'restored', "Restored PC bundle {$bundle->name} ({$bundle->bundle_code})");

        return redirect()
            ->route('bundles.index', ['status' => 'archived'])
            ->with('success', "PC bundle {$bundle->name} restored.");
    }

    public function forceDestroy(int $id)
    {
        $bundle = PcBundle::onlyTrashed()->findOrFail($id);

        if ($bundle->saleItems()->exists()) {
            return redirect()
                ->route('bundles.index', ['status' => 'archived'])
                ->with('error', "Cannot permanently delete {$bundle->name} because it has POS sales history. Keep it archived instead.");
        }

        $name = $bundle->name;
        $code = $bundle->bundle_code;
        $oldImage = $bundle->image_path;

        DB::transaction(function () use ($bundle) {
            $bundle->items()->delete();
            $bundle->forceDelete();
        });

        if ($oldImage && ! str_starts_with($oldImage, 'http')) {
            Storage::disk('public')->delete($oldImage);
        }

        AuditLog::record('PC Bundles', 'deleted', "Permanently deleted PC bundle {$name} ({$code})");

        return redirect()
            ->route('bundles.index', ['status' => 'archived'])
            ->with('success', "PC bundle {$name} permanently deleted.");
    }

    private function validated(Request $r): array
    {
        $items = collect((array) $r->input('items', []))
            ->filter(fn ($row) => is_array($row) && filled($row['product_id'] ?? null))
            ->values()
            ->all();

        $r->merge(['items' => $items]);

        return $r->validate([
            'name' => ['required', 'string', 'max:150'],
            'condition' => ['required', Rule::in(array_keys(PcBundle::CONDITIONS))],
            'selling_price' => ['required', 'numeric', 'min:0'],
            ...Warranty::rules(),
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'distinct', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'items.required' => 'Add at least one component product to the bundle.',
            'items.min' => 'Add at least one component product to the bundle.',
            'items.*.product_id.distinct' => 'Each component product can only appear once in a bundle (adjust its quantity instead).',
            'warranty_unit.in' => 'Select Days, Months, or Years for the warranty.',
            'warranty_value.required_with' => 'Enter the warranty duration.',
            'warranty_value.integer' => 'The warranty duration must be a whole number.',
            'warranty_value.min' => 'The warranty duration must be at least 1.',
            'warranty_terms.max' => 'The warranty terms cannot be more than 255 characters.',
        ]);
    }

    private function componentOptions()
    {
        return Product::with('category:id,name')
            ->orderBy('condition')
            ->orderBy('name')
            ->get(['id', 'product_code', 'name', 'category_id', 'condition', 'quantity', 'selling_price']);
    }

    private function nextBundleCode(): string
    {
        $maxNumeric = (int) PcBundle::withTrashed()
            ->lockForUpdate()
            ->pluck('bundle_code')
            ->map(fn (string $c) => preg_match('/^BNDL-(\d+)$/i', $c, $m) ? (int) $m[1] : 0)
            ->max();

        $candidate = max($maxNumeric, (int) (PcBundle::withTrashed()->max('id') ?? 0)) + 1;

        do {
            $code = 'BNDL-' . str_pad($candidate, 4, '0', STR_PAD_LEFT);
            $candidate++;
        } while (PcBundle::withTrashed()->where('bundle_code', $code)->exists());

        return $code;
    }
}
