<?php

namespace App\Http\Controllers\Api\Manager;

use App\Http\Controllers\Api\ApiController;
use App\Http\Resources\ProductPerformanceResource;
use App\Http\Resources\SalesReportResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Manager — Laporan penjualan & performa produk.
 *
 * GET /api/v1/manager/reports/sales?tanggal_mulai=&tanggal_akhir=
 * GET /api/v1/manager/reports/performance?tanggal_mulai=&tanggal_akhir=
 */
class ReportController extends ApiController
{
    public function sales(Request $request): JsonResponse
    {
        $data = $this->validateRange($request);

        $from = $data['tanggal_mulai'] ?? now()->startOfMonth()->toDateString();
        $to = $data['tanggal_akhir'] ?? today()->toDateString();

        $sales = DB::table('transaksi')
            ->where('status', 'SELESAI')
            ->whereDate('tanggal', '>=', $from)
            ->whereDate('tanggal', '<=', $to);

        $summary = [
            'revenue' => (float) (clone $sales)->sum('total'),
            'transactions' => (int) (clone $sales)->count(),
            'incoming' => (int) DB::table('detail_barang_masuk as d')
                ->join('barang_masuk as h', 'h.id_masuk', '=', 'd.id_masuk')
                ->whereDate('h.tanggal_masuk', '>=', $from)
                ->whereDate('h.tanggal_masuk', '<=', $to)
                ->sum('d.jumlah'),
            'outgoing' => (int) DB::table('detail_barang_keluar as d')
                ->join('barang_keluar as h', 'h.id_keluar', '=', 'd.id_keluar')
                ->whereDate('h.tanggal_keluar', '>=', $from)
                ->whereDate('h.tanggal_keluar', '<=', $to)
                ->sum('d.jumlah'),
            'distributed' => (int) DB::table('detail_distribusi as d')
                ->join('distribusi_stok as h', 'h.id_distribusi', '=', 'd.id_distribusi')
                ->whereDate('h.tanggal_distribusi', '>=', $from)
                ->whereDate('h.tanggal_distribusi', '<=', $to)
                ->sum('d.jumlah'),
        ];

        $rows = (clone $sales)
            ->leftJoin('users as u', 'u.id_user', '=', 'transaksi.id_user')
            ->select('transaksi.*', 'u.nama as nama_kasir')
            ->orderByDesc('transaksi.tanggal')
            ->orderByDesc('transaksi.id_transaksi')
            ->paginate(min(100, max(1, (int) $request->input('per_page', 15))))
            ->withQueryString();

        return $this->paginated($rows, SalesReportResource::class, 'Laporan penjualan berhasil diambil.', [
            'tanggal_mulai' => $from,
            'tanggal_akhir' => $to,
            'summary' => $summary,
        ]);
    }

    public function performance(Request $request): JsonResponse
    {
        $data = $this->validateRange($request);

        $from = $data['tanggal_mulai'] ?? null;
        $to = $data['tanggal_akhir'] ?? null;

        $rows = DB::table('detail_transaksi as d')
            ->join('transaksi as t', 't.id_transaksi', '=', 'd.id_transaksi')
            ->join('barang as b', 'b.id_barang', '=', 'd.id_barang')
            ->where('t.status', 'SELESAI')
            ->when($from, fn ($q) => $q->whereDate('t.tanggal', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('t.tanggal', '<=', $to))
            ->select(
                'b.id_barang',
                'b.nama_barang',
                'b.sku',
                DB::raw('SUM(d.qty) as total_terjual'),
                DB::raw('SUM(d.subtotal) as omzet'),
                DB::raw('SUM((d.harga - d.harga_modal) * d.qty) as laba_kotor')
            )
            ->groupBy('b.id_barang', 'b.nama_barang', 'b.sku')
            ->orderByDesc('total_terjual')
            ->paginate(min(100, max(1, (int) $request->input('per_page', 15))))
            ->withQueryString();

        return $this->paginated($rows, ProductPerformanceResource::class, 'Laporan performa produk berhasil diambil.', [
            'tanggal_mulai' => $from,
            'tanggal_akhir' => $to,
        ]);
    }

    /**
     * Validasi rentang tanggal laporan: format tanggal valid dan tanggal akhir
     * tidak boleh lebih awal dari tanggal mulai.
     */
    private function validateRange(Request $request): array
    {
        $rules = [
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date'],
        ];

        if ($request->filled('tanggal_mulai')) {
            $rules['tanggal_akhir'][] = 'after_or_equal:tanggal_mulai';
        }

        return $request->validate($rules);
    }
}
