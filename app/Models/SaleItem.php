<?php

namespace App\Models;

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
        'subtotal',
        'bundle_components',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'bundle_components' => 'array',
    ];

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
