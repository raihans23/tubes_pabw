@extends('layouts.app')
@section('title', 'Struk Transaksi')
@section('heading', 'Struk Transaksi')
@section('content')
@php
    $statusTag = $transaction->status === 'SELESAI' ? 'tag-success' : ($transaction->status === 'REFUND' ? 'tag-danger' : 'tag-warning');
@endphp
<div class="receipt-wrap">
    <section class="panel receipt-panel">
        <div class="receipt-brand">
            <img src="{{ asset('images/logo-transistock.webp') }}" alt="TransiStock">
            <div><h2>TransiStock</h2><small>Bukti Transaksi Penjualan</small></div>
        </div>
        <div class="receipt-code">
            <span>Kode Transaksi</span>
            <strong>{{ $transaction->kode_transaksi }}</strong>
            <small>{{ \Carbon\Carbon::parse($transaction->tanggal)->format('d F Y, H:i') }}</small>
            <span class="tag {{ $statusTag }}">{{ $transaction->status }}</span>
        </div>
        <div class="receipt-meta">
            <div><small>Kasir</small><strong>{{ $transaction->user->nama ?? 'Kasir' }}</strong></div>
            <div><small>Metode Pembayaran</small><strong>{{ $transaction->metode_pembayaran ?? '-' }}</strong></div>
        </div>

        <div class="table-wrap">
            <table>
                <thead><tr><th>Produk</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead>
                <tbody>
                @forelse($items as $item)
                    <tr>
                        <td>{{ $item->barang->nama_barang ?? 'Produk' }}<small class="cell-sub">{{ $item->barang->sku ?? '' }}</small></td>
                        <td>{{ $item->qty }}</td>
                        <td>Rp {{ number_format($item->harga,0,',','.') }}</td>
                        <td>Rp {{ number_format($item->subtotal,0,',','.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-state">Tidak ada detail barang.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="receipt-totals">
            <div><span>Total</span><strong>Rp {{ number_format($transaction->total,0,',','.') }}</strong></div>
            <div><span>Uang Diterima</span><strong>Rp {{ number_format($transaction->uang_diterima,0,',','.') }}</strong></div>
            <div class="receipt-change"><span>Kembalian</span><strong>Rp {{ number_format($transaction->kembalian,0,',','.') }}</strong></div>
        </div>

        @if($pembayaran->isNotEmpty())
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Pembayaran</th><th>Metode</th><th>Jumlah</th><th>Diterima</th><th>Kembalian</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach($pembayaran as $bayar)
                        <tr>
                            <td>{{ $bayar->tanggal_bayar ? \Carbon\Carbon::parse($bayar->tanggal_bayar)->format('d/m/Y H:i') : '-' }}</td>
                            <td>{{ $bayar->metode_pembayaran }}</td>
                            <td>Rp {{ number_format($bayar->jumlah,0,',','.') }}</td>
                            <td>Rp {{ number_format($bayar->uang_diterima,0,',','.') }}</td>
                            <td>Rp {{ number_format($bayar->kembalian,0,',','.') }}</td>
                            <td><span class="tag {{ $bayar->status === 'BERHASIL' ? 'tag-success' : 'tag-muted' }}">{{ $bayar->status }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="receipt-thanks">Terima kasih telah berbelanja.</div>

        <div class="form-actions no-print">
            <a class="button button-light" href="{{ route('kasir.history') }}">Kembali ke Riwayat</a>
            <button class="button button-soft" type="button" onclick="window.print()">Cetak Struk</button>
            @if($transaction->status === 'SELESAI')
                <form method="POST" action="{{ route('kasir.transaction.cancel', $transaction->id_transaksi) }}" onsubmit="return confirm('Batalkan transaksi ini? Stok kasir akan dikembalikan.')">
                    @csrf
                    <button class="button button-danger-soft" type="submit">Batalkan Transaksi</button>
                </form>
            @endif
            <a class="button button-primary" href="{{ route('kasir.pos') }}">Transaksi Baru</a>
        </div>
    </section>
</div>
@endsection
