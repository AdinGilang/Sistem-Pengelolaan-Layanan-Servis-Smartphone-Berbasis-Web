<?php

use App\Models\User;
use App\Modules\Servis\Models\Servis;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Regresi bug fungsional modul Servis
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

/**
 * @param  array<string, mixed>  $ganti
 * @return array<string, mixed>
 */
function isianServis(array $ganti = []): array
{
    return array_merge([
        'tanggal'   => now()->toDateString(),
        'pelanggan' => 'Pelanggan Uji',
        'kerusakan' => 'LCD pecah',
        'status'    => Servis::STATUS_MENUNGGU,
    ], $ganti);
}

test('pencarian menemukan servis lewat merk dan tipe HP', function (string $kata) {
    $dicari = Servis::factory()->create(['pelanggan' => 'Budi', 'merk_hp' => 'Samsung', 'tipe_hp' => 'Galaxy A54']);
    Servis::factory()->create(['pelanggan' => 'Siti', 'merk_hp' => 'Oppo', 'tipe_hp' => 'Reno 8']);

    expect(Servis::query()->search($kata)->pluck('id')->all())->toBe([$dicari->id]);
})->with(['Samsung', 'A54', 'Samsung Galaxy A54', 'Budi Samsung']);

test('pencarian tetap digabung dengan filter status', function () {
    Servis::factory()->create(['merk_hp' => 'Samsung', 'status' => Servis::STATUS_SELESAI]);
    $proses = Servis::factory()->create(['merk_hp' => 'Samsung', 'status' => Servis::STATUS_PROSES]);

    expect(Servis::query()->search('Samsung')->status(Servis::STATUS_PROSES)->pluck('id')->all())
        ->toBe([$proses->id]);
});

test('keterlambatan ditulis sebagai jumlah hari positif', function () {
    $servis = Servis::factory()->status(Servis::STATUS_PROSES)->create([
        'tanggal'          => now()->subDays(10),
        'estimasi_selesai' => now()->subDays(3),
    ]);

    $this->actingAs($this->admin)->get("/servis/{$servis->id}")
        ->assertOk()->assertSee('Terlambat 3 hari');

    $this->actingAs($this->admin)->get("/servis/{$servis->id}/edit")
        ->assertOk()->assertSee('terlewat 3 hari');
});

test('progres waktu tidak negatif bila tanggal masuk masih di depan', function () {
    $servis = Servis::factory()->status(Servis::STATUS_MENUNGGU)->create([
        'tanggal'          => now()->addDays(2),
        'estimasi_selesai' => now()->addDays(4),
    ]);

    $this->actingAs($this->admin)->get("/servis/{$servis->id}")
        ->assertOk()->assertSee('<span>0%</span>', false);
});

test('teknisi yang sudah tidak terdaftar tetap terpilih di formulir ubah', function () {
    $servis = Servis::factory()->create(['teknisi' => 'Teknisi Lama']);

    $this->actingAs($this->admin)->get("/servis/{$servis->id}/edit")
        ->assertOk()
        ->assertSeeInOrder(['value="Teknisi Lama"', 'selected'], false);
});

test('kelengkapan yang dilepas semua tidak tercentang lagi setelah validasi gagal', function () {
    $servis = Servis::factory()->create(['kelengkapan' => ['Baterai']]);
    $url = "/servis/{$servis->id}/edit";

    $html = $this->actingAs($this->admin)->from($url)->followingRedirects()
        ->put("/servis/{$servis->id}", isianServis(['kerusakan' => '']))
        ->assertOk()->getContent();

    expect($html)->not->toMatch('/value="Baterai"[^>]*checked/');
});

test('pola kunci lama yang formatnya tidak standar tidak menghalangi penyimpanan', function () {
    $servis = Servis::factory()->create();
    DB::table('servis')->where('id', $servis->id)->update(['pola_kunci' => 'huruf L']);

    $this->actingAs($this->admin)
        ->put("/servis/{$servis->id}", isianServis(['pola_kunci' => 'huruf L', 'status' => Servis::STATUS_PROSES]))
        ->assertSessionHasNoErrors();

    expect($servis->refresh()->pola_kunci)->toBe('huruf L')
        ->and($servis->status)->toBe(Servis::STATUS_PROSES);
});

test('pola kunci baru dengan format salah tetap ditolak', function () {
    $servis = Servis::factory()->create(['pola_kunci' => '1-2-3-6']);

    $this->actingAs($this->admin)
        ->put("/servis/{$servis->id}", isianServis(['pola_kunci' => 'huruf L']))
        ->assertSessionHasErrors('pola_kunci');
});

test('pola kunci dapat dihapus dengan mengosongkannya', function () {
    $servis = Servis::factory()->create(['pola_kunci' => '1-2-3-6']);

    $this->actingAs($this->admin)
        ->put("/servis/{$servis->id}", isianServis(['pola_kunci' => '']))
        ->assertSessionHasNoErrors();

    expect($servis->refresh()->pola_kunci)->toBeNull();
});

test('pesan galat setiap kolom ditampilkan di formulir', function (string $halaman) {
    $servis = Servis::factory()->create();
    $edit = $halaman === 'edit';
    $url = $edit ? "/servis/{$servis->id}/edit" : '/servis/create';
    $data = isianServis(['no_wa' => 'bukan nomor', 'pola_kunci' => 'x', 'status' => 'Ngawur']);

    $this->actingAs($this->admin)->from($url)->followingRedirects()
        ->{$edit ? 'put' : 'post'}($edit ? "/servis/{$servis->id}" : '/servis', $data)
        ->assertSee('Format nomor WhatsApp tidak valid')
        ->assertSee('Pola kunci harus berupa urutan angka')
        ->assertSee('Status hanya boleh');
})->with(['create', 'edit']);

test('kolom teks yang dikirim sebagai array ditolak validasi, bukan galat 500', function () {
    $this->actingAs($this->admin)
        ->post('/servis', isianServis(['pelanggan' => ['a']]))
        ->assertSessionHasErrors('pelanggan');
});

test('kode servis yang diketik huruf kecil tetap ditemukan', function () {
    $servis = Servis::factory()->create();

    $this->get('/cek-servis?kode=' . strtolower($servis->kode_unik))
        ->assertOk()->assertSee($servis->pelanggan);
});

test('kode servis tidak memuat karakter yang mudah tertukar', function () {
    foreach (range(1, 50) as $i) {
        expect(Servis::generateKodeUnik())->toMatch('/^SRV-\d{4}-[2-9A-HJ-NP-Z]{8}$/');
    }
});

test('lencana jumlah servis langsung mengikuti data baru', function () {
    // Kunjungan pertama mengisi cache dengan angka nol.
    $this->actingAs($this->admin)->get('/servis')->assertOk();
    expect(Cache::get('layout.jumlah_servis'))->toBe(0);

    $this->actingAs($this->admin)->post('/servis', isianServis());

    $this->actingAs($this->admin)->get('/servis')->assertOk();
    expect(Cache::get('layout.jumlah_servis'))->toBe(1);
});
