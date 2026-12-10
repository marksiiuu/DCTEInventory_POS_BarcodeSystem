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

<form method="POST" action="{{ route($routeBase . '.store') }}" class="card card-body mb-3" style="max-width:560px">
  @csrf
  <label class="form-label small fw-semibold" for="new-name">Add a {{ strtolower($label) }}</label>
  <div class="input-group">
    <input id="new-name" name="name" value="{{ old('name') }}" maxlength="100" class="form-control @error('name') is-invalid @enderror" placeholder="{{ $label }} name" required>
    <button type="submit" class="btn btn-dcte">Add {{ strtolower($label) }}</button>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
  </div>
</form>

<div class="card" style="max-width:560px">
  <table class="table table-hover align-middle mb-0">
    <thead class="table-light"><tr><th>{{ $label }}</th><th class="text-end">Products</th><th class="text-end">Actions</th></tr></thead>
    <tbody>
    @forelse($items as $item)
      <tr>
        <td class="fw-semibold">{{ $item->name }}</td>
        <td class="text-end">{{ $item->products_count }}</td>
        <td class="text-end text-nowrap">
          <button type="button" class="btn btn-sm btn-outline-dark" title="Rename" data-bs-toggle="modal" data-bs-target="#renameModal"
                  data-action="{{ route($routeBase . '.update', $item->id) }}" data-name="{{ $item->name }}"><i class="bi bi-pencil"></i></button>
          <button type="button" class="btn btn-sm btn-outline-danger" title="Delete" data-bs-toggle="modal" data-bs-target="#deleteModal"
                  data-action="{{ route($routeBase . '.destroy', $item->id) }}" data-name="{{ $item->name }}"><i class="bi bi-trash"></i></button>
        </td>
      </tr>
    @empty
      <tr><td colspan="3" class="text-center text-muted py-4">No {{ strtolower($plural) }} yet. Add the first one above.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>

<div class="modal fade" id="renameModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content">
    @csrf @method('PATCH')
    <div class="modal-header"><h5 class="modal-title">Rename {{ strtolower($label) }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><input name="name" id="renameInput" maxlength="100" class="form-control" required></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save name</button></div>
  </form></div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><form method="POST" class="modal-content">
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
