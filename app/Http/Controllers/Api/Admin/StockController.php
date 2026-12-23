<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\StockMovementResource;
use App\Models\RiwayatStok;
use App\Models\StokBarang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Admin — Stocks API (stok_barang + riwayat_stok).
 *
 * GET  /api/v1/admin/stocks            -> stok per barang & lokasi
 * GET  /api/v1/admin/stocks/movements  -> riwayat mutasi stok
 * PUT  /api/v1/admin/stocks/{id_stok}  -> penyesuaian stok (stock opname)
 */
class StockController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $rows = StokBarang::query()
            ->with('barang')
            ->when($request->filled('lokasi_stok'), fn ($q) => $q->where('lokasi_stok', strtoupper((string) $request->input('lokasi_stok'))))
            ->when($request->filled('id_barang'), fn ($q) => $q->where('id_barang', (int) $request->input('id_barang')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->whereHas('barang', fn ($sub) => $sub->where('nama_barang', 'like', $term)->orWhere('sku', 'like', $term));
            })
            ->orderBy('id_barang')
            ->orderBy('lokasi_stok')
            ->get();

        $data = $rows->map(fn ($s) => [
            'id_stok' => (int) $s->id_stok,
            'id_barang' => (int) $s->id_barang,
            'barang' => $s->barang ? [
                'id_barang' => (int) $s->barang->id_barang,
                'nama_barang' => $s->barang->nama_barang,
                'sku' => $s->barang->sku,
                'status' => $s->barang->status,
            ] : null,
            'lokasi_stok' => $s->lokasi_stok,
            'jumlah_stok' => (int) $s->jumlah_stok,
        ])->all();

        return $this->ok($data, 'Daftar stok barang berhasil diambil.', 200, [
            'total_gudang' => (int) $rows->where('lokasi_stok', 'GUDANG')->sum('jumlah_stok'),
            'total_kasir' => (int) $rows->where('lokasi_stok', 'KASIR')->sum('jumlah_stok'),
        ]);
    }

    public function movements(Request $request): JsonResponse
    {
        $rows = RiwayatStok::query()
            ->with(['barang', 'user'])
            ->when($request->filled('id_barang'), fn ($q) => $q->where('id_barang', (int) $request->input('id_barang')))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis', strtoupper((string) $request->input('jenis'))))
            ->when($request->filled('lokasi'), fn ($q) => $q->where('lokasi', strtoupper((string) $request->input('lokasi'))))
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('tanggal', '>=', $request->input('tanggal_mulai')))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('tanggal', '<=', $request->input('tanggal_akhir')))
            ->orderByDesc('tanggal')
            ->orderByDesc('id_riwayat')
            ->paginate(min(100, max(1, (int) $request->input('per_page', 20))))
            ->withQueryString();

        return $this->paginated($rows, StockMovementResource::class, 'Riwayat mutasi stok berhasil diambil.');
    }

    /**
     * Penyesuaian stok (stock opname). Jumlah baru dicatat sebagai PENYESUAIAN.
     */
    public function adjust(Request $request, int $idStok): JsonResponse
    {
        $data = $request->validate([
            'jumlah_stok' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $stok = StokBarang::with('barang')->whereKey($idStok)->first();

        if (!$stok) {
            abort(response()->json(['success' => false, 'message' => 'Data stok tidak ditemukan.'], 404));
        }

        $sebelum = (int) $stok->jumlah_stok;
        $sesudah = (int) $data['jumlah_stok'];
        $selisih = $sesudah - $sebelum;

        if ($selisih === 0) {
            return $this->ok([
                'id_stok' => (int) $stok->id_stok,
                'jumlah_stok' => $sebelum,
            ], 'Jumlah stok tidak berubah.');
        }

        $stok->update(['jumlah_stok' => $sesudah]);

        RiwayatStok::create([
            'id_barang' => $stok->id_barang,
            'id_user' => $this->apiUserId($request),
            'jenis' => 'PENYESUAIAN',
            'lokasi' => $stok->lokasi_stok,
            'jumlah' => abs($selisih),
            'stok_sebelum' => $sebelum,
            'stok_sesudah' => $sesudah,
            'referensi_tabel' => 'stok_barang',
            'referensi_id' => $stok->id_stok,
            'keterangan' => $data['keterangan'] ?? 'Penyesuaian stok oleh admin',
            'tanggal' => now(),
        ]);

        return $this->ok([
            'id_stok' => (int) $stok->id_stok,
            'id_barang' => (int) $stok->id_barang,
            'lokasi_stok' => $stok->lokasi_stok,
            'stok_sebelum' => $sebelum,
            'jumlah_stok' => $sesudah,
            'selisih' => $selisih,
        ], 'Stok berhasil disesuaikan dan tercatat di riwayat stok.');
    }
}
