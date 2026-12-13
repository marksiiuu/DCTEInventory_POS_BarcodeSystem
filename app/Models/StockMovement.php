<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    public const TYPES = ['in', 'out', 'adjustment'];

    public const TYPE_LABELS = [
        'in'         => 'Stock in',
        'out'        => 'Stock out',
        'adjustment' => 'Stock count',
    ];

    /** Reasons offered on the stock form, per movement type. */
    public const REASONS = [
        'in'         => ['Purchase / restock', 'Trade-in', 'Customer return', 'Other'],
        'out'        => ['Defective', 'Damaged / lost', 'Returned to supplier', 'Transferred to other branch', 'Other'],
        'adjustment' => ['Monthly stock count', 'Count correction', 'Other'],
    ];

    protected $fillable = [
        'product_id', 'user_id', 'type', 'quantity',
        'balance_before', 'balance_after', 'reason', 'reference',
    ];

    // withTrashed: history must still show the product and employee even after archiving.
    public function product() { return $this->belongsTo(Product::class)->withTrashed(); }
    public function user()    { return $this->belongsTo(User::class)->withTrashed(); }

    /** Signed change in units: +5, -2. Stock counts use before/after. */
    public function getDeltaAttribute(): int
    {
        return match ($this->type) {
            'in'    => $this->quantity,
            'out'   => -$this->quantity,
            default => $this->balance_before === null ? 0 : $this->balance_after - $this->balance_before,
        };
    }

    public function getDeltaLabelAttribute(): string
    {
        $d = $this->delta;
        return $d > 0 ? "+{$d}" : ($d < 0 ? '−' . abs($d) : '0');
    }

    public function getDeltaClassAttribute(): string
    {
        $d = $this->delta;
        return $d > 0 ? 'text-success' : ($d < 0 ? 'text-danger' : 'text-muted');
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPE_LABELS[$this->type] ?? ucfirst($this->type);
    }

    public function getTypeBadgeAttribute(): string
    {
        return match ($this->type) {
            'in'    => 'success',
            'out'   => 'danger',
            default => 'info',
        };
    }
}
