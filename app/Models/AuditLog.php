<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'sale_id',
        'sale_item_id',
        'action',
        'module',
        'description',
        'old_price',
        'new_price',
        'reason',
    ];

    protected $casts = [
        'old_price' => 'decimal:2',
        'new_price' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function saleItem()
    {
        return $this->belongsTo(SaleItem::class);
    }

    public static function record(string $module, string $action, string $description): self
    {
        return self::create([
            'user_id' => auth()->id(),
            'module' => $module,
            'action' => $action,
            'description' => $description,
        ]);
    }

    public static function recordPriceOverride(
        Sale $sale,
        SaleItem $item,
        float $oldPrice,
        float $newPrice,
        string $reason,
        ?int $userId = null
    ): self {
        return self::create([
            'user_id' => $userId ?? auth()->id(),
            'sale_id' => $sale->id,
            'sale_item_id' => $item->id,
            'module' => 'POS',
            'action' => 'price_override',
            'old_price' => round($oldPrice, 2),
            'new_price' => round($newPrice, 2),
            'reason' => $reason,
            'description' => sprintf(
                'Price override on %s — %s (%s): ₱%s → ₱%s | Reason: %s',
                $sale->invoice_number,
                $item->product_name,
                $item->product_code,
                number_format($oldPrice, 2),
                number_format($newPrice, 2),
                $reason
            ),
        ]);
    }
}
