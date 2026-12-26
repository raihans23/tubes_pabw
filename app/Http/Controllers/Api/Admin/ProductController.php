<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\ApiController;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Barang;
use App\Models\StokBarang;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Admin — Products API (tabel `barang`).
 *
 * GET    /api/v1/admin/products
 * POST   /api/v1/admin/products
 * GET    /api/v1/admin/products/{id}
 * PUT    /api/v1/admin/products/{id}
 * DELETE /api/v1/admin/products/{id}
 */
class ProductController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Barang::query()
            ->with(['kategori', 'supplier', 'stok'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', strtoupper((string) $request->input('status'))))
            ->when($request->filled('id_kategori'), fn ($q) => $q->where('id_kategori', (int) $request->input('id_kategori')))
            ->when($request->filled('id_supplier'), fn ($q) => $q->where('id_supplier', (int) $request->input('id_supplier')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where(fn ($sub) => $sub->where('nama_barang', 'like', $term)->orWhere('sku', 'like', $term));
            })
            ->orderByDesc('id_barang');

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $rows = $query->paginate($perPage)->withQueryString();

        return $this->paginated($rows, ProductResource::class, 'Daftar barang berhasil diambil.');
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $barang = DB::transaction(function () use ($data) {
                $barang = Barang::create([
                    'nama_barang' => $data['nama_barang'],
                    'sku' => $data['sku'],
                    'id_kategori' => $data['id_kategori'],
                    'id_supplier' => $data['id_supplier'],
                    'harga_modal' => $data['harga_modal'],
                    'harga_jual' => $data['harga_jual'],
                    'foto' => $data['foto'] ?? null,
                    'status' => $data['status'] ?? 'AKTIF',
                ]);

                // Stok awal (opsional) dicatat sebagai stok GUDANG.
                $stokGudang = (int) ($data['stok_gudang'] ?? $data['stok_awal'] ?? 0);
                if ($stokGudang > 0) {
                    StokBarang::create([
                        'id_barang' => $barang->id_barang,
                        'lokasi_stok' => 'GUDANG',
                        'jumlah_stok' => $stokGudang,
                    ]);
                }

                return $barang;
            });
        } catch (ValidationException $e) {
            return $this->fail('Validasi barang gagal.', 422, $e->errors());
        }

        return $this->created(new ProductResource($barang->load(['kategori', 'supplier', 'stok'])), 'Barang berhasil dibuat.');
    }

    public function show(int $id): JsonResponse
    {
        $barang = $this->findBarang($id);

        return $this->ok(new ProductResource($barang), 'Detail barang berhasil diambil.');
    }

    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        $barang = $this->findBarang($id);
        $data = $request->validated();

        $barang->update($data);
        $barang->refresh()->load(['kategori', 'supplier', 'stok']);

        return $this->ok(new ProductResource($barang), 'Barang berhasil diperbarui.');
    }

    public function destroy(int $id): JsonResponse
    {
        $barang = $this->findBarang($id);

        // Barang yang sudah dipakai transaksi tidak dihapus permanen,
        // melainkan dinonaktifkan agar histori tetap utuh.
        try {
            DB::transaction(function () use ($barang) {
                $barang->delete();
            });

            return $this->ok(null, 'Barang berhasil dihapus.');
        } catch (Throwable) {
            $barang->update(['status' => 'NONAKTIF']);

            return $this->ok(
                new ProductResource($barang->fresh(['kategori', 'supplier', 'stok'])),
                'Barang sudah memiliki riwayat transaksi, sehingga statusnya diubah menjadi NONAKTIF.'
            );
        }
    }

    private function findBarang(int $id): Barang
    {
        $barang = Barang::with(['kategori', 'supplier', 'stok'])->whereKey($id)->first();

        if (!$barang) {
            abort(response()->json([
                'success' => false,
                'message' => 'Barang tidak ditemukan.',
            ], 404));
        }

        return $barang;
    }
}
