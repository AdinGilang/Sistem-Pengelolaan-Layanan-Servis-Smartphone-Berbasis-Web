<?php

use App\Models\User;
use App\Modules\Laporan\Exports\LaporanExport;
use App\Modules\Laporan\Services\LaporanService;
use App\Modules\Servis\Models\Servis;
use App\Modules\Setting\Models\Setting;
use App\Modules\Statistik\Services\StatistikService;
use Maatwebsite\Excel\Excel as FormatExcel;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->owner = User::factory()->owner()->create();
});

/** Tulis laporan bulan ini ke xlsx sungguhan lalu baca kembali isinya. */
function bacaEksporLaporan(): Worksheet
{
    $export = new LaporanExport(app(LaporanService::class), (int) now()->month, (int) now()->year);
    $berkas = tempnam(sys_get_temp_dir(), 'laporan');

    file_put_contents($berkas, Excel::raw($export, FormatExcel::XLSX));
    $lembar = IOFactory::createReader('Xlsx')->load($berkas)->getActiveSheet();
    unlink($berkas);

    return $lembar;
}

function jumlahHalamanPdf(string $isiPdf): int
{
    return preg_match_all('/\/Type\s*\/Page\b(?!s)/', $isiPdf);
}

test('nama pelanggan berawalan sama dengan diekspor sebagai teks, bukan rumus', function (string $nama) {
    Servis::factory()->create(['pelanggan' => $nama]);

    $sel = bacaEksporLaporan()->getCell('D2');

    expect($sel->getDataType())->toBe(DataType::TYPE_STRING)
        ->and($sel->getValue())->toBe($nama);
})->with([
    'rumus tautan' => '=HYPERLINK("http://contoh.test","klik")',
    'rumus cacat'  => '=SUM(',
    'awalan plus'  => '+1+1',
    'awalan at'    => '@SUM(1)',
    'nol di depan' => '0812',
]);

test('biaya yang belum ditentukan kosong di Excel sedangkan nol tetap nol', function () {
    Servis::factory()->create(['biaya' => null, 'created_at' => now()]);
    Servis::factory()->create(['biaya' => 0, 'created_at' => now()->subSecond()]);

    $lembar = bacaEksporLaporan();

    expect($lembar->getCell('I2')->getValue())->toBeNull()
        ->and((int) $lembar->getCell('I3')->getValue())->toBe(0)
        ->and($lembar->getCell('I3')->getValue())->not->toBeNull();
});

test('cache laporan tidak menyimpan kontak maupun kredensial pelanggan', function () {
    Servis::factory()->denganPin()->create();

    $baris = app(LaporanService::class)->ringkasan((int) now()->month, (int) now()->year)['data']->first();

    expect($baris->getAttributes())
        ->not->toHaveKeys(['kata_sandi', 'pola_kunci', 'alamat', 'no_wa']);
});

test('pendapatan laporan sama dengan statistik untuk bulan yang sama', function () {
    Servis::factory()->selesai()->create(['biaya' => 150_000]);
    Servis::factory()->status(Servis::STATUS_PROSES)->create(['biaya' => 900_000]);

    $laporan   = app(LaporanService::class)->ringkasan((int) now()->month, (int) now()->year);
    $statistik = app(StatistikService::class)->untukTahun((int) now()->year);

    expect($laporan['totalPendapatan'])->toBe(150_000)
        ->and($statistik['dataPendapatan'][now()->month - 1])->toBe(150_000);
});

test('rata-rata tahun berjalan dibagi bulan yang sudah dilalui', function () {
    $this->travelTo(now()->setDate(2026, 3, 15));

    Servis::factory()->count(6)->create();
    Servis::factory()->count(6)->create(['created_at' => now()->setDate(2025, 5, 1)]);

    $statistik = app(StatistikService::class);

    expect($statistik->untukTahun(2026)['rataPerBulan'])->toEqual(2.0)
        ->and($statistik->untukTahun(2025)['rataPerBulan'])->toEqual(0.5);
});

test('tahun yang dibuka selalu terpilih di dropdown walau di luar daftar', function (string $url) {
    $this->actingAs($this->owner)->get($url)
        ->assertOk()
        ->assertViewHas('listTahun', fn (array $daftar): bool => $daftar[0] === 2010)
        ->assertSee('<option value="2010" selected>', false);
})->with(['/laporan?bulan=1&tahun=2010', '/statistik?tahun=2010']);

test('invoice dengan biaya kosong tidak menagih nol rupiah', function (string $halaman) {
    $belum  = Servis::factory()->create(['biaya' => null]);
    $gratis = Servis::factory()->create(['biaya' => 0]);

    $this->actingAs($this->admin)->get("/servis/{$belum->id}/{$halaman}")
        ->assertSee('Belum ditentukan')
        ->assertDontSee('Rp 0');

    $this->actingAs($this->admin)->get("/servis/{$gratis->id}/{$halaman}")
        ->assertSee('Rp 0');
})->with(['invoice', 'invoice/cetak']);

test('PDF invoice selalu satu halaman untuk isian sepanjang batas validasi', function () {
    Setting::set('garansi_servis', mb_substr(str_repeat('GARANSI SERVIS TOKO ', 13), 0, 255));

    $panjang = static fn (string $kata, int $batas): string => trim(mb_substr(str_repeat($kata . ' ', $batas), 0, $batas));

    $servis = Servis::factory()->create([
        'pelanggan' => $panjang('BUDI SANTOSO', 255),
        'merk_hp'   => $panjang('SAMSUNG', 100),
        'tipe_hp'   => $panjang('GALAXY', 100),
        'teknisi'   => $panjang('WAWAN', 100),
        'alamat'    => null, 'no_wa' => null, 'kelengkapan' => null,
        'kerusakan' => 'Mati total',
    ]);

    $isi = $this->actingAs($this->admin)->get("/servis/{$servis->id}/invoice/pdf")->assertOk()->getContent();

    expect(jumlahHalamanPdf($isi))->toBe(1);
});

test('ekspor PDF laporan berjalan tanpa data', function () {
    $this->actingAs($this->owner)->get('/laporan/pdf?bulan=1&tahun=2010')
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('teks nota setelah tanda kurang dari tidak ikut terbuang', function () {
    $this->actingAs($this->admin)->put('/setting', [
        'footer_thanks'     => '<b>Terima kasih</b><script>x</script>',
        'garansi_servis'    => 'Garansi <30 hari setelah pengambilan',
        'batas_pengambilan' => 'Maksimal 3 bulan',
    ])->assertSessionHasNoErrors();

    expect(Setting::get('garansi_servis'))->toBe('Garansi <30 hari setelah pengambilan')
        ->and(Setting::get('footer_thanks'))->toBe('Terima kasihx');
});

test('nilai pengaturan yang bukan teks atau kosong ditolak validasi', function () {
    $this->actingAs($this->admin)->put('/setting', [
        'footer_thanks'     => ['bukan', 'teks'],
        'garansi_servis'    => '',
        'batas_pengambilan' => 'Maksimal 3 bulan',
    ])->assertSessionHasErrors(['footer_thanks', 'garansi_servis']);
});

test('statistik menyebut bulan puncak dan tidak menggambar bulan yang belum tiba', function () {
    $this->travelTo('2026-04-15');
    Servis::factory()->count(2)->create(['created_at' => '2026-02-10', 'status' => Servis::STATUS_MENUNGGU]);
    Servis::factory()->create(['created_at' => '2026-03-10', 'status' => Servis::STATUS_SELESAI, 'biaya' => 150_000]);

    $data = app(StatistikService::class)->untukTahun(2026);

    expect($data['puncakServis'])->toBe(['bulan' => 'Februari', 'nilai' => 2])
        ->and($data['puncakPendapatan'])->toBe(['bulan' => 'Maret', 'nilai' => 150_000])
        ->and($data['bulanTerakhir'])->toBe(4);
});

test('statistik tahun tanpa data menampilkan penjelasan, bukan grafik kosong', function () {
    $this->actingAs($this->owner)->get('/statistik?tahun=2010')
        ->assertOk()
        ->assertSee('Belum ada servis pada tahun 2010')
        ->assertDontSee('<canvas', false);
});
