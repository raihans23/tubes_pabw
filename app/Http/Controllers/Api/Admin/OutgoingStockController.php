<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\StoreOutgoingStockRequest;
use App\Http\Requests\UpdateOutgoingStockRequest;
use App\Http\Resources\OutgoingStockResource;
use App\Models\BarangKeluar;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Admin — Outgoing Stock API (barang keluar, tabel `barang_keluar`).
 */
class OutgoingStockController extends ApiController
{
    public function __construct(private readonly StockService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $rows = BarangKeluar::query()
            ->with(['details.barang', 'user'])
            ->when($request->filled('lokasi_stok'), fn ($q) => $q->where('lokasi_stok', strtoupper((string) $request->input('lokasi_stok'))))
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('tanggal_keluar', '>=', $request->input('tanggal_mulai')))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('tanggal_keluar', '<=', $request->input('tanggal_akhir')))
            ->when($request->filled('q'), fn ($q) => $q->where('kode_keluar', 'like', '%'.$request->input('q').'%'))
            ->orderByDesc('tanggal_keluar')
            ->orderByDesc('id_keluar')
            ->paginate(min(100, max(1, (int) $request->input('per_page', 15))))
            ->withQueryString();

        return $this->paginated($rows, OutgoingStockResource::class, 'Daftar barang keluar berhasil diambil.');
    }

    public function store(StoreOutgoingStockRequest $request): JsonResponse
    {
        try {
            $doc = $this->service->createOutgoing($request->validated(), $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Validasi barang keluar gagal.', 422, $e->errors());
        }

        return $this->created(new OutgoingStockResource($doc), 'Barang keluar berhasil dicatat dan stok diperbarui.');
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok(new OutgoingStockResource($this->find($id)), 'Detail barang keluar berhasil diambil.');
    }

    public function update(UpdateOutgoingStockRequest $request, int $id): JsonResponse
    {
        $doc = $this->find($id);

        try {
            $doc = $this->service->updateOutgoing($doc, $request->validated(), $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Validasi perubahan barang keluar gagal.', 422, $e->errors());
        }

        return $this->ok(new OutgoingStockResource($doc), 'Barang keluar berhasil diperbarui dan stok disesuaikan.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $doc = $this->find($id);

        try {
            $this->service->deleteOutgoing($doc, $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Barang keluar tidak dapat dihapus.', 422, $e->errors());
        }

        return $this->ok(null, 'Barang keluar berhasil dihapus dan stok dikembalikan.');
    }

    private function find(int $id): BarangKeluar
    {
        $doc = BarangKeluar::with(['details.barang', 'user'])->whereKey($id)->first();

        if (!$doc) {
            abort(response()->json(['success' => false, 'message' => 'Barang keluar tidak ditemukan.'], 404));
        }

        return $doc;
    }
}
