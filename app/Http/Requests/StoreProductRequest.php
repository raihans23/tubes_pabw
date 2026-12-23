<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'nama_barang' => ['required', 'string', 'max:100'],
            'sku' => ['required', 'string', 'max:50', 'unique:barang,sku'],
            'id_kategori' => ['required', 'integer', 'exists:kategori,id_kategori'],
            'id_supplier' => ['required', 'integer', 'exists:supplier,id_supplier'],
            'harga_modal' => ['required', 'numeric', 'min:0'],
            'harga_jual' => ['required', 'numeric', 'min:0', 'gte:harga_modal'],
            'status' => ['nullable', Rule::in(['AKTIF', 'NONAKTIF'])],
            'foto' => ['nullable', 'string', 'max:255'],
            'stok_awal' => ['nullable', 'integer', 'min:0'],
            'stok_gudang' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.unique' => 'SKU sudah dipakai barang lain.',
            'harga_jual.gte' => 'Harga jual tidak boleh lebih kecil dari harga modal.',
            'id_kategori.exists' => 'Kategori yang dipilih tidak terdaftar.',
            'id_supplier.exists' => 'Supplier yang dipilih tidak terdaftar.',
        ];
    }
}
