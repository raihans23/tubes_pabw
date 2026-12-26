@extends('layouts.app')
@section('title', 'Riwayat Transaksi')
@section('heading', 'Riwayat Transaksi')
@section('content')
<div class="page-toolbar">
    <p>Daftar penjualan yang telah Anda proses.</p>
    <a class="button button-primary" href="{{ route('kasir.pos') }}">＋ Transaksi Baru</a>
</div>
<section class="panel">
    <form method="GET" class="filter-row">
        <label>Dari<input type="date" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}"></label>
        <label>Sampai<input type="date" name="tanggal_akhir" value="{{ request('tanggal_akhir') }}"></label>
        <button class="button button-primary" type="submit">Filter</button>
        <a class="button button-light" href="{{ route('kasir.history') }}">Reset</a>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Kode Transaksi</th><th>Tanggal</th><th>Total</th><th>Pembayaran</th>
                <th>Diterima</th><th>Kembalian</th><th>Status</th><th></th>
            </tr>
            </thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><strong>{{ $row->kode_transaksi }}</strong></td>
                    <td>{{ \Carbon\Carbon::parse($row->tanggal)->format('d/m/Y H:i') }}</td>
                    <td>Rp {{ number_format($row->total,0,',','.') }}</td>
                    <td>{{ $row->metode_pembayaran ?? '-' }}</td>
                    <td>Rp {{ number_format($row->uang_diterima,0,',','.') }}</td>
                    <td>Rp {{ number_format($row->kembalian,0,',','.') }}</td>
                    <td>
                        <span class="tag {{ $row->status === 'SELESAI' ? 'tag-success' : ($row->status === 'REFUND' ? 'tag-danger' : 'tag-warning') }}">
                            {{ $row->status }}
                        </span>
                    </td>
                    <td><a class="button button-small button-soft" href="{{ route('kasir.history.detail',$row->id_transaksi) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty-state">Belum ada riwayat transaksi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $rows->links() }}</div>
</section>
@endsection
