<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        $id = (int) $this->route('id');

        return [
            'nama_barang' => ['sometimes', 'string', 'max:100'],
            'sku' => ['sometimes', 'string', 'max:50', Rule::unique('barang', 'sku')->ignore($id, 'id_barang')],
            'id_kategori' => ['sometimes', 'integer', 'exists:kategori,id_kategori'],
            'id_supplier' => ['sometimes', 'integer', 'exists:supplier,id_supplier'],
            'harga_modal' => ['sometimes', 'numeric', 'min:0'],
            'harga_jual' => ['sometimes', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::in(['AKTIF', 'NONAKTIF'])],
            'foto' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.unique' => 'SKU sudah dipakai barang lain.',
            'id_kategori.exists' => 'Kategori yang dipilih tidak terdaftar.',
            'id_supplier.exists' => 'Supplier yang dipilih tidak terdaftar.',
        ];
    }
}
