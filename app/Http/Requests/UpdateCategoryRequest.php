<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        $id = (int) $this->route('id');

        return [
            'nama_kategori' => ['sometimes', 'string', 'max:100', Rule::unique('kategori', 'nama_kategori')->ignore($id, 'id_kategori')],
            'deskripsi' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', Rule::in(['AKTIF', 'NONAKTIF'])],
            'foto' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
