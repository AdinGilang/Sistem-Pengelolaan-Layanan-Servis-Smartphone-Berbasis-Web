@php
    $faq = [
        [
            'tanya' => 'Bagaimana cara melacak status servis saya?',
            'jawab' => 'Masukkan kode servis yang tercetak pada nota ke kolom di atas atau di halaman Cek Status Servis. Status terbaru langsung tampil tanpa perlu membuat akun.',
        ],
        [
            'tanya' => 'Di mana saya menemukan kode servis?',
            'jawab' => 'Kode tercetak di bagian atas nota, tepat di bawah tulisan INVOICE. Bentuknya SRV, tahun, lalu delapan karakter. Bila nota hilang, tanyakan kodenya kepada staf kami di gerai.',
        ],
        [
            'tanya' => 'Siapa yang bisa melihat data servis saya?',
            'jawab' => 'Siapa pun yang memegang kodenya bisa melihat nama Anda, perangkat, keluhan, teknisi, perkiraan selesai, status, dan biaya. Jadi, simpan kode itu untuk Anda sendiri. Alamat, nomor WhatsApp, pola kunci, dan PIN tidak pernah ditampilkan di sana.',
        ],
        [
            'tanya' => 'Berapa lama perbaikan biasanya selesai?',
            'jawab' => 'Tergantung kerusakannya. Bila staf kami sudah menentukan perkiraan selesai, tanggalnya tampil di halaman Cek Status Servis bersama status perangkat Anda.',
        ],
    ];

    $status = [
        ['nama' => 'Menunggu', 'jumlah' => $ringkasan['menunggu'], 'arti' => 'Perangkat sudah diterima dan dicatat, menunggu giliran dikerjakan.'],
        ['nama' => 'Proses',   'jumlah' => $ringkasan['proses'],   'arti' => 'Sedang dikerjakan teknisi. Nama teknisinya ikut tampil bila sudah ditentukan.'],
        ['nama' => 'Selesai',  'jumlah' => $ringkasan['selesai'],  'arti' => 'Perbaikan selesai. Bawa nota Anda saat mengambil perangkat.'],
    ];

    $schema = [
        '@context' => 'https://schema.org',
        '@graph'   => [
            [
                '@type'       => 'LocalBusiness',
                'name'        => config('seo.site_name'),
                'description' => config('seo.description'),
                'url'         => url('/'),
                'image'       => asset(config('seo.image')),
            ],
            [
                '@type'      => 'WebSite',
                'name'       => config('seo.site_name'),
                'url'        => url('/'),
                'potentialAction' => [
                    '@type'       => 'SearchAction',
                    'target'      => route('servis.cek') . '?kode={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
            [
                '@type'      => 'FAQPage',
                'mainEntity' => array_map(fn (array $item): array => [
                    '@type'          => 'Question',
                    'name'           => $item['tanya'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['jawab']],
                ], $faq),
            ],
        ],
    ];
@endphp

<x-layouts.public
    title="Lacak servis HP Anda"
    description="Cek status servis HP Anda di Phone Repair dengan kode dari nota: status pengerjaan, teknisi, perkiraan selesai, dan biaya. Tanpa membuat akun."
    :schema="$schema"
>
    @push('styles')
    <style>
        .lebar { max-width: 1040px; margin: 0 auto; padding-left: 24px; padding-right: 24px; }

        .hero {
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(0, .75fr);
            gap: 64px;
            align-items: center;
            padding-top: 64px;
            padding-bottom: 64px;
        }

        .hero__judul {
            margin: 0 0 14px;
            font-size: clamp(28px, 4vw, 38px);
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -.01em;
            color: var(--navy);
            text-wrap: balance;
        }

        .hero__teks { max-width: 54ch; margin: 0 0 28px; font-size: 16px; line-height: 1.65; color: var(--muted); }

        .lacak-cepat { max-width: 560px; }
        .lacak-cepat__baris { display: flex; gap: 10px; }
        .lacak-cepat__baris .input { flex: 1; min-width: 0; min-height: 52px; }
        .lacak-cepat__baris .input:not(:focus) { border-color: var(--muted); }
        .lacak-cepat__baris .btn { min-height: 52px; font-size: 16px; }

        /* Contoh nota: menunjukkan letak kode, mengikuti susunan struk asli. */
        .nota { margin: 0; justify-self: center; width: 100%; max-width: 264px; }

.nota__kertas {
            padding: 22px 20px;
            background: var(--surface);
            border: 1px solid var(--line);
            text-align: center;
            font-size: 13px;
            line-height: 1.5;
            color: var(--muted);
        }

        .nota__merek { font-size: 16px; font-weight: 700; color: var(--navy); }
        .nota__garis { margin: 12px 0; border-top: 1px dashed var(--line-input); }
        .nota__judul { font-weight: 700; color: var(--text); }
        .nota__kertas .kode { margin-top: 6px; padding: 4px 10px; border: 2px solid var(--blue); font-size: 14px; }
        .nota__rinci { display: flex; justify-content: space-between; }
        .nota figcaption { margin-top: 14px; font-size: 14px; line-height: 1.5; color: var(--muted); text-align: center; }

        .bagian { padding-top: 56px; padding-bottom: 56px; }
        .bagian--putih { background: var(--surface); border-block: 1px solid var(--line); }
        .bagian__judul { margin: 0; font-size: 22px; font-weight: 700; line-height: 1.3; color: var(--navy); }
        .bagian__teks { max-width: 60ch; margin: 6px 0 0; font-size: 16px; color: var(--muted); }

        .arti { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 32px; margin: 28px 0 0; }
        .arti .badge { font-size: 14px; }
        .arti dd { margin: 12px 0 0; font-size: 16px; line-height: 1.6; color: var(--text); }
        .arti .arti__jumlah { margin-top: 6px; font-size: 14px; color: var(--muted); font-variant-numeric: tabular-nums; }

        .tanya { display: grid; grid-template-columns: minmax(0, .6fr) minmax(0, 1.4fr); gap: 24px 64px; }

        .faq__item { border-bottom: 1px solid var(--line); }
        .faq__item:first-child { border-top: 1px solid var(--line); }

        .faq__item summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            min-height: 56px;
            padding: 12px 4px;
            font-size: 16px;
            font-weight: 600;
            color: var(--navy);
            list-style: none;
        }

        .faq__item summary::-webkit-details-marker { display: none; }
        .faq__item summary:hover { color: var(--blue); }

        .faq__item summary::after {
            content: '';
            flex-shrink: 0;
            width: 8px;
            height: 8px;
            margin-right: 4px;
            border-right: 2px solid var(--muted);
            border-bottom: 2px solid var(--muted);
            transform: rotate(45deg);
            transition: transform var(--cepat) var(--ease);
        }

        .faq__item[open] summary::after { transform: rotate(-135deg); }

        .faq__jawab { max-width: 62ch; margin: 0; padding: 0 4px 18px; font-size: 16px; line-height: 1.65; color: var(--muted); }
        .faq__item[open] .faq__jawab { animation: jawabMasuk var(--sedang) var(--ease); }

        @keyframes jawabMasuk {
            from { opacity: 0; transform: translateY(-4px); }
            to   { opacity: 1; transform: none; }
        }

        @media (max-width: 800px) {
            .lebar { padding-left: 16px; padding-right: 16px; }
            .hero { grid-template-columns: minmax(0, 1fr); gap: 40px; padding-top: 32px; padding-bottom: 40px; }
            .hero__teks { margin-bottom: 20px; }
            .bagian { padding-top: 40px; padding-bottom: 40px; }
            .arti { grid-template-columns: minmax(0, 1fr); gap: 24px; }
            .tanya { grid-template-columns: minmax(0, 1fr); }
        }

        @media (max-width: 480px) {
            .lacak-cepat__baris { flex-direction: column; }
            .lacak-cepat__baris .input { flex: none; }
        }
    </style>
    @endpush

    <section class="lebar hero">
        <div class="anim-fade-up">
            <h1 class="hero__judul">Lacak servis HP Anda dengan kode dari nota</h1>
            <p class="hero__teks">
                Lihat status pengerjaan, teknisi yang menangani, perkiraan selesai, dan biayanya.
                Tidak perlu membuat akun.
            </p>

            <form method="GET" action="{{ route('servis.cek') }}" class="lacak-cepat" data-loading>
                <label class="field__label" for="kode-hero">Kode servis</label>
                <div class="lacak-cepat__baris">
                    <input id="kode-hero" class="input" type="text" name="kode" maxlength="40"
                           placeholder="SRV-{{ date('Y') }}-XXXXXXXX" autocomplete="off"
                           autocapitalize="characters" spellcheck="false" required>
                    <button type="submit" class="btn btn--solid">Lacak servis</button>
                </div>
            </form>
        </div>

        <figure class="nota anim-fade-up" style="animation-delay:.08s">
            <div class="nota__kertas" aria-hidden="true">
                <div class="nota__merek">PHONE REPAIR</div>
                <div>Jasa Perbaikan Smartphone</div>
                <div class="nota__garis"></div>
                <div class="nota__judul">INVOICE</div>
                <span class="kode">SRV-{{ date('Y') }}-XXXXXXXX</span>
                <div class="nota__garis"></div>
                <div class="nota__rinci"><span>Tanggal</span><span>dd/mm/{{ date('Y') }}</span></div>
                <div class="nota__rinci"><span>Status</span><span>Menunggu</span></div>
            </div>
            <figcaption>Kode servis tercetak di bawah tulisan INVOICE.</figcaption>
        </figure>
    </section>

    <section class="bagian--putih" aria-labelledby="judul-status">
        <div class="lebar bagian reveal">
            <h2 class="bagian__judul" id="judul-status">Arti status servis</h2>
            <p class="bagian__teks">Status diperbarui staf kami selama perangkat Anda ada di gerai.</p>

            <dl class="arti">
                @foreach ($status as $item)
                    <div>
                        <dt><x-status-badge :status="$item['nama']" /></dt>
                        <dd>{{ $item['arti'] }}</dd>
                        @if ($ringkasan['total'] > 0)
                            <dd class="arti__jumlah">{{ number_format($item['jumlah'], 0, ',', '.') }} dari {{ number_format($ringkasan['total'], 0, ',', '.') }} perangkat tercatat</dd>
                        @endif
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <section class="lebar bagian tanya" aria-labelledby="judul-faq">
        <h2 class="bagian__judul reveal" id="judul-faq">Pertanyaan yang sering diajukan</h2>

        <div class="reveal">
            @foreach ($faq as $item)
                <details class="faq__item" @if ($loop->first) open @endif>
                    <summary>{{ $item['tanya'] }}</summary>
                    <p class="faq__jawab">{{ $item['jawab'] }}</p>
                </details>
            @endforeach
        </div>
    </section>
</x-layouts.public>
