<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_barang' => (int) $this->id_barang,
            'nama_barang' => $this->nama_barang,
            'sku' => $this->sku,
            'id_kategori' => (int) $this->id_kategori,
            'id_supplier' => (int) $this->id_supplier,
            'kategori' => $this->whenLoaded('kategori', fn () => [
                'id_kategori' => (int) $this->kategori->id_kategori,
                'nama_kategori' => $this->kategori->nama_kategori,
            ]),
            'supplier' => $this->whenLoaded('supplier', fn () => [
                'id_supplier' => (int) $this->supplier->id_supplier,
                'nama_supplier' => $this->supplier->nama_supplier,
            ]),
            'harga_modal' => (float) $this->harga_modal,
            'harga_jual' => (float) $this->harga_jual,
            'foto' => $this->foto,
            'status' => $this->status,
            'stok' => $this->whenLoaded('stok', fn () => [
                'gudang' => (int) optional($this->stok->firstWhere('lokasi_stok', 'GUDANG'))->jumlah_stok,
                'kasir' => (int) optional($this->stok->firstWhere('lokasi_stok', 'KASIR'))->jumlah_stok,
            ]),
            'created_at' => optional($this->created_at)->toDateTimeString(),
            'updated_at' => optional($this->updated_at)->toDateTimeString(),
        ];
    }
}
