<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $terbayar = $this->pembayaran->where('status', 'BERHASIL')->sum('jumlah');
        $total = (float) $this->total;

        return [
            'id_transaksi' => (int) $this->id_transaksi,
            'kode_transaksi' => $this->kode_transaksi,
            'id_user' => (int) $this->id_user,
            'kasir' => $this->whenLoaded('user', fn () => [
                'id_user' => (int) $this->user->id_user,
                'nama' => $this->user->nama,
                'email' => $this->user->email,
                'role' => $this->user->role,
            ]),
            'tanggal' => optional($this->tanggal)->toDateTimeString(),
            'total' => $total,
            'metode_pembayaran' => $this->metode_pembayaran,
            'status' => $this->status,
            'uang_diterima' => (float) $this->uang_diterima,
            'kembalian' => (float) $this->kembalian,
            'total_dibayar' => (float) $terbayar,
            'sisa_bayar' => round(max(0, $total - (float) $terbayar), 2),
            'jumlah_item' => $this->items->count(),
            'jumlah_unit' => (int) $this->items->sum('qty'),
            'items' => TransactionItemResource::collection($this->whenLoaded('items')),
            'pembayaran' => TransactionPaymentResource::collection($this->whenLoaded('pembayaran')),
            'created_at' => optional($this->tanggal)->toDateTimeString(),
        ];
    }
}
