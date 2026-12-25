<?php

namespace App\Modules\Servis;

use App\Modules\Servis\Models\Servis;
use App\Modules\Servis\Observers\ServisObserver;
use App\Modules\Servis\Policies\ServisPolicy;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** Dimuat otomatis oleh App\Providers\ModuleServiceProvider. */
class ServisServiceProvider extends ServiceProvider
{
    /** Angka lencana di sidebar. Dibuang ServisObserver setiap data berubah. */
    public const CACHE_JUMLAH = 'layout.jumlah_servis';

    public function boot(): void
    {
        Servis::observe(ServisObserver::class);
        Gate::policy(Servis::class, ServisPolicy::class);

        View::composer('layouts.app', static function ($view): void {
            $view->with('jumlahServis', Cache::remember(
                self::CACHE_JUMLAH,
                now()->addMinute(),
                static fn (): int => Servis::count(),
            ));
        });
    }
}
