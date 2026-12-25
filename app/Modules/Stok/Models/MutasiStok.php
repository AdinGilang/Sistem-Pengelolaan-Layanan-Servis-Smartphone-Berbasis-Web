<?php

namespace App\Modules\Stok\Models;

use App\Models\User;
use App\Modules\Servis\Models\Servis;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris buku besar stok. Hanya ditambah, tidak pernah diubah: koreksi
 * dilakukan dengan mutasi baru sehingga riwayatnya tetap utuh.
 */
class MutasiStok extends Model
{
    public const UPDATED_AT = null;

    public const JENIS_MASUK = 'masuk';
    public const JENIS_KELUAR = 'keluar';
    public const JENIS_OPNAME = 'opname';
    public const JENIS_SERVIS = 'servis';
    public const JENIS_KEMBALI = 'kembali';

    /** @var array<string, string> */
    public const LABEL = [
        self::JENIS_MASUK   => 'Barang masuk',
        self::JENIS_KELUAR  => 'Barang keluar',
        self::JENIS_OPNAME  => 'Stok opname',
        self::JENIS_SERVIS  => 'Dipakai servis',
        self::JENIS_KEMBALI => 'Batal dipakai',
    ];

    protected $table = 'mutasi_stok';

    /** @var list<string> */
    protected $fillable = [
        'barang_id',
        'user_id',
        'servis_id',
        'jenis',
        'jumlah',
        'stok_sebelum',
        'stok_sesudah',
        'harga_satuan',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah'       => 'integer',
            'stok_sebelum' => 'integer',
            'stok_sesudah' => 'integer',
            'harga_satuan' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Servis, $this> */
    public function servis(): BelongsTo
    {
        return $this->belongsTo(Servis::class)->withTrashed();
    }

    public function label(): string
    {
        return self::LABEL[$this->jenis] ?? $this->jenis;
    }
}
