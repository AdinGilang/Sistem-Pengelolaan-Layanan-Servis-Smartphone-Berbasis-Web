# Modul

Route panel memakai middleware `auth` dan `role`. "Semua" berarti Admin dan Owner.

## Publik

Beranda, kebijakan privasi, syarat ketentuan, dan sitemap. Terbuka tanpa login.

| Route | Nama |
|---|---|
| `GET /` | `home` |
| `GET /kebijakan-privasi`, `GET /syarat-ketentuan` | `legal.privasi`, `legal.syarat` |
| `GET /sitemap.xml` | `sitemap` |

## Dashboard

Ringkasan pekerjaan: jumlah per status, servis yang terlambat, dan barang yang
perlu dibeli. Route `GET /dashboard`, semua peran.

## Servis

Data servis dan pelacakan status oleh pelanggan.

| Route | Akses | Keterangan |
|---|---|---|
| `GET /servis`, `GET /servis/{id}` | Semua | Daftar, pencarian langsung, detail |
| `GET /servis/create`, `POST /servis` | Admin | Servis baru |
| `GET /servis/{id}/edit`, `PUT`, `DELETE` | Admin | Ubah dan hapus |
| `GET /cek-servis` | Publik | Pelacakan dengan kode servis, 20 kali per menit |

Aturan:

- Kode servis dibangkitkan server dan tidak memakai `0 O 1 I` supaya mudah dibaca.
- PIN disimpan sebagai hash dan hanya bisa dicocokkan. Pola kunci disimpan terenkripsi
  dan hanya terlihat oleh Admin.
- Kolom PIN atau pola yang dikosongkan saat mengubah data berarti "pertahankan".
- Halaman publik tidak menampilkan alamat, nomor WhatsApp, PIN, maupun pola.
- `ServisObserver` membuang cache lencana, laporan, dan statistik setiap data berubah.

## Stok

Barang, riwayat keluar masuk, dan sparepart yang dipakai servis. Penjelasan lengkap
ada di [stok.md](stok.md).

| Route | Akses | Keterangan |
|---|---|---|
| `GET /stok`, `GET /stok/{id}` | Semua | Daftar, detail, riwayat |
| Tambah, ubah, arsipkan, pulihkan barang | Admin | |
| Catat barang masuk, keluar, opname | Admin | |
| Pakai dan batalkan sparepart pada servis | Admin | Dari halaman detail servis |

## Invoice

| Route | Hasil |
|---|---|
| `GET /servis/{id}/invoice` | Pratinjau di layar |
| `GET /servis/{id}/invoice/cetak` | Struk untuk printer thermal |
| `GET /servis/{id}/invoice/pdf` | Berkas PDF untuk disimpan atau dikirim |

Struk dan PDF memakai isi yang sama: `invoice::partials.struk`.

Ukuran yang harus dijaga:

- Kertas 58mm, tetapi **area cetak printer hanya 48mm dari tepi kiri**. Isi struk
  dikunci pada 1 sampai 47mm.
- Halaman cetak sengaja tidak menulis `@page { size }`. Chrome menggeser atau
  mengecilkan halaman yang ukurannya berbeda dari kertas printer.
- PDF tidak bisa menyesuaikan tinggi sendiri. `InvoicePdfHeight` merender struk
  sekali untuk mengukur ujungnya, lalu dirender ulang dengan tinggi yang pas.
- Semua warna hitam, karena abu-abu keluar pudar di kertas thermal.

## Laporan

Laporan bulanan di layar, cetak, PDF, dan Excel. Khusus Owner. Periode memakai
tanggal data dibuat (`created_at`), dan pendapatan hanya menghitung servis Selesai.

## Statistik

Grafik jumlah servis dan pendapatan per bulan dalam satu tahun. Khusus Owner.
Chart.js dimuat hanya di halaman ini lewat `resources/js/statistik.js`.

## Setting

Tiga teks di bagian bawah nota: ucapan, garansi, dan batas pengambilan. Khusus Admin.

## Profil

Ubah nama, surel, kata sandi, dan hapus akun sendiri. Admin terakhir tidak bisa
menghapus akunnya supaya aplikasi tidak kehilangan pengelola.
