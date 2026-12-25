<?php

namespace App\Modules\Stok;

use App\Modules\Servis\Models\Servis;
use App\Modules\Stok\Models\Barang;
use App\Modules\Stok\Policies\BarangPolicy;
use App\Modules\Stok\Services\StokService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** Dimuat otomatis oleh App\Providers\ModuleServiceProvider. */
class StokServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Barang::class, BarangPolicy::class);

        $lupakanLencana = static fn (): bool => Cache::forget(StokService::CACHE_PERLU_DIBELI);

        Barang::saved($lupakanLencana);
        Barang::deleted($lupakanLencana);
        Barang::restored($lupakanLencana);

        // Memakai "deleting", bukan "deleted": bila pengembalian stok gagal,
        // penghapusan servisnya ikut batal.
        Servis::deleting(static fn (Servis $servis) => app(StokService::class)->kembalikanDariServis($servis));

        // Modul Servis cukup meng-include partial ini; datanya disiapkan di
        // sini sehingga controller Servis tidak perlu mengenal modul Stok.
        View::composer('stok::partials.pemakaian', static function ($view): void {
            $stok = app(StokService::class);

            $view->with([
                'rincian'        => $stok->rincianBiaya($view->getData()['servis']),
                'barangTersedia' => $stok->barangTersedia(),
            ]);
        });

        View::composer('layouts.app', static function ($view): void {
            $view->with('jumlahStokPerluDibeli', app(StokService::class)->jumlahPerluDibeli());
        });
    }
}
