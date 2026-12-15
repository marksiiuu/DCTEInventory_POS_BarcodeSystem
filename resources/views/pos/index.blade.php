@extends('layouts.app')
@section('title', 'Point of Sale (POS)')

@push('styles')
<style>
  .pos-card-media {
    height: 112px;
    background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
    border-bottom: 1px solid rgba(15, 23, 42, 0.06);
  }
  .pos-product-card.is-in-cart .card {
    border: 2px solid #9D2BBD !important;
    box-shadow: 0 0 0 3px rgba(157, 43, 189, 0.14);
    background-color: #fdf7ff;
  }
  .pos-product-card.pos-scan-flash .card {
    animation: posPulse .65s ease;
  }
  @keyframes posPulse {
    0% { box-shadow: 0 0 0 0 rgba(216, 33, 151, 0.55); }
    100% { box-shadow: 0 0 0 10px rgba(216, 33, 151, 0); }
  }
  .pos-card-title {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    font-size: 1rem;
    line-height: 1.3;
    min-height: 2.6em;
  }
  .pos-cart-title {
    font-size: .95rem;
  }
  .pos-meta {
    font-size: .84rem;
  }
  .pos-badge-sm {
    font-size: .72rem;
  }
  .pos-cart-scroll {
    max-height: 340px;
    overflow-y: auto;
  }
  .cart-price-group {
    width: 132px;
  }
</style>
@endpush

@section('content')
@php $currency = $settings['currency_symbol'] ?? '₱'; $taxRate = (float) ($settings['tax_rate'] ?? 0); @endphp

<div class="page-header">
  <div>
    <h4 class="page-title">Point of Sale (POS)</h4>
    <span class="page-subtitle">Scan barcodes or click products to add to the current transaction</span>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    @include('components.usb-scanner-badge')
    <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-receipt me-1"></i> Sales History
    </a>
  </div>
</div>

<div class="row g-4">
  <!-- Left: Catalog & Barcode Search -->
  <div class="col-lg-7">
    <div class="card card-body mb-3">
      <div class="row g-2 align-items-center">
        <div class="col-sm-6">
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
            <input id="posSearch" type="text" class="form-control" placeholder="Filter products by name, code, or brand...">
          </div>
        </div>
        <div class="col-sm-6">
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-primary"></i></span>
            <input id="posBarcode" type="text" class="form-control" placeholder="Scan barcode & Enter" autofocus autocomplete="off">
            <button type="button" id="openCamBtn" class="btn btn-outline-secondary" title="Scan with Camera">
              <i class="bi bi-camera"></i>
            </button>
          </div>
        </div>
      </div>

      <!-- Scope Tabs + In Stock Toggle -->
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
        <div class="d-flex flex-wrap gap-1" id="posScopeTabs">
          <button type="button" class="btn btn-sm {{ $scope === 'all' ? 'btn-dcte' : 'btn-outline-secondary' }} scope-tab" data-scope="all">All Items</button>
          <button type="button" class="btn btn-sm {{ $scope === 'brand_new' ? 'btn-dcte' : 'btn-outline-secondary' }} scope-tab" data-scope="brand_new">Brand New</button>
          <button type="button" class="btn btn-sm {{ $scope === 'pre_owned' ? 'btn-dcte' : 'btn-outline-secondary' }} scope-tab" data-scope="pre_owned">Pre-Owned</button>
          <button type="button" class="btn btn-sm {{ $scope === 'bundles' ? 'btn-dcte' : 'btn-outline-secondary' }} scope-tab" data-scope="bundles">PC Bundles</button>
        </div>
        <div class="pos-in-stock-wrap">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="inStockOnly" autocomplete="off" @checked($inStockOnly)>
            <label class="form-check-label small fw-medium text-nowrap" for="inStockOnly">In Stock Only</label>
          </div>
        </div>
      </div>

      <!-- Category Filter Tabs -->
      <div class="mt-2 pt-2 border-top {{ $scope === 'bundles' ? 'd-none' : '' }}" id="posCategoryRow">
        <div class="pos-cat-tabs" id="categoryTabs">
          <button type="button" class="btn btn-sm btn-dark cat-tab active" data-cat="all">All Categories</button>
          @foreach($categories as $cat)
            <button type="button" class="btn btn-sm btn-outline-secondary cat-tab" data-cat="{{ $cat->id }}">{{ $cat->name }}</button>
          @endforeach
        </div>
      </div>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3" id="posProductGrid">
      @foreach($bundles as $b)
        <div class="col pos-product-card"
             data-kind="bundle"
             data-item-id="{{ $b['id'] }}">
          <div class="card h-100 overflow-hidden {{ $b['quantity'] <= 0 ? 'opacity-50' : '' }}">
            <div class="pos-card-media position-relative d-flex align-items-center justify-content-center">
              @if($b['image_url'])
                <img src="{{ $b['image_url'] }}" alt="{{ $b['name'] }}" loading="lazy" class="w-100 h-100 object-fit-contain p-2">
              @else
                <i class="bi bi-pc-display fs-1 text-secondary opacity-50"></i>
              @endif
              <span class="badge bg-white text-dark border font-monospace shadow-sm position-absolute top-0 start-0 m-2">{{ $b['product_code'] }}</span>
              <span class="badge bg-{{ $b['status_badge'] }} shadow-sm position-absolute top-0 end-0 m-2">{{ $b['quantity'] }} left</span>
              <div class="position-absolute bottom-0 start-0 m-2 d-flex flex-wrap gap-1">
                <span class="badge text-bg-primary shadow-sm">PC BUNDLE</span>
                @if($b['is_pre_owned'])
                  <span class="badge bg-warning text-dark shadow-sm">PRE-OWNED</span>
                @endif
                <span class="badge text-bg-success shadow-sm d-none pos-in-cart-badge">
                  <i class="bi bi-check-circle-fill me-1"></i>In cart: <span class="pos-in-cart-qty">0</span>
                </span>
              </div>
            </div>
            <div class="card-body d-flex flex-column justify-content-between p-3">
              <div>
                <h6 class="fw-bold mb-1 pos-card-title" title="{{ $b['name'] }}">{{ $b['name'] }}</h6>
                <div class="text-muted text-truncate pos-meta" title="{{ $b['components_summary'] }}">{{ $b['components_count'] }} parts: {{ $b['components_summary'] }}</div>
              </div>
              <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold text-dark">{{ $currency }}{{ number_format($b['selling_price'], 2) }}</span>
                <button
                  type="button"
                  class="btn btn-sm btn-dcte add-to-cart-btn"
                  data-kind="bundle"
                  data-id="{{ $b['id'] }}"
                  data-code="{{ $b['product_code'] }}"
                  data-name="{{ $b['name'] }}"
                  data-image="{{ $b['image_url'] ?? '' }}"
                  data-icon="bi-pc-display"
                  data-price="{{ (float) $b['selling_price'] }}"
                  data-stock="{{ (int) $b['quantity'] }}"
                  data-pre-owned="{{ $b['is_pre_owned'] ? '1' : '0' }}"
                  data-warranty-days="{{ (int) ($b['warranty_days'] ?? 0) }}"
                  data-components="{{ $b['components_summary'] }}"
                  {{ $b['quantity'] <= 0 ? 'disabled' : '' }}
                >
                  <i class="bi bi-plus-lg"></i> Add
                </button>
              </div>
            </div>
          </div>
        </div>
      @endforeach

      @foreach($products as $p)
        <div class="col pos-product-card"
             data-kind="product"
             data-item-id="{{ $p->id }}"
             data-product-id="{{ $p->id }}"
             data-cat="{{ $p->category_id }}"
             data-search="{{ strtolower($p->name . ' ' . $p->product_code . ' ' . $p->barcode . ' ' . $p->barcodes->pluck('barcode')->implode(' ') . ' ' . ($p->brand?->name ?? '')) }}">
          <div class="card h-100 overflow-hidden {{ $p->quantity <= 0 ? 'opacity-50' : '' }}">
            <div class="pos-card-media position-relative d-flex align-items-center justify-content-center">
              @if($p->image_url)
                <img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy" class="w-100 h-100 object-fit-contain p-2">
              @else
                <i class="bi {{ $p->placeholder_icon }} fs-1 text-secondary opacity-50"></i>
              @endif
              <span class="badge bg-white text-dark border font-monospace shadow-sm position-absolute top-0 start-0 m-2">{{ $p->product_code }}</span>
              <span class="badge bg-{{ $p->status_badge }} shadow-sm position-absolute top-0 end-0 m-2">{{ $p->quantity }} left</span>
              <div class="position-absolute bottom-0 start-0 m-2 d-flex flex-wrap gap-1">
                @if($p->is_pre_owned)
                  <span class="badge bg-warning text-dark shadow-sm">PRE-OWNED</span>
                @endif
                <span class="badge text-bg-success shadow-sm d-none pos-in-cart-badge">
                  <i class="bi bi-check-circle-fill me-1"></i>In cart: <span class="pos-in-cart-qty">0</span>
                </span>
              </div>
            </div>
            <div class="card-body d-flex flex-column justify-content-between p-3">
              <div>
                <h6 class="fw-bold mb-1 pos-card-title" title="{{ $p->name }}">{{ $p->name }}</h6>
                <div class="text-muted text-truncate pos-meta">{{ $p->brand?->name }} · {{ $p->category?->name }}</div>
              </div>
              <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold text-dark">{{ $currency }}{{ number_format($p->selling_price, 2) }}</span>
                <button
                  type="button"
                  class="btn btn-sm btn-dcte add-to-cart-btn"
                  data-kind="product"
                  data-id="{{ $p->id }}"
                  data-code="{{ $p->product_code }}"
                  data-name="{{ $p->name }}"
                  data-barcode="{{ $p->barcode }}"
                  data-image="{{ $p->image_url ?? '' }}"
                  data-icon="{{ $p->placeholder_icon }}"
                  data-price="{{ (float) $p->selling_price }}"
                  data-stock="{{ (int) $p->quantity }}"
                  data-pre-owned="{{ $p->is_pre_owned ? '1' : '0' }}"
                  data-warranty-days="{{ (int) ($p->warranty_days ?? 0) }}"
                  {{ $p->quantity <= 0 ? 'disabled' : '' }}
                >
                  <i class="bi bi-plus-lg"></i> Add
                </button>
              </div>
            </div>
          </div>
        </div>
      @endforeach
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3" id="posCatalogFooter">
      <small class="text-muted" id="posGridStatus">Showing {{ $products->count() + $bundles->count() }} of {{ $products->total() + $bundles->count() }} items</small>
      <button type="button" id="posLoadMoreBtn" class="btn btn-sm btn-outline-primary {{ $products->hasMorePages() ? '' : 'd-none' }}">
        <i class="bi bi-arrow-down-circle me-1"></i>Load More Products
      </button>
    </div>
  </div>

  <!-- Right: Cart & Checkout -->
  <div class="col-lg-5">
    <div class="card card-body sticky-top" style="top: 74px;">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-cart3 me-1"></i> Current Order</h6>
        <button type="button" id="clearCartBtn" class="btn btn-sm btn-link text-danger text-decoration-none p-0">Clear all</button>
      </div>

      <div id="posAlert" class="alert alert-danger py-2 px-3 small d-none"></div>

      <div id="cartItems" class="vstack gap-2 mb-2 pos-cart-scroll">
        <div class="text-center text-muted py-4 small" id="emptyCartMsg">
          No items in cart yet. Scan a barcode or click <strong>Add</strong>.
        </div>
      </div>

      <hr class="my-2">

      <div class="row g-2 mb-2">
        <div class="col-7">
          <label class="form-label small fw-semibold mb-1">Customer Name</label>
          <input id="customerName" type="text" class="form-control form-control-sm" placeholder="Walk-in Customer">
        </div>
        <div class="col-5">
          <label class="form-label small fw-semibold mb-1">Payment</label>
          <select id="paymentMethod" class="form-select form-select-sm">
            <option value="cash">Cash</option>
            <option value="gcash">GCash</option>
            <option value="card">Card</option>
            <option value="bank_transfer">Bank Transfer</option>
          </select>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label small fw-semibold mb-1">Amount Paid ({{ $currency }})</label>
        <input id="amountPaidInput" type="number" min="0" step="0.01" value="0" class="form-control form-control-sm">
      </div>

      <!-- Quick Cash Tender Buttons -->
      <div class="d-flex flex-wrap gap-1 mb-3">
        <button type="button" class="btn btn-sm btn-outline-primary quick-cash" data-mode="exact">Exact</button>
        <button type="button" class="btn btn-sm btn-outline-secondary quick-cash" data-amt="100">{{ $currency }}100</button>
        <button type="button" class="btn btn-sm btn-outline-secondary quick-cash" data-amt="500">{{ $currency }}500</button>
        <button type="button" class="btn btn-sm btn-outline-secondary quick-cash" data-amt="1000">{{ $currency }}1,000</button>
        <button type="button" class="btn btn-sm btn-outline-secondary quick-cash" data-amt="5000">{{ $currency }}5,000</button>
      </div>

      <div class="bg-light rounded-3 p-3 mb-3 small">
        <div class="d-flex justify-content-between mb-1">
          <span class="text-muted">Subtotal</span>
          <span id="summarySubtotal" class="fw-semibold">{{ $currency }}0.00</span>
        </div>
        <div class="d-flex justify-content-between mb-1">
          <span class="text-muted">Tax ({{ $taxRate }}%)</span>
          <span id="summaryTax">{{ $currency }}0.00</span>
        </div>
        <div class="d-flex justify-content-between border-top pt-2 mt-1 fs-6 fw-bold">
          <span>Total Due</span>
          <span id="summaryTotal">{{ $currency }}0.00</span>
        </div>
        <div class="d-flex justify-content-between mt-1">
          <span class="text-muted">Change</span>
          <span id="summaryChange" class="fw-bold text-success">{{ $currency }}0.00</span>
        </div>
      </div>

      <button
        type="button"
        id="checkoutBtn"
        class="btn btn-lg w-100 btn-dcte"
        disabled
      >
        <i class="bi bi-check2-circle me-1"></i> Complete Sale
      </button>
    </div>
  </div>
</div>

<!-- Camera Barcode Scanner Modal -->
<div class="modal fade" id="camScannerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title fw-bold"><i class="bi bi-camera me-1"></i> Camera Barcode Scanner</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="camReader" style="width: 100%;"></div>
        <div class="small text-muted mt-2 text-center">Point your camera at a product barcode.</div>
      </div>
    </div>
  </div>
</div>

<!-- Review & Confirm Sale Modal -->
<div class="modal fade" id="checkoutConfirmModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>Review &amp; Confirm Sale</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-2 small mb-3 bg-light rounded-3 p-3">
          <div class="col-6">
            <span class="text-muted">Customer:</span>
            <strong id="reviewCustomer">Walk-in Customer</strong>
          </div>
          <div class="col-6 text-end">
            <span class="text-muted">Payment:</span>
            <strong id="reviewPayment" class="text-uppercase">CASH</strong>
          </div>
        </div>

        <h6 class="small fw-bold text-uppercase text-muted mb-2">Items in Order</h6>
        <div id="reviewItemsList" class="vstack gap-2 mb-3"></div>

        <div class="mb-3">
          <label for="checkoutNotes" class="form-label small fw-semibold">Order Notes <span class="text-muted">(optional)</span></label>
          <input id="checkoutNotes" type="text" maxlength="255" class="form-control form-control-sm" placeholder="e.g. Warranty reminder, special instruction...">
        </div>

        <div class="border rounded-3 p-3 bg-light small">
          <div class="d-flex justify-content-between mb-1"><span class="text-muted">Subtotal</span><span id="reviewSubtotal" class="fw-semibold"></span></div>
          <div class="d-flex justify-content-between mb-1"><span class="text-muted">Tax ({{ $taxRate }}%)</span><span id="reviewTax"></span></div>
          <div class="d-flex justify-content-between border-top pt-2 mt-1 fs-6 fw-bold"><span>Total Due</span><span id="reviewTotal"></span></div>
          <div class="d-flex justify-content-between mt-1"><span class="text-muted">Amount Paid</span><span id="reviewPaid" class="fw-semibold"></span></div>
          <div class="d-flex justify-content-between"><span class="text-muted">Change</span><span id="reviewChange" class="fw-bold text-success"></span></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Back / Edit Order</button>
        <button type="button" id="confirmCheckoutBtn" class="btn btn-dcte px-4">
          <i class="bi bi-check2-circle me-1"></i> Confirm &amp; Complete Sale
        </button>
      </div>
    </div>
  </div>
</div>

@can('override price')
<div class="modal fade" id="overridePriceModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header">
        <h5 class="modal-title fw-bold"><i class="bi bi-sliders me-2"></i>Override Unit Price</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="overridePriceForm">
        <div class="modal-body">
          <div id="overrideModalAlert" class="alert alert-danger py-2 small d-none"></div>
          <div class="border rounded-3 p-2 bg-light mb-3 small">
            <div class="fw-semibold" id="overrideItemName"></div>
            <div class="text-muted">
              Original price: <span id="overrideOriginalPrice" class="fw-semibold text-dark"></span>
              · Current price: <span id="overrideCurrentPrice" class="fw-semibold text-dark"></span>
            </div>
          </div>
          <div class="mb-3">
            <label for="overrideNewPrice" class="form-label fw-semibold">New Unit Price ({{ $currency }}) *</label>
            <input type="number" step="0.01" min="0.01" class="form-control" id="overrideNewPrice" required placeholder="Enter new unit price">
          </div>
          <div class="mb-0">
            <label for="overrideReason" class="form-label fw-semibold">Reason *</label>
            <textarea class="form-control" id="overrideReason" rows="2" minlength="5" maxlength="255" required placeholder="Explain why the unit price is being overridden (5-255 characters)"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="saveOverrideBtn" class="btn btn-dcte px-4">Apply Override</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endcan
@endsection

@push('scripts')
<script src="{{ asset('js/usb-scanner.js') }}"></script>
@vite('resources/js/pos-scanner.js')
<script>
document.addEventListener('DOMContentLoaded', () => {
  const currency = @json($currency);
  const taxRate = {{ $taxRate }};
  const productsApiUrl = @json(route('pos.products'));
  const canOverridePrice = @json(auth()->user()?->can('override price') ?? false);
  const overridePriceUrl = @json(route('pos.override-price'));
  const overrideModalEl = document.getElementById('overridePriceModal');
  const overrideModal = overrideModalEl ? new bootstrap.Modal(overrideModalEl) : null;
  let activeOverrideIdx = null;
  const cart = [];
  let amountPaidManuallyEdited = false;

  let activeCat = 'all';
  let activeScope = @json($scope);
  let currentPage = {{ $products->currentPage() }};
  let hasMorePages = @json($products->hasMorePages());
  let totalProducts = {{ $products->total() }};
  let searchTimer = null;

  const fmt = (n) => currency + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const computeWarrantyEnd = (days) => {
    const n = Number(days);
    if (!Number.isInteger(n) || n < 1) return '';
    const d = new Date();
    d.setDate(d.getDate() + n);
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  };

  function syncProductCardsWithCart() {
    const qtyByKey = new Map(cart.map(item => [`${item.kind}:${item.id}`, Number(item.quantity)]));
    document.querySelectorAll('.pos-product-card').forEach(card => {
      const kind = card.dataset.kind || 'product';
      const id = Number(card.dataset.itemId || card.dataset.productId);
      const qty = qtyByKey.get(`${kind}:${id}`) || 0;
      const inCart = qty > 0;
      card.classList.toggle('is-in-cart', inCart);

      const badge = card.querySelector('.pos-in-cart-badge');
      const qtySpan = card.querySelector('.pos-in-cart-qty');
      if (badge && qtySpan) {
        badge.classList.toggle('d-none', !inCart);
        qtySpan.textContent = String(qty);
      }

      const btn = card.querySelector('.add-to-cart-btn');
      if (btn) {
        btn.innerHTML = inCart
          ? `<i class="bi bi-check-circle-fill me-1"></i>Added (${qty})`
          : '<i class="bi bi-plus-lg"></i> Add';
      }
    });
  }

  function showError(msg) {
    const el = document.getElementById('posAlert');
    el.textContent = msg;
    el.classList.remove('d-none');
  }
  function clearError() {
    document.getElementById('posAlert').classList.add('d-none');
  }

  function addProduct(p) {
    clearError();
    if (p.stock <= 0) return showError(`${p.name} is out of stock.`);

    const kind = p.kind || 'product';
    const existing = cart.find(i => i.kind === kind && i.id === p.id);
    if (existing) {
      if (existing.quantity + 1 > p.stock) return showError(`Only ${p.stock} unit(s) available for ${p.name}.`);
      existing.quantity += 1;
    } else {
      cart.push({
        ...p,
        kind,
        original_price: Number(p.original_price ?? p.price),
        price: Number(p.price),
        quantity: 1,
        override_unit_price: null,
        override_reason: null,
        warranty_days: Number.isInteger(Number(p.warranty_days)) && Number(p.warranty_days) >= 1
          ? String(Number(p.warranty_days))
          : '',
      });
    }
    renderCart();
  }

  function itemPricing(item) {
    const originalUnit = Number(item.original_price ?? item.price);
    const hasOverride = item.override_unit_price !== null && item.override_unit_price !== undefined && item.override_unit_price !== '';
    const effectiveUnit = hasOverride ? Number(item.override_unit_price) : originalUnit;
    const original = Math.round(originalUnit * Number(item.quantity) * 100) / 100;
    const finalPrice = Math.round(effectiveUnit * Number(item.quantity) * 100) / 100;
    return { originalUnit, effectiveUnit, hasOverride, original, finalPrice };
  }

  function renderCart() {
    const container = document.getElementById('cartItems');
    container.innerHTML = '';

    if (cart.length === 0) {
      container.innerHTML = '<div class="text-center text-muted py-4 small" id="emptyCartMsg">No items in cart yet. Scan a barcode or click <strong>Add</strong>.</div>';
      document.getElementById('checkoutBtn').disabled = true;
      syncProductCardsWithCart();
      updateTotals();
      return;
    }

    document.getElementById('checkoutBtn').disabled = false;

    cart.forEach((item, idx) => {
      const row = document.createElement('div');
      row.className = 'border rounded-3 p-2 bg-white cart-item-row';
      const thumb = item.image
        ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" loading="lazy" class="w-100 h-100 object-fit-contain p-1">`
        : `<i class="bi ${esc(item.icon || (item.kind === 'bundle' ? 'bi-pc-display' : 'bi-box-seam'))} fs-5 text-secondary"></i>`;

      const badges = [
        item.kind === 'bundle' ? '<span class="badge text-bg-primary me-1 pos-badge-sm">BUNDLE</span>' : '',
        item.is_pre_owned ? '<span class="badge bg-warning text-dark me-1 pos-badge-sm">PRE-OWNED</span>' : '',
      ].join('');
      const componentsLine = item.kind === 'bundle' && item.components
        ? `<div class="text-muted text-truncate pos-meta" title="${esc(item.components)}">${esc(item.components)}</div>`
        : '';
      const p = itemPricing(item);
      const endPreview = computeWarrantyEnd(item.warranty_days);
      const overrideSummary = p.hasOverride
        ? `<div class="mt-1 px-2 py-1 rounded-2 bg-warning-subtle border border-warning-subtle small">
             <div class="d-flex justify-content-between align-items-center gap-2">
               <span class="fw-semibold text-dark">Override: ${fmt(p.effectiveUnit)} each</span>
               ${canOverridePrice ? `<button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none clear-override-btn" data-idx="${idx}">Clear</button>` : ''}
             </div>
             <div class="text-muted text-break">Reason: ${esc(item.override_reason)}</div>
           </div>`
        : '';
      const overrideActionBtn = canOverridePrice
        ? `<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 override-price-btn" data-idx="${idx}">
             <i class="bi bi-sliders me-1"></i>${p.hasOverride ? 'Edit override' : 'Override price'}
           </button>`
        : '';
      const originalDisplay = p.hasOverride
        ? `<s class="text-muted item-original-el">${fmt(p.original)}</s>`
        : `<span class="fw-semibold item-original-el">${fmt(p.original)}</span>`;

      row.innerHTML = `
        <div class="d-flex justify-content-between align-items-start gap-2">
          <div class="d-flex align-items-center gap-2 min-w-0">
            <div class="border rounded-2 bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 44px; height: 44px;">
              ${thumb}
            </div>
            <div class="min-w-0">
              <div class="fw-semibold text-truncate pos-cart-title">${badges}${esc(item.name)}</div>
              <div class="text-muted pos-meta">${fmt(p.originalUnit)} each · ${item.stock} left</div>
              ${componentsLine}
            </div>
          </div>
          <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-btn" data-idx="${idx}" title="Remove item"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center mt-2 gap-2">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <div class="input-group input-group-sm" style="width: 112px;">
              <button type="button" class="btn btn-outline-secondary qty-dec" data-idx="${idx}" aria-label="Decrease quantity">-</button>
              <input type="text" class="form-control text-center" value="${item.quantity}" readonly aria-label="Quantity">
              <button type="button" class="btn btn-outline-secondary qty-inc" data-idx="${idx}" aria-label="Increase quantity">+</button>
            </div>
            ${overrideActionBtn}
          </div>
          <div class="ms-auto d-flex align-items-center justify-content-end gap-1 flex-wrap small text-end">
            <span class="text-nowrap"><span class="text-muted">Original:</span> ${originalDisplay}</span>
            <span class="text-muted">→</span>
            <span class="text-nowrap"><span class="text-muted">Final:</span> <span class="fw-bold text-primary item-final-el">${fmt(p.finalPrice)}</span></span>
          </div>
        </div>
        ${overrideSummary}

        <div class="mt-2">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label small text-muted mb-0">Warranty (days)</label>
            <span class="small text-muted item-warranty-end">${endPreview ? 'Exp: ' + esc(endPreview) : ''}</span>
          </div>
          <input
            type="number"
            min="1"
            step="1"
            class="form-control form-control-sm item-warranty-input"
            data-idx="${idx}"
            value="${esc(item.warranty_days)}"
            placeholder="Default"
          >
        </div>
      `;
      container.appendChild(row);
    });

    container.querySelectorAll('.remove-btn').forEach(b => b.onclick = () => { cart.splice(b.dataset.idx, 1); renderCart(); });
    container.querySelectorAll('.qty-dec').forEach(b => b.onclick = () => {
      const it = cart[b.dataset.idx];
      if (it.quantity > 1) {
        it.quantity--;
      } else {
        cart.splice(b.dataset.idx, 1);
      }
      renderCart();
    });
    container.querySelectorAll('.qty-inc').forEach(b => b.onclick = () => {
      const it = cart[b.dataset.idx];
      if (it.quantity + 1 <= it.stock) {
        it.quantity++;
      } else {
        showError(`Max stock (${it.stock}) reached for ${it.name}.`);
      }
      renderCart();
    });

    container.querySelectorAll('.item-warranty-input').forEach(input => {
      input.addEventListener('input', () => {
        const idx = Number(input.dataset.idx);
        cart[idx].warranty_days = input.value.trim();
        const endPreview = computeWarrantyEnd(cart[idx].warranty_days);
        const row = input.closest('.cart-item-row');
        row.querySelector('.item-warranty-end').textContent = endPreview ? 'Exp: ' + endPreview : '';
        const wNum = Number(cart[idx].warranty_days);
        input.classList.toggle('is-invalid', cart[idx].warranty_days !== '' && (!Number.isInteger(wNum) || wNum < 1));
      });
    });

    container.querySelectorAll('.override-price-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        if (!overrideModal) return;
        const idx = Number(btn.dataset.idx);
        const item = cart[idx];
        const p = itemPricing(item);
        activeOverrideIdx = idx;
        document.getElementById('overrideItemName').textContent = item.name;
        document.getElementById('overrideOriginalPrice').textContent = fmt(p.originalUnit);
        document.getElementById('overrideCurrentPrice').textContent = fmt(p.effectiveUnit);
        document.getElementById('overrideNewPrice').value = p.hasOverride ? Number(p.effectiveUnit).toFixed(2) : '';
        document.getElementById('overrideReason').value = item.override_reason || '';
        document.getElementById('overrideModalAlert').classList.add('d-none');
        overrideModal.show();
      });
    });

    container.querySelectorAll('.clear-override-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const idx = Number(btn.dataset.idx);
        cart[idx].override_unit_price = null;
        cart[idx].override_reason = null;
        renderCart();
      });
    });

    syncProductCardsWithCart();
    updateTotals();
  }

  function computeTotals() {
    const subtotal = Math.round(cart.reduce((s, i) => s + itemPricing(i).finalPrice, 0) * 100) / 100;
    const tax = Math.round(subtotal * (taxRate / 100) * 100) / 100;
    const total = Math.round((subtotal + tax) * 100) / 100;
    const paidInput = document.getElementById('amountPaidInput');
    if (!amountPaidManuallyEdited) {
      paidInput.value = total > 0 ? total.toFixed(2) : '0';
    }
    const paid = Number(paidInput.value || 0);
    const change = Math.max(0, paid - total);
    return { subtotal, tax, total, paid, change };
  }

  function updateTotals() {
    const { subtotal, tax, total, change } = computeTotals();
    document.getElementById('summarySubtotal').textContent = fmt(subtotal);
    document.getElementById('summaryTax').textContent = fmt(tax);
    document.getElementById('summaryTotal').textContent = fmt(total);
    document.getElementById('summaryChange').textContent = fmt(change);
  }

  function buildProductCard(p) {
    const isBundle = (p.kind || 'product') === 'bundle';
    const col = document.createElement('div');
    col.className = 'col pos-product-card';
    col.dataset.kind = isBundle ? 'bundle' : 'product';
    col.dataset.itemId = String(p.id);
    if (!isBundle) {
      col.dataset.productId = String(p.id);
      col.dataset.cat = String(p.category_id);
    }

    const mediaHtml = p.image_url
      ? `<img src="${esc(p.image_url)}" alt="${esc(p.name)}" loading="lazy" class="w-100 h-100 object-fit-contain p-2">`
      : `<i class="bi ${esc(p.placeholder_icon || (isBundle ? 'bi-pc-display' : 'bi-box-seam'))} fs-1 text-secondary opacity-50"></i>`;

    const subtitle = isBundle
      ? `${Number(p.components_count || 0)} parts: ${esc(p.components_summary || '')}`
      : `${esc(p.brand || '')} · ${esc(p.category || '')}`;

    col.innerHTML = `
      <div class="card h-100 overflow-hidden ${p.quantity <= 0 ? 'opacity-50' : ''}">
        <div class="pos-card-media position-relative d-flex align-items-center justify-content-center">
          ${mediaHtml}
          <span class="badge bg-white text-dark border font-monospace shadow-sm position-absolute top-0 start-0 m-2">${esc(p.product_code)}</span>
          <span class="badge bg-${esc(p.status_badge)} shadow-sm position-absolute top-0 end-0 m-2">${Number(p.quantity)} left</span>
          <div class="position-absolute bottom-0 start-0 m-2 d-flex flex-wrap gap-1">
            ${isBundle ? '<span class="badge text-bg-primary shadow-sm">PC BUNDLE</span>' : ''}
            ${p.is_pre_owned ? '<span class="badge bg-warning text-dark shadow-sm">PRE-OWNED</span>' : ''}
            <span class="badge text-bg-success shadow-sm d-none pos-in-cart-badge">
              <i class="bi bi-check-circle-fill me-1"></i>In cart: <span class="pos-in-cart-qty">0</span>
            </span>
          </div>
        </div>
        <div class="card-body d-flex flex-column justify-content-between p-3">
          <div>
            <h6 class="fw-bold mb-1 pos-card-title" title="${esc(p.name)}">${esc(p.name)}</h6>
            <div class="text-muted text-truncate pos-meta" title="${subtitle}">${subtitle}</div>
          </div>
          <div class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-bold text-dark">${fmt(p.selling_price)}</span>
            <button
              type="button"
              class="btn btn-sm btn-dcte add-to-cart-btn"
              data-kind="${isBundle ? 'bundle' : 'product'}"
              data-id="${p.id}"
              data-code="${esc(p.product_code)}"
              data-name="${esc(p.name)}"
              data-barcode="${esc(p.barcode || '')}"
              data-image="${esc(p.image_url || '')}"
              data-icon="${esc(p.placeholder_icon || (isBundle ? 'bi-pc-display' : 'bi-box-seam'))}"
              data-price="${Number(p.selling_price)}"
              data-stock="${Number(p.quantity)}"
              data-pre-owned="${p.is_pre_owned ? '1' : '0'}"
              data-warranty-days="${Number(p.warranty_days || 0)}"
              data-components="${esc(p.components_summary || '')}"
              ${p.quantity <= 0 ? 'disabled' : ''}
            >
              <i class="bi bi-plus-lg"></i> Add
            </button>
          </div>
        </div>
      </div>
    `;
    return col;
  }

  async function fetchCatalog(page = 1, append = false) {
    const q = document.getElementById('posSearch').value.trim();
    const inStock = document.getElementById('inStockOnly').checked ? 1 : 0;
    const catParam = activeScope === 'bundles' ? 'all' : activeCat;
    const url = `${productsApiUrl}?q=${encodeURIComponent(q)}&scope=${encodeURIComponent(activeScope)}&cat=${encodeURIComponent(catParam)}&in_stock=${inStock}&page=${page}`;
    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) return;
    const data = await res.json();

    const grid = document.getElementById('posProductGrid');
    if (!append) grid.innerHTML = '';

    const bundlesList = Array.isArray(data.bundles) ? data.bundles : [];
    const itemsList = Array.isArray(data.items) ? data.items : [];

    if (!append && bundlesList.length === 0 && itemsList.length === 0) {
      grid.innerHTML = '<div class="col-12"><div class="card card-body text-center text-muted py-4">No products match your search.</div></div>';
    } else {
      if (!append) {
        bundlesList.forEach(b => grid.appendChild(buildProductCard(b)));
      }
      itemsList.forEach(item => grid.appendChild(buildProductCard(item)));
    }

    currentPage = data.current_page;
    hasMorePages = Boolean(data.has_more);
    totalProducts = Number(data.total || 0) + (!append ? bundlesList.length : 0);

    const shown = grid.querySelectorAll('.pos-product-card').length;
    document.getElementById('posGridStatus').textContent = `Showing ${shown} of ${totalProducts} items`;
    document.getElementById('posLoadMoreBtn').classList.toggle('d-none', !hasMorePages);
    syncProductCardsWithCart();
  }

  document.getElementById('posProductGrid').addEventListener('click', (e) => {
    const btn = e.target.closest('.add-to-cart-btn');
    if (!btn || btn.disabled) return;
    addProduct({
      kind: btn.dataset.kind || 'product',
      id: Number(btn.dataset.id),
      code: btn.dataset.code,
      name: btn.dataset.name,
      image: btn.dataset.image || '',
      icon: btn.dataset.icon || 'bi-box-seam',
      price: Number(btn.dataset.price),
      stock: Number(btn.dataset.stock),
      is_pre_owned: btn.dataset.preOwned === '1',
      warranty_days: Number(btn.dataset.warrantyDays || 0),
      components: btn.dataset.components || '',
    });
  });

  document.querySelectorAll('.scope-tab').forEach(tab => {
    tab.addEventListener('click', () => {
      activeScope = tab.dataset.scope;
      document.querySelectorAll('.scope-tab').forEach(t => {
        t.classList.remove('btn-dcte');
        t.classList.add('btn-outline-secondary');
      });
      tab.classList.remove('btn-outline-secondary');
      tab.classList.add('btn-dcte');
      document.getElementById('posCategoryRow')?.classList.toggle('d-none', activeScope === 'bundles');
      fetchCatalog(1, false);
    });
  });

  document.getElementById('posSearch').addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => fetchCatalog(1, false), 220);
  });

  document.querySelectorAll('.cat-tab').forEach(tab => {
    tab.addEventListener('click', () => {
      activeCat = tab.dataset.cat;
      document.querySelectorAll('.cat-tab').forEach(t => {
        t.classList.remove('btn-dark', 'active');
        t.classList.add('btn-outline-secondary');
      });
      tab.classList.remove('btn-outline-secondary');
      tab.classList.add('btn-dark', 'active');
      fetchCatalog(1, false);
    });
  });

  document.getElementById('inStockOnly').addEventListener('change', () => {
    fetchCatalog(1, false);
  });

  document.getElementById('posLoadMoreBtn').addEventListener('click', () => {
    if (hasMorePages) fetchCatalog(currentPage + 1, true);
  });

  function flashProductCard(productId) {
    const card = document.querySelector(`.pos-product-card[data-product-id="${productId}"]`);
    if (!card) return;
    card.classList.remove('pos-scan-flash');
    void card.offsetWidth;
    card.classList.add('pos-scan-flash');
  }

  document.querySelectorAll('.quick-cash').forEach(btn => {
    btn.addEventListener('click', () => {
      const subtotal = cart.reduce((s, i) => s + itemPricing(i).finalPrice, 0);
      const total = subtotal + subtotal * (taxRate / 100);
      amountPaidManuallyEdited = true;
      document.getElementById('amountPaidInput').value = btn.dataset.mode === 'exact'
        ? total.toFixed(2)
        : Number(btn.dataset.amt).toFixed(2);
      updateTotals();
    });
  });

  async function lookupBarcodeAndAdd(code) {
    const res = await fetch(`{{ route('barcode.lookup') }}?code=${encodeURIComponent(code)}`);
    const data = await res.json();
    if (!res.ok || !data.found) {
      showError(data.message || 'Product not found.');
      return false;
    }
    addProduct({
      kind: 'product',
      id: data.product.id,
      code: data.product.product_code,
      name: data.product.name,
      image: data.product.image_url || '',
      icon: data.product.placeholder_icon || 'bi-box-seam',
      price: data.product.selling_price,
      stock: data.product.quantity,
      is_pre_owned: Boolean(data.product.is_pre_owned),
      warranty_days: Number(data.product.warranty_days || 0),
    });
    flashProductCard(data.product.id);
    return true;
  }

  document.getElementById('posBarcode').addEventListener('keydown', async (e) => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const code = e.target.value.trim();
    if (!code) return;
    if (await lookupBarcodeAndAdd(code)) {
      e.target.value = '';
    }
  });

  let html5Qr = null;
  const camModalEl = document.getElementById('camScannerModal');
  const camModal = new bootstrap.Modal(camModalEl);
  document.getElementById('openCamBtn').addEventListener('click', () => {
    camModal.show();
    if (typeof Html5Qrcode === 'undefined') return;
    html5Qr = new Html5Qrcode('camReader');
    html5Qr.start(
      { facingMode: 'environment' },
      { fps: 10, qrbox: { width: 240, height: 120 } },
      async (decodedText) => {
        if (html5Qr) { await html5Qr.stop().catch(() => {}); html5Qr = null; }
        camModal.hide();
        await lookupBarcodeAndAdd(decodedText.trim());
      }
    ).catch(() => {});
  });
  camModalEl.addEventListener('hidden.bs.modal', () => {
    if (html5Qr) { html5Qr.stop().catch(() => {}); html5Qr = null; }
  });

  // Global USB barcode scanner: works anywhere on the POS page
  if (typeof window.initUsbBarcodeScanner === 'function') {
    window.initUsbBarcodeScanner(async (code) => {
      await lookupBarcodeAndAdd(code);
    });
  }

  document.getElementById('amountPaidInput').addEventListener('input', () => {
    amountPaidManuallyEdited = true;
    updateTotals();
  });
  document.getElementById('clearCartBtn').addEventListener('click', () => {
    cart.length = 0;
    amountPaidManuallyEdited = false;
    document.getElementById('amountPaidInput').value = 0;
    renderCart();
  });

  const checkoutModalEl = document.getElementById('checkoutConfirmModal');
  const checkoutModal = new bootstrap.Modal(checkoutModalEl);

  document.getElementById('checkoutBtn').addEventListener('click', () => {
    clearError();
    if (cart.length === 0) return;

    for (const item of cart) {
      if (item.warranty_days !== '') {
        const wDays = Number(item.warranty_days);
        if (!Number.isInteger(wDays) || wDays < 1) {
          return showError(`Warranty days must be a whole number (at least 1) for ${item.name}.`);
        }
      }
    }

    const totals = computeTotals();
    if (totals.paid < totals.total) {
      return showError(`Amount paid cannot be less than the total due (${fmt(totals.total)}).`);
    }

    const customer = document.getElementById('customerName').value.trim() || 'Walk-in Customer';
    const methodSel = document.getElementById('paymentMethod');
    const methodText = methodSel.options[methodSel.selectedIndex]?.text || methodSel.value;

    document.getElementById('reviewCustomer').textContent = customer;
    document.getElementById('reviewPayment').textContent = methodText;

    const reviewList = document.getElementById('reviewItemsList');
    reviewList.innerHTML = '';

    cart.forEach(item => {
      const p = itemPricing(item);
      const wEnd = computeWarrantyEnd(item.warranty_days);
      const thumb = item.image
        ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" class="w-100 h-100 object-fit-contain p-1">`
        : `<i class="bi ${esc(item.icon || (item.kind === 'bundle' ? 'bi-pc-display' : 'bi-box-seam'))} text-secondary"></i>`;

      const badges = [
        item.kind === 'bundle' ? '<span class="badge text-bg-primary me-1 pos-badge-sm">BUNDLE</span>' : '',
        item.is_pre_owned ? '<span class="badge bg-warning text-dark me-1 pos-badge-sm">PRE-OWNED</span>' : '',
      ].join('');
      const compLine = item.kind === 'bundle' && item.components
        ? `<div class="text-muted pos-meta">Includes: ${esc(item.components)}</div>`
        : '';
      const overrideLine = p.hasOverride
        ? `<div class="text-dark pos-meta">Override: ${fmt(p.effectiveUnit)} each (${esc(item.override_reason)})</div>`
        : '';
      const warrantyLine = item.warranty_days !== ''
        ? `<div class="text-muted pos-meta">Warranty: ${Number(item.warranty_days)} day(s) · Expires ${esc(wEnd)}</div>`
        : '';

      const row = document.createElement('div');
      row.className = 'd-flex justify-content-between align-items-center gap-2 border rounded-3 p-2';
      row.innerHTML = `
        <div class="d-flex align-items-center gap-2 min-w-0">
          <div class="border rounded-2 bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 40px; height: 40px;">
            ${thumb}
          </div>
          <div class="min-w-0">
            <div class="fw-semibold text-truncate pos-cart-title">${badges}${esc(item.name)}</div>
            <div class="text-muted pos-meta">${esc(item.code)} · ${item.quantity} × ${fmt(p.originalUnit)} (${fmt(p.original)})</div>
            ${overrideLine}
            ${warrantyLine}
            ${compLine}
          </div>
        </div>
        <div class="fw-bold text-nowrap">${fmt(p.finalPrice)}</div>
      `;
      reviewList.appendChild(row);
    });

    document.getElementById('reviewSubtotal').textContent = fmt(totals.subtotal);
    document.getElementById('reviewTax').textContent = fmt(totals.tax);
    document.getElementById('reviewTotal').textContent = fmt(totals.total);
    document.getElementById('reviewPaid').textContent = fmt(totals.paid);
    document.getElementById('reviewChange').textContent = fmt(totals.change);

    checkoutModal.show();
  });

  document.getElementById('confirmCheckoutBtn').addEventListener('click', async () => {
    clearError();
    const confirmBtn = document.getElementById('confirmCheckoutBtn');
    const originalHtml = confirmBtn.innerHTML;
    confirmBtn.disabled = true;
    confirmBtn.textContent = 'Processing...';

    try {
      const res = await fetch(`{{ route('pos.store') }}`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
        },
        body: JSON.stringify({
          customer_name: document.getElementById('customerName').value,
          payment_method: document.getElementById('paymentMethod').value,
          amount_paid: Number(document.getElementById('amountPaidInput').value || 0),
          notes: document.getElementById('checkoutNotes').value.trim() || null,
          items: cart.map(i => ({
            type: i.kind === 'bundle' ? 'bundle' : 'product',
            ...(i.kind === 'bundle' ? { bundle_id: i.id } : { product_id: i.id }),
            quantity: i.quantity,
            override_unit_price: i.override_unit_price !== null && i.override_unit_price !== undefined && i.override_unit_price !== ''
              ? Number(i.override_unit_price)
              : null,
            override_reason: i.override_unit_price !== null && i.override_unit_price !== undefined && i.override_unit_price !== ''
              ? (i.override_reason || null)
              : null,
            ...(i.warranty_days !== '' ? { warranty_days: Number(i.warranty_days) } : {}),
          })),
        }),
      });
      const data = await res.json();
      if (!res.ok) {
        checkoutModal.hide();
        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Checkout failed.');
        showError(firstErr);
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = originalHtml;
        return;
      }
      window.location.href = data.redirect;
    } catch (err) {
      checkoutModal.hide();
      showError('Network error while completing sale.');
      confirmBtn.disabled = false;
      confirmBtn.innerHTML = originalHtml;
    }
  });

  const overrideForm = document.getElementById('overridePriceForm');
  if (overrideForm) {
    overrideForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (activeOverrideIdx === null || !cart[activeOverrideIdx]) return;

      const item = cart[activeOverrideIdx];
      const p = itemPricing(item);
      const alertEl = document.getElementById('overrideModalAlert');
      const saveBtn = document.getElementById('saveOverrideBtn');
      const newUnitPrice = Number(document.getElementById('overrideNewPrice').value);
      const reason = document.getElementById('overrideReason').value.trim();

      alertEl.classList.add('d-none');
      saveBtn.disabled = true;
      saveBtn.textContent = 'Validating...';

      try {
        const res = await fetch(overridePriceUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
          },
          body: JSON.stringify({
            type: item.kind === 'bundle' ? 'bundle' : 'product',
            ...(item.kind === 'bundle' ? { bundle_id: item.id } : { product_id: item.id }),
            new_unit_price: newUnitPrice,
            current_unit_price: p.effectiveUnit,
            reason,
          }),
        });
        const data = await res.json();
        if (!res.ok) {
          const firstErr = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Invalid price override.');
          alertEl.textContent = firstErr;
          alertEl.classList.remove('d-none');
          saveBtn.disabled = false;
          saveBtn.textContent = 'Apply Override';
          return;
        }
        item.override_unit_price = Number(data.override_unit_price);
        item.override_reason = data.reason;
        overrideModal.hide();
        renderCart();
      } catch (err) {
        alertEl.textContent = 'Network error while validating price override.';
        alertEl.classList.remove('d-none');
      } finally {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Apply Override';
      }
    });
  }
});
</script>
@endpush
