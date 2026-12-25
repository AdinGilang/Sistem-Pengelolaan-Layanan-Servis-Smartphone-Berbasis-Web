<?php

use App\Modules\Stok\Controllers\BarangController;
use App\Modules\Stok\Controllers\MutasiStokController;
use App\Modules\Stok\Controllers\PemakaianBarangController;
use Illuminate\Support\Facades\Route;

// Admin dan Owner: melihat stok beserta riwayat mutasinya.
Route::middleware(['auth', 'role:admin|owner'])->prefix('stok')->name('stok.')->group(function () {
    Route::get('/', [BarangController::class, 'index'])->name('index');
    Route::get('/{barang}', [BarangController::class, 'show'])->whereNumber('barang')->name('show');
});

// Admin: mengelola barang dan saldo.
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::prefix('stok')->name('stok.')->group(function () {
        Route::get('/tambah', [BarangController::class, 'create'])->name('create');
        Route::post('/', [BarangController::class, 'store'])->name('store');
        Route::get('/{barang}/ubah', [BarangController::class, 'edit'])->whereNumber('barang')->name('edit');
        Route::put('/{barang}', [BarangController::class, 'update'])->whereNumber('barang')->name('update');
        Route::delete('/{barang}', [BarangController::class, 'destroy'])->whereNumber('barang')->name('destroy');
        Route::post('/{barang}/pulihkan', [BarangController::class, 'restore'])->whereNumber('barang')->name('restore');
        Route::post('/{barang}/mutasi', [MutasiStokController::class, 'store'])->whereNumber('barang')->name('mutasi.store');
    });

    Route::post('/servis/{servis}/sparepart', [PemakaianBarangController::class, 'store'])
        ->whereNumber('servis')
        ->name('stok.pemakaian.store');
    Route::delete('/servis/{servis}/sparepart/{pemakaian}', [PemakaianBarangController::class, 'destroy'])
        ->whereNumber(['servis', 'pemakaian'])
        ->name('stok.pemakaian.destroy');
});
