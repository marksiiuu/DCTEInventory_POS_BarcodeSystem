@php
  $isEdit = isset($product);
  $barcodeValues = old('barcodes');
  if (! is_array($barcodeValues)) {
      if ($isEdit) {
          $barcodeValues = $product->barcodes->pluck('barcode')->all();
          if ($barcodeValues === [] && filled($product->barcode)) {
              $barcodeValues = [$product->barcode];
          }
      } else {
          $barcodeValues = [trim((string) request('barcode', ''))];
      }
  }
  if ($barcodeValues === []) {
      $barcodeValues = [''];
  }
@endphp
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

  <div class="col-md-4"><label class="form-label">Selling Price *</label>
    <input type="number" step="0.01" name="selling_price" value="{{ old('selling_price', $product->selling_price ?? '') }}" class="form-control @error('selling_price') is-invalid @enderror">
    @error('selling_price')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

  @unless($isEdit)
  <div class="col-md-2"><label class="form-label">Initial Quantity *</label>
    <input type="number" name="quantity" value="{{ old('quantity', 1) }}" class="form-control @error('quantity') is-invalid @enderror">
    @error('quantity')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  <div class="col-md-2"><label class="form-label">Low Stock Limit</label>
    <input type="number" min="0" name="low_stock_threshold" value="{{ old('low_stock_threshold', $defaultThreshold ?? 5) }}" class="form-control @error('low_stock_threshold') is-invalid @enderror">
    @error('low_stock_threshold')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  @else
  <div class="col-md-4"><label class="form-label">Low Stock Threshold *</label>
    <input type="number" min="0" name="low_stock_threshold" value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}" class="form-control @error('low_stock_threshold') is-invalid @enderror"></div>
  @endunless

  <div class="col-12">
    <label class="form-label d-block">Condition</label>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="condition" id="condition_new" value="new" @checked(old('condition', $product->condition ?? 'new') === 'new')>
      <label class="form-check-label" for="condition_new">Brand new</label>
    </div>
    <div class="form-check form-check-inline">
      <input class="form-check-input" type="radio" name="condition" id="condition_pre_owned" value="pre_owned" @checked(old('condition', $product->condition ?? 'new') === 'pre_owned')>
      <label class="form-check-label" for="condition_pre_owned">Pre-owned (trade-in)</label>
    </div>
    @error('condition')<div class="text-danger small">{{ $message }}</div>@enderror
  </div>

  <div class="col-12" id="condition-notes-wrap" style="{{ old('condition', $product->condition ?? 'new') === 'pre_owned' ? '' : 'display:none;' }}">
    <label class="form-label">Condition notes</label>
    <textarea name="condition_notes" rows="3" class="form-control @error('condition_notes') is-invalid @enderror">{{ old('condition_notes', $product->condition_notes ?? '') }}</textarea>
    @error('condition_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>

  <div class="col-12">
    <div class="form-check">
      <input class="form-check-input" type="checkbox" name="is_bundle" value="1" id="is_bundle" @checked(old('is_bundle', $product->is_bundle ?? false))>
      <label class="form-check-label" for="is_bundle">This is a PC bundle</label>
    </div>
  </div>

  <div class="col-12" id="bundle-components-wrap" style="{{ old('is_bundle', $product->is_bundle ?? false) ? '' : 'display:none;' }}">
    <label class="form-label">Bundle components</label>
    @php
      $componentRows = old('components');
      if (! is_array($componentRows)) {
          $componentRows = isset($product) ? $product->bundleComponents->map(fn ($b) => ['product_id' => $b->component_product_id, 'quantity' => $b->quantity])->values()->all() : [];
      }
      if (empty($componentRows)) {
          $componentRows = [['product_id' => '', 'quantity' => 1]];
      }
    @endphp
    <div id="bundle-rows" class="vstack gap-2 mb-2">
      @foreach($componentRows as $idx => $comp)
        <div class="bundle-row row g-2 align-items-center">
          <div class="col-md-7">
            <select name="components[{{ $idx }}][product_id]" class="form-select form-select-sm">
              <option value="">Select component product</option>
              @foreach(($products ?? []) as $cp)
                <option value="{{ $cp->id }}" @selected(($comp['product_id'] ?? '') == $cp->id)>{{ $cp->product_code }} — {{ $cp->name }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-2">
            <input type="number" min="1" name="components[{{ $idx }}][quantity]" value="{{ $comp['quantity'] ?? 1 }}" class="form-control form-control-sm" placeholder="Qty">
          </div>
          <div class="col-md-2">
            <button type="button" class="btn btn-sm btn-outline-danger remove-component-btn">Remove</button>
          </div>
        </div>
      @endforeach
    </div>
    <button type="button" id="add-component-btn" class="btn btn-sm btn-outline-primary">
      <i class="bi bi-plus-lg me-1"></i>Add Component
    </button>
  </div>

  <div class="col-12">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
      <label class="form-label mb-0">
        Barcodes (EAN / UPC)
        <small class="text-muted">(optional · auto-detects EAN-13, EAN-8, UPC-A, UPC-E · USB scan ready)</small>
      </label>
      <button type="button" id="add-barcode-btn" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-plus-lg me-1"></i>Add Another Barcode
      </button>
    </div>

    @error('barcodes')<div class="text-danger small mb-2">{{ $message }}</div>@enderror

    <div id="barcode-rows" class="vstack gap-2">
      @foreach($barcodeValues as $idx => $code)
        @php
          $detected = \App\Services\BarcodeService::detectType((string) $code);
          $detectedLabel = trim((string) $code) === '' ? 'Auto' : \App\Services\BarcodeService::labelFor($detected);
          $detectedBadge = trim((string) $code) === '' ? 'secondary' : \App\Services\BarcodeService::badgeFor($detected);
        @endphp
        <div class="barcode-row">
          <div class="input-group">
            <span class="input-group-text small barcode-role-tag">{{ $idx === 0 ? 'Primary' : 'Alt' }}</span>
            <input
              type="text"
              name="barcodes[]"
              value="{{ $code }}"
              class="form-control usb-no-submit barcode-input @error("barcodes.$idx") is-invalid @enderror"
              placeholder="Scan or type EAN-13, UPC-A, EAN-8, or custom barcode..."
              @if($idx === 0 && !$isEdit && !request('barcode')) autofocus @endif
              autocomplete="off"
            >
            <span class="input-group-text barcode-type-wrap">
              <span class="badge text-bg-{{ $detectedBadge }} barcode-type-badge">{{ $detectedLabel }}</span>
            </span>
            <button type="button" class="btn btn-outline-danger remove-barcode-btn {{ count($barcodeValues) <= 1 ? 'd-none' : '' }}" title="Remove barcode">
              <i class="bi bi-trash"></i>
            </button>
          </div>
          @error("barcodes.$idx")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          <div class="form-text barcode-hint"></div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="col-12">
    <label class="form-label">Product Picture <small class="text-muted">(optional · JPG, PNG, WebP, max 2MB)</small></label>
    <div class="d-flex flex-wrap align-items-center gap-3">
      <div id="product-image-preview" class="border rounded-3 bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 76px; height: 76px;">
        @if($isEdit && $product->image_url)
          <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-100 h-100 object-fit-contain p-1">
        @else
          <i class="bi {{ $isEdit ? $product->placeholder_icon : 'bi-image' }} fs-3 text-muted"></i>
        @endif
      </div>
      <div class="flex-grow-1" style="min-width: 240px;">
        <input type="file" name="image" id="product-image-input" accept="image/*" class="form-control @error('image') is-invalid @enderror">
        @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
        @if($isEdit && $product->image_url)
          <div class="form-check mt-2">
            <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove-image-check" @checked(old('remove_image'))>
            <label class="form-check-label small text-danger" for="remove-image-check">Remove current picture</label>
          </div>
        @endif
      </div>
    </div>
  </div>

  <div class="col-12"><label class="form-label">Description</label>
    <textarea name="description" rows="3" class="form-control">{{ old('description', $product->description ?? '') }}</textarea></div>
</div>
<div class="mt-4 d-flex gap-2">
  <button type="submit" class="btn btn-dcte px-4">{{ $isEdit ? 'Update Product' : 'Save Product' }}</button>
  <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Cancel</a>
</div>
@push('scripts')
<script src="{{ asset('js/barcode-detector.js') }}"></script>
<script>
(() => {
  const rowsWrap = document.getElementById('barcode-rows');
  const addBtn = document.getElementById('add-barcode-btn');

  function refreshRowMeta(row) {
    const input = row.querySelector('.barcode-input');
    const badge = row.querySelector('.barcode-type-badge');
    const hint = row.querySelector('.barcode-hint');
    const info = window.detectBarcodeInfo(input.value);
    badge.textContent = info.label;
    badge.className = `badge text-bg-${info.badgeClass} barcode-type-badge`;
    hint.textContent = info.hint;
  }

  function refreshRowControls() {
    const rows = rowsWrap.querySelectorAll('.barcode-row');
    rows.forEach((row, idx) => {
      row.querySelector('.barcode-role-tag').textContent = idx === 0 ? 'Primary' : 'Alt';
      row.querySelector('.remove-barcode-btn').classList.toggle('d-none', rows.length <= 1);
      refreshRowMeta(row);
    });
  }

  rowsWrap.addEventListener('input', (e) => {
    if (e.target.classList.contains('barcode-input')) {
      refreshRowMeta(e.target.closest('.barcode-row'));
    }
  });

  rowsWrap.addEventListener('click', (e) => {
    const btn = e.target.closest('.remove-barcode-btn');
    if (!btn) return;
    if (rowsWrap.querySelectorAll('.barcode-row').length <= 1) return;
    btn.closest('.barcode-row').remove();
    refreshRowControls();
  });

  addBtn.addEventListener('click', () => {
    const row = document.createElement('div');
    row.className = 'barcode-row';
    row.innerHTML = `
      <div class="input-group">
        <span class="input-group-text small barcode-role-tag">Alt</span>
        <input type="text" name="barcodes[]" class="form-control usb-no-submit barcode-input" placeholder="Scan or type second barcode (e.g. EAN-13 or UPC-A)..." autocomplete="off">
        <span class="input-group-text barcode-type-wrap">
          <span class="badge text-bg-secondary barcode-type-badge">Auto</span>
        </span>
        <button type="button" class="btn btn-outline-danger remove-barcode-btn" title="Remove barcode">
          <i class="bi bi-trash"></i>
        </button>
      </div>
      <div class="form-text barcode-hint"></div>
    `;
    rowsWrap.appendChild(row);
    refreshRowControls();
    row.querySelector('.barcode-input').focus();
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target && e.target.classList.contains('usb-no-submit')) {
      e.preventDefault();
    }
  });

  refreshRowControls();

  const imgInput = document.getElementById('product-image-input');
  const imgPreview = document.getElementById('product-image-preview');
  const removeCheck = document.getElementById('remove-image-check');
  if (imgInput && imgPreview) {
    imgInput.addEventListener('change', () => {
      const file = imgInput.files && imgInput.files[0];
      if (!file) return;
      if (removeCheck) removeCheck.checked = false;
      const reader = new FileReader();
      reader.onload = (ev) => {
        imgPreview.innerHTML = `<img src="${ev.target.result}" alt="Preview" class="w-100 h-100 object-fit-contain p-1">`;
      };
      reader.readAsDataURL(file);
    });
  }

  // Condition notes shown only for pre-owned.
  const conditionRadios = document.querySelectorAll('input[name="condition"]');
  const conditionNotesWrap = document.getElementById('condition-notes-wrap');
  function syncConditionNotes() {
    const selected = document.querySelector('input[name="condition"]:checked');
    if (!conditionNotesWrap) return;
    conditionNotesWrap.style.display = (selected && selected.value === 'pre_owned') ? '' : 'none';
  }
  conditionRadios.forEach(r => r.addEventListener('change', syncConditionNotes));
  syncConditionNotes();

  // Bundle components picker.
  const bundleCheckbox = document.getElementById('is_bundle');
  const bundleWrap = document.getElementById('bundle-components-wrap');
  const bundleRows = document.getElementById('bundle-rows');
  const addComponentBtn = document.getElementById('add-component-btn');
  function syncBundleWrap() {
    if (!bundleWrap) return;
    bundleWrap.style.display = (bundleCheckbox && bundleCheckbox.checked) ? '' : 'none';
  }
  if (bundleCheckbox) {
    bundleCheckbox.addEventListener('change', syncBundleWrap);
    syncBundleWrap();
  }

  function reindexBundleRows() {
    if (!bundleRows) return;
    bundleRows.querySelectorAll('.bundle-row').forEach((row, idx) => {
      const sel = row.querySelector('select');
      const qty = row.querySelector('input[type="number"]');
      if (sel) sel.name = `components[${idx}][product_id]`;
      if (qty) qty.name = `components[${idx}][quantity]`;
    });
  }

  if (addComponentBtn && bundleRows) {
    addComponentBtn.addEventListener('click', () => {
      const first = bundleRows.querySelector('.bundle-row');
      if (!first) return;
      const clone = first.cloneNode(true);
      const sel = clone.querySelector('select');
      const qty = clone.querySelector('input[type="number"]');
      if (sel) sel.value = '';
      if (qty) qty.value = 1;
      bundleRows.appendChild(clone);
      reindexBundleRows();
    });
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.remove-component-btn');
    if (!btn) return;
    const row = btn.closest('.bundle-row');
    if (row && bundleRows && bundleRows.querySelectorAll('.bundle-row').length > 1) {
      row.remove();
      reindexBundleRows();
    }
  });
})();
</script>
@endpush
