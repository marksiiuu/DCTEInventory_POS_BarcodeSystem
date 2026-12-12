<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductBundle extends Model
{
    protected $table = 'product_bundles';

    protected $fillable = [
        'bundle_product_id',
        'component_product_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function bundleProduct()
    {
        return $this->belongsTo(Product::class, 'bundle_product_id');
    }

    public function componentProduct()
    {
        return $this->belongsTo(Product::class, 'component_product_id');
    }

    // Aliases for convenience.
    public function bundle()
    {
        return $this->bundleProduct();
    }

    public function component()
    {
        return $this->componentProduct();
    }
}