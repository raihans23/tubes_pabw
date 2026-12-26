<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_transaksi' => (int) $this->id_transaksi,
            'kode_transaksi' => $this->kode_transaksi,
            'id_user' => (int) $this->id_user,
            'nama_kasir' => $this->nama_kasir ?? null,
            'tanggal' => $this->tanggal,
            'total' => (float) $this->total,
            'metode_pembayaran' => $this->metode_pembayaran,
            'status' => $this->status,
        ];
    }
}
