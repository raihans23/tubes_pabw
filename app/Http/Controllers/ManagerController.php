<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
<<<<<<< HEAD
=======
use Illuminate\Support\Facades\Hash;
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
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
<<<<<<< HEAD
=======
        // Menampilkan daftar pengguna
    public function users(Request $request)
    {
        $rows = DB::table('users')
            ->select('id_user', 'nama', 'email', 'role', 'status', 'created_at')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%' . $request->q . '%';

                $query->where(function ($sub) use ($term) {
                    $sub->where('nama', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->where('role', $request->role);
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $totalPengguna = DB::table('users')->count();
        $penggunaAktif = DB::table('users')->where('status', 'aktif')->count();
        $penggunaNonaktif = DB::table('users')->where('status', 'nonaktif')->count();

        return view('manager.users', compact(
            'rows',
            'totalPengguna',
            'penggunaAktif',
            'penggunaNonaktif'
        ));
    }

    // Menambahkan pengguna baru
    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:admin,manager,kasir'],
        ]);

        DB::table('users')->insert([
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'status' => 'aktif',
            'created_at' => now(),
        ]);

        return redirect()->route('manager.users')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    // Mengedit data pengguna
    public function updateUser(Request $request, int $id)
    {
        $user = DB::table('users')->where('id_user', $id)->first();

        abort_if(!$user, 404);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,' . $id . ',id_user'],
            'role' => ['required', 'in:admin,manager,kasir'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $data = [
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        DB::table('users')
            ->where('id_user', $id)
            ->update($data);

        return redirect()->route('manager.users')
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    // Mengaktifkan atau menonaktifkan pengguna
    public function updateUserStatus(int $id)
    {
        $user = DB::table('users')->where('id_user', $id)->first();

        abort_if(!$user, 404);

        $currentUserId = session('auth_user.id_user');

        if ((int) $currentUserId === (int) $id) {
            return back()->with('error', 'Kamu tidak dapat menonaktifkan akun sendiri.');
        }

        $newStatus = $user->status === 'aktif' ? 'nonaktif' : 'aktif';

        DB::table('users')
            ->where('id_user', $id)
            ->update(['status' => $newStatus]);

        return redirect()->route('manager.users')
            ->with('success', 'Status pengguna berhasil diubah.');
    }
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
}
