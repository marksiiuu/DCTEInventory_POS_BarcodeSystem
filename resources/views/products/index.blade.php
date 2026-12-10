@extends('layouts.app')
@section('title','Inventory')
@section('content')

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h4 class="mb-0">Inventory Management</h4>
  <div class="d-flex flex-wrap align-items-center gap-2">
    <span class="badge rounded-pill text-bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5">
      <i class="bi bi-usb-symbol me-1"></i>USB Scanner Ready
    </span>
    <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">
      <i class="bi bi-tags me-1"></i>Categories
    </a>
    <a href="{{ route('brands.index') }}" class="btn btn-outline-secondary">
      <i class="bi bi-award me-1"></i>Brands
    </a>
    <a href="{{ route('products.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Product</a>
  </div>
</div>

<form id="inventoryFilterForm" class="card card-body mb-3" method="GET">
  <div class="row g-2">
    <div class="col-md-4"><input id="inventorySearchInput" data-usb-scanner="1" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search or scan barcode, code, serial..."></div>
    <div class="col-md-2">
      <select name="category" class="form-select"><option value="">All Categories</option>
        @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category')==$c->id)>{{ $c->name }}</option>@endforeach
      </select></div>
    <div class="col-md-2">
      <select name="brand" class="form-select"><option value="">All Brands</option>
        @foreach($brands as $b)<option value="{{ $b->id }}" @selected(request('brand')==$b->id)>{{ $b->name }}</option>@endforeach
      </select></div>
    <div class="col-md-2">
      <select name="status" class="form-select"><option value="">All Status</option>
        <option value="in" @selected(request('status')=='in')>In Stock</option>
        <option value="low" @selected(request('status')=='low')>Low Stock</option>
        <option value="out" @selected(request('status')=='out')>Out of Stock</option>
      </select></div>
    <div class="col-md-2 d-grid d-md-flex gap-2">
      <button class="btn btn-dark flex-fill">Filter</button>
      <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">Reset</a>
    </div>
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
          <th><a href="{{ $sortLink('name') }}" class="text-dark text-decoration-none">Product Name</a></th>
          <th>Category</th><th>Brand</th><th>Model</th><th>Serial No.</th><th>Barcode</th>
          <th><a href="{{ $sortLink('quantity') }}" class="text-dark text-decoration-none">Qty</a></th>
          <th>Purchase</th>
          <th><a href="{{ $sortLink('selling_price') }}" class="text-dark text-decoration-none">Selling</a></th>
          <th>Status</th><th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
      @forelse($products as $p)
        <tr>
          <td>{{ $p->product_code }}</td>
          <td class="fw-semibold">
            <div class="d-flex align-items-center gap-2">
              <div class="border rounded-2 bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 36px; height: 36px;">
                @if($p->image_url)
                  <img src="{{ $p->image_url }}" alt="{{ $p->name }}" class="w-100 h-100 object-fit-contain p-1">
                @else
                  <i class="bi {{ $p->placeholder_icon }} text-secondary"></i>
                @endif
              </div>
              <span>{{ $p->name }}</span>
            </div>
          </td>
          <td>{{ $p->category->name }}</td>
          <td>{{ $p->brand->name }}</td>
          <td>{{ $p->model }}</td>
          <td><a href="{{ route('products.show',$p) }}#serials">{{ $p->serials->first()?->serial_number ?? '—' }}
              @if($p->serials->count()>1)<span class="badge bg-secondary">+{{ $p->serials->count()-1 }}</span>@endif</a></td>
          <td>
            <code>{{ $p->barcode }}</code>
            <span class="badge text-bg-{{ \App\Services\BarcodeService::badgeFor($p->primary_barcode_type) }}">{{ $p->primary_barcode_label }}</span>
            @if($p->barcodes->count() > 1)
              <span class="badge bg-secondary" title="{{ $p->barcodes->pluck('barcode')->implode(', ') }}">+{{ $p->barcodes->count() - 1 }}</span>
            @endif
          </td>
          <td>{{ $p->quantity }}</td>
          <td>₱{{ number_format($p->purchase_price,2) }}</td>
          <td>₱{{ number_format($p->selling_price,2) }}</td>
          <td><span class="badge text-bg-{{ $p->status_badge }}">{{ $p->stock_status }}</span></td>
          <td class="text-end text-nowrap">
            <a href="{{ route('products.show',$p) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
            <a href="{{ route('products.show',$p) }}#history" class="btn btn-sm btn-outline-secondary" title="Stock history"><i class="bi bi-clock-history"></i></a>
            <a href="{{ route('stock.create', ['product' => $p->id]) }}" class="btn btn-sm btn-outline-success" title="Record stock"><i class="bi bi-arrow-left-right"></i></a>
            <a href="{{ route('products.edit',$p) }}" class="btn btn-sm btn-outline-dark" title="Edit"><i class="bi bi-pencil"></i></a>
            <button class="btn btn-sm btn-outline-danger" title="Delete"
                    data-bs-toggle="modal" data-bs-target="#deleteModal"
                    data-action="{{ route('products.destroy',$p) }}" data-name="{{ $p->name }}">
              <i class="bi bi-trash"></i></button>
          </td>
        </tr>
      @empty
        <tr><td colspan="12" class="text-center text-muted py-4">No products found.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-footer bg-white">{{ $products->links('pagination::bootstrap-5') }}</div>
</div>

{{-- Delete confirmation --}}
<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content">
    @csrf @method('DELETE')
    <div class="modal-header"><h5 class="modal-title">Delete product?</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">You are about to delete <strong id="delName"></strong>. Its stock history will be kept.</div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete</button></div>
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
