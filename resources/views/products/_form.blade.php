@php
  $isEdit = isset($product);
  $warrantyPresets = [
      ['label' => 'No Warranty', 'value' => '', 'unit' => ''],
      ['label' => '7 Days', 'value' => 7, 'unit' => 'days'],
      ['label' => '15 Days', 'value' => 15, 'unit' => 'days'],
      ['label' => '1 Month', 'value' => 1, 'unit' => 'months'],
      ['label' => '3 Months', 'value' => 3, 'unit' => 'months'],
      ['label' => '6 Months', 'value' => 6, 'unit' => 'months'],
      ['label' => '12 Months', 'value' => 12, 'unit' => 'months'],
      ['label' => '1 Year', 'value' => 1, 'unit' => 'years'],
      ['label' => '2 Years', 'value' => 2, 'unit' => 'years'],
      ['label' => '3 Years', 'value' => 3, 'unit' => 'years'],
  ];
  $warrantyDefaults = $warrantyDefaults ?? [
      'brand_new' => ['value' => 12, 'unit' => 'months'],
      'pre_owned' => ['value' => 7, 'unit' => 'days'],
  ];
  $selectedCondition = old('condition', $isEdit ? $product->condition : ($defaultCondition ?? null));
  $warrantyCondition = $selectedCondition ?: 'brand_new';
  $defaultWarranty = $warrantyDefaults[$warrantyCondition] ?? $warrantyDefaults['brand_new'];
  if ($isEdit) {
      $editWarrantyValue = $product->warranty_value;
      $editWarrantyUnit = $product->warranty_unit;
      if (blank($editWarrantyUnit) && (int) ($product->warranty_days ?? 0) > 0) {
          $editWarrantyValue = $product->warranty_days;
          $editWarrantyUnit = 'days';
      }
      $selectedWarrantyValue = old('warranty_value', $editWarrantyValue ?? '');
      $selectedWarrantyUnit = old('warranty_unit', $editWarrantyUnit ?? '');
  } else {
      $selectedWarrantyValue = old('warranty_value', ($defaultWarranty['unit'] ?? '') !== '' ? ($defaultWarranty['value'] ?? '') : '');
      $selectedWarrantyUnit = old('warranty_unit', $defaultWarranty['unit'] ?? '');
  }
  $selectedWarrantyUnit = in_array($selectedWarrantyUnit, ['days', 'months', 'years'], true) ? $selectedWarrantyUnit : '';
  $selectedWarrantyValue = $selectedWarrantyUnit !== '' ? ($selectedWarrantyValue ?? '') : '';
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

<div class="border rounded-3 bg-light p-3 mb-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <div>
      <label class="form-label fw-bold mb-0">Is this product Brand New or Pre-Owned / Trade-In? *</label>
      <div class="small text-muted">Pre-Owned and Trade-In items are automatically stored in the separate Pre-Owned Inventory page.</div>
    </div>
  </div>
  <div class="row g-2">
    <div class="col-sm-6">
      <input type="radio" class="btn-check" name="condition" id="cond-brand-new" value="brand_new" @checked($selectedCondition === 'brand_new') required>
      <label class="btn btn-outline-primary w-100 text-start p-3" for="cond-brand-new">
        <div class="fw-bold"><i class="bi bi-stars me-1"></i> Brand New</div>
        <div class="small opacity-75">Stored in standard Inventory Management</div>
      </label>
    </div>
    <div class="col-sm-6">
      <input type="radio" class="btn-check" name="condition" id="cond-pre-owned" value="pre_owned" @checked($selectedCondition === 'pre_owned') required>
      <label class="btn btn-outline-warning w-100 text-start p-3 text-dark" for="cond-pre-owned">
        <div class="fw-bold"><i class="bi bi-arrow-repeat me-1"></i> Pre-Owned / Trade-In</div>
        <div class="small opacity-75">Stored in the separate Pre-Owned Inventory page</div>
      </label>
    </div>
  </div>
  @error('condition')<div class="text-danger small mt-2">{{ $message }}</div>@enderror

  <div class="mt-3 {{ $selectedCondition === 'pre_owned' ? '' : 'd-none' }}" id="condition-notes-wrap">
    <label class="form-label small fw-semibold mb-1" for="condition-notes-input">Pre-Owned / Trade-In Notes <span class="text-muted fw-normal">(optional)</span></label>
    <input type="text" name="condition_notes" id="condition-notes-input" maxlength="255"
           value="{{ old('condition_notes', $product->condition_notes ?? '') }}"
           class="form-control form-control-sm @error('condition_notes') is-invalid @enderror"
           placeholder="e.g. Trade-in unit, tested good, minor cosmetic wear, 7-day shop warranty">
    @error('condition_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</div>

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
    <input type="number" step="0.01" min="0" required inputmode="decimal" name="selling_price" value="{{ old('selling_price', $product->selling_price ?? '') }}" class="form-control @error('selling_price') is-invalid @enderror">
    @error('selling_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    @if($isEdit)
      <div class="form-text">Changes apply to new sales only. Past receipts keep their recorded price.</div>
    @endif
  </div>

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

  <div class="col-md-7">
    <label class="form-label" for="warranty-value-input">Warranty</label>
    <div class="d-flex flex-wrap gap-2">
      <input type="number" min="1" max="3650" step="1" inputmode="numeric"
             name="warranty_value" id="warranty-value-input"
             value="{{ $selectedWarrantyValue }}"
             class="form-control @error('warranty_value') is-invalid @enderror"
             style="max-width: 120px;" placeholder="e.g. 12"
             @disabled($selectedWarrantyUnit === '')>
      <select name="warranty_unit" id="warranty-unit-select" class="form-select @error('warranty_unit') is-invalid @enderror" style="max-width: 180px;" aria-label="Warranty unit">
        <option value="" @selected($selectedWarrantyUnit === '')>No Warranty</option>
        @foreach(\App\Support\Warranty::UNITS as $unitValue => $unitLabel)
          <option value="{{ $unitValue }}" @selected($selectedWarrantyUnit === $unitValue)>{{ $unitLabel }}</option>
        @endforeach
      </select>
    </div>
    <div class="form-text mt-1">Choose Days, Months, or Years. Select No Warranty to clear it.</div>
    <div class="d-flex flex-wrap gap-1 mt-2" id="warranty-preset-group" role="group" aria-label="Warranty presets">
      @foreach($warrantyPresets as $preset)
        @php $isActivePreset = (string) $selectedWarrantyUnit === (string) $preset['unit'] && ($preset['unit'] === '' || (string) $selectedWarrantyValue === (string) $preset['value']); @endphp
        <button type="button"
                class="btn btn-sm warranty-preset-btn {{ $isActivePreset ? 'btn-dcte' : 'btn-outline-primary' }}"
                data-value="{{ $preset['value'] }}" data-unit="{{ $preset['unit'] }}"
                aria-pressed="{{ $isActivePreset ? 'true' : 'false' }}">{{ $preset['label'] }}</button>
      @endforeach
    </div>
    <div class="form-text" id="warranty-selection-text">
      @if($selectedWarrantyUnit !== '' && (int) $selectedWarrantyValue > 0)
        Selected: {{ \App\Support\Warranty::label((int) $selectedWarrantyValue, $selectedWarrantyUnit) }} warranty
      @else
        No warranty selected.
      @endif
    </div>
    @error('warranty_value')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
    @error('warranty_unit')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
  </div>

  <div class="col-md-5"><label class="form-label">Warranty Terms <span class="text-muted fw-normal">(optional)</span></label>
    <input type="text" name="warranty_terms" maxlength="255" value="{{ old('warranty_terms', $product->warranty_terms ?? '') }}" class="form-control @error('warranty_terms') is-invalid @enderror" placeholder="e.g. Present receipt for warranty claims">
    @error('warranty_terms')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>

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
  const condRadios = document.querySelectorAll('input[name="condition"]');
  const condNotesWrap = document.getElementById('condition-notes-wrap');
  const warrantyDefaults = @json($warrantyDefaults);
  const warrantyValueInput = document.getElementById('warranty-value-input');
  const warrantyUnitSelect = document.getElementById('warranty-unit-select');
  const warrantyPresetButtons = document.querySelectorAll('.warranty-preset-btn');
  const warrantyText = document.getElementById('warranty-selection-text');
  let warrantyDirty = false;

  const warrantyUnitNames = { days: ['Day', 'Days'], months: ['Month', 'Months'], years: ['Year', 'Years'] };
  const warrantyLabel = (value, unit) => {
    const n = Number(value);
    if (!unit || !Number.isFinite(n) || n <= 0) return '';
    const pair = warrantyUnitNames[unit] || warrantyUnitNames.days;
    return `${n} ${n === 1 ? pair[0] : pair[1]}`;
  };

  const syncWarrantyUi = () => {
    if (!warrantyValueInput || !warrantyUnitSelect) return;
    const unit = warrantyUnitSelect.value;
    const hasWarranty = unit !== '';
    warrantyValueInput.disabled = !hasWarranty;
    warrantyValueInput.required = hasWarranty;
    if (!hasWarranty) warrantyValueInput.value = '';
    warrantyPresetButtons.forEach(btn => {
      const active = btn.dataset.unit === unit && (!hasWarranty || String(btn.dataset.value) === String(warrantyValueInput.value));
      btn.classList.toggle('btn-dcte', active);
      btn.classList.toggle('btn-outline-primary', !active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
    if (warrantyText) {
      const label = warrantyLabel(warrantyValueInput.value, unit);
      warrantyText.textContent = label ? `Selected: ${label} warranty` : 'No warranty selected.';
    }
  };

  const applyConditionWarrantyDefault = () => {
    const selected = document.querySelector('input[name="condition"]:checked')?.value;
    if (!selected || warrantyDirty || !warrantyUnitSelect || !warrantyValueInput) return;
    const def = warrantyDefaults[selected] || warrantyDefaults.brand_new || { value: '', unit: '' };
    warrantyUnitSelect.value = def.unit || '';
    warrantyValueInput.value = def.unit ? (def.value || '') : '';
    syncWarrantyUi();
  };

  const syncCondNotes = (applyWarrantyDefault = false) => {
    const selected = document.querySelector('input[name="condition"]:checked')?.value;
    if (condNotesWrap) condNotesWrap.classList.toggle('d-none', selected !== 'pre_owned');
    if (applyWarrantyDefault) applyConditionWarrantyDefault();
  };
  condRadios.forEach(r => r.addEventListener('change', () => syncCondNotes(true)));
  syncCondNotes(false);

  if (warrantyValueInput && warrantyUnitSelect) {
    warrantyUnitSelect.addEventListener('change', () => {
      warrantyDirty = true;
      if (warrantyUnitSelect.value !== '' && (!warrantyValueInput.value || Number(warrantyValueInput.value) < 1)) {
        warrantyValueInput.value = 1;
      }
      syncWarrantyUi();
    });
    warrantyValueInput.addEventListener('input', () => {
      warrantyDirty = true;
      syncWarrantyUi();
    });
    warrantyPresetButtons.forEach(btn => btn.addEventListener('click', () => {
      warrantyDirty = true;
      warrantyUnitSelect.value = btn.dataset.unit || '';
      warrantyValueInput.value = btn.dataset.unit ? (btn.dataset.value || '') : '';
      syncWarrantyUi();
    }));
    syncWarrantyUi();
  }
})();
</script>
@endpush
