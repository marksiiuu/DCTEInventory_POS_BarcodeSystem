<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Support\Warranty;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::allKeyed();

        return view('settings.index', compact('settings'));
    }

    public function update(Request $r)
    {
        $data = $r->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'company_address' => ['nullable', 'string', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:40'],
            'currency_symbol' => ['required', 'string', 'max:8'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000'],
            'default_warranty_brand_new_value' => ['nullable', 'required_with:default_warranty_brand_new_unit', 'integer', 'min:1', Warranty::durationRule('default_warranty_brand_new_unit')],
            'default_warranty_brand_new_unit' => ['nullable', Rule::in(array_keys(Warranty::UNITS))],
            'default_warranty_pre_owned_value' => ['nullable', 'required_with:default_warranty_pre_owned_unit', 'integer', 'min:1', Warranty::durationRule('default_warranty_pre_owned_unit')],
            'default_warranty_pre_owned_unit' => ['nullable', Rule::in(array_keys(Warranty::UNITS))],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
        ], [
            'default_warranty_brand_new_value.required_with' => 'Enter the default brand new warranty duration.',
            'default_warranty_brand_new_value.min' => 'The default brand new warranty duration must be at least 1.',
            'default_warranty_pre_owned_value.required_with' => 'Enter the default pre-owned warranty duration.',
            'default_warranty_pre_owned_value.min' => 'The default pre-owned warranty duration must be at least 1.',
        ]);

        foreach (['brand_new', 'pre_owned'] as $condition) {
            $valueKey = "default_warranty_{$condition}_value";
            $unitKey = "default_warranty_{$condition}_unit";

            if (! $r->has($valueKey) && ! $r->has($unitKey)) {
                continue;
            }

            $unit = (string) ($data[$unitKey] ?? '');
            $unit = array_key_exists($unit, Warranty::UNITS) ? $unit : '';
            $value = $unit !== '' ? (int) ($data[$valueKey] ?? 0) : 0;

            $data[$valueKey] = (string) $value;
            $data[$unitKey] = $unit;
        }

        Setting::setMany($data);

        AuditLog::record('Settings', 'updated', 'Updated system and store settings.');

        return redirect()->route('settings.index')->with('success', 'Settings saved successfully.');
    }
}
