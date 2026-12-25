<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * Aturan yang berlaku lintas modul. Policy, observer, dan view composer milik
 * sebuah fitur didaftarkan di {Modul}ServiceProvider masing-masing.
 */
class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->enforcePasswordPolicy();
        $this->enforceHttpsInProduction();
    }

    /**
     * Kebijakan password minimum untuk seluruh aplikasi (register, reset,
     * dan ganti password): minimal 10 karakter, campuran huruf/angka/simbol,
     * serta ditolak bila pernah bocor di kebocoran data publik.
     */
    private function enforcePasswordPolicy(): void
    {
        Password::defaults(function () {
            $rule = Password::min(10)->letters()->mixedCase()->numbers()->symbols();

            return $this->app->environment('production') ? $rule->uncompromised() : $rule;
        });
    }

    /**
     * Di production seluruh URL yang dihasilkan helper route()/asset()
     * dipaksa memakai skema https agar tidak ada mixed content maupun
     * cookie sesi yang terkirim lewat koneksi polos.
     */
    private function enforceHttpsInProduction(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
