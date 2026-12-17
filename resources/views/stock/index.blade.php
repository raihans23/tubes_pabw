@extends('layouts.app')
@php($title = ['incoming'=>'Barang Masuk','outgoing'=>'Barang Keluar','distribution'=>'Distribusi Stok'][$type])
@section('title', $title)
@section('heading', $title)
@section('content')
<div class="page-toolbar"><div><p>Catat dan pantau pergerakan persediaan {{ strtolower($title) }}.</p></div><a class="button button-primary" href="{{ route('admin.stock.create',$type) }}">＋ Buat {{ $title }}</a></div>
<section class="panel"><div class="panel-heading"><div><h3>Riwayat {{ $title }}</h3><p>{{ $rows->total() }} dokumen tercatat</p></div></div>
<div class="table-wrap"><table><thead><tr><th>Kode</th><th>Tanggal</th>@if($type==='incoming')<th>Supplier</th>@elseif($type==='outgoing')<th>Lokasi</th>@endif<th>Petugas</th><th>Jenis Barang</th><th>Total Unit</th><th>Catatan</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td><strong>{{ $row->kode_masuk ?? $row->kode_keluar ?? $row->kode_distribusi }}</strong></td><td>{{ \Carbon\Carbon::parse($row->tanggal_masuk ?? $row->tanggal_keluar ?? $row->tanggal_distribusi)->format('d/m/Y H:i') }}</td>@if($type==='incoming')<td>{{ $row->nama_supplier }}</td>@elseif($type==='outgoing')<td><span class="tag tag-muted">{{ $row->lokasi_stok }}</span></td>@endif<td>{{ $row->nama_user }}</td><td>{{ $row->jenis_barang }}</td><td>{{ number_format($row->total_unit) }} unit</td><td class="description-cell">{{ $row->catatan ?? $row->alasan ?? '-' }}</td></tr>@empty<tr><td colspan="8" class="empty-state">Belum ada catatan {{ strtolower($title) }}.</td></tr>@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $rows->links() }}</div></section>
@endsection
