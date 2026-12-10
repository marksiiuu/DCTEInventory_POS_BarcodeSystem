@extends('layouts.app')
@section('title', $product->name)
@section('content')
<div class="page-header">
  <div>
    <h4 class="page-title d-flex flex-wrap align-items-center gap-2">
      <span>{{ $product->name }}</span>
      <span class="badge text-bg-{{ $product->status_badge }}">{{ $product->stock_status }}</span>
    </h4>
    <span class="page-subtitle">{{ $product->product_code }} · {{ $product->category->name }} · {{ $product->brand->name }}</span>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="{{ route('stock.create', ['product' => $product->id, 'type' => 'in']) }}" class="btn btn-success btn-sm"><i class="bi bi-box-arrow-in-down me-1"></i>Stock in</a>
    <a href="{{ route('stock.create', ['product' => $product->id, 'type' => 'out']) }}" class="btn btn-danger btn-sm"><i class="bi bi-box-arrow-up me-1"></i>Stock out</a>
    <a href="{{ route('stock.create', ['product' => $product->id, 'type' => 'adjustment']) }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-clipboard-check me-1"></i>Stock count</a>
    <a href="{{ route('products.edit', $product) }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
    <form method="POST" action="{{ route('products.destroy', $product) }}" class="d-inline" onsubmit="return confirm('Archive this product?');">
      @csrf @method('DELETE')
      <button type="submit" class="btn btn-outline-warning btn-sm"><i class="bi bi-archive me-1"></i>Archive</button>
    </form>
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back</a>
  </div>
</div>

<div class="card card-body mb-3">
  <div class="d-flex flex-column flex-md-row gap-3">
    <div class="border rounded-3 bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 112px; height: 112px;">
      @if($product->image_url)
        <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-100 h-100 object-fit-contain p-2">
      @else
        <i class="bi {{ $product->placeholder_icon }} fs-1 text-secondary opacity-50"></i>
      @endif
    </div>
    <div class="row flex-grow-1">
      <div class="col-md-4"><small class="text-muted">Product ID</small><div>{{ $product->product_code }}</div></div>
      <div class="col-md-4"><small class="text-muted">Category / Brand</small><div>{{ $product->category->name }} / {{ $product->brand->name }}</div></div>
      <div class="col-md-4"><small class="text-muted">Model</small><div>{{ $product->model }}</div></div>
      <div class="col-md-4 mt-3">
        <small class="text-muted">Barcodes (EAN / UPC)</small>
        <div class="d-flex flex-column gap-1 mt-1">
          @forelse($product->barcodes as $b)
            <div class="d-flex align-items-center gap-1 flex-wrap">
              <code>{{ $b->barcode }}</code>
              <span class="badge text-bg-{{ $b->type_badge }}">{{ $b->type_label }}</span>
              @if($b->is_primary)<span class="badge text-bg-dark">Primary</span>@endif
            </div>
          @empty
            @if(filled($product->barcode))
              <div class="d-flex align-items-center gap-1">
                <code>{{ $product->barcode }}</code>
                <span class="badge text-bg-{{ \App\Services\BarcodeService::badgeFor($product->primary_barcode_type) }}">{{ $product->primary_barcode_label }}</span>
              </div>
            @else
              <span class="text-muted">No barcode assigned</span>
            @endif
          @endforelse
        </div>
      </div>
      <div class="col-md-4 mt-3"><small class="text-muted">Quantity</small><div>{{ $product->quantity }}</div></div>
      <div class="col-md-4 mt-3"><small class="text-muted">Selling Price</small><div>{{ $currency }}{{ number_format($product->selling_price,2) }}</div></div>
      <div class="col-12 mt-3"><small class="text-muted">Description</small><div>{{ $product->description ?: '—' }}</div></div>
    </div>
  </div>
</div>

<ul class="nav nav-tabs">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#serials">Serial Numbers ({{ $product->serials->count() }})</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#barcodes">Barcodes ({{ $product->barcodes->count() }})</button></li>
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
  <div class="tab-pane fade" id="barcodes">
    <form method="POST" action="{{ route('products.barcodes.store', $product) }}" class="row g-2 align-items-start mb-3">
      @csrf
      <div class="col-sm-8 col-md-6">
        <div class="input-group input-group-sm">
          <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
          <input type="text" id="add-barcode-input" name="barcode" value="{{ old('barcode') }}" class="form-control @error('barcode') is-invalid @enderror" placeholder="Scan or enter EAN-13, UPC-A, EAN-8..." autocomplete="off" required>
          <span class="input-group-text"><span id="add-barcode-badge" class="badge text-bg-secondary">Auto</span></span>
          <button class="btn btn-primary">Add Barcode</button>
        </div>
        <div id="add-barcode-hint" class="form-text"></div>
        @error('barcode')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
      </div>
    </form>

    <table class="table table-sm align-middle mb-0">
      <thead><tr><th>Barcode</th><th>Format</th><th>Role</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
      @forelse($product->barcodes as $b)
        <tr>
          <td><code>{{ $b->barcode }}</code></td>
          <td><span class="badge text-bg-{{ $b->type_badge }}">{{ $b->type_label }}</span></td>
          <td>
            @if($b->is_primary)
              <span class="badge text-bg-dark">Primary</span>
            @else
              <span class="text-muted small">Secondary</span>
            @endif
          </td>
          <td class="text-end text-nowrap">
            @unless($b->is_primary)
              <form method="POST" action="{{ route('products.barcodes.primary', [$product, $b]) }}" class="d-inline">
                @csrf @method('PATCH')
                <button class="btn btn-sm btn-outline-secondary">Set Primary</button>
              </form>
            @endunless
            @if($product->barcodes->count() > 1)
              <form method="POST" action="{{ route('products.barcodes.destroy', [$product, $b]) }}" class="d-inline">
                @csrf @method('DELETE')
                <button class="btn btn-sm btn-outline-danger" title="Remove barcode"><i class="bi bi-trash"></i></button>
              </form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="4" class="text-muted">No barcodes recorded.</td></tr>
      @endforelse
      </tbody>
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
<script src="{{ asset('js/barcode-detector.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  if (location.hash === '#history' && window.bootstrap) {
    new window.bootstrap.Tab(document.querySelector('[data-bs-target="#history"]')).show();
  }
  if ((location.hash === '#barcodes' || @json($errors->has('barcode'))) && window.bootstrap) {
    new window.bootstrap.Tab(document.querySelector('[data-bs-target="#barcodes"]')).show();
  }

  const addBarcodeInput = document.getElementById('add-barcode-input');
  const addBarcodeBadge = document.getElementById('add-barcode-badge');
  const addBarcodeHint = document.getElementById('add-barcode-hint');
  if (addBarcodeInput && window.detectBarcodeInfo) {
    const syncBadge = () => {
      const info = window.detectBarcodeInfo(addBarcodeInput.value);
      addBarcodeBadge.textContent = info.label;
      addBarcodeBadge.className = `badge text-bg-${info.badgeClass}`;
      addBarcodeHint.textContent = info.hint;
    };
    addBarcodeInput.addEventListener('input', syncBadge);
    syncBadge();
  }
});
</script>
@endpush
@endsection
