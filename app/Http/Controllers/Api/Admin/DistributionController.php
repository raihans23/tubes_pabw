<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\StoreDistributionRequest;
use App\Http\Requests\UpdateDistributionRequest;
use App\Http\Resources\DistributionResource;
use App\Models\DistribusiStok;
use App\Services\StockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Admin — Stock Distribution API (distribusi stok, tabel `distribusi_stok`).
 */
class DistributionController extends ApiController
{
    public function __construct(private readonly StockService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $rows = DistribusiStok::query()
            ->with(['details.barang', 'user'])
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('tanggal_distribusi', '>=', $request->input('tanggal_mulai')))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('tanggal_distribusi', '<=', $request->input('tanggal_akhir')))
            ->when($request->filled('q'), fn ($q) => $q->where('kode_distribusi', 'like', '%'.$request->input('q').'%'))
            ->orderByDesc('tanggal_distribusi')
            ->orderByDesc('id_distribusi')
            ->paginate(min(100, max(1, (int) $request->input('per_page', 15))))
            ->withQueryString();

        return $this->paginated($rows, DistributionResource::class, 'Daftar distribusi stok berhasil diambil.');
    }

    public function store(StoreDistributionRequest $request): JsonResponse
    {
        try {
            $doc = $this->service->createDistribution($request->validated(), $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Validasi distribusi stok gagal.', 422, $e->errors());
        }

        return $this->created(new DistributionResource($doc), 'Distribusi stok berhasil dicatat. Stok gudang berkurang dan stok kasir bertambah.');
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok(new DistributionResource($this->find($id)), 'Detail distribusi stok berhasil diambil.');
    }

    public function update(UpdateDistributionRequest $request, int $id): JsonResponse
    {
        $doc = $this->find($id);

        try {
            $doc = $this->service->updateDistribution($doc, $request->validated(), $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Validasi perubahan distribusi gagal.', 422, $e->errors());
        }

        return $this->ok(new DistributionResource($doc), 'Distribusi stok berhasil diperbarui dan stok disesuaikan.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $doc = $this->find($id);

        try {
            $this->service->deleteDistribution($doc, $this->apiUserId($request));
        } catch (ValidationException $e) {
            return $this->fail('Distribusi stok tidak dapat dihapus.', 422, $e->errors());
        }

        return $this->ok(null, 'Distribusi stok berhasil dihapus dan stok gudang dikembalikan.');
    }

    private function find(int $id): DistribusiStok
    {
        $doc = DistribusiStok::with(['details.barang', 'user'])->whereKey($id)->first();

        if (!$doc) {
            abort(response()->json(['success' => false, 'message' => 'Distribusi stok tidak ditemukan.'], 404));
        }

        return $doc;
    }
}
