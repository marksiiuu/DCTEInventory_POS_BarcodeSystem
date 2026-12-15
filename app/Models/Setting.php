<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const CACHE_KEY = 'dcte.settings';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'company_name' => 'DCTE Computer Parts & Accessories',
        'branch_name' => 'Agdao / Ecoland Branch',
        'company_address' => 'Davao City, Philippines',
        'company_phone' => '+63 900 000 0000',
        'currency_symbol' => '₱',
        'tax_rate' => '0',
        'low_stock_threshold' => '5',
        'default_warranty_brand_new_value' => '12',
        'default_warranty_brand_new_unit' => 'months',
        'default_warranty_pre_owned_value' => '7',
        'default_warranty_pre_owned_unit' => 'days',
        'receipt_footer' => 'Thank you for shopping at DCTE! Keep this receipt for warranty claims.',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    private static function storedMap(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => self::pluck('value', 'key')->toArray());
    }

    public static function allKeyed(): array
    {
        return array_merge(self::DEFAULTS, self::storedMap());
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $stored = self::storedMap();
        $value = array_key_exists($key, $stored) ? $stored[$key] : null;

        return $value ?? self::DEFAULTS[$key] ?? $default;
    }

    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            self::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }
}
