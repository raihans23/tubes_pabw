<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreTransactionItemRequest;
use App\Http\Requests\UpdateTransactionItemRequest;
use App\Http\Resources\TransactionItemResource;
use App\Http\Resources\TransactionResource;
use App\Models\DetailTransaksi;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Transaction Items API — mengelola detail barang di dalam transaksi.
 *
 * Endpoint:
 *   GET    /api/transactions/{id_transaksi}/items
 *   POST   /api/transactions/{id_transaksi}/items
 *   GET    /api/transactions/{id_transaksi}/items/{id_detail}
 *   PUT    /api/transactions/{id_transaksi}/items/{id_detail}
 *   DELETE /api/transactions/{id_transaksi}/items/{id_detail}
 */
class TransactionItemController extends ApiController
{
    public function __construct(private readonly TransactionService $service)
    {
    }

    public function index(Request $request, int $idTransaksi): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $idTransaksi);
        $items = $transaksi->items()->with('barang')->orderBy('id_detail')->get();

        return $this->ok([
            'transaksi' => [
                'id_transaksi' => (int) $transaksi->id_transaksi,
                'kode_transaksi' => $transaksi->kode_transaksi,
                'status' => $transaksi->status,
                'total' => (float) $transaksi->total,
            ],
            'items' => TransactionItemResource::collection($items)->resolve(),
        ], 'Daftar detail barang transaksi berhasil diambil.');
    }

    public function store(StoreTransactionItemRequest $request, int $idTransaksi): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $idTransaksi);

        try {
            $this->service->addItem($transaksi, $request->validated());
        } catch (ValidationException $e) {
            return $this->fail('Validasi detail barang gagal.', 422, $e->errors());
        }

        $transaksi->refresh()->load(['user', 'items.barang', 'pembayaran']);

        return $this->created([
            'transaksi' => new TransactionResource($transaksi),
        ], 'Detail barang berhasil ditambahkan dan total transaksi dihitung ulang.');
    }

    public function show(Request $request, int $idTransaksi, int $idDetail): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $idTransaksi);
        $item = $transaksi->items()->with('barang')->whereKey($idDetail)->first();

        if (!$item) {
            return $this->fail('Detail barang tidak ditemukan pada transaksi ini.', 404);
        }

        return $this->ok(new TransactionItemResource($item), 'Detail barang berhasil diambil.');
    }

    public function update(UpdateTransactionItemRequest $request, int $idTransaksi, int $idDetail): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $idTransaksi);
        $item = $transaksi->items()->whereKey($idDetail)->first();

        if (!$item) {
            return $this->fail('Detail barang tidak ditemukan pada transaksi ini.', 404);
        }

        try {
            $item = $this->service->updateItem($transaksi, $item, $request->validated());
        } catch (ValidationException $e) {
            return $this->fail('Validasi perubahan detail barang gagal.', 422, $e->errors());
        }

        $transaksi->refresh()->load(['user', 'items.barang', 'pembayaran']);

        return $this->ok([
            'item' => new TransactionItemResource($item->load('barang')),
            'transaksi' => new TransactionResource($transaksi),
        ], 'Detail barang berhasil diperbarui dan total transaksi dihitung ulang.');
    }

    public function destroy(Request $request, int $idTransaksi, int $idDetail): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $idTransaksi);
        $item = $transaksi->items()->whereKey($idDetail)->first();

        if (!$item) {
            return $this->fail('Detail barang tidak ditemukan pada transaksi ini.', 404);
        }

        try {
            $this->service->removeItem($transaksi, $item);
        } catch (ValidationException $e) {
            return $this->fail('Detail barang tidak dapat dihapus.', 422, $e->errors());
        }

        $transaksi->refresh()->load(['user', 'items.barang', 'pembayaran']);

        return $this->ok([
            'transaksi' => new TransactionResource($transaksi),
        ], 'Detail barang berhasil dihapus dan total transaksi dihitung ulang.');
    }
}
