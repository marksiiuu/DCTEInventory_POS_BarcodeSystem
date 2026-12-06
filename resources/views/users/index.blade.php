@extends('layouts.app')
@section('title', 'User Management')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold">User Management</h4>
    <small class="text-muted">Manage staff accounts who can access the DCTE system</small>
  </div>
  <button class="btn btn-sm text-white fw-semibold" data-bs-toggle="modal" data-bs-target="#createUserModal" style="background: linear-gradient(135deg, #D82197, #9D2BBD);">
    <i class="bi bi-person-plus me-1"></i> Add User
  </button>
</div>

@if($errors->any())
  <div class="alert alert-danger small">
    <ul class="mb-0 ps-3">
      @foreach($errors->all() as $err)
        <li>{{ $err }}</li>
      @endforeach
    </ul>
  </div>
@endif

<div class="card card-body mb-3">
  <form method="GET" class="row g-2">
    <div class="col-md-5">
      <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search by name or email...">
    </div>
    <div class="col-md-3 d-flex gap-1">
      <button class="btn btn-sm btn-primary">Search</button>
      <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
    </div>
  </form>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Joined</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($users as $user)
          <tr>
            <td class="fw-semibold">
              {{ $user->name }}
              @if($user->id === auth()->id())
                <span class="badge bg-info text-dark ms-1">You</span>
              @endif
            </td>
            <td class="text-muted">{{ $user->email }}</td>
            <td class="small text-muted">{{ $user->created_at?->format('M d, Y') }}</td>
            <td class="text-end">
              <button
                type="button"
                class="btn btn-sm btn-outline-secondary"
                data-bs-toggle="modal"
                data-bs-target="#editUserModal{{ $user->id }}"
              >
                Edit
              </button>
              @if($user->id !== auth()->id())
                <form method="POST" action="{{ route('users.destroy', $user) }}" class="d-inline" onsubmit="return confirm('Delete user {{ $user->name }}?')">
                  @csrf @method('DELETE')
                  <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
              @endif
            </td>
          </tr>

          <!-- Edit Modal -->
          <div class="modal fade" id="editUserModal{{ $user->id }}" tabindex="-1">
            <div class="modal-dialog">
              <form method="POST" action="{{ route('users.update', $user) }}" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                  <h6 class="modal-title fw-bold">Edit User</h6>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body vstack gap-3">
                  <div>
                    <label class="form-label small fw-semibold">Name</label>
                    <input name="name" value="{{ $user->name }}" class="form-control" required>
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" value="{{ $user->email }}" class="form-control" required>
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">New Password (leave blank to keep current)</label>
                    <input type="password" name="password" class="form-control">
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Confirm New Password</label>
                    <input type="password" name="password_confirmation" class="form-control">
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                  <button class="btn btn-primary">Save Changes</button>
                </div>
              </form>
            </div>
          </div>
        @empty
          <tr><td colspan="4" class="text-center text-muted py-4">No users found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($users->hasPages())
    <div class="card-footer bg-white">{{ $users->links() }}</div>
  @endif
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="{{ route('users.store') }}" class="modal-content">
      @csrf
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Add New User</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body vstack gap-3">
        <div>
          <label class="form-label small fw-semibold">Name</label>
          <input name="name" class="form-control" required>
        </div>
        <div>
          <label class="form-label small fw-semibold">Email</label>
          <input type="email" name="email" class="form-control" required>
        </div>
        <div>
          <label class="form-label small fw-semibold">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <div>
          <label class="form-label small fw-semibold">Confirm Password</label>
          <input type="password" name="password_confirmation" class="form-control" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button class="btn text-white fw-semibold" style="background: linear-gradient(135deg, #D82197, #9D2BBD);">Create User</button>
      </div>
    </form>
  </div>
</div>
@endsection
