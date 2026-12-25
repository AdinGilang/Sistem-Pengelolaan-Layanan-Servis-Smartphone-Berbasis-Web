# Database

```
users ──< mutasi_stok >── barang ──< servis_barang >── servis
                 └──────────────── servis_id ────────────┘
settings (berdiri sendiri)
```

## servis

| Kolom | Tipe | Keterangan |
|---|---|---|
| `kode_unik` | string, unik | Dibangkitkan server, contoh `SRV-2026-8TVBCJX9` |
| `tanggal` | date | Tanggal unit masuk |
| `estimasi_selesai`, `estimasi_hari`, `estimasi_jam` | date, integer | Perkiraan pengerjaan |
| `pelanggan`, `alamat`, `no_wa` | string | Data pelanggan |
| `merk_hp`, `tipe_hp` | string | Perangkat |
| `kelengkapan` | json | Daftar barang yang ikut diserahkan |
| `teknisi` | string | Nama teknisi, bukan relasi ke `users` |
| `pola_kunci` | text | Terenkripsi, bisa dibaca admin |
| `kata_sandi` | string | Hash bcrypt, hanya bisa dicocokkan |
| `kerusakan` | text | Keluhan |
| `status` | string | `Menunggu`, `Proses`, `Selesai` |
| `biaya` | integer | Total yang dibayar pelanggan, termasuk sparepart |
| `deleted_at` | timestamp | Penghapusan lunak |

Laporan dan statistik mengelompokkan data menurut `created_at`, bukan `tanggal`.

## barang

| Kolom | Tipe | Keterangan |
|---|---|---|
| `kode` | string, unik | Diisi admin atau otomatis `BRG-0001` |
| `nama`, `kategori`, `kompatibel`, `satuan`, `lokasi` | string | Kategori dan satuan dibatasi konstanta di model `Barang` |
| `harga_beli` | integer | Harga pembelian terakhir |
| `harga_jual` | integer | Harga ke pelanggan |
| `stok` | integer | Saldo, hanya diubah `StokService` |
| `stok_minimum` | integer | Batas kondisi menipis |
| `deleted_at` | timestamp | Arsip |

## mutasi_stok

| Kolom | Tipe | Keterangan |
|---|---|---|
| `barang_id` | relasi | |
| `user_id` | relasi, boleh kosong | Kosong bila akunnya dihapus |
| `servis_id` | relasi, boleh kosong | Terisi untuk jenis `servis` dan `kembali` |
| `jenis` | string | Lihat [stok.md](stok.md) |
| `jumlah` | integer | Positif menambah, negatif mengurangi |
| `stok_sebelum`, `stok_sesudah` | integer | Saldo di sekitar perubahan |
| `harga_satuan`, `keterangan` | integer, string | |

## servis_barang

| Kolom | Tipe | Keterangan |
|---|---|---|
| `servis_id`, `barang_id` | relasi | |
| `nama_barang`, `harga_beli`, `harga_jual` | string, integer | Salinan saat dipakai |
| `jumlah` | integer | |

## settings

Pasangan `key` dan `value` untuk teks nota: `footer_thanks`, `garansi_servis`,
`batas_pengambilan`.

## users

Tabel bawaan Laravel ditambah `role` (`admin` atau `owner`). Kolom `role` tidak
`fillable`, jadi hanya bisa diisi lewat seeder atau `php artisan user:create`.
