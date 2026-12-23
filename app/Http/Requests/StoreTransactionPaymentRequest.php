<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTransactionPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'metode_pembayaran' => ['required', 'string', 'in:TUNAI,QRIS,DEBIT,KREDIT,TRANSFER'],
            'jumlah' => ['nullable', 'numeric', 'min:0'],
            'uang_diterima' => ['nullable', 'numeric', 'min:0'],
            'referensi' => ['nullable', 'string', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'metode_pembayaran.required' => 'Metode pembayaran wajib diisi.',
            'metode_pembayaran.in' => 'Metode pembayaran tidak dikenali.',
            'uang_diterima.min' => 'Uang diterima tidak boleh negatif.',
        ];
    }
}
