@php
    $selesai   = $servis->status === \App\Modules\Servis\Models\Servis::STATUS_SELESAI;
    $estimasi  = $servis->estimasi_selesai;
    $terlambat = ! $selesai && $estimasi?->lt(today());
    $durasi    = trim(($servis->estimasi_hari ? "{$servis->estimasi_hari} hari " : '') . ($servis->estimasi_jam ? "{$servis->estimasi_jam} jam" : ''));

    $kelengkapan = $servis->kelengkapan ?? [];
    if (is_string($kelengkapan)) {
        $kelengkapan = json_decode($kelengkapan, true) ?? [];
    }
@endphp

<x-app-layout>
    <x-slot name="header">Detail Servis</x-slot>
    <x-slot name="backTo">{{ route('servis.index') }}</x-slot>

    @push('styles')
    <style>
        .judul-isi { margin-bottom: 14px; }

        .kolom-dua { display: grid; gap: 20px; }
        @media (min-width: 1024px) { .kolom-dua { grid-template-columns: repeat(2, minmax(0, 1fr)); } }

        .rincian { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr)); gap: 16px; margin: 0; font-size: 14px; }
        .rincian dt { font-size: 13px; color: var(--muted); }
        .rincian dd { margin: 2px 0 0; font-weight: 600; overflow-wrap: anywhere; }

        .kerusakan { margin: 0 0 20px; font-size: 16px; line-height: 1.55; max-width: 70ch; white-space: pre-line; overflow-wrap: anywhere; }

        .biaya { font-size: 22px; font-weight: 700; line-height: 28px; font-variant-numeric: tabular-nums; }
        .teks-telat { color: var(--red); }

        .waktu { margin-top: 20px; font-size: 13px; color: var(--muted); }
        .waktu__baris { display: flex; justify-content: space-between; gap: 12px; }
        .waktu__jalur { height: 8px; margin: 6px 0; border-radius: 4px; background: var(--line); overflow: hidden; }
        .waktu__isi { height: 100%; background: var(--blue); }
        .waktu__isi--telat { background: var(--red); }

        .pola-gambar { display: block; margin-bottom: 10px; border: 1px solid var(--line); border-radius: var(--r-sm); }

        .cocokkan { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; margin-top: 14px; }
        .cocokkan .input { width: 140px; }
        .cocokkan.hidden, .aksi-pin .hidden { display: none; }

        .tautan-wa { display: inline-flex; align-items: center; min-height: 24px; color: var(--green); text-decoration: underline; }
        @media (max-width: 767px), (pointer: coarse) { .tautan-wa { min-height: 44px; } }
    </style>
    @endpush

    {{-- Pola kunci dan PIN hanya tampil bagi teknisi, diatur ServisPolicy. --}}
    <div class="susun max-w-4xl mx-auto">

        <section class="panel">
            <div class="panel__head">
                <div>
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="panel__title">{{ $servis->pelanggan }}</h2>
                        <x-status-badge :status="$servis->status" />
                    </div>
                    <p class="mt-2"><span class="kode">{{ $servis->kode_unik }}</span></p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('invoice.show', $servis) }}" class="btn btn--ghost">Lihat nota</a>
                    @can('update', $servis)
                        <a href="{{ route('servis.edit', $servis) }}" class="btn btn--solid">Ubah data</a>
                    @endcan
                </div>
            </div>

            <dl class="rincian">
                <div>
                    <dt>Biaya</dt>
                    <dd class="biaya">{{ $servis->biaya === null ? 'Belum ditentukan' : 'Rp ' . number_format($servis->biaya, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt>Teknisi</dt>
                    <dd>{{ $servis->teknisi ?: 'Belum ditentukan' }}</dd>
                </div>
                <div>
                    <dt>Tanggal masuk</dt>
                    <dd>{{ $servis->tanggal?->translatedFormat('d F Y') ?? '-' }}</dd>
                </div>
            </dl>
        </section>

        <section class="panel">
            <h2 class="panel__title judul-isi">Kerusakan dan pengerjaan</h2>
            <p class="kerusakan">{{ $servis->kerusakan }}</p>

            <dl class="rincian">
                <div>
                    <dt>Perkiraan selesai</dt>
                    <dd>{{ $estimasi?->translatedFormat('d F Y') ?? 'Belum ditentukan' }}</dd>
                </div>
                @if ($durasi !== '')
                    <div>
                        <dt>Lama pengerjaan</dt>
                        <dd>{{ $durasi }}</dd>
                    </div>
                @endif
                @if ($estimasi)
                    <div>
                        <dt>Sisa waktu</dt>
                        <dd @class(['teks-telat' => $terlambat])>
                            @if ($selesai)
                                Sudah selesai
                            @elseif ($terlambat)
                                Terlambat {{ (int) $estimasi->diffInDays(today()) }} hari
                            @elseif ($estimasi->isToday())
                                Jatuh tempo hari ini
                            @else
                                {{ (int) today()->diffInDays($estimasi) }} hari
                            @endif
                        </dd>
                    </div>
                @endif
            </dl>

            @if ($servis->tanggal && $estimasi && ! $selesai)
                @php
                    $totalHari = $servis->tanggal->diffInDays($estimasi);
                    $sudahHari = $servis->tanggal->diffInDays(today());
                    // Estimasi di hari yang sama dengan tanggal masuk (totalHari 0)
                    // langsung penuh begitu harinya tiba.
                    $persen = $totalHari > 0
                        ? (int) max(0, min(100, round(($sudahHari / $totalHari) * 100)))
                        : ($sudahHari >= 0 ? 100 : 0);
                @endphp
                <div class="waktu">
                    <div class="waktu__baris"><span>Waktu terpakai</span><span>{{ $persen }}%</span></div>
                    <div class="waktu__jalur" aria-hidden="true">
                        <div @class(['waktu__isi', 'waktu__isi--telat' => $terlambat]) style="width:{{ $persen }}%"></div>
                    </div>
                    <div class="waktu__baris">
                        <span>{{ $servis->tanggal->translatedFormat('d M Y') }}</span>
                        <span>{{ $estimasi->translatedFormat('d M Y') }}</span>
                    </div>
                </div>
            @endif
        </section>

        <div class="kolom-dua">
            <section class="panel">
                <h2 class="panel__title judul-isi">Pelanggan</h2>
                <dl class="rincian">
                    <div>
                        <dt>Nomor WhatsApp</dt>
                        <dd>
                            @if ($servis->no_wa)
                                <a class="tautan-wa" target="_blank" rel="noopener"
                                   href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $servis->no_wa)) }}">{{ $servis->no_wa }}<span class="sr-only">, buka WhatsApp</span></a>
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Alamat</dt>
                        <dd>{{ $servis->alamat ?: '-' }}</dd>
                    </div>
                </dl>
            </section>

            <section class="panel">
                <h2 class="panel__title judul-isi">Unit</h2>
                <dl class="rincian">
                    <div>
                        <dt>Merk dan tipe</dt>
                        <dd>{{ trim("{$servis->merk_hp} {$servis->tipe_hp}") ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt>Kelengkapan yang ditinggal</dt>
                        <dd>{{ $kelengkapan ? implode(', ', $kelengkapan) : 'Tidak ada' }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        @can('viewCredentials', $servis)
            <div class="kolom-dua">
                <section class="panel">
                    <h2 class="panel__title judul-isi">Pola kunci</h2>
                    @if ($servis->pola_kunci)
                        <canvas id="patternCanvas" width="180" height="180" class="pola-gambar" role="img"
                                aria-label="Pola kunci, urutan titik {{ $servis->pola_kunci }}"></canvas>
                        <p class="text-sm">Urutan titik <strong>{{ $servis->pola_kunci }}</strong></p>
                    @else
                        <p class="teks-redup">Tidak ada pola kunci yang dicatat.</p>
                    @endif
                </section>

                <section class="panel aksi-pin">
                    <h2 class="panel__title judul-isi">PIN perangkat</h2>
                    @if ($servis->hasPin())
                        <p class="text-sm font-semibold" id="pin_display">PIN tersimpan</p>
                        <p class="teks-redup mt-1 mb-4">PIN tidak bisa ditampilkan kembali, hanya bisa dicocokkan.</p>

                        <button type="button" id="pin_toggle_trigger" class="btn btn--ghost" aria-controls="pin_verify_box">
                            <span id="pin_toggle_text">Cocokkan PIN</span>
                        </button>

                        <div id="pin_verify_box" class="cocokkan hidden">
                            <div class="field">
                                <label class="field__label" for="pin_verify_input">PIN dari pelanggan</label>
                                <input class="input" type="password" id="pin_verify_input" inputmode="numeric" maxlength="6"
                                       autocomplete="off" aria-describedby="pin_verify_msg">
                            </div>
                            <button type="button" id="pin_verify_submit" class="btn btn--solid">Cocokkan</button>
                            <button type="button" id="pin_verify_cancel" class="btn btn--ghost">Batal</button>
                        </div>

                        {{-- Di luar kotak di atas, karena kotak itu ditutup setelah
                             PIN cocok dan pesannya harus tetap terbaca. --}}
                        <p id="pin_verify_msg" class="field__hint hidden" role="status"></p>
                    @else
                        <p class="teks-redup">Tidak ada PIN yang dicatat.</p>
                    @endif
                </section>
            </div>
        @endcan

        @include('stok::partials.pemakaian')
    </div>

    @can('viewCredentials', $servis)
        @include('servis::partials.kredensial')
    @endcan
</x-app-layout>
