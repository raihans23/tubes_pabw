@extends('layouts.app')
@section('title', 'Performa Produk')
@section('heading', 'Performa Produk')
@section('content')
<div class="page-toolbar"><p>Analisis jumlah unit terjual, omzet, dan estimasi laba kotor setiap produk.</p></div>
<section class="panel"><form method="GET" class="filter-row"><label>Dari<input type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}"></label><label>Sampai<input type="date" name="tanggal_akhir" value="{{ request('tanggal_akhir') }}"></label><button class="button button-primary" type="submit">Filter</button><a class="button button-light" href="{{ route('manager.performance') }}">Reset</a></form>
<div class="table-wrap"><table><thead><tr><th>#</th><th>Nama Produk</th><th>SKU</th><th>Unit Terjual</th><th>Omzet</th><th>Estimasi Laba Kotor</th></tr></thead><tbody>@forelse($rows as $i=>$row)<tr><td>{{ $rows->firstItem()+$i }}</td><td><strong>{{ $row->nama_barang }}</strong></td><td>{{ $row->sku }}</td><td>{{ number_format($row->total_terjual) }}</td><td>Rp {{ number_format($row->omzet,0,',','.') }}</td><td class="profit-value">Rp {{ number_format($row->laba_kotor,0,',','.') }}</td></tr>@empty<tr><td colspan="6" class="empty-state">Belum ada data penjualan untuk dianalisis.</td></tr>@endforelse</tbody></table></div><div class="pagination-wrap">{{ $rows->links() }}</div></section>
@endsection
