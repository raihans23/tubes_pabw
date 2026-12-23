<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SupplierResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_supplier' => (int) $this->id_supplier,
            'nama_supplier' => $this->nama_supplier,
            'alamat' => $this->alamat,
            'no_telp' => $this->no_telp,
            'email' => $this->email,
            'status' => $this->status,
            'jumlah_barang' => $this->whenCounted('barang'),
            'created_at' => optional($this->created_at)->toDateTimeString(),
        ];
    }
}
