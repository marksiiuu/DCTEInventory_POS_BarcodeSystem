@extends('layouts.app')
@section('title', 'Settings')

@section('content')
<div class="page-header">
  <div>
    <h4 class="page-title">System &amp; Store Settings</h4>
    <span class="page-subtitle">Configure store details, POS tax rate, currency, and receipt footer</span>
  </div>
</div>

<div class="row g-4 align-items-start">
  <div class="col-lg-8">
    <div class="card card-body p-4">
      <form method="POST" action="{{ route('settings.update') }}" class="row g-3" id="settingsForm">
        @csrf
        @method('PUT')

        <div class="col-md-6">
          <label class="form-label small fw-semibold">Company / Store Name</label>
          <input name="company_name" id="setCompany" value="{{ old('company_name', $settings['company_name']) }}" class="form-control" required>
        </div>

        <div class="col-md-6">
          <label class="form-label small fw-semibold">Branch Name</label>
          <input name="branch_name" id="setBranch" value="{{ old('branch_name', $settings['branch_name']) }}" class="form-control">
        </div>

        <div class="col-md-8">
          <label class="form-label small fw-semibold">Store Address</label>
          <input name="company_address" id="setAddress" value="{{ old('company_address', $settings['company_address']) }}" class="form-control">
        </div>

        <div class="col-md-4">
          <label class="form-label small fw-semibold">Contact Phone</label>
          <input name="company_phone" id="setPhone" value="{{ old('company_phone', $settings['company_phone']) }}" class="form-control">
        </div>

        <div class="col-md-4">
          <label class="form-label small fw-semibold">Currency Symbol</label>
          <input name="currency_symbol" id="setCurrency" value="{{ old('currency_symbol', $settings['currency_symbol']) }}" class="form-control" required>
        </div>

        <div class="col-md-4">
          <label class="form-label small fw-semibold">POS Tax Rate (%)</label>
          <input type="number" step="0.01" min="0" max="100" name="tax_rate" id="setTax" value="{{ old('tax_rate', $settings['tax_rate']) }}" class="form-control" required>
        </div>

        <div class="col-md-4">
          <label class="form-label small fw-semibold">Default Low-Stock Threshold</label>
          <input type="number" min="0" name="low_stock_threshold" id="setThreshold" value="{{ old('low_stock_threshold', $settings['low_stock_threshold']) }}" class="form-control" required>
        </div>

        <div class="col-12">
          <label class="form-label small fw-semibold">Receipt Footer Message</label>
          <input name="receipt_footer" id="setFooter" value="{{ old('receipt_footer', $settings['receipt_footer']) }}" class="form-control">
        </div>

        <div class="col-12 pt-2">
          <button type="submit" class="btn btn-dcte px-4">
            <i class="bi bi-check2-circle me-1"></i> Save Settings
          </button>
        </div>
      </form>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card card-body p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-receipt me-1 text-primary"></i>Receipt Header &amp; Defaults</h6>
        <span class="badge text-bg-light border">Preview</span>
      </div>
      <div class="border rounded-3 bg-light p-3 text-center mb-3">
        <div class="fw-bold" id="prevCompany">{{ $settings['company_name'] }}</div>
        <div class="small text-muted" id="prevBranch">{{ $settings['branch_name'] }}</div>
        <div class="small text-muted" id="prevAddress">{{ $settings['company_address'] }}</div>
        <div class="small text-muted" id="prevPhone">{{ $settings['company_phone'] }}</div>
        <hr class="my-2">
        <div class="small text-muted" id="prevFooter">{{ $settings['receipt_footer'] }}</div>
      </div>

      <div class="vstack gap-2 small">
        <div class="d-flex justify-content-between border-bottom pb-2">
          <span class="text-muted">Currency Display</span>
          <strong id="prevCurrency">{{ $settings['currency_symbol'] }}1,500.00</strong>
        </div>
        <div class="d-flex justify-content-between border-bottom pb-2">
          <span class="text-muted">POS Tax Applied</span>
          <strong id="prevTax">{{ $settings['tax_rate'] }}%</strong>
        </div>
        <div class="d-flex justify-content-between">
          <span class="text-muted">New Product Alert Limit</span>
          <strong id="prevThreshold">{{ $settings['low_stock_threshold'] }} units</strong>
        </div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
(() => {
  const bind = (inputId, previewId, transform = (v) => v) => {
    const inp = document.getElementById(inputId);
    const out = document.getElementById(previewId);
    if (!inp || !out) return;
    inp.addEventListener('input', () => { out.textContent = transform(inp.value); });
  };
  bind('setCompany', 'prevCompany');
  bind('setBranch', 'prevBranch');
  bind('setAddress', 'prevAddress');
  bind('setPhone', 'prevPhone');
  bind('setFooter', 'prevFooter');
  bind('setCurrency', 'prevCurrency', (v) => `${v || '₱'}1,500.00`);
  bind('setTax', 'prevTax', (v) => `${v || 0}%`);
  bind('setThreshold', 'prevThreshold', (v) => `${v || 0} units`);
})();
</script>
@endpush
@endsection
