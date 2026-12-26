<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_riwayat' => (int) $this->id_riwayat,
            'id_barang' => (int) $this->id_barang,
            'barang' => $this->whenLoaded('barang', fn () => [
                'id_barang' => (int) $this->barang->id_barang,
                'nama_barang' => $this->barang->nama_barang,
                'sku' => $this->barang->sku,
            ]),
            'user' => $this->whenLoaded('user', fn () => [
                'id_user' => (int) $this->user->id_user,
                'nama' => $this->user->nama,
            ]),
            'jenis' => $this->jenis,
            'lokasi' => $this->lokasi,
            'jumlah' => (int) $this->jumlah,
            'stok_sebelum' => (int) $this->stok_sebelum,
            'stok_sesudah' => (int) $this->stok_sesudah,
            'referensi_tabel' => $this->referensi_tabel,
            'referensi_id' => $this->referensi_id ? (int) $this->referensi_id : null,
            'keterangan' => $this->keterangan,
            'tanggal' => optional($this->tanggal)->toDateTimeString(),
        ];
    }
}
