@php
    // Status Selesai berarti semua langkah sudah lewat, jadi langkah terakhir
    // pun ditandai selesai, bukan "sedang berjalan".
    $selesaiSampai = match ($servis?->status) {
        'Proses'  => 1,
        'Selesai' => 3,
        default   => 0,
    };

    $tahapan = [
        1 => ['Perangkat diterima', 'Perangkat sudah dicatat dan menunggu giliran.'],
        2 => ['Sedang diperbaiki', 'Teknisi mengerjakan perangkat Anda.'],
        3 => ['Siap diambil', 'Bawa nota Anda saat mengambil perangkat.'],
    ];
@endphp

<x-layouts.public
    title="Cek status servis"
    description="Masukkan kode servis dari nota Anda untuk melihat progres perbaikan smartphone di Phone Repair: status pengerjaan, teknisi, perkiraan selesai, dan biaya."
>
    @push('styles')
    <style>
        .lacak { max-width: 600px; margin: 0 auto; padding: 40px 16px 64px; }
        .lacak__judul { margin: 0 0 6px; font-size: 28px; font-weight: 700; line-height: 1.25; color: var(--navy); }
        .lacak__teks { margin: 0 0 24px; font-size: 16px; line-height: 1.6; color: var(--muted); }

        .cari { display: flex; gap: 10px; }
        .cari .input { flex: 1; min-width: 0; }
        .cari .input:not([aria-invalid], :focus) { border-color: var(--muted); }

        .tidak-ada {
            margin-top: 20px;
            padding: 16px 18px;
            border: 1px solid var(--red);
            border-radius: var(--r-md);
            background: var(--surface);
        }

        .tidak-ada strong { display: block; font-size: 16px; color: var(--red); }
        .tidak-ada p { margin: 4px 0 0; font-size: 14px; color: var(--text); }

        .hasil { margin-top: 24px; }
        .hasil .kode { padding: 3px 10px; font-size: 16px; }
        .hasil__perangkat { margin: 10px 0 0; font-size: 14px; color: var(--muted); overflow-wrap: anywhere; }

        .rincian { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px 24px; margin: 0; padding: 20px 0; border-block: 1px solid var(--line); }
        .rincian__lebar { grid-column: 1 / -1; }
        .rincian dt { font-size: 13px; color: var(--muted); }
        .rincian dd { margin: 2px 0 0; font-size: 16px; font-weight: 600; color: var(--text); overflow-wrap: anywhere; }
        .rincian .rincian__biaya { font-size: 22px; font-weight: 700; color: var(--navy); font-variant-numeric: tabular-nums; }

        .progres { margin: 14px 0 0; padding: 0; list-style: none; }
        .progres__judul { margin: 20px 0 0; font-size: 16px; font-weight: 700; color: var(--navy); }

        .progres__item { position: relative; display: flex; gap: 14px; padding-bottom: 18px; animation: fadeUp .45s var(--ease) both; }
        .progres__item:last-child { padding-bottom: 0; }
        .progres__item:nth-child(2) { animation-delay: .08s; }
        .progres__item:nth-child(3) { animation-delay: .16s; }

        .progres__item:not(:last-child)::before {
            content: '';
            position: absolute;
            top: 28px;
            bottom: 0;
            left: 13px;
            width: 2px;
            background: var(--line);
        }

        .progres__item.is-done:not(:last-child)::before {
            background: var(--green);
            transform-origin: top;
            animation: growLine .45s var(--ease) .25s both;
        }

        .progres__bulat {
            display: grid;
            place-items: center;
            flex-shrink: 0;
            width: 28px;
            height: 28px;
            border: 1px solid var(--line-input);
            border-radius: 50%;
            background: var(--surface);
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
        }

        .progres__bulat svg { width: 14px; height: 14px; }
        .is-done .progres__bulat { background: var(--green); border-color: var(--green); color: #fff; }
        .is-now  .progres__bulat { background: var(--blue);  border-color: var(--blue);  color: #fff; }

        .progres__nama { margin: 2px 0 0; font-size: 16px; font-weight: 600; color: var(--muted); }
        .is-done .progres__nama, .is-now .progres__nama { color: var(--navy); }
        .progres__ket { margin: 2px 0 0; font-size: 14px; color: var(--muted); }

        @media (max-width: 480px) {
            .lacak { padding-top: 28px; }
            .cari { flex-direction: column; }
            .cari .input { flex: none; }
        }
    </style>
    @endpush

    <div class="lacak">
        <div class="anim-fade-up">
            <h1 class="lacak__judul">Cek status servis</h1>
            <p class="lacak__teks">Masukkan kode yang tercetak pada nota servis Anda.</p>

            <form method="GET" action="{{ route('servis.cek') }}" data-loading>
                <label class="field__label" for="kode">Kode servis</label>
                <div class="cari">
                    <input id="kode" class="input" type="text" name="kode" value="{{ old('kode', request()->string('kode')) }}"
                           placeholder="SRV-{{ date('Y') }}-XXXXXXXX" maxlength="40" autocomplete="off"
                           autocapitalize="characters" spellcheck="false" required
                           aria-describedby="kode-bantuan" @error('kode') aria-invalid="true" @enderror>
                    <button type="submit" class="btn btn--solid">Lacak servis</button>
                </div>

                @error('kode')
                    <p class="field__error" id="kode-bantuan">{{ $message }}</p>
                @else
                    <p class="field__hint" id="kode-bantuan">Kode ada di bawah tulisan INVOICE pada nota.</p>
                @enderror
            </form>
        </div>

        @if ($dicari && ! $servis)
            <div class="tidak-ada anim-fade-up" role="status">
                <strong>Kode servis tidak ditemukan</strong>
                <p>Periksa lagi penulisannya. Bila tetap tidak ketemu, tunjukkan nota Anda kepada staf kami di gerai.</p>
            </div>
        @endif

        @if ($servis)
            <article class="panel hasil anim-fade-up" aria-labelledby="hasil-kode">
                <div class="panel__head">
                    <div>
                        <h2 class="kode" id="hasil-kode">{{ $servis->kode_unik }}</h2>
                        <p class="hasil__perangkat">
                            {{ trim(($servis->merk_hp ?? '') . ' ' . ($servis->tipe_hp ?? '')) ?: 'Merek dan tipe belum dicatat' }}
                        </p>
                    </div>
                    <x-status-badge :status="$servis->status" />
                </div>

                <dl class="rincian">
                    <div>
                        <dt>Pelanggan</dt>
                        <dd>{{ $servis->pelanggan }}</dd>
                    </div>

                    @if ($servis->teknisi)
                        <div>
                            <dt>Teknisi</dt>
                            <dd>{{ $servis->teknisi }}</dd>
                        </div>
                    @endif

                    <div class="rincian__lebar">
                        <dt>Keluhan</dt>
                        <dd>{{ $servis->kerusakan }}</dd>
                    </div>

                    @if ($servis->estimasi_selesai && $servis->status !== 'Selesai')
                        <div>
                            <dt>Perkiraan selesai</dt>
                            <dd>{{ $servis->estimasi_selesai->translatedFormat('d F Y') }}</dd>
                        </div>
                    @endif

                    @if ($servis->biaya)
                        <div>
                            <dt>{{ $servis->status === 'Selesai' ? 'Total biaya' : 'Perkiraan biaya' }}</dt>
                            <dd class="rincian__biaya">Rp {{ number_format($servis->biaya, 0, ',', '.') }}</dd>
                        </div>
                    @endif
                </dl>

                <h3 class="progres__judul">Progres</h3>
                <ol class="progres">
                    @foreach ($tahapan as $nomor => [$nama, $keterangan])
                        @php
                            $lewat    = $nomor <= $selesaiSampai;
                            $sekarang = $nomor === $selesaiSampai + 1;
                        @endphp
                        <li @class(['progres__item', 'is-done' => $lewat, 'is-now' => $sekarang]) @if ($sekarang) aria-current="step" @endif>
                            <span class="progres__bulat" aria-hidden="true">
                                @if ($lewat)
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
                                         stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
                                @else
                                    {{ $nomor }}
                                @endif
                            </span>
                            <div>
                                <p class="progres__nama">{{ $nama }}@if ($lewat)<span class="sr-only"> (selesai)</span>@endif</p>
                                <p class="progres__ket">{{ $keterangan }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </article>
        @endif
    </div>
</x-layouts.public>
