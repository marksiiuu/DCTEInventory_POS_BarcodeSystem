@extends('layouts.app')
@section('title','Record stock')
@section('content')

<div class="page-header">
  <div>
    <h4 class="page-title">Record stock</h4>
    <span class="page-subtitle">Update stock on hand by scanning a barcode or picking a product</span>
  </div>
  <a href="{{ route('stock.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<form method="POST" action="{{ route('stock.store') }}" class="card card-body" style="max-width:720px">
  @csrf
  @php $selectedType = old('type', $type); $selectedProduct = old('product_id', $product?->id); @endphp

  <div class="mb-3">
    <label class="form-label d-block">What happened?</label>
    <div class="btn-group" role="group">
      @foreach(\App\Models\StockMovement::TYPE_LABELS as $value => $label)
        <input type="radio" class="btn-check" name="type" id="type-{{ $value }}" value="{{ $value }}" @checked($selectedType === $value)>
        <label class="btn btn-outline-{{ $value === 'in' ? 'success' : ($value === 'out' ? 'danger' : 'dark') }}" for="type-{{ $value }}">{{ $label }}</label>
      @endforeach
    </div>
    @error('type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
  </div>

  <div class="mb-3">
    <label class="form-label" for="upc-scan">Scan UPC / Barcode <small class="text-muted">(USB scanner ready)</small></label>
    <div class="input-group">
      <span class="input-group-text"><i class="bi bi-upc-scan"></i></span>
      <input type="text" id="upc-scan" class="form-control" placeholder="Scan product UPC, product code, or serial number..." autocomplete="off">
      <button type="button" id="upc-find-btn" class="btn btn-outline-primary">Find</button>
    </div>
    <div class="form-text" id="upc-feedback"></div>
  </div>

  <div class="mb-3">
    <label class="form-label" for="product_id">Product *</label>
    <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror">
      <option value="">Select a product</option>
      @foreach($products as $p)
        @php $allBarcodes = $p->barcodes->pluck('barcode')->all() ?: (filled($p->barcode) ? [$p->barcode] : []); @endphp
        <option value="{{ $p->id }}" data-qty="{{ $p->quantity }}" data-barcode="{{ $p->barcode }}" data-barcodes='@json($allBarcodes)' data-code="{{ $p->product_code }}" @selected($selectedProduct == $p->id)>{{ $p->product_code }} — {{ $p->name }}{{ filled($p->barcode) ? " ({$p->barcode})" : '' }}</option>
      @endforeach
    </select>
    @error('product_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="form-text" id="on-hand"></div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-md-5">
      <label class="form-label" for="quantity" id="qty-label">Quantity *</label>
      <input type="number" name="quantity" id="quantity" min="0" step="1" value="{{ old('quantity') }}" class="form-control @error('quantity') is-invalid @enderror">
      @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-7">
      <label class="form-label" for="reason">Reason *</label>
      <select name="reason" id="reason" class="form-select @error('reason') is-invalid @enderror"></select>
      @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
  </div>
  <div class="form-text mb-3" id="qty-help"></div>

  <div class="mb-3" id="serial-numbers-wrap">
    <label class="form-label" for="serial_numbers">Serial Number(s) <small class="text-muted">(optional — one per line or comma-separated)</small></label>
    <textarea name="serial_numbers" id="serial_numbers" rows="2" class="form-control @error('serial_numbers') is-invalid @enderror" placeholder="Optional: enter serial numbers for incoming units">{{ old('serial_numbers') }}</textarea>
    @error('serial_numbers')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="mb-3">
    <label class="form-label" for="note">Note</label>
    <input name="note" id="note" maxlength="120" value="{{ old('note') }}" class="form-control @error('note') is-invalid @enderror" placeholder="Optional. Required when the reason is Other.">
    @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="d-flex gap-2">
    <button type="submit" class="btn btn-dcte px-4">Save</button>
    <a href="{{ route('stock.index') }}" class="btn btn-outline-secondary">Cancel</a>
  </div>
</form>

@push('scripts')
<script>
  const REASONS = @json($reasons);
  const QTY_LABEL = { in: "Quantity to add *", out: "Quantity to remove *", adjustment: "Counted quantity *" };
  const QTY_HELP = {
    in: "Adds this many units to the current stock.",
    out: "Removes this many units. You cannot remove more than what is on hand.",
    adjustment: "Enter the units actually on the shelf. Stock is set to this number and the difference is logged."
  };
  const OLD_REASON = @json(old('reason'));

  const typeInputs = document.querySelectorAll('input[name="type"]');
  const reason = document.getElementById('reason');
  const qty = document.getElementById('quantity');
  const productSel = document.getElementById('product_id');
  const serialWrap = document.getElementById('serial-numbers-wrap');
  const upcInput = document.getElementById('upc-scan');
  const upcBtn = document.getElementById('upc-find-btn');
  const upcFeedback = document.getElementById('upc-feedback');
  const createProductBaseUrl = @json(route('products.create'));
  const lookupUrl = @json(route('barcode.lookup'));

  function currentType() { return document.querySelector('input[name="type"]:checked')?.value || "in"; }

  function refreshType() {
    const t = currentType();
    reason.innerHTML = "";
    REASONS[t].forEach(r => {
      const o = document.createElement('option');
      o.value = r; o.textContent = r;
      if (r === OLD_REASON) o.selected = true;
      reason.appendChild(o);
    });
    document.getElementById('qty-label').textContent = QTY_LABEL[t];
    document.getElementById('qty-help').textContent = QTY_HELP[t];
    qty.min = t === "adjustment" ? 0 : 1;
    serialWrap.classList.toggle('d-none', t !== 'in');
  }

  function refreshOnHand() {
    const opt = productSel.options[productSel.selectedIndex];
    document.getElementById('on-hand').textContent = opt && opt.value ? "On hand now: " + opt.dataset.qty : "";
  }

  async function selectByUpc() {
    const code = upcInput.value.trim();
    if (!code) return;

    const lower = code.toLowerCase();
    let matchedOpt = Array.from(productSel.options).find(o => {
      if (!o.value) return false;
      const list = JSON.parse(o.dataset.barcodes || '[]').map(v => String(v).toLowerCase());
      return (o.dataset.barcode || '').toLowerCase() === lower
        || (o.dataset.code || '').toLowerCase() === lower
        || list.includes(lower);
    });

    if (!matchedOpt) {
      try {
        const res = await fetch(`${lookupUrl}?code=${encodeURIComponent(code)}`);
        const data = await res.json();
        if (res.ok && data.found && data.product) {
          matchedOpt = Array.from(productSel.options).find(o => Number(o.value) === Number(data.product.id));
        }
      } catch (err) {}
    }

    if (matchedOpt) {
      productSel.value = matchedOpt.value;
      refreshOnHand();
      upcFeedback.className = 'form-text text-success';
      upcFeedback.textContent = `Matched: ${matchedOpt.textContent}`;
      upcInput.value = '';
      qty.focus();
      qty.select();
    } else {
      upcFeedback.className = 'form-text text-danger';
      upcFeedback.innerHTML = '';
      upcFeedback.append(`No product matched "${code}". `);
      const link = document.createElement('a');
      link.href = `${createProductBaseUrl}?barcode=${encodeURIComponent(code)}`;
      link.textContent = 'Register new product with this UPC';
      upcFeedback.appendChild(link);
    }
  }

  upcInput.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
      selectByUpc();
    }
  });
  upcBtn.addEventListener('click', selectByUpc);

  typeInputs.forEach(i => i.addEventListener('change', refreshType));
  productSel.addEventListener('change', refreshOnHand);
  refreshType(); refreshOnHand();
  (productSel.value ? qty : upcInput).focus();
</script>
@endpush
@endsection
