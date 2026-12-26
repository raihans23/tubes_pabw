<?php

namespace App\Http\Controllers\Api\Manager;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\ManagerStockResource;
use App\Http\Resources\StockMovementResource;
use App\Models\Barang;
use App\Models\RiwayatStok;
use App\Models\StokBarang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Manager — Monitoring stok, riwayat mutasi, dan penyesuaian stok.
 *
 * GET  /api/v1/manager/stocks                   -> stok per barang (gudang & kasir)
 * GET  /api/v1/manager/stocks/{id_barang}       -> detail stok satu barang
 * GET  /api/v1/manager/stock-movements          -> riwayat mutasi stok
 * PUT  /api/v1/manager/stocks/{id_stok}/adjust  -> penyesuaian stok (stock opname)
 */
class StockController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $rows = Barang::query()
            ->with(['kategori', 'stok'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', strtoupper((string) $request->input('status'))))
            ->when($request->filled('id_kategori'), fn ($q) => $q->where('id_kategori', (int) $request->input('id_kategori')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(fn ($sub) => $sub->where('nama_barang', 'like', $term)->orWhere('sku', 'like', $term));
            })
            ->orderBy('nama_barang')
            ->paginate(min(100, max(1, (int) $request->input('per_page', 15))))
            ->withQueryString();

        return $this->paginated($rows, ManagerStockResource::class, 'Monitoring stok berhasil diambil.', [
            'total_gudang' => (int) StokBarang::where('lokasi_stok', 'GUDANG')->sum('jumlah_stok'),
            'total_kasir' => (int) StokBarang::where('lokasi_stok', 'KASIR')->sum('jumlah_stok'),
        ]);
    }

    public function show(int $idBarang): JsonResponse
    {
        $barang = Barang::with(['kategori', 'supplier', 'stok'])->whereKey($idBarang)->first();

        if (!$barang) {
            abort(response()->json(['success' => false, 'message' => 'Barang tidak ditemukan.'], 404));
        }

        return $this->ok(new ManagerStockResource($barang), 'Detail stok barang berhasil diambil.');
    }

    public function movements(Request $request): JsonResponse
    {
        $rules = [
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date'],
        ];

        if ($request->filled('tanggal_mulai')) {
            $rules['tanggal_akhir'][] = 'after_or_equal:tanggal_mulai';
        }

        $request->validate($rules);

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
     * Penyesuaian stok (stock opname) oleh manager. Perubahan dicatat sebagai
     * PENYESUAIAN di riwayat_stok.
     */
    public function adjust(Request $request, int $idStok): JsonResponse
    {
        $data = $request->validate([
            'jumlah_stok' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $result = DB::transaction(function () use ($request, $idStok, $data) {
            $stok = StokBarang::with('barang')->whereKey($idStok)->lockForUpdate()->first();

            if (!$stok) {
                abort(response()->json(['success' => false, 'message' => 'Data stok tidak ditemukan.'], 404));
            }

            $sebelum = (int) $stok->jumlah_stok;
            $sesudah = (int) $data['jumlah_stok'];
            $selisih = $sesudah - $sebelum;

            if ($selisih === 0) {
                return [
                    'berubah' => false,
                    'data' => [
                        'id_stok' => (int) $stok->id_stok,
                        'jumlah_stok' => $sebelum,
                    ],
                ];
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
                'keterangan' => $data['keterangan'] ?? 'Penyesuaian stok oleh manager',
                'tanggal' => now(),
            ]);

            return [
                'berubah' => true,
                'data' => [
                    'id_stok' => (int) $stok->id_stok,
                    'id_barang' => (int) $stok->id_barang,
                    'lokasi_stok' => $stok->lokasi_stok,
                    'stok_sebelum' => $sebelum,
                    'jumlah_stok' => $sesudah,
                    'selisih' => $selisih,
                ],
            ];
        });

        if (!$result['berubah']) {
            return $this->ok($result['data'], 'Jumlah stok tidak berubah.');
        }

        return $this->ok($result['data'], 'Stok berhasil disesuaikan dan tercatat di riwayat stok.');
    }
}
