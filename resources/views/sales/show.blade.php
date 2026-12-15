@extends('layouts.app')
@section('title', 'Receipt ' . $sale->invoice_number)

@push('styles')
<style>
  .receipt-card {
    font-size: 16px;
  }
  .receipt-card h4 {
    font-size: 24px;
  }
  .receipt-card .small,
  .receipt-card small {
    font-size: 14px;
  }
  .receipt-card .fs-5 {
    font-size: 20px !important;
  }
  .receipt-card .table {
    font-size: 14px;
  }
  .receipt-card .table > thead th {
    font-size: 13px;
    text-transform: none;
    letter-spacing: normal;
  }
  .receipt-card .receipt-badge { font-size: 10.5px; }
  .receipt-card .receipt-note { font-size: 12px; }
  .receipt-totals { max-width: 320px; }
  @media print {
    html, body {
      font-size: 16px !important;
      background: #fff !important;
    }
    #sidebar, header.topbar, .no-print { display: none !important; }
    main { padding: 0 !important; }
    .receipt-card {
      box-shadow: none !important;
      border: 1px solid #ddd !important;
      font-size: 16px !important;
    }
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
    @if(!$sale->isVoided() && auth()->user()?->hasAnyRole(['Admin', 'Manager']))
      <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#voidSaleModal">
        <i class="bi bi-arrow-counterclockwise me-1"></i> Void / Return
      </button>
    @endif
    <button type="button" onclick="window.print()" class="btn btn-sm btn-dcte">
      <i class="bi bi-printer me-1"></i> Print Receipt
    </button>
  </div>
</div>

@if($sale->isVoided())
  <div class="alert alert-danger mx-auto mb-3" style="max-width: 680px;">
    <div class="fw-bold"><i class="bi bi-x-octagon me-1"></i> This sale was VOIDED &amp; RETURNED</div>
    <div class="small mt-1">
      Reason: <strong>{{ $sale->void_reason }}</strong> ·
      By {{ $sale->voidedBy?->name ?? 'System' }} on {{ $sale->voided_at?->format('M d, Y h:i A') }}
    </div>
  </div>
@endif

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
          <th class="text-end">Original</th>
          <th class="text-end">Final</th>
        </tr>
      </thead>
      <tbody>
        @foreach($sale->items as $item)
          @php
            $wStart = $item->warranty_start_date?->format('M d, Y') ?? $sale->created_at->format('M d, Y');
            $wExpiry = $item->warranty_expires_at ?? $item->warranty_end_date;
          @endphp
          <tr>
            <td>
              <div class="fw-semibold d-flex flex-wrap align-items-center gap-1">
                <span>{{ $item->product_name }}</span>
                @if($item->pc_bundle_id || !empty($item->bundle_components))
                  <span class="badge text-bg-primary receipt-badge">PC BUNDLE</span>
                @endif
                @if($item->condition === 'pre_owned')
                  <span class="badge bg-warning text-dark receipt-badge">PRE-OWNED</span>
                @endif
                @if($item->isOverridden())
                  <span class="badge text-bg-info receipt-badge">PRICE ADJUSTED</span>
                @endif
              </div>
              <div class="text-muted small font-monospace">
                {{ $item->product_code }}
              </div>
              @if(!empty($item->bundle_components))
                <div class="text-muted receipt-note">
                  Components: {{ collect($item->bundle_components)->map(fn ($c) => ((int) $item->quantity * (int) ($c['qty_per_bundle'] ?? 1)) . 'x ' . ($c['product_name'] ?? 'Part'))->implode(', ') }}
                </div>
              @endif
              @if($item->isOverridden())
                <div class="text-dark receipt-note">
                  Override: {{ $currency }}{{ number_format($item->effective_unit_price, 2) }} each
                  ({{ $currency }}{{ number_format($item->overridden_subtotal, 2) }})
                  @if(filled($item->override_reason))
                    · Reason: {{ $item->override_reason }}
                  @endif
                </div>
              @endif
              @if($item->has_warranty)
                <div class="text-muted receipt-note mt-1 receipt-warranty-line">
                  <i class="bi bi-shield-check me-1"></i>
                  @if(filled($item->warranty_label))
                    <strong>Warranty: {{ $item->warranty_label }}</strong>
                    @if($item->warranty_days)
                      ({{ (int) $item->warranty_days }} {{ \Illuminate\Support\Str::plural('day', (int) $item->warranty_days) }})
                    @endif
                    · Start: {{ $wStart }}
                    @if($wExpiry)
                      · Valid until {{ $wExpiry->format('M d, Y') }}
                    @endif
                  @else
                    <strong>Warranty</strong>
                  @endif
                  @if(filled($item->warranty_terms))
                    <div>{{ $item->warranty_terms }}</div>
                  @endif
                </div>
              @endif
            </td>
            <td class="text-center">{{ $item->quantity }}</td>
            <td class="text-end text-nowrap">
              {{ $currency }}{{ number_format($item->original_subtotal, 2) }}
              @if($item->quantity > 1 && $item->isOverridden())
                <div class="text-muted receipt-note">({{ $currency }}{{ number_format((float) ($item->original_unit_price ?? $item->unit_price), 2) }} each)</div>
              @endif
            </td>
            <td class="text-end fw-semibold text-nowrap">{{ $currency }}{{ number_format((float) ($item->final_price ?? $item->subtotal), 2) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>

    <div class="ms-auto receipt-totals">
      <div class="d-flex justify-content-between small mb-1">
        <span class="text-muted">Subtotal</span>
        <span>{{ $currency }}{{ number_format($sale->subtotal, 2) }}</span>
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

@if(!$sale->isVoided() && auth()->user()?->hasAnyRole(['Admin', 'Manager']))
  <div class="modal fade no-print" id="voidSaleModal" tabindex="-1">
    <div class="modal-dialog">
      <form method="POST" action="{{ route('sales.void', $sale) }}" class="modal-content">
        @csrf
        <div class="modal-header">
          <h6 class="modal-title fw-bold text-danger">Void / Return {{ $sale->invoice_number }}</h6>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p class="small text-muted">
            Voiding this sale will restore all sold quantities back to inventory.
          </p>
          <label class="form-label small fw-semibold">Reason for Void / Return</label>
          <input name="void_reason" class="form-control" placeholder="e.g. Customer returned item, wrong item scanned..." required>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button class="btn btn-danger">Confirm Void &amp; Restore Stock</button>
        </div>
      </form>
    </div>
  </div>
@endif
@endsection
