<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOutgoingStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'lokasi_stok' => ['sometimes', 'in:GUDANG,KASIR'],
            'tanggal_keluar' => ['sometimes', 'date'],
            'alasan' => ['sometimes', 'nullable', 'string', 'max:500'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'distinct', 'exists:barang,id_barang'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ];
    }
}
