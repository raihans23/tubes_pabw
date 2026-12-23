<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOutgoingStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'lokasi_stok' => ['required', 'in:GUDANG,KASIR'],
            'tanggal_keluar' => ['nullable', 'date'],
            'alasan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'distinct', 'exists:barang,id_barang'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'lokasi_stok.in' => 'Lokasi stok hanya boleh GUDANG atau KASIR.',
            'items.required' => 'Minimal satu barang harus diisi.',
        ];
    }
}
