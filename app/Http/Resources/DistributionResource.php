<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DistributionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_distribusi' => (int) $this->id_distribusi,
            'kode_distribusi' => $this->kode_distribusi,
            'tanggal_distribusi' => optional($this->tanggal_distribusi)->toDateTimeString(),
            'id_user' => (int) $this->id_user,
            'user' => $this->whenLoaded('user', fn () => [
                'id_user' => (int) $this->user->id_user,
                'nama' => $this->user->nama,
            ]),
            'catatan' => $this->catatan,
            'total_unit' => (int) $this->whenLoaded('details', fn () => $this->details->sum('jumlah'), 0),
            'details' => $this->whenLoaded('details', fn () => $this->details->map(fn ($d) => [
                'id_detail_distribusi' => (int) $d->id_detail_distribusi,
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
