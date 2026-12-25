<?php

namespace App\Modules\Stok\Services;

use App\Modules\Servis\Models\Servis;
use App\Modules\Stok\Exceptions\StokTidakCukup;
use App\Modules\Stok\Models\Barang;
use App\Modules\Stok\Models\MutasiStok;
use App\Modules\Stok\Models\PemakaianBarang;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu perubahan saldo stok.
 *
 * Setiap perubahan berjalan di dalam transaksi dengan baris barang terkunci
 * (lockForUpdate), lalu dicatat ke mutasi_stok. Dua admin yang memakai sisa
 * barang terakhir bersamaan tidak bisa membuat saldo minus.
 */
class StokService
{
    public const CACHE_PERLU_DIBELI = 'stok.jumlah_perlu_dibeli';

    /**
     * @param  array{search?: ?string, kategori?: ?string, kondisi?: ?string}  $filter
     */
    public function paginate(array $filter, int $perPage = 15): LengthAwarePaginator
    {
        return Barang::query()
            ->when(($filter['kondisi'] ?? null) === 'arsip', fn ($q) => $q->onlyTrashed())
            ->search($filter['search'] ?? null)
            ->kategori($filter['kategori'] ?? null)
            ->kondisi($filter['kondisi'] ?? null)
            ->orderBy('nama')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return array{jenis:int, menipis:int, habis:int, nilai:int}
     */
    public function ringkasan(): array
    {
        $baris = Barang::query()
            ->toBase()
            ->selectRaw('COUNT(*) as jenis')
            ->selectRaw('SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END) as habis')
            ->selectRaw('SUM(CASE WHEN stok > 0 AND stok <= stok_minimum THEN 1 ELSE 0 END) as menipis')
            ->selectRaw('SUM(stok * harga_beli) as nilai')
            ->first();

        return [
            'jenis'   => (int) $baris->jenis,
            'menipis' => (int) $baris->menipis,
            'habis'   => (int) $baris->habis,
            'nilai'   => (int) $baris->nilai,
        ];
    }

    /** @return Collection<int, Barang> */
    public function perluDibeli(int $limit = 5): Collection
    {
        return Barang::query()->perluDibeli()->orderBy('stok')->orderBy('nama')->limit($limit)->get();
    }

    /** Angka lencana sidebar. Dibuang setiap kali saldo atau data barang berubah. */
    public function jumlahPerluDibeli(): int
    {
        return Cache::remember(
            self::CACHE_PERLU_DIBELI,
            now()->addMinutes(10),
            static fn (): int => Barang::query()->perluDibeli()->count(),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function buat(array $data, int $stokAwal = 0): Barang
    {
        return DB::transaction(function () use ($data, $stokAwal): Barang {
            $data['kode'] = filled($data['kode'] ?? null) ? $data['kode'] : $this->kodeBerikutnya();

            $barang = Barang::create($data);

            if ($stokAwal > 0) {
                $this->catat($barang, MutasiStok::JENIS_MASUK, $stokAwal, $barang->harga_beli, 'Stok awal');
            }

            return $barang->refresh();
        });
    }

    public function masuk(Barang $barang, int $jumlah, ?int $hargaBeli = null, ?string $keterangan = null): MutasiStok
    {
        return DB::transaction(function () use ($barang, $jumlah, $hargaBeli, $keterangan): MutasiStok {
            $mutasi = $this->catat($barang, MutasiStok::JENIS_MASUK, $jumlah, $hargaBeli, $keterangan);

            // Harga beli barang mengikuti pembelian terakhir.
            if ($hargaBeli !== null) {
                $barang->update(['harga_beli' => $hargaBeli]);
            }

            return $mutasi;
        });
    }

    public function keluar(Barang $barang, int $jumlah, string $keterangan): MutasiStok
    {
        return $this->catat($barang, MutasiStok::JENIS_KELUAR, -$jumlah, null, $keterangan);
    }

    /** Menyamakan saldo dengan hasil hitung fisik. Null bila sudah sama. */
    public function opname(Barang $barang, int $stokFisik, string $keterangan): ?MutasiStok
    {
        return DB::transaction(function () use ($barang, $stokFisik, $keterangan): ?MutasiStok {
            $selisih = $stokFisik - $this->kunci($barang)->stok;

            return $selisih === 0
                ? null
                : $this->catat($barang, MutasiStok::JENIS_OPNAME, $selisih, null, $keterangan);
        });
    }

    public function pakaiUntukServis(Servis $servis, Barang $barang, int $jumlah): PemakaianBarang
    {
        return DB::transaction(function () use ($servis, $barang, $jumlah): PemakaianBarang {
            $this->catat(
                $barang,
                MutasiStok::JENIS_SERVIS,
                -$jumlah,
                $barang->harga_jual,
                "Servis {$servis->kode_unik}",
                $servis->id,
            );

            return PemakaianBarang::create([
                'servis_id'   => $servis->id,
                'barang_id'   => $barang->id,
                'nama_barang' => $barang->nama,
                'jumlah'      => $jumlah,
                'harga_beli'  => $barang->harga_beli,
                'harga_jual'  => $barang->harga_jual,
            ]);
        });
    }

    public function batalkanPemakaian(PemakaianBarang $pemakaian): void
    {
        DB::transaction(function () use ($pemakaian): void {
            // Dikunci ulang: klik ganda pada tombol batal tidak boleh
            // mengembalikan barang yang sama dua kali.
            $terkunci = PemakaianBarang::query()->lockForUpdate()->find($pemakaian->id);

            if (! $terkunci) {
                return;
            }

            $kode = Servis::withTrashed()->whereKey($terkunci->servis_id)->value('kode_unik');

            $this->catat(
                $terkunci->barang,
                MutasiStok::JENIS_KEMBALI,
                $terkunci->jumlah,
                $terkunci->harga_jual,
                "Batal dipakai servis {$kode}",
                $terkunci->servis_id,
            );

            $terkunci->delete();
        });
    }

    /**
     * Dipanggil saat data servis dihapus.
     *
     * Servis berstatus Selesai dilewati karena barangnya sudah terpasang dan
     * dibawa pelanggan; menghapus arsipnya tidak mengembalikan barang ke rak.
     */
    public function kembalikanDariServis(Servis $servis): void
    {
        if ($servis->status === Servis::STATUS_SELESAI) {
            return;
        }

        DB::transaction(function () use ($servis): void {
            $this->pemakaianServis($servis)->each(
                fn (PemakaianBarang $pemakaian) => $this->batalkanPemakaian($pemakaian),
            );
        });
    }

    /** @return Collection<int, PemakaianBarang> */
    public function pemakaianServis(Servis $servis): Collection
    {
        return PemakaianBarang::query()->with('barang')->where('servis_id', $servis->id)->orderBy('id')->get();
    }

    /**
     * Rincian biaya untuk halaman servis dan nota.
     *
     * Kolom servis.biaya tetap berarti total yang dibayar pelanggan, sehingga
     * laporan dan statistik tidak berubah. Biaya jasa adalah sisanya setelah
     * dikurangi harga sparepart.
     *
     * @return array{pemakaian: Collection<int, PemakaianBarang>, sparepart: int, total: int, jasa: int, kurang: bool}
     */
    public function rincianBiaya(Servis $servis): array
    {
        $pemakaian = $this->pemakaianServis($servis);
        $sparepart = (int) $pemakaian->sum(fn (PemakaianBarang $p): int => $p->subtotal());
        $total     = (int) $servis->biaya;

        return [
            'pemakaian' => $pemakaian,
            'sparepart' => $sparepart,
            'total'     => $total,
            'jasa'      => max(0, $total - $sparepart),
            // Biaya belum diisi atau lebih kecil daripada harga sparepart.
            'kurang'    => $sparepart > $total,
        ];
    }

    /** @return Collection<int, Barang> */
    public function barangTersedia(): Collection
    {
        return Barang::query()
            ->where('stok', '>', 0)
            ->orderBy('kategori')
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'kategori', 'satuan', 'stok', 'harga_jual']);
    }

    private function catat(
        Barang $barang,
        string $jenis,
        int $perubahan,
        ?int $hargaSatuan,
        ?string $keterangan,
        ?int $servisId = null,
    ): MutasiStok {
        return DB::transaction(function () use ($barang, $jenis, $perubahan, $hargaSatuan, $keterangan, $servisId): MutasiStok {
            $terkunci = $this->kunci($barang);
            $sebelum  = $terkunci->stok;
            $sesudah  = $sebelum + $perubahan;

            if ($sesudah < 0) {
                throw StokTidakCukup::untuk($terkunci, abs($perubahan));
            }

            $terkunci->forceFill(['stok' => $sesudah])->save();

            // Instance milik pemanggil ikut diperbarui agar tidak memegang
            // saldo lama setelah method ini selesai.
            $barang->setRawAttributes($terkunci->getAttributes(), true);

            return MutasiStok::create([
                'barang_id'    => $terkunci->id,
                'user_id'      => Auth::id(),
                'servis_id'    => $servisId,
                'jenis'        => $jenis,
                'jumlah'       => $perubahan,
                'stok_sebelum' => $sebelum,
                'stok_sesudah' => $sesudah,
                'harga_satuan' => $hargaSatuan,
                'keterangan'   => $keterangan,
            ]);
        });
    }

    private function kunci(Barang $barang): Barang
    {
        return Barang::withTrashed()->lockForUpdate()->findOrFail($barang->id);
    }

    private function kodeBerikutnya(): string
    {
        $nomor = (int) Barang::withTrashed()->max('id');

        do {
            $kode = 'BRG-' . str_pad((string) ++$nomor, 4, '0', STR_PAD_LEFT);
        } while (Barang::withTrashed()->where('kode', $kode)->exists());

        return $kode;
    }
}
