<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $role = $this->currentUser()['role'] ?? '';

        return match ($role) {
            'admin' => $this->admin(),
            'manager' => $this->manager(),
            'kasir' => $this->cashier(),
            default => abort(403),
        };
    }

    private function admin()
    {
        $stats = [
            'products' => DB::table('barang')->count(),
            'incoming' => (int) DB::table('detail_barang_masuk')->whereIn('id_masuk', function ($q) {
                $q->select('id_masuk')->from('barang_masuk')->whereMonth('tanggal_masuk', now()->month)->whereYear('tanggal_masuk', now()->year);
            })->sum('jumlah'),
            'outgoing' => (int) DB::table('detail_barang_keluar')->whereIn('id_keluar', function ($q) {
                $q->select('id_keluar')->from('barang_keluar')->whereMonth('tanggal_keluar', now()->month)->whereYear('tanggal_keluar', now()->year);
            })->sum('jumlah'),
            'revenue' => (float) DB::table('transaksi')->where('status', 'SELESAI')->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->sum('total'),
        ];

        $activity = DB::table('riwayat_stok as rs')
            ->leftJoin('barang as b', 'b.id_barang', '=', 'rs.id_barang')
            ->leftJoin('users as u', 'u.id_user', '=', 'rs.id_user')
            ->select('rs.*', 'b.nama_barang', 'u.nama as nama_user')
            ->orderByDesc('rs.tanggal')->limit(8)->get();

        $lowStock = DB::table('barang as b')
            ->leftJoin('stok_barang as sb', function ($join) {
                $join->on('sb.id_barang', '=', 'b.id_barang')->where('sb.lokasi_stok', '=', 'GUDANG');
            })
            ->select('b.nama_barang', 'b.sku', DB::raw('COALESCE(sb.jumlah_stok, 0) as stok'))
            ->whereRaw('COALESCE(sb.jumlah_stok, 0) <= 10')
            ->orderBy('stok')->limit(6)->get();

        return view('dashboard.index', compact('stats', 'activity', 'lowStock'));
    }

    private function manager()
    {
        $stats = [
            'products' => DB::table('barang')->where('status', 'AKTIF')->count(),
            'warehouse' => (int) DB::table('stok_barang')->where('lokasi_stok', 'GUDANG')->sum('jumlah_stok'),
            'cashier' => (int) DB::table('stok_barang')->where('lokasi_stok', 'KASIR')->sum('jumlah_stok'),
            'sales' => (float) DB::table('transaksi')->where('status', 'SELESAI')->whereDate('tanggal', today())->sum('total'),
        ];
        $activity = DB::table('riwayat_stok as rs')->leftJoin('barang as b', 'b.id_barang', '=', 'rs.id_barang')->leftJoin('users as u', 'u.id_user', '=', 'rs.id_user')->select('rs.*', 'b.nama_barang', 'u.nama as nama_user')->orderByDesc('rs.tanggal')->limit(8)->get();
        $lowStock = DB::table('barang as b')->leftJoin('stok_barang as sb', function ($join) { $join->on('sb.id_barang', '=', 'b.id_barang')->where('sb.lokasi_stok', '=', 'GUDANG'); })->select('b.nama_barang', 'b.sku', DB::raw('COALESCE(sb.jumlah_stok,0) as stok'))->whereRaw('COALESCE(sb.jumlah_stok,0) <= 10')->orderBy('stok')->limit(6)->get();

        return view('dashboard.index', compact('stats', 'activity', 'lowStock'));
    }

    private function cashier()
    {
        $userId = $this->currentUser()['id_user'];
        $stats = [
            'transactions' => DB::table('transaksi')->where('id_user', $userId)->count(),
            'sales' => (float) DB::table('transaksi')->where('id_user', $userId)->whereDate('tanggal', today())->sum('total'),
            'this_month' => (int) DB::table('transaksi')->where('id_user', $userId)->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->count(),
            'cashier_stock' => (int) DB::table('stok_barang')->where('lokasi_stok', 'KASIR')->sum('jumlah_stok'),
        ];
        $activity = DB::table('transaksi')->where('id_user', $userId)->orderByDesc('tanggal')->limit(8)->get();
        $lowStock = collect();

        return view('dashboard.cashier', compact('stats', 'activity', 'lowStock'));
    }
}
