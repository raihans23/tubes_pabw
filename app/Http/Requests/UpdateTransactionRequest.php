<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['sometimes', 'date'],
            'metode_pembayaran' => ['sometimes', 'nullable', 'string', 'in:TUNAI,QRIS,DEBIT,KREDIT,TRANSFER'],
            'status' => ['sometimes', 'string', 'in:DIPROSES,SELESAI,REFUND'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Status transaksi hanya boleh DIPROSES, SELESAI, atau REFUND.',
        ];
    }
}
