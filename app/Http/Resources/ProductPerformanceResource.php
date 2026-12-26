<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductPerformanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_barang' => (int) $this->id_barang,
            'nama_barang' => $this->nama_barang,
            'sku' => $this->sku,
            'total_terjual' => (int) $this->total_terjual,
            'omzet' => (float) $this->omzet,
            'laba_kotor' => (float) $this->laba_kotor,
        ];
    }
}
