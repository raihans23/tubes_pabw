<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ManagerStockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $gudang = (int) optional($this->stok->firstWhere('lokasi_stok', 'GUDANG'))->jumlah_stok;
        $kasir = (int) optional($this->stok->firstWhere('lokasi_stok', 'KASIR'))->jumlah_stok;

        return [
            'id_barang' => (int) $this->id_barang,
            'nama_barang' => $this->nama_barang,
            'sku' => $this->sku,
            'status' => $this->status,
            'kategori' => $this->whenLoaded('kategori', fn () => $this->kategori ? [
                'id_kategori' => (int) $this->kategori->id_kategori,
                'nama_kategori' => $this->kategori->nama_kategori,
            ] : null),
            'supplier' => $this->whenLoaded('supplier', fn () => $this->supplier ? [
                'id_supplier' => (int) $this->supplier->id_supplier,
                'nama_supplier' => $this->supplier->nama_supplier,
            ] : null),
            'stok_gudang' => $gudang,
            'stok_kasir' => $kasir,
            'total_stok' => $gudang + $kasir,
        ];
    }
}
