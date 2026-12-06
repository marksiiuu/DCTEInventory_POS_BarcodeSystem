@extends('layouts.app')
@section('title', 'Settings')

@section('content')
<div class="mb-3">
  <h4 class="mb-0 fw-bold">System &amp; Store Settings</h4>
  <small class="text-muted">Configure store details, POS tax rate, currency, and receipt footer</small>
</div>

<div class="card card-body" style="max-width: 760px;">
  <form method="POST" action="{{ route('settings.update') }}" class="row g-3">
    @csrf
    @method('PUT')

    <div class="col-md-6">
      <label class="form-label small fw-semibold">Company / Store Name</label>
      <input name="company_name" value="{{ old('company_name', $settings['company_name']) }}" class="form-control" required>
    </div>

    <div class="col-md-6">
      <label class="form-label small fw-semibold">Branch Name</label>
      <input name="branch_name" value="{{ old('branch_name', $settings['branch_name']) }}" class="form-control">
    </div>

    <div class="col-md-8">
      <label class="form-label small fw-semibold">Store Address</label>
      <input name="company_address" value="{{ old('company_address', $settings['company_address']) }}" class="form-control">
    </div>

    <div class="col-md-4">
      <label class="form-label small fw-semibold">Contact Phone</label>
      <input name="company_phone" value="{{ old('company_phone', $settings['company_phone']) }}" class="form-control">
    </div>

    <div class="col-md-4">
      <label class="form-label small fw-semibold">Currency Symbol</label>
      <input name="currency_symbol" value="{{ old('currency_symbol', $settings['currency_symbol']) }}" class="form-control" required>
    </div>

    <div class="col-md-4">
      <label class="form-label small fw-semibold">POS Tax Rate (%)</label>
      <input type="number" step="0.01" min="0" max="100" name="tax_rate" value="{{ old('tax_rate', $settings['tax_rate']) }}" class="form-control" required>
    </div>

    <div class="col-md-4">
      <label class="form-label small fw-semibold">Default Low-Stock Threshold</label>
      <input type="number" min="0" name="low_stock_threshold" value="{{ old('low_stock_threshold', $settings['low_stock_threshold']) }}" class="form-control" required>
    </div>

    <div class="col-12">
      <label class="form-label small fw-semibold">Receipt Footer Message</label>
      <input name="receipt_footer" value="{{ old('receipt_footer', $settings['receipt_footer']) }}" class="form-control">
    </div>

    <div class="col-12 pt-2">
      <button class="btn text-white fw-semibold px-4" style="background: linear-gradient(135deg, #D82197, #9D2BBD, #64A1E1);">
        <i class="bi bi-check2-circle me-1"></i> Save Settings
      </button>
    </div>
  </form>
</div>
@endsection
