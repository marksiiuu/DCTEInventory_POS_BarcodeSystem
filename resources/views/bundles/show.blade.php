@extends('layouts.app')
@section('title', $bundle->name)
@section('content')

<div class="page-header">
  <div>
    <h4 class="page-title d-flex flex-wrap align-items-center gap-2">
      <span>{{ $bundle->name }}</span>
      <span class="badge text-bg-{{ $bundle->status_badge }}">{{ $bundle->stock_status }}</span>
      <span class="badge {{ $bundle->is_pre_owned ? 'bg-warning text-dark' : 'text-bg-light border' }}">{{ $bundle->condition_label }}</span>
    </h4>
    <span class="page-subtitle">{{ $bundle->bundle_code }} · Dynamic buildable qty: {{ $bundle->available_quantity }}</span>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="{{ route('bundles.edit', $bundle) }}" class="btn btn-sm btn-secondary"><i class="bi bi-pencil me-1"></i>Edit Bundle</a>
    <form method="POST" action="{{ route('bundles.destroy', $bundle) }}" class="d-inline" onsubmit="return confirm('Archive this PC bundle?');">
      @csrf @method('DELETE')
      <button type="submit" class="btn btn-sm btn-outline-warning"><i class="bi bi-archive me-1"></i>Archive</button>
    </form>
    <a href="{{ route('bundles.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Back</a>
  </div>
</div>

<div class="row g-4 align-items-start mb-4">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header bg-white px-4 py-3 d-flex justify-content-between align-items-center">
        <span class="fw-semibold">Included Components</span>
        <span class="badge text-bg-light border">{{ $bundle->items->count() }} parts</span>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle report-table mb-0">
          <thead class="table-light">
            <tr>
              <th>Code</th>
              <th>Component</th>
              <th class="text-end">Qty / Bundle</th>
              <th class="text-end">On Hand</th>
              <th class="text-end">Buildable Sets</th>
              <th class="text-end">Line Value</th>
            </tr>
          </thead>
          <tbody>
            @foreach($bundle->items as $item)
              @php
                $prod = $item->product;
                $sets = ($prod && !$prod->trashed() && $item->quantity > 0) ? intdiv((int) $prod->quantity, (int) $item->quantity) : 0;
              @endphp
              <tr>
                <td class="font-monospace small text-muted text-nowrap">{{ $prod?->product_code ?? '—' }}</td>
                <td>
                  @if($prod && !$prod->trashed())
                    <a href="{{ route('products.show', $prod) }}" class="fw-semibold text-decoration-none">{{ $prod->name }}</a>
                  @else
                    <span class="text-danger fw-semibold">{{ $prod?->name ?? 'Missing product' }} (unavailable)</span>
                  @endif
                  <div class="small text-muted">
                    {{ $prod?->category?->name ?? '—' }}
                    @if($prod?->is_pre_owned) · <span class="text-warning-emphasis fw-semibold">Pre-Owned</span> @endif
                  </div>
                </td>
                <td class="text-end fw-semibold">{{ $item->quantity }}</td>
                <td class="text-end">{{ $prod?->quantity ?? 0 }}</td>
                <td class="text-end">
                  <span class="badge text-bg-{{ $sets <= 0 ? 'danger' : ($sets <= 2 ? 'warning' : 'success') }}">{{ $sets }}</span>
                </td>
                <td class="text-end">{{ $currency }}{{ number_format(($prod?->selling_price ?? 0) * $item->quantity, 2) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="card card-body p-4">
      <div class="d-flex align-items-center gap-3 mb-3">
        <div class="border rounded-3 bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 72px; height: 72px;">
          @if($bundle->image_url)
            <img src="{{ $bundle->image_url }}" alt="{{ $bundle->name }}" class="w-100 h-100 object-fit-contain p-1">
          @else
            <i class="bi bi-pc-display fs-2 text-secondary"></i>
          @endif
        </div>
        <div>
          <div class="small text-muted">Package Price</div>
          <div class="fs-4 fw-bold">{{ $currency }}{{ number_format($bundle->selling_price, 2) }}</div>
        </div>
      </div>

      <div class="vstack gap-2 small border-top pt-3">
        <div class="d-flex justify-content-between">
          <span class="text-muted">Parts Retail Total</span>
          <span class="fw-semibold">{{ $currency }}{{ number_format($bundle->component_retail_total, 2) }}</span>
        </div>
        <div class="d-flex justify-content-between">
          <span class="text-muted">Customer Bundle Savings</span>
          <span class="fw-semibold text-success">{{ $currency }}{{ number_format($bundle->savings_amount, 2) }}</span>
        </div>
        <div class="d-flex justify-content-between">
          <span class="text-muted">Buildable Sets Available</span>
          <span class="fw-bold">{{ number_format($bundle->available_quantity) }}</span>
        </div>
        <div class="d-flex justify-content-between">
          <span class="text-muted">POS Visibility</span>
          <span class="fw-semibold">{{ $bundle->is_active ? 'Enabled' : 'Disabled' }}</span>
        </div>
        <div class="d-flex justify-content-between text-end">
          <span class="text-muted">Warranty</span>
          <span class="fw-semibold">
            {{ (int) ($bundle->warranty_days ?? 0) > 0 || filled($bundle->warranty_unit) ? $bundle->warranty_label : 'No warranty' }}
            @if(filled($bundle->warranty_terms))
              <div class="small text-muted fw-normal">{{ $bundle->warranty_terms }}</div>
            @endif
          </span>
        </div>
      </div>

      @if($bundle->description)
        <div class="border-top pt-3 mt-3 small">
          <div class="text-muted mb-1">Description</div>
          <div>{{ $bundle->description }}</div>
        </div>
      @endif
    </div>
  </div>
</div>
@endsection
