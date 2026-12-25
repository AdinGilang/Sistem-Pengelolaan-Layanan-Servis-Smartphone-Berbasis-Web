<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Penanganan galat saat APP_DEBUG mati
|--------------------------------------------------------------------------
*/

test('galat validasi tetap kembali ke formulir saat mode debug mati', function () {
    config(['app.debug' => false]);

    $this->from('/login')
        ->post('/login', ['email' => '', 'password' => ''])
        ->assertRedirect('/login')
        ->assertSessionHasErrors(['email', 'password']);
});

test('tamu tetap diarahkan ke halaman masuk saat mode debug mati', function () {
    config(['app.debug' => false]);

    $this->get('/dashboard')->assertRedirect('/login');
});

test('galat tak terduga tetap ditampilkan sebagai halaman 500 netral', function () {
    config(['app.debug' => false]);
    Route::middleware('web')->get('/_uji-galat', fn () => throw new RuntimeException('rahasia-internal'));

    $this->get('/_uji-galat')->assertStatus(500)->assertDontSee('rahasia-internal');
});

/*
|--------------------------------------------------------------------------
| Bahasa
|--------------------------------------------------------------------------
*/

test('pesan galat tampil sebagai kalimat Indonesia, bukan kunci mentah', function () {
    $this->post('/login', ['email' => '', 'password' => ''])->assertSessionHasErrors([
        'email'    => 'Alamat surel wajib diisi.',
        'password' => 'Kata sandi wajib diisi.',
    ]);

    $this->post('/login', ['email' => 'tidak@ada.test', 'password' => 'salah'])
        ->assertSessionHasErrors(['email' => 'Alamat surel atau kata sandi salah.']);
});

test('terjemahan Indonesia mencakup seluruh kunci bawaan Laravel', function (string $berkas) {
    $bawaan = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$berkas}.php");
    $kita   = require lang_path("id/{$berkas}.php");

    unset($bawaan['custom'], $bawaan['attributes']);

    expect(array_diff(array_keys(Arr::dot($bawaan)), array_keys(Arr::dot($kita))))->toBe([]);
})->with(['auth', 'pagination', 'passwords', 'validation']);

/*
|--------------------------------------------------------------------------
| Seeder dan pembuatan akun
|--------------------------------------------------------------------------
*/

test('seeder tidak pernah membuat akun berkata sandi atau bersurel kosong', function () {
    config(['auth.seed' => [
        'admin' => ['email' => '', 'password' => ''],
        'owner' => ['email' => '', 'password' => ''],
    ]]);

    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe(2)
        ->and(User::where('role', User::ROLE_ADMIN)->value('email'))->toBe('admin@phonerepair.test')
        ->and(User::where('role', User::ROLE_OWNER)->value('email'))->toBe('owner@phonerepair.test');

    User::all()->each(fn (User $user) => expect(Hash::check('', $user->password))->toBeFalse());
});

test('seeder memakai kata sandi dari konfigurasi bila diisi', function () {
    config(['auth.seed.admin' => ['email' => 'Kepala@Toko.test', 'password' => passwordValid()]]);

    $this->seed(DatabaseSeeder::class);

    $admin = User::where('email', 'kepala@toko.test')->firstOrFail();

    expect(Hash::check(passwordValid(), $admin->password))->toBeTrue();
});

test('kata sandi acak selalu memenuhi kebijakan aplikasi', function () {
    foreach (range(1, 500) as $_) {
        expect(App\Support\Security\KataSandiAcak::buat())
            ->toMatch('/[a-z]/')->toMatch('/[A-Z]/')->toMatch('/[0-9]/')->toMatch('/[^A-Za-z0-9]/');
    }
});

test('perintah pembuatan akun menyeragamkan surel menjadi huruf kecil', function () {
    $this->artisan('user:create', [
        '--name' => 'Budi', '--email' => 'Budi@Toko.test', '--role' => 'admin', '--no-interaction' => true,
    ])->assertSuccessful();

    expect(User::sole()->email)->toBe('budi@toko.test');
});

/*
|--------------------------------------------------------------------------
| Akun dan sesi
|--------------------------------------------------------------------------
*/

test('admin terakhir tidak bisa menghapus akunnya sendiri', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->owner()->create();

    $this->actingAs($admin)->from('/profile')
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/profile')
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    expect($admin->fresh())->not->toBeNull();
    $this->assertAuthenticatedAs($admin);
});

test('admin boleh menghapus akunnya selama masih ada admin lain', function () {
    [$admin] = User::factory()->admin()->count(2)->create();

    $this->actingAs($admin)
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/');

    expect($admin->fresh())->toBeNull();
});

test('sesi lain ikut keluar setelah kata sandi diganti', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    app('auth')->forgetGuards();
    $this->get('/dashboard')->assertOk();

    // Kata sandi diganti dari perangkat lain.
    User::find($user->id)->update(['password' => passwordValid()]);
    app('auth')->forgetGuards();

    $this->get('/dashboard')->assertRedirect('/login');
});

test('sesi yang mengganti kata sandi tetap masuk', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->get('/dashboard')->assertOk();

    $this->put('/password', [
        'current_password'      => 'password',
        'password'              => passwordValid(),
        'password_confirmation' => passwordValid(),
    ])->assertSessionHasNoErrors();

    app('auth')->forgetGuards();
    $this->get('/dashboard')->assertOk();
});

test('lupa kata sandi tidak membocorkan surel mana yang terdaftar', function () {
    Notification::fake();
    $user = User::factory()->create();

    $terdaftar = $this->post('/forgot-password', ['email' => $user->email]);
    $asing     = $this->post('/forgot-password', ['email' => 'tidak@ada.test']);

    $terdaftar->assertSessionHasNoErrors();
    $asing->assertSessionHasNoErrors();
    Notification::assertSentTo($user, ResetPassword::class);

    expect($asing->getSession()->get('status'))->toBe(__('passwords.sent'));
});

/*
|--------------------------------------------------------------------------
| Header dan pembatasan laju
|--------------------------------------------------------------------------
*/

test('unduhan dan sitemap ikut membawa larangan menebak tipe konten', function () {
    $this->get('/sitemap.xml')->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('halaman panel tidak boleh disimpan browser', function () {
    $respons = $this->actingAs(User::factory()->admin()->create())->get('/dashboard');

    expect($respons->headers->get('Cache-Control'))->toContain('no-store');
});

test('alamat IP palsu dari koneksi langsung tidak dipercaya', function () {
    Route::get('/_uji-ip', fn () => request()->ip());

    $palsu = ['HTTP_X_FORWARDED_FOR' => '198.51.100.7'];

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'] + $palsu)->get('/_uji-ip')->assertSee('203.0.113.9');
    // Proxy platform hosting menghubungi kontainer dari jaringan privat.
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.4'] + $palsu)->get('/_uji-ip')->assertSee('198.51.100.7');
});

test('pelanggan yang sering mengecek status tidak menghabiskan jatah masuk staf', function () {
    $user = User::factory()->create();

    foreach (range(1, 12) as $_) {
        $this->get('/cek-servis')->assertOk();
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));
});

/*
|--------------------------------------------------------------------------
| Konfigurasi dan migrasi
|--------------------------------------------------------------------------
*/

test('waktu aplikasi mengikuti zona waktu toko, bukan UTC', function () {
    expect(config('app.timezone'))->toBe('Asia/Jakarta')
        ->and(now()->offsetHours)->toBe(7);
});

test('kolom SEO yang dikosongkan di env jatuh ke nilai bawaan', function () {
    $_ENV['SEO_DESCRIPTION'] = $_SERVER['SEO_DESCRIPTION'] = '';

    try {
        expect((require config_path('seo.php'))['description'])->not->toBe('');
    } finally {
        unset($_ENV['SEO_DESCRIPTION'], $_SERVER['SEO_DESCRIPTION']);
    }
});

test('seluruh migrasi bisa dibatalkan lalu dijalankan ulang', function () {
    config(['database.connections.uji' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    $asal = config('database.default');

    try {
        Artisan::call('migrate', ['--database' => 'uji', '--force' => true]);
        Artisan::call('migrate:refresh', ['--database' => 'uji', '--force' => true]);

        expect(Schema::connection('uji')->hasColumn('users', 'role'))->toBeTrue();
    } finally {
        config(['database.default' => $asal]);
    }
});
