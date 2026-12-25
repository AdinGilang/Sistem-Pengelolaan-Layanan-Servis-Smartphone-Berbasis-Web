<?php

namespace App\Modules\Stok\Requests;

use App\Modules\Stok\Models\MutasiStok;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MutasiStokRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('barang'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $opname = $this->input('jenis') === MutasiStok::JENIS_OPNAME;

        return [
            'jenis'      => ['required', Rule::in([MutasiStok::JENIS_MASUK, MutasiStok::JENIS_KELUAR, MutasiStok::JENIS_OPNAME])],
            // Hasil hitung fisik boleh nol, barang masuk dan keluar tidak.
            'jumlah'     => ['required', 'integer', $opname ? 'min:0' : 'min:1', 'max:100000'],
            'harga_beli' => ['nullable', 'integer', 'min:0', 'max:999999999'],
            // Pengurangan di luar servis harus punya alasan tertulis.
            'keterangan' => [Rule::requiredIf($this->input('jenis') !== MutasiStok::JENIS_MASUK), 'nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keterangan.required' => 'Tulis alasannya, misalnya "rusak saat dipasang" atau "hasil hitung rak".',
        ];
    }
}
