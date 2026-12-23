<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'id_barang' => ['required', 'integer', 'exists:barang,id_barang'],
            'qty' => ['required', 'integer', 'min:1'],
            'harga' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_barang.exists' => 'Barang yang dipilih tidak terdaftar.',
            'qty.min' => 'Jumlah barang minimal 1.',
            'qty.required' => 'Jumlah barang wajib diisi.',
        ];
    }
}
