@extends('layouts.app')
@section('title', 'POS / Penjualan')
@section('heading', 'Point of Sale')
@section('content')
<div class="page-toolbar">
    <div>
        <p>Pilih produk yang tersedia pada stok kasir, lalu proses pembayaran.</p>
    </div>
    <span class="status-pill">Mode Kasir</span>
</div>

{{-- Semua aksi keranjang & pembayaran pada halaman ini memakai REST API:
     Transactions API, Transaction Items API, Transaction Payments API. --}}
<div class="pos-layout" id="pos-app"
     data-draft-id="{{ $draft->id_transaksi ?? '' }}"
     data-api-transactions="{{ url('/api/v1/transactions') }}">

    <section class="pos-products">
        <div class="panel">
            <form method="GET" class="filter-row">
                <input name="q" value="{{ $search }}" placeholder="Cari produk atau SKU...">
                <button class="button button-primary" type="submit">Cari</button>
                <a class="button button-light" href="{{ route('kasir.pos') }}">Reset</a>
            </form>
        </div>

        <div class="product-grid">
            @forelse($products as $product)
                <article class="pos-product-card">
                    @if($product->foto)
                        <img src="{{ str_starts_with($product->foto,'barang/') ? \Illuminate\Support\Facades\Storage::url($product->foto) : asset('storage/barang/'.$product->foto) }}" alt="{{ $product->nama_barang }}">
                    @else
                        <div class="pos-product-placeholder">▣</div>
                    @endif
                    <div class="pos-product-body">
                        <span class="product-category">{{ $product->nama_kategori ?? 'Produk' }}</span>
                        <strong>{{ $product->nama_barang }}</strong>
                        <small>{{ $product->sku }} · Stok {{ $product->stok_kasir }}</small>
                        <div class="pos-price">Rp {{ number_format($product->harga_jual,0,',','.') }}</div>
                        <form method="POST" action="{{ route('kasir.cart.add') }}" class="add-cart-form" data-add-to-cart>
                            @csrf
                            <input type="hidden" name="id_barang" value="{{ $product->id_barang }}">
                            <input type="number" name="qty" min="1" max="{{ $product->stok_kasir }}" value="1" aria-label="Jumlah">
                            <button class="button button-primary button-small" type="submit">Tambah</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="panel empty-state roomy">Tidak ada produk aktif yang tersedia di stok kasir.</div>
            @endforelse
        </div>
    </section>

    <aside class="panel cart-panel">
        <div class="panel-heading">
            <div>
                <h3>Keranjang</h3>
                <p>{{ $cart->count() }} jenis produk @if($draft)· {{ $draft->kode_transaksi }} @endif</p>
            </div>
            <span class="cart-icon">🛒</span>
        </div>

        @if($cart->isNotEmpty())
            <div class="cart-lines">
                @foreach($cart as $item)
                    <div class="cart-line">
                        <div class="cart-line-main">
                            <strong>{{ $item->barang->nama_barang ?? 'Produk' }}</strong>
                            <small>{{ $item->qty }} × Rp {{ number_format($item->harga,0,',','.') }}</small>
                        </div>
                        <div class="cart-line-actions">
                            <form method="POST" action="{{ route('kasir.cart.update', $item->id_detail) }}" data-update-cart-item>
                                @csrf @method('PATCH')
                                <input type="number" name="qty" min="1" value="{{ $item->qty }}">
                                <button class="icon-button" type="submit" title="Perbarui">✓</button>
                            </form>
                            <form method="POST" action="{{ route('kasir.cart.remove', $item->id_detail) }}" data-remove-cart-item>
                                @csrf @method('DELETE')
                                <button class="icon-button delete-icon" type="submit" title="Hapus">×</button>
                            </form>
                        </div>
                        <strong class="cart-line-subtotal">Rp {{ number_format($item->subtotal,0,',','.') }}</strong>
                    </div>
                @endforeach
            </div>

            <div class="cart-total">
                <span>Total Pembayaran</span>
                <strong>Rp {{ number_format($cartTotal,0,',','.') }}</strong>
            </div>

            <form method="POST" action="{{ route('kasir.checkout') }}" class="checkout-form" data-checkout>
                @csrf
                <label>Metode Pembayaran</label>
                <select name="metode_pembayaran" data-payment-method>
                    <option value="TUNAI">Tunai</option>
                    <option value="QRIS">QRIS</option>
                    <option value="DEBIT">Debit</option>
                    <option value="TRANSFER">Transfer</option>
                </select>
                <label>Uang Diterima (Rp)</label>
                <input type="number" name="uang_diterima" min="0" step="1" value="{{ old('uang_diterima') }}" placeholder="Masukkan nominal tunai" data-payment-amount>
                <small class="form-hint">Pembayaran non-tunai dianggap sesuai total transaksi. Kembalian dihitung otomatis oleh sistem.</small>
                <button class="button button-primary button-block" type="submit">Proses Pembayaran →</button>
            </form>

            <form method="POST" action="{{ route('kasir.cart.clear') }}" data-clear-cart>
                @csrf @method('DELETE')
                <button class="button button-light button-block" type="submit" onclick="return confirm('Kosongkan seluruh keranjang?')">Kosongkan Keranjang</button>
            </form>
        @else
            <div class="empty-state roomy">Keranjang masih kosong.<br><small>Tambahkan produk dari daftar di sebelah kiri.</small></div>
        @endif
    </aside>
</div>

{{-- Panel transaksi berjalan: pembatalan lewat Transactions API --}}
@if($draft)
    <section class="panel" style="margin-top:1rem">
        <div class="panel-heading">
            <div>
                <h3>Transaksi Berjalan</h3>
                <p>{{ $draft->kode_transaksi }} · status {{ $draft->status }}</p>
            </div>
            <form method="POST" action="{{ route('kasir.transaction.cancel', $draft->id_transaksi) }}" onsubmit="return confirm('Batalkan transaksi berjalan ini?')">
                @csrf
                <button class="button button-danger-soft button-small" type="submit">Batalkan Transaksi</button>
            </form>
        </div>
        <p class="form-hint">Transaksi berstatus DIPROSES belum mengurangi stok kasir. Stok berkurang setelah transaksi difinalisasi melalui pembayaran yang lunas.</p>
    </section>
@endif

@endsection
@push('scripts')
<script src="{{ asset('assets/js/pos.js') }}"></script>
@endpush
