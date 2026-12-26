<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaksi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    /**
     * Data user yang login (diisi oleh middleware EnsureApiAuthenticated).
     */
    protected function apiUser(Request $request): array
    {
        return $request->session()->get('auth_user', []);
    }

    protected function apiUserId(Request $request): int
    {
        return (int) ($this->apiUser($request)['id_user'] ?? 0);
    }

    protected function apiRole(Request $request): string
    {
        return strtolower((string) ($this->apiUser($request)['role'] ?? ''));
    }

    protected function isKasir(Request $request): bool
    {
        return $this->apiRole($request) === 'kasir';
    }

    /**
     * Kasir hanya boleh mengakses transaksi miliknya sendiri; admin & manager
     * boleh melihat seluruh transaksi.
     */
    protected function findTransaksi(Request $request, int $id): Transaksi
    {
        $query = Transaksi::with(['user', 'items.barang', 'pembayaran'])->whereKey($id);

        if ($this->isKasir($request)) {
            $query->where('id_user', $this->apiUserId($request));
        }

        $transaksi = $query->first();

        if (!$transaksi) {
            abort(response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan atau bukan milik Anda.',
            ], 404));
        }

        return $transaksi;
    }

    /**
     * Pastikan transaksi milik kasir yang sedang login (dipakai untuk
     * endpoint detail item & pembayaran).
     */
    protected function assertMilikSendiri(Request $request, Transaksi $transaksi): void
    {
        if ($this->isKasir($request) && (int) $transaksi->id_user !== $this->apiUserId($request)) {
            abort(response()->json([
                'success' => false,
                'message' => 'Anda tidak berhak mengakses transaksi milik kasir lain.',
            ], 403));
        }
    }

    protected function ok(mixed $data = null, string $message = 'OK', int $status = 200, array $meta = []): JsonResponse
    {
        $payload = ['success' => true, 'message' => $message];

        if ($data !== null) {
            $payload['data'] = $data;
        }
        if ($meta !== []) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    protected function created(mixed $data = null, string $message = 'Data berhasil dibuat.'): JsonResponse
    {
        return $this->ok($data, $message, 201);
    }

    protected function fail(string $message, int $status = 400, array $errors = []): JsonResponse
    {
        $payload = ['success' => false, 'message' => $message];
        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    /**
     * Resource collection dengan meta pagination yang seragam.
     */
<<<<<<< HEAD
    protected function paginated($paginator, $resourceClass, string $message = 'OK', array $extraMeta = []): JsonResponse
=======
    protected function paginated($paginator, $resourceClass, string $message = 'OK'): JsonResponse
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resourceClass::collection($paginator->items())->resolve(),
<<<<<<< HEAD
            'meta' => array_merge([
=======
            'meta' => [
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
<<<<<<< HEAD
            ], $extraMeta),
=======
            ],
>>>>>>> a39148c6902fc91b5ca22ecb8da50ab5f19abc0d
        ]);
    }
}
