@extends('layouts.app')
@section('title', 'Employee & User Management')

@section('content')
@php
  $roleBadge = fn (string $r) => match ($r) {
    'Admin' => 'danger',
    'Manager' => 'primary',
    'Cashier' => 'success',
    'Inventory Staff' => 'info',
    default => 'secondary',
  };
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold">Employee &amp; User Management</h4>
    <small class="text-muted">Add and manage Admins, Managers, Cashiers, and Inventory Staff</small>
  </div>
  <button class="btn btn-sm text-white fw-semibold" data-bs-toggle="modal" data-bs-target="#createUserModal" style="background: linear-gradient(135deg, #D82197, #9D2BBD);">
    <i class="bi bi-person-plus me-1"></i> Add Employee
  </button>
</div>

<div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Total Employees</small>
    <div class="fs-4 fw-bold">{{ number_format($counts['total']) }}</div>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Admins</small>
    <div class="fs-4 fw-bold text-danger">{{ number_format($counts['admins']) }}</div>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Cashiers</small>
    <div class="fs-4 fw-bold text-success">{{ number_format($counts['cashiers']) }}</div>
  </div></div>
  <div class="col"><div class="card card-body h-100">
    <small class="text-muted">Inventory Staff</small>
    <div class="fs-4 fw-bold text-info">{{ number_format($counts['inventory']) }}</div>
  </div></div>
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
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-5">
      <label class="form-label small fw-semibold">Search</label>
      <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search by name or email...">
    </div>
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Role</label>
      <select name="role" class="form-select form-select-sm">
        <option value="">All Roles</option>
        @foreach(array_keys($roles) as $rName)
          <option value="{{ $rName }}" @selected(request('role') === $rName)>{{ $rName }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-4 d-flex gap-1">
      <button class="btn btn-sm btn-primary">Filter</button>
      <a href="{{ route('users.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
    </div>
  </form>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Employee</th>
          <th>Email</th>
          <th>Role</th>
          <th>Joined</th>
          <th class="text-end">Actions</th>
        </tr>
      </thead>
      <tbody>
        @forelse($users as $user)
          @php $currentRole = $user->role_label; @endphp
          <tr>
            <td class="fw-semibold">
              {{ $user->name }}
              @if($user->id === auth()->id())
                <span class="badge bg-dark ms-1">You</span>
              @endif
            </td>
            <td class="text-muted">{{ $user->email }}</td>
            <td>
              <span class="badge text-bg-{{ $roleBadge($currentRole) }}">{{ $currentRole }}</span>
            </td>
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
                <form method="POST" action="{{ route('users.destroy', $user) }}" class="d-inline" onsubmit="return confirm('Delete employee {{ $user->name }}?')">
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
                  <h6 class="modal-title fw-bold">Edit Employee</h6>
                  <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body vstack gap-3">
                  <div>
                    <label class="form-label small fw-semibold">Full Name</label>
                    <input name="name" value="{{ $user->name }}" class="form-control" required>
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" value="{{ $user->email }}" class="form-control" required>
                  </div>
                  <div>
                    <label class="form-label small fw-semibold">Employee Role</label>
                    <select name="role" class="form-select" required>
                      @foreach($roles as $rName => $rDesc)
                        <option value="{{ $rName }}" @selected($currentRole === $rName)>{{ $rName }} — {{ $rDesc }}</option>
                      @endforeach
                    </select>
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
          <tr><td colspan="5" class="text-center text-muted py-4">No employees found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($users->hasPages())
    <div class="card-footer bg-white">{{ $users->links() }}</div>
  @endif
</div>

<!-- Create Employee Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="{{ route('users.store') }}" class="modal-content">
      @csrf
      <div class="modal-header">
        <h6 class="modal-title fw-bold">Add New Employee</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body vstack gap-3">
        <div>
          <label class="form-label small fw-semibold">Full Name</label>
          <input name="name" class="form-control" placeholder="e.g. Juan Dela Cruz" required>
        </div>
        <div>
          <label class="form-label small fw-semibold">Email</label>
          <input type="email" name="email" class="form-control" placeholder="juan@dcte.com" required>
        </div>
        <div>
          <label class="form-label small fw-semibold">Employee Role</label>
          <select name="role" class="form-select" required>
            @foreach($roles as $rName => $rDesc)
              <option value="{{ $rName }}" @selected($rName === 'Cashier')>{{ $rName }} — {{ $rDesc }}</option>
            @endforeach
          </select>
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
        <button class="btn text-white fw-semibold" style="background: linear-gradient(135deg, #D82197, #9D2BBD);">Create Employee</button>
      </div>
    </form>
  </div>
</div>
@endsection
