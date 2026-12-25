<?php

use App\Models\User;
use App\Modules\Servis\Models\Servis;
use App\Modules\Stok\Models\Barang;
use App\Modules\Stok\Services\StokService;

/*
| Struk dicetak di printer thermal 58mm yang area cetaknya hanya 48mm dari
| tepi kiri. Test di sini memeriksa PDF yang benar-benar dihasilkan.
*/

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->actingAs($this->admin);
});

function unduhStruk(Servis $servis): string
{
    return test()->get("/servis/{$servis->id}/invoice/pdf")->assertOk()->getContent();
}

/** @return array{lebar: float, tinggi: float, halaman: int} */
function kertasStruk(string $pdf): array
{
    preg_match_all('/\/MediaBox\s*\[\s*[\d.]+\s+[\d.]+\s+([\d.]+)\s+([\d.]+)\s*\]/', $pdf, $cocok);

    return [
        'lebar'   => (float) end($cocok[1]),
        'tinggi'  => (float) end($cocok[2]),
        'halaman' => preg_match_all('/\/Type\s*\/Page\b(?!s)/', $pdf),
    ];
}

/**
 * Titik terbawah garis dan teks pada PDF, serta ujung kanan garis, dalam poin.
 *
 * @return array{bawah: float, kanan: float}
 */
function jangkauanStruk(string $pdf): array
{
    $isi = '';
    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $aliran);
    foreach ($aliran[1] as $data) {
        $teks = @gzuncompress($data);
        $isi .= ($teks !== false && str_contains($teks, ' Td')) ? $teks : '';
    }

    preg_match_all('/([\d.]+) ([\d.]+) Td/', $isi, $teks);
    preg_match_all('/([\d.]+) [\d.]+ l\b/', $isi, $garis);

    return ['bawah' => (float) min($teks[2]), 'kanan' => (float) max($garis[1])];
}

test('struk PDF satu halaman, selebar 58mm, dan tingginya pas dengan isi', function (array $isian) {
    $pdf       = unduhStruk(Servis::factory()->create($isian));
    $kertas    = kertasStruk($pdf);
    $jangkauan = jangkauanStruk($pdf);

    expect($kertas['halaman'])->toBe(1)
        ->and($kertas['lebar'])->toBe(164.41)
        // Baris terakhir masih di atas tepi bawah, tanpa sisa kertas panjang.
        ->and($jangkauan['bawah'])->toBeGreaterThan(8.0)->toBeLessThan(30.0);
})->with([
    'ringkas' => [['alamat' => null, 'no_wa' => null, 'kelengkapan' => null, 'teknisi' => null, 'kerusakan' => 'Mati total']],
    'panjang' => [['alamat' => str_repeat('Jalan Raya Kebon Jeruk ', 8), 'kerusakan' => str_repeat('LCD pecah parah. ', 30)]],
    'batas validasi' => [['pelanggan' => str_repeat('W', 255), 'kerusakan' => str_repeat('MATI TOTAL ', 181)]],
]);

test('garis struk PDF berhenti di dalam area cetak 48mm', function () {
    $pdf = unduhStruk(Servis::factory()->create(['biaya' => 999999999]));

    // 48mm = 136,06pt
    expect(jangkauanStruk($pdf)['kanan'])->toBeLessThanOrEqual(136.06);
});

test('halaman cetak tidak memaksa ukuran kertas sendiri', function () {
    // Chrome menggeser atau mengecilkan struk bila ukuran halamannya berbeda
    // dari kertas printer.
    $html = $this->get('/servis/' . Servis::factory()->create()->id . '/invoice/cetak')->assertOk()->getContent();

    expect($html)->toContain('@page { margin: 0; }')
        ->not->toMatch('/@page\s*\{[^}]*size\s*:/');
});

test('invoice memecah biaya menjadi sparepart dan jasa', function (string $halaman) {
    $servis = Servis::factory()->create(['biaya' => 450000]);
    $barang = app(StokService::class)->buat(Barang::factory()->raw([
        'nama' => 'LCD Redmi Note 12', 'harga_jual' => 175000,
    ]), 5);
    app(StokService::class)->pakaiUntukServis($servis, $barang, 2);

    $this->get("/servis/{$servis->id}/{$halaman}")
        ->assertOk()
        ->assertSeeInOrder(['LCD Redmi Note 12', '2 x 175.000', 'Rp 350.000', 'Rp 100.000', 'Rp 450.000']);
})->with(['invoice', 'invoice/cetak']);

test('invoice tidak memecah biaya bila sparepart lebih mahal daripada total', function () {
    $servis = Servis::factory()->create(['biaya' => 50000]);
    $barang = app(StokService::class)->buat(Barang::factory()->raw([
        'nama' => 'LCD Redmi Note 12', 'harga_jual' => 175000,
    ]), 5);
    app(StokService::class)->pakaiUntukServis($servis, $barang, 1);

    $this->get("/servis/{$servis->id}/invoice/cetak")
        ->assertDontSee('LCD Redmi Note 12')
        ->assertSee('Rp 50.000');
});
