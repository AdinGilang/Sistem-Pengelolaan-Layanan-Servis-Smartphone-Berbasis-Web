<?php

use App\Models\User;
use App\Modules\Dashboard\Services\DashboardService;
use App\Modules\Servis\Models\Servis;
use App\Modules\Stok\Models\Barang;

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
});

test('daftar terlambat hanya berisi servis berjalan yang estimasinya sudah lewat, terlama dulu', function () {
    $buat = fn (string $status, ?int $hari) => Servis::factory()->status($status)->create([
        'tanggal'          => today()->subDays(20),
        'estimasi_selesai' => $hari === null ? null : today()->addDays($hari),
    ]);

    $dua = $buat(Servis::STATUS_PROSES, -2);
    $sembilan = $buat(Servis::STATUS_MENUNGGU, -9);
    $buat(Servis::STATUS_SELESAI, -5);
    $buat(Servis::STATUS_PROSES, 0);
    $buat(Servis::STATUS_PROSES, 3);
    $buat(Servis::STATUS_PROSES, null);

    $data = app(DashboardService::class)->data();

    expect($data['terlambat']->pluck('id')->all())->toBe([$sembilan->id, $dua->id])
        ->and($data['jumlahTerlambat'])->toBe(2);

    $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertSeeInOrder(['9 hari', '2 hari']);
});

test('jumlah terlambat tetap utuh walau daftarnya dibatasi lima', function () {
    Servis::factory()->count(7)->status(Servis::STATUS_PROSES)->create(['estimasi_selesai' => today()->subDay()]);

    $data = app(DashboardService::class)->data();

    expect($data['terlambat'])->toHaveCount(5)->and($data['jumlahTerlambat'])->toBe(7);
});

test('dashboard menampilkan barang yang perlu dibeli dan bukan yang stoknya aman', function (string $peran) {
    foreach (['LCD Habis' => 0, 'Baterai Menipis' => 2, 'Kabel Aman' => 50] as $nama => $stok) {
        $barang = Barang::factory()->create(['nama' => $nama, 'stok_minimum' => 2]);
        $barang->forceFill(['stok' => $stok])->save();
    }

    $this->actingAs(User::factory()->create(['role' => $peran]))->get('/dashboard')
        ->assertOk()
        ->assertSeeInOrder(['LCD Habis', 'Baterai Menipis'])
        ->assertDontSee('Kabel Aman');
})->with([User::ROLE_ADMIN, User::ROLE_OWNER]);
