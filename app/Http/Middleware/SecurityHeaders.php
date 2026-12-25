<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk seluruh response web.
 *
 * Header ini tidak menggantikan validasi dan escaping di sisi aplikasi,
 * tetapi menjadi lapisan pertahanan kedua: membatasi dari mana skrip boleh
 * dimuat, melarang halaman ditanam di dalam iframe situs lain, dan mencegah
 * browser menebak-nebak tipe konten.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        // Berlaku untuk semua jenis konten, termasuk JSON, PDF, dan Excel.
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Isi di balik login adalah data pelanggan: jangan disimpan browser dan
        // jangan diindeks. Nilainya ditimpa langsung karena Symfony selalu
        // mengisi Cache-Control bawaan, sehingga pemeriksaan has() di bawah
        // tidak akan pernah meloloskannya.
        if ($request->user()) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private');
        }

        // PDF hasil DomPDF dan unduhan lain tidak perlu header dokumen HTML.
        if (! $this->isHtml($response)) {
            return $response;
        }

        $headers = [
            // Cegah clickjacking pada halaman admin.
            'X-Frame-Options'         => 'SAMEORIGIN',
            // Jangan bocorkan URL halaman internal ke situs tujuan.
            'Referrer-Policy'         => 'strict-origin-when-cross-origin',
            // Matikan API perangkat yang memang tidak dipakai aplikasi ini.
            'Permissions-Policy'      => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            'X-Permitted-Cross-Domain-Policies' => 'none',
            'Content-Security-Policy' => $this->contentSecurityPolicy(),
        ];

        if ($request->secure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            // Jangan timpa header yang sudah diatur di tempat lain.
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    /**
     * CSP dibuat sesuai kebutuhan nyata halaman.
     *
     * 'unsafe-inline' pada script dan style masih diperlukan karena banyak
     * template membawa <style> dan <script> di dalam berkas Blade.
     *
     * 'unsafe-eval' dibutuhkan Alpine.js, yang menyusun ekspresi x-data dan
     * @click menjadi fungsi saat halaman berjalan. Tanpa izin ini menu di layar
     * HP dan tombol tutup pesan mati total. Izinnya bisa dicabut bila skrip
     * dipindah ke paket @alpinejs/csp.
     */
    private function contentSecurityPolicy(): string
    {
        $vite = $this->sumberVite();

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "img-src 'self' data:",
            "font-src 'self' data:",
            "style-src 'self' 'unsafe-inline'{$vite}",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'{$vite}",
            "connect-src 'self'{$vite}",
        ]);
    }

    /**
     * Alamat server pengembangan Vite, hanya saat `npm run dev` berjalan di
     * lingkungan lokal. Tanpa ini aset dari port Vite diblokir CSP.
     */
    private function sumberVite(): string
    {
        if (! app()->isLocal() || ! Vite::isRunningHot()) {
            return '';
        }

        $asal = rtrim(trim((string) file_get_contents(Vite::hotFile())), '/');

        return " {$asal} " . preg_replace('/^http/', 'ws', $asal);
    }

    private function isHtml(Response $response): bool
    {
        return str_contains((string) $response->headers->get('Content-Type'), 'text/html');
    }
}
