<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'company_name' => 'DCTE Computer Parts & Accessories',
        'branch_name' => 'Agdao / Ecoland Branch',
        'company_address' => 'Davao City, Philippines',
        'company_phone' => '+63 900 000 0000',
        'currency_symbol' => '₱',
        'tax_rate' => '0',
        'low_stock_threshold' => '5',
        'receipt_footer' => 'Thank you for shopping at DCTE! Keep this receipt for warranty claims.',
    ];

    public static function allKeyed(): array
    {
        $stored = self::pluck('value', 'key')->toArray();

        return array_merge(self::DEFAULTS, $stored);
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $row = self::where('key', $key)->first();

        return $row?->value ?? self::DEFAULTS[$key] ?? $default;
    }

    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            self::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
