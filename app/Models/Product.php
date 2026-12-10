<?php
namespace App\Models;

use App\Services\BarcodeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'product_code','name','category_id','brand_id','model','barcode',
        'purchase_price','selling_price','quantity','low_stock_threshold','description',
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
    public function barcodes() { return $this->hasMany(ProductBarcode::class)->orderByDesc('is_primary')->orderBy('id'); }
    public function serials()  { return $this->hasMany(ProductSerial::class); }
    public function movements(){ return $this->hasMany(StockMovement::class)->latest()->latest('id'); }

    /**
     * Sync all barcodes for this product and keep products.barcode synced to the primary barcode.
     *
     * @param  iterable<mixed>  $codes
     */
    public function syncBarcodes(iterable $codes): void
    {
        $normalized = BarcodeService::normalizeList($codes);
        if ($normalized === []) {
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
     * Resolve a scanned barcode, product code, or serial number to [?Product, ?ProductSerial, ?ProductBarcode].
     */
    public static function resolveScannedCode(string $code, array $with = []): array
    {
        $code = trim($code);
        if ($code === '') {
            return [null, null, null];
        }

        $serial = ProductSerial::with('product')->where('serial_number', $code)->first();
        if ($serial?->product) {
            if ($with !== []) {
                $serial->product->loadMissing($with);
            }
            return [$serial->product, $serial, null];
        }

        $barcodeRow = ProductBarcode::with('product')->where('barcode', $code)->first();
        if ($barcodeRow?->product) {
            if ($with !== []) {
                $barcodeRow->product->loadMissing($with);
            }
            return [$barcodeRow->product, null, $barcodeRow];
        }

        $product = self::with($with)
            ->where(fn (Builder $q) => $q->where('barcode', $code)->orWhere('product_code', $code))
            ->first();
        if ($product) {
            return [$product, null, null];
        }

        $fallbacks = array_slice(BarcodeService::lookupCandidates($code), 1);
        if ($fallbacks !== []) {
            $barcodeRow = ProductBarcode::with('product')->whereIn('barcode', $fallbacks)->first();
            if ($barcodeRow?->product) {
                if ($with !== []) {
                    $barcodeRow->product->loadMissing($with);
                }
                return [$barcodeRow->product, null, $barcodeRow];
            }

            $product = self::with($with)->whereIn('barcode', $fallbacks)->first();
            if ($product) {
                return [$product, null, null];
            }
        }

        return [null, null, null];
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

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        return $term ? $q->where(fn ($w) => $w
            ->where('name', 'like', "%$term%")
            ->orWhere('product_code', 'like', "%$term%")
            ->orWhere('barcode', 'like', "%$term%")
            ->orWhere('model', 'like', "%$term%")
            ->orWhereHas('barcodes', fn ($b) => $b->where('barcode', 'like', "%$term%"))
            ->orWhereHas('serials', fn ($s) => $s->where('serial_number', 'like', "%$term%"))
        ) : $q;
    }
}
