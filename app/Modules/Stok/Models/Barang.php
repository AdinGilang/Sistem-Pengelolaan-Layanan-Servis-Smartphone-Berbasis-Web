<?php

namespace App\Modules\Stok\Models;

use Database\Factories\BarangFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    /** @use HasFactory<BarangFactory> */
    use HasFactory, SoftDeletes;

    public const KATEGORI = [
        'LCD & Layar',
        'Baterai',
        'Konektor & Fleksibel',
        'Kamera',
        'Speaker & Mikrofon',
        'IC & Komponen',
        'Casing & Rangka',
        'Aksesori',
        'Bahan & Alat',
        'Lainnya',
    ];

    public const SATUAN = ['pcs', 'set', 'lembar', 'botol', 'meter'];

    public const KONDISI_AMAN = 'aman';
    public const KONDISI_MENIPIS = 'menipis';
    public const KONDISI_HABIS = 'habis';

    /** @var array<string, string> */
    public const KONDISI = [
        self::KONDISI_AMAN    => 'Aman',
        self::KONDISI_MENIPIS => 'Menipis',
        self::KONDISI_HABIS   => 'Habis',
    ];

    protected $table = 'barang';

    /**
     * "stok" sengaja tidak fillable. Saldo hanya boleh berubah lewat
     * StokService, supaya setiap perubahan punya catatan di mutasi_stok.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'nama',
        'kategori',
        'kompatibel',
        'satuan',
        'harga_beli',
        'harga_jual',
        'stok_minimum',
        'lokasi',
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'stok' => 0,
    ];

    protected function casts(): array
    {
        return [
            'harga_beli'   => 'integer',
            'harga_jual'   => 'integer',
            'stok'         => 'integer',
            'stok_minimum' => 'integer',
        ];
    }

    /** @return HasMany<MutasiStok, $this> */
    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiStok::class);
    }

    public function kondisi(): string
    {
        return match (true) {
            $this->stok === 0                   => self::KONDISI_HABIS,
            $this->stok <= $this->stok_minimum  => self::KONDISI_MENIPIS,
            default                             => self::KONDISI_AMAN,
        };
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        // Karakter wildcard dinetralkan agar "%" tidak berarti "semua baris".
        $pola = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';

        return $query->where(function (Builder $q) use ($pola): void {
            foreach (['nama', 'kode', 'kompatibel', 'lokasi'] as $kolom) {
                $q->orWhereRaw("{$kolom} LIKE ? ESCAPE '!'", [$pola]);
            }
        });
    }

    public function scopeKategori(Builder $query, ?string $kategori): Builder
    {
        return in_array($kategori, self::KATEGORI, true)
            ? $query->where('kategori', $kategori)
            : $query;
    }

    public function scopeKondisi(Builder $query, ?string $kondisi): Builder
    {
        return match ($kondisi) {
            self::KONDISI_HABIS   => $query->where('stok', 0),
            self::KONDISI_MENIPIS => $query->where('stok', '>', 0)->whereColumn('stok', '<=', 'stok_minimum'),
            self::KONDISI_AMAN    => $query->where('stok', '>', 0)->whereColumn('stok', '>', 'stok_minimum'),
            default               => $query,
        };
    }

    /** Barang yang perlu dibeli lagi: sudah habis atau menyentuh batas minimum. */
    public function scopePerluDibeli(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->where('stok', 0)->orWhereColumn('stok', '<=', 'stok_minimum');
        });
    }

    protected static function newFactory(): Factory
    {
        return BarangFactory::new();
    }
}
