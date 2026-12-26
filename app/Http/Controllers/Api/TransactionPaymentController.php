<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreTransactionPaymentRequest;
use App\Http\Requests\UpdateTransactionPaymentRequest;
use App\Http\Resources\TransactionPaymentResource;
use App\Http\Resources\TransactionResource;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Transaction Payments API — mengelola pembayaran transaksi.
 *
 * Endpoint:
 *   GET    /api/transactions/{id_transaksi}/payments
 *   POST   /api/transactions/{id_transaksi}/payments
 *   GET    /api/transactions/{id_transaksi}/payments/{id_pembayaran}
 *   PUT    /api/transactions/{id_transaksi}/payments/{id_pembayaran}
 *   DELETE /api/transactions/{id_transaksi}/payments/{id_pembayaran}
 */
class TransactionPaymentController extends ApiController
{
    public function __construct(private readonly TransactionService $service)
    {
    }

    public function index(Request $request, int $idTransaksi): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $idTransaksi);
        $pembayaran = $transaksi->pembayaran()->orderBy('id_pembayaran')->get();
        $terbayar = (float) $pembayaran->where('status', 'BERHASIL')->sum('jumlah');
        $total = (float) $transaksi->total;

        return $this->ok([
            'transaksi' => [
                'id_transaksi' => (int) $transaksi->id_transaksi,
                'kode_transaksi' => $transaksi->kode_transaksi,
                'status' => $transaksi->status,
                'total' => $total,
                'total_dibayar' => $terbayar,
                'sisa_bayar' => round(max(0, $total - $terbayar), 2),
            ],
            'pembayaran' => TransactionPaymentResource::collection($pembayaran)->resolve(),
        ], 'Daftar pembayaran transaksi berhasil diambil.');
    }

    public function store(StoreTransactionPaymentRequest $request, int $idTransaksi): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $idTransaksi);

        try {
            $pembayaran = $this->service->addPayment($transaksi, $request->validated());
        } catch (ValidationException $e) {
            return $this->fail('Validasi pembayaran gagal.', 422, $e->errors());
        }

        $transaksi->refresh()->load(['user', 'items.barang', 'pembayaran']);

        return $this->created([
            'pembayaran' => new TransactionPaymentResource($pembayaran),
            'transaksi' => new TransactionResource($transaksi),
        ], 'Pembayaran berhasil dicatat. Kembalian dihitung otomatis oleh sistem.');
    }

    public function show(Request $request, int $idTransaksi, int $idPembayaran): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $idTransaksi);
        $pembayaran = $transaksi->pembayaran()->whereKey($idPembayaran)->first();

        if (!$pembayaran) {
            return $this->fail('Data pembayaran tidak ditemukan pada transaksi ini.', 404);
        }

        return $this->ok(new TransactionPaymentResource($pembayaran), 'Detail pembayaran berhasil diambil.');
    }

    public function update(UpdateTransactionPaymentRequest $request, int $idTransaksi, int $idPembayaran): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $idTransaksi);
        $pembayaran = $transaksi->pembayaran()->whereKey($idPembayaran)->first();

        if (!$pembayaran) {
            return $this->fail('Data pembayaran tidak ditemukan pada transaksi ini.', 404);
        }

        try {
            $pembayaran = $this->service->updatePayment($transaksi, $pembayaran, $request->validated());
        } catch (ValidationException $e) {
            return $this->fail('Validasi perubahan pembayaran gagal.', 422, $e->errors());
        }

        $transaksi->refresh()->load(['user', 'items.barang', 'pembayaran']);

        return $this->ok([
            'pembayaran' => new TransactionPaymentResource($pembayaran),
            'transaksi' => new TransactionResource($transaksi),
        ], 'Pembayaran berhasil diperbarui. Kembalian dihitung ulang oleh sistem.');
    }

    public function destroy(Request $request, int $idTransaksi, int $idPembayaran): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $idTransaksi);
        $pembayaran = $transaksi->pembayaran()->whereKey($idPembayaran)->first();

        if (!$pembayaran) {
            return $this->fail('Data pembayaran tidak ditemukan pada transaksi ini.', 404);
        }

        try {
            $this->service->removePayment($transaksi, $pembayaran);
        } catch (ValidationException $e) {
            return $this->fail('Pembayaran tidak dapat dihapus.', 422, $e->errors());
        }

        $transaksi->refresh()->load(['user', 'items.barang', 'pembayaran']);

        return $this->ok([
            'transaksi' => new TransactionResource($transaksi),
        ], 'Pembayaran berhasil dihapus.');
    }
}
