@extends('layouts.app')
@section('title', 'Inventory Reports')

@section('content')
<div class="page-header mb-4">
  <div>
    <h4 class="page-title">Inventory Reports</h4>
    <span class="page-subtitle">Stock valuation, category breakdown, restock alerts, and stock movements</span>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <a href="{{ route('reports.inventory', ['export' => 'csv']) }}" class="btn btn-sm btn-outline-success">
      <i class="bi bi-file-earmark-spreadsheet me-1"></i> Export CSV
    </a>
    <a href="{{ route('reports.inventory', array_merge(request()->only('from', 'to', 'movement_type'), ['export' => 'pdf'])) }}" class="btn btn-sm btn-outline-danger">
      <i class="bi bi-file-earmark-pdf me-1"></i> Export PDF
    </a>
  </div>
</div>

<!-- KPI Summary -->
<section class="mb-4 pb-2">
  <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 g-lg-4">
    <div class="col">
      <div class="card card-body h-100 p-4">
        <small class="text-muted text-uppercase fw-semibold" style="font-size:.72rem; letter-spacing:.04em;">Total SKUs</small>
        <div class="fs-3 fw-bold mt-2">{{ number_format($kpis['total_skus']) }}</div>
        <small class="text-muted mt-1">{{ number_format($kpis['brand_new_skus']) }} new · {{ number_format($kpis['pre_owned_skus']) }} pre-owned</small>
      </div>
    </div>
    <div class="col">
      <div class="card card-body h-100 p-4">
        <small class="text-muted text-uppercase fw-semibold" style="font-size:.72rem; letter-spacing:.04em;">Total Units</small>
        <div class="fs-3 fw-bold mt-2">{{ number_format($kpis['total_units']) }}</div>
        <small class="text-muted mt-1">Units currently on hand</small>
      </div>
    </div>
    <div class="col">
      <div class="card card-body h-100 p-4">
        <small class="text-muted text-uppercase fw-semibold" style="font-size:.72rem; letter-spacing:.04em;">Retail Valuation</small>
        <div class="fs-3 fw-bold text-primary mt-2">{{ $currency }}{{ number_format($kpis['retail_value'], 2) }}</div>
        <small class="text-muted mt-1">At selling price</small>
      </div>
    </div>
    <div class="col">
      <div class="card card-body h-100 p-4 border-start border-4 border-danger">
        <small class="text-muted text-uppercase fw-semibold" style="font-size:.72rem; letter-spacing:.04em;">Low / Out of Stock</small>
        <div class="fs-3 fw-bold text-danger mt-2">{{ number_format($kpis['low_or_out']) }}</div>
        <small class="text-muted mt-1">At or below threshold</small>
      </div>
    </div>
  </div>
</section>

<!-- Restock Alerts -->
<section class="mb-4 pb-2">
  <div class="card">
    <div class="card-header bg-white px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <div class="fw-semibold text-danger">Restock Alerts (At or Below Threshold)</div>
        <small class="text-muted">Items ordered by lowest available quantity first</small>
      </div>
      <span class="badge text-bg-danger-subtle text-danger border border-danger-subtle px-3 py-2">{{ number_format($restockAlerts->total()) }} items</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle report-table mb-0">
        <thead class="table-light">
          <tr>
            <th>Code</th>
            <th>Product</th>
            <th class="text-end">Qty</th>
            <th class="text-end">Threshold</th>
            <th>Status</th>
            <th class="text-end">Action</th>
          </tr>
        </thead>
        <tbody>
          @forelse($restockAlerts as $p)
            <tr>
              <td class="font-monospace small text-muted text-nowrap">{{ $p->product_code }}</td>
              <td>
                <div class="fw-semibold">
                  {{ $p->name }}
                  @if($p->is_pre_owned)
                    <span class="badge bg-warning text-dark ms-1" style="font-size:.65rem;">PRE-OWNED</span>
                  @endif
                </div>
                @if($p->category)
                  <div class="small text-muted">{{ $p->category->name }}</div>
                @endif
              </td>
              <td class="text-end fw-bold">{{ $p->quantity }}</td>
              <td class="text-end text-muted">{{ $p->low_stock_threshold }}</td>
              <td class="text-nowrap"><span class="badge bg-{{ $p->status_badge }}">{{ $p->stock_status }}</span></td>
              <td class="text-end text-nowrap">
                <a href="{{ route('stock.create', ['product' => $p->id, 'type' => 'in']) }}" class="btn btn-sm btn-outline-primary">Restock</a>
              </td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-center text-muted py-5">All products are sufficiently stocked!</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($restockAlerts->hasPages())
      <div class="card-footer bg-white px-4 py-3">
        {{ $restockAlerts->links('pagination::bootstrap-5') }}
      </div>
    @endif
  </div>
</section>

<!-- Valuation by Category -->
@php $totalRetail = max(1, (float) $kpis['retail_value']); @endphp
<section class="mb-4 pb-2">
  <div class="card">
    <div class="card-header bg-white px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <div class="fw-semibold">Valuation by Category</div>
        <small class="text-muted">Inventory breakdown and retail share per category</small>
      </div>
      <span class="badge text-bg-light border px-3 py-2">{{ number_format(count($categoryBreakdown)) }} categories</span>
    </div>
    <div class="table-responsive">
      <table class="table table-hover align-middle report-table mb-0">
        <thead class="table-light">
          <tr>
            <th>Category</th>
            <th class="text-end">SKUs</th>
            <th class="text-end">Units</th>
            <th style="min-width: 180px;">Value Share</th>
            <th class="text-end">Retail Value</th>
          </tr>
        </thead>
        <tbody>
          @foreach($categoryBreakdown as $cat)
            @php $pct = $kpis['retail_value'] > 0 ? round(($cat['retail_value'] / $totalRetail) * 100, 1) : 0; @endphp
            <tr>
              <td class="fw-semibold">{{ $cat['name'] }}</td>
              <td class="text-end text-muted">{{ number_format($cat['skus']) }}</td>
              <td class="text-end">{{ number_format($cat['units']) }}</td>
              <td>
                <div class="d-flex align-items-center gap-2">
                  <div class="progress flex-grow-1" style="height: 7px;">
                    <div class="progress-bar" style="width: {{ min(100, $pct) }}%; background: var(--dcte-gradient);"></div>
                  </div>
                  <span class="small text-muted text-nowrap" style="width: 44px;">{{ $pct }}%</span>
                </div>
              </td>
              <td class="text-end fw-bold">{{ $currency }}{{ number_format($cat['retail_value'], 2) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</section>

<!-- Stock Movements -->
<section id="stockMovementsSection">
  <div class="card">
    <div class="card-header bg-white px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div>
        <div class="fw-semibold">Stock Movements</div>
        <small class="text-muted">Incoming deliveries, outgoing removals, and stock counts ({{ $from }} to {{ $to }})</small>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="badge text-bg-success-subtle text-success border border-success-subtle px-3 py-2">
          In: +{{ number_format($movementSummary['in_units']) }}
        </span>
        <span class="badge text-bg-danger-subtle text-danger border border-danger-subtle px-3 py-2">
          Out: -{{ number_format($movementSummary['out_units']) }}
        </span>
        @php $net = $movementSummary['net_units']; @endphp
        <span class="badge text-bg-light border px-3 py-2">
          Net: {{ $net > 0 ? '+' . number_format($net) : number_format($net) }} ({{ number_format($movementSummary['total']) }})
        </span>
        <a href="{{ route('reports.inventory', array_merge(request()->only('from', 'to', 'movement_type'), ['export' => 'movements_csv'])) }}" class="btn btn-sm btn-outline-success">
          <i class="bi bi-file-earmark-spreadsheet me-1"></i> Movements CSV
        </a>
      </div>
    </div>

    <div class="px-4 py-3 border-bottom bg-light-subtle">
      <form method="GET" action="{{ route('reports.inventory') }}#stockMovementsSection" class="row g-2 align-items-end">
        <div class="col-6 col-md-3">
          <label class="form-label small fw-semibold mb-1">From Date</label>
          <input type="date" name="from" value="{{ $from }}" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small fw-semibold mb-1">To Date</label>
          <input type="date" name="to" value="{{ $to }}" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small fw-semibold mb-1">Movement Type</label>
          <select name="movement_type" class="form-select form-select-sm">
            <option value="">All Types</option>
            @foreach(\App\Models\StockMovement::TYPE_LABELS as $value => $label)
              <option value="{{ $value }}" @selected($movementType === $value)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-6 col-md-3 d-flex gap-2">
          <button type="submit" class="btn btn-sm btn-dark flex-grow-1">Apply</button>
          <a href="{{ route('reports.inventory') }}#stockMovementsSection" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
      </form>
      @if($errors->has('from') || $errors->has('to') || $errors->has('movement_type'))
        <div class="text-danger small mt-2">{{ $errors->first('from') ?: ($errors->first('to') ?: $errors->first('movement_type')) }}</div>
      @endif
    </div>

    <div class="table-responsive">
      <table class="table table-hover align-middle report-table mb-0">
        <thead class="table-light">
          <tr>
            <th>Date</th>
            <th>Reference</th>
            <th>Product</th>
            <th>Type</th>
            <th class="text-end">Change</th>
            <th class="text-end">Before → After</th>
            <th>Reason</th>
            <th>Employee</th>
          </tr>
        </thead>
        <tbody>
          @forelse($stockMovements as $m)
            <tr>
              <td class="small text-muted text-nowrap">{{ $m->created_at->format('M d, Y h:i A') }}</td>
              <td class="text-nowrap"><code>{{ $m->reference }}</code></td>
              <td>
                @if($m->product)
                  @include('stock._product-link', ['product' => $m->product])
                  <div class="small text-muted font-monospace">{{ $m->product->product_code }}</div>
                @else
                  <span class="text-muted">Deleted product</span>
                @endif
              </td>
              <td class="text-nowrap"><span class="badge text-bg-{{ $m->type_badge }}">{{ $m->type_label }}</span></td>
              <td class="text-end fw-semibold text-nowrap {{ $m->delta_class }}">{{ $m->delta_label }}</td>
              <td class="text-end text-nowrap">{{ $m->balance_before ?? '—' }} → {{ $m->balance_after }}</td>
              <td class="small">{{ $m->reason ?: '—' }}</td>
              <td class="small text-nowrap">{{ $m->user?->name ?? 'System' }}</td>
            </tr>
          @empty
            <tr><td colspan="8" class="text-center text-muted py-5">No stock movements found in this date range.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if($stockMovements->hasPages())
      <div class="card-footer bg-white px-4 py-3">
        {{ $stockMovements->fragment('stockMovementsSection')->links('pagination::bootstrap-5') }}
      </div>
    @endif
  </div>
</section>
@endsection
