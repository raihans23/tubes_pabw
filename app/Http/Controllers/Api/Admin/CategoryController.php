<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Kategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Admin — Categories API (tabel `kategori`).
 */
class CategoryController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $rows = Kategori::query()
            ->withCount('barang')
            ->when($request->filled('status'), fn ($q) => $q->where('status', strtoupper((string) $request->input('status'))))
            ->when($request->filled('q'), fn ($q) => $q->where('nama_kategori', 'like', '%'.$request->input('q').'%'))
            ->orderByDesc('id_kategori')
            ->paginate(min(100, max(1, (int) $request->input('per_page', 15))))
            ->withQueryString();

        return $this->paginated($rows, CategoryResource::class, 'Daftar kategori berhasil diambil.');
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['status'] = $data['status'] ?? 'AKTIF';

        $kategori = Kategori::create($data);

        return $this->created(new CategoryResource($kategori), 'Kategori berhasil dibuat.');
    }

    public function show(int $id): JsonResponse
    {
        return $this->ok(new CategoryResource($this->findKategori($id)->loadCount('barang')), 'Detail kategori berhasil diambil.');
    }

    public function update(UpdateCategoryRequest $request, int $id): JsonResponse
    {
        $kategori = $this->findKategori($id);
        $kategori->update($request->validated());

        return $this->ok(new CategoryResource($kategori->fresh()->loadCount('barang')), 'Kategori berhasil diperbarui.');
    }

    public function destroy(int $id): JsonResponse
    {
        $kategori = $this->findKategori($id);

        try {
            DB::transaction(fn () => $kategori->delete());

            return $this->ok(null, 'Kategori berhasil dihapus.');
        } catch (Throwable) {
            $kategori->update(['status' => 'NONAKTIF']);

            return $this->ok(
                new CategoryResource($kategori->fresh()),
                'Kategori masih dipakai barang, sehingga statusnya diubah menjadi NONAKTIF.'
            );
        }
    }

    private function findKategori(int $id): Kategori
    {
        $kategori = Kategori::whereKey($id)->first();

        if (!$kategori) {
            abort(response()->json(['success' => false, 'message' => 'Kategori tidak ditemukan.'], 404));
        }

        return $kategori;
    }
}
