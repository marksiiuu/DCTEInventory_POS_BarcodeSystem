<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'DCTE') | DCTE</title>
  <link rel="icon" type="image/png" href="{{ asset('images/dcte-logo.png') }}">
  <link rel="shortcut icon" href="{{ asset('images/dcte-logo.png') }}">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root {
      --dcte-pink: #D82197;
      --dcte-purple: #9D2BBD;
      --dcte-blue: #64A1E1;
      --dcte-gradient: linear-gradient(135deg, #D82197 0%, #9D2BBD 52%, #64A1E1 100%);
    }
    body { background: #f4f6fb; }
    .sidebar {
      width: 264px;
      min-height: 100vh;
      background: linear-gradient(180deg, #0f172a 0%, #131b31 100%);
      border-right: 1px solid rgba(255, 255, 255, 0.06);
      transition: margin .22s ease;
      display: flex;
      flex-direction: column;
    }
    .sidebar.collapsed { margin-left: -264px; }
    .sidebar-brand {
      display: flex;
      align-items: center;
      gap: .75rem;
      padding: 1.15rem 1.25rem 1rem;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      margin-bottom: .75rem;
      text-decoration: none;
    }
    .sidebar-brand-icon {
      width: 42px;
      height: 42px;
      border-radius: .75rem;
      background: #ffffff;
      padding: 3px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 6px 16px -4px rgba(216, 33, 151, 0.45);
      flex-shrink: 0;
    }
    .sidebar-brand-title {
      color: #fff;
      font-weight: 800;
      font-size: 1.1rem;
      letter-spacing: .02em;
      line-height: 1.1;
    }
    .sidebar-brand-sub {
      color: #94a3b8;
      font-size: .65rem;
      font-weight: 600;
      letter-spacing: .14em;
      text-transform: uppercase;
      margin-top: 2px;
    }
    .sidebar-section {
      color: #64748b;
      font-size: .68rem;
      font-weight: 700;
      letter-spacing: .12em;
      text-transform: uppercase;
      padding: .75rem 1.35rem .3rem;
    }
    .sidebar a.nav-item-link {
      color: #cbd5e1;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: .65rem;
      padding: .58rem 1rem;
      border-radius: .65rem;
      margin: 2px 12px;
      font-size: .9rem;
      font-weight: 500;
      transition: all .16s ease;
    }
    .sidebar a.nav-item-link i {
      font-size: 1rem;
      opacity: .85;
      transition: transform .16s ease, opacity .16s ease;
    }
    .sidebar a.nav-item-link:hover {
      background: rgba(216, 33, 151, 0.14);
      color: #fff;
    }
    .sidebar a.nav-item-link:hover i { opacity: 1; }
    .sidebar a.nav-item-link.active {
      background: var(--dcte-gradient);
      color: #fff;
      font-weight: 600;
      box-shadow: 0 6px 16px -4px rgba(216, 33, 151, 0.48);
    }
    .sidebar a.nav-item-link.active i { opacity: 1; }
    .sidebar-sub-group {
      margin: 2px 12px 4px 26px;
      padding-left: 10px;
      border-left: 1px solid rgba(148, 163, 184, 0.22);
    }
    .sidebar a.nav-sub-link {
      color: #94a3b8;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: .5rem;
      padding: .38rem .75rem;
      border-radius: .5rem;
      margin: 2px 0;
      font-size: .84rem;
      transition: all .15s ease;
    }
    .sidebar a.nav-sub-link::before {
      content: "";
      width: 5px;
      height: 5px;
      border-radius: 999px;
      background: currentColor;
      opacity: .55;
    }
    .sidebar a.nav-sub-link:hover {
      color: #fff;
      background: rgba(255, 255, 255, 0.06);
    }
    .sidebar a.nav-sub-link.active {
      color: #fff;
      background: rgba(216, 33, 151, 0.22);
      font-weight: 600;
    }
    .sidebar a.nav-sub-link.active::before {
      background: #D82197;
      opacity: 1;
    }
    .sidebar-footer {
      margin-top: auto;
      padding: .9rem 1.25rem;
      border-top: 1px solid rgba(255, 255, 255, 0.07);
      font-size: .75rem;
      color: #64748b;
    }
    .topbar {
      background: rgba(255, 255, 255, 0.92);
      backdrop-filter: blur(8px);
      border-bottom: 1px solid #e2e8f0;
    }
    .topbar-toggle {
      border: 1px solid #e2e8f0;
      background: #fff;
      color: #334155;
      border-radius: .6rem;
      padding: .4rem .65rem;
      transition: all .15s ease;
    }
    .topbar-toggle:hover {
      border-color: var(--dcte-pink);
      color: var(--dcte-pink);
      background: rgba(216, 33, 151, 0.04);
    }
    .user-avatar-badge {
      width: 28px;
      height: 28px;
      border-radius: 999px;
      background: var(--dcte-gradient);
      color: #fff;
      font-size: .78rem;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .card{border:0;border-radius:.75rem;box-shadow:0 1px 3px rgba(0,0,0,.08)}
  </style>
  @stack('styles')
</head>
<body>
<div class="d-flex">
  <nav id="sidebar" class="sidebar flex-shrink-0">
    <a href="{{ route('dashboard') }}" class="sidebar-brand">
      <div class="sidebar-brand-icon">
        <img src="{{ asset('images/dcte-logo.png') }}" alt="DCTE Logo" style="width: 100%; height: 100%; object-fit: contain;">
      </div>
      <div>
        <div class="sidebar-brand-title">DCTE</div>
        <div class="sidebar-brand-sub">Inventory · POS</div>
      </div>
    </a>

    <div class="sidebar-section">Overview</div>
    <a href="{{ route('dashboard') }}" class="nav-item-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
      <i class="bi bi-speedometer2"></i><span>Dashboard</span>
    </a>

    <div class="sidebar-section">Inventory</div>
    <a href="{{ route('products.index') }}" class="nav-item-link {{ request()->routeIs('products.index', 'products.show', 'products.edit') ? 'active' : '' }}">
      <i class="bi bi-box-seam"></i><span>Inventory Management</span>
    </a>
    <div class="sidebar-sub-group">
      <a href="{{ route('categories.index') }}" class="nav-sub-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">Categories</a>
      <a href="{{ route('brands.index') }}" class="nav-sub-link {{ request()->routeIs('brands.*') ? 'active' : '' }}">Brands</a>
    </div>
    <a href="{{ route('products.create') }}" class="nav-item-link {{ request()->routeIs('products.create') ? 'active' : '' }}">
      <i class="bi bi-plus-square"></i><span>Product Registration</span>
    </a>
    <a href="{{ route('barcode.index') }}" class="nav-item-link {{ request()->routeIs('barcode.*') ? 'active' : '' }}">
      <i class="bi bi-upc-scan"></i><span>Barcode Scanner</span>
    </a>
    <a href="{{ route('stock.index') }}" class="nav-item-link {{ request()->routeIs('stock.*') ? 'active' : '' }}">
      <i class="bi bi-arrow-left-right"></i><span>Stock Management</span>
    </a>

    <div class="sidebar-section">Sales &amp; Reports</div>
    <a href="{{ route('pos.index') }}" class="nav-item-link {{ request()->routeIs('pos.*') ? 'active' : '' }}">
      <i class="bi bi-cart3"></i><span>Point of Sale (POS)</span>
    </a>
    <a href="{{ route('sales.index') }}" class="nav-item-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
      <i class="bi bi-receipt"></i><span>Sales Transactions</span>
    </a>
    <a href="{{ route('reports.sales') }}" class="nav-item-link {{ request()->routeIs('reports.sales') ? 'active' : '' }}">
      <i class="bi bi-graph-up"></i><span>Sales Reports</span>
    </a>
    <a href="{{ route('reports.inventory') }}" class="nav-item-link {{ request()->routeIs('reports.inventory') ? 'active' : '' }}">
      <i class="bi bi-clipboard-data"></i><span>Inventory Reports</span>
    </a>

    <div class="sidebar-section">Administration</div>
    <a href="{{ route('audit-logs.index') }}" class="nav-item-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
      <i class="bi bi-journal-text"></i><span>Audit Logs</span>
    </a>
    <a href="{{ route('users.index') }}" class="nav-item-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
      <i class="bi bi-people"></i><span>User Management</span>
    </a>
    <a href="{{ route('settings.index') }}" class="nav-item-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
      <i class="bi bi-gear"></i><span>Settings</span>
    </a>

    <div class="sidebar-footer d-flex align-items-center justify-content-between">
      <span>DCTE System</span>
      <span class="badge rounded-pill" style="background: rgba(216,33,151,.18); color: #f472b6;">Online</span>
    </div>
  </nav>

  <div class="flex-grow-1" style="min-width:0">
    <header class="topbar px-4 py-2 d-flex justify-content-between align-items-center sticky-top">
      <button class="topbar-toggle" onclick="document.getElementById('sidebar').classList.toggle('collapsed')" aria-label="Toggle navigation">
        <i class="bi bi-list fs-5"></i>
      </button>
      <div class="dropdown">
        <button class="btn btn-light bg-white border rounded-pill px-3 py-1.5 d-inline-flex align-items-center gap-2 dropdown-toggle" data-bs-toggle="dropdown">
          <span class="user-avatar-badge">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
          <span class="fw-medium small text-dark">{{ auth()->user()->name }}</span>
          <span class="badge rounded-pill text-bg-light border text-muted" style="font-size: .68rem;">{{ auth()->user()->role_label }}</span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
          <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
            </form>
          </li>
        </ul>
      </div>
    </header>
    <main class="p-4">
      @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>
      @endif
      @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
