<?php

namespace App\Modules\Stok\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sparepart yang dipakai pada satu servis. */
class PemakaianBarang extends Model
{
    protected $table = 'servis_barang';

    /** @var list<string> */
    protected $fillable = [
        'servis_id',
        'barang_id',
        'nama_barang',
        'jumlah',
        'harga_beli',
        'harga_jual',
    ];

    protected function casts(): array
    {
        return [
            'servis_id'  => 'integer',
            'jumlah'     => 'integer',
            'harga_beli' => 'integer',
            'harga_jual' => 'integer',
        ];
    }

    /** @return BelongsTo<Barang, $this> */
    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class)->withTrashed();
    }

    public function subtotal(): int
    {
        return $this->jumlah * $this->harga_jual;
    }
}
