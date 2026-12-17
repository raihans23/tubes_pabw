<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManagerController extends Controller
{
    public function stock(Request $request)
    {
        $rows = DB::table('barang as b')
            ->leftJoin('kategori as k', 'k.id_kategori', '=', 'b.id_kategori')
            ->leftJoin('stok_barang as g', function ($join) { $join->on('g.id_barang', '=', 'b.id_barang')->where('g.lokasi_stok', '=', 'GUDANG'); })
            ->leftJoin('stok_barang as c', function ($join) { $join->on('c.id_barang', '=', 'b.id_barang')->where('c.lokasi_stok', '=', 'KASIR'); })
            ->select('b.id_barang', 'b.nama_barang', 'b.sku', 'b.status', 'k.nama_kategori', DB::raw('COALESCE(g.jumlah_stok,0) as stok_gudang'), DB::raw('COALESCE(c.jumlah_stok,0) as stok_kasir'))
            ->when($request->filled('q'), function ($q) use ($request) { $term = '%'.$request->q.'%'; $q->where(fn ($sub) => $sub->where('b.nama_barang', 'like', $term)->orWhere('b.sku', 'like', $term)); })
            ->orderBy('b.nama_barang')->paginate(15)->withQueryString();
        return view('manager.stock', compact('rows'));
    }

    public function history(Request $request)
    {
        $rows = DB::table('riwayat_stok as r')->join('barang as b', 'b.id_barang', '=', 'r.id_barang')->join('users as u', 'u.id_user', '=', 'r.id_user')
            ->select('r.*', 'b.nama_barang', 'b.sku', 'u.nama as nama_user')
            ->when($request->filled('jenis'), fn ($q) => $q->where('r.jenis', $request->jenis))
            ->when($request->filled('lokasi'), fn ($q) => $q->where('r.lokasi', $request->lokasi))
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('r.tanggal', '>=', $request->tanggal_mulai))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('r.tanggal', '<=', $request->tanggal_akhir))
            ->orderByDesc('r.tanggal')->paginate(20)->withQueryString();
        return view('manager.history', compact('rows'));
    }

    public function reports(Request $request)
    {
        $from = $request->input('tanggal_mulai', now()->startOfMonth()->toDateString());
        $to = $request->input('tanggal_akhir', today()->toDateString());
        $sales = DB::table('transaksi')->where('status', 'SELESAI')->whereDate('tanggal', '>=', $from)->whereDate('tanggal', '<=', $to);
        $summary = [
            'revenue' => (float) (clone $sales)->sum('total'),
            'transactions' => (int) (clone $sales)->count(),
            'incoming' => (int) DB::table('detail_barang_masuk as d')->join('barang_masuk as h', 'h.id_masuk', '=', 'd.id_masuk')->whereDate('h.tanggal_masuk', '>=', $from)->whereDate('h.tanggal_masuk', '<=', $to)->sum('d.jumlah'),
            'outgoing' => (int) DB::table('detail_barang_keluar as d')->join('barang_keluar as h', 'h.id_keluar', '=', 'd.id_keluar')->whereDate('h.tanggal_keluar', '>=', $from)->whereDate('h.tanggal_keluar', '<=', $to)->sum('d.jumlah'),
            'distributed' => (int) DB::table('detail_distribusi as d')->join('distribusi_stok as h', 'h.id_distribusi', '=', 'd.id_distribusi')->whereDate('h.tanggal_distribusi', '>=', $from)->whereDate('h.tanggal_distribusi', '<=', $to)->sum('d.jumlah'),
        ];
        $salesRows = (clone $sales)->leftJoin('users as u', 'u.id_user', '=', 'transaksi.id_user')->select('transaksi.*', 'u.nama as nama_kasir')->orderByDesc('tanggal')->paginate(15)->withQueryString();
        return view('manager.reports', compact('summary', 'salesRows', 'from', 'to'));
    }

    public function performance(Request $request)
    {
        $rows = DB::table('detail_transaksi as d')->join('transaksi as t', 't.id_transaksi', '=', 'd.id_transaksi')->join('barang as b', 'b.id_barang', '=', 'd.id_barang')
            ->where('t.status', 'SELESAI')
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('t.tanggal', '>=', $request->tanggal_mulai))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('t.tanggal', '<=', $request->tanggal_akhir))
            ->select('b.id_barang', 'b.nama_barang', 'b.sku', DB::raw('SUM(d.qty) as total_terjual'), DB::raw('SUM(d.subtotal) as omzet'), DB::raw('SUM((d.harga - d.harga_modal) * d.qty) as laba_kotor'))
            ->groupBy('b.id_barang', 'b.nama_barang', 'b.sku')->orderByDesc('total_terjual')->paginate(15)->withQueryString();
        return view('manager.performance', compact('rows'));
    }

    public function export(string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['sales', 'stock-history'], true), 404);
        $filename = 'transistock-'.$type.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($type) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            if ($type === 'sales') {
                fputcsv($out, ['Kode Transaksi', 'Tanggal', 'Kasir', 'Total', 'Metode Pembayaran', 'Status']);
                DB::table('transaksi as t')->join('users as u', 'u.id_user', '=', 't.id_user')->orderBy('t.tanggal')->select('t.*', 'u.nama as nama_kasir')->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $row) fputcsv($out, [$row->kode_transaksi, $row->tanggal, $row->nama_kasir, $row->total, $row->metode_pembayaran, $row->status]);
                });
            } else {
                fputcsv($out, ['Tanggal', 'Produk', 'SKU', 'Jenis', 'Lokasi', 'Jumlah', 'Stok Sebelum', 'Stok Sesudah', 'Petugas', 'Keterangan']);
                DB::table('riwayat_stok as r')->join('barang as b', 'b.id_barang', '=', 'r.id_barang')->join('users as u', 'u.id_user', '=', 'r.id_user')->orderBy('r.tanggal')->select('r.*', 'b.nama_barang', 'b.sku', 'u.nama as petugas')->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $row) fputcsv($out, [$row->tanggal, $row->nama_barang, $row->sku, $row->jenis, $row->lokasi, $row->jumlah, $row->stok_sebelum, $row->stok_sesudah, $row->petugas, $row->keterangan]);
                });
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
