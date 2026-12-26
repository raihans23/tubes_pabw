<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreIncomingStockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'id_supplier' => ['required', 'integer', 'exists:supplier,id_supplier'],
            'tanggal_masuk' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'distinct', 'exists:barang,id_barang'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'items.*.harga_beli' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal satu barang harus diisi.',
            'items.*.id_barang.distinct' => 'Barang yang sama tidak boleh diinput dua kali.',
            'items.*.jumlah.min' => 'Jumlah barang minimal 1.',
        ];
    }
}
