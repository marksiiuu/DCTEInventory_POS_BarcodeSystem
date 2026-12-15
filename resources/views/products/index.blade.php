@extends('layouts.app')
@php
  $isPreOwnedPage = $isPreOwnedPage ?? false;
  $indexRoute = $isPreOwnedPage ? 'pre-owned.index' : 'products.index';
@endphp
@section('title', $isPreOwnedPage ? 'Pre-Owned Inventory' : 'Inventory')
@section('content')

<div class="page-header">
  <div>
    <h4 class="page-title">{{ $isPreOwnedPage ? 'Pre-Owned & Trade-In Inventory' : 'Inventory Management' }}</h4>
    <span class="page-subtitle">{{ $isPreOwnedPage ? 'Trade-in, used, and refurbished products kept separate from brand new stock' : 'Manage brand new products, barcodes, stock levels, and archived items' }}</span>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2">
    @include('components.usb-scanner-badge')
    <a href="{{ route('categories.index') }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-tags me-1"></i>Categories
    </a>
    <a href="{{ route('brands.index') }}" class="btn btn-sm btn-outline-secondary">
      <i class="bi bi-award me-1"></i>Brands
    </a>
    <a href="{{ route('products.create', ['condition' => $isPreOwnedPage ? 'pre_owned' : 'brand_new']) }}" class="btn btn-sm btn-dcte">
      <i class="bi bi-plus-lg me-1"></i>{{ $isPreOwnedPage ? 'Add Pre-Owned Item' : 'Add Product' }}
    </a>
  </div>
</div>

<form id="inventoryFilterForm" action="{{ route($indexRoute) }}" class="card card-body mb-3" method="GET">
  <div class="row g-2 align-items-center">
    <div class="col-12 col-xl-3">
      <input id="inventorySearchInput" data-usb-scanner="1" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search or scan barcode, product code...">
    </div>
    <div class="col-6 col-md-3 col-xl-2">
      <select name="category" class="form-select form-select-sm"><option value="">All Categories</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category')==$c->id)>{{ $c->name }}</option>@endforeach
      </select>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
      <select name="brand" class="form-select form-select-sm"><option value="">All Brands</option>
        @foreach($brands as $b)<option value="{{ $b->id }}" @selected(request('brand')==$b->id)>{{ $b->name }}</option>@endforeach
      </select>
    </div>
    <div class="col-6 col-md-3 col-xl-2">
      <select name="status" class="form-select form-select-sm"><option value="">All Status</option>
        <option value="in" @selected(request('status')=='in')>In Stock</option>
        <option value="low" @selected(request('status')=='low')>Low Stock</option>
        <option value="out" @selected(request('status')=='out')>Out of Stock</option>
        <option value="archived" @selected(request('status')=='archived')>Archived ({{ $archivedCount }})</option>
      </select>
    </div>
    <div class="col-6 col-md-3 col-xl-3 d-flex gap-2">
      <select name="added" class="form-select form-select-sm flex-grow-1" title="Filter by date added">
        <option value="">All Dates</option>
        <option value="7d" @selected($addedFilter === '7d')>Recently Added (7d)</option>
        <option value="today" @selected($addedFilter === 'today')>Added Today</option>
      </select>
      <button type="submit" class="btn btn-sm btn-dark flex-shrink-0 px-3">Filter</button>
      <a href="{{ route($indexRoute) }}" class="btn btn-sm btn-outline-secondary flex-shrink-0">Reset</a>
    </div>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2 mt-2 pt-2 border-top">
    <span class="small text-muted">Quick views:</span>
    <a href="{{ route($indexRoute) }}" class="badge rounded-pill text-decoration-none {{ !$isArchived && !$addedFilter && !request()->filled('status') ? 'text-bg-dark' : 'text-bg-light border' }}">Active {{ $isPreOwnedPage ? 'Pre-Owned' : 'Inventory' }}</a>
    <a href="{{ route($indexRoute, ['added' => '7d']) }}" class="badge rounded-pill text-decoration-none {{ $addedFilter === '7d' && !$isArchived ? 'text-bg-primary' : 'text-bg-light border' }}">
      <i class="bi bi-clock-history me-1"></i>Recently Added (7d)
    </a>
    <a href="{{ route($indexRoute, ['added' => 'today']) }}" class="badge rounded-pill text-decoration-none {{ $addedFilter === 'today' && !$isArchived ? 'text-bg-primary' : 'text-bg-light border' }}">Added Today</a>
    <a href="{{ route($indexRoute, ['status' => 'archived']) }}" class="badge rounded-pill text-decoration-none {{ $isArchived ? 'text-bg-secondary' : 'text-bg-light border' }}">
      <i class="bi bi-archive me-1"></i>Archived ({{ $archivedCount }})
    </a>
  </div>
</form>

@php
  $sortLink = fn($col) => request()->fullUrlWithQuery(['sort'=>$col,'dir'=>(request('sort')==$col && request('dir')=='asc')?'desc':'asc']);
@endphp

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th><a href="{{ $sortLink('product_code') }}" class="text-dark text-decoration-none">Product ID</a></th>
          <th><a href="{{ $sortLink('name') }}" class="text-dark text-decoration-none">Product</a></th>
          <th>Category</th><th>Barcodes</th>
          <th class="text-end"><a href="{{ $sortLink('quantity') }}" class="text-dark text-decoration-none">Qty</a></th>
          <th class="text-end"><a href="{{ $sortLink('selling_price') }}" class="text-dark text-decoration-none">Selling</a></th>
          <th><a href="{{ $sortLink('created_at') }}" class="text-dark text-decoration-none">Added</a></th>
          <th>Status</th><th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
      @forelse($products as $p)
        <tr>
          <td class="font-monospace small text-nowrap">{{ $p->product_code }}</td>
          <td>
            <div class="d-flex align-items-center gap-2" style="min-width: 210px;">
              <div class="border rounded-2 bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 38px; height: 38px;">
                @if($p->image_url)
                  <img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy" class="w-100 h-100 object-fit-contain p-1">
                @else
                  <i class="bi {{ $p->placeholder_icon }} text-secondary"></i>
                @endif
              </div>
              <div class="min-w-0">
                <div class="fw-semibold text-truncate" style="max-width: 300px;" title="{{ $p->name }}">{{ $p->name }}</div>
                <div class="small text-muted text-truncate" style="max-width: 300px;">
                  {{ $p->brand->name }} · {{ $p->model }}
                  @if($p->is_pre_owned && filled($p->condition_notes))
                    · {{ $p->condition_notes }}
                  @endif
                </div>
              </div>
            </div>
          </td>
          <td class="small text-nowrap">{{ $p->category->name }}</td>
          <td class="text-nowrap">
            @if(filled($p->barcode))
              <code>{{ $p->barcode }}</code>
              <span class="badge text-bg-{{ \App\Services\BarcodeService::badgeFor($p->primary_barcode_type) }}">{{ $p->primary_barcode_label }}</span>
              @if($p->barcodes->count() > 1)
                <span class="badge bg-secondary" title="{{ $p->barcodes->pluck('barcode')->implode(', ') }}">+{{ $p->barcodes->count() - 1 }}</span>
              @endif
            @else
              <span class="text-muted">—</span>
            @endif
          </td>
          <td class="text-end fw-semibold">{{ $p->quantity }}</td>
          <td class="text-end text-nowrap">{{ $currency }}{{ number_format($p->selling_price,2) }}</td>
          <td class="small text-muted text-nowrap">{{ $p->created_at?->format('M d, Y') }}</td>
          <td class="text-nowrap">
            @if($isArchived)
              <span class="badge text-bg-secondary">Archived</span>
            @else
              <span class="badge text-bg-{{ $p->status_badge }}">{{ $p->stock_status }}</span>
            @endif
          </td>
          <td class="text-end text-nowrap">
            <div class="d-inline-flex align-items-center gap-1">
              @if($isArchived)
                <form method="POST" action="{{ route('products.restore', $p->id) }}" class="d-inline">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-success" title="Restore to active inventory">
                    <i class="bi bi-arrow-counterclockwise me-1"></i>Restore
                  </button>
                </form>
                @if(auth()->user()?->hasAnyRole(['Admin', 'Manager']))
                  <button type="button" class="btn btn-sm btn-outline-danger" title="Delete permanently"
                          data-bs-toggle="modal" data-bs-target="#forceDeleteModal"
                          data-action="{{ route('products.force-destroy', $p->id) }}" data-name="{{ $p->name }}">
                    <i class="bi bi-trash"></i>
                  </button>
                @endif
              @else
                <a href="{{ route('products.show',$p) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                <a href="{{ route('products.show',$p) }}#history" class="btn btn-sm btn-outline-secondary" title="Stock history"><i class="bi bi-clock-history"></i></a>
                <a href="{{ route('stock.create', ['product' => $p->id]) }}" class="btn btn-sm btn-outline-success" title="Record stock"><i class="bi bi-arrow-left-right"></i></a>
                <a href="{{ route('products.edit',$p) }}" class="btn btn-sm btn-outline-dark" title="Edit"><i class="bi bi-pencil"></i></a>
                <button type="button" class="btn btn-sm btn-outline-warning" title="Archive"
                        data-bs-toggle="modal" data-bs-target="#deleteModal"
                        data-action="{{ route('products.destroy',$p) }}" data-name="{{ $p->name }}">
                  <i class="bi bi-archive"></i>
                </button>
              @endif
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="9" class="text-center text-muted py-4">{{ $isArchived ? 'No archived items.' : ($isPreOwnedPage ? 'No pre-owned or trade-in items yet.' : 'No products found.') }}</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white">{{ $products->links('pagination::bootstrap-5') }}</div>
</div>

{{-- Archive confirmation --}}
<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content">
    @csrf @method('DELETE')
    <div class="modal-header"><h5 class="modal-title">Archive product?</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">You are about to archive <strong id="delName"></strong>. It will be hidden from POS and active inventory while keeping its stock and sales history. You can restore it anytime.</div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-warning">Archive Product</button></div>
  </form></div>
</div>

{{-- Permanent delete confirmation --}}
<div class="modal fade" id="forceDeleteModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content">
    @csrf @method('DELETE')
    <div class="modal-header"><h5 class="modal-title text-danger">Delete permanently?</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">Permanently delete <strong id="forceDelName"></strong>? This cannot be undone. (Products with stock or sales history cannot be permanently deleted.)</div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete Permanently</button></div>
  </form></div>
</div>

@push('scripts')
<script src="{{ asset('js/usb-scanner.js') }}"></script>
<script>
document.getElementById('deleteModal').addEventListener('show.bs.modal', e => {
  const b = e.relatedTarget;
  e.target.querySelector('form').action = b.dataset.action;
  document.getElementById('delName').textContent = b.dataset.name;
});

const forceDeleteModal = document.getElementById('forceDeleteModal');
if (forceDeleteModal) {
  forceDeleteModal.addEventListener('show.bs.modal', e => {
    const b = e.relatedTarget;
    e.target.querySelector('form').action = b.dataset.action;
    document.getElementById('forceDelName').textContent = b.dataset.name;
  });
}

if (typeof window.initUsbBarcodeScanner === 'function') {
  window.initUsbBarcodeScanner((code) => {
    const input = document.getElementById('inventorySearchInput');
    input.value = code;
    document.getElementById('inventoryFilterForm').submit();
  });
}
</script>
@endpush
@endsection
