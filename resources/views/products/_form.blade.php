@php $isEdit = isset($product); @endphp
<div class="row g-3">
  <div class="col-md-6"><label class="form-label">Product Name *</label>
    <input name="name" value="{{ old('name', $product->name ?? '') }}" class="form-control @error('name') is-invalid @enderror">
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

  <div class="col-md-3"><label class="form-label">Category *</label>
    <select name="category_id" class="form-select @error('category_id') is-invalid @enderror">
      <option value="">Select</option>
      @foreach($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $product->category_id ?? '')==$c->id)>{{ $c->name }}</option>@endforeach
    </select>@error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

  <div class="col-md-3"><label class="form-label">Brand *</label>
    <select name="brand_id" class="form-select @error('brand_id') is-invalid @enderror">
      <option value="">Select</option>
      @foreach($brands as $b)<option value="{{ $b->id }}" @selected(old('brand_id', $product->brand_id ?? '')==$b->id)>{{ $b->name }}</option>@endforeach
    </select>@error('brand_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

  <div class="col-md-4"><label class="form-label">Model *</label>
    <input name="model" value="{{ old('model', $product->model ?? '') }}" class="form-control @error('model') is-invalid @enderror">
    @error('model')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

  <div class="col-md-4"><label class="form-label">UPC / Barcode * <small class="text-muted">(USB scan ready)</small></label>
    <input name="barcode" value="{{ old('barcode', $product->barcode ?? request('barcode', '')) }}" class="form-control usb-no-submit @error('barcode') is-invalid @enderror" @if(!$isEdit && !request('barcode')) autofocus @endif autocomplete="off">
    @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

  @unless($isEdit)
  <div class="col-md-4"><label class="form-label">Serial Number <small class="text-muted">(optional)</small></label>
    <input name="serial_number" value="{{ old('serial_number') }}" class="form-control usb-no-submit @error('serial_number') is-invalid @enderror" autocomplete="off">
    @error('serial_number')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  @endunless

  <div class="col-md-3"><label class="form-label">Purchase Price *</label>
    <input type="number" step="0.01" name="purchase_price" value="{{ old('purchase_price', $product->purchase_price ?? '') }}" class="form-control @error('purchase_price') is-invalid @enderror">
    @error('purchase_price')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

  <div class="col-md-3"><label class="form-label">Selling Price *</label>
    <input type="number" step="0.01" name="selling_price" value="{{ old('selling_price', $product->selling_price ?? '') }}" class="form-control @error('selling_price') is-invalid @enderror">
    @error('selling_price')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

  @unless($isEdit)
  <div class="col-md-3"><label class="form-label">Initial Quantity *</label>
    <input type="number" name="quantity" value="{{ old('quantity', 1) }}" class="form-control @error('quantity') is-invalid @enderror">
    @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  @else
  <div class="col-md-3"><label class="form-label">Low Stock Threshold *</label>
    <input type="number" name="low_stock_threshold" value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" class="form-control @error('low_stock_threshold') is-invalid @enderror"></div>
  @endunless

  <div class="col-12"><label class="form-label">Description</label>
    <textarea name="description" rows="3" class="form-control">{{ old('description', $product->description ?? '') }}</textarea></div>
</div>
<div class="mt-4 d-flex gap-2">
  <button class="btn btn-primary">{{ $isEdit ? 'Update Product' : 'Save Product' }}</button>
  <a href="{{ route('products.index') }}" class="btn btn-light">Cancel</a>
</div>
@push('scripts')
<script>
document.querySelectorAll('.usb-no-submit').forEach(el => {
  el.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      e.preventDefault();
    }
  });
});
</script>
@endpush
