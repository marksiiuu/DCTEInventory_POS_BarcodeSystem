@extends('layouts.app')
@section('title', 'Sales Reports')

@section('content')
<div class="page-header mb-4">
  <div>
    <h4 class="page-title">Sales Reports</h4>
    <span class="page-subtitle">Revenue, transaction volume, and top-selling products</span>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="{{ route('reports.sales', ['from' => $from, 'to' => $to, 'export' => 'csv']) }}" class="btn btn-sm btn-outline-success">
      <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
    </a>
    <a href="{{ route('reports.sales', ['from' => $from, 'to' => $to, 'export' => 'pdf']) }}" class="btn btn-sm btn-outline-danger">
      <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
    </a>
  </div>
</div>

<!-- Date Range Controls -->
<div class="card card-body p-4 mb-4">
  <form method="GET" id="salesReportFilterForm" class="row g-3 align-items-end justify-content-between">
    <div class="col-12 col-lg-7">
      <div class="row g-3 align-items-end">
        <div class="col-6 col-sm-4">
          <label class="form-label small fw-semibold mb-1" for="reportFromDate">From Date</label>
          <input type="date" id="reportFromDate" name="from" value="{{ $from }}" max="{{ $to }}" required class="form-control form-control-sm @error('from') is-invalid @enderror">
          @error('from')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-6 col-sm-4">
          <label class="form-label small fw-semibold mb-1" for="reportToDate">To Date</label>
          <input type="date" id="reportToDate" name="to" value="{{ $to }}" min="{{ $from }}" required class="form-control form-control-sm @error('to') is-invalid @enderror">
          @error('to')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 col-sm-4">
          <button type="submit" class="btn btn-sm btn-dcte w-100 px-3">
            Apply Range
          </button>
        </div>
      </div>
    </div>
    <div class="col-12 col-lg-5 d-flex flex-wrap justify-content-lg-end align-items-center gap-2">
      <span class="small text-muted me-1">Quick ranges:</span>
      <a href="{{ route('reports.sales', ['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">Last 7 Days</a>
      <a href="{{ route('reports.sales', ['from' => now()->subDays(29)->toDateString(), 'to' => now()->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">Last 30 Days</a>
      <a href="{{ route('reports.sales', ['from' => now()->startOfMonth()->toDateString(), 'to' => now()->toDateString()]) }}" class="btn btn-sm btn-outline-secondary">This Month</a>
    </div>
  </form>
</div>

@push('scripts')
<script>
(() => {
  const form = document.getElementById('salesReportFilterForm');
  const fromInput = document.getElementById('reportFromDate');
  const toInput = document.getElementById('reportToDate');
  if (!form || !fromInput || !toInput) return;

  function syncBounds() {
    if (fromInput.value) {
      toInput.min = fromInput.value;
    } else {
      toInput.removeAttribute('min');
    }
    if (toInput.value) {
      fromInput.max = toInput.value;
    } else {
      fromInput.removeAttribute('max');
    }
  }

  fromInput.addEventListener('change', () => {
    if (fromInput.value && toInput.value && fromInput.value > toInput.value) {
      toInput.value = fromInput.value;
    }
    syncBounds();
  });

  toInput.addEventListener('change', () => {
    if (fromInput.value && toInput.value && toInput.value < fromInput.value) {
      fromInput.value = toInput.value;
    }
    syncBounds();
  });

  form.addEventListener('submit', (e) => {
    if (fromInput.value && toInput.value && fromInput.value > toInput.value) {
      e.preventDefault();
      toInput.value = fromInput.value;
      syncBounds();
    }
  });

  syncBounds();
})();
</script>
@endpush

<!-- KPI Summary -->
<section class="mb-4 pb-2">
  <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 g-lg-4">
    <div class="col">
      <div class="card card-body h-100 p-4">
        <small class="text-muted text-uppercase fw-semibold" style="font-size:.72rem; letter-spacing:.04em;">Total Revenue</small>
        <div class="fs-3 fw-bold mt-2">{{ $currency }}{{ number_format($kpis['revenue'], 2) }}</div>
        <small class="text-muted mt-1">{{ $from }} to {{ $to }}</small>
      </div>
    </div>
    <div class="col">
      <div class="card card-body h-100 p-4">
        <small class="text-muted text-uppercase fw-semibold" style="font-size:.72rem; letter-spacing:.04em;">Transactions</small>
        <div class="fs-3 fw-bold mt-2">{{ number_format($kpis['transactions']) }}</div>
        <small class="text-muted mt-1">Completed sales</small>
      </div>
    </div>
    <div class="col">
      <div class="card card-body h-100 p-4">
        <small class="text-muted text-uppercase fw-semibold" style="font-size:.72rem; letter-spacing:.04em;">Average Order</small>
        <div class="fs-3 fw-bold mt-2">{{ $currency }}{{ number_format($kpis['avg_order'], 2) }}</div>
        <small class="text-muted mt-1">Revenue per checkout</small>
      </div>
    </div>
    <div class="col">
      <div class="card card-body h-100 p-4">
        <small class="text-muted text-uppercase fw-semibold" style="font-size:.72rem; letter-spacing:.04em;">Units Sold</small>
        <div class="fs-3 fw-bold mt-2">{{ number_format($kpis['units_sold']) }}</div>
        <small class="text-muted mt-1">Total items checked out</small>
      </div>
    </div>
  </div>
</section>

<!-- Product & Payment Breakdown -->
<section class="mb-4 pb-2">
  <div class="row g-4 align-items-start">
    <div class="col-lg-7">
      <div class="card">
        <div class="card-header bg-white px-4 py-3 d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold">Top Selling Products</div>
            <small class="text-muted">Ranked by revenue in the selected date range</small>
          </div>
          <span class="badge text-bg-light border">Top 10</span>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle report-table mb-0">
            <thead class="table-light">
              <tr><th>Code</th><th>Product</th><th class="text-end">Units</th><th class="text-end">Revenue</th></tr>
            </thead>
            <tbody>
              @forelse($topProducts as $tp)
                <tr>
                  <td class="font-monospace small text-muted text-nowrap">{{ $tp->product_code }}</td>
                  <td class="fw-semibold">{{ $tp->product_name }}</td>
                  <td class="text-end">{{ number_format($tp->units) }}</td>
                  <td class="text-end fw-bold">{{ $currency }}{{ number_format($tp->revenue, 2) }}</td>
                </tr>
              @empty
                <tr><td colspan="4" class="text-center text-muted py-5">No sales in this date range.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="card">
        <div class="card-header bg-white px-4 py-3">
          <div class="fw-semibold">By Payment Method</div>
          <small class="text-muted">Share of completed orders by tender type</small>
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle report-table mb-0">
            <thead class="table-light">
              <tr><th>Method</th><th class="text-end">Orders</th><th class="text-end">Revenue</th></tr>
            </thead>
            <tbody>
              @forelse($paymentBreakdown as $pm)
                <tr>
                  <td class="text-uppercase small fw-semibold">{{ str_replace('_', ' ', $pm->payment_method) }}</td>
                  <td class="text-end">{{ number_format($pm->tx_count) }}</td>
                  <td class="text-end fw-bold">{{ $currency }}{{ number_format($pm->revenue, 2) }}</td>
                </tr>
              @empty
                <tr><td colspan="3" class="text-center text-muted py-5">No data.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Daily Breakdown -->
<section>
  <div class="card">
    <div class="card-header bg-white px-4 py-3 d-flex justify-content-between align-items-center">
      <div>
        <div class="fw-semibold">Daily Breakdown</div>
        <small class="text-muted">Daily transaction counts and totals for the selected period</small>
      </div>
      <span class="badge text-bg-light border">{{ number_format($dailySales->count()) }} {{ Str::plural('day', $dailySales->count()) }}</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle report-table mb-0">
        <thead class="table-light">
          <tr><th>Date</th><th class="text-end">Orders</th><th class="text-end">Average Order</th><th class="text-end">Revenue</th></tr>
        </thead>
        <tbody>
          @forelse($dailySales as $d)
            @php $avgDay = $d->tx_count > 0 ? ((float) $d->revenue / (int) $d->tx_count) : 0; @endphp
            <tr>
              <td class="fw-semibold">{{ \Illuminate\Support\Carbon::parse($d->day)->format('M d, Y') }}</td>
              <td class="text-end">{{ number_format($d->tx_count) }}</td>
              <td class="text-end text-muted">{{ $currency }}{{ number_format($avgDay, 2) }}</td>
              <td class="text-end fw-bold">{{ $currency }}{{ number_format($d->revenue, 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="4" class="text-center text-muted py-5">No daily sales in this date range.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>
@endsection
