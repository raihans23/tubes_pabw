<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockController extends Controller
{
    public function index(string $type)
    {
        abort_unless(in_array($type, ['incoming', 'outgoing', 'distribution'], true), 404);

        if ($type === 'incoming') {
            $details = DB::table('detail_barang_masuk as d')->selectRaw('COUNT(*)')->whereColumn('d.id_masuk', 'h.id_masuk');
            $units = DB::table('detail_barang_masuk as d')->selectRaw('COALESCE(SUM(d.jumlah),0)')->whereColumn('d.id_masuk', 'h.id_masuk');
            $rows = DB::table('barang_masuk as h')->join('supplier as s', 's.id_supplier', '=', 'h.id_supplier')->join('users as u', 'u.id_user', '=', 'h.id_user')
                ->select('h.*', 's.nama_supplier', 'u.nama as nama_user')->selectSub($details, 'jenis_barang')->selectSub($units, 'total_unit')
                ->orderByDesc('h.tanggal_masuk')->paginate(12);
        } elseif ($type === 'outgoing') {
            $details = DB::table('detail_barang_keluar as d')->selectRaw('COUNT(*)')->whereColumn('d.id_keluar', 'h.id_keluar');
            $units = DB::table('detail_barang_keluar as d')->selectRaw('COALESCE(SUM(d.jumlah),0)')->whereColumn('d.id_keluar', 'h.id_keluar');
            $rows = DB::table('barang_keluar as h')->join('users as u', 'u.id_user', '=', 'h.id_user')
                ->select('h.*', 'u.nama as nama_user')->selectSub($details, 'jenis_barang')->selectSub($units, 'total_unit')
                ->orderByDesc('h.tanggal_keluar')->paginate(12);
        } else {
            $details = DB::table('detail_distribusi as d')->selectRaw('COUNT(*)')->whereColumn('d.id_distribusi', 'h.id_distribusi');
            $units = DB::table('detail_distribusi as d')->selectRaw('COALESCE(SUM(d.jumlah),0)')->whereColumn('d.id_distribusi', 'h.id_distribusi');
            $rows = DB::table('distribusi_stok as h')->join('users as u', 'u.id_user', '=', 'h.id_user')
                ->select('h.*', 'u.nama as nama_user')->selectSub($details, 'jenis_barang')->selectSub($units, 'total_unit')
                ->orderByDesc('h.tanggal_distribusi')->paginate(12);
        }

        return view('stock.index', compact('type', 'rows'));
    }

    public function create(string $type)
    {
        abort_unless(in_array($type, ['incoming', 'outgoing', 'distribution'], true), 404);
        $products = DB::table('barang as b')
            ->leftJoin('stok_barang as g', function ($join) { $join->on('g.id_barang', '=', 'b.id_barang')->where('g.lokasi_stok', '=', 'GUDANG'); })
            ->leftJoin('stok_barang as c', function ($join) { $join->on('c.id_barang', '=', 'b.id_barang')->where('c.lokasi_stok', '=', 'KASIR'); })
            ->where('b.status', 'AKTIF')
            ->select('b.*', DB::raw('COALESCE(g.jumlah_stok,0) as stok_gudang'), DB::raw('COALESCE(c.jumlah_stok,0) as stok_kasir'))
            ->orderBy('b.nama_barang')->get();
        $suppliers = DB::table('supplier')->where('status', 'AKTIF')->orderBy('nama_supplier')->get();
        return view('stock.form', compact('type', 'products', 'suppliers'));
    }

    public function storeIncoming(Request $request)
    {
        $data = $request->validate([
            'id_supplier' => ['required', 'integer', 'exists:supplier,id_supplier'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'distinct', 'exists:barang,id_barang'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga_beli' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($data) {
            $userId = $this->currentUser()['id_user'];
            $headerId = DB::table('barang_masuk')->insertGetId([
                'kode_masuk' => $this->code('BM'), 'tanggal_masuk' => now(), 'id_supplier' => $data['id_supplier'],
                'id_user' => $userId, 'catatan' => $data['catatan'] ?? null, 'id_pemeriksaan' => null,
            ]);

            foreach ($data['items'] as $item) {
                $product = DB::table('barang')->where('id_barang', $item['id_barang'])->lockForUpdate()->first();
                if (!$product) {
                    throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan.']);
                }
                DB::table('detail_barang_masuk')->insert([
                    'id_masuk' => $headerId, 'id_barang' => $item['id_barang'],
                    'jumlah' => $item['jumlah'], 'harga_beli' => $item['harga_beli'], 'id_detail_pemesanan' => null,
                ]);
                $this->changeStock((int) $item['id_barang'], 'GUDANG', (int) $item['jumlah'], $userId, 'BARANG_MASUK', 'barang_masuk', $headerId, 'Barang masuk '.$this->codeFor('barang_masuk', $headerId));
            }

            $this->notifyAdmins('Barang Masuk Berhasil', 'Penerimaan barang masuk tercatat dengan kode '.$this->codeFor('barang_masuk', $headerId).'.', 'BARANG_MASUK');
        });

        return redirect()->route('admin.stock.index', 'incoming')->with('success', 'Barang masuk berhasil dicatat dan stok gudang diperbarui.');
    }

    public function storeOutgoing(Request $request)
    {
        $data = $request->validate([
            'lokasi_stok' => ['required', 'in:GUDANG,KASIR'],
            'alasan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'distinct', 'exists:barang,id_barang'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($data) {
            $userId = $this->currentUser()['id_user'];
            $headerId = DB::table('barang_keluar')->insertGetId([
                'kode_keluar' => $this->code('BKL'), 'tanggal_keluar' => now(), 'id_user' => $userId,
                'lokasi_stok' => $data['lokasi_stok'], 'alasan' => $data['alasan'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                DB::table('detail_barang_keluar')->insert(['id_keluar' => $headerId, 'id_barang' => $item['id_barang'], 'jumlah' => $item['jumlah']]);
                $this->changeStock((int) $item['id_barang'], $data['lokasi_stok'], -(int) $item['jumlah'], $userId, 'BARANG_KELUAR', 'barang_keluar', $headerId, $data['alasan'] ?? 'Barang keluar');
            }
        });

        return redirect()->route('admin.stock.index', 'outgoing')->with('success', 'Barang keluar berhasil dicatat.');
    }

    public function storeDistribution(Request $request)
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'distinct', 'exists:barang,id_barang'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($data) {
            $userId = $this->currentUser()['id_user'];
            $headerId = DB::table('distribusi_stok')->insertGetId([
                'kode_distribusi' => $this->code('DST'), 'tanggal_distribusi' => now(), 'id_user' => $userId, 'catatan' => $data['catatan'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                DB::table('detail_distribusi')->insert(['id_distribusi' => $headerId, 'id_barang' => $item['id_barang'], 'jumlah' => $item['jumlah']]);
                $this->changeStock((int) $item['id_barang'], 'GUDANG', -(int) $item['jumlah'], $userId, 'DISTRIBUSI', 'distribusi_stok', $headerId, 'Distribusi dari gudang ke kasir');
                $this->changeStock((int) $item['id_barang'], 'KASIR', (int) $item['jumlah'], $userId, 'DISTRIBUSI', 'distribusi_stok', $headerId, 'Penerimaan distribusi dari gudang');
            }
            $this->notifyAdmins('Distribusi Stok Berhasil', 'Distribusi dengan kode '.$this->codeFor('distribusi_stok', $headerId).' berhasil disimpan.', 'DISTRIBUSI');
        });

        return redirect()->route('admin.stock.index', 'distribution')->with('success', 'Distribusi stok berhasil. Stok gudang dan kasir sudah diperbarui.');
    }

    private function changeStock(int $productId, string $location, int $delta, int $userId, string $kind, string $referenceTable, int $referenceId, ?string $description = null): void
    {
        $row = DB::table('stok_barang')->where('id_barang', $productId)->where('lokasi_stok', $location)->lockForUpdate()->first();
        $before = (int) ($row->jumlah_stok ?? 0);
        $after = $before + $delta;
        if ($after < 0) {
            $productName = DB::table('barang')->where('id_barang', $productId)->value('nama_barang');
            throw ValidationException::withMessages(['items' => "Stok {$location} untuk {$productName} tidak mencukupi. Tersedia {$before} unit."]);
        }

        if ($row) {
            DB::table('stok_barang')->where('id_stok', $row->id_stok)->update(['jumlah_stok' => $after]);
        } else {
            if ($delta < 0) {
                throw ValidationException::withMessages(['items' => 'Stok pada lokasi tersebut belum tersedia.']);
            }
            DB::table('stok_barang')->insert(['id_barang' => $productId, 'lokasi_stok' => $location, 'jumlah_stok' => $after]);
        }

        DB::table('riwayat_stok')->insert([
            'id_barang' => $productId, 'id_user' => $userId, 'jenis' => $kind, 'lokasi' => $location,
            'jumlah' => abs($delta), 'stok_sebelum' => $before, 'stok_sesudah' => $after,
            'referensi_tabel' => $referenceTable, 'referensi_id' => $referenceId, 'keterangan' => $description, 'tanggal' => now(),
        ]);
    }

    private function notifyAdmins(string $title, string $message, string $category): void
    {
        $admins = DB::table('users')->where('role', 'admin')->pluck('id_user');
        foreach ($admins as $adminId) {
            DB::table('notifikasi')->insert([
                'id_user' => $adminId, 'judul' => $title, 'pesan' => $message,
                'kategori' => $category, 'tanggal' => now(), 'status' => 'BELUM_DIBACA',
            ]);
        }
    }

    private function code(string $prefix): string
    {
        return $prefix.'-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4));
    }

    private function codeFor(string $table, int $id): string
    {
        $map = ['barang_masuk' => ['barang_masuk', 'id_masuk', 'kode_masuk'], 'distribusi_stok' => ['distribusi_stok', 'id_distribusi', 'kode_distribusi']];
        if (!isset($map[$table])) return (string) $id;
        [$t, $key, $field] = $map[$table];
        return (string) DB::table($t)->where($key, $id)->value($field);
    }
}
