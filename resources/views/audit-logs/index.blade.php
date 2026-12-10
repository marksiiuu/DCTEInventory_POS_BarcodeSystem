@extends('layouts.app')
@section('title', 'Audit Logs')

@section('content')
<div class="page-header">
  <div>
    <h4 class="page-title">Audit Logs</h4>
    <span class="page-subtitle">System-wide activity trail across POS, Inventory, Users, and Settings</span>
  </div>
</div>

<div class="card card-body mb-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-12 col-md-3">
      <label class="form-label small fw-semibold mb-1">Search</label>
      <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search description...">
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-semibold mb-1">Module</label>
      <select name="module" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach($modules as $m)
          <option value="{{ $m }}" @selected(request('module') === $m)>{{ $m }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-semibold mb-1">Action</label>
      <select name="action" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach($actions as $a)
          <option value="{{ $a }}" @selected(request('action') === $a)>{{ $a }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-6 col-md-2">
      <label class="form-label small fw-semibold mb-1">From</label>
      <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
    </div>
    <div class="col-6 col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-sm btn-dark flex-grow-1">Filter</button>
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
          </tr>
        @empty
          <tr><td colspan="5" class="text-center text-muted py-4">No audit logs recorded yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($logs->hasPages())
    <div class="card-footer bg-white">{{ $logs->links('pagination::bootstrap-5') }}</div>
  @endif
</div>
@endsection
