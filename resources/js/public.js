/**
 * Peningkatan progresif untuk halaman publik.
 *
 * Tanpa dependensi dan dibundel terpisah dari resources/js/app.js, supaya
 * pelanggan tidak ikut mengunduh Alpine yang hanya dipakai panel admin.
 * Bila skrip ini gagal dimuat, seluruh isi tetap tampil dan formulir tetap
 * terkirim seperti biasa.
 */

const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ==========================================================================
   1. Ungkap saat digulir
   --------------------------------------------------------------------------
   Pengguna yang mematikan animasi langsung menerima isi penuh, bukan isi
   yang baru muncul setelah digulir.
   ========================================================================== */
(function () {
    const elemen = document.querySelectorAll('.reveal');

    if (elemen.length === 0 || kurangiGerak || !('IntersectionObserver' in window)) {
        return;
    }

    const pengamat = new IntersectionObserver(
        function (daftar) {
            daftar.forEach(function (entri) {
                if (!entri.isIntersecting) {
                    return;
                }

                entri.target.classList.remove('reveal-ready');
                entri.target.classList.add('reveal-visible');
                pengamat.unobserve(entri.target);
            });
        },
        { threshold: 0.15, rootMargin: '0px 0px -40px 0px' }
    );

    elemen.forEach(function (el) {
        el.classList.add('reveal-ready');
        pengamat.observe(el);
    });
})();

/* ==========================================================================
   2. Keadaan memuat pada formulir pelacakan
   --------------------------------------------------------------------------
   Tombol tidak dinonaktifkan karena tombol submit yang di-disable sebelum
   pengiriman selesai bisa membatalkan pengirimannya di sebagian browser.
   Yang dicegah hanya klik ganda.
   ========================================================================== */
(function () {
    const formulir = document.querySelectorAll('form[data-loading]');

    function pulihkan(form) {
        const tombol = form.querySelector('[type="submit"]');

        if (tombol) {
            tombol.classList.remove('is-loading');
            tombol.removeAttribute('aria-busy');
            delete tombol.dataset.memuat;
        }
    }

    formulir.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const tombol = form.querySelector('[type="submit"]');

            if (!tombol) {
                return;
            }

            if (tombol.dataset.memuat === 'true') {
                e.preventDefault();
                return;
            }

            tombol.dataset.memuat = 'true';
            tombol.setAttribute('aria-busy', 'true');

            if (!kurangiGerak) {
                tombol.classList.add('is-loading');
            }
        });
    });

    // Tombol Kembali memulihkan halaman persis seperti saat ditinggalkan,
    // termasuk penanda memuatnya. Tanpa ini tombol lacak tidak bisa ditekan
    // lagi sampai halaman dimuat ulang.
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            formulir.forEach(pulihkan);
        }
    });
})();
