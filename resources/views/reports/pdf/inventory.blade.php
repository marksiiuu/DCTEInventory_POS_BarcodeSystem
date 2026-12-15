<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Inventory Report</title>
  <style>
    @page { margin: 22px 24px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; line-height: 1.4; }
    .header { border-bottom: 2px solid #9D2BBD; padding-bottom: 10px; margin-bottom: 14px; }
    .title { font-size: 17px; font-weight: bold; color: #0f172a; margin: 0; }
    .meta { color: #64748b; font-size: 9px; margin-top: 3px; }
    .kpi-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 14px; }
    .kpi-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; background: #f8fafc; width: 25%; }
    .kpi-label { color: #64748b; font-size: 8px; text-transform: uppercase; }
    .kpi-value { font-size: 13px; font-weight: bold; margin-top: 2px; }
    .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; color: #334155; margin: 14px 0 6px; }
    table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    table.data th { background: #f1f5f9; color: #334155; text-align: left; font-size: 8.5px; text-transform: uppercase; padding: 6px 7px; border-bottom: 1px solid #cbd5e1; }
    table.data td { padding: 5px 7px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .text-end { text-align: right !important; }
    .mono { font-family: DejaVu Sans Mono, monospace; font-size: 9px; }
    .badge { display: inline-block; padding: 1px 6px; border-radius: 9px; font-size: 8px; font-weight: bold; }
    .badge-ok { background: #dcfce7; color: #166534; }
    .badge-low { background: #fef3c7; color: #92400e; }
    .badge-out { background: #fee2e2; color: #991b1b; }
  </style>
</head>
<body>
  <div class="header">
    <div class="title">{{ $companyName }} — Inventory Report</div>
    <div class="meta">
      @if($branchName){{ $branchName }} · @endif
      Movements: {{ $from }} to {{ $to }} ·
      Generated {{ now()->format('M d, Y h:i A') }}
    </div>
  </div>

  <table class="kpi-table">
    <tr>
      <td class="kpi-box">
        <div class="kpi-label">Total SKUs</div>
        <div class="kpi-value">{{ number_format($kpis['total_skus']) }}</div>
      </td>
      <td class="kpi-box">
        <div class="kpi-label">Total Units</div>
        <div class="kpi-value">{{ number_format($kpis['total_units']) }}</div>
      </td>
      <td class="kpi-box">
        <div class="kpi-label">Retail Valuation</div>
        <div class="kpi-value">{{ $currency }}{{ number_format($kpis['retail_value'], 2) }}</div>
      </td>
      <td class="kpi-box">
        <div class="kpi-label">Low / Out of Stock</div>
        <div class="kpi-value">{{ number_format($kpis['low_or_out']) }}</div>
      </td>
    </tr>
  </table>

  <div class="section-title">Valuation by Category</div>
  <table class="data">
    <thead>
      <tr>
        <th>Category</th>
        <th class="text-end">SKUs</th>
        <th class="text-end">Units</th>
        <th class="text-end">Retail Value</th>
      </tr>
    </thead>
    <tbody>
      @foreach($categoryBreakdown as $cat)
        <tr>
          <td><strong>{{ $cat['name'] }}</strong></td>
          <td class="text-end">{{ number_format($cat['skus']) }}</td>
          <td class="text-end">{{ number_format($cat['units']) }}</td>
          <td class="text-end"><strong>{{ $currency }}{{ number_format($cat['retail_value'], 2) }}</strong></td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="section-title">Product Inventory List ({{ number_format($products->count()) }} items)</div>
  <table class="data">
    <thead>
      <tr>
        <th>Code</th>
        <th>Product</th>
        <th>Condition</th>
        <th>Category</th>
        <th>Brand</th>
        <th>Barcodes</th>
        <th class="text-end">Qty</th>
        <th class="text-end">Limit</th>
        <th>Status</th>
        <th class="text-end">Price</th>
        <th class="text-end">Retail Value</th>
      </tr>
    </thead>
    <tbody>
      @foreach($products as $p)
        @php
          $statusClass = $p->quantity <= 0 ? 'badge-out' : ($p->quantity <= $p->low_stock_threshold ? 'badge-low' : 'badge-ok');
          $barcodesText = $p->barcodes->pluck('barcode')->implode(', ') ?: ($p->barcode ?: '—');
        @endphp
        <tr>
          <td class="mono">{{ $p->product_code }}</td>
          <td><strong>{{ $p->name }}</strong></td>
          <td>{{ $p->condition_label }}</td>
          <td>{{ $p->category?->name ?? '—' }}</td>
          <td>{{ $p->brand?->name ?? '—' }}</td>
          <td class="mono">{{ $barcodesText }}</td>
          <td class="text-end">{{ number_format($p->quantity) }}</td>
          <td class="text-end">{{ number_format($p->low_stock_threshold) }}</td>
          <td><span class="badge {{ $statusClass }}">{{ $p->stock_status }}</span></td>
          <td class="text-end">{{ $currency }}{{ number_format($p->selling_price, 2) }}</td>
          <td class="text-end">{{ $currency }}{{ number_format($p->quantity * (float) $p->selling_price, 2) }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>

  <div class="section-title">
    Stock Movements ({{ $from }} to {{ $to }}@if($movementType) · {{ \App\Models\StockMovement::TYPE_LABELS[$movementType] ?? $movementType }}@endif)
    — In: +{{ number_format($movementSummary['in_units']) }} · Out: -{{ number_format($movementSummary['out_units']) }} · Net: {{ $movementSummary['net_units'] > 0 ? '+' . number_format($movementSummary['net_units']) : number_format($movementSummary['net_units']) }} ({{ number_format($movementSummary['total']) }} total)
  </div>
  <table class="data">
    <thead>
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
        @php
          $typeClass = match ($m->type) {
            'in' => 'badge-ok',
            'out' => 'badge-out',
            default => 'badge-low',
          };
        @endphp
        <tr>
          <td>{{ $m->created_at->format('M d, Y h:i A') }}</td>
          <td class="mono">{{ $m->reference }}</td>
          <td>{{ $m->product?->name ?? 'Deleted product' }} @if($m->product)<span class="mono">({{ $m->product->product_code }})</span>@endif</td>
          <td><span class="badge {{ $typeClass }}">{{ $m->type_label }}</span></td>
          <td class="text-end"><strong>{{ $m->delta_label }}</strong></td>
          <td class="text-end">{{ $m->balance_before ?? '—' }} → {{ $m->balance_after }}</td>
          <td>{{ $m->reason ?: '—' }}</td>
          <td>{{ $m->user?->name ?? 'System' }}</td>
        </tr>
      @empty
        <tr><td colspan="8">No stock movements found in this date range.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
