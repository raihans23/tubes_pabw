@extends('layouts.app')
@section('title', 'Monitoring Stok')
@section('heading', 'Monitoring Stok')
@section('content')
<div class="page-toolbar"><p>Pantau ketersediaan stok pada gudang dan area kasir.</p></div>
<section class="panel"><form method="GET" class="filter-row"><input name="q" value="{{ request('q') }}" placeholder="Cari nama barang atau SKU..."><button class="button button-primary" type="submit">Cari</button><a class="button button-light" href="{{ route('manager.stock') }}">Reset</a></form>
<div class="table-wrap"><table><thead><tr><th>Produk</th><th>SKU</th><th>Kategori</th><th>Stok Gudang</th><th>Stok Kasir</th><th>Total</th><th>Status</th></tr></thead><tbody>@forelse($rows as $row)<tr><td><strong>{{ $row->nama_barang }}</strong></td><td>{{ $row->sku }}</td><td>{{ $row->nama_kategori ?? '-' }}</td><td>{{ number_format($row->stok_gudang) }} unit</td><td>{{ number_format($row->stok_kasir) }} unit</td><td><strong>{{ number_format($row->stok_gudang + $row->stok_kasir) }}</strong></td><td>@if($row->stok_gudang <= 5)<span class="tag tag-danger">Kritis</span>@elseif($row->stok_gudang <= 10)<span class="tag tag-warning">Menipis</span>@else<span class="tag tag-success">Aman</span>@endif</td></tr>@empty<tr><td colspan="7" class="empty-state">Barang tidak ditemukan.</td></tr>@endforelse</tbody></table></div><div class="pagination-wrap">{{ $rows->links() }}</div></section>
@endsection
