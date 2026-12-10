@extends('layouts.app')
@section('title', 'Barcode Scanner')

@section('content')
<div class="page-header">
  <div>
    <h4 class="page-title">Barcode &amp; Serial Scanner</h4>
    <span class="page-subtitle">Scan a USB/Bluetooth barcode or enter a product code / serial number</span>
  </div>
  @if(auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Cashier']))
    <a href="{{ route('pos.index') }}" class="btn btn-sm btn-dcte">
      <i class="bi bi-cart3 me-1"></i> Open POS
    </a>
  @endif
</div>

<div class="card card-body mb-4">
  <form method="GET" action="{{ route('barcode.index') }}" class="row g-2 align-items-center">
    <div class="col-md-9">
      <div class="input-group input-group-lg">
        <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-primary"></i></span>
        <input
          type="text"
          name="code"
          value="{{ $code }}"
          class="form-control"
          placeholder="Scan or type barcode (e.g. 4710001000011), DCTE-0001, or serial number..."
          autofocus
          autocomplete="off"
        >
      </div>
    </div>
    <div class="col-md-3 d-grid">
      <button type="submit" class="btn btn-lg btn-dcte">
        <i class="bi bi-search me-1"></i> Look Up
      </button>
    </div>
  </form>

  <div class="mt-3 d-flex flex-wrap align-items-center gap-2">
    <span class="small text-muted">Quick test:</span>
    @foreach($recentProducts->filter(fn ($rp) => filled($rp->barcode))->take(5) as $rp)
      <a href="{{ route('barcode.index', ['code' => $rp->barcode]) }}" class="badge rounded-pill text-bg-light border text-decoration-none">
        {{ $rp->barcode }} ({{ $rp->product_code }})
      </a>
    @endforeach
  </div>
</div>

@if($code !== '' && !$product)
  <div class="alert alert-warning d-flex align-items-center gap-2">
    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
    <div>
      No product or serial number matched <strong>{{ $code }}</strong>
      @if($detectedTypeLabel)
        <span class="badge text-bg-{{ \App\Services\BarcodeService::badgeFor($detectedType) }}">{{ $detectedTypeLabel }}</span>
      @endif
      .
      @if(auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Inventory Staff']))
        Try another barcode or <a href="{{ route('products.create', ['barcode' => $code]) }}" class="alert-link">register a new product</a>.
      @else
        Try another barcode.
      @endif
    </div>
  </div>
@endif

@if($product)
  @php $canManageInventory = auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Inventory Staff']); @endphp
  <div class="row g-4">
    <div class="{{ $canManageInventory ? 'col-lg-7' : 'col-12' }}">
      <div class="card card-body h-100">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
          <div class="d-flex align-items-center gap-3">
            <div class="border rounded-3 bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 64px; height: 64px;">
              @if($product->image_url)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-100 h-100 object-fit-contain p-1">
              @else
                <i class="bi {{ $product->placeholder_icon }} fs-3 text-secondary opacity-50"></i>
              @endif
            </div>
            <div>
              <span class="badge bg-{{ $product->status_badge }} mb-1">{{ $product->stock_status }}</span>
              <h5 class="fw-bold mb-1">{{ $product->name }}</h5>
              <div class="text-muted small">{{ $product->product_code }} · {{ $product->category?->name }} · {{ $product->brand?->name }} ({{ $product->model }})</div>
            </div>
          </div>
          @if($canManageInventory)
            <a href="{{ route('products.show', $product) }}" class="btn btn-sm btn-outline-secondary flex-shrink-0">
              Full Details <i class="bi bi-arrow-right ms-1"></i>
            </a>
          @endif
        </div>

        @if($code !== '' && $detectedTypeLabel)
          <div class="alert alert-light border py-2 px-3 small mb-3 d-flex flex-wrap align-items-center gap-2">
            <span>Scanned code: <code class="fw-semibold">{{ $code }}</code></span>
            <span class="badge text-bg-{{ \App\Services\BarcodeService::badgeFor($detectedType) }}">{{ $detectedTypeLabel }}</span>
            @if($matchedBarcode && $matchedBarcode->barcode !== $product->barcode)
              <span class="text-muted">· Matched secondary barcode</span>
            @endif
          </div>
        @endif

        @if($matchedSerial)
          <div class="alert alert-info py-2 px-3 small mb-3">
            <i class="bi bi-cpu me-1"></i> Matched Serial: <strong>{{ $matchedSerial->serial_number }}</strong>
            (Status: <span class="text-uppercase fw-semibold">{{ $matchedSerial->status }}</span>)
          </div>
        @endif

        <div class="row g-3 text-center mb-3">
          <div class="col-4">
            <div class="p-3 rounded-3 bg-light">
              <div class="small text-muted">Barcodes</div>
              <div class="d-flex flex-column align-items-center gap-1 mt-1">
                @forelse($product->barcodes as $b)
                  <div class="small">
                    <span class="fw-bold font-monospace">{{ $b->barcode }}</span>
                    <span class="badge text-bg-{{ $b->type_badge }}">{{ $b->type_label }}</span>
                  </div>
                @empty
                  @if(filled($product->barcode))
                    <div class="fw-bold font-monospace">{{ $product->barcode }}</div>
                  @else
                    <div class="text-muted">—</div>
                  @endif
                @endforelse
              </div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-3 rounded-3 bg-light">
              <div class="small text-muted">Selling Price</div>
              <div class="fw-bold fs-5 text-dark">{{ $currency }}{{ number_format($product->selling_price, 2) }}</div>
            </div>
          </div>
          <div class="col-4">
            <div class="p-3 rounded-3 bg-light">
              <div class="small text-muted">On Hand</div>
              <div class="fw-bold fs-5">{{ number_format($product->quantity) }}</div>
            </div>
          </div>
        </div>

        <h6 class="fw-semibold mt-2 mb-2">Recent Stock Movements</h6>
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Ref</th>
                <th>Type</th>
                <th>Qty</th>
                <th>After</th>
                <th>Reason</th>
                <th>When</th>
              </tr>
            </thead>
            <tbody>
              @forelse($product->movements->take(5) as $m)
                <tr>
                  <td class="font-monospace small">{{ $m->reference }}</td>
                  <td><span class="badge bg-{{ $m->type === 'in' ? 'success' : ($m->type === 'out' ? 'danger' : 'secondary') }}">{{ strtoupper($m->type) }}</span></td>
                  <td>{{ $m->quantity }}</td>
                  <td>{{ $m->balance_after }}</td>
                  <td class="small text-muted">{{ $m->reason }}</td>
                  <td class="small text-muted">{{ $m->created_at->diffForHumans() }}</td>
                </tr>
              @empty
                <tr><td colspan="6" class="text-center text-muted py-3">No movements recorded yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    @if($canManageInventory)
    <div class="col-lg-5">
      <div class="card card-body">
        <h6 class="fw-bold mb-3"><i class="bi bi-lightning-charge me-1 text-warning"></i>Quick Stock Adjustment</h6>
        <form method="POST" action="{{ route('barcode.quick-stock') }}" class="vstack gap-3">
          @csrf
          <input type="hidden" name="product_id" value="{{ $product->id }}">

          <div>
            <label class="form-label small fw-semibold">Action Type</label>
            <select name="type" class="form-select">
              <option value="in">Stock In (+ Add units)</option>
              <option value="out">Stock Out (- Remove units)</option>
            </select>
          </div>

          <div>
            <label class="form-label small fw-semibold">Quantity</label>
            <input type="number" name="quantity" value="1" min="1" max="10000" class="form-control" required>
          </div>

          <div>
            <label class="form-label small fw-semibold">Reason / Note (optional)</label>
            <input type="text" name="reason" class="form-control" placeholder="e.g. Delivery restock, damaged unit...">
          </div>

          <button type="submit" class="btn btn-dcte">
            <i class="bi bi-check2-circle me-1"></i> Apply Stock Update
          </button>
        </form>
      </div>
    </div>
    @endif
  </div>
@endif
@endsection
