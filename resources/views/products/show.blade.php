@extends('layouts.app')
@section('content')
<div class="d-flex justify-content-between mb-3">
  <h4>{{ $product->name }} <span class="badge text-bg-{{ $product->status_badge }}">{{ $product->stock_status }}</span></h4>
  <div class="d-flex flex-wrap gap-2">
    <a href="{{ route('stock.create', ['product' => $product->id, 'type' => 'in']) }}" class="btn btn-success btn-sm">Stock in</a>
    <a href="{{ route('stock.create', ['product' => $product->id, 'type' => 'out']) }}" class="btn btn-danger btn-sm">Stock out</a>
    <a href="{{ route('stock.create', ['product' => $product->id, 'type' => 'adjustment']) }}" class="btn btn-outline-dark btn-sm">Stock count</a>
    <a href="{{ route('products.index') }}" class="btn btn-light btn-sm">← Back</a>
  </div>
</div>

<div class="card card-body mb-3">
  <div class="row">
    <div class="col-md-4"><small class="text-muted">Product ID</small><div>{{ $product->product_code }}</div></div>
    <div class="col-md-4"><small class="text-muted">Category / Brand</small><div>{{ $product->category->name }} / {{ $product->brand->name }}</div></div>
    <div class="col-md-4"><small class="text-muted">Model</small><div>{{ $product->model }}</div></div>
    <div class="col-md-4 mt-3"><small class="text-muted">UPC / Barcode</small><div><code>{{ $product->barcode }}</code></div></div>
    <div class="col-md-4 mt-3"><small class="text-muted">Quantity</small><div>{{ $product->quantity }}</div></div>
    <div class="col-md-4 mt-3"><small class="text-muted">Price (buy / sell)</small><div>₱{{ number_format($product->purchase_price,2) }} / ₱{{ number_format($product->selling_price,2) }}</div></div>
    <div class="col-12 mt-3"><small class="text-muted">Description</small><div>{{ $product->description ?: '—' }}</div></div>
  </div>
</div>

<ul class="nav nav-tabs">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#serials">Serial Numbers ({{ $product->serials->count() }})</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#history">Stock History</button></li>
</ul>
<div class="tab-content card card-body border-top-0 rounded-top-0">
  <div class="tab-pane fade show active" id="serials">
    <form method="POST" action="{{ route('products.serials.store', $product) }}" class="row g-2 align-items-start mb-3">
      @csrf
      <div class="col-sm-8 col-md-6">
        <div class="input-group input-group-sm">
          <span class="input-group-text"><i class="bi bi-upc"></i></span>
          <input type="text" name="serial_number" value="{{ old('serial_number') }}" class="form-control @error('serial_number') is-invalid @enderror" placeholder="Add serial number..." autocomplete="off" required>
          <button class="btn btn-primary">Add Serial</button>
        </div>
        @error('serial_number')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
      </div>
    </form>

    <table class="table table-sm mb-0"><thead><tr><th>Serial Number</th><th>Status</th><th>Registered</th></tr></thead>
    @forelse($product->serials as $s)
      <tr><td><code>{{ $s->serial_number }}</code></td><td>{{ ucfirst(str_replace('_',' ',$s->status)) }}</td><td>{{ $s->created_at->format('M d, Y') }}</td></tr>
    @empty<tr><td colspan="3" class="text-muted">No serial numbers recorded.</td></tr>@endforelse
    </table>
  </div>
  <div class="tab-pane fade" id="history">
    <table class="table table-sm mb-0"><thead><tr><th>Date</th><th>Reference</th><th>Type</th><th class="text-end">Change</th><th class="text-end">Before → after</th><th>Reason</th><th>Employee</th></tr></thead>
    @forelse($product->movements as $m)
      <tr><td>{{ $m->created_at->format('M d, Y h:i A') }}</td><td><code>{{ $m->reference }}</code></td>
          <td><span class="badge text-bg-{{ $m->type_badge }}">{{ $m->type_label }}</span></td>
          <td class="text-end fw-semibold {{ $m->delta_class }}">{{ $m->delta_label }}</td>
          <td class="text-end text-nowrap">{{ $m->balance_before ?? '—' }} → {{ $m->balance_after }}</td>
          <td>{{ $m->reason ?: '—' }}</td><td>{{ $m->user?->name ?? 'System' }}</td></tr>
    @empty<tr><td colspan="7" class="text-muted">No movements yet.</td></tr>@endforelse
    </table>
  </div>
</div>

@push('scripts')
<script>
  if (location.hash === '#history') new bootstrap.Tab(document.querySelector('[data-bs-target="#history"]')).show();
</script>
@endpush
@endsection
