<?php
namespace App\Models;

use App\Services\BarcodeService;
use App\Support\LikeSearch;
use App\Support\Warranty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    public const CONDITIONS = [
        'brand_new' => 'Brand New',
        'pre_owned' => 'Pre-Owned',
    ];

    protected $fillable = [
        'product_code','name','category_id','brand_id','model','condition','condition_notes',
        'barcode','image_path','selling_price','quantity','low_stock_threshold','description',
        'warranty_value','warranty_unit','warranty_days','warranty_terms',
    ];

    protected $casts = [
        'warranty_value' => 'integer',
        'warranty_days' => 'integer',
    ];

    protected static function booted(): void
    {
        static::created(function (self $product) {
            $code = trim((string) $product->barcode);
            if ($code !== '' && $product->barcodes()->where('barcode', $code)->doesntExist()) {
                $product->barcodes()->create([
                    'barcode' => $code,
                    'type' => BarcodeService::detectType($code),
                    'is_primary' => $product->barcodes()->where('is_primary', true)->doesntExist(),
                ]);
            }
        });

        static::updated(function (self $product) {
            if ($product->wasChanged('barcode')) {
                $code = trim((string) $product->barcode);
                if ($code !== '' && $product->barcodes()->where('barcode', $code)->doesntExist()) {
                    $product->barcodes()->where('is_primary', true)->update(['is_primary' => false]);
                    $product->barcodes()->create([
                        'barcode' => $code,
                        'type' => BarcodeService::detectType($code),
                        'is_primary' => true,
                    ]);
                }
            }
        });
    }

    public function category() { return $this->belongsTo(Category::class); }
    public function brand()    { return $this->belongsTo(Brand::class); }
    public function barcodes()  { return $this->hasMany(ProductBarcode::class)->orderByDesc('is_primary')->orderBy('id'); }
    public function movements() { return $this->hasMany(StockMovement::class)->latest()->latest('id'); }
    public function saleItems() { return $this->hasMany(SaleItem::class); }
    public function bundleItems() { return $this->hasMany(PcBundleItem::class); }

    /**
     * Sync all barcodes for this product and keep products.barcode synced to the primary barcode.
     *
     * @param  iterable<mixed>  $codes
     */
    public function syncBarcodes(iterable $codes): void
    {
        $normalized = BarcodeService::normalizeList($codes);
        if ($normalized === []) {
            $this->barcodes()->delete();
            if ($this->barcode !== null) {
                $this->forceFill(['barcode' => null])->saveQuietly();
            }
            $this->unsetRelation('barcodes');
            return;
        }

        $primary = $normalized[0];

        $this->barcodes()->whereNotIn('barcode', $normalized)->delete();

        foreach ($normalized as $index => $code) {
            $this->barcodes()->updateOrCreate(
                ['barcode' => $code],
                [
                    'type' => BarcodeService::detectType($code),
                    'is_primary' => $index === 0,
                ]
            );
        }

        if ($this->barcode !== $primary) {
            $this->forceFill(['barcode' => $primary])->saveQuietly();
        }

        $this->unsetRelation('barcodes');
    }

    /**
     * Resolve a scanned barcode or product code to [?Product, ?ProductBarcode].
     */
    public static function resolveScannedCode(string $code, array $with = []): array
    {
        $code = trim($code);
        if ($code === '') {
            return [null, null];
        }

        $barcodeRow = ProductBarcode::with('product')->where('barcode', $code)->first();
        if ($barcodeRow?->product) {
            if ($with !== []) {
                $barcodeRow->product->loadMissing($with);
            }
            return [$barcodeRow->product, $barcodeRow];
        }

        $product = self::with($with)
            ->where(fn (Builder $q) => $q->where('barcode', $code)->orWhere('product_code', $code))
            ->first();
        if ($product) {
            return [$product, null];
        }

        $fallbacks = array_slice(BarcodeService::lookupCandidates($code), 1);
        if ($fallbacks !== []) {
            $barcodeRow = ProductBarcode::with('product')->whereIn('barcode', $fallbacks)->first();
            if ($barcodeRow?->product) {
                if ($with !== []) {
                    $barcodeRow->product->loadMissing($with);
                }
                return [$barcodeRow->product, $barcodeRow];
            }

            $product = self::with($with)->whereIn('barcode', $fallbacks)->first();
            if ($product) {
                return [$product, null];
            }
        }

        return [null, null];
    }

    public function getPrimaryBarcodeTypeAttribute(): string
    {
        if ($this->relationLoaded('barcodes')) {
            $primary = $this->barcodes->firstWhere('is_primary', true) ?? $this->barcodes->first();
            if ($primary) {
                return $primary->type;
            }
        }

        return BarcodeService::detectType($this->barcode);
    }

    public function getPrimaryBarcodeLabelAttribute(): string
    {
        return BarcodeService::labelFor($this->primary_barcode_type);
    }

    public function getImageUrlAttribute(): ?string
    {
        if (blank($this->image_path)) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return asset('storage/' . ltrim($this->image_path, '/'));
    }

    public function getPlaceholderIconAttribute(): string
    {
        $category = strtolower((string) ($this->relationLoaded('category') ? $this->category?->name : ''));

        return match (true) {
            str_contains($category, 'processor') || str_contains($category, 'cpu') => 'bi-cpu',
            str_contains($category, 'graphics') || str_contains($category, 'gpu') => 'bi-gpu-card',
            str_contains($category, 'memory') || str_contains($category, 'ram') => 'bi-memory',
            str_contains($category, 'storage') || str_contains($category, 'ssd') || str_contains($category, 'drive') => 'bi-device-ssd',
            str_contains($category, 'motherboard') => 'bi-motherboard',
            str_contains($category, 'power') || str_contains($category, 'psu') => 'bi-plug',
            default => 'bi-box-seam',
        };
    }

    public function getIsPreOwnedAttribute(): bool
    {
        return $this->condition === 'pre_owned';
    }

    public function getConditionLabelAttribute(): string
    {
        return self::CONDITIONS[$this->condition] ?? 'Brand New';
    }

    public function getConditionBadgeAttribute(): string
    {
        return $this->is_pre_owned ? 'warning text-dark' : 'light text-dark border';
    }

    public function scopeBrandNew(Builder $q): Builder
    {
        return $q->where('condition', 'brand_new');
    }

    public function scopePreOwned(Builder $q): Builder
    {
        return $q->where('condition', 'pre_owned');
    }

    // In Stock / Low Stock / Out of Stock
    public function getStockStatusAttribute(): string
    {
        if ($this->quantity <= 0) return 'Out of Stock';
        if ($this->quantity <= $this->low_stock_threshold) return 'Low Stock';
        return 'In Stock';
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->stock_status) {
            'In Stock'  => 'success',
            'Low Stock' => 'warning',
            default     => 'danger',
        };
    }

    // Low stock and out of stock: at or below the product's low-stock level
    public function scopeNeedsRestock(Builder $q): Builder
    {
        return $q->whereColumn('quantity', '<=', 'low_stock_threshold');
    }

    public function getWarrantyLabelAttribute(): string
    {
        if ((int) $this->warranty_value > 0 && filled($this->warranty_unit)) {
            return Warranty::label((int) $this->warranty_value, (string) $this->warranty_unit);
        }

        return Warranty::label(null, null, $this->warranty_days !== null ? (int) $this->warranty_days : null);
    }

    public function getHasWarrantyAttribute(): bool
    {
        return (int) ($this->warranty_days ?? 0) > 0 || filled($this->warranty_terms);
    }

    public static function formatWarrantyDays(?int $days): string
    {
        return Warranty::label(null, null, $days !== null ? (int) $days : null);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        return $term ? $q->where(function (Builder $w) use ($term) {
            LikeSearch::where($w, 'name', $term);
            LikeSearch::where($w, 'product_code', $term, 'or');
            LikeSearch::where($w, 'barcode', $term, 'or');
            LikeSearch::where($w, 'model', $term, 'or');
            $w->orWhereHas('brand', fn (Builder $br) => LikeSearch::where($br, 'name', $term));
            $w->orWhereHas('barcodes', fn (Builder $b) => LikeSearch::where($b, 'barcode', $term));
        }) : $q;
    }
}
