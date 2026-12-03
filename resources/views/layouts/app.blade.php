<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'DCTE') | DCTE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body{background:#f4f6f9}
    .sidebar{width:250px;min-height:100vh;background:#0f172a;transition:margin .2s}
    .sidebar a{color:#cbd5e1;text-decoration:none;display:block;padding:.65rem 1.25rem;border-radius:.5rem;margin:2px 10px}
    .sidebar a.sub{padding:.4rem 1.25rem .4rem 2.9rem;font-size:.9rem}
    .sidebar a:hover,.sidebar a.active{background:#1e3a8a;color:#fff}
    .sidebar.collapsed{margin-left:-250px}
    .card{border:0;border-radius:.75rem;box-shadow:0 1px 3px rgba(0,0,0,.08)}
  </style>
  @stack('styles')
</head>
<body>
<div class="d-flex">
  <nav id="sidebar" class="sidebar py-3 flex-shrink-0">
    <div class="text-white fw-bold fs-5 px-4 mb-3"><i class="bi bi-pc-display"></i> DCTE</div>
    <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
    <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*') ? 'active' : '' }}"><i class="bi bi-box-seam me-2"></i>Inventory Management</a>
    <a href="{{ route('categories.index') }}" class="sub {{ request()->routeIs('categories.*') ? 'active' : '' }}">Categories</a>
    <a href="{{ route('brands.index') }}" class="sub {{ request()->routeIs('brands.*') ? 'active' : '' }}">Brands</a>
    <a href="#"><i class="bi bi-plus-square me-2"></i>Product Registration</a>
    <a href="#"><i class="bi bi-upc-scan me-2"></i>Barcode Scanner</a>
    <a href="{{ route('stock.index') }}" class="{{ request()->routeIs('stock.*') ? 'active' : '' }}"><i class="bi bi-arrow-left-right me-2"></i>Stock Management</a>
    <a href="#"><i class="bi bi-cart3 me-2"></i>Point of Sale (POS)</a>
    <a href="#"><i class="bi bi-receipt me-2"></i>Sales Transactions</a>
    <a href="#"><i class="bi bi-graph-up me-2"></i>Sales Reports</a>
    <a href="#"><i class="bi bi-clipboard-data me-2"></i>Inventory Reports</a>
    <a href="#"><i class="bi bi-journal-text me-2"></i>Audit Logs</a>
    <a href="#"><i class="bi bi-people me-2"></i>User Management</a>
    <a href="#"><i class="bi bi-gear me-2"></i>Settings</a>
  </nav>

  <div class="flex-grow-1" style="min-width:0">
    <header class="bg-white border-bottom px-4 py-2 d-flex justify-content-between align-items-center">
      <button class="btn btn-light" onclick="document.getElementById('sidebar').classList.toggle('collapsed')">
        <i class="bi bi-list"></i>
      </button>
      <div class="dropdown">
        <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown">
          <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Profile</a></li>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button class="dropdown-item">Log out</button>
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
