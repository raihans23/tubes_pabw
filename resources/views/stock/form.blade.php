@extends('layouts.app')
@php($title = ['incoming'=>'Barang Masuk','outgoing'=>'Barang Keluar','distribution'=>'Distribusi Stok'][$type])
@section('title', 'Tambah '.$title)
@section('heading', 'Tambah '.$title)
@section('content')
<div class="page-toolbar"><p>Masukkan detail produk dan jumlah unit dengan benar.</p><a class="button button-light" href="{{ route('admin.stock.index',$type) }}">← Kembali</a></div>
<section class="panel form-panel"><form method="POST" action="{{ route('admin.stock.'.($type==='incoming'?'incoming':($type==='outgoing'?'outgoing':'distribution')).'.store') }}">
@csrf
<div class="form-grid">
@if($type==='incoming')<div class="field"><label>Supplier *</label><select name="id_supplier" required><option value="">Pilih supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id_supplier }}">{{ $supplier->nama_supplier }}</option>@endforeach</select></div><div class="field"><label>Catatan</label><input name="catatan" placeholder="Catatan penerimaan"></div>
@elseif($type==='outgoing')<div class="field"><label>Lokasi Stok *</label><select name="lokasi_stok" required><option value="GUDANG">Gudang</option><option value="KASIR">Kasir</option></select></div><div class="field"><label>Alasan Barang Keluar</label><input name="alasan" placeholder="Contoh: rusak, kedaluwarsa, penyesuaian"></div>
@else<div class="field field-full"><label>Catatan Distribusi</label><input name="catatan" placeholder="Catatan pemindahan stok ke kasir"></div>@endif
</div>
<div class="subsection-heading"><div><h3>Daftar Produk</h3><p>Tambahkan satu atau lebih barang ke dokumen ini.</p></div><button type="button" class="button button-soft" data-add-row>＋ Tambah Baris</button></div>
<div class="table-wrap"><table class="input-table"><thead><tr><th>Produk</th><th>Jumlah</th>@if($type==='incoming')<th>Harga Beli / Unit</th>@endif<th></th></tr></thead><tbody data-item-rows>
<tr class="item-row"><td><select name="items[0][id_barang]" required><option value="">Pilih produk</option>@foreach($products as $product)<option value="{{ $product->id_barang }}">{{ $product->nama_barang }} · {{ $product->sku }} · G {{ $product->stok_gudang }} / K {{ $product->stok_kasir }}</option>@endforeach</select></td><td><input type="number" min="1" name="items[0][jumlah]" value="1" required></td>@if($type==='incoming')<td><input type="number" min="0" step="0.01" name="items[0][harga_beli]" value="0" required></td>@endif<td><button type="button" class="icon-button" data-remove-row title="Hapus baris">×</button></td></tr>
</tbody></table></div>
<div class="form-actions"><a class="button button-light" href="{{ route('admin.stock.index',$type) }}">Batal</a><button class="button button-primary" type="submit">Simpan {{ $title }}</button></div>
</form></section>
<template id="item-row-template"><tr class="item-row"><td><select data-name="id_barang" required><option value="">Pilih produk</option>@foreach($products as $product)<option value="{{ $product->id_barang }}">{{ $product->nama_barang }} · {{ $product->sku }} · G {{ $product->stok_gudang }} / K {{ $product->stok_kasir }}</option>@endforeach</select></td><td><input data-name="jumlah" type="number" min="1" value="1" required></td>@if($type==='incoming')<td><input data-name="harga_beli" type="number" min="0" step="0.01" value="0" required></td>@endif<td><button type="button" class="icon-button" data-remove-row>×</button></td></tr></template>
@endsection
