<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Sales Report</title>
  <style>
    @page { margin: 22px 24px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #0f172a; line-height: 1.4; }
    .header { border-bottom: 2px solid #9D2BBD; padding-bottom: 10px; margin-bottom: 14px; }
    .title { font-size: 17px; font-weight: bold; margin: 0; }
    .meta { color: #64748b; font-size: 9px; margin-top: 3px; }
    .kpi-table { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 14px; }
    .kpi-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px 10px; background: #f8fafc; width: 25%; }
    .kpi-label { color: #64748b; font-size: 8px; text-transform: uppercase; }
    .kpi-value { font-size: 13px; font-weight: bold; margin-top: 2px; }
    .section-title { font-size: 11px; font-weight: bold; text-transform: uppercase; color: #334155; margin: 14px 0 6px; }
    table.data { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
    table.data th { background: #f1f5f9; color: #334155; text-align: left; font-size: 8.5px; text-transform: uppercase; padding: 6px 7px; border-bottom: 1px solid #cbd5e1; }
    table.data td { padding: 5px 7px; border-bottom: 1px solid #e2e8f0; }
    .text-end { text-align: right !important; }
    .mono { font-family: DejaVu Sans Mono, monospace; font-size: 9px; }
  </style>
</head>
<body>
  <div class="header">
    <div class="title">{{ $companyName }} — Sales Report</div>
    <div class="meta">
      @if($branchName){{ $branchName }} · @endif
      Period: {{ $from }} to {{ $to }} · Generated {{ now()->format('M d, Y h:i A') }}
    </div>
  </div>

  <table class="kpi-table">
    <tr>
      <td class="kpi-box">
        <div class="kpi-label">Total Revenue</div>
        <div class="kpi-value">{{ $currency }}{{ number_format($kpis['revenue'], 2) }}</div>
      </td>
      <td class="kpi-box">
        <div class="kpi-label">Transactions</div>
        <div class="kpi-value">{{ number_format($kpis['transactions']) }}</div>
      </td>
      <td class="kpi-box">
        <div class="kpi-label">Average Order</div>
        <div class="kpi-value">{{ $currency }}{{ number_format($kpis['avg_order'], 2) }}</div>
      </td>
      <td class="kpi-box">
        <div class="kpi-label">Units Sold</div>
        <div class="kpi-value">{{ number_format($kpis['units_sold']) }}</div>
      </td>
    </tr>
  </table>

  <div class="section-title">Top Selling Products</div>
  <table class="data">
    <thead>
      <tr><th>Code</th><th>Product</th><th class="text-end">Units</th><th class="text-end">Revenue</th></tr>
    </thead>
    <tbody>
      @forelse($topProducts as $tp)
        <tr>
          <td class="mono">{{ $tp->product_code }}</td>
          <td><strong>{{ $tp->product_name }}</strong></td>
          <td class="text-end">{{ number_format($tp->units) }}</td>
          <td class="text-end"><strong>{{ $currency }}{{ number_format($tp->revenue, 2) }}</strong></td>
        </tr>
      @empty
        <tr><td colspan="4">No sales in this date range.</td></tr>
      @endforelse
    </tbody>
  </table>

  <div class="section-title">By Payment Method</div>
  <table class="data">
    <thead>
      <tr><th>Method</th><th class="text-end">Orders</th><th class="text-end">Revenue</th></tr>
    </thead>
    <tbody>
      @forelse($paymentBreakdown as $pm)
        <tr>
          <td style="text-transform: uppercase;"><strong>{{ str_replace('_', ' ', $pm->payment_method) }}</strong></td>
          <td class="text-end">{{ number_format($pm->tx_count) }}</td>
          <td class="text-end"><strong>{{ $currency }}{{ number_format($pm->revenue, 2) }}</strong></td>
        </tr>
      @empty
        <tr><td colspan="3">No payment breakdown data.</td></tr>
      @endforelse
    </tbody>
  </table>

  <div class="section-title">Daily Breakdown</div>
  <table class="data">
    <thead>
      <tr><th>Date</th><th class="text-end">Orders</th><th class="text-end">Revenue</th></tr>
    </thead>
    <tbody>
      @forelse($dailySales as $d)
        <tr>
          <td>{{ \Illuminate\Support\Carbon::parse($d->day)->format('M d, Y') }}</td>
          <td class="text-end">{{ number_format($d->tx_count) }}</td>
          <td class="text-end">{{ $currency }}{{ number_format($d->revenue, 2) }}</td>
        </tr>
      @empty
        <tr><td colspan="3">No daily sales in this date range.</td></tr>
      @endforelse
    </tbody>
  </table>
</body>
</html>
