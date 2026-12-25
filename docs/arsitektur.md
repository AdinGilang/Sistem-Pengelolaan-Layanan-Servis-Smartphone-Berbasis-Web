# Arsitektur

## HMVC

Setiap fitur adalah satu folder di `app/Modules` yang membawa seluruh lapisannya.
Folder hanya dibuat bila isinya ada.

```
app/Modules/Stok/
├── StokServiceProvider.php   policy, event, dan view composer modul
├── routes.php                route modul
├── Controllers/              alur HTTP, tanpa query
├── Requests/                 validasi dan otorisasi masukan
├── Policies/                 siapa boleh melakukan apa
├── Services/                 query dan aturan bisnis
├── Models/
├── Exceptions/
├── Migrations/
└── Views/                    dipanggil sebagai stok::nama
    ├── components/           dipanggil sebagai <x-stok::nama>
    └── partials/             potongan yang dipakai modul lain
```

`App\Providers\ModuleServiceProvider` memindai folder itu saat aplikasi mulai, lalu
memuat provider, route, view, migration, dan `config.php` tiap modul. Tidak ada
daftar modul yang perlu diperbarui.

Yang tetap di luar modul:

| Lokasi | Isi | Alasan |
|---|---|---|
| `app/Http/Controllers/Auth` | Masuk, keluar, atur ulang kata sandi | Bawaan Laravel Breeze |
| `app/Http/Middleware` | `RoleMiddleware`, `SecurityHeaders` | Berlaku untuk semua modul |
| `app/Models/User.php` | Akun | Dirujuk kerangka autentikasi Laravel |
| `app/Support` | Cast, ekspresi tanggal, kata sandi acak | Alat bantu lintas modul |
| `resources/views` | Layout dan komponen bersama | Dipakai semua modul |

## Alur request

```
Browser
  → middleware web (sesi, CSRF, SecurityHeaders)
  → middleware route (auth, role, throttle)
  → Form Request      menolak masukan yang salah atau tidak berhak
  → Controller        memanggil service, memilih respons
  → Service           query, transaksi, aturan bisnis
  → Model
  → View              hanya menampilkan data yang sudah siap
```

Contoh saat admin memakai sparepart: `POST /servis/12/sparepart`
→ `PakaiBarangRequest` memeriksa hak ubah servis dan jumlahnya
→ `PemakaianBarangController@store`
→ `StokService::pakaiUntukServis()` mengunci barang, mengurangi saldo, menulis mutasi
→ kembali ke detail servis dengan pesan sisa stok.

## Hubungan antar modul

Modul berhubungan lewat service, event model, atau partial view. Controller satu
modul tidak memanggil controller modul lain.

| Dari | Ke | Cara |
|---|---|---|
| Dashboard | Servis, Stok | Memanggil `ServisService` dan `StokService` |
| Invoice | Servis, Setting, Stok | Membaca servis, teks nota, dan `StokService::rincianBiaya()` |
| Statistik | Laporan | Memakai periode dan daftar tahun dari `LaporanService` |
| Servis | Laporan | `ServisObserver` membuang cache laporan saat data berubah |
| Servis | Stok | `show.blade.php` meng-include `stok::partials.pemakaian` |
| Stok | Servis | Mendengar event `deleting` untuk mengembalikan sparepart |

Servis dan Laporan saling mengenal. Bila keduanya makin besar, observer itu bisa
diganti event yang didengar modul Laporan.

## Hak akses

Diperiksa di tiga tempat: middleware `role` pada route, policy pada controller atau
Form Request, dan `@can` pada view. Policy adalah acuannya; `@can` hanya
menyembunyikan tombol yang memang akan ditolak.

## Menambah modul

1. Buat `app/Modules/NamaModul/` dengan `routes.php`, `Controllers/`, dan `Views/`.
2. Lindungi route dengan `['auth', 'role:admin|owner']` atau sesuai kebutuhan.
3. Bila butuh policy atau event, tambahkan `NamaModulServiceProvider.php` dengan
   namespace `App\Modules\NamaModul`.
4. Bila butuh tabel, taruh migration di `Migrations/` lalu jalankan `php artisan migrate`.
5. Pakai kelas bersama (`panel`, `field`, `input`, `tabel`, `btn`) dari `app.css`.
6. Tulis test di `tests/Feature/NamaModul`.

Bila route di-cache, jalankan `php artisan route:cache` lagi setelah menambah modul.

## Test

```bash
php artisan test                      # semua
php artisan test tests/Feature/Stok   # satu modul
```

Test memakai SQLite di memori, jadi database MySQL tidak tersentuh. Query baru harus
jalan di MySQL dan SQLite; untuk bulan dan tahun pakai `App\Support\Database\DateExpression`.
