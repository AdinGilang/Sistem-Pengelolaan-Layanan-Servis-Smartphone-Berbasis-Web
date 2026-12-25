<?php

namespace App\Modules\Dashboard\Services;

use App\Modules\Servis\Models\Servis;
use App\Modules\Servis\Services\ServisService;
use App\Modules\Stok\Services\StokService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Menyatukan data dari modul Servis dan Stok untuk halaman dashboard. */
class DashboardService
{
    public function __construct(
        private readonly ServisService $servis,
        private readonly StokService $stok,
    ) {
    }

    /**
     * @return array{ringkasan: array{total:int, menunggu:int, proses:int, selesai:int}, terlambat: Collection<int, Servis>, jumlahTerlambat: int, perluDibeli: Collection<int, \App\Modules\Stok\Models\Barang>, servisTerbaru: Collection<int, Servis>}
     */
    public function data(): array
    {
        return [
            'ringkasan'       => $this->servis->ringkasanStatus(),
            'terlambat'       => $this->terlambat(),
            'jumlahTerlambat' => $this->queryTerlambat()->count(),
            'perluDibeli'     => $this->stok->perluDibeli(5),
            'servisTerbaru'   => $this->servis->terbaru(),
        ];
    }

    /**
     * Servis yang belum selesai padahal estimasinya sudah lewat, yang paling
     * lama terlambat lebih dulu. Estimasi hari ini belum dihitung terlambat.
     *
     * @return Collection<int, Servis>
     */
    public function terlambat(int $limit = 5): Collection
    {
        return $this->queryTerlambat()
            ->orderBy('estimasi_selesai')
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'kode_unik', 'pelanggan', 'merk_hp', 'tipe_hp', 'status', 'estimasi_selesai']);
    }

    /** @return Builder<Servis> */
    private function queryTerlambat(): Builder
    {
        return Servis::query()
            ->where('status', '!=', Servis::STATUS_SELESAI)
            ->whereDate('estimasi_selesai', '<', today());
    }
}
