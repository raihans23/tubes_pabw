@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Ringkasan Persediaan')
@section('content')
<div class="welcome-row"><div><h2>Halo, {{ session('auth_user.nama') }} 👋</h2><p>Berikut ringkasan kondisi operasional TransiStock saat ini.</p></div><span class="status-pill">Sistem Aktif</span></div>
<div class="stat-grid">
    @foreach($stats as $key => $value)
        <article class="stat-card"><div class="stat-label">{{ match($key) {'products'=>'Total Produk','incoming'=>'Barang Masuk Bulan Ini','outgoing'=>'Barang Keluar Bulan Ini','revenue'=>'Pendapatan Bulan Ini','warehouse'=>'Total Stok Gudang','cashier'=>'Total Stok Kasir','sales'=>'Penjualan Hari Ini',default=>str_replace('_',' ',ucfirst($key))} }}</div><div class="stat-value">{{ in_array($key,['revenue','sales']) ? 'Rp '.number_format((float)$value,0,',','.') : number_format((int)$value,0,',','.') }}</div><div class="stat-note">{{ in_array($key,['revenue','sales']) ? 'Nilai transaksi selesai' : 'Data tercatat di database' }}</div></article>
    @endforeach
</div>
<div class="content-grid dashboard-grid">
    <section class="panel"><div class="panel-heading"><div><h3>Aktivitas Terbaru</h3><p>Pergerakan stok dan pembaruan operasional</p></div>@if(session('auth_user.role') === 'admin')<a class="text-link" href="{{ route('admin.stock.index','incoming') }}">Lihat modul →</a>@else<a class="text-link" href="{{ route('manager.history') }}">Lihat riwayat →</a>@endif</div>
        <div class="table-wrap"><table><thead><tr><th>Aktivitas</th><th>Produk / Transaksi</th><th>Petugas</th><th>Tanggal</th></tr></thead><tbody>
        @forelse($activity as $item)<tr><td><span class="tag tag-{{ strtolower($item->jenis ?? 'transaksi') }}">{{ str_replace('_',' ', $item->jenis ?? $item->status ?? 'Transaksi') }}</span></td><td>{{ $item->nama_barang ?? $item->kode_transaksi ?? '-' }}</td><td>{{ $item->nama_user ?? session('auth_user.nama') }}</td><td>{{ \Carbon\Carbon::parse($item->tanggal ?? now())->format('d/m/Y H:i') }}</td></tr>@empty<tr><td colspan="4" class="empty-state">Belum ada aktivitas yang tercatat.</td></tr>@endforelse
        </tbody></table></div>
    </section>
    <section class="panel"><div class="panel-heading"><div><h3>Prioritas Persediaan</h3><p>Produk dengan stok gudang rendah</p></div><span class="mini-icon">!</span></div>
        @forelse($lowStock as $item)<div class="priority-item"><div><strong>{{ $item->nama_barang }}</strong><small>{{ $item->sku }}</small></div><span class="stock-warning">{{ $item->stok }} unit</span></div>@empty<div class="empty-state roomy">Tidak ada produk dengan stok gudang rendah.</div>@endforelse
    </section>
</div>
@endsection
