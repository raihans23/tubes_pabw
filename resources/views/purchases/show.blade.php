@extends('layouts.app')
@section('title', 'Detail Pemesanan')
@section('heading', 'Detail Pemesanan')
@section('content')
<div class="page-toolbar"><p>Informasi purchase order dan proses pemeriksaan penerimaan barang.</p><a class="button button-light" href="{{ route('admin.purchases.index') }}">← Daftar Pemesanan</a></div>
<div class="detail-grid"><section class="panel detail-panel"><div class="detail-label">Kode Pemesanan</div><h2>{{ $purchase->kode_pemesanan }}</h2><div class="detail-pairs"><div><small>Supplier</small><strong>{{ $purchase->nama_supplier }}</strong></div><div><small>Tanggal Pesan</small><strong>{{ \Carbon\Carbon::parse($purchase->tanggal_pesan)->format('d/m/Y H:i') }}</strong></div><div><small>Dibuat oleh</small><strong>{{ $purchase->nama_user }}</strong></div><div><small>Status</small><strong><span class="tag {{ $purchase->status==='DITERIMA'?'tag-success':'tag-warning' }}">{{ $purchase->status }}</span></strong></div></div><p class="muted">{{ $purchase->catatan ?: 'Tidak ada catatan.' }}</p></section>
<section class="panel"><div class="panel-heading"><div><h3>Status Pemeriksaan</h3><p>Barang layak akan menambah stok gudang.</p></div></div>@if($inspection)<div class="inspection-complete"><span class="success-mark">✓</span><strong>Pemeriksaan selesai</strong><small>{{ \Carbon\Carbon::parse($inspection->tanggal_pemeriksaan)->format('d/m/Y H:i') }}</small><p>{{ $inspection->catatan ?: '-' }}</p></div>@else<div class="empty-state roomy">Pemesanan ini belum diperiksa.</div>@endif</section></div>
<section class="panel"><div class="panel-heading"><div><h3>Barang yang Dipesan</h3><p>Jumlah dipesan dan hasil pemeriksaan.</p></div></div>
<<<<<<< HEAD
@if(!$inspection && $purchase->status === 'DIPESAN')<form method="POST" action="{{ route('admin.purchases.inspect',$purchase->id_pemesanan) }}">@csrf@endif
<div class="table-wrap"><table><thead><tr><th>Produk</th><th>SKU</th><th>Jumlah Pesan</th><th>Harga Pesan</th>@if(!$inspection && $purchase->status === 'DIPESAN')<th>Jumlah Diperiksa</th><th>Jumlah Layak</th><th>Catatan</th>@else<th>Diperiksa</th><th>Layak</th><th>Tidak Layak</th>@endif</tr></thead><tbody>
@foreach($items as $item)<tr><td><strong>{{ $item->nama_barang }}</strong></td><td>{{ $item->sku }}</td><td>{{ $item->jumlah_pesan }}</td><td>Rp {{ number_format($item->harga_pesan,0,',','.') }}</td>@if(!$inspection && $purchase->status === 'DIPESAN')<td><input class="table-input" type="number" min="0" max="{{ $item->jumlah_pesan }}" name="items[{{ $item->id_detail_pemesanan }}][jumlah_diperiksa]" value="{{ $item->jumlah_pesan }}" required></td><td><input class="table-input" type="number" min="0" max="{{ $item->jumlah_pesan }}" name="items[{{ $item->id_detail_pemesanan }}][jumlah_layak]" value="{{ $item->jumlah_pesan }}" required></td><td><input class="table-input wide" name="items[{{ $item->id_detail_pemesanan }}][catatan_pemeriksaan]" placeholder="Catatan kualitas"></td>@else<td>{{ $item->jumlah_diperiksa }}</td><td>{{ $item->jumlah_layak }}</td><td>{{ $item->jumlah_tidak_layak }}</td>@endif</tr>@endforeach
</tbody></table></div>
@if(!$inspection && $purchase->status === 'DIPESAN')<div class="inspection-footer"><div class="field"><label>Catatan Pemeriksaan</label><textarea name="catatan" rows="2" placeholder="Catatan umum pemeriksaan"></textarea></div><button class="button button-primary" type="submit">Selesaikan Pemeriksaan & Tambah Stok</button></div></form>@endif
=======
@if(!$inspection && $purchase->status === 'DIPESAN')
    <form method="POST" action="{{ route('admin.purchases.inspect', $purchase->id_pemesanan) }}">
        @csrf
@endif
<div class="table-wrap"><table><thead><tr><th>Produk</th><th>SKU</th><th>Jumlah Pesan</th><th>Harga Pesan</th>@if(!$inspection && $purchase->status === 'DIPESAN')<th>Jumlah Diperiksa</th><th>Jumlah Layak</th><th>Catatan</th>@else<th>Diperiksa</th><th>Layak</th><th>Tidak Layak</th>@endif</tr></thead><tbody>
@foreach($items as $item)<tr><td><strong>{{ $item->nama_barang }}</strong></td><td>{{ $item->sku }}</td><td>{{ $item->jumlah_pesan }}</td><td>Rp {{ number_format($item->harga_pesan,0,',','.') }}</td>@if(!$inspection && $purchase->status === 'DIPESAN')<td><input class="table-input" type="number" min="0" max="{{ $item->jumlah_pesan }}" name="items[{{ $item->id_detail_pemesanan }}][jumlah_diperiksa]" value="{{ $item->jumlah_pesan }}" required></td><td><input class="table-input" type="number" min="0" max="{{ $item->jumlah_pesan }}" name="items[{{ $item->id_detail_pemesanan }}][jumlah_layak]" value="{{ $item->jumlah_pesan }}" required></td><td><input class="table-input wide" name="items[{{ $item->id_detail_pemesanan }}][catatan_pemeriksaan]" placeholder="Catatan kualitas"></td>@else<td>{{ $item->jumlah_diperiksa }}</td><td>{{ $item->jumlah_layak }}</td><td>{{ $item->jumlah_tidak_layak }}</td>@endif</tr>@endforeach
</tbody></table></div>
@if(!$inspection && $purchase->status === 'DIPESAN')
    <div class="inspection-footer">
        <div class="field">
            <label>Catatan Pemeriksaan</label>
            <textarea name="catatan" rows="2" placeholder="Catatan umum pemeriksaan"></textarea>
        </div>
        <button class="button button-primary" type="submit">
            Selesaikan Pemeriksaan & Tambah Stok
        </button>
    </div>
    </form>
@endif
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
</section>
@endsection
