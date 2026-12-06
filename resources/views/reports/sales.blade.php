@extends('layouts.app')
@section('title', 'Sales Reports')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold">Sales Reports</h4>
    <small class="text-muted">Revenue, transaction volume, and top-selling products</small>
  </div>
  <a href="{{ route('reports.sales', ['from' => $from, 'to' => $to, 'export' => 'csv']) }}" class="btn btn-sm btn-outline-success">
    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
  </a>
</div>

<div class="card card-body mb-4">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small fw-semibold">From Date</label>
      <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold">To Date</label>
      <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm">
    </div>
    <div class="col-md-3">
      <button class="btn btn-sm text-white fw-semibold px-3" style="background: linear-gradient(135deg, #D82197, #9D2BBD);">
        Apply Range
      </button>
    </div>
  </form>
</div>

<div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Total Revenue</small>
    <div class="fs-4 fw-bold">{{ $currency }}{{ number_format($kpis['revenue'], 2) }}</div>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Transactions</small>
    <div class="fs-4 fw-bold">{{ number_format($kpis['transactions']) }}</div>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Average Order</small>
    <div class="fs-4 fw-bold">{{ $currency }}{{ number_format($kpis['avg_order'], 2) }}</div>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Units Sold</small>
    <div class="fs-4 fw-bold">{{ number_format($kpis['units_sold']) }}</div>
  </div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header bg-white fw-semibold">Top Selling Products</div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr><th>Code</th><th>Product</th><th class="text-end">Units</th><th class="text-end">Revenue</th></tr>
          </thead>
          <tbody>
            @forelse($topProducts as $tp)
              <tr>
                <td class="font-monospace small">{{ $tp->product_code }}</td>
                <td class="fw-semibold">{{ $tp->product_name }}</td>
                <td class="text-end">{{ number_format($tp->units) }}</td>
                <td class="text-end fw-bold">{{ $currency }}{{ number_format($tp->revenue, 2) }}</td>
              </tr>
            @empty
              <tr><td colspan="4" class="text-center text-muted py-4">No sales in this date range.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card mb-4">
      <div class="card-header bg-white fw-semibold">By Payment Method</div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr><th>Method</th><th class="text-end">Orders</th><th class="text-end">Revenue</th></tr>
          </thead>
          <tbody>
            @forelse($paymentBreakdown as $pm)
              <tr>
                <td class="text-uppercase small fw-semibold">{{ str_replace('_', ' ', $pm->payment_method) }}</td>
                <td class="text-end">{{ $pm->tx_count }}</td>
                <td class="text-end fw-bold">{{ $currency }}{{ number_format($pm->revenue, 2) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="text-center text-muted py-3">No data.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header bg-white fw-semibold">Daily Breakdown</div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr><th>Date</th><th class="text-end">Orders</th><th class="text-end">Revenue</th></tr>
          </thead>
          <tbody>
            @forelse($dailySales as $d)
              <tr>
                <td>{{ \Illuminate\Support\Carbon::parse($d->day)->format('M d, Y') }}</td>
                <td class="text-end">{{ $d->tx_count }}</td>
                <td class="text-end fw-semibold">{{ $currency }}{{ number_format($d->revenue, 2) }}</td>
              </tr>
            @empty
              <tr><td colspan="3" class="text-center text-muted py-3">No daily sales.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
@endsection
