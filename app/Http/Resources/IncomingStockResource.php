<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncomingStockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_masuk' => (int) $this->id_masuk,
            'kode_masuk' => $this->kode_masuk,
            'tanggal_masuk' => optional($this->tanggal_masuk)->toDateTimeString(),
            'id_supplier' => (int) $this->id_supplier,
            'supplier' => $this->whenLoaded('supplier', fn () => [
                'id_supplier' => (int) $this->supplier->id_supplier,
                'nama_supplier' => $this->supplier->nama_supplier,
            ]),
            'id_user' => (int) $this->id_user,
            'user' => $this->whenLoaded('user', fn () => [
                'id_user' => (int) $this->user->id_user,
                'nama' => $this->user->nama,
            ]),
            'catatan' => $this->catatan,
            'id_pemeriksaan' => $this->id_pemeriksaan ? (int) $this->id_pemeriksaan : null,
            'total_unit' => (int) $this->whenLoaded('details', fn () => $this->details->sum('jumlah'), 0),
            'details' => $this->whenLoaded('details', fn () => $this->details->map(fn ($d) => [
                'id_detail_masuk' => (int) $d->id_detail_masuk,
                'id_barang' => (int) $d->id_barang,
                'barang' => $d->relationLoaded('barang') && $d->barang ? [
                    'id_barang' => (int) $d->barang->id_barang,
                    'nama_barang' => $d->barang->nama_barang,
                    'sku' => $d->barang->sku,
                ] : null,
                'jumlah' => (int) $d->jumlah,
                'harga_beli' => (float) $d->harga_beli,
            ])->all()),
        ];
    }
}
