<?php

namespace App\Modules\Publik\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman kebijakan privasi dan syarat layanan.
 *
 * Sistem ini menyimpan data pribadi pelanggan (nama, alamat, nomor
 * WhatsApp, bahkan kredensial perangkat), jadi keterangan tentang data apa
 * yang dikumpulkan dan bagaimana diperlakukan memang wajib tersedia.
 */
class LegalController extends Controller
{
    public function privasi(): View
    {
        return view('publik::legal.privasi');
    }

    public function syarat(): View
    {
        return view('publik::legal.syarat');
    }
}
