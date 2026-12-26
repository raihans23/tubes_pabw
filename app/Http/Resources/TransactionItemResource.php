<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_detail' => (int) $this->id_detail,
            'id_transaksi' => (int) $this->id_transaksi,
            'id_barang' => (int) $this->id_barang,
            'barang' => $this->whenLoaded('barang', fn () => [
                'id_barang' => (int) $this->barang->id_barang,
                'nama_barang' => $this->barang->nama_barang,
                'sku' => $this->barang->sku,
                'harga_jual' => (float) $this->barang->harga_jual,
            ]),
            'qty' => (int) $this->qty,
            'harga' => (float) $this->harga,
            'harga_modal' => (float) $this->harga_modal,
            'subtotal' => (float) $this->subtotal,
        ];
    }
}
