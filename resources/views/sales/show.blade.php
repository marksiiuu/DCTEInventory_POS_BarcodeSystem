@extends('layouts.app')
@section('title', 'Receipt ' . $sale->invoice_number)

@push('styles')
<style>
  @media print {
    #sidebar, header.topbar, .no-print { display: none !important; }
    main { padding: 0 !important; }
    .receipt-card { box-shadow: none !important; border: 1px solid #ddd !important; }
  }
</style>
@endpush

@section('content')
@php $currency = $settings['currency_symbol'] ?? '₱'; @endphp

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
  <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i> Back to Sales
  </a>
  <div class="d-flex gap-2">
    <a href="{{ route('pos.index') }}" class="btn btn-sm btn-outline-primary">New Sale</a>
    <button onclick="window.print()" class="btn btn-sm text-white fw-semibold" style="background: linear-gradient(135deg, #D82197, #9D2BBD);">
      <i class="bi bi-printer me-1"></i> Print Receipt
    </button>
  </div>
</div>

<div class="card receipt-card mx-auto" style="max-width: 680px;">
  <div class="card-body p-4 p-md-5">
    <div class="text-center border-bottom pb-3 mb-4">
      <h4 class="fw-bold mb-1">{{ $settings['company_name'] ?? 'DCTE' }}</h4>
      <div class="text-muted small">{{ $settings['branch_name'] ?? '' }} · {{ $settings['company_address'] ?? '' }}</div>
      <div class="text-muted small">{{ $settings['company_phone'] ?? '' }}</div>
    </div>

    <div class="row g-2 small mb-4">
      <div class="col-6">
        <div class="text-muted">Invoice Number</div>
        <div class="fw-bold font-monospace">{{ $sale->invoice_number }}</div>
      </div>
      <div class="col-6 text-end">
        <div class="text-muted">Date &amp; Time</div>
        <div class="fw-semibold">{{ $sale->created_at->format('M d, Y h:i A') }}</div>
      </div>
      <div class="col-6">
        <div class="text-muted">Customer</div>
        <div class="fw-semibold">{{ $sale->customer_name }}</div>
      </div>
      <div class="col-6 text-end">
        <div class="text-muted">Cashier</div>
        <div class="fw-semibold">{{ $sale->user?->name ?? 'System' }}</div>
      </div>
    </div>

    <table class="table table-sm align-middle mb-4">
      <thead class="table-light">
        <tr>
          <th>Item</th>
          <th class="text-center">Qty</th>
          <th class="text-end">Price</th>
          <th class="text-end">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        @foreach($sale->items as $item)
          <tr>
            <td>
              <div class="fw-semibold">{{ $item->product_name }}</div>
              <div class="text-muted small font-monospace">
                {{ $item->product_code }}
                @if($item->serial_number) · SN: {{ $item->serial_number }} @endif
              </div>
            </td>
            <td class="text-center">{{ $item->quantity }}</td>
            <td class="text-end">{{ $currency }}{{ number_format($item->unit_price, 2) }}</td>
            <td class="text-end fw-semibold">{{ $currency }}{{ number_format($item->subtotal, 2) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <div class="ms-auto" style="max-width: 280px;">
      <div class="d-flex justify-content-between small mb-1">
        <span class="text-muted">Subtotal</span>
        <span>{{ $currency }}{{ number_format($sale->subtotal, 2) }}</span>
      </div>
      <div class="d-flex justify-content-between small mb-1">
        <span class="text-muted">Discount</span>
        <span>-{{ $currency }}{{ number_format($sale->discount, 2) }}</span>
      </div>
      <div class="d-flex justify-content-between small mb-1">
        <span class="text-muted">Tax</span>
        <span>{{ $currency }}{{ number_format($sale->tax, 2) }}</span>
      </div>
      <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2 mt-2">
        <span>Total</span>
        <span>{{ $currency }}{{ number_format($sale->total, 2) }}</span>
      </div>
      <div class="d-flex justify-content-between small mt-2">
        <span class="text-muted">Paid ({{ strtoupper(str_replace('_', ' ', $sale->payment_method)) }})</span>
        <span>{{ $currency }}{{ number_format($sale->amount_paid, 2) }}</span>
      </div>
      <div class="d-flex justify-content-between small">
        <span class="text-muted">Change</span>
        <span>{{ $currency }}{{ number_format($sale->change_amount, 2) }}</span>
      </div>
    </div>

    <div class="text-center text-muted small border-top pt-3 mt-4">
      {{ $settings['receipt_footer'] ?? 'Thank you for your business!' }}
    </div>
  </div>
</div>
@endsection
