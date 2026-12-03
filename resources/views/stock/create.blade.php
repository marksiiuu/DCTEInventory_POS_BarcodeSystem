@extends('layouts.app')
@section('title','Record stock')
@section('content')

<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Record stock</h4>
  <a href="{{ route('stock.index') }}" class="btn btn-light">← Back</a>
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
    <label class="form-label" for="product_id">Product *</label>
    <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror">
      <option value="">Select a product</option>
      @foreach($products as $p)
        <option value="{{ $p->id }}" data-qty="{{ $p->quantity }}" @selected($selectedProduct == $p->id)>{{ $p->product_code }} — {{ $p->name }}</option>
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

  <div class="mb-3">
    <label class="form-label" for="note">Note</label>
    <input name="note" id="note" maxlength="120" value="{{ old('note') }}" class="form-control @error('note') is-invalid @enderror" placeholder="Optional. Required when the reason is Other.">
    @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="d-flex gap-2">
    <button class="btn btn-primary">Save</button>
    <a href="{{ route('stock.index') }}" class="btn btn-light">Cancel</a>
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
  }

  function refreshOnHand() {
    const opt = productSel.options[productSel.selectedIndex];
    document.getElementById('on-hand').textContent = opt && opt.value ? "On hand now: " + opt.dataset.qty : "";
  }

  typeInputs.forEach(i => i.addEventListener('change', refreshType));
  productSel.addEventListener('change', refreshOnHand);
  refreshType(); refreshOnHand();
  (productSel.value ? qty : productSel).focus();
</script>
@endpush
@endsection
