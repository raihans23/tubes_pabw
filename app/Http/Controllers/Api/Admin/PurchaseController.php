<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\InspectPurchaseRequest;
use App\Http\Requests\StorePurchaseRequest;
use App\Http\Requests\UpdatePurchaseRequest;
use App\Http\Resources\PurchaseResource;
use App\Models\Pemesanan;
use App\Services\PurchaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Admin — Purchases API (pemesanan supplier, tabel `pemesanan`).
 *
 * GET    /api/v1/admin/purchases
 * POST   /api/v1/admin/purchases
 * GET    /api/v1/admin/purchases/{id}
 * PUT    /api/v1/admin/purchases/{id}
 * DELETE /api/v1/admin/purchases/{id}
 * POST   /api/v1/admin/purchases/{id}/inspect
 * POST   /api/v1/admin/purchases/{id}/cancel
 */
class PurchaseController extends ApiController
{
    public function __construct(private readonly PurchaseService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $rows = Pemesanan::query()
            ->with(['details.barang', 'supplier', 'user'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', strtoupper((string) $request->input('status'))))
            ->when($request->filled('id_supplier'), fn ($q) => $q->where('id_supplier', (int) $request->input('id_supplier')))
            ->when($request->filled('q'), fn ($q) => $q->where('kode_pemesanan', 'like', '%'.$request->input('q').'%'))
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id_pemesanan')
            ->paginate(min(100, max(1, (int) $request->input('per_page', 15))))
            ->withQueryString();

        return $this->paginated($rows, PurchaseResource::class, 'Daftar pemesanan berhasil diambil.');
    }

    public function store(StorePurchaseRequest $request): JsonResponse
    {
        try {
            $po = $this->service->create($request->validated(), $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Validasi pemesanan gagal.', 422, $e->errors());
        }

        return $this->created(new PurchaseResource($po), 'Pemesanan supplier berhasil dibuat.');
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok(new PurchaseResource($this->find($id)), 'Detail pemesanan berhasil diambil.');
    }

    public function update(UpdatePurchaseRequest $request, int $id): JsonResponse
    {
        $po = $this->find($id);

        try {
            $po = $this->service->update($po, $request->validated());
        } catch (ValidationException $e) {
            return $this->fail('Validasi perubahan pemesanan gagal.', 422, $e->errors());
        }

        return $this->ok(new PurchaseResource($po), 'Pemesanan berhasil diperbarui.');
    }

    public function destroy(int $id): JsonResponse
    {
        $po = $this->find($id);

        try {
            $this->service->delete($po);
        } catch (ValidationException $e) {
            return $this->fail('Pemesanan tidak dapat dihapus.', 422, $e->errors());
        }

        return $this->ok(null, 'Pemesanan berhasil dihapus.');
    }

    public function inspect(InspectPurchaseRequest $request, int $id): JsonResponse
    {
        $po = $this->find($id);

        try {
            $po = $this->service->inspect($po, $request->validated(), $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Validasi pemeriksaan barang gagal.', 422, $e->errors());
        }

        return $this->ok(new PurchaseResource($po), 'Pemeriksaan selesai. Barang layak sudah masuk ke stok gudang.');
    }

    public function cancel(int $id): JsonResponse
    {
        $po = $this->find($id);

        try {
            $po = $this->service->cancel($po);
        } catch (ValidationException $e) {
            return $this->fail('Pemesanan tidak dapat dibatalkan.', 422, $e->errors());
        }

        return $this->ok(new PurchaseResource($po), 'Pemesanan berhasil dibatalkan.');
    }

    private function find(int $id): Pemesanan
    {
        $po = Pemesanan::with(['details.barang', 'supplier', 'user', 'pemeriksaan'])
            ->whereKey($id)
            ->first();

        if (!$po) {
            abort(response()->json(['success' => false, 'message' => 'Pemesanan tidak ditemukan.'], 404));
        }

        return $po;
    }
}
