<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_pembayaran' => (int) $this->id_pembayaran,
            'id_transaksi' => (int) $this->id_transaksi,
            'metode_pembayaran' => $this->metode_pembayaran,
            'jumlah' => (float) $this->jumlah,
            'uang_diterima' => (float) $this->uang_diterima,
            'kembalian' => (float) $this->kembalian,
            'status' => $this->status,
            'referensi' => $this->referensi,
            'catatan' => $this->catatan,
            'tanggal_bayar' => optional($this->tanggal_bayar)->toDateTimeString(),
        ];
    }
}
