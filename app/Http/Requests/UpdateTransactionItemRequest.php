<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTransactionItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'qty' => ['sometimes', 'integer', 'min:1'],
            'harga' => ['sometimes', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'qty.min' => 'Jumlah barang minimal 1.',
        ];
    }
}
