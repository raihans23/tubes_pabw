<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDistributionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'tanggal_distribusi' => ['sometimes', 'date'],
            'catatan' => ['sometimes', 'nullable', 'string', 'max:500'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.id_barang' => ['required', 'integer', 'distinct', 'exists:barang,id_barang'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
        ];
    }
}
