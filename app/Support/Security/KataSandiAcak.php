<?php

namespace App\Support\Security;

use Illuminate\Support\Str;

/**
 * Pembangkit kata sandi awal untuk akun yang dibuat seeder dan perintah artisan.
 *
 * Str::password() tidak menjamin huruf besar dan huruf kecil muncul bersamaan,
 * jadi sekitar satu dari seratus hasilnya ditolak kebijakan kata sandi
 * aplikasi. Hasil yang tidak lengkap dibangkitkan ulang.
 */
final class KataSandiAcak
{
    public static function buat(int $panjang = 16): string
    {
        do {
            $kataSandi = Str::password($panjang);
        } while (! preg_match('/[a-z]/', $kataSandi) || ! preg_match('/[A-Z]/', $kataSandi));

        return $kataSandi;
    }
}
