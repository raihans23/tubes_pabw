<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    public function index()
    {
        $detailCount = DB::table('detail_pemesanan as d')->selectRaw('COUNT(*)')->whereColumn('d.id_pemesanan', 'p.id_pemesanan');
        $detailUnits = DB::table('detail_pemesanan as d')->selectRaw('COALESCE(SUM(d.jumlah_pesan),0)')->whereColumn('d.id_pemesanan', 'p.id_pemesanan');
        $rows = DB::table('pemesanan as p')
            ->join('supplier as s', 's.id_supplier', '=', 'p.id_supplier')
            ->join('users as u', 'u.id_user', '=', 'p.id_user')
            ->select('p.*', 's.nama_supplier', 'u.nama as nama_user')
            ->selectSub($detailCount, 'jenis_barang')->selectSub($detailUnits, 'total_unit')
            ->orderByDesc('p.tanggal_pesan')->paginate(12);

        return view('purchases.index', compact('rows'));
    }

    public function create()
    {
        $suppliers = DB::table('supplier')->where('status', 'AKTIF')->orderBy('nama_supplier')->get();
        $products = DB::table('barang')->where('status', 'AKTIF')->orderBy('nama_barang')->get();
        return view('purchases.create', compact('suppliers', 'products'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_supplier' => ['required', 'integer', 'exists:supplier,id_supplier'],
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'distinct', 'exists:barang,id_barang'],
            'items.*.jumlah_pesan' => ['required', 'integer', 'min:1'],
            'items.*.harga_pesan' => ['required', 'numeric', 'min:0'],
        ]);

        $id = DB::transaction(function () use ($data) {
            $id = DB::table('pemesanan')->insertGetId([
                'kode_pemesanan' => 'PO-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
                'tanggal_pesan' => now(), 'id_supplier' => $data['id_supplier'],
                'id_user' => $this->currentUser()['id_user'], 'status' => 'DIPESAN', 'catatan' => $data['catatan'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $product = DB::table('barang')->where('id_barang', $item['id_barang'])->first();
                DB::table('detail_pemesanan')->insert([
                    'id_pemesanan' => $id, 'id_barang' => $item['id_barang'],
                    'jumlah_pesan' => $item['jumlah_pesan'], 'harga_pesan' => $item['harga_pesan'],
                    'jumlah_diperiksa' => 0, 'jumlah_layak' => 0, 'jumlah_tidak_layak' => 0,
                    'catatan_pemeriksaan' => null,
                ]);
            }
            return $id;
        });

        return redirect()->route('admin.purchases.show', $id)->with('success', 'Pemesanan supplier berhasil dibuat. Lanjutkan pemeriksaan setelah barang diterima.');
    }

    public function show(int $id)
    {
        $purchase = DB::table('pemesanan as p')->join('supplier as s', 's.id_supplier', '=', 'p.id_supplier')->join('users as u', 'u.id_user', '=', 'p.id_user')->select('p.*', 's.nama_supplier', 'u.nama as nama_user')->where('p.id_pemesanan', $id)->first();
        abort_unless($purchase, 404);
        $items = DB::table('detail_pemesanan as d')->join('barang as b', 'b.id_barang', '=', 'd.id_barang')->select('d.*', 'b.nama_barang', 'b.sku')->where('d.id_pemesanan', $id)->get();
        $inspection = DB::table('pemeriksaan_barang')->where('id_pemesanan', $id)->first();
        return view('purchases.show', compact('purchase', 'items', 'inspection'));
    }

    public function inspect(Request $request, int $id)
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.jumlah_diperiksa' => ['required', 'integer', 'min:0'],
            'items.*.jumlah_layak' => ['required', 'integer', 'min:0'],
            'items.*.catatan_pemeriksaan' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($id, $data) {
            $purchase = DB::table('pemesanan')->where('id_pemesanan', $id)->lockForUpdate()->first();
            if (!$purchase) abort(404);
            if (DB::table('pemeriksaan_barang')->where('id_pemesanan', $id)->exists()) {
                throw ValidationException::withMessages(['items' => 'Pemesanan ini sudah pernah diperiksa.']);
            }
            if ($purchase->status !== 'DIPESAN') {
                throw ValidationException::withMessages(['items' => 'Hanya pemesanan berstatus DIPESAN yang dapat diperiksa.']);
            }

            $details = DB::table('detail_pemesanan')->where('id_pemesanan', $id)->get();
            $inspectionId = DB::table('pemeriksaan_barang')->insertGetId([
                'id_pemesanan' => $id, 'id_user' => $this->currentUser()['id_user'],
                'tanggal_pemeriksaan' => now(), 'catatan' => $data['catatan'] ?? null,
            ]);

            $incomingId = DB::table('barang_masuk')->insertGetId([
                'kode_masuk' => 'BM-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
                'tanggal_masuk' => now(), 'id_supplier' => $purchase->id_supplier,
                'id_user' => $this->currentUser()['id_user'], 'catatan' => $data['catatan'] ?? 'Penerimaan dari pemesanan '.$purchase->kode_pemesanan,
                'id_pemeriksaan' => $inspectionId,
            ]);

            foreach ($details as $detail) {
                $input = $data['items'][$detail->id_detail_pemesanan] ?? null;
                if (!$input) {
                    throw ValidationException::withMessages(['items' => 'Data pemeriksaan setiap barang harus diisi.']);
                }
                $checked = (int) $input['jumlah_diperiksa'];
                $good = (int) $input['jumlah_layak'];
                if ($checked > (int) $detail->jumlah_pesan || $good > $checked) {
                    throw ValidationException::withMessages(['items' => 'Jumlah diperiksa tidak boleh melebihi jumlah pesan dan jumlah layak tidak boleh melebihi jumlah diperiksa.']);
                }
                $bad = $checked - $good;
                DB::table('detail_pemesanan')->where('id_detail_pemesanan', $detail->id_detail_pemesanan)->update([
                    'jumlah_diperiksa' => $checked, 'jumlah_layak' => $good,
                    'jumlah_tidak_layak' => $bad, 'catatan_pemeriksaan' => $input['catatan_pemeriksaan'] ?? null,
                ]);

                if ($good > 0) {
                    DB::table('detail_barang_masuk')->insert([
                        'id_masuk' => $incomingId, 'id_barang' => $detail->id_barang,
                        'jumlah' => $good, 'harga_beli' => $detail->harga_pesan,
                        'id_detail_pemesanan' => $detail->id_detail_pemesanan,
                    ]);
                    $this->increaseWarehouseStock((int) $detail->id_barang, $good, (int) $this->currentUser()['id_user'], $incomingId, $purchase->kode_pemesanan);
                }
            }

            DB::table('pemesanan')->where('id_pemesanan', $id)->update(['status' => 'DITERIMA']);
            DB::table('notifikasi')->insert([
                'id_user' => null, 'judul' => 'Pemeriksaan Barang Selesai',
                'pesan' => 'Pemesanan '.$purchase->kode_pemesanan.' sudah diperiksa dan barang layak masuk ke stok gudang.',
                'kategori' => 'BARANG_MASUK', 'tanggal' => now(), 'status' => 'BELUM_DIBACA',
            ]);
        });

        return redirect()->route('admin.purchases.show', $id)->with('success', 'Pemeriksaan selesai. Barang yang layak sudah ditambahkan ke stok gudang.');
    }

    private function increaseWarehouseStock(int $productId, int $quantity, int $userId, int $referenceId, string $poCode): void
    {
        $row = DB::table('stok_barang')->where('id_barang', $productId)->where('lokasi_stok', 'GUDANG')->lockForUpdate()->first();
        $before = (int) ($row->jumlah_stok ?? 0);
        $after = $before + $quantity;
        if ($row) {
            DB::table('stok_barang')->where('id_stok', $row->id_stok)->update(['jumlah_stok' => $after]);
        } else {
            DB::table('stok_barang')->insert(['id_barang' => $productId, 'lokasi_stok' => 'GUDANG', 'jumlah_stok' => $after]);
        }
        DB::table('riwayat_stok')->insert([
            'id_barang' => $productId, 'id_user' => $userId, 'jenis' => 'BARANG_MASUK', 'lokasi' => 'GUDANG',
            'jumlah' => $quantity, 'stok_sebelum' => $before, 'stok_sesudah' => $after,
            'referensi_tabel' => 'barang_masuk', 'referensi_id' => $referenceId,
            'keterangan' => 'Penerimaan dari pemesanan '.$poCode, 'tanggal' => now(),
        ]);
    }
}
