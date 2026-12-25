{{--
    Skrip bersama formulir tambah dan ubah servis: papan pola kunci,
    estimasi, dan konfirmasi PIN. Dulu disalin di kedua berkas dan isinya
    sudah berbeda, misalnya dukungan layar sentuh hanya ada di formulir tambah.
--}}
@push('scripts')
<script>
(function () {
    const form = document.getElementById('formServis');

    if (!form) {
        return;
    }

    /* ── Papan pola kunci ────────────────────────────────────────────── */
    const canvas      = document.getElementById('patternCanvas');
    const inputPola   = document.getElementById('pola_kunci');
    const pesanKurang = document.getElementById('pola_kurang_msg');
    const teksPola    = document.getElementById('patternDisplay');
    const ketikPola   = document.getElementById('pola_teks');
    const MIN_TITIK   = 4;
    const SIZE        = 240;
    const PADDING     = 50;
    const STEP        = (SIZE - PADDING * 2) / 2;
    const R           = 14;
    const ctx         = canvas.getContext('2d');

    const dots = [];
    for (let baris = 0; baris < 3; baris++) {
        for (let kolom = 0; kolom < 3; kolom++) {
            dots.push({ id: baris * 3 + kolom + 1, baris, kolom, x: PADDING + kolom * STEP, y: PADDING + baris * STEP });
        }
    }

    let pattern  = [];
    let drawing  = false;
    let digambar = false;
    let posisi   = { x: 0, y: 0 };

    function lingkaran(dot, jari, warna) {
        ctx.beginPath();
        ctx.arc(dot.x, dot.y, jari, 0, Math.PI * 2);
        ctx.fillStyle = warna;
        ctx.fill();
    }

    function draw() {
        ctx.clearRect(0, 0, SIZE, SIZE);

        if (pattern.length > 0) {
            ctx.beginPath();
            pattern.forEach((id) => ctx.lineTo(dots[id - 1].x, dots[id - 1].y));
            ctx.strokeStyle = 'rgba(59,91,219,0.6)';
            ctx.lineWidth = 3;
            ctx.lineJoin = 'round';
            ctx.stroke();

            if (drawing) {
                const akhir = dots[pattern[pattern.length - 1] - 1];
                ctx.beginPath();
                ctx.moveTo(akhir.x, akhir.y);
                ctx.lineTo(posisi.x, posisi.y);
                ctx.strokeStyle = 'rgba(59,91,219,0.3)';
                ctx.lineWidth = 2;
                ctx.stroke();
            }
        }

        dots.forEach((dot) => {
            const aktif = pattern.includes(dot.id);
            lingkaran(dot, R + 4, aktif ? 'rgba(59,91,219,0.15)' : 'rgba(200,200,200,0.2)');
            lingkaran(dot, R, aktif ? '#3b5bdb' : '#c0c8e0');
            lingkaran(dot, R - 5, aktif ? 'rgba(255,255,255,0.3)' : 'rgba(255,255,255,0.6)');
        });
    }

    function getPos(e) {
        const rect = canvas.getBoundingClientRect();
        return {
            x: (e.clientX - rect.left) * (canvas.width / rect.width),
            y: (e.clientY - rect.top) * (canvas.height / rect.height),
        };
    }

    function nearDot(pos) {
        return dots.find((d) => Math.hypot(d.x - pos.x, d.y - pos.y) < R + 8) ?? null;
    }

    function tambahTitik(dot) {
        if (pattern.includes(dot.id)) {
            return;
        }

        // Android ikut menghubungkan titik tengah yang dilewati garis lurus
        // (1 ke 3 selalu lewat 2), termasuk saat jari bergerak cepat.
        const lalu = dots[pattern[pattern.length - 1] - 1];
        if (lalu && (lalu.baris + dot.baris) % 2 === 0 && (lalu.kolom + dot.kolom) % 2 === 0) {
            const tengah = ((lalu.baris + dot.baris) / 2) * 3 + (lalu.kolom + dot.kolom) / 2 + 1;
            if (!pattern.includes(tengah)) {
                pattern.push(tengah);
            }
        }

        pattern.push(dot.id);
        updateUI();
    }

    function updateUI() {
        const kurang = pattern.length > 0 && pattern.length < MIN_TITIK;

        document.getElementById('dotCount').textContent = pattern.length;
        teksPola.textContent = pattern.length ? pattern.join('-') : '-';
        inputPola.value = pattern.length >= MIN_TITIK ? pattern.join('-') : '';
        pesanKurang?.classList.toggle('hidden', !kurang);

        // Kolom yang sedang diketik tidak ditimpa supaya kursornya tidak loncat.
        if (document.activeElement !== ketikPola) {
            ketikPola.value = pattern.join('-');
        }
    }

    function polaTerlaluPendek() {
        return digambar && pattern.length > 0 && pattern.length < MIN_TITIK;
    }

    // Pointer events mencakup mouse dan layar sentuh. Pointer capture menjaga
    // gambar tetap berakhir dengan benar walau dilepas di luar canvas.
    canvas.style.touchAction = 'none';

    canvas.addEventListener('pointerdown', (e) => {
        const dot = nearDot(getPos(e));

        // Sentuhan yang meleset dari titik tidak boleh menghapus pola tersimpan.
        if (!dot) {
            return;
        }

        e.preventDefault();
        ketikPola.blur();
        canvas.setPointerCapture(e.pointerId);
        drawing = true;
        digambar = true;
        posisi = getPos(e);
        pattern = [];
        tambahTitik(dot);
        draw();
    });

    canvas.addEventListener('pointermove', (e) => {
        if (!drawing) {
            return;
        }

        posisi = getPos(e);
        const dot = nearDot(posisi);
        if (dot) {
            tambahTitik(dot);
        }
        draw();
    });

    ['pointerup', 'pointercancel'].forEach((jenis) => canvas.addEventListener(jenis, () => {
        drawing = false;
        draw();
    }));

    // Jalan masuk untuk keyboard dan pembaca layar. Melewati tambahTitik yang
    // sama, jadi hasilnya persis seperti pola yang digambar.
    ketikPola.addEventListener('input', () => {
        const titik = ketikPola.value.replace(/[^1-9]/g, '');

        pattern = [];
        digambar = true;
        [...titik].forEach((id) => tambahTitik(dots[id - 1]));
        updateUI();
        draw();
    });

    ketikPola.addEventListener('change', () => {
        ketikPola.value = pattern.join('-');
    });

    document.getElementById('reset_pola')?.addEventListener('click', () => {
        pattern = [];
        digambar = true;
        updateUI();
        draw();
    });

    // Pola tersimpan hanya ditampilkan. Nilai input tidak ditulis ulang di
    // sini, supaya pola lama yang pendek atau tidak standar tidak hilang.
    if (inputPola.value) {
        const ids = inputPola.value.split('-').map(Number);
        const sah = ids.every((id) => Number.isInteger(id) && id >= 1 && id <= 9);

        pattern = sah ? ids : [];
        document.getElementById('dotCount').textContent = pattern.length;
        teksPola.textContent = inputPola.value;
        ketikPola.value = inputPola.value;
    }

    draw();

    /* ── Estimasi pengerjaan ─────────────────────────────────────────── */
    const tanggal    = document.getElementById('tanggal');
    const estTanggal = document.getElementById('estimasi_selesai');
    const estHari    = document.getElementById('estimasi_hari');
    const estJam     = document.getElementById('estimasi_jam');
    const estInfo    = document.getElementById('estimasi_info');
    const estDurasi  = document.getElementById('estimasi_durasi');
    const SEHARI     = 86400000;

    // "YYYY-MM-DD" dibaca sebagai UTC, jadi hitungan dan formatnya juga UTC
    // agar tanggal tidak bergeser menurut zona waktu perangkat.
    const keWaktu = (nilai) => Date.parse(nilai);

    function dariDurasi() {
        if (estHari.value === '' && estJam.value === '') {
            estTanggal.value = '';
        } else if (tanggal.value) {
            const hasil = new Date(keWaktu(tanggal.value) + (parseInt(estHari.value, 10) || 0) * SEHARI);

            if (!Number.isNaN(hasil.getTime())) {
                estTanggal.value = hasil.toISOString().slice(0, 10);
            }
        }

        tampilkanInfo();
    }

    function dariTanggal() {
        if (estTanggal.value === '') {
            estHari.value = '';
            estJam.value = '';
        } else if (tanggal.value) {
            const selisih = Math.round((keWaktu(estTanggal.value) - keWaktu(tanggal.value)) / SEHARI);
            estHari.value = selisih >= 0 ? selisih : '';
        }

        tampilkanInfo();
    }

    function tampilkanInfo() {
        estTanggal.min = tanggal.value;

        if (!estInfo) {
            return;
        }

        const durasi = [
            Number(estHari.value) > 0 ? `${estHari.value} hari` : '',
            Number(estJam.value) > 0 ? `${estJam.value} jam` : '',
        ].filter(Boolean).join(' ');
        const tampil = estTanggal.value !== '' && durasi !== '';

        estInfo.classList.toggle('hidden', !tampil);

        if (tampil) {
            const teks = new Date(keWaktu(estTanggal.value)).toLocaleDateString('id-ID', {
                day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC',
            });
            estDurasi.textContent = `${durasi} (${teks})`;
        }
    }

    estHari.addEventListener('input', dariDurasi);
    estJam.addEventListener('input', dariDurasi);
    estTanggal.addEventListener('change', dariTanggal);
    tanggal.addEventListener('change', () => {
        if (estHari.value !== '' || estJam.value !== '') {
            dariDurasi();
        } else {
            dariTanggal();
        }
    });
    tampilkanInfo();

    /* ── PIN ─────────────────────────────────────────────────────────── */
    const pinInput   = document.getElementById('kata_sandi_input');
    const pinConfirm = document.getElementById('kata_sandi_confirm');
    const pinMsg     = document.getElementById('pin_match_msg');

    const MATA_TUTUP = `<path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94"/>
        <path d="M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19"/>
        <line x1="1" y1="1" x2="23" y2="23"/>`;
    const MATA_BUKA = `<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
        <circle cx="12" cy="12" r="3"/>`;

    form.querySelectorAll('[data-toggle-pin]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const input = document.getElementById(tombol.dataset.togglePin);
            const buka = input.type === 'password';

            input.type = buka ? 'text' : 'password';
            tombol.querySelector('svg').innerHTML = buka ? MATA_TUTUP : MATA_BUKA;
            tombol.setAttribute('aria-pressed', String(buka));
        });
    });

    function pesanPin(teks, warna) {
        pinMsg.classList.remove('hidden');
        pinMsg.textContent = teks;
        pinMsg.style.color = warna;
    }

    function cekPin() {
        if (!pinConfirm.value) {
            pinMsg.classList.add('hidden');
        } else if (pinInput.value === pinConfirm.value) {
            pesanPin('PIN cocok', 'var(--green)');
        } else {
            pesanPin('PIN tidak cocok', 'var(--red)');
        }
    }

    [pinInput, pinConfirm].forEach((el) => el.addEventListener('input', () => {
        el.value = el.value.replace(/\D/g, '');
        cekPin();
    }));

    /* ── Pemeriksaan sebelum dikirim ─────────────────────────────────── */
    form.addEventListener('submit', (e) => {
        if (polaTerlaluPendek()) {
            e.preventDefault();
            pesanKurang?.classList.remove('hidden');
            ketikPola.focus();
            return;
        }

        // PIN disimpan sebagai hash dan tidak bisa dibaca ulang, jadi salah
        // ketik harus tertangkap di sini, termasuk saat konfirmasinya kosong.
        if (pinInput.value !== pinConfirm.value) {
            e.preventDefault();
            pesanPin(pinConfirm.value ? 'PIN tidak cocok, periksa kembali.' : 'Ulangi PIN pada kolom kedua.', 'var(--red)');
            pinConfirm.focus();
        }
    });
})();
</script>
@endpush
