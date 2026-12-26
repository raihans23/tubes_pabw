<?php

namespace App\Http\Requests;

use App\Models\Barang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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

    /**
     * Pastikan harga jual tidak lebih kecil dari harga modal, termasuk saat
     * update parsial (hanya salah satu harga yang dikirim).
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $barang = Barang::whereKey((int) $this->route('id'))->first();

                if (!$barang) {
                    return;
                }

                $hargaModal = $this->has('harga_modal')
                    ? (float) $this->input('harga_modal')
                    : (float) $barang->harga_modal;

                $hargaJual = $this->has('harga_jual')
                    ? (float) $this->input('harga_jual')
                    : (float) $barang->harga_jual;

                if ($hargaJual < $hargaModal) {
                    $validator->errors()->add('harga_jual', 'Harga jual tidak boleh lebih kecil dari harga modal.');
                }
            },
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
