@extends('layouts.app')
@section('title', 'Sales Transactions')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h4 class="mb-0 fw-bold">Sales Transactions</h4>
    <small class="text-muted">Completed POS orders and printable receipts</small>
  </div>
  <a href="{{ route('pos.index') }}" class="btn btn-sm text-white fw-semibold" style="background: linear-gradient(135deg, #D82197, #9D2BBD);">
    <i class="bi bi-cart-plus me-1"></i> New Sale
  </a>
</div>

<div class="row g-3 mb-4">
  <div class="col-md-4">
    <div class="card card-body">
      <small class="text-muted">Today's Revenue</small>
      <div class="fs-4 fw-bold">{{ $currency }}{{ number_format($summary['today_total'], 2) }}</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-body">
      <small class="text-muted">Today's Transactions</small>
      <div class="fs-4 fw-bold">{{ number_format($summary['today_count']) }}</div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card card-body">
      <small class="text-muted">All-Time Sales</small>
      <div class="fs-4 fw-bold">{{ $currency }}{{ number_format($summary['all_total'], 2) }}</div>
    </div>
  </div>
</div>

<div class="card card-body mb-3">
  <form method="GET" class="row g-2 align-items-end">
    <div class="col-md-3">
      <label class="form-label small fw-semibold">Search</label>
      <input name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Invoice # or customer">
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Status</label>
      <select name="status" class="form-select form-select-sm">
        <option value="">All</option>
        <option value="completed" @selected(request('status') === 'completed')>Completed</option>
        <option value="voided" @selected(request('status') === 'voided')>Voided</option>
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">Payment</label>
      <select name="payment_method" class="form-select form-select-sm">
        <option value="">All</option>
        @foreach(['cash' => 'Cash', 'gcash' => 'GCash', 'card' => 'Card', 'bank_transfer' => 'Bank Transfer'] as $k => $lbl)
          <option value="{{ $k }}" @selected(request('payment_method') === $k)>{{ $lbl }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-md-2">
      <label class="form-label small fw-semibold">From</label>
      <input type="date" name="from" value="{{ request('from') }}" class="form-control form-control-sm">
    </div>
    <div class="col-md-1">
      <label class="form-label small fw-semibold">To</label>
      <input type="date" name="to" value="{{ request('to') }}" class="form-control form-control-sm">
    </div>
    <div class="col-md-2 d-flex gap-1">
      <button class="btn btn-sm btn-primary flex-grow-1">Filter</button>
      <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
    </div>
  </form>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th>Invoice #</th>
          <th>Date</th>
          <th>Customer</th>
          <th>Items</th>
          <th>Payment</th>
          <th>Status</th>
          <th>Total</th>
          <th>Cashier</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($sales as $sale)
          <tr>
            <td class="font-monospace fw-semibold">{{ $sale->invoice_number }}</td>
            <td class="small text-muted">{{ $sale->created_at->format('M d, Y h:i A') }}</td>
            <td>{{ $sale->customer_name }}</td>
            <td>{{ $sale->items_count }}</td>
            <td><span class="badge text-bg-light border text-uppercase">{{ str_replace('_', ' ', $sale->payment_method) }}</span></td>
            <td>
              @if($sale->isVoided())
                <span class="badge bg-danger">VOIDED</span>
              @else
                <span class="badge bg-success">Completed</span>
              @endif
            </td>
            <td class="fw-bold {{ $sale->isVoided() ? 'text-decoration-line-through text-muted' : '' }}">{{ $currency }}{{ number_format($sale->total, 2) }}</td>
            <td class="small text-muted">{{ $sale->user?->name ?? 'System' }}</td>
            <td class="text-end">
              <a href="{{ route('sales.show', $sale) }}" class="btn btn-sm btn-outline-primary">
                <i class="bi bi-printer me-1"></i> Receipt
              </a>
            </td>
          </tr>
        @empty
          <tr><td colspan="8" class="text-center text-muted py-4">No sales transactions recorded yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($sales->hasPages())
    <div class="card-footer bg-white">{{ $sales->links() }}</div>
  @endif
</div>
@endsection
