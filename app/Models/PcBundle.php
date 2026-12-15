<?php

namespace App\Models;

use App\Support\LikeSearch;
use App\Support\Warranty;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PcBundle extends Model
{
    use SoftDeletes;

    public const CONDITIONS = [
        'brand_new' => 'Brand New',
        'pre_owned' => 'Pre-Owned',
    ];

    protected $fillable = [
        'bundle_code',
        'name',
        'condition',
        'selling_price',
        'image_path',
        'description',
        'warranty_value',
        'warranty_unit',
        'warranty_days',
        'warranty_terms',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'warranty_value' => 'integer',
            'warranty_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }


    public function items(): HasMany
    {
        return $this->hasMany(PcBundleItem::class)->orderBy('id');
    }

    public function saleItems(): HasMany
    {
        return $this->hasMany(SaleItem::class);
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        return $term ? $q->where(function (Builder $w) use ($term) {
            LikeSearch::where($w, 'name', $term);
            LikeSearch::where($w, 'bundle_code', $term, 'or');
            LikeSearch::where($w, 'description', $term, 'or');
            $w->orWhereHas('items.product', fn (Builder $p) => LikeSearch::where($p, 'name', $term));
        }) : $q;
    }

    public function getAvailableQuantityAttribute(): int
    {
        if (! $this->is_active || $this->trashed()) {
            return 0;
        }

        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('product')->get();
        if ($items->isEmpty()) {
            return 0;
        }

        $limits = [];
        foreach ($items as $item) {
            $product = $item->product;
            if (! $product || $product->trashed() || $item->quantity <= 0) {
                return 0;
            }
            $limits[] = intdiv((int) $product->quantity, (int) $item->quantity);
        }

        return $limits === [] ? 0 : max(0, min($limits));
    }

    public function getComponentRetailTotalAttribute(): float
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('product')->get();

        return round((float) $items->sum(fn (PcBundleItem $i) => (float) ($i->product?->selling_price ?? 0) * (int) $i->quantity), 2);
    }

    public function getSavingsAmountAttribute(): float
    {
        return round(max(0, $this->component_retail_total - (float) $this->selling_price), 2);
    }

    public function getIsPreOwnedAttribute(): bool
    {
        return $this->condition === 'pre_owned';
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

    public function getConditionLabelAttribute(): string
    {
        return self::CONDITIONS[$this->condition] ?? 'Brand New';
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

    public function getStockStatusAttribute(): string
    {
        if (! $this->is_active) {
            return 'Inactive';
        }
        $qty = $this->available_quantity;
        if ($qty <= 0) {
            return 'Out of Stock';
        }
        if ($qty <= 2) {
            return 'Low Stock';
        }

        return 'In Stock';
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->stock_status) {
            'In Stock' => 'success',
            'Low Stock' => 'warning',
            'Inactive' => 'secondary',
            default => 'danger',
        };
    }
}
