<?php

namespace App\Modules\Stok\Requests;

use App\Modules\Stok\Models\Barang;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Dipakai untuk menambah maupun mengubah barang. */
class SimpanBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        $barang = $this->route('barang');

        return $barang
            ? $this->user()->can('update', $barang)
            : $this->user()->can('create', Barang::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            // Barang yang diarsipkan ikut dihitung karena kodenya masih
            // dirujuk riwayat mutasi.
            'kode'         => ['nullable', 'string', 'max:30', 'regex:/^[A-Z0-9][A-Z0-9.\/-]*$/', Rule::unique('barang', 'kode')->ignore($this->route('barang'))],
            'nama'         => ['required', 'string', 'max:150'],
            'kategori'     => ['required', Rule::in(Barang::KATEGORI)],
            'kompatibel'   => ['nullable', 'string', 'max:150'],
            'satuan'       => ['required', Rule::in(Barang::SATUAN)],
            'harga_beli'   => ['required', 'integer', 'min:0', 'max:999999999'],
            'harga_jual'   => ['required', 'integer', 'min:0', 'max:999999999'],
            'stok_minimum' => ['required', 'integer', 'min:0', 'max:100000'],
            'lokasi'       => ['nullable', 'string', 'max:60'],
        ];

        if (! $this->route('barang')) {
            $rules['stok_awal'] = ['nullable', 'integer', 'min:0', 'max:100000'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.unique' => 'Kode ini sudah dipakai barang lain, termasuk yang ada di arsip.',
            'kode.regex'  => 'Kode hanya boleh berisi huruf, angka, titik, garis miring, dan tanda hubung.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama'         => 'nama barang',
            'harga_beli'   => 'harga beli',
            'harga_jual'   => 'harga jual',
            'stok_minimum' => 'stok minimum',
            'stok_awal'    => 'stok awal',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Mengosongkan kode saat mengubah berarti memakai kode lama.
        $kode = strtoupper(trim((string) $this->input('kode'))) ?: $this->route('barang')?->kode;

        $this->merge(['kode' => $kode]);
    }
}
