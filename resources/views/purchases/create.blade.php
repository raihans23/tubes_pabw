@extends('layouts.app')
@section('title', 'Buat Pemesanan')
@section('heading', 'Buat Pemesanan Supplier')
@section('content')
<div class="page-toolbar"><p>Buat daftar barang yang akan dipesan dari supplier.</p><a class="button button-light" href="{{ route('admin.purchases.index') }}">← Kembali</a></div>
<section class="panel form-panel"><form method="POST" action="{{ route('admin.purchases.store') }}">@csrf
<div class="form-grid"><div class="field"><label>Supplier *</label><select name="id_supplier" required><option value="">Pilih supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id_supplier }}">{{ $supplier->nama_supplier }}</option>@endforeach</select></div><div class="field"><label>Catatan</label><input name="catatan" placeholder="Catatan purchase order"></div></div>
<div class="subsection-heading"><div><h3>Detail Barang Pesanan</h3><p>Masukkan barang, kuantitas, dan harga pesan per unit.</p></div><button type="button" class="button button-soft" data-add-row>＋ Tambah Barang</button></div>
<div class="table-wrap"><table class="input-table"><thead><tr><th>Produk</th><th>Jumlah Pesan</th><th>Harga Pesan / Unit</th><th></th></tr></thead><tbody data-item-rows><tr class="item-row"><td><select name="items[0][id_barang]" required><option value="">Pilih produk</option>@foreach($products as $product)<option value="{{ $product->id_barang }}">{{ $product->nama_barang }} · {{ $product->sku }}</option>@endforeach</select></td><td><input type="number" min="1" name="items[0][jumlah_pesan]" value="1" required></td><td><input type="number" min="0" step="0.01" name="items[0][harga_pesan]" value="0" required></td><td><button type="button" class="icon-button" data-remove-row>×</button></td></tr></tbody></table></div>
<div class="form-actions"><a class="button button-light" href="{{ route('admin.purchases.index') }}">Batal</a><button class="button button-primary" type="submit">Simpan Pemesanan</button></div>
</form></section>
<template id="item-row-template"><tr class="item-row"><td><select data-name="id_barang" required><option value="">Pilih produk</option>@foreach($products as $product)<option value="{{ $product->id_barang }}">{{ $product->nama_barang }} · {{ $product->sku }}</option>@endforeach</select></td><td><input data-name="jumlah_pesan" type="number" min="1" value="1" required></td><td><input data-name="harga_pesan" type="number" min="0" step="0.01" value="0" required></td><td><button type="button" class="icon-button" data-remove-row>×</button></td></tr></template>
@endsection
