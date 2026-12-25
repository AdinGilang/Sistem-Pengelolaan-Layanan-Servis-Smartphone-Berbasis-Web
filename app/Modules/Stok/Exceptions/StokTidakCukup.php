<?php

namespace App\Modules\Stok\Exceptions;

use App\Modules\Stok\Models\Barang;
use Illuminate\Validation\ValidationException;

/**
 * Turunan ValidationException, jadi Laravel otomatis mengembalikan pengguna
 * ke formulir dengan pesan di kolom "jumlah" tanpa penanganan khusus di
 * setiap controller.
 */
class StokTidakCukup extends ValidationException
{
    public static function untuk(Barang $barang, int $diminta): self
    {
        $validator = validator([], []);
        $validator->errors()->add(
            'jumlah',
            "Stok {$barang->nama} tersisa {$barang->stok} {$barang->satuan}, tidak cukup untuk {$diminta}.",
        );

        return new self($validator);
    }
}
