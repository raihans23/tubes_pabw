<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Admin — Suppliers API (tabel `supplier`).
 */
class SupplierController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $rows = Supplier::query()
            ->withCount('barang')
            ->when($request->filled('status'), fn ($q) => $q->where('status', strtoupper((string) $request->input('status'))))
            ->when($request->filled('q'), fn ($q) => $q->where('nama_supplier', 'like', '%'.$request->input('q').'%'))
            ->orderByDesc('id_supplier')
            ->paginate(min(100, max(1, (int) $request->input('per_page', 15))))
            ->withQueryString();

        return $this->paginated($rows, SupplierResource::class, 'Daftar supplier berhasil diambil.');
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['status'] = $data['status'] ?? 'AKTIF';

        $supplier = Supplier::create($data);

        return $this->created(new SupplierResource($supplier), 'Supplier berhasil dibuat.');
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok(new SupplierResource($this->findSupplier($id)->loadCount('barang')), 'Detail supplier berhasil diambil.');
    }

    public function update(UpdateSupplierRequest $request, int $id): JsonResponse
    {
        $supplier = $this->findSupplier($id);
        $supplier->update($request->validated());

        return $this->ok(new SupplierResource($supplier->fresh()->loadCount('barang')), 'Supplier berhasil diperbarui.');
    }

    public function destroy(int $id): JsonResponse
    {
        $supplier = $this->findSupplier($id);

        try {
            DB::transaction(fn () => $supplier->delete());

            return $this->ok(null, 'Supplier berhasil dihapus.');
        } catch (Throwable) {
            $supplier->update(['status' => 'NONAKTIF']);

            return $this->ok(
                new SupplierResource($supplier->fresh()),
                'Supplier masih dipakai barang, sehingga statusnya diubah menjadi NONAKTIF.'
            );
        }
    }

    private function findSupplier(int $id): Supplier
    {
        $supplier = Supplier::whereKey($id)->first();

        if (!$supplier) {
            abort(response()->json(['success' => false, 'message' => 'Supplier tidak ditemukan.'], 404));
        }

        return $supplier;
    }
}
