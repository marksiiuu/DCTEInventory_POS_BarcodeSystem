<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\Request;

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
            'receipt_footer' => ['nullable', 'string', 'max:255'],
        ]);

        Setting::setMany($data);

        AuditLog::record('Settings', 'updated', 'Updated system and store settings.');

        return redirect()->route('settings.index')->with('success', 'Settings saved successfully.');
    }
}
