<?php

namespace App\Models;

use App\Support\Warranty;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'product_id',
        'pc_bundle_id',
        'product_name',
        'product_code',
        'condition',
        'quantity',
        'unit_price',
        'original_unit_price',
        'price_overridden',
        'override_unit_price',
        'override_reason',
        'overridden_by',
        'subtotal',
        'final_price',
        'bundle_components',
        'warranty_days',
        'warranty_start_date',
        'warranty_end_date',
        'warranty_label',
        'warranty_terms',
        'warranty_expires_at',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'original_unit_price' => 'decimal:2',
        'price_overridden' => 'boolean',
        'override_unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'final_price' => 'decimal:2',
        'bundle_components' => 'array',
        'warranty_days' => 'integer',
        'warranty_start_date' => 'date',
        'warranty_end_date' => 'date',
        'warranty_expires_at' => 'date',
    ];

    public function getWarrantyLabelAttribute(): string
    {
        $stored = $this->attributes['warranty_label'] ?? null;

        if (filled($stored)) {
            return (string) $stored;
        }

        if ((int) ($this->warranty_days ?? 0) > 0) {
            return Warranty::label(null, null, (int) $this->warranty_days);
        }

        return '';
    }

    public function getHasWarrantyAttribute(): bool
    {
        return (int) ($this->warranty_days ?? 0) > 0
            || filled($this->attributes['warranty_label'] ?? null)
            || filled($this->warranty_terms);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function bundle()
    {
        return $this->belongsTo(PcBundle::class, 'pc_bundle_id')->withTrashed();
    }

    public function overriddenBy()
    {
        return $this->belongsTo(User::class, 'overridden_by')->withTrashed();
    }

    public function isOverridden(): bool
    {
        return (bool) $this->price_overridden || $this->override_unit_price !== null;
    }

    public function getEffectiveUnitPriceAttribute(): float
    {
        if ($this->override_unit_price !== null) {
            return round((float) $this->override_unit_price, 2);
        }

        if ($this->price_overridden) {
            return round((float) $this->unit_price, 2);
        }

        return round((float) ($this->original_unit_price ?? $this->unit_price), 2);
    }

    public function getOriginalSubtotalAttribute(): float
    {
        $origUnit = (float) ($this->original_unit_price ?? $this->unit_price);

        return round($origUnit * (int) $this->quantity, 2);
    }

    public function getOverriddenSubtotalAttribute(): float
    {
        return round($this->effective_unit_price * (int) $this->quantity, 2);
    }

    public function getFinalPriceAttribute(): float
    {
        if (array_key_exists('final_price', $this->attributes) && $this->attributes['final_price'] !== null) {
            return round((float) $this->attributes['final_price'], 2);
        }

        return $this->overridden_subtotal;
    }

    public function isWarrantyValid(): bool
    {
        $expiry = $this->warranty_end_date ?? $this->warranty_expires_at;

        return $expiry !== null && today()->lte($expiry);
    }
}
