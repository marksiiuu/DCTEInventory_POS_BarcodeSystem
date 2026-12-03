<?php
namespace App\Models;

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

    public function category() { return $this->belongsTo(Category::class); }
    public function brand()    { return $this->belongsTo(Brand::class); }
    public function serials()  { return $this->hasMany(ProductSerial::class); }
    public function movements(){ return $this->hasMany(StockMovement::class)->latest()->latest('id'); }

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
            ->orWhereHas('serials', fn ($s) => $s->where('serial_number', 'like', "%$term%"))
        ) : $q;
    }
}
