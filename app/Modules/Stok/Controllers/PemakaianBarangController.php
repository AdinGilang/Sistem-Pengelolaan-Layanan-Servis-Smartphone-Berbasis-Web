<?php

namespace App\Modules\Stok\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Servis\Models\Servis;
use App\Modules\Stok\Models\Barang;
use App\Modules\Stok\Models\PemakaianBarang;
use App\Modules\Stok\Requests\PakaiBarangRequest;
use App\Modules\Stok\Services\StokService;
use Illuminate\Http\RedirectResponse;

/** Mencatat sparepart yang dipakai pada sebuah servis. */
class PemakaianBarangController extends Controller
{
    public function __construct(private readonly StokService $stok)
    {
    }

    public function store(PakaiBarangRequest $request, Servis $servis): RedirectResponse
    {
        $data   = $request->validated();
        $barang = Barang::findOrFail($data['barang_id']);

        $this->stok->pakaiUntukServis($servis, $barang, (int) $data['jumlah']);

        return redirect()
            ->to(route('servis.show', $servis) . '#sparepart')
            ->with('success', "{$barang->nama} dicatat, stok tersisa {$barang->stok} {$barang->satuan}.");
    }

    public function destroy(Servis $servis, PemakaianBarang $pemakaian): RedirectResponse
    {
        $this->authorize('update', $servis);

        abort_unless($pemakaian->servis_id === $servis->id, 404);

        $this->stok->batalkanPemakaian($pemakaian);

        return redirect()
            ->to(route('servis.show', $servis) . '#sparepart')
            ->with('success', "{$pemakaian->nama_barang} dikembalikan ke stok.");
    }
}
