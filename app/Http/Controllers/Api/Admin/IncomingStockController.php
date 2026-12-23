<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\StoreIncomingStockRequest;
use App\Http\Requests\UpdateIncomingStockRequest;
use App\Http\Resources\IncomingStockResource;
use App\Models\BarangMasuk;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Admin — Incoming Stock API (barang masuk, tabel `barang_masuk`).
 *
 * GET    /api/v1/admin/incoming-stocks
 * POST   /api/v1/admin/incoming-stocks
 * GET    /api/v1/admin/incoming-stocks/{id}
 * PUT    /api/v1/admin/incoming-stocks/{id}
 * DELETE /api/v1/admin/incoming-stocks/{id}
 */
class IncomingStockController extends ApiController
{
    public function __construct(private readonly StockService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $rows = BarangMasuk::query()
            ->with(['details.barang', 'supplier', 'user'])
            ->when($request->filled('id_supplier'), fn ($q) => $q->where('id_supplier', (int) $request->input('id_supplier')))
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('tanggal_masuk', '>=', $request->input('tanggal_mulai')))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('tanggal_masuk', '<=', $request->input('tanggal_akhir')))
            ->when($request->filled('q'), fn ($q) => $q->where('kode_masuk', 'like', '%'.$request->input('q').'%'))
            ->orderByDesc('tanggal_masuk')
            ->orderByDesc('id_masuk')
            ->paginate(min(100, max(1, (int) $request->input('per_page', 15))))
            ->withQueryString();

        return $this->paginated($rows, IncomingStockResource::class, 'Daftar barang masuk berhasil diambil.');
    }

    public function store(StoreIncomingStockRequest $request): JsonResponse
    {
        try {
            $doc = $this->service->createIncoming($request->validated(), $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Validasi barang masuk gagal.', 422, $e->errors());
        }

        return $this->created(new IncomingStockResource($doc), 'Barang masuk berhasil dicatat dan stok gudang diperbarui.');
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok(new IncomingStockResource($this->find($id)), 'Detail barang masuk berhasil diambil.');
    }

    public function update(UpdateIncomingStockRequest $request, int $id): JsonResponse
    {
        $doc = $this->find($id);

        try {
            $doc = $this->service->updateIncoming($doc, $request->validated(), $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Validasi perubahan barang masuk gagal.', 422, $e->errors());
        }

        return $this->ok(new IncomingStockResource($doc), 'Barang masuk berhasil diperbarui dan stok gudang disesuaikan.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $doc = $this->find($id);

        try {
            $this->service->deleteIncoming($doc, $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Barang masuk tidak dapat dihapus.', 422, $e->errors());
        }

        return $this->ok(null, 'Barang masuk berhasil dihapus dan stok gudang dikembalikan.');
    }

    private function find(int $id): BarangMasuk
    {
        $doc = BarangMasuk::with(['details.barang', 'supplier', 'user'])->whereKey($id)->first();

        if (!$doc) {
            abort(response()->json(['success' => false, 'message' => 'Barang masuk tidak ditemukan.'], 404));
        }

        return $doc;
    }
}
