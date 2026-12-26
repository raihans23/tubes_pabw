<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PurchaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_pemesanan' => (int) $this->id_pemesanan,
            'kode_pemesanan' => $this->kode_pemesanan,
            'tanggal_pesan' => optional($this->tanggal_pesan)->toDateTimeString(),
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
            'status' => $this->status,
            'catatan' => $this->catatan,
            'total_unit' => (int) $this->whenLoaded('details', fn () => $this->details->sum('jumlah_pesan'), 0),
            'details' => $this->whenLoaded('details', fn () => $this->details->map(fn ($d) => [
                'id_detail_pemesanan' => (int) $d->id_detail_pemesanan,
                'id_barang' => (int) $d->id_barang,
                'barang' => $d->relationLoaded('barang') && $d->barang ? [
                    'id_barang' => (int) $d->barang->id_barang,
                    'nama_barang' => $d->barang->nama_barang,
                    'sku' => $d->barang->sku,
                ] : null,
                'jumlah_pesan' => (int) $d->jumlah_pesan,
                'harga_pesan' => (float) $d->harga_pesan,
                'jumlah_diperiksa' => (int) $d->jumlah_diperiksa,
                'jumlah_layak' => (int) $d->jumlah_layak,
                'jumlah_tidak_layak' => (int) $d->jumlah_tidak_layak,
                'catatan_pemeriksaan' => $d->catatan_pemeriksaan,
            ])->all()),
            'pemeriksaan' => $this->whenLoaded('pemeriksaan', fn () => $this->pemeriksaan ? [
                'id_pemeriksaan' => (int) $this->pemeriksaan->id_pemeriksaan,
                'tanggal_pemeriksaan' => optional($this->pemeriksaan->tanggal_pemeriksaan)->toDateTimeString(),
                'catatan' => $this->pemeriksaan->catatan,
            ] : null),
        ];
    }
}
