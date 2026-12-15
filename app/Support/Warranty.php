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

    public static function defaultForCategory(string $categoryName, string $condition = 'brand_new'): array
    {
        $cat = strtolower(trim($categoryName));

        if ($condition === 'pre_owned') {
            $sevenDayCats = ['storage', 'power supply', 'pc case', 'case', 'cooling & fans', 'peripherals', 'peripherals & bundles', 'other'];
            if (in_array($cat, $sevenDayCats, true)) {
                return self::normalize(7, 'days') + [
                    'warranty_terms' => 'Pre-owned 7-day Test Warranty: Replacement if defective within 7 days. Excludes: Physical damage, user-caused damage.',
                ];
            }

            return self::normalize(30, 'days') + [
                'warranty_terms' => 'Pre-owned Store Warranty: Store replacement or refund if tested part fails. Excludes: Physical damage, liquid damage, removed warranty seal.',
            ];
        }

        return match ($cat) {
            'processor' => self::normalize(3, 'years') + [
                'warranty_terms' => 'Processor Warranty: Replacement for manufacturing defects. Excludes: Bent or burnt pins, physical damage, overclocking damage.',
            ],
            'graphics card' => self::normalize(3, 'years') + [
                'warranty_terms' => 'Graphics Card Warranty: Repair or replacement for manufacturing defects. Excludes: Physical damage, burnt components, removed warranty seal, mining use.',
            ],
            'motherboard' => self::normalize(3, 'years') + [
                'warranty_terms' => 'Motherboard Warranty: Repair or replacement for manufacturing defects. Excludes: Bent socket pins, liquid damage, burnt traces, physical damage.',
            ],
            'memory', 'memory (ram)' => self::normalize(5, 'years') + [
                'warranty_terms' => 'Memory Warranty: Replacement for defects under normal use. Excludes: Physical damage, burnt contacts, overvoltage.',
            ],
            'storage' => self::normalize(3, 'years') + [
                'warranty_terms' => 'SSD Warranty: Replacement for defects within rated endurance. Excludes: Physical damage, exceeded TBW, data loss.',
            ],
            'power supply' => self::normalize(3, 'years') + [
                'warranty_terms' => 'Power Supply Warranty: Repair or replacement for manufacturing defects. Excludes: Burnt due to power surge, physical or liquid damage, tampering.',
            ],
            'pc case', 'case' => self::normalize(30, 'days') + [
                'warranty_terms' => 'Case Warranty: Replacement for defective fans, LEDs or panels on delivery. Excludes: Scratches, dents, broken glass or panels after release.',
            ],
            'monitor' => self::normalize(1, 'years') + [
                'warranty_terms' => 'Monitor Warranty: Repair or replacement for manufacturing defects. Excludes: Physical screen damage, dead pixels within brand policy.',
            ],
            'cooling & fans' => self::normalize(1, 'years') + [
                'warranty_terms' => 'Cooling Warranty: Replacement for fan or pump manufacturing defects. Excludes: Physical damage or liquid leaks caused by misuse.',
            ],
            'gaming chair', 'standing desk', 'networking' => self::normalize(1, 'years') + [
                'warranty_terms' => '1-Year Store & Manufacturer Warranty for hardware or structural defects under normal use.',
            ],
            default => self::normalize(6, 'months') + [
                'warranty_terms' => '6-Month Store Warranty for manufacturing defects under normal use.',
            ],
        };
    }
}
