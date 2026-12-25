<?php

namespace App\Modules\Stok\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Stok\Models\Barang;
use App\Modules\Stok\Models\MutasiStok;
use App\Modules\Stok\Requests\MutasiStokRequest;
use App\Modules\Stok\Services\StokService;
use Illuminate\Http\RedirectResponse;

class MutasiStokController extends Controller
{
    public function __construct(private readonly StokService $stok)
    {
    }

    public function store(MutasiStokRequest $request, Barang $barang): RedirectResponse
    {
        $data   = $request->validated();
        $jumlah = (int) $data['jumlah'];

        $mutasi = match ($data['jenis']) {
            MutasiStok::JENIS_MASUK  => $this->stok->masuk($barang, $jumlah, isset($data['harga_beli']) ? (int) $data['harga_beli'] : null, $data['keterangan'] ?? null),
            MutasiStok::JENIS_KELUAR => $this->stok->keluar($barang, $jumlah, $data['keterangan']),
            MutasiStok::JENIS_OPNAME => $this->stok->opname($barang, $jumlah, $data['keterangan']),
        };

        $pesan = $mutasi
            ? "Stok {$barang->nama} sekarang {$mutasi->stok_sesudah} {$barang->satuan}."
            : 'Hasil hitung sama dengan catatan, stok tidak berubah.';

        return redirect()->route('stok.show', $barang)->with('success', $pesan);
    }
}
