<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InspectPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->session()->get('auth_user.id_user');
    }

    public function rules(): array
    {
        return [
            'catatan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.jumlah_diperiksa' => ['required', 'integer', 'min:0'],
            'items.*.jumlah_layak' => ['required', 'integer', 'min:0'],
            'items.*.catatan_pemeriksaan' => ['nullable', 'string', 'max:500'],
        ];
    }
}
