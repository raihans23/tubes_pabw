<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · TransiStock</title>
    <link rel="icon" href="{{ asset('images/logo-transistock.webp') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    @stack('styles')
</head>
<body>
@php($signedUser = session('auth_user', []))
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <img src="{{ asset('images/logo-transistock.webp') }}" alt="TransiStock">
            <span><strong>TransiStock</strong><small>Inventory & POS</small></span>
        </a>
        <div class="side-caption">MENU UTAMA</div>
        <nav class="side-nav">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span>▦</span> Dashboard</a>
            @if(($signedUser['role'] ?? '') === 'admin')
                <div class="side-caption">MASTER DATA</div>
                <a class="nav-link {{ request()->routeIs('admin.catalog.index','admin.catalog.create','admin.catalog.edit') && request()->route('resource') === 'products' ? 'active' : '' }}" href="{{ route('admin.catalog.index', 'products') }}"><span>▣</span> Barang</a>
                <a class="nav-link {{ request()->route('resource') === 'categories' ? 'active' : '' }}" href="{{ route('admin.catalog.index', 'categories') }}"><span>▤</span> Kategori</a>
                <a class="nav-link {{ request()->route('resource') === 'suppliers' ? 'active' : '' }}" href="{{ route('admin.catalog.index', 'suppliers') }}"><span>♧</span> Supplier</a>
                <div class="side-caption">PERSEDIAAN</div>
                <a class="nav-link {{ request()->route('type') === 'incoming' ? 'active' : '' }}" href="{{ route('admin.stock.index', 'incoming') }}"><span>↙</span> Barang Masuk</a>
                <a class="nav-link {{ request()->route('type') === 'outgoing' ? 'active' : '' }}" href="{{ route('admin.stock.index', 'outgoing') }}"><span>↗</span> Barang Keluar</a>
                <a class="nav-link {{ request()->route('type') === 'distribution' ? 'active' : '' }}" href="{{ route('admin.stock.index', 'distribution') }}"><span>⇄</span> Distribusi Stok</a>
                <a class="nav-link {{ request()->routeIs('admin.purchases.*') ? 'active' : '' }}" href="{{ route('admin.purchases.index') }}"><span>▧</span> Pemesanan & Pemeriksaan</a>
                <div class="side-caption">LAINNYA</div>
<<<<<<< HEAD
                <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}"><span>♧</span> Notifikasi</a>
=======
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
                <a class="nav-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}" href="{{ route('admin.settings') }}"><span>⚙</span> Pengaturan</a>
            @elseif(($signedUser['role'] ?? '') === 'manager')
                <div class="side-caption">ANALISIS & MONITORING</div>
                <a class="nav-link {{ request()->routeIs('manager.stock') ? 'active' : '' }}" href="{{ route('manager.stock') }}"><span>▣</span> Monitoring Stok</a>
                <a class="nav-link {{ request()->routeIs('manager.history') ? 'active' : '' }}" href="{{ route('manager.history') }}"><span>◷</span> Riwayat Stok</a>
                <a class="nav-link {{ request()->routeIs('manager.reports') ? 'active' : '' }}" href="{{ route('manager.reports') }}"><span>▤</span> Laporan</a>
                <a class="nav-link {{ request()->routeIs('manager.performance') ? 'active' : '' }}" href="{{ route('manager.performance') }}"><span>↗</span> Performa Produk</a>
<<<<<<< HEAD
                <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}"><span>♧</span> Notifikasi</a>
=======
                <a class="nav-link {{ request()->routeIs('manager.users') ? 'active' : '' }}"
   href="{{ route('manager.users') }}">
   <span>♙</span> Manajemen Pengguna
</a>
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
                <a class="nav-link {{ request()->routeIs('manager.settings') ? 'active' : '' }}" href="{{ route('manager.settings') }}"><span>⚙</span> Pengaturan</a>
            @else
                <div class="side-caption">TRANSAKSI</div>
                <a class="nav-link {{ request()->routeIs('kasir.pos') ? 'active' : '' }}" href="{{ route('kasir.pos') }}"><span>▣</span> POS / Penjualan</a>
                <a class="nav-link {{ request()->routeIs('kasir.history*') ? 'active' : '' }}" href="{{ route('kasir.history') }}"><span>◷</span> Riwayat Transaksi</a>
<<<<<<< HEAD
                <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}"><span>♧</span> Notifikasi</a>
=======
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
            @endif
        </nav>
        <div class="sidebar-bottom">
            <div class="user-chip"><div class="avatar">{{ strtoupper(substr($signedUser['nama'] ?? 'U', 0, 1)) }}</div><div><strong>{{ $signedUser['nama'] ?? 'Pengguna' }}</strong><small>{{ ucfirst($signedUser['role'] ?? '') }}</small></div></div>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="logout-button" type="submit">↪ Keluar</button></form>
        </div>
    </aside>
    <main class="main-area">
        <header class="topbar">
            <div><div class="eyebrow">TRANSISTOCK / {{ strtoupper($signedUser['role'] ?? 'USER') }}</div><h1>@yield('heading', 'Dashboard')</h1></div>
            <div class="topbar-meta"><span class="date-pill">{{ now()->translatedFormat('l, d F Y') }}</span><div class="avatar top-avatar">{{ strtoupper(substr($signedUser['nama'] ?? 'U', 0, 1)) }}</div></div>
        </header>
        <section class="page-content">
            @if(session('success'))<div class="alert alert-success">✓ {{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="alert alert-danger"><strong>Periksa kembali input:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </section>
    </main>
</div>
<script src="{{ asset('assets/js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
