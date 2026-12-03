@extends('layouts.app')
@section('title','Stock Management')
@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h4 class="mb-0">Stock Management</h4>
  <div class="d-flex flex-wrap gap-2">
    <a href="{{ route('stock.create', ['type' => 'in']) }}" class="btn btn-success"><i class="bi bi-box-arrow-in-down"></i> Stock in</a>
    <a href="{{ route('stock.create', ['type' => 'out']) }}" class="btn btn-danger"><i class="bi bi-box-arrow-up"></i> Stock out</a>
    <a href="{{ route('stock.create', ['type' => 'adjustment']) }}" class="btn btn-outline-dark"><i class="bi bi-clipboard-check"></i> Stock count</a>
  </div>
</div>

<form action="{{ route('stock.find') }}" method="GET" class="card card-body mb-3">
  <label class="form-label mb-1">Scan to add stock</label>
  <div class="input-group">
    <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
    <input name="code" class="form-control" placeholder="Scan a barcode, or type a product ID or serial number, then press Enter" autocomplete="off" autofocus>
    <button class="btn btn-primary">Find product</button>
  </div>
</form>

<form method="GET" class="card card-body mb-3">
  <div class="row g-2">
    <div class="col-md-4"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search product, code, barcode, serial or reference"></div>
    <div class="col-md-2">
      <select name="type" class="form-select"><option value="">All types</option>
        @foreach(\App\Models\StockMovement::TYPE_LABELS as $value => $label)
          <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
        @endforeach
      </select></div>
    <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" aria-label="From date"></div>
    <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" aria-label="To date"></div>
    <div class="col-md-2 d-grid d-md-flex gap-2">
      <button class="btn btn-dark flex-fill">Filter</button>
      <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary">Reset</a>
    </div>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr><th>Date</th><th>Reference</th><th>Product</th><th>Type</th><th class="text-end">Change</th><th class="text-end">Before → after</th><th>Reason</th><th>Employee</th></tr>
      </thead>
      <tbody>
      @forelse($movements as $m)
        <tr>
          <td class="text-nowrap">{{ $m->created_at->format('M d, Y h:i A') }}</td>
          <td><code>{{ $m->reference }}</code></td>
          <td>@include('stock._product-link', ['product' => $m->product])<div class="small text-muted">{{ $m->product->product_code }}</div></td>
          <td><span class="badge text-bg-{{ $m->type_badge }}">{{ $m->type_label }}</span></td>
          <td class="text-end fw-semibold {{ $m->delta_class }}">{{ $m->delta_label }}</td>
          <td class="text-end text-nowrap">{{ $m->balance_before ?? '—' }} → {{ $m->balance_after }}</td>
          <td>{{ $m->reason ?: '—' }}</td>
          <td>{{ $m->user?->name ?? 'System' }}</td>
        </tr>
      @empty
        <tr><td colspan="8" class="text-center text-muted py-4">No stock movements match. Try clearing the filters.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white">{{ $movements->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
