<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransactionPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'metode_pembayaran' => ['sometimes', 'string', 'in:TUNAI,QRIS,DEBIT,KREDIT,TRANSFER'],
            'jumlah' => ['sometimes', 'numeric', 'min:0'],
            'uang_diterima' => ['sometimes', 'numeric', 'min:0'],
            'referensi' => ['sometimes', 'nullable', 'string', 'max:100'],
            'catatan' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
