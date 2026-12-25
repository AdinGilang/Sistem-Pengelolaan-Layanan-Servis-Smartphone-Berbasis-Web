<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Bootstrapper arsitektur HMVC.
 *
 * Setiap sub-folder di dalam app/Modules dianggap sebagai satu modul mandiri
 * yang membawa Controller, Model, Request, Policy, Service, dan View-nya sendiri.
 * Untuk tiap modul, provider ini otomatis memuat bagian yang tersedia:
 *
 *   {Modul}ServiceProvider.php  policy, observer, dan view composer modul
 *   routes.php                  dimuat di dalam middleware group "web"
 *   Views/                      menjadi namespace view, contoh: servis::index
 *   Migrations/                 ikut dijalankan "php artisan migrate"
 *   config.php                  digabung ke config dengan nama modul
 *
 * Dengan begitu penambahan modul baru cukup membuat folder — tidak perlu
 * menyentuh file konfigurasi mana pun.
 */
class ModuleServiceProvider extends ServiceProvider
{
    /**
     * Lokasi root seluruh modul.
     */
    public static function modulesPath(): string
    {
        return app_path('Modules');
    }

    /**
     * Daftar nama modul yang terdeteksi, terurut agar hasilnya deterministik.
     *
     * @return list<string>
     */
    public static function modules(): array
    {
        $path = static::modulesPath();

        if (! is_dir($path)) {
            return [];
        }

        $modules = array_map('basename', glob($path.'/*', GLOB_ONLYDIR) ?: []);
        sort($modules);

        return $modules;
    }

    public function register(): void
    {
        foreach (static::modules() as $module) {
            $config = static::modulesPath()."/{$module}/config.php";

            if (is_file($config)) {
                $this->mergeConfigFrom($config, strtolower($module));
            }

            $provider = "App\\Modules\\{$module}\\{$module}ServiceProvider";

            if (class_exists($provider)) {
                $this->app->register($provider);
            }
        }
    }

    public function boot(): void
    {
        foreach (static::modules() as $module) {
            $this->registerViews($module);
            $this->registerRoutes($module);
            $this->loadMigrationsFrom(static::modulesPath()."/{$module}/Migrations");
        }
    }

    /**
     * View modul dipanggil dengan namespace huruf kecil: view('laporan::pdf').
     */
    private function registerViews(string $module): void
    {
        $views = static::modulesPath()."/{$module}/Views";

        if (is_dir($views)) {
            $this->loadViewsFrom($views, strtolower($module));
        }
    }

    /**
     * Route modul ikut middleware group "web" sehingga session, CSRF, dan
     * cookie encryption tetap aktif persis seperti routes/web.php.
     */
    private function registerRoutes(string $module): void
    {
        $routes = static::modulesPath()."/{$module}/routes.php";

        if (is_file($routes) && ! $this->app->routesAreCached()) {
            Route::middleware('web')->group($routes);
        }
    }
}
