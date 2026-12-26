<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Transaksi;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Transactions API — mengelola data utama transaksi (header).
 *
 * Endpoint:
 *   GET    /api/transactions
 *   POST   /api/transactions
 *   GET    /api/transactions/{id}
 *   PUT    /api/transactions/{id}
 *   DELETE /api/transactions/{id}   (hanya transaksi DIPROSES)
 *   POST   /api/transactions/{id}/cancel
 *   POST   /api/transactions/{id}/finalize
 */
class TransactionController extends ApiController
{
    public function __construct(private readonly TransactionService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Transaksi::with(['user', 'items.barang', 'pembayaran'])
            ->when($this->isKasir($request), fn ($q) => $q->where('id_user', $this->apiUserId($request)))
            ->when($request->filled('status'), fn ($q) => $q->where('status', strtoupper((string) $request->input('status'))))
            ->when($request->filled('metode_pembayaran'), fn ($q) => $q->where('metode_pembayaran', strtoupper((string) $request->input('metode_pembayaran'))))
            ->when($request->filled('tanggal_mulai'), fn ($q) => $q->whereDate('tanggal', '>=', $request->input('tanggal_mulai')))
            ->when($request->filled('tanggal_akhir'), fn ($q) => $q->whereDate('tanggal', '<=', $request->input('tanggal_akhir')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->input('q').'%';
                $q->where('kode_transaksi', 'like', $term);
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id_transaksi');

        $perPage = min(100, max(1, (int) $request->input('per_page', 15)));
        $rows = $query->paginate($perPage)->withQueryString();

        return $this->paginated($rows, TransactionResource::class, 'Daftar transaksi berhasil diambil.');
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            $transaksi = $this->service->checkout($this->apiUserId($request), $data);
        } catch (ValidationException $e) {
            return $this->fail('Validasi transaksi gagal.', 422, $e->errors());
        }

        $transaksi->load(['user', 'items.barang', 'pembayaran']);

        return $this->created(new TransactionResource($transaksi), 'Transaksi berhasil dibuat.');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $id);

        return $this->ok(new TransactionResource($transaksi), 'Detail transaksi berhasil diambil.');
    }

    public function update(UpdateTransactionRequest $request, int $id): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $id);
        $data = $request->validated();

        try {
            if (array_key_exists('tanggal', $data)) {
                $transaksi->update(['tanggal' => $data['tanggal']]);
            }

            // Perubahan status mengikuti aturan bisnis (finalisasi / pembatalan),
            // bukan sekadar menimpa kolom status.
            if (array_key_exists('status', $data)) {
                $status = strtoupper((string) $data['status']);
                $sekarang = strtoupper((string) $transaksi->status);

                if ($status !== $sekarang) {
                    if ($status === Transaksi::STATUS_SELESAI) {
                        $this->service->finalize($transaksi);
                    } elseif ($status === Transaksi::STATUS_REFUND) {
                        $this->service->cancel($transaksi);
                    } else {
                        throw ValidationException::withMessages([
                            'status' => 'Status transaksi hanya dapat diubah menjadi SELESAI atau REFUND.',
                        ]);
                    }
                }
            }

            $transaksi->refresh();

            if (array_key_exists('metode_pembayaran', $data) && !empty($data['metode_pembayaran'])) {
                $this->service->assertDraft($transaksi);
                $transaksi->update(['metode_pembayaran' => strtoupper((string) $data['metode_pembayaran'])]);
            }
        } catch (ValidationException $e) {
            return $this->fail('Validasi perubahan transaksi gagal.', 422, $e->errors());
        }

        $transaksi->load(['user', 'items.barang', 'pembayaran']);

        return $this->ok(new TransactionResource($transaksi), 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $id);

        try {
            $this->service->deleteDraft($transaksi);
        } catch (ValidationException $e) {
            return $this->fail('Transaksi tidak dapat dihapus.', 422, $e->errors());
        }

        return $this->ok(null, 'Transaksi berhasil dihapus.');
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $id);

        try {
            $transaksi = $this->service->cancel($transaksi);
        } catch (ValidationException $e) {
            return $this->fail('Transaksi tidak dapat dibatalkan.', 422, $e->errors());
        }

        $transaksi->load(['user', 'items.barang', 'pembayaran']);

        return $this->ok(new TransactionResource($transaksi), 'Transaksi dibatalkan dan stok kasir dikembalikan.');
    }

    public function finalize(Request $request, int $id): JsonResponse
    {
        $transaksi = $this->findTransaksi($request, $id);

        try {
            $transaksi = $this->service->finalize($transaksi);
        } catch (ValidationException $e) {
            return $this->fail('Transaksi tidak dapat difinalisasi.', 422, $e->errors());
        }

        $transaksi->load(['user', 'items.barang', 'pembayaran']);

        return $this->ok(new TransactionResource($transaksi), 'Transaksi difinalisasi dan stok kasir dikurangi.');
    }
}
