<?php

namespace App\Support;

use App\Models\Setting;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class Warranty
{
    public const UNITS = [
        'days' => 'Days',
        'months' => 'Months',
        'years' => 'Years',
    ];

    public static function days(?int $value, ?string $unit): int
    {
        $value = (int) $value;

        if ($value <= 0 || ! array_key_exists((string) $unit, self::UNITS)) {
            return 0;
        }

        return match ($unit) {
            'months' => $value * 30,
            'years' => $value * 365,
            default => $value,
        };
    }

    public static function label(?int $value, ?string $unit, ?int $fallbackDays = null): string
    {
        $value = (int) $value;

        if ($value > 0 && array_key_exists((string) $unit, self::UNITS)) {
            $name = match ($unit) {
                'months' => 'Month',
                'years' => 'Year',
                default => 'Day',
            };

            return $value . ' ' . $name . ($value === 1 ? '' : 's');
        }

        if ((int) $fallbackDays > 0) {
            $days = (int) $fallbackDays;

            return $days . ' ' . ($days === 1 ? 'Day' : 'Days');
        }

        return 'No warranty';
    }

    public static function expiresAt(?int $value, ?string $unit, ?int $fallbackDays = null, ?CarbonInterface $from = null): ?string
    {
        $from = $from ? Carbon::instance($from) : now();
        $value = (int) $value;

        if ($value > 0 && array_key_exists((string) $unit, self::UNITS)) {
            $date = match ($unit) {
                'months' => $from->copy()->addMonthsNoOverflow($value),
                'years' => $from->copy()->addYearsNoOverflow($value),
                default => $from->copy()->addDays($value),
            };

            return $date->toDateString();
        }

        return (int) $fallbackDays > 0
            ? $from->copy()->addDays((int) $fallbackDays)->toDateString()
            : null;
    }

    public static function defaults(): array
    {
        return [
            'brand_new' => [
                'value' => (int) Setting::getValue('default_warranty_brand_new_value', '12'),
                'unit' => (string) Setting::getValue('default_warranty_brand_new_unit', 'months'),
            ],
            'pre_owned' => [
                'value' => (int) Setting::getValue('default_warranty_pre_owned_value', '7'),
                'unit' => (string) Setting::getValue('default_warranty_pre_owned_unit', 'days'),
            ],
        ];
    }

    public static function normalize(mixed $value, mixed $unit): array
    {
        $value = $value === null || $value === '' ? null : (int) $value;
        $unit = array_key_exists((string) $unit, self::UNITS) ? (string) $unit : null;

        if ($unit === null || $value === null || $value <= 0) {
            return [
                'warranty_value' => null,
                'warranty_unit' => null,
                'warranty_days' => null,
            ];
        }

        return [
            'warranty_value' => $value,
            'warranty_unit' => $unit,
            'warranty_days' => self::days($value, $unit),
        ];
    }

    public static function maxValueForUnit(?string $unit): int
    {
        return match ($unit) {
            'months' => 120,
            'years' => 10,
            default => 3650,
        };
    }

    public static function durationRule(string $unitInputKey): Closure
    {
        return function ($attribute, $value, $fail) use ($unitInputKey) {
            $unit = (string) request()->input($unitInputKey, '');

            if (! array_key_exists($unit, self::UNITS)) {
                return;
            }

            $max = self::maxValueForUnit($unit);

            if ((int) $value > $max) {
                $fail('The warranty duration cannot be more than ' . $max . ' ' . $unit . '.');
            }
        };
    }

    public static function rules(): array
    {
        return [
            'warranty_unit' => ['nullable', Rule::in(array_keys(self::UNITS))],
            'warranty_value' => [
                'nullable',
                'required_with:warranty_unit',
                'integer',
                'min:1',
                self::durationRule('warranty_unit'),
            ],
            'warranty_terms' => ['nullable', 'string', 'max:255'],
        ];
    }
}
