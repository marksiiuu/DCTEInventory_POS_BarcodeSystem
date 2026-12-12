@extends('layouts.app')
@section('title', 'PC Bundles')
@section('content')

<div class="page-header">
  <div>
    <h4 class="page-title">PC Bundles</h4>
    <span class="page-subtitle">Pre-configured PC builds backed dynamically by live component inventory</span>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="{{ route('products.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-seam me-1"></i>Components</a>
    <a href="{{ route('bundles.create') }}" class="btn btn-sm btn-dcte"><i class="bi bi-plus-lg me-1"></i>Create PC Bundle</a>
  </div>
</div>

<form class="card card-body mb-3" method="GET" action="{{ route('bundles.index') }}">
  <div class="row g-2 align-items-end">
    <div class="col-12 col-md-4">
      <label class="form-label small fw-semibold mb-1">Search</label>
      <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search bundle name, code, or included component...">
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label small fw-semibold mb-1">Condition</label>
      <select name="condition" class="form-select form-select-sm">
        <option value="">All Conditions</option>
        @foreach(\App\Models\PcBundle::CONDITIONS as $val => $lbl)
          <option value="{{ $val }}" @selected(request('condition') === $val)>{{ $lbl }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label small fw-semibold mb-1">Status</label>
      <select name="status" class="form-select form-select-sm">
        <option value="">All Active &amp; Inactive</option>
        <option value="active" @selected(request('status') === 'active')>Enabled</option>
        <option value="inactive" @selected(request('status') === 'inactive')>Disabled</option>
        <option value="archived" @selected(request('status') === 'archived')>Archived ({{ $archivedCount }})</option>
      </select>
    </div>
    <div class="col-12 col-md-2 d-flex gap-2">
      <button type="submit" class="btn btn-sm btn-dark flex-fill">Filter</button>
      <a href="{{ route('bundles.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
    </div>
  </div>
</form>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle report-table mb-0">
      <thead class="table-light">
        <tr>
          <th>Code</th>
          <th>PC Bundle</th>
          <th>Condition</th>
          <th>Components</th>
          <th class="text-end">Parts Total</th>
          <th class="text-end">Bundle Price</th>
          <th class="text-end">Buildable</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($bundles as $b)
          @php $buildable = $b->available_quantity; @endphp
          <tr>
            <td class="font-monospace small text-muted text-nowrap">{{ $b->bundle_code }}</td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="border rounded-2 bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 40px; height: 40px;">
                  @if($b->image_url)
                    <img src="{{ $b->image_url }}" alt="{{ $b->name }}" class="w-100 h-100 object-fit-contain p-1">
                  @else
                    <i class="bi bi-pc-display text-secondary"></i>
                  @endif
                </div>
                <div>
                  <div class="fw-semibold">{{ $b->name }}</div>
                  <div class="small text-muted">{{ $b->items->count() }} {{ Str::plural('component', $b->items->count()) }}</div>
                </div>
              </div>
            </td>
            <td class="text-nowrap">
              <span class="badge {{ $b->is_pre_owned ? 'bg-warning text-dark' : 'text-bg-light border' }}">{{ $b->condition_label }}</span>
            </td>
            <td class="small text-muted" style="max-width: 280px;">
              @foreach($b->items->take(3) as $item)
                <div>{{ $item->quantity }}x {{ $item->product?->name ?? 'Deleted item' }}</div>
              @endforeach
              @if($b->items->count() > 3)
                <span class="badge text-bg-light border mt-1">+{{ $b->items->count() - 3 }} more</span>
              @endif
            </td>
            <td class="text-end text-muted text-nowrap">{{ $currency }}{{ number_format($b->component_retail_total, 2) }}</td>
            <td class="text-end fw-bold text-nowrap">
              {{ $currency }}{{ number_format($b->selling_price, 2) }}
              @if($b->savings_amount > 0)
                <div class="small text-success fw-normal">Save {{ $currency }}{{ number_format($b->savings_amount, 2) }}</div>
              @endif
            </td>
            <td class="text-end fw-bold">{{ number_format($buildable) }}</td>
            <td class="text-nowrap">
              @if($isArchived)
                <span class="badge text-bg-secondary">Archived</span>
              @else
                <span class="badge text-bg-{{ $b->status_badge }}">{{ $b->stock_status }}</span>
              @endif
            </td>
            <td class="text-end text-nowrap">
              @if($isArchived)
                <form method="POST" action="{{ route('bundles.restore', $b->id) }}" class="d-inline">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-counterclockwise me-1"></i>Restore</button>
                </form>
                @if(auth()->user()?->hasAnyRole(['Admin', 'Manager']))
                  <form method="POST" action="{{ route('bundles.force-destroy', $b->id) }}" class="d-inline" onsubmit="return confirm('Permanently delete {{ $b->name }}?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                  </form>
                @endif
              @else
                <a href="{{ route('bundles.show', $b) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                <a href="{{ route('bundles.edit', $b) }}" class="btn btn-sm btn-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                <form method="POST" action="{{ route('bundles.destroy', $b) }}" class="d-inline" onsubmit="return confirm('Archive {{ $b->name }}?')">
                  @csrf @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-outline-warning" title="Archive"><i class="bi bi-archive"></i></button>
                </form>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="9" class="text-center text-muted py-5">No PC bundles yet. Create one to sell custom packages backed by live component stock.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($bundles->hasPages())
    <div class="card-footer bg-white px-4 py-3">{{ $bundles->links('pagination::bootstrap-5') }}</div>
  @endif
</div>
@endsection
