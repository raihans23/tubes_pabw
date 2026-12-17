@extends('layouts.app')
@section('title', 'Dashboard Kasir')
@section('heading', 'Dashboard Kasir')
@section('content')
<div class="welcome-row"><div><h2>Selamat bertugas, {{ session('auth_user.nama') }} 👋</h2><p>Mulai transaksi baru atau periksa riwayat penjualan Anda.</p></div><a class="button button-primary" href="{{ route('kasir.pos') }}">Buka POS →</a></div>
<div class="stat-grid">
    <article class="stat-card"><div class="stat-label">Total Transaksi</div><div class="stat-value">{{ number_format($stats['transactions']) }}</div><div class="stat-note">Seluruh transaksi Anda</div></article>
    <article class="stat-card"><div class="stat-label">Penjualan Hari Ini</div><div class="stat-value">Rp {{ number_format($stats['sales'],0,',','.') }}</div><div class="stat-note">Transaksi selesai hari ini</div></article>
    <article class="stat-card"><div class="stat-label">Transaksi Bulan Ini</div><div class="stat-value">{{ number_format($stats['this_month']) }}</div><div class="stat-note">Akumulasi bulan berjalan</div></article>
    <article class="stat-card"><div class="stat-label">Stok di Kasir</div><div class="stat-value">{{ number_format($stats['cashier_stock']) }}</div><div class="stat-note">Total unit yang tersedia</div></article>
</div>
<section class="panel"><div class="panel-heading"><div><h3>Transaksi Terakhir</h3><p>Riwayat penjualan terbaru Anda</p></div><a class="text-link" href="{{ route('kasir.history') }}">Semua transaksi →</a></div>
<div class="table-wrap"><table><thead><tr><th>Kode Transaksi</th><th>Tanggal</th><th>Total</th><th>Metode</th><th>Status</th></tr></thead><tbody>@forelse($activity as $row)<tr><td><a class="text-link" href="{{ route('kasir.history.detail',$row->id_transaksi) }}">{{ $row->kode_transaksi }}</a></td><td>{{ \Carbon\Carbon::parse($row->tanggal)->format('d/m/Y H:i') }}</td><td>Rp {{ number_format($row->total,0,',','.') }}</td><td>{{ $row->metode_pembayaran }}</td><td><span class="tag tag-penjualan">{{ $row->status }}</span></td></tr>@empty<tr><td colspan="5" class="empty-state">Belum ada transaksi.</td></tr>@endforelse</tbody></table></div></section>
@endsection
