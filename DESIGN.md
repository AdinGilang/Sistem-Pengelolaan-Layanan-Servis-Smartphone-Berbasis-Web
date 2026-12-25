# Arah desain Phone Repair

Dokumen ini acuan tampilan seluruh aplikasi. Nilainya diterapkan lewat token di
`resources/css/app.css` dan `tailwind.config.js`; halaman tidak menulis ukuran
huruf, radius, atau durasi sendiri.

## Pembacaan desain

Panel kerja toko servis HP untuk admin konter dan pemilik, ditambah halaman
publik untuk pelanggan yang mengecek status. Gayanya seperti label rak dan nota:
teks jelas, garis tipis, angka mudah dibandingkan.

Dial: ENERGY 1 / RHYTHM 2 / MOTION 1 di panel, MOTION 2 di halaman publik.

## Keputusan

| Hal | Nilai | Alasan |
|---|---|---|
| Huruf | IBM Plex Sans, satu keluarga untuk semua teks | Bentuk 1/l/I berbeda jelas untuk kode servis dan kode barang, dan angka nolnya polos sehingga deretan harga tetap tenang dibaca |
| Pemuatan huruf | Dibundel sendiri lewat Vite | Tidak menunggu server pihak ketiga |
| Ukuran huruf | 13, 14, 16, 18, 22, 28 px | Paling kecil 13 px supaya nyaman dibaca berjam-jam. Judul utama halaman publik boleh sampai 38 px |
| Tebal huruf | 400, 600, 700 | Tiga tingkat sudah cukup untuk hierarki |
| Warna inti | Navy `#1a2035`, biru `#3b5bdb`, netral | Warna merek yang sudah dipakai |
| Warna status | Kuning tua, ungu, hijau, merah | Hanya untuk arti: menunggu, proses, selesai, bahaya |
| Radius | 8 px kontrol, 12 px kartu, bulat penuh hanya lencana dan avatar | Bentuk membedakan fungsi |
| Garis | 1 px `--line` untuk wadah, `--line-input` untuk kolom isian | Kolom isian butuh kontras 3:1 agar terlihat bisa diisi |
| Bayangan | Hanya elemen yang benar-benar melayang | Kartu cukup dengan garis |
| Gerak | 160 ms untuk kontrol, 260 ms untuk panel, kurva `--ease` | Hanya `opacity`, `transform`, dan warna, sehingga tetap halus di HP lama |
| Ciri khas | Label `.kode` untuk SRV-... dan BRG-... | Meniru label yang ditempel pada unit dan rak |

## Aturan pakai

- Tidak ada garis warna di sisi kiri kartu atau judul bagian.
- Tidak ada animasi berulang tanpa henti, kecuali indikator memuat.
- Tidak ada kartu di dalam kartu.
- Tanda pisah panjang tidak dipakai di teks antarmuka. Nilai kosong ditulis `-`.
- Target sentuh minimal 44 px di layar sentuh.
- `prefers-reduced-motion` mematikan seluruh gerak.
