<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OutgoingStockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_keluar' => (int) $this->id_keluar,
            'kode_keluar' => $this->kode_keluar,
            'tanggal_keluar' => optional($this->tanggal_keluar)->toDateTimeString(),
            'id_user' => (int) $this->id_user,
            'user' => $this->whenLoaded('user', fn () => [
                'id_user' => (int) $this->user->id_user,
                'nama' => $this->user->nama,
            ]),
            'lokasi_stok' => $this->lokasi_stok,
            'alasan' => $this->alasan,
            'total_unit' => (int) $this->whenLoaded('details', fn () => $this->details->sum('jumlah'), 0),
            'details' => $this->whenLoaded('details', fn () => $this->details->map(fn ($d) => [
                'id_detail_keluar' => (int) $d->id_detail_keluar,
                'id_barang' => (int) $d->id_barang,
                'barang' => $d->relationLoaded('barang') && $d->barang ? [
                    'id_barang' => (int) $d->barang->id_barang,
                    'nama_barang' => $d->barang->nama_barang,
                    'sku' => $d->barang->sku,
                ] : null,
                'jumlah' => (int) $d->jumlah,
            ])->all()),
        ];
    }
}
