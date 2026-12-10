<?php

namespace App\Models;

use App\Services\BarcodeService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductBarcode extends Model
{
    protected $fillable = [
        'product_id',
        'barcode',
        'type',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->barcode = trim((string) $model->barcode);

            if ($model->barcode !== '' && ($model->isDirty('barcode') || blank($model->type))) {
                $model->type = BarcodeService::detectType($model->barcode);
            }
        });
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return BarcodeService::labelFor($this->type);
    }

    public function getTypeBadgeAttribute(): string
    {
        return BarcodeService::badgeFor($this->type);
    }
}
