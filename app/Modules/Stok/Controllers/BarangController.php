<?php

namespace App\Modules\Stok\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Stok\Models\Barang;
use App\Modules\Stok\Requests\SimpanBarangRequest;
use App\Modules\Stok\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function __construct(private readonly StokService $stok)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Barang::class);

        $filter = $request->validate([
            'search'   => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:40'],
            'kondisi'  => ['nullable', 'string', 'max:20'],
        ]);

        return view('stok::index', [
            'daftar'    => $this->stok->paginate($filter),
            'ringkasan' => $this->stok->ringkasan(),
            'filter'    => array_filter($filter, filled(...)),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Barang::class);

        return view('stok::form', ['barang' => new Barang(['satuan' => 'pcs', 'stok_minimum' => 2])]);
    }

    public function store(SimpanBarangRequest $request): RedirectResponse
    {
        $data   = $request->validated();
        $barang = $this->stok->buat(Arr::except($data, 'stok_awal'), (int) ($data['stok_awal'] ?? 0));

        return redirect()
            ->route('stok.show', $barang)
            ->with('success', "{$barang->nama} ditambahkan dengan kode {$barang->kode}.");
    }

    public function show(Barang $barang): View
    {
        $this->authorize('view', $barang);

        return view('stok::show', [
            'barang' => $barang,
            'mutasi' => $barang->mutasi()->with(['user:id,name', 'servis:id,kode_unik,deleted_at'])->latest('id')->paginate(15),
        ]);
    }

    public function edit(Barang $barang): View
    {
        $this->authorize('update', $barang);

        return view('stok::form', compact('barang'));
    }

    public function update(SimpanBarangRequest $request, Barang $barang): RedirectResponse
    {
        $barang->update($request->validated());

        return redirect()->route('stok.show', $barang)->with('success', "Data {$barang->nama} diperbarui.");
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        $this->authorize('delete', $barang);

        // Mengarsipkan barang yang masih ada fisiknya akan membuat nilai
        // persediaan menyusut tanpa catatan mutasi.
        if ($barang->stok > 0) {
            return back()->with('error', "{$barang->nama} masih punya stok {$barang->stok} {$barang->satuan}. Kosongkan dulu lewat barang keluar atau stok opname.");
        }

        $barang->delete();

        return redirect()->route('stok.index')->with('success', "{$barang->nama} dipindahkan ke arsip.");
    }

    public function restore(int $barang): RedirectResponse
    {
        $barang = Barang::onlyTrashed()->findOrFail($barang);

        $this->authorize('restore', $barang);

        $barang->restore();

        return redirect()->route('stok.show', $barang)->with('success', "{$barang->nama} dikembalikan dari arsip.");
    }
}
