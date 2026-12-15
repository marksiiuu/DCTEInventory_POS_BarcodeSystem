<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'DCTE') | DCTE</title>
  <link rel="icon" type="image/png" href="{{ asset('images/dcte-logo.png') }}">
  <link rel="shortcut icon" href="{{ asset('images/dcte-logo.png') }}">
  @vite(['resources/css/panel.css', 'resources/js/panel.js'])
  <style>
    .sidebar {
      width: 264px;
      height: 100vh;
      position: sticky;
      top: 0;
      overflow-y: auto;
      overflow-x: hidden;
      background: linear-gradient(180deg, #0f172a 0%, #131b31 100%);
      border-right: 1px solid rgba(255, 255, 255, 0.06);
      transition: width .22s ease, transform .22s ease;
      display: flex;
      flex-direction: column;
      z-index: 1040;
    }
    .sidebar.collapsed {
      width: 74px;
    }
    .sidebar.collapsed .sidebar-brand {
      justify-content: center;
      padding: 1rem .5rem;
    }
    .sidebar.collapsed .sidebar-brand-text,
    .sidebar.collapsed .sidebar-section,
    .sidebar.collapsed a.nav-item-link span,
    .sidebar.collapsed .sidebar-footer span {
      display: none;
    }
    .sidebar.collapsed a.nav-item-link {
      justify-content: center;
      width: 48px;
      height: 44px;
      padding: 0;
      margin: 4px auto;
    }
    .sidebar.collapsed a.nav-item-link i {
      font-size: 1.15rem;
      margin: 0;
    }
    .sidebar.collapsed .sidebar-footer {
      justify-content: center;
      padding: .9rem .5rem;
    }
    @media (max-width: 991.98px) {
      .sidebar {
        position: fixed;
        left: 0;
        top: 0;
        transform: translateX(-100%);
      }
      .sidebar.mobile-open {
        transform: translateX(0);
        box-shadow: 0 12px 32px rgba(15, 23, 42, 0.35);
      }
      .sidebar.collapsed {
        width: 264px;
      }
      .sidebar.collapsed .sidebar-brand {
        justify-content: flex-start;
        padding: 1.15rem 1.25rem 1rem;
      }
      .sidebar.collapsed .sidebar-brand-text,
      .sidebar.collapsed .sidebar-section,
      .sidebar.collapsed a.nav-item-link span,
      .sidebar.collapsed .sidebar-footer span {
        display: initial;
      }
      .sidebar.collapsed a.nav-item-link {
        justify-content: flex-start;
        width: auto;
        height: auto;
        padding: .58rem 1rem;
        margin: 2px 12px;
      }
      .sidebar.collapsed .sidebar-footer {
        justify-content: flex-start;
        padding: .9rem 1.25rem;
      }
    }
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
      z-index: 1030;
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
      width: 30px;
      height: 30px;
      flex-shrink: 0;
      border-radius: 999px;
      background: var(--dcte-gradient);
      color: #fff;
      font-size: .78rem;
      font-weight: 700;
      line-height: 1;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .user-menu-btn {
      display: inline-flex;
      align-items: center;
      gap: .55rem;
      padding: .25rem .75rem .25rem .3rem;
      border-radius: 999px;
      border: 1px solid #e2e8f0;
      background: #fff;
      color: #0f172a;
      transition: border-color .15s ease, box-shadow .15s ease;
    }
    .user-menu-btn:hover,
    .user-menu-btn[aria-expanded="true"] {
      border-color: rgba(157, 43, 189, 0.45);
      box-shadow: 0 2px 8px rgba(157, 43, 189, 0.12);
    }
    .user-menu-btn::after { display: none !important; }
    .user-role-pill {
      font-size: .68rem;
      font-weight: 600;
      padding: .2rem .55rem;
      border-radius: 999px;
      background: rgba(157, 43, 189, 0.08);
      color: #7e22ce;
      line-height: 1.1;
    }
  </style>
  @stack('styles')
</head>
<body>
<div class="d-flex">
  <nav id="sidebar" class="sidebar flex-shrink-0">
    <a href="{{ route('dashboard') }}" class="sidebar-brand" title="DCTE Dashboard">
      <div class="sidebar-brand-icon">
        <img src="{{ asset('images/dcte-logo.png') }}" alt="DCTE Logo" style="width: 100%; height: 100%; object-fit: contain;">
      </div>
      <div class="sidebar-brand-text">
        <div class="sidebar-brand-title">DCTE</div>
        <div class="sidebar-brand-sub">Inventory · POS</div>
      </div>
    </a>

    <div class="sidebar-section">Overview</div>
    <a href="{{ route('dashboard') }}" title="Dashboard" class="nav-item-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
      <i class="bi bi-speedometer2"></i><span>Dashboard</span>
    </a>

    @if(auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Inventory Staff']))
      <div class="sidebar-section">Inventory</div>
      <a href="{{ route('products.index') }}" title="Inventory Management" class="nav-item-link {{ request()->routeIs('products.index', 'products.show', 'products.edit', 'categories.*', 'brands.*') ? 'active' : '' }}">
        <i class="bi bi-box-seam"></i><span>Inventory Management</span>
      </a>
      <a href="{{ route('pre-owned.index') }}" title="Pre-Owned / Trade-Ins" class="nav-item-link {{ request()->routeIs('pre-owned.*') ? 'active' : '' }}">
        <i class="bi bi-arrow-repeat"></i><span>Pre-Owned / Trade-Ins</span>
      </a>
      <a href="{{ route('bundles.index') }}" title="PC Bundles" class="nav-item-link {{ request()->routeIs('bundles.*') ? 'active' : '' }}">
        <i class="bi bi-pc-display"></i><span>PC Bundles</span>
      </a>
      <a href="{{ route('products.create') }}" title="Product Registration" class="nav-item-link {{ request()->routeIs('products.create') ? 'active' : '' }}">
        <i class="bi bi-plus-square"></i><span>Product Registration</span>
      </a>
      <a href="{{ route('barcode.index') }}" title="Barcode Scanner" class="nav-item-link {{ request()->routeIs('barcode.*') ? 'active' : '' }}">
        <i class="bi bi-upc-scan"></i><span>Barcode Scanner</span>
      </a>
      <a href="{{ route('stock.index') }}" title="Stock Management" class="nav-item-link {{ request()->routeIs('stock.*') ? 'active' : '' }}">
        <i class="bi bi-arrow-left-right"></i><span>Stock Management</span>
      </a>
    @else
      <div class="sidebar-section">Scanner</div>
      <a href="{{ route('barcode.index') }}" title="Barcode Scanner" class="nav-item-link {{ request()->routeIs('barcode.*') ? 'active' : '' }}">
        <i class="bi bi-upc-scan"></i><span>Barcode Scanner</span>
      </a>
    @endif

    @if(auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Cashier', 'Inventory Staff']))
      <div class="sidebar-section">Sales &amp; Reports</div>
      @if(auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Cashier']))
        <a href="{{ route('pos.index') }}" title="Point of Sale (POS)" class="nav-item-link {{ request()->routeIs('pos.*') ? 'active' : '' }}">
          <i class="bi bi-cart3"></i><span>Point of Sale (POS)</span>
        </a>
        <a href="{{ route('sales.index') }}" title="Sales Transactions" class="nav-item-link {{ request()->routeIs('sales.*') ? 'active' : '' }}">
          <i class="bi bi-receipt"></i><span>Sales Transactions</span>
        </a>
      @endif
      @if(auth()->user()?->hasAnyRole(['Admin', 'Manager']))
        <a href="{{ route('reports.sales') }}" title="Sales Reports" class="nav-item-link {{ request()->routeIs('reports.sales') ? 'active' : '' }}">
          <i class="bi bi-graph-up"></i><span>Sales Reports</span>
        </a>
      @endif
      @if(auth()->user()?->hasAnyRole(['Admin', 'Manager', 'Inventory Staff']))
        <a href="{{ route('reports.inventory') }}" title="Inventory Reports" class="nav-item-link {{ request()->routeIs('reports.inventory') ? 'active' : '' }}">
          <i class="bi bi-clipboard-data"></i><span>Inventory Reports</span>
        </a>
      @endif
    @endif

    @if(auth()->user()?->hasAnyRole(['Admin', 'Manager']))
      <div class="sidebar-section">Administration</div>
      <a href="{{ route('audit-logs.index') }}" title="Audit Logs" class="nav-item-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
        <i class="bi bi-journal-text"></i><span>Audit Logs</span>
      </a>
      @if(auth()->user()?->hasRole('Admin'))
        <a href="{{ route('users.index') }}" title="User Management" class="nav-item-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
          <i class="bi bi-people"></i><span>User Management</span>
        </a>
        <a href="{{ route('settings.index') }}" title="Settings" class="nav-item-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
          <i class="bi bi-gear"></i><span>Settings</span>
        </a>
      @endif
    @endif

    @php
      $activeBranch = \App\Models\Setting::getValue('branch_name') ?: \App\Models\Setting::getValue('company_name', 'DCTE System');
    @endphp
    <div class="sidebar-footer d-flex align-items-center gap-2" title="{{ $activeBranch }}">
      <i class="bi bi-shop text-secondary"></i>
      <span class="text-truncate">{{ $activeBranch }}</span>
    </div>
  </nav>
  <script>
    try {
      if (window.innerWidth >= 992 && localStorage.getItem('dcte_sidebar_collapsed') === '1') {
        document.getElementById('sidebar')?.classList.add('collapsed');
      }
    } catch (_) {}
  </script>

  <div class="flex-grow-1" style="min-width:0">
    <header class="topbar px-4 py-2 d-flex justify-content-between align-items-center sticky-top">
      <button type="button" id="sidebarToggleBtn" class="topbar-toggle" onclick="(function(sb){ if (window.innerWidth < 992) { sb.classList.toggle('mobile-open'); } else { const collapsed = sb.classList.toggle('collapsed'); try { localStorage.setItem('dcte_sidebar_collapsed', collapsed ? '1' : '0'); } catch (_) {} } })(document.getElementById('sidebar'))" aria-label="Toggle navigation" title="Collapse / expand sidebar">
        <i class="bi bi-list fs-5"></i>
      </button>
      <div class="dropdown">
        <button type="button" class="user-menu-btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
          <span class="user-avatar-badge">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
          <span class="fw-semibold small text-dark">{{ auth()->user()->name }}</span>
          <span class="user-role-pill">{{ auth()->user()->role_label }}</span>
          <i class="bi bi-chevron-down text-muted" style="font-size: .72rem;"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2" style="min-width: 210px;">
          <li class="px-3 py-2 border-bottom">
            <div class="fw-semibold small text-dark">{{ auth()->user()->name }}</div>
            <div class="text-muted font-monospace" style="font-size: .74rem;">{{ '@' . auth()->user()->username }}</div>
            @if(auth()->user()->email)
              <div class="text-muted" style="font-size: .72rem;">{{ auth()->user()->email }}</div>
            @endif
          </li>
          <li><a class="dropdown-item py-2 small" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
          <li><hr class="dropdown-divider my-1"></li>
          <li>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" class="dropdown-item py-2 small text-danger"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
            </form>
          </li>
        </ul>
      </div>
    </header>
    <main class="p-3 p-md-4">
      @yield('content')
    </main>
  </div>
</div>

@if(session('success') || session('error'))
  <div id="dcteToastContainer" class="toast-container toast-container-dcte position-fixed bottom-0 end-0 p-3">
    @if(session('success'))
      <div class="toast align-items-center text-bg-success border-0 shadow" role="status" aria-live="polite" aria-atomic="true" data-bs-delay="4500">
        <div class="d-flex">
          <div class="toast-body d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
          </div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
      </div>
    @endif
    @if(session('error'))
      <div class="toast align-items-center text-bg-danger border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="6000">
        <div class="d-flex">
          <div class="toast-body d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>{{ session('error') }}</span>
          </div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
      </div>
    @endif
  </div>
@endif
@stack('scripts')
</body>
</html>
