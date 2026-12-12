@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')

@php
  $canInventory = auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Inventory Staff']);
  $canPos = auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Cashier']);
  $canSalesReport = auth()->user()?->hasAnyRole(['Admin', 'Manager']);
@endphp

<div class="page-header mb-4">
  <div>
    <h4 class="page-title">Inventory Dashboard</h4>
    <span class="page-subtitle">As of {{ now()->format('M d, Y h:i A') }}</span>
  </div>
  <form action="{{ $canInventory ? route('stock.find') : route('barcode.index') }}" method="GET" class="d-flex gap-2" role="search">
    <div class="input-group">
      <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-primary"></i></span>
      <input name="code" class="form-control" placeholder="Scan barcode or product ID" autocomplete="off">
    </div>
    <button type="submit" class="btn btn-dcte text-nowrap">Find product</button>
  </form>
</div>

<!-- 1. KPIs -->
<section class="mb-4 pb-2">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h6 class="text-uppercase text-muted fw-bold mb-0" style="font-size:.74rem; letter-spacing:.08em;">
      <i class="bi bi-grid-1x2 me-1"></i> Key Performance Indicators
    </h6>
  </div>

  <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-5 g-3 g-xl-4 mb-3">
    <div class="col">
      <div class="card card-body h-100 p-3 p-xl-4">
        <small class="text-muted">Products</small>
        <div class="fs-3 fw-semibold mt-1">{{ number_format($totals['products']) }}</div>
        <small class="text-muted mt-1">{{ number_format($totals['in']) }} well stocked</small>
      </div>
    </div>
    <div class="col">
      <div class="card card-body h-100 p-3 p-xl-4">
        <small class="text-muted">Units on hand</small>
        <div class="fs-3 fw-semibold mt-1">{{ number_format($totals['units']) }}</div>
        <small class="text-muted mt-1">across all products</small>
      </div>
    </div>
    <div class="col">
      <div class="card card-body h-100 p-3 p-xl-4">
        <small class="text-muted">Stock value (retail)</small>
        <div class="fs-3 fw-semibold mt-1">{{ $currency }}{{ number_format($totals['retail_value'], 2) }}</div>
        <small class="text-muted mt-1">at selling price</small>
      </div>
    </div>
    <div class="col">
      <a href="{{ route('products.index', ['status' => 'low']) }}" class="card card-body h-100 p-3 p-xl-4 text-decoration-none text-body border-start border-4 border-warning">
        <small class="text-muted">Low stock</small>
        <div class="fs-3 fw-semibold text-warning-emphasis mt-1">{{ number_format($totals['low']) }}</div>
        <small class="text-muted mt-1">at or below their limit</small>
      </a>
    </div>
    <div class="col">
      <a href="{{ route('products.index', ['status' => 'out']) }}" class="card card-body h-100 p-3 p-xl-4 text-decoration-none text-body border-start border-4 border-danger">
        <small class="text-muted">Out of stock</small>
        <div class="fs-3 fw-semibold text-danger mt-1">{{ number_format($totals['out']) }}</div>
        <small class="text-muted mt-1">need restocking now</small>
      </a>
    </div>
  </div>

  <div class="row g-3 g-xl-4">
    <div class="col-md-4">
      <div class="card card-body h-100 p-3 p-xl-4 text-white" style="background: linear-gradient(135deg, #D82197 0%, #9D2BBD 55%, #64A1E1 100%);">
        <div class="d-flex justify-content-between align-items-start gap-2">
          <div>
            <small class="opacity-75">Today's POS Revenue</small>
            <div class="fs-3 fw-bold mt-1">{{ $currency }}{{ number_format($salesSummary['today_revenue'], 2) }}</div>
            <small class="opacity-75 mt-1 d-block">{{ number_format($salesSummary['today_orders']) }} completed {{ Str::plural('sale', $salesSummary['today_orders']) }}</small>
          </div>
          @if($canPos)
            <a href="{{ route('pos.index') }}" class="btn btn-sm btn-light fw-semibold flex-shrink-0">Open POS</a>
          @endif
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card card-body h-100 p-3 p-xl-4">
        <small class="text-muted">This Month's POS Revenue</small>
        <div class="fs-3 fw-semibold mt-1">{{ $currency }}{{ number_format($salesSummary['month_revenue'], 2) }}</div>
        @if($canSalesReport)
          <small class="mt-1 d-block"><a href="{{ route('reports.sales') }}" class="text-decoration-none">View sales report &rarr;</a></small>
        @else
          <small class="text-muted mt-1 d-block">Current calendar month</small>
        @endif
      </div>
    </div>
    <div class="col-md-4">
      <div class="card card-body h-100 p-3 p-xl-4">
        <small class="text-muted">Restock Priority</small>
        <div class="fs-3 fw-semibold mt-1">{{ number_format($totals['low'] + $totals['out']) }}</div>
        @if($canInventory)
          <small class="mt-1 d-block"><a href="{{ route('reports.inventory') }}" class="text-decoration-none">Open inventory report &rarr;</a></small>
        @else
          <small class="text-muted mt-1 d-block">{{ number_format($totals['out']) }} out · {{ number_format($totals['low']) }} low stock</small>
        @endif
      </div>
    </div>
  </div>
</section>

<!-- 2. Visualizations -->
<section class="mb-4 pb-2">
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h6 class="text-uppercase text-muted fw-bold mb-0" style="font-size:.74rem; letter-spacing:.08em;">
      <i class="bi bi-bar-chart-line me-1"></i> Analytics &amp; Trends
    </h6>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header bg-white px-4 py-3 d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold">7-Day POS Revenue</div>
            <small class="text-muted">Daily completed checkout sales</small>
          </div>
          <span class="badge text-bg-light border">Last 7 Days</span>
        </div>
        <div class="card-body p-4">
          <div style="height: 290px; position: relative;">
            <canvas id="posRevenueChart"></canvas>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-header bg-white px-4 py-3 d-flex justify-content-between align-items-center">
          <div>
            <div class="fw-semibold">Units in and out, last 7 days</div>
            <small class="text-muted">Daily incoming stock vs removals &amp; sales</small>
          </div>
          <span class="small d-flex gap-2">
            <span class="badge bg-success">Units In</span>
            <span class="badge bg-danger">Units Out</span>
          </span>
        </div>
        <div class="card-body p-4">
          <div style="height: 290px; position: relative;">
            <canvas id="stockFlowChart"></canvas>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header bg-white px-4 py-3 d-flex justify-content-between align-items-center">
      <div>
        <div class="fw-semibold">Units by category</div>
        <small class="text-muted">Current on-hand unit distribution across categories</small>
      </div>
      <span class="badge text-bg-light border">{{ number_format($categories->count()) }} categories</span>
    </div>
    <div class="card-body p-4">
      @if($categories->isEmpty())
        <p class="text-muted mb-0">No categories yet.@if($canInventory) <a href="{{ route('categories.index') }}">Add one</a> to start organizing products.@endif</p>
      @else
        <div style="height: 280px; position: relative;">
          <canvas id="categoryUnitsChart"></canvas>
        </div>
      @endif
    </div>
  </div>
</section>

<!-- 3. Historical & Operational Data -->
<section>
  <div class="d-flex align-items-center justify-content-between mb-3">
    <h6 class="text-uppercase text-muted fw-bold mb-0" style="font-size:.74rem; letter-spacing:.08em;">
      <i class="bi bi-clock-history me-1"></i> Operational Alerts &amp; Historical Activity
    </h6>
  </div>

  <div class="row g-4 mb-4">
    <div class="col-lg-5">
      <div class="card h-100">
        <div class="card-header bg-white px-4 py-3 fw-semibold">Needs restocking</div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr><th class="ps-4">Product</th><th>Category</th><th class="text-end">On hand</th><th class="text-end">Limit</th><th class="pe-4"></th></tr>
            </thead>
            <tbody>
            @forelse($restock as $p)
              <tr>
                <td class="ps-4">
                  <a href="{{ route('products.show', $p) }}" class="text-decoration-none fw-semibold">{{ $p->name }}</a>
                  <div class="small text-muted">{{ $p->product_code }}</div>
                </td>
                <td class="small">{{ $p->category->name }}</td>
                <td class="text-end"><span class="badge text-bg-{{ $p->status_badge }}">{{ $p->quantity }}</span></td>
                <td class="text-end text-muted">{{ $p->low_stock_threshold }}</td>
                <td class="text-end pe-4">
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

    <div class="col-lg-7">
      <div class="card h-100">
        <div class="card-header bg-white px-4 py-3 d-flex justify-content-between align-items-center">
          <span class="fw-semibold">Recent stock movements</span>
          @if($canInventory)
            <a href="{{ route('stock.index') }}" class="small text-decoration-none">View all &rarr;</a>
          @endif
        </div>
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr><th class="ps-4">Date</th><th>Product</th><th>Type</th><th class="text-end">Change</th><th class="pe-4">Employee</th></tr>
            </thead>
            <tbody>
            @forelse($recent as $m)
              <tr>
                <td class="ps-4 text-nowrap small text-muted">{{ $m->created_at->format('M d, h:i A') }}</td>
                <td>@include('stock._product-link', ['product' => $m->product])</td>
                <td><span class="badge text-bg-{{ $m->type_badge }}">{{ $m->type_label }}</span></td>
                <td class="text-end fw-semibold {{ $m->delta_class }}">{{ $m->delta_label }}</td>
                <td class="pe-4">{{ $m->user?->name ?? 'System' }}</td>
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

  <div class="card">
    <div class="card-header bg-white px-4 py-3 d-flex justify-content-between align-items-center">
      <span class="fw-semibold">Recent POS Sales</span>
      @if($canPos)
        <a href="{{ route('sales.index') }}" class="small text-decoration-none">View all &rarr;</a>
      @endif
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr><th class="ps-4">Invoice #</th><th>Date</th><th>Customer</th><th>Items</th><th>Status</th><th class="text-end pe-4">Total</th></tr>
        </thead>
        <tbody>
          @forelse($recentSales as $rs)
            <tr>
              <td class="ps-4 font-monospace small">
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
              <td class="text-end pe-4 fw-semibold {{ $rs->isVoided() ? 'text-decoration-line-through text-muted' : '' }}">{{ $currency }}{{ number_format($rs->total, 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No POS sales yet.@if($canPos) <a href="{{ route('pos.index') }}">Open POS</a> to record your first sale.@endif</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</section>

@push('scripts')
@php
  $categoryChartData = $categories->map(fn ($c) => [
    'name' => $c->name,
    'units' => (int) $c->units,
    'products' => (int) $c->products_count,
  ])->values()->all();
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (typeof window.Chart === 'undefined') return;

  const currency = @json($currency);
  const salesData = @json($salesChart);
  const flowData = @json($flow);
  const categoryData = @json($categoryChartData);

  const gridColor = '#e2e8f0';
  const tickColor = '#64748b';

  const revCanvas = document.getElementById('posRevenueChart');
  if (revCanvas) {
    new window.Chart(revCanvas, {
      type: 'bar',
      data: {
        labels: salesData.map(d => d.label),
        datasets: [{
          label: `Revenue (${currency})`,
          data: salesData.map(d => Number(d.revenue)),
          backgroundColor: 'rgba(157, 43, 189, 0.85)',
          hoverBackgroundColor: '#D82197',
          borderRadius: 6,
          maxBarThickness: 40,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (ctx) => {
                const orders = salesData[ctx.dataIndex]?.orders ?? 0;
                return `${currency}${Number(ctx.parsed.y).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${orders} orders)`;
              },
            },
          },
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: tickColor },
            title: { display: true, text: 'Date', color: tickColor, font: { size: 11, weight: '600' } },
          },
          y: {
            beginAtZero: true,
            grid: { color: gridColor },
            border: { display: false },
            ticks: {
              color: tickColor,
              callback: (v) => `${currency}${Number(v).toLocaleString('en-US')}`,
            },
            title: { display: true, text: `Revenue (${currency})`, color: tickColor, font: { size: 11, weight: '600' } },
          },
        },
      },
    });
  }

  const flowCanvas = document.getElementById('stockFlowChart');
  if (flowCanvas) {
    new window.Chart(flowCanvas, {
      type: 'bar',
      data: {
        labels: flowData.map(d => d.label),
        datasets: [
          {
            label: 'Units In',
            data: flowData.map(d => Number(d.in)),
            backgroundColor: '#16a34a',
            borderRadius: 5,
            maxBarThickness: 28,
          },
          {
            label: 'Units Out',
            data: flowData.map(d => Number(d.out)),
            backgroundColor: '#dc2626',
            borderRadius: 5,
            maxBarThickness: 28,
          },
        ],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'top', align: 'end', labels: { boxWidth: 12, usePointStyle: true } },
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: tickColor },
            title: { display: true, text: 'Date', color: tickColor, font: { size: 11, weight: '600' } },
          },
          y: {
            beginAtZero: true,
            grid: { color: gridColor },
            border: { display: false },
            ticks: { color: tickColor, precision: 0 },
            title: { display: true, text: 'Units', color: tickColor, font: { size: 11, weight: '600' } },
          },
        },
      },
    });
  }

  const catCanvas = document.getElementById('categoryUnitsChart');
  if (catCanvas && categoryData.length > 0) {
    new window.Chart(catCanvas, {
      type: 'bar',
      data: {
        labels: categoryData.map(c => c.name),
        datasets: [{
          label: 'Units on Hand',
          data: categoryData.map(c => c.units),
          backgroundColor: 'rgba(100, 161, 225, 0.88)',
          hoverBackgroundColor: '#9D2BBD',
          borderRadius: 6,
          maxBarThickness: 42,
        }],
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (ctx) => {
                const row = categoryData[ctx.dataIndex];
                return `${Number(ctx.parsed.y).toLocaleString('en-US')} units (${row.products} products)`;
              },
            },
          },
        },
        scales: {
          x: {
            grid: { display: false },
            ticks: { color: tickColor, maxRotation: 35, autoSkip: false },
            title: { display: true, text: 'Category', color: tickColor, font: { size: 11, weight: '600' } },
          },
          y: {
            beginAtZero: true,
            grid: { color: gridColor },
            border: { display: false },
            ticks: { color: tickColor, precision: 0 },
            title: { display: true, text: 'Units on Hand', color: tickColor, font: { size: 11, weight: '600' } },
          },
        },
      },
    });
  }
});
</script>
@endpush
@endsection
