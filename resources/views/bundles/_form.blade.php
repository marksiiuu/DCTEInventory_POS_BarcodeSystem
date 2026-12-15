@php
  $isEdit = isset($bundle);
  $selectedItems = old('items');
  if (! is_array($selectedItems)) {
      $selectedItems = $isEdit
          ? $bundle->items->map(fn ($i) => ['product_id' => $i->product_id, 'quantity' => $i->quantity])->all()
          : [['product_id' => '', 'quantity' => 1]];
  }
  if ($selectedItems === []) {
      $selectedItems = [['product_id' => '', 'quantity' => 1]];
  }

  $catalogItems = $products->map(fn ($p) => [
      'id' => $p->id,
      'code' => $p->product_code,
      'name' => $p->name,
      'category' => $p->category?->name ?? '',
      'condition' => $p->condition_label,
      'is_pre_owned' => $p->is_pre_owned,
      'price' => (float) $p->selling_price,
      'stock' => (int) $p->quantity,
      'label' => "{$p->product_code} — {$p->name}",
  ])->values();
  $catalogById = $catalogItems->keyBy('id');

  $warrantyDefaults = $warrantyDefaults ?? [
      'brand_new' => ['value' => 12, 'unit' => 'months'],
      'pre_owned' => ['value' => 7, 'unit' => 'days'],
  ];
  $bundleWarrantyPresets = [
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
  $selectedBundleCondition = old('condition', $bundle->condition ?? 'brand_new');
  $defaultBundleWarranty = $warrantyDefaults[$selectedBundleCondition] ?? $warrantyDefaults['brand_new'];
  if ($isEdit) {
      $editBundleValue = $bundle->warranty_value;
      $editBundleUnit = $bundle->warranty_unit;
      if (blank($editBundleUnit) && (int) ($bundle->warranty_days ?? 0) > 0) {
          $editBundleValue = $bundle->warranty_days;
          $editBundleUnit = 'days';
      }
      $selectedBundleWarrantyValue = old('warranty_value', $editBundleValue ?? '');
      $selectedBundleWarrantyUnit = old('warranty_unit', $editBundleUnit ?? '');
  } else {
      $selectedBundleWarrantyValue = old('warranty_value', ($defaultBundleWarranty['unit'] ?? '') !== '' ? ($defaultBundleWarranty['value'] ?? '') : '');
      $selectedBundleWarrantyUnit = old('warranty_unit', $defaultBundleWarranty['unit'] ?? '');
  }
  $selectedBundleWarrantyUnit = in_array($selectedBundleWarrantyUnit, ['days', 'months', 'years'], true) ? $selectedBundleWarrantyUnit : '';
  $selectedBundleWarrantyValue = $selectedBundleWarrantyUnit !== '' ? ($selectedBundleWarrantyValue ?? '') : '';
@endphp

<div class="row g-4 align-items-start mb-5 pb-4">
  <div class="col-lg-8">
    <div class="card card-body p-4 mb-4">
      <div class="row g-3">
        <div class="col-md-5">
          <label class="form-label fw-semibold">Bundle Name *</label>
          <input name="name" value="{{ old('name', $bundle->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. Ryzen 5 5600 + RTX 4060 Gaming PC" required>
          @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-3">
          <label class="form-label fw-semibold">Condition *</label>
          <select name="condition" id="bundleConditionSelect" class="form-select @error('condition') is-invalid @enderror" required>
            @foreach(\App\Models\PcBundle::CONDITIONS as $val => $lbl)
              <option value="{{ $val }}" @selected(old('condition', $bundle->condition ?? 'brand_new') === $val)>{{ $lbl }}</option>
            @endforeach
          </select>
          @error('condition')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-4">
          <label class="form-label fw-semibold">
            Bundle Price ({{ $currency }}) *
            <small class="text-muted fw-normal">(auto)</small>
          </label>
          <div class="input-group">
            <input type="number" step="0.01" min="0" name="selling_price" id="bundlePriceInput" value="{{ old('selling_price', $bundle->selling_price ?? '') }}" class="form-control @error('selling_price') is-invalid @enderror" placeholder="0.00" required>
            <button type="button" id="bundlePriceAutoBtn" class="btn btn-outline-secondary d-none" title="Sync back to parts total">Auto</button>
          </div>
          <div class="form-text" id="bundlePriceHint">Updates automatically from selected parts (edit anytime for a discount).</div>
          @error('selling_price')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-5">
          <label class="form-label fw-semibold" for="warranty-value-input">Bundle Warranty</label>
          <div class="d-flex flex-wrap gap-2">
            <input type="number" min="1" max="3650" step="1" inputmode="numeric"
                   name="warranty_value" id="warranty-value-input"
                   value="{{ $selectedBundleWarrantyValue }}"
                   class="form-control @error('warranty_value') is-invalid @enderror"
                   style="max-width: 120px;" placeholder="e.g. 1"
                   @disabled($selectedBundleWarrantyUnit === '')>
            <select name="warranty_unit" id="warranty-unit-select" class="form-select @error('warranty_unit') is-invalid @enderror" style="max-width: 180px;" aria-label="Bundle warranty unit">
              <option value="" @selected($selectedBundleWarrantyUnit === '')>No Warranty</option>
              @foreach(\App\Support\Warranty::UNITS as $unitValue => $unitLabel)
                <option value="{{ $unitValue }}" @selected($selectedBundleWarrantyUnit === $unitValue)>{{ $unitLabel }}</option>
              @endforeach
            </select>
          </div>
          <div class="form-text mt-1">Store or assembly warranty for this bundle, separate from loose parts.</div>
          <div class="d-flex flex-wrap gap-1 mt-2" id="warranty-preset-group" role="group" aria-label="Bundle warranty presets">
            @foreach($bundleWarrantyPresets as $preset)
              @php $isActivePreset = (string) $selectedBundleWarrantyUnit === (string) $preset['unit'] && ($preset['unit'] === '' || (string) $selectedBundleWarrantyValue === (string) $preset['value']); @endphp
              <button type="button"
                      class="btn btn-sm warranty-preset-btn {{ $isActivePreset ? 'btn-dcte' : 'btn-outline-primary' }}"
                      data-value="{{ $preset['value'] }}" data-unit="{{ $preset['unit'] }}"
                      aria-pressed="{{ $isActivePreset ? 'true' : 'false' }}">{{ $preset['label'] }}</button>
            @endforeach
          </div>
          <div class="form-text" id="warranty-selection-text">
            @if($selectedBundleWarrantyUnit !== '' && (int) $selectedBundleWarrantyValue > 0)
              Selected: {{ \App\Support\Warranty::label((int) $selectedBundleWarrantyValue, $selectedBundleWarrantyUnit) }} warranty
            @else
              No warranty selected.
            @endif
          </div>
          @error('warranty_value')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
          @error('warranty_unit')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
        </div>

        <div class="col-md-7">
          <label class="form-label fw-semibold">Warranty Terms <span class="text-muted fw-normal">(optional)</span></label>
          <input type="text" name="warranty_terms" maxlength="255"
                 value="{{ old('warranty_terms', $bundle->warranty_terms ?? '') }}"
                 class="form-control @error('warranty_terms') is-invalid @enderror"
                 placeholder="e.g. 1 Year Store Warranty · Present receipt for claims">
          @error('warranty_terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="col-12">
          <label class="form-label fw-semibold">Bundle Picture <small class="text-muted fw-normal">(optional)</small></label>
          <input type="file" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror">
          @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
          @if($isEdit && $bundle->image_url)
            <div class="form-check mt-2">
              <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="remove-bundle-img" @checked(old('remove_image'))>
              <label class="form-check-label small text-danger" for="remove-bundle-img">Remove current picture</label>
            </div>
          @endif
        </div>

        <div class="col-12">
          <label class="form-label fw-semibold">Description</label>
          <textarea name="description" rows="2" class="form-control" placeholder="Notes, included OS setup...">{{ old('description', $bundle->description ?? '') }}</textarea>
        </div>

        <div class="col-12">
          <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="bundleIsActive" name="is_active" value="1" @checked((bool) old('is_active', $bundle->is_active ?? true))>
            <label class="form-check-label small fw-semibold" for="bundleIsActive">Active in Point of Sale (POS)</label>
          </div>
        </div>
      </div>
    </div>

    <div class="card card-body p-4 overflow-visible" id="bundleComponentsCard">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
          <h6 class="fw-bold mb-0">Bundle Components *</h6>
          <small class="text-muted">Type to search or open the dropdown to choose parts — selling 1 bundle deducts these from inventory</small>
        </div>
        <button type="button" id="addComponentBtn" class="btn btn-sm btn-outline-primary flex-shrink-0">
          <i class="bi bi-plus-lg me-1"></i>Add Component
        </button>
      </div>

      @error('items')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror

      <div id="bundleItemsWrap" class="vstack gap-2">
        @foreach($selectedItems as $idx => $row)
          @php
            $selId = (int) ($row['product_id'] ?? 0);
            $selItem = $catalogById->get($selId);
          @endphp
          <div class="row g-2 align-items-start bundle-item-row">
            <div class="col-md-8">
              <div class="bundle-combo">
                <input type="hidden" name="items[{{ $idx }}][product_id]" value="{{ $selItem ? $selItem['id'] : '' }}" class="component-id-input">
                <div class="input-group input-group-sm">
                  <input
                    type="text"
                    value="{{ $selItem ? $selItem['label'] : '' }}"
                    class="form-control component-search @error("items.$idx.product_id") is-invalid @enderror"
                    placeholder="Type code or product name, or click to select..."
                    autocomplete="off"
                  >
                  <button type="button" class="btn btn-outline-secondary component-toggle-btn" tabindex="-1" title="Show component list">
                    <i class="bi bi-chevron-down"></i>
                  </button>
                </div>
                <div class="bundle-combo-menu d-none"></div>
              </div>
              @error("items.$idx.product_id")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-8 col-md-3">
              <div class="input-group input-group-sm">
                <span class="input-group-text">Qty</span>
                <input type="number" name="items[{{ $idx }}][quantity]" min="1" max="100" value="{{ $row['quantity'] ?? 1 }}" class="form-control component-qty @error("items.$idx.quantity") is-invalid @enderror" required>
              </div>
              @error("items.$idx.quantity")<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-4 col-md-1 text-end">
              <button type="button" class="btn btn-sm btn-outline-danger remove-component-btn" title="Remove">
                <i class="bi bi-trash"></i>
              </button>
            </div>
          </div>
        @endforeach
      </div>

      <div class="mt-4 pt-3 border-top d-flex gap-2">
        <button type="submit" class="btn btn-dcte px-4">{{ $isEdit ? 'Update PC Bundle' : 'Save PC Bundle' }}</button>
        <a href="{{ route('bundles.index') }}" class="btn btn-outline-secondary">Cancel</a>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card card-body p-4">
      <h6 class="fw-bold mb-3"><i class="bi bi-pc-display me-1 text-primary"></i>Live Bundle Summary</h6>
      <div class="vstack gap-2 small">
        <div class="d-flex justify-content-between border-bottom pb-2">
          <span class="text-muted">Parts Retail Total</span>
          <strong id="summaryPartsTotal">{{ $currency }}0.00</strong>
        </div>
        <div class="d-flex justify-content-between border-bottom pb-2">
          <span class="text-muted">Bundle Price</span>
          <strong id="summaryBundlePrice">{{ $currency }}0.00</strong>
        </div>
        <div class="d-flex justify-content-between border-bottom pb-2">
          <span class="text-muted">Customer Savings</span>
          <strong id="summarySavings" class="text-success">{{ $currency }}0.00</strong>
        </div>
        <div class="d-flex justify-content-between pt-1">
          <span class="text-muted">Max Buildable Now</span>
          <strong id="summaryBuildable">0</strong>
        </div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
(() => {
  const currency = @json($currency);
  const catalog = @json($catalogItems);
  const catalogMap = new Map(catalog.map(p => [String(p.id), p]));

  const wrap = document.getElementById('bundleItemsWrap');
  const form = wrap.closest('form');
  const addBtn = document.getElementById('addComponentBtn');
  const priceInput = document.getElementById('bundlePriceInput');
  const priceAutoBtn = document.getElementById('bundlePriceAutoBtn');
  const priceHint = document.getElementById('bundlePriceHint');

  const warrantyDefaults = @json($warrantyDefaults);
  const bundleCondSelect = document.getElementById('bundleConditionSelect');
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
  const applyBundleWarrantyDefault = (condition) => {
    if (!warrantyUnitSelect || !warrantyValueInput) return;
    const def = warrantyDefaults[condition] || warrantyDefaults.brand_new || { value: '', unit: '' };
    warrantyUnitSelect.value = def.unit || '';
    warrantyValueInput.value = def.unit ? (def.value || '') : '';
    syncWarrantyUi();
  };
  if (bundleCondSelect) {
    bundleCondSelect.addEventListener('change', () => {
      if (warrantyDirty) return;
      applyBundleWarrantyDefault(bundleCondSelect.value);
    });
  }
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

  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fmt = (n) => currency + Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  let priceManuallyEdited = @json($isEdit || old('selling_price') !== null);

  function getSelectedIds(excludeRow = null) {
    const used = new Set();
    wrap.querySelectorAll('.bundle-item-row').forEach(r => {
      if (r === excludeRow) return;
      const val = r.querySelector('.component-id-input')?.value;
      if (val) used.add(String(val));
    });
    return used;
  }

  function closeAllMenus(exceptMenu = null) {
    wrap.querySelectorAll('.bundle-combo-menu').forEach(menu => {
      if (menu !== exceptMenu) {
        menu.classList.add('d-none');
      }
    });
  }

  function renderMenu(row, filterText = '') {
    const menu = row.querySelector('.bundle-combo-menu');
    const idInput = row.querySelector('.component-id-input');
    const selectedId = String(idInput.value || '');
    const usedElsewhere = getSelectedIds(row);
    const term = filterText.trim().toLowerCase();

    const matches = catalog.filter(p => {
      if (!term) return true;
      return `${p.code} ${p.name} ${p.category} ${p.condition}`.toLowerCase().includes(term);
    });

    if (matches.length === 0) {
      menu.innerHTML = '<div class="px-3 py-2 small text-muted">No matching products found.</div>';
      menu.classList.remove('d-none');
      return;
    }

    menu.innerHTML = matches.map((p, idx) => {
      const isSelected = String(p.id) === selectedId;
      const isDuplicate = usedElsewhere.has(String(p.id));
      const condBadge = p.is_pre_owned ? '<span class="badge bg-warning text-dark ms-1" style="font-size:.65rem;">Pre-Owned</span>' : '';
      const dupBadge = isDuplicate ? '<span class="badge text-bg-secondary ms-1" style="font-size:.65rem;">Already added</span>' : '';
      const stockClass = p.stock <= 0 ? 'text-danger' : 'text-success';

      return `
        <button
          type="button"
          class="bundle-combo-option d-flex justify-content-between align-items-center gap-2 ${isSelected ? 'is-selected' : ''} ${idx === 0 ? 'is-active' : ''}"
          data-id="${p.id}"
          ${isDuplicate ? 'disabled style="opacity:.55;"' : ''}
        >
          <div class="min-w-0">
            <div class="small fw-semibold text-truncate">${esc(p.name)}${condBadge}${dupBadge}</div>
            <div class="text-muted" style="font-size:.72rem;">${esc(p.code)} · ${esc(p.category)}</div>
          </div>
          <div class="text-end text-nowrap flex-shrink-0">
            <div class="small fw-semibold">${fmt(p.price)}</div>
            <div class="${stockClass}" style="font-size:.72rem;">${p.stock} left</div>
          </div>
        </button>
      `;
    }).join('');

    menu.classList.remove('d-none');
  }

  function selectProduct(row, product) {
    const idInput = row.querySelector('.component-id-input');
    const searchInput = row.querySelector('.component-search');
    const menu = row.querySelector('.bundle-combo-menu');

    idInput.value = String(product.id);
    searchInput.value = product.label;
    searchInput.classList.remove('is-invalid');
    menu.classList.add('d-none');
    updateSummary();
  }

  function bindRow(row) {
    const searchInput = row.querySelector('.component-search');
    const toggleBtn = row.querySelector('.component-toggle-btn');
    const idInput = row.querySelector('.component-id-input');
    const menu = row.querySelector('.bundle-combo-menu');

    searchInput.addEventListener('focus', () => {
      closeAllMenus(menu);
      const current = catalogMap.get(String(idInput.value));
      const initialQuery = current && searchInput.value === current.label ? '' : searchInput.value;
      renderMenu(row, initialQuery);
    });

    searchInput.addEventListener('click', () => {
      closeAllMenus(menu);
      const current = catalogMap.get(String(idInput.value));
      const initialQuery = current && searchInput.value === current.label ? '' : searchInput.value;
      renderMenu(row, initialQuery);
    });

    searchInput.addEventListener('input', () => {
      const current = catalogMap.get(String(idInput.value));
      if (!current || searchInput.value.trim() !== current.label) {
        idInput.value = '';
        updateSummary();
      }
      searchInput.classList.remove('is-invalid');
      renderMenu(row, searchInput.value);
    });

    searchInput.addEventListener('keydown', (e) => {
      const isOpen = !menu.classList.contains('d-none');
      const options = Array.from(menu.querySelectorAll('.bundle-combo-option:not([disabled])'));
      if (e.key === 'Escape') {
        menu.classList.add('d-none');
        return;
      }
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        if (!isOpen) {
          renderMenu(row, '');
          return;
        }
        if (options.length === 0) return;
        const curIdx = options.findIndex(o => o.classList.contains('is-active'));
        const nextIdx = e.key === 'ArrowDown'
          ? (curIdx + 1) % options.length
          : (curIdx <= 0 ? options.length - 1 : curIdx - 1);
        options.forEach(o => o.classList.remove('is-active'));
        options[nextIdx].classList.add('is-active');
        options[nextIdx].scrollIntoView({ block: 'nearest' });
        return;
      }
      if (e.key === 'Enter' && isOpen) {
        e.preventDefault();
        const active = menu.querySelector('.bundle-combo-option.is-active:not([disabled])') || options[0];
        if (active) {
          const p = catalogMap.get(String(active.dataset.id));
          if (p) selectProduct(row, p);
        }
      }
    });

    toggleBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const willOpen = menu.classList.contains('d-none');
      closeAllMenus();
      if (willOpen) {
        renderMenu(row, '');
        searchInput.focus();
      }
    });

    menu.addEventListener('mousedown', (e) => {
      const opt = e.target.closest('.bundle-combo-option');
      if (!opt || opt.disabled) return;
      e.preventDefault();
      const p = catalogMap.get(String(opt.dataset.id));
      if (p) selectProduct(row, p);
    });
  }

  function reindexRows() {
    const rows = wrap.querySelectorAll('.bundle-item-row');
    rows.forEach((row, idx) => {
      row.querySelector('.component-id-input').name = `items[${idx}][product_id]`;
      row.querySelector('.component-qty').name = `items[${idx}][quantity]`;
      row.querySelector('.remove-component-btn').classList.toggle('d-none', rows.length <= 1);
    });
  }

  function syncPriceModeUi() {
    priceAutoBtn.classList.toggle('d-none', !priceManuallyEdited);
    priceHint.textContent = priceManuallyEdited
      ? 'Custom bundle price set. Click Auto to match parts total again.'
      : 'Updates automatically from selected parts (edit anytime for a discount).';
  }

  function updateSummary() {
    let partsTotal = 0;
    let buildable = null;

    wrap.querySelectorAll('.bundle-item-row').forEach(row => {
      const pid = row.querySelector('.component-id-input')?.value;
      const qty = Math.max(1, Number(row.querySelector('.component-qty').value || 1));
      const p = catalogMap.get(String(pid));
      if (!p) return;

      partsTotal += p.price * qty;

      const sets = Math.floor(p.stock / qty);
      buildable = buildable === null ? sets : Math.min(buildable, sets);
    });

    if (!priceManuallyEdited) {
      priceInput.value = partsTotal > 0 ? partsTotal.toFixed(2) : '';
    }

    const bundlePrice = Number(priceInput.value || 0);
    const savings = Math.max(0, partsTotal - bundlePrice);

    document.getElementById('summaryPartsTotal').textContent = fmt(partsTotal);
    document.getElementById('summaryBundlePrice').textContent = fmt(bundlePrice);
    document.getElementById('summarySavings').textContent = fmt(savings);
    document.getElementById('summaryBuildable').textContent = String(buildable === null ? 0 : buildable);
    syncPriceModeUi();
  }

  priceInput.addEventListener('input', () => {
    if (priceInput.value.trim() === '') {
      priceManuallyEdited = false;
    } else {
      priceManuallyEdited = true;
    }
    updateSummary();
  });

  priceAutoBtn.addEventListener('click', () => {
    priceManuallyEdited = false;
    updateSummary();
  });

  addBtn.addEventListener('click', () => {
    const row = document.createElement('div');
    row.className = 'row g-2 align-items-start bundle-item-row';
    row.innerHTML = `
      <div class="col-md-8">
        <div class="bundle-combo">
          <input type="hidden" class="component-id-input" value="">
          <div class="input-group input-group-sm">
            <input type="text" class="form-control component-search" placeholder="Type code or product name, or click to select..." autocomplete="off">
            <button type="button" class="btn btn-outline-secondary component-toggle-btn" tabindex="-1" title="Show component list">
              <i class="bi bi-chevron-down"></i>
            </button>
          </div>
          <div class="bundle-combo-menu d-none"></div>
        </div>
      </div>
      <div class="col-8 col-md-3">
        <div class="input-group input-group-sm">
          <span class="input-group-text">Qty</span>
          <input type="number" min="1" max="100" value="1" class="form-control component-qty" required>
        </div>
      </div>
      <div class="col-4 col-md-1 text-end">
        <button type="button" class="btn btn-sm btn-outline-danger remove-component-btn" title="Remove">
          <i class="bi bi-trash"></i>
        </button>
      </div>
    `;
    wrap.appendChild(row);
    bindRow(row);
    reindexRows();
    updateSummary();
    row.querySelector('.component-search').focus();
  });

  wrap.addEventListener('click', (e) => {
    const btn = e.target.closest('.remove-component-btn');
    if (!btn || wrap.querySelectorAll('.bundle-item-row').length <= 1) return;
    btn.closest('.bundle-item-row').remove();
    reindexRows();
    updateSummary();
  });

  wrap.addEventListener('input', (e) => {
    if (e.target.classList.contains('component-qty')) {
      updateSummary();
    }
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('.bundle-combo')) {
      closeAllMenus();
    }
  });

  form?.addEventListener('submit', (e) => {
    let invalidInput = null;
    wrap.querySelectorAll('.bundle-item-row').forEach(row => {
      const idVal = row.querySelector('.component-id-input').value;
      const searchInput = row.querySelector('.component-search');
      if (!idVal) {
        searchInput.classList.add('is-invalid');
        if (!invalidInput) invalidInput = searchInput;
      }
    });
    if (invalidInput) {
      e.preventDefault();
      invalidInput.focus();
      renderMenu(invalidInput.closest('.bundle-item-row'), invalidInput.value);
    }
  });

  wrap.querySelectorAll('.bundle-item-row').forEach(bindRow);
  reindexRows();
  if (priceManuallyEdited) {
    const initialParts = Array.from(wrap.querySelectorAll('.bundle-item-row')).reduce((sum, row) => {
      const p = catalogMap.get(String(row.querySelector('.component-id-input')?.value));
      const q = Math.max(1, Number(row.querySelector('.component-qty').value || 1));
      return sum + (p ? p.price * q : 0);
    }, 0);
    if (initialParts > 0 && Math.abs(Number(priceInput.value || 0) - initialParts) < 0.01) {
      priceManuallyEdited = false;
    }
  }
  updateSummary();
})();
</script>
@endpush
