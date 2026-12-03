@extends('layouts.app')
@section('title','Dashboard')
@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0">Inventory Dashboard</h4>
    <small class="text-muted">As of {{ now()->format('M d, Y h:i A') }}</small>
  </div>
  <form action="{{ route('stock.find') }}" method="GET" class="d-flex gap-2" role="search">
    <div class="input-group">
      <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
      <input name="code" class="form-control" placeholder="Scan barcode or serial number" autocomplete="off">
    </div>
    <button class="btn btn-primary text-nowrap">Find product</button>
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
    <small class="text-muted">Stock value at cost</small>
    <div class="fs-3 fw-semibold">₱{{ number_format($totals['cost_value'], 2) }}</div>
    <small class="text-muted">₱{{ number_format($totals['retail_value'], 2) }} at selling price</small>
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
              <td class="text-end"><a href="{{ route('stock.create', ['product' => $p->id, 'type' => 'in']) }}" class="btn btn-sm btn-outline-primary text-nowrap">Add stock</a></td>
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
          <p class="text-muted mb-0">No categories yet. <a href="{{ route('categories.index') }}">Add one</a> to start organizing products.</p>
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
        <a href="{{ route('stock.index') }}" class="small text-decoration-none">View all</a>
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
@endsection
