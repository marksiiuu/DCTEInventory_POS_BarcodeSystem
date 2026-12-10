@extends('layouts.app')
@section('title', 'Inventory Reports')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold">Inventory Reports</h4>
    <small class="text-muted">Stock valuation, category breakdown, and restock alerts</small>
  </div>
  <a href="{{ route('reports.inventory', ['export' => 'csv']) }}" class="btn btn-sm btn-outline-success">
    <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
  </a>
</div>

<div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Total SKUs</small>
    <div class="fs-4 fw-bold">{{ number_format($kpis['total_skus']) }}</div>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Total Units</small>
    <div class="fs-4 fw-bold">{{ number_format($kpis['total_units']) }}</div>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Retail Valuation</small>
    <div class="fs-5 fw-bold text-primary">{{ $currency }}{{ number_format($kpis['retail_value'], 2) }}</div>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Low / Out of Stock</small>
    <div class="fs-4 fw-bold text-danger">{{ number_format($kpis['low_or_out']) }}</div>
  </div></div>
</div>

<div class="row g-4 align-items-start">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header bg-white fw-semibold">Valuation by Category</div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr><th>Category</th><th class="text-end">SKUs</th><th class="text-end">Units</th><th class="text-end">Retail Value</th></tr>
          </thead>
          <tbody>
            @foreach($categoryBreakdown as $cat)
              <tr>
                <td class="fw-semibold">{{ $cat['name'] }}</td>
                <td class="text-end">{{ $cat['skus'] }}</td>
                <td class="text-end">{{ number_format($cat['units']) }}</td>
                <td class="text-end fw-bold">{{ $currency }}{{ number_format($cat['retail_value'], 2) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold text-danger">Restock Alerts (At or Below Threshold)</span>
        <span class="badge text-bg-danger-subtle text-danger border border-danger-subtle">{{ number_format($restockAlerts->total()) }} items</span>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light">
            <tr><th>Code</th><th>Product</th><th>Qty</th><th>Threshold</th><th>Status</th><th class="text-end">Action</th></tr>
          </thead>
          <tbody>
            @forelse($restockAlerts as $p)
              <tr>
                <td class="font-monospace small text-nowrap">{{ $p->product_code }}</td>
                <td class="fw-semibold">{{ $p->name }}</td>
                <td class="fw-bold">{{ $p->quantity }}</td>
                <td>{{ $p->low_stock_threshold }}</td>
                <td class="text-nowrap"><span class="badge bg-{{ $p->status_badge }}">{{ $p->stock_status }}</span></td>
                <td class="text-end text-nowrap">
                  <a href="{{ route('stock.create', ['product' => $p->id, 'type' => 'in']) }}" class="btn btn-sm btn-outline-primary">Restock</a>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted py-4">All products are sufficiently stocked!</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if($restockAlerts->hasPages())
        <div class="card-footer bg-white">
          {{ $restockAlerts->links('pagination::bootstrap-5') }}
        </div>
      @endif
    </div>
  </div>
</div>
@endsection
