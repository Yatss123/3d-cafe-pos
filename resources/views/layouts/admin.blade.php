<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — 3D Café POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>
<div class="admin-layout">
    <aside class="sidebar">
        <div class="sidebar-head">
            <strong><i class="bi bi-cup-hot me-1"></i> 3D Café Admin</strong>
        </div>
        <nav class="nav">
            <a href="{{ route('admin.dashboard') }}" class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
            <a href="{{ route('admin.sales') }}" class="nav-item {{ request()->routeIs('admin.sales') ? 'active' : '' }}"><i class="bi bi-cash-coin me-2"></i>Sales</a>
            <a href="{{ route('admin.expenses') }}" class="nav-item {{ request()->routeIs('admin.expenses') ? 'active' : '' }}"><i class="bi bi-receipt me-2"></i>Expenses</a>
            <a href="{{ route('admin.cash-register') }}" class="nav-item {{ request()->routeIs('admin.cash-register') ? 'active' : '' }}"><i class="bi bi-cash-stack me-2"></i>Cash Register</a>
            <a href="{{ route('admin.menu') }}" class="nav-item {{ request()->routeIs('admin.menu') ? 'active' : '' }}"><i class="bi bi-journal-text me-2"></i>Menu</a>
            <a href="{{ route('admin.inventory') }}" class="nav-item {{ request()->routeIs('admin.inventory') ? 'active' : '' }}"><i class="bi bi-box-seam me-2"></i>Inventory</a>
            <a href="{{ route('admin.employees') }}" class="nav-item {{ request()->routeIs('admin.employees') ? 'active' : '' }}"><i class="bi bi-people me-2"></i>Employees</a>
            <a href="{{ route('admin.audit') }}" class="nav-item {{ request()->routeIs('admin.audit') ? 'active' : '' }}"><i class="bi bi-clipboard-check me-2"></i>Audit Trail</a>
            <a href="{{ route('pos') }}" class="nav-item"><i class="bi bi-cash-register me-2"></i>Cashier POS</a>
        </nav>
        <div class="sidebar-footer">
            <div class="user-chip">
                <span>{{ auth()->user()->name }}</span>
                <small>{{ auth()->user()->role }}</small>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn-logout"><i class="bi bi-box-arrow-right me-1"></i>Logout</button>
            </form>
        </div>
    </aside>
    <main class="content">
        <header class="topbar">
            <h1>@yield('heading', 'Dashboard')</h1>
            <div class="topbar-right">
                <span class="badge badge-online">Online</span>
            </div>
        </header>
        <div class="page-body">
            @yield('content')
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/admin.js') }}"></script>
@yield('scripts')
</body>
</html>
