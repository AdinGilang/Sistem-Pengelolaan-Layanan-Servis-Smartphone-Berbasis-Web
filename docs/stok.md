# Stok barang

## Aturan utama

1. Saldo (`barang.stok`) hanya berubah lewat `StokService`. Kolomnya tidak
   `fillable`, jadi formulir tidak bisa mengubahnya.
2. Setiap perubahan menulis satu baris `mutasi_stok`: siapa, kapan, berapa, serta
   saldo sebelum dan sesudahnya. Baris ini tidak pernah diubah; kesalahan dikoreksi
   dengan mutasi baru.
3. Saldo tidak bisa minus. Barang dikunci dengan `lockForUpdate` di dalam transaksi,
   sehingga dua admin tidak bisa sama-sama mengambil barang terakhir.

## Jenis mutasi

| Jenis | Asal | Efek | Keterangan |
|---|---|---|---|
| `masuk` | Detail barang, stok awal | Tambah | Harga beli barang ikut diperbarui bila diisi |
| `keluar` | Detail barang | Kurang | Wajib beralasan |
| `opname` | Detail barang | Menyamakan dengan hitungan fisik | Wajib beralasan; tidak dicatat bila sama |
| `servis` | Detail servis | Kurang | Terhubung ke data servis |
| `kembali` | Detail servis | Tambah | Pemakaian dibatalkan atau servisnya dihapus |

## Sparepart pada servis

Admin memilih sparepart di halaman detail servis. Nama, harga beli, dan harga jual
disalin ke `servis_barang`, sehingga nota lama tidak berubah saat harga barang naik.

`servis.biaya` tetap berarti **total yang dibayar pelanggan**, termasuk sparepart.
Karena itu laporan dan statistik tidak perlu diubah:

```
jasa = biaya − total harga jual sparepart
```

Bila sparepart lebih mahal daripada biaya yang diisi, halaman servis menampilkan
peringatan dan nota tidak memecah harganya.

Saat servis dihapus, sparepartnya kembali ke stok, kecuali servis berstatus
**Selesai**: barangnya sudah terpasang dan dibawa pelanggan.

## Kondisi stok

| Kondisi | Syarat |
|---|---|
| Habis | `stok = 0` |
| Menipis | `stok > 0` dan `stok <= stok_minimum` |
| Aman | selain itu |

Lencana di sidebar menghitung barang habis dan menipis. Angkanya di-cache 10 menit
dan dibuang setiap kali data barang berubah.

## Arsip

Barang tidak dihapus permanen karena riwayatnya masih dirujuk. Hanya barang bersaldo
nol yang bisa diarsipkan, dan bisa dipulihkan lewat filter "Diarsipkan".

## Hak akses

Admin mengelola barang dan mutasi. Owner hanya melihat daftar, detail, dan riwayat.

## Belum tersedia

- Laba per servis di laporan. Datanya sudah tersimpan di `servis_barang.harga_beli`.
- Data pemasok dan nota pembelian.
- Pemindaian barcode.
