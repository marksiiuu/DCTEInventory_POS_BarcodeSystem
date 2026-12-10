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
</style>
@endpush

@section('content')
@php $currency = $settings['currency_symbol'] ?? '₱'; $taxRate = (float) ($settings['tax_rate'] ?? 0); @endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold">Point of Sale (POS)</h4>
    <small class="text-muted">Scan barcodes or click products to add to the current transaction</small>
  </div>
  <div class="d-flex align-items-center gap-2">
    <span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5">
      <i class="bi bi-usb-symbol me-1"></i>USB Scanner Ready
    </span>
    <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-receipt me-1"></i> Sales History
    </a>
  </div>
</div>

<div class="row g-4">
  <!-- Left: Catalog & Barcode Search -->
  <div class="col-lg-7">
    <div class="card card-body mb-3">
      <div class="row g-2">
        <div class="col-sm-7">
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
            <input id="posSearch" type="text" class="form-control" placeholder="Filter products by name, code, or brand...">
          </div>
        </div>
        <div class="col-sm-5">
          <div class="input-group">
            <span class="input-group-text bg-white"><i class="bi bi-upc-scan text-primary"></i></span>
            <input id="posBarcode" type="text" class="form-control" placeholder="Scan barcode & Enter" autofocus autocomplete="off">
            <button type="button" id="openCamBtn" class="btn btn-outline-secondary" title="Scan with Camera">
              <i class="bi bi-camera"></i>
            </button>
          </div>
        </div>
      </div>
      <!-- Category Filter Tabs -->
      <div class="d-flex flex-wrap gap-1.5 mt-3" id="categoryTabs">
        <button type="button" class="btn btn-sm btn-dark cat-tab active" data-cat="all">All</button>
        @foreach($categories as $cat)
          <button type="button" class="btn btn-sm btn-outline-secondary cat-tab" data-cat="{{ $cat->id }}">{{ $cat->name }}</button>
        @endforeach
      </div>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3" id="posProductGrid">
      @foreach($products as $p)
        <div class="col pos-product-card"
             data-product-id="{{ $p->id }}"
             data-cat="{{ $p->category_id }}"
             data-search="{{ strtolower($p->name . ' ' . $p->product_code . ' ' . $p->barcode . ' ' . $p->barcodes->pluck('barcode')->implode(' ') . ' ' . ($p->brand?->name ?? '')) }}">
          <div class="card h-100 overflow-hidden {{ $p->quantity <= 0 ? 'opacity-50' : '' }}">
            <div class="pos-card-media position-relative d-flex align-items-center justify-content-center">
              @if($p->image_url)
                <img src="{{ $p->image_url }}" alt="{{ $p->name }}" class="w-100 h-100 object-fit-contain p-2">
              @else
                <i class="bi {{ $p->placeholder_icon }} fs-1 text-secondary opacity-50"></i>
              @endif
              <span class="badge bg-white text-dark border font-monospace shadow-sm position-absolute top-0 start-0 m-2">{{ $p->product_code }}</span>
              <span class="badge bg-{{ $p->status_badge }} shadow-sm position-absolute top-0 end-0 m-2">{{ $p->quantity }} left</span>
              <span class="badge text-bg-success shadow-sm position-absolute bottom-0 start-0 m-2 d-none pos-in-cart-badge">
                <i class="bi bi-check-circle-fill me-1"></i>In cart: <span class="pos-in-cart-qty">0</span>
              </span>
            </div>
            <div class="card-body d-flex flex-column justify-content-between p-3">
              <div>
                <h6 class="fw-bold mb-1 small">{{ $p->name }}</h6>
                <div class="text-muted" style="font-size:.75rem;">{{ $p->brand?->name }} · {{ $p->category?->name }}</div>
              </div>
              <div class="mt-3 d-flex justify-content-between align-items-center gap-2">
                <span class="fw-bold text-dark">{{ $currency }}{{ number_format($p->selling_price, 2) }}</span>
                <button
                  type="button"
                  class="btn btn-sm text-white fw-semibold add-to-cart-btn"
                  style="background: linear-gradient(135deg, #D82197, #9D2BBD);"
                  data-id="{{ $p->id }}"
                  data-code="{{ $p->product_code }}"
                  data-name="{{ $p->name }}"
                  data-barcode="{{ $p->barcode }}"
                  data-image="{{ $p->image_url ?? '' }}"
                  data-icon="{{ $p->placeholder_icon }}"
                  data-price="{{ (float) $p->selling_price }}"
                  data-stock="{{ (int) $p->quantity }}"
                  data-serials='@json($p->serials->pluck("serial_number"))'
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
  </div>

  <!-- Right: Cart & Checkout -->
  <div class="col-lg-5">
    <div class="card card-body sticky-top" style="top: 74px;">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0"><i class="bi bi-cart3 me-1"></i> Current Order</h6>
        <button type="button" id="clearCartBtn" class="btn btn-sm btn-link text-danger text-decoration-none p-0">Clear all</button>
      </div>

      <div id="posAlert" class="alert alert-danger py-2 px-3 small d-none"></div>

      <div id="cartItems" class="vstack gap-2 mb-3" style="max-height: 290px; overflow-y: auto;">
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

      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="form-label small fw-semibold mb-1">Discount ({{ $currency }})</label>
          <input id="discountInput" type="number" min="0" step="0.01" value="0" class="form-control form-control-sm">
        </div>
        <div class="col-6">
          <label class="form-label small fw-semibold mb-1">Amount Paid ({{ $currency }})</label>
          <input id="amountPaidInput" type="number" min="0" step="0.01" value="0" class="form-control form-control-sm">
        </div>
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
        <div class="d-flex justify-content-between mb-1">
          <span class="text-muted">Discount</span>
          <span id="summaryDiscount" class="text-danger">-{{ $currency }}0.00</span>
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
        class="btn btn-lg w-100 text-white fw-bold"
        style="background: linear-gradient(135deg, #D82197 0%, #9D2BBD 52%, #64A1E1 100%);"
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
@endsection

@push('scripts')
<script src="{{ asset('js/usb-scanner.js') }}"></script>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(() => {
  const currency = @json($currency);
  const taxRate = {{ $taxRate }};
  const cart = [];

  const fmt = (n) => currency + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function syncProductCardsWithCart() {
    const qtyById = new Map(cart.map(item => [Number(item.id), Number(item.quantity)]));
    document.querySelectorAll('.pos-product-card').forEach(card => {
      const id = Number(card.dataset.productId);
      const qty = qtyById.get(id) || 0;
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
    const existing = cart.find(i => i.id === p.id);
    if (existing) {
      if (existing.quantity + 1 > p.stock) return showError(`Only ${p.stock} unit(s) available for ${p.name}.`);
      existing.quantity += 1;
    } else {
      cart.push({ ...p, quantity: 1, serial_number: '' });
    }
    renderCart();
  }

  function renderCart() {
    const container = document.getElementById('cartItems');
    const emptyMsg = document.getElementById('emptyCartMsg');
    container.innerHTML = '';

    if (cart.length === 0) {
      container.appendChild(emptyMsg);
      emptyMsg.classList.remove('d-none');
      document.getElementById('checkoutBtn').disabled = true;
      syncProductCardsWithCart();
      updateTotals();
      return;
    }

    document.getElementById('checkoutBtn').disabled = false;

    cart.forEach((item, idx) => {
      const row = document.createElement('div');
      row.className = 'border rounded-3 p-2 bg-white';
      const serialOptions = (item.serials || []).map(s => `<option value="${esc(s)}" ${item.serial_number === s ? 'selected' : ''}>${esc(s)}</option>`).join('');
      const thumb = item.image
        ? `<img src="${esc(item.image)}" alt="${esc(item.name)}" class="w-100 h-100 object-fit-contain p-1">`
        : `<i class="bi ${esc(item.icon || 'bi-box-seam')} fs-5 text-secondary"></i>`;
      row.innerHTML = `
        <div class="d-flex justify-content-between align-items-start gap-2">
          <div class="d-flex align-items-center gap-2 min-w-0">
            <div class="border rounded-2 bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 44px; height: 44px;">
              ${thumb}
            </div>
            <div class="min-w-0">
              <div class="fw-semibold small text-truncate">${esc(item.name)}</div>
              <div class="text-muted" style="font-size:.75rem;">${fmt(item.price)} each · ${item.stock} left</div>
            </div>
          </div>
          <button type="button" class="btn btn-sm btn-link text-danger p-0 remove-btn" data-idx="${idx}"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-2 gap-2">
          <div class="input-group input-group-sm" style="width: 110px;">
            <button type="button" class="btn btn-outline-secondary qty-dec" data-idx="${idx}">-</button>
            <input type="text" class="form-control text-center" value="${item.quantity}" readonly>
            <button type="button" class="btn btn-outline-secondary qty-inc" data-idx="${idx}">+</button>
          </div>
          ${(item.serials && item.serials.length) ? `
            <select class="form-select form-select-sm serial-select" data-idx="${idx}">
              <option value="">Serial (optional)</option>
              ${serialOptions}
            </select>
          ` : ''}
          <span class="fw-bold small">${fmt(item.price * item.quantity)}</span>
        </div>
      `;
      container.appendChild(row);
    });

    container.querySelectorAll('.remove-btn').forEach(b => b.onclick = () => { cart.splice(b.dataset.idx, 1); renderCart(); });
    container.querySelectorAll('.qty-dec').forEach(b => b.onclick = () => {
      const it = cart[b.dataset.idx];
      if (it.quantity > 1) it.quantity--; else cart.splice(b.dataset.idx, 1);
      renderCart();
    });
    container.querySelectorAll('.qty-inc').forEach(b => b.onclick = () => {
      const it = cart[b.dataset.idx];
      if (it.quantity + 1 <= it.stock) it.quantity++; else showError(`Max stock (${it.stock}) reached for ${it.name}.`);
      renderCart();
    });
    container.querySelectorAll('.serial-select').forEach(s => s.onchange = () => {
      cart[s.dataset.idx].serial_number = s.value;
    });

    syncProductCardsWithCart();
    updateTotals();
  }

  function updateTotals() {
    const subtotal = cart.reduce((s, i) => s + i.price * i.quantity, 0);
    const discount = Math.min(Number(document.getElementById('discountInput').value || 0), subtotal);
    const taxable = Math.max(0, subtotal - discount);
    const tax = taxable * (taxRate / 100);
    const total = taxable + tax;
    const paidInput = document.getElementById('amountPaidInput');
    if (Number(paidInput.value) === 0 && total > 0) {
      paidInput.value = total.toFixed(2);
    }
    const paid = Number(paidInput.value || 0);
    const change = Math.max(0, paid - total);

    document.getElementById('summarySubtotal').textContent = fmt(subtotal);
    document.getElementById('summaryTax').textContent = fmt(tax);
    document.getElementById('summaryDiscount').textContent = '-' + fmt(discount);
    document.getElementById('summaryTotal').textContent = fmt(total);
    document.getElementById('summaryChange').textContent = fmt(change);
  }

  document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      addProduct({
        id: Number(btn.dataset.id),
        code: btn.dataset.code,
        name: btn.dataset.name,
        image: btn.dataset.image || '',
        icon: btn.dataset.icon || 'bi-box-seam',
        price: Number(btn.dataset.price),
        stock: Number(btn.dataset.stock),
        serials: JSON.parse(btn.dataset.serials || '[]'),
      });
    });
  });

  let activeCat = 'all';
  function applyFilters() {
    const q = document.getElementById('posSearch').value.trim().toLowerCase();
    document.querySelectorAll('.pos-product-card').forEach(card => {
      const matchSearch = q === '' || card.dataset.search.includes(q);
      const matchCat = activeCat === 'all' || card.dataset.cat === activeCat;
      card.classList.toggle('d-none', !(matchSearch && matchCat));
    });
  }

  document.getElementById('posSearch').addEventListener('input', applyFilters);
  document.querySelectorAll('.cat-tab').forEach(tab => {
    tab.addEventListener('click', () => {
      activeCat = tab.dataset.cat;
      document.querySelectorAll('.cat-tab').forEach(t => {
        t.classList.remove('btn-dark', 'active');
        t.classList.add('btn-outline-secondary');
      });
      tab.classList.remove('btn-outline-secondary');
      tab.classList.add('btn-dark', 'active');
      applyFilters();
    });
  });

  document.querySelectorAll('.quick-cash').forEach(btn => {
    btn.addEventListener('click', () => {
      const subtotal = cart.reduce((s, i) => s + i.price * i.quantity, 0);
      const discount = Math.min(Number(document.getElementById('discountInput').value || 0), subtotal);
      const taxable = Math.max(0, subtotal - discount);
      const total = taxable + taxable * (taxRate / 100);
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
      id: data.product.id,
      code: data.product.product_code,
      name: data.product.name,
      image: data.product.image_url || '',
      icon: data.product.placeholder_icon || 'bi-box-seam',
      price: data.product.selling_price,
      stock: data.product.quantity,
      serials: data.product.available_serials || [],
    });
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

  document.getElementById('discountInput').addEventListener('input', updateTotals);
  document.getElementById('amountPaidInput').addEventListener('input', updateTotals);
  document.getElementById('clearCartBtn').addEventListener('click', () => { cart.length = 0; document.getElementById('amountPaidInput').value = 0; renderCart(); });

  document.getElementById('checkoutBtn').addEventListener('click', async () => {
    clearError();
    const btn = document.getElementById('checkoutBtn');
    btn.disabled = true;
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
          discount: Number(document.getElementById('discountInput').value || 0),
          amount_paid: Number(document.getElementById('amountPaidInput').value || 0),
          items: cart.map(i => ({
            product_id: i.id,
            quantity: i.quantity,
            serial_number: i.serial_number || null,
          })),
        }),
      });
      const data = await res.json();
      if (!res.ok) {
        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : (data.message || 'Checkout failed.');
        showError(firstErr);
        btn.disabled = false;
        return;
      }
      window.location.href = data.redirect;
    } catch (err) {
      showError('Network error while completing sale.');
      btn.disabled = false;
    }
  });
})();
</script>
@endpush
