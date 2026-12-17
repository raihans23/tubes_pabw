@extends('layouts.app')
@section('title', 'Pemesanan Supplier')
@section('heading', 'Pemesanan Supplier')
@section('content')
<div class="page-toolbar"><div><p>Kelola purchase order, penerimaan, dan pemeriksaan kualitas barang.</p></div><a class="button button-primary" href="{{ route('admin.purchases.create') }}">＋ Buat Pemesanan</a></div>
<section class="panel"><div class="panel-heading"><div><h3>Daftar Pemesanan</h3><p>{{ $rows->total() }} dokumen pemesanan</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Kode Pemesanan</th><th>Tanggal</th><th>Supplier</th><th>Petugas</th><th>Jenis Barang</th><th>Total Dipesan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td><strong>{{ $row->kode_pemesanan }}</strong></td><td>{{ \Carbon\Carbon::parse($row->tanggal_pesan)->format('d/m/Y H:i') }}</td><td>{{ $row->nama_supplier }}</td><td>{{ $row->nama_user }}</td><td>{{ $row->jenis_barang }}</td><td>{{ number_format($row->total_unit) }} unit</td><td><span class="tag {{ $row->status==='DITERIMA'?'tag-success':($row->status==='DIBATALKAN'?'tag-danger':'tag-warning') }}">{{ $row->status }}</span></td><td><a class="button button-small button-soft" href="{{ route('admin.purchases.show',$row->id_pemesanan) }}">Detail</a></td></tr>@empty<tr><td colspan="8" class="empty-state">Belum ada pemesanan supplier.</td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $rows->links() }}</div></section>
@endsection
