<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['nullable', 'date'],
            'metode_pembayaran' => ['nullable', 'string', 'in:TUNAI,QRIS,DEBIT,KREDIT,TRANSFER'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'exists:barang,id_barang'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.harga' => ['nullable', 'numeric', 'min:0'],
            'pembayaran' => ['nullable', 'array'],
            'pembayaran.metode_pembayaran' => ['required_with:pembayaran', 'string', 'in:TUNAI,QRIS,DEBIT,KREDIT,TRANSFER'],
            'pembayaran.jumlah' => ['nullable', 'numeric', 'min:0'],
            'pembayaran.uang_diterima' => ['nullable', 'numeric', 'min:0'],
            'pembayaran.referensi' => ['nullable', 'string', 'max:100'],
            'pembayaran.catatan' => ['nullable', 'string'],
            'uang_diterima' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.*.id_barang.exists' => 'Barang yang dipilih tidak terdaftar.',
            'items.*.qty.min' => 'Jumlah barang minimal 1.',
            'pembayaran.metode_pembayaran.in' => 'Metode pembayaran tidak dikenali.',
        ];
    }
}
