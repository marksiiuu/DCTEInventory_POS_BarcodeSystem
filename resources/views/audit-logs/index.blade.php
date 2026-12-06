@extends('layouts.app')
@section('title', 'Audit Logs')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold">Audit Logs</h4>
    <small class="text-muted">System-wide activity trail across POS, Inventory, Users, and Settings</small>
  </div>
</div>

<div class="card card-body mb-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Search</label>
      <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search description...">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Module</label>
      <select name="module" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach($modules as $m)
          <option value="{{ $m }}" @selected(request('module') === $m)>{{ $m }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Action</label>
      <select name="action" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach($actions as $a)
          <option value="{{ $a }}" @selected(request('action') === $a)>{{ $a }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">From</label>
      <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
    </div>
    <div class="col-md-3 d-flex gap-1">
      <button class="btn btn-sm btn-primary flex-grow-1">Filter</button>
      <a href="{{ route('audit-logs.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
    </div>
  </form>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Timestamp</th>
          <th>User</th>
          <th>Module</th>
          <th>Action</th>
          <th>Description</th>
          <th>IP Address</th>
        </tr>
      </thead>
      <tbody>
        @forelse($logs as $log)
          <tr>
            <td class="small text-muted text-nowrap">{{ $log->created_at->format('M d, Y h:i A') }}</td>
            <td class="fw-semibold small">{{ $log->user?->name ?? 'System' }}</td>
            <td><span class="badge text-bg-light border">{{ $log->module }}</span></td>
            <td><span class="badge bg-secondary text-uppercase">{{ $log->action }}</span></td>
            <td class="small">{{ $log->description }}</td>
            <td class="font-monospace small text-muted">{{ $log->ip_address }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted py-4">No audit logs recorded yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($logs->hasPages())
    <div class="card-footer bg-white">{{ $logs->links() }}</div>
  @endif
</div>
@endsection
