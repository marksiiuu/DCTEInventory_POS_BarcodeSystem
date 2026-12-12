@extends('layouts.app')
@section('title', $plural)
@section('content')

<div class="page-header">
  <div>
    <h4 class="page-title">{{ $plural }}</h4>
    <span class="page-subtitle">Organize inventory {{ strtolower($plural) }} used across products and reports</span>
  </div>
  <a href="{{ route('products.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Inventory</a>
</div>

<div class="row g-4 align-items-start">
  <div class="col-lg-4">
    <form method="POST" action="{{ route($routeBase . '.store') }}" class="card card-body mb-3">
      @csrf
      <h6 class="fw-bold mb-2">Add a {{ strtolower($label) }}</h6>
      <label class="form-label small fw-semibold text-muted" for="new-name">{{ $label }} Name</label>
      <div class="input-group mb-2">
        <input id="new-name" name="name" value="{{ old('name') }}" maxlength="100" class="form-control @error('name') is-invalid @enderror" placeholder="e.g. {{ $label === 'Category' ? 'Graphics Card' : 'ASUS ROG' }}" required>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <button type="submit" class="btn btn-dcte w-100">
        <i class="bi bi-plus-lg me-1"></i>Add {{ strtolower($label) }}
      </button>
    </form>

    <div class="card card-body">
      <div class="row g-2 text-center">
        <div class="col-6">
          <div class="p-3 rounded-3 bg-light">
            <div class="small text-muted">Total {{ $plural }}</div>
            <div class="fs-4 fw-bold">{{ number_format($items->count()) }}</div>
          </div>
        </div>
        <div class="col-6">
          <div class="p-3 rounded-3 bg-light">
            <div class="small text-muted">Assigned Products</div>
            <div class="fs-4 fw-bold">{{ number_format($items->sum('products_count')) }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header bg-white px-4 py-3 d-flex justify-content-between align-items-center">
        <span class="fw-semibold">All {{ $plural }}</span>
        <span class="badge text-bg-light border">{{ number_format($items->count()) }} items</span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th class="ps-4">{{ $label }}</th>
              <th class="text-end">Products</th>
              <th class="text-end pe-4">Actions</th>
            </tr>
          </thead>
          <tbody>
          @forelse($items as $item)
            <tr>
              <td class="ps-4 fw-semibold">{{ $item->name }}</td>
              <td class="text-end">
                <span class="badge text-bg-light border text-dark">{{ number_format($item->products_count) }}</span>
              </td>
              <td class="text-end text-nowrap pe-4">
                <button type="button" class="btn btn-sm btn-secondary" title="Rename" data-bs-toggle="modal" data-bs-target="#renameModal"
                        data-action="{{ route($routeBase . '.update', $item->id) }}" data-name="{{ $item->name }}">
                  <i class="bi bi-pencil me-1"></i>Rename
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger" title="Delete" data-bs-toggle="modal" data-bs-target="#deleteModal"
                        data-action="{{ route($routeBase . '.destroy', $item->id) }}" data-name="{{ $item->name }}">
                  <i class="bi bi-trash"></i>
                </button>
              </td>
            </tr>
          @empty
            <tr><td colspan="3" class="text-center text-muted py-5">No {{ strtolower($plural) }} yet. Add the first one on the left.</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="renameModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content bg-white">
    @csrf @method('PATCH')
    <div class="modal-header"><h5 class="modal-title">Rename {{ strtolower($label) }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><input name="name" id="renameInput" maxlength="100" class="form-control" required></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-dcte">Save name</button></div>
  </form></div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content bg-white">
    @csrf @method('DELETE')
    <div class="modal-header"><h5 class="modal-title">Delete {{ strtolower($label) }}?</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">You are about to delete <strong id="delName"></strong>. This only works when no product uses it.</div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Delete</button></div>
  </form></div>
</div>

@push('scripts')
<script>
  document.getElementById('renameModal').addEventListener('show.bs.modal', e => {
    e.target.querySelector('form').action = e.relatedTarget.dataset.action;
    document.getElementById('renameInput').value = e.relatedTarget.dataset.name;
  });
  document.getElementById('deleteModal').addEventListener('show.bs.modal', e => {
    e.target.querySelector('form').action = e.relatedTarget.dataset.action;
    document.getElementById('delName').textContent = e.relatedTarget.dataset.name;
  });
</script>
@endpush
@endsection
