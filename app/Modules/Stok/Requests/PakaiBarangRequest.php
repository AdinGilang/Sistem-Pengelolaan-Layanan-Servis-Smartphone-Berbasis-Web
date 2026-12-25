<?php

namespace App\Modules\Stok\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PakaiBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('servis'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'barang_id' => ['required', 'integer', Rule::exists('barang', 'id')->whereNull('deleted_at')],
            'jumlah'    => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'barang_id.required' => 'Pilih sparepart yang dipakai.',
            'barang_id.exists'   => 'Sparepart ini sudah tidak tersedia.',
        ];
    }
}
