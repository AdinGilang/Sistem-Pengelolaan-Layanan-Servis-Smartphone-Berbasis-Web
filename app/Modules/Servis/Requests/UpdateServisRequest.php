<?php

namespace App\Modules\Servis\Requests;

class UpdateServisRequest extends StoreServisRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('servis')) ?? false;
    }

    /**
     * Baris lama bisa memuat pola kunci di luar format sekarang. Selama
     * nilainya tidak diubah, format itu tidak boleh menghalangi penyimpanan
     * kolom lain.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $tersimpan = $this->route('servis')->pola_kunci;

        if ($tersimpan !== null && $this->input('pola_kunci') === trim($tersimpan)) {
            $rules['pola_kunci'] = ['string'];
        }

        return $rules;
    }
}
