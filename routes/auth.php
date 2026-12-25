<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    /*
     * Pendaftaran mandiri dimatikan secara bawaan.
     *
     * Sebelumnya route ini terbuka untuk umum dan setiap pendaftar langsung
     * mendapat peran "admin" — siapa pun yang menemukan alamat situs bisa
     * membuat akun dengan akses penuh ke data pelanggan.
     *
     * Akun resmi dibuat lewat `php artisan user:create` atau seeder. Untuk
     * keperluan demo, pendaftaran bisa dinyalakan kembali dengan mengisi
     * AUTH_REGISTRATION_ENABLED=true pada berkas .env.
     */
    if (config('auth.registration_enabled')) {
        Route::get('register', [RegisteredUserController::class, 'create'])->name('register');

        Route::post('register', [RegisteredUserController::class, 'store'])
            ->middleware('throttle:5,1,register');
    }

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');

    // Argumen ketiga throttle adalah nama penghitung. Tanpa nama, seluruh route
    // berbagi satu hitungan per IP, sehingga pelanggan yang berkali-kali
    // membuka /cek-servis dari WiFi toko ikut mengunci staf di halaman masuk.
    Route::post('login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:10,1,login');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    // Pembatasan laju di sini menahan dua hal sekaligus: penyalahgunaan
    // pengiriman surel dan penebakan alamat surel mana yang terdaftar.
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:5,1,password-email')
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:5,1,password-store')
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1,verify-email'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1,verification-send')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store'])
        ->middleware('throttle:6,1,confirm-password');

    Route::put('password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1,password-update')
        ->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
