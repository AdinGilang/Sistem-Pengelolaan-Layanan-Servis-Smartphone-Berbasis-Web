<?php

use App\Models\User;
use App\Modules\Servis\Models\Servis;
use App\Modules\Stok\Models\Barang;
use App\Modules\Stok\Models\MutasiStok;
use App\Modules\Stok\Models\PemakaianBarang;
use App\Modules\Stok\Services\StokService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->owner = User::factory()->owner()->create();
    $this->stok  = app(StokService::class);
});

function dataBarang(array $ubah = []): array
{
    return array_merge([
        'kode'         => '',
        'nama'         => 'LCD Redmi Note 12',
        'kategori'     => 'LCD & Layar',
        'satuan'       => 'pcs',
        'harga_beli'   => 200000,
        'harga_jual'   => 300000,
        'stok_minimum' => 2,
    ], $ubah);
}

it('menambah barang dengan kode otomatis dan mencatat stok awal', function () {
    $this->actingAs($this->admin)->post('/stok', dataBarang(['stok_awal' => 5]))->assertRedirect();

    $barang = Barang::sole();

    expect($barang->kode)->toBe('BRG-0001')
        ->and($barang->stok)->toBe(5)
        ->and($barang->mutasi()->sole())
        ->jenis->toBe('masuk')
        ->stok_sebelum->toBe(0)
        ->stok_sesudah->toBe(5)
        ->user_id->toBe($this->admin->id);
});

it('menolak kode yang masih dipakai barang di arsip', function () {
    Barang::factory()->stok(0)->create(['kode' => 'LCD-01'])->delete();

    $this->actingAs($this->admin)
        ->post('/stok', dataBarang(['kode' => 'lcd-01']))
        ->assertSessionHasErrors('kode');
});

it('mempertahankan kode lama bila kolomnya dikosongkan saat mengubah', function () {
    $barang = Barang::factory()->create(['kode' => 'LCD-01']);

    $this->actingAs($this->admin)->put("/stok/{$barang->id}", dataBarang(['nama' => 'Nama baru']))->assertSessionHasNoErrors();

    expect($barang->refresh())->kode->toBe('LCD-01')->nama->toBe('Nama baru');
});

it('tidak menerima perubahan saldo lewat formulir ubah barang', function () {
    $barang = Barang::factory()->stok(3)->create();

    $this->actingAs($this->admin)->put("/stok/{$barang->id}", dataBarang(['stok' => 999, 'stok_awal' => 999]));

    expect($barang->refresh()->stok)->toBe(3);
});

it('barang masuk menambah saldo dan memperbarui harga beli', function () {
    $barang = Barang::factory()->stok(3)->create(['harga_beli' => 100000]);

    $this->actingAs($this->admin)
        ->post("/stok/{$barang->id}/mutasi", ['jenis' => 'masuk', 'jumlah' => 4, 'harga_beli' => 120000])
        ->assertSessionHasNoErrors();

    expect($barang->refresh())->stok->toBe(7)->harga_beli->toBe(120000);
});

it('barang keluar wajib beralasan dan tidak boleh melebihi saldo', function () {
    $barang = Barang::factory()->stok(3)->create();
    $url    = "/stok/{$barang->id}/mutasi";

    $this->actingAs($this->admin)->post($url, ['jenis' => 'keluar', 'jumlah' => 1])->assertSessionHasErrors('keterangan');
    $this->post($url, ['jenis' => 'keluar', 'jumlah' => 4, 'keterangan' => 'rusak'])->assertSessionHasErrors('jumlah');

    expect($barang->refresh()->stok)->toBe(3)->and(MutasiStok::count())->toBe(0);

    $this->post($url, ['jenis' => 'keluar', 'jumlah' => 3, 'keterangan' => 'rusak'])->assertSessionHasNoErrors();

    expect($barang->refresh()->stok)->toBe(0);
});

it('stok opname menyamakan saldo dengan hitungan fisik, termasuk nol', function () {
    $barang = Barang::factory()->stok(8)->create();
    $url    = "/stok/{$barang->id}/mutasi";

    $this->actingAs($this->admin)->post($url, ['jenis' => 'opname', 'jumlah' => 8, 'keterangan' => 'cek rak']);
    expect(MutasiStok::count())->toBe(0);

    $this->post($url, ['jenis' => 'opname', 'jumlah' => 0, 'keterangan' => 'cek rak'])->assertSessionHasNoErrors();

    expect($barang->refresh()->stok)->toBe(0)->and(MutasiStok::sole()->jumlah)->toBe(-8);
});

it('jenis mutasi internal tidak bisa dikirim lewat formulir', function () {
    $barang = Barang::factory()->create();

    $this->actingAs($this->admin)
        ->post("/stok/{$barang->id}/mutasi", ['jenis' => 'servis', 'jumlah' => 1, 'keterangan' => 'x'])
        ->assertSessionHasErrors('jenis');
});

it('memakai sparepart pada servis mengurangi stok dan membatalkannya mengembalikan', function () {
    $servis = Servis::factory()->status('Proses')->create(['biaya' => 450000]);
    $barang = Barang::factory()->stok(2)->create(['harga_beli' => 200000, 'harga_jual' => 300000]);

    $this->actingAs($this->admin)
        ->post("/servis/{$servis->id}/sparepart", ['barang_id' => $barang->id, 'jumlah' => 1])
        ->assertSessionHasNoErrors();

    expect($barang->refresh()->stok)->toBe(1)
        ->and($this->stok->rincianBiaya($servis))
        ->sparepart->toBe(300000)
        ->jasa->toBe(150000)
        ->kurang->toBeFalse();

    $pemakaian = PemakaianBarang::sole();
    $this->delete("/servis/{$servis->id}/sparepart/{$pemakaian->id}")->assertRedirect();

    expect($barang->refresh()->stok)->toBe(2)->and(PemakaianBarang::count())->toBe(0);

    // Permintaan kedua dari klik ganda memegang data yang sudah tidak ada.
    $this->stok->batalkanPemakaian($pemakaian);
    expect($barang->refresh()->stok)->toBe(2);
});

it('pemakaian melebihi saldo ditolak tanpa meninggalkan catatan', function () {
    $servis = Servis::factory()->create();
    $barang = Barang::factory()->stok(1)->create();

    expect(fn () => $this->stok->pakaiUntukServis($servis, $barang, 2))->toThrow(ValidationException::class);
    expect(PemakaianBarang::count())->toBe(0)->and(MutasiStok::count())->toBe(0);
});

it('harga di servis lama tidak ikut berubah saat harga barang diperbarui', function () {
    $servis = Servis::factory()->create();
    $barang = Barang::factory()->create(['harga_jual' => 300000]);

    $this->stok->pakaiUntukServis($servis, $barang, 1);
    $barang->update(['harga_jual' => 500000, 'nama' => 'Nama lain']);

    expect($this->stok->rincianBiaya($servis)['sparepart'])->toBe(300000);
});

it('pemakaian servis lain tidak bisa dibatalkan lewat url servis ini', function () {
    [$satu, $dua] = Servis::factory()->count(2)->create();
    $pemakaian = $this->stok->pakaiUntukServis($satu, Barang::factory()->create(), 1);

    $this->actingAs($this->admin)->delete("/servis/{$dua->id}/sparepart/{$pemakaian->id}")->assertNotFound();
});

it('menghapus servis mengembalikan sparepart kecuali servisnya sudah selesai', function (string $status, int $harapan) {
    $servis = Servis::factory()->status($status)->create();
    $barang = Barang::factory()->stok(5)->create();
    $this->stok->pakaiUntukServis($servis, $barang, 2);

    $this->actingAs($this->admin)->delete("/servis/{$servis->id}")->assertRedirect();

    expect($barang->refresh()->stok)->toBe($harapan);
})->with([['Proses', 5], ['Menunggu', 5], ['Selesai', 3]]);

it('barang yang masih ada stoknya tidak bisa diarsipkan', function () {
    $ada   = Barang::factory()->stok(1)->create();
    $habis = Barang::factory()->stok(0)->create();

    $this->actingAs($this->admin)->delete("/stok/{$ada->id}")->assertSessionHas('error');
    $this->delete("/stok/{$habis->id}")->assertSessionHas('success');

    expect($ada->refresh()->trashed())->toBeFalse()->and($habis->refresh()->trashed())->toBeTrue();

    $this->post("/stok/{$habis->id}/pulihkan")->assertRedirect("/stok/{$habis->id}");
    expect($habis->refresh()->trashed())->toBeFalse();
});

it('owner bisa melihat stok tetapi tidak bisa mengubahnya', function () {
    $barang = Barang::factory()->create();
    $servis = Servis::factory()->create();

    $this->actingAs($this->owner);
    $this->get('/stok')->assertOk()->assertSee($barang->nama);
    $this->get("/stok/{$barang->id}")->assertOk();
    $this->get("/servis/{$servis->id}")->assertOk();

    $this->get('/stok/tambah')->assertForbidden();
    $this->post('/stok', dataBarang())->assertForbidden();
    $this->put("/stok/{$barang->id}", dataBarang())->assertForbidden();
    $this->delete("/stok/{$barang->id}")->assertForbidden();
    $this->post("/stok/{$barang->id}/mutasi", ['jenis' => 'masuk', 'jumlah' => 1])->assertForbidden();
    $this->post("/servis/{$servis->id}/sparepart", ['barang_id' => $barang->id, 'jumlah' => 1])->assertForbidden();
});

it('tamu diarahkan ke halaman masuk', function () {
    $this->get('/stok')->assertRedirect('/login');
});

it('filter kondisi dan pencarian menyaring daftar', function () {
    Barang::factory()->stok(0)->create(['nama' => 'Baterai habis']);
    Barang::factory()->stok(2, 2)->create(['nama' => 'Baterai menipis']);
    Barang::factory()->stok(9)->create(['nama' => 'LCD 100% ori']);

    expect($this->stok->paginate(['kondisi' => 'habis'])->pluck('nama')->all())->toBe(['Baterai habis'])
        ->and($this->stok->paginate(['kondisi' => 'menipis'])->pluck('nama')->all())->toBe(['Baterai menipis'])
        ->and($this->stok->paginate(['kondisi' => 'aman'])->pluck('nama')->all())->toBe(['LCD 100% ori'])
        ->and($this->stok->paginate(['search' => '%'])->pluck('nama')->all())->toBe(['LCD 100% ori'])
        ->and($this->stok->paginate(['search' => 'baterai'])->total())->toBe(2);
});

it('ringkasan dan lencana mengikuti perubahan saldo', function () {
    $barang = Barang::factory()->stok(3, 2)->create(['harga_beli' => 10000]);

    expect($this->stok->jumlahPerluDibeli())->toBe(0);

    $this->stok->keluar($barang, 2, 'rusak');

    expect($this->stok->jumlahPerluDibeli())->toBe(1)
        ->and($this->stok->ringkasan())->toBe(['jenis' => 1, 'menipis' => 1, 'habis' => 0, 'nilai' => 10000]);
});
