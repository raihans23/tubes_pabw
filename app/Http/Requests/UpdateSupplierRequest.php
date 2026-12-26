<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'nama_supplier' => ['sometimes', 'string', 'max:100'],
            'alamat' => ['sometimes', 'nullable', 'string'],
            'no_telp' => ['sometimes', 'nullable', 'string', 'max:30'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'status' => ['sometimes', Rule::in(['AKTIF', 'NONAKTIF'])],
        ];
    }
}
