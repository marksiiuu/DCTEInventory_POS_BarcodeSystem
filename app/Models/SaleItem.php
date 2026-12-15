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
        'subtotal',
        'bundle_components',
        'warranty_days',
        'warranty_label',
        'warranty_terms',
        'warranty_expires_at',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'original_unit_price' => 'decimal:2',
        'price_overridden' => 'boolean',
        'subtotal' => 'decimal:2',
        'bundle_components' => 'array',
        'warranty_days' => 'integer',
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
}
