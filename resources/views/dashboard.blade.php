@extends('layouts.app')
@section('title','Dashboard')
@section('content')

<div class="page-header">
  <div>
    <h4 class="page-title">Inventory Dashboard</h4>
    <span class="page-subtitle">As of {{ now()->format('M d, Y h:i A') }}</span>
  </div>
  @php
    $canInventory = auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Inventory Staff']);
    $canPos = auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Cashier']);
    $canSalesReport = auth()->user()?->hasAnyRole(['Admin', 'Manager']);
  @endphp
  <form action="{{ $canInventory ? route('stock.find') : route('barcode.index') }}" method="GET" class="d-flex gap-2" role="search">
    <div class="input-group">
      <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-primary"></i></span>
      <input name="code" class="form-control" placeholder="Scan barcode or serial number" autocomplete="off">
    </div>
    <button type="submit" class="btn btn-dcte text-nowrap">Find product</button>
  </form>
</div>

<div class="row row-cols-2 row-cols-lg-5 g-3 mb-4">
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Products</small>
    <div class="fs-3 fw-semibold">{{ number_format($totals['products']) }}</div>
    <small class="text-muted">{{ number_format($totals['in']) }} well stocked</small>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Units on hand</small>
    <div class="fs-3 fw-semibold">{{ number_format($totals['units']) }}</div>
    <small class="text-muted">across all products</small>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Stock value (retail)</small>
    <div class="fs-3 fw-semibold">{{ $currency }}{{ number_format($totals['retail_value'], 2) }}</div>
    <small class="text-muted">at selling price</small>
  </div></div>
  <div class="col"><a href="{{ route('products.index', ['status' => 'low']) }}" class="card card-body h-100 text-decoration-none text-body border-start border-4 border-warning">
    <small class="text-muted">Low stock</small>
    <div class="fs-3 fw-semibold">{{ number_format($totals['low']) }}</div>
    <small class="text-muted">at or below their limit</small>
  </a></div>
  <div class="col"><a href="{{ route('products.index', ['status' => 'out']) }}" class="card card-body h-100 text-decoration-none text-body border-start border-4 border-danger">
    <small class="text-muted">Out of stock</small>
    <div class="fs-3 fw-semibold">{{ number_format($totals['out']) }}</div>
    <small class="text-muted">need restocking now</small>
  </a></div>
</div>

<!-- POS Sales Summary -->
<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card card-body h-100 text-white" style="background: linear-gradient(135deg, #D82197 0%, #9D2BBD 55%, #64A1E1 100%);">
      <div class="d-flex justify-content-between align-items-start">
        <div>
          <small class="opacity-75">Today's POS Revenue</small>
          <div class="fs-3 fw-bold">{{ $currency }}{{ number_format($salesSummary['today_revenue'], 2) }}</div>
          <small class="opacity-75">{{ number_format($salesSummary['today_orders']) }} completed {{ Str::plural('sale', $salesSummary['today_orders']) }}</small>
        </div>
        @if($canPos)
          <a href="{{ route('pos.index') }}" class="btn btn-sm btn-light fw-semibold">Open POS</a>
        @endif
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-body h-100">
      <small class="text-muted">This Month's POS Revenue</small>
      <div class="fs-3 fw-semibold">{{ $currency }}{{ number_format($salesSummary['month_revenue'], 2) }}</div>
      @if($canSalesReport)
        <small class="text-muted"><a href="{{ route('reports.sales') }}" class="text-decoration-none">View sales report &rarr;</a></small>
      @endif
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-body h-100">
      <small class="text-muted mb-2">7-Day POS Revenue</small>
      @php $salesMax = max(1, ...array_map(fn ($d) => $d['revenue'], $salesChart)); @endphp
      <div class="d-flex align-items-end gap-2" style="height: 68px;">
        @foreach($salesChart as $sc)
          <div class="flex-fill text-center h-100 d-flex flex-column justify-content-end">
            <div class="rounded-top mx-auto"
                 style="width: 70%; background: linear-gradient(180deg, #D82197, #64A1E1); height: {{ $sc['revenue'] / $salesMax * 100 }}%; min-height: {{ $sc['revenue'] > 0 ? '4px' : '2px' }}; opacity: {{ $sc['revenue'] > 0 ? '1' : '0.2' }};"
                 title="{{ $sc['label'] }}: {{ $currency }}{{ number_format($sc['revenue'], 2) }} ({{ $sc['orders'] }} orders)"></div>
            <div style="font-size: .65rem;" class="text-muted mt-1">{{ $sc['label'] }}</div>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header bg-white fw-semibold">Needs restocking</div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light"><tr><th>Product</th><th>Category</th><th class="text-end">On hand</th><th class="text-end">Limit</th><th></th></tr></thead>
          <tbody>
          @forelse($restock as $p)
            <tr>
              <td><a href="{{ route('products.show', $p) }}" class="text-decoration-none fw-semibold">{{ $p->name }}</a><div class="small text-muted">{{ $p->product_code }}</div></td>
              <td>{{ $p->category->name }}</td>
              <td class="text-end"><span class="badge text-bg-{{ $p->status_badge }}">{{ $p->quantity }}</span></td>
              <td class="text-end text-muted">{{ $p->low_stock_threshold }}</td>
              <td class="text-end">
                @if($canInventory)
                  <a href="{{ route('stock.create', ['product' => $p->id, 'type' => 'in']) }}" class="btn btn-sm btn-outline-primary text-nowrap">Add stock</a>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-4">Every product is above its low-stock limit.</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header bg-white fw-semibold">Units by category</div>
      <div class="card-body">
        @php $maxUnits = max(1, (int) $categories->max('units')); @endphp
        @forelse($categories as $c)
          <div class="mb-3">
            <div class="d-flex justify-content-between small">
              <span>{{ $c->name }} <span class="text-muted">({{ $c->products_count }} {{ Str::plural('product', $c->products_count) }})</span></span>
              <span class="fw-semibold">{{ number_format((int) $c->units) }}</span>
            </div>
            <div class="progress" style="height:8px"><div class="progress-bar" style="width:{{ ((int) $c->units) / $maxUnits * 100 }}%"></div></div>
          </div>
        @empty
          <p class="text-muted mb-0">No categories yet.@if($canInventory) <a href="{{ route('categories.index') }}">Add one</a> to start organizing products.@endif</p>
        @endforelse
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Units in and out, last 7 days</span>
        <span class="small"><span class="badge bg-success">in</span> <span class="badge bg-danger">out</span></span>
      </div>
      <div class="card-body">
        @php $flowMax = max(1, ...array_map(fn ($d) => max($d['in'], $d['out']), $flow)); @endphp
        <div class="d-flex gap-2">
          @foreach($flow as $day)
            <div class="flex-fill text-center">
              <div class="d-flex align-items-end justify-content-center gap-1" style="height:130px">
                <div class="bg-success rounded-top" style="width:38%;height:{{ $day['in'] / $flowMax * 100 }}%;min-height:{{ $day['in'] > 0 ? '3px' : '0' }}" title="In: {{ $day['in'] }}"></div>
                <div class="bg-danger rounded-top" style="width:38%;height:{{ $day['out'] / $flowMax * 100 }}%;min-height:{{ $day['out'] > 0 ? '3px' : '0' }}" title="Out: {{ $day['out'] }}"></div>
              </div>
              <div class="small text-muted mt-1">{{ $day['label'] }}</div>
              <div class="small {{ $day['in'] > 0 ? 'text-success' : 'text-muted' }}">{{ $day['in'] > 0 ? '+' . $day['in'] : '0' }}</div>
              <div class="small {{ $day['out'] > 0 ? 'text-danger' : 'text-muted' }}">{{ $day['out'] > 0 ? '−' . $day['out'] : '0' }}</div>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Recent stock movements</span>
        @if($canInventory)
          <a href="{{ route('stock.index') }}" class="small text-decoration-none">View all</a>
        @endif
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th>Date</th><th>Product</th><th>Type</th><th class="text-end">Change</th><th>Employee</th></tr></thead>
          <tbody>
          @forelse($recent as $m)
            <tr>
              <td class="text-nowrap">{{ $m->created_at->format('M d, h:i A') }}</td>
              <td>@include('stock._product-link', ['product' => $m->product])</td>
              <td><span class="badge text-bg-{{ $m->type_badge }}">{{ $m->type_label }}</span></td>
              <td class="text-end fw-semibold {{ $m->delta_class }}">{{ $m->delta_label }}</td>
              <td>{{ $m->user?->name ?? 'System' }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No stock movements yet. Add stock to a product to see it here.</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="card mt-3">
  <div class="card-header bg-white d-flex justify-content-between align-items-center">
    <span class="fw-semibold">Recent POS Sales</span>
    @if($canPos)
      <a href="{{ route('sales.index') }}" class="small text-decoration-none">View all</a>
    @endif
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
      <thead class="table-light">
        <tr><th>Invoice #</th><th>Date</th><th>Customer</th><th>Items</th><th>Status</th><th class="text-end">Total</th></tr>
      </thead>
      <tbody>
        @forelse($recentSales as $rs)
          <tr>
            <td class="font-monospace small">
              @if($canPos)
                <a href="{{ route('sales.show', $rs) }}" class="text-decoration-none fw-semibold">{{ $rs->invoice_number }}</a>
              @else
                <span class="fw-semibold">{{ $rs->invoice_number }}</span>
              @endif
            </td>
            <td class="small text-muted">{{ $rs->created_at->format('M d, h:i A') }}</td>
            <td>{{ $rs->customer_name }}</td>
            <td>{{ $rs->items_count }}</td>
            <td>
              @if($rs->isVoided())
                <span class="badge bg-danger">VOIDED</span>
              @else
                <span class="badge bg-success">Completed</span>
              @endif
            </td>
            <td class="text-end fw-semibold {{ $rs->isVoided() ? 'text-decoration-line-through text-muted' : '' }}">{{ $currency }}{{ number_format($rs->total, 2) }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted py-4">No POS sales yet.@if($canPos) <a href="{{ route('pos.index') }}">Open POS</a> to record your first sale.@endif</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
