<?php

namespace App\Modules\Invoice\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Invoice\Services\InvoicePdfHeight;
use App\Modules\Servis\Models\Servis;
use App\Modules\Setting\Models\Setting;
use App\Modules\Stok\Models\PemakaianBarang;
use App\Modules\Stok\Services\StokService;
use Barryvdh\DomPDF\Facade\Pdf;
use Dompdf\Adapter\CPDF;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class InvoiceController extends Controller
{
    public function __construct(private readonly StokService $stok)
    {
    }

    public function show(Servis $servis): View
    {
        $this->authorize('view', $servis);

        return view('invoice::show', $this->payload($servis));
    }

    public function pdf(Servis $servis): Response
    {
        $this->authorize('view', $servis);

        $payload = $this->payload($servis);
        $kertas  = [0, 0, InvoicePdfHeight::LEBAR_PT, InvoicePdfHeight::ukur($payload)];

        $pdf = Pdf::loadView('invoice::pdf', $payload)->setPaper($kertas);
        $pdf->render();

        // Meminta penampil PDF mencetak pada ukuran asli, bukan "sesuaikan
        // halaman" yang mengecilkan tulisan struk.
        $kanvas = $pdf->getDomPDF()->getCanvas();
        if ($kanvas instanceof CPDF) {
            $kanvas->get_cpdf()->setPreferences('PrintScaling', 'None');
        }

        return $pdf->download('invoice-' . $servis->kode_unik . '.pdf');
    }

    public function cetak(Servis $servis): View
    {
        $this->authorize('view', $servis);

        return view('invoice::cetak', $this->payload($servis));
    }

    /**
     * Teks footer nota diambil di controller, bukan dari dalam Blade.
     *
     * Versi sebelumnya memanggil Setting::get() langsung di dalam view,
     * sehingga template ikut menembak database dan sulit diuji.
     *
     * @return array<string, mixed>
     */
    private function payload(Servis $servis): array
    {
        // Biaya yang belum diisi tidak boleh tercetak sebagai "Rp 0":
        // pelanggan akan membacanya sebagai servis gratis.
        $biayaTeks = $servis->biaya === null ? 'Belum ditentukan' : self::rupiah($servis->biaya);

        return [
            'servis'        => $servis,
            'biayaTeks'     => $biayaTeks,
            'rincian'       => $this->rincian($servis, $biayaTeks),
            'kelengkapan'   => $this->kelengkapan($servis),
            'footerThanks'  => Setting::get('footer_thanks', 'Terima kasih atas kepercayaan Anda.'),
            'footerGaransi' => Setting::get('garansi_servis', 'Garansi servis 7 hari setelah pengambilan.'),
            'footerBatas'   => Setting::get('batas_pengambilan', 'Batas Pengambilan Maksimal 3 Bulan!'),
        ];
    }

    /**
     * Baris rincian biaya. Sparepart hanya dipisah bila jumlahnya tidak
     * melebihi biaya; kalau lebih, rinciannya tidak akan cocok dengan total.
     *
     * @return list<array{nama: string, jumlah: string, harga: string}>
     */
    private function rincian(Servis $servis, string $biayaTeks): array
    {
        $biaya = $this->stok->rincianBiaya($servis);

        if ($biaya['pemakaian']->isEmpty() || $biaya['kurang']) {
            return [['nama' => 'Jasa servis', 'jumlah' => '', 'harga' => $biayaTeks]];
        }

        $baris = $biaya['pemakaian']
            ->map(static fn (PemakaianBarang $p): array => [
                'nama'   => $p->nama_barang,
                'jumlah' => $p->jumlah . ' x ' . number_format($p->harga_jual, 0, ',', '.'),
                'harga'  => self::rupiah($p->subtotal()),
            ])
            ->values()
            ->all();

        if ($biaya['jasa'] > 0) {
            $baris[] = ['nama' => 'Jasa servis', 'jumlah' => '', 'harga' => self::rupiah($biaya['jasa'])];
        }

        return $baris;
    }

    /**
     * Data lama bisa tersimpan sebagai teks JSON, bukan daftar.
     *
     * @return list<string>
     */
    private function kelengkapan(Servis $servis): array
    {
        $nilai = $servis->kelengkapan;

        if (is_string($nilai)) {
            $nilai = json_decode($nilai, true);
        }

        return is_array($nilai) ? array_values($nilai) : [];
    }

    private static function rupiah(int $nilai): string
    {
        return 'Rp ' . number_format($nilai, 0, ',', '.');
    }
}
