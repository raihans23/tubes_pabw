<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_kategori' => (int) $this->id_kategori,
            'nama_kategori' => $this->nama_kategori,
            'deskripsi' => $this->deskripsi,
            'status' => $this->status,
            'foto' => $this->foto,
            'jumlah_barang' => $this->whenCounted('barang'),
            'created_at' => optional($this->created_at)->toDateTimeString(),
        ];
    }
}
