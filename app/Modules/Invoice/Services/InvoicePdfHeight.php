<?php

namespace App\Modules\Invoice\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Frame;

/**
 * Mengukur panjang kertas untuk invoice PDF.
 *
 * DomPDF tidak bisa menyesuaikan tinggi halaman dengan isinya. Karena itu
 * struk dirender dulu di kertas yang sangat panjang, lalu posisi penanda di
 * akhir struk dibaca. Hasilnya tepat untuk isi apa pun, tanpa menaksir jumlah
 * baris dari jumlah huruf.
 */
class InvoicePdfHeight
{
    /** Lebar kertas thermal 58mm dalam poin. */
    public const LEBAR_PT = 164.41;

    /** Kertas pengukur. Isian sepanjang batas validasi pun masih muat. */
    private const TINGGI_PENGUKUR = 14000.0;

    /**
     * Ruang bawah struk (4mm, sama dengan padding .struk) dan sedikit
     * cadangan pembulatan supaya tidak muncul halaman kedua.
     */
    private const RUANG_BAWAH = 14.0;

    /**
     * @param  array<string, mixed>  $payload  data untuk view invoice::pdf
     */
    public static function ukur(array $payload): float
    {
        $akhir = self::TINGGI_PENGUKUR;

        $pdf = Pdf::loadView('invoice::pdf', $payload)
            ->setPaper([0, 0, self::LEBAR_PT, self::TINGGI_PENGUKUR]);

        $pdf->getDomPDF()->setCallbacks([[
            'event' => 'end_frame',
            'f'     => function (Frame $frame) use (&$akhir): void {
                $node = $frame->get_node();

                if ($node instanceof \DOMElement && $node->getAttribute('id') === 'akhir-struk') {
                    $akhir = (float) $frame->get_position('y');
                }
            },
        ]]);

        $pdf->render();

        return ceil($akhir + self::RUANG_BAWAH);
    }
}
