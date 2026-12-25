<x-app-layout>
    <x-slot name="header">Data Servis</x-slot>

    @push('styles')
    <style>
        .cari { position: relative; }
        .cari .input { padding-left: 42px; padding-right: 48px; }

        .cari__ikon {
            position: absolute;
            top: 14px;
            left: 14px;
            width: 16px;
            height: 16px;
            color: var(--muted);
            pointer-events: none;
        }

        .cari .btn-ikon { position: absolute; top: 0; right: 0; width: 44px; height: 44px; }

        /* Kelas .hidden bawaan Tailwind kalah urutan dari display pada
           .btn-ikon, jadi ditegaskan di sini. */
        .cari .hidden { display: none; }

        .hasil-baris { min-height: 20px; margin: 4px 0 0; }

        .aksi { display: flex; gap: 4px; }
        .sel-aksi { width: 1%; }
        .tautan-wa { display: inline-flex; align-items: center; color: var(--green); }
        .tautan-wa:hover { text-decoration: underline; }

        @media (max-width: 1023px), (pointer: coarse) {
            .tautan-wa { min-height: 44px; }
        }

        @media (max-width: 1023px) {
            .aksi { margin-left: -13px; }
            .sel-aksi { width: auto; }
            #pagination-wrapper :is(a, span) { min-height: 44px; }
        }
    </style>
    @endpush

    <div class="susun">

        <section class="panel" aria-label="Pencarian">
            <div class="panel__head">
                <div>
                    @can('create', \App\Modules\Servis\Models\Servis::class)
                        <p class="panel__desc">Cari nama pelanggan, kode servis, merk, atau tipe HP.</p>
                    @else
                        <p class="panel__desc">Akun pemilik hanya bisa melihat data, tidak mengubahnya.</p>
                    @endcan
                    <p class="hasil-baris teks-redup" aria-live="polite">
                        <span id="search-hint" class="hidden">Mencari...</span>
                        {{-- Isi hasil-info ikut ditimpa skrip live-search. --}}
                        <span id="hasil-info">
                            @if (filled(request('search')))
                                Hasil pencarian <strong>{{ request('search') }}</strong>{{ filled(request('status')) ? ', status ' . request('status') : '' }}: {{ $servis->total() }} data ditemukan
                            @elseif (filled(request('status')))
                                Status {{ request('status') }}: {{ $servis->total() }} data ditemukan
                            @endif
                        </span>
                    </p>
                </div>
                @can('create', \App\Modules\Servis\Models\Servis::class)
                    <a href="{{ route('servis.create') }}" class="btn btn--solid">Tambah servis</a>
                @endcan
            </div>

            {{-- Tetap form GET sungguhan supaya pencarian jalan tanpa
                 JavaScript. Skrip live-search mencegatnya bila aktif. --}}
            <form id="filter-form" method="GET" action="{{ route('servis.index') }}" class="form-grid" role="search">
                <div class="field">
                    <label class="field__label" for="live-search">Cari data servis</label>
                    <div class="cari">
                        <svg id="search-icon" class="cari__ikon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                        </svg>
                        <svg id="search-spinner" class="cari__ikon hidden animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="10" stroke="var(--line)" stroke-width="3"/>
                            <path d="M12 2a10 10 0 0 1 10 10" stroke="var(--blue)" stroke-width="3" stroke-linecap="round"/>
                        </svg>
                        <input class="input" id="live-search" name="search" type="text" maxlength="100" autocomplete="off"
                               value="{{ request('search') }}" placeholder="Budi, SRV-2026, Redmi">
                        <button id="clear-search" type="button" class="btn-ikon {{ request('search') ? '' : 'hidden' }}"
                                aria-label="Bersihkan pencarian">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                                 stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>
                </div>

                <div class="field">
                    <label class="field__label" for="filter-status">Status</label>
                    <select class="input" name="status" id="filter-status">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="btn btn--ghost">Terapkan</button>
                    <a href="{{ route('servis.index') }}" class="btn btn--ghost">Atur ulang</a>
                </div>
            </form>
        </section>

        <section class="panel" aria-label="Daftar servis">
            <div class="tabel-wrap" id="table-wrapper">
                <table class="tabel tabel--tumpuk">
                    <thead>
                        <tr>
                            <th scope="col">Servis</th>
                            <th scope="col">Pelanggan</th>
                            <th scope="col">Unit</th>
                            <th scope="col">Teknisi</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody id="table-body">
                        @forelse ($servis as $s)
                            <tr>
                                <td class="utama">
                                    <span class="kode">{{ $s->kode_unik }}</span>
                                    <div class="teks-redup mt-1">{{ $s->tanggal?->format('d/m/Y') ?? '-' }}</div>
                                </td>

                                <td data-label="Pelanggan">
                                    <div class="sel-teks">
                                        <div class="font-semibold potong-2">{{ $s->pelanggan }}</div>
                                        @if ($s->no_wa)
                                            <a class="tautan-wa" target="_blank" rel="noopener"
                                               href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/\D/', '', $s->no_wa)) }}">{{ $s->no_wa }}<span class="sr-only">, buka WhatsApp</span></a>
                                        @endif
                                        @if ($s->alamat)
                                            <div class="teks-redup potong-2">{{ $s->alamat }}</div>
                                        @endif
                                    </div>
                                </td>

                                <td data-label="Unit"><div class="sel-teks potong-2">{{ trim("{$s->merk_hp} {$s->tipe_hp}") ?: '-' }}</div></td>
                                <td data-label="Teknisi"><div class="sel-teks potong-2">{{ $s->teknisi ?: '-' }}</div></td>
                                <td data-label="Status"><x-status-badge :status="$s->status" /></td>

                                <td class="sel-aksi">
                                    <div class="aksi">
                                        <a href="{{ route('servis.show', $s->id) }}" class="btn-ikon" title="Lihat detail" aria-label="Lihat detail {{ $s->kode_unik }}">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        </a>
                                        <a href="{{ route('invoice.show', $s->id) }}" class="btn-ikon" title="Lihat nota" aria-label="Lihat nota {{ $s->kode_unik }}">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                 stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                                <path d="M14 2v6h6"/><path d="M9 15h6"/><path d="M9 11h6"/>
                                            </svg>
                                        </a>

                                        @can('update', $s)
                                            <a href="{{ route('servis.edit', $s->id) }}" class="btn-ikon" title="Ubah data" aria-label="Ubah data {{ $s->kode_unik }}">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/>
                                                </svg>
                                            </a>
                                        @endcan

                                        @can('delete', $s)
                                            <form action="{{ route('servis.destroy', $s->id) }}" method="POST"
                                                  data-konfirmasi="Hapus data servis {{ $s->kode_unik }}? Data masih dapat dipulihkan dari basis data.">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-ikon btn-ikon--hapus" title="Hapus data" aria-label="Hapus data {{ $s->kode_unik }}">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                                        <path d="M10 11v6"/><path d="M14 11v6"/>
                                                    </svg>
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="utama">
                                    <div class="kosong">
                                        @if (filled(request('search')) || filled(request('status')))
                                            <strong>Tidak ada data servis yang cocok dengan pencarian Anda.</strong>
                                            <a href="{{ route('servis.index') }}" class="btn btn--ghost mt-3">Hapus pencarian dan filter</a>
                                        @else
                                            <strong>Belum ada data servis yang tercatat.</strong>
                                            @can('create', \App\Modules\Servis\Models\Servis::class)
                                                <a href="{{ route('servis.create') }}" class="btn btn--ghost mt-3">Tambah data servis pertama</a>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-5" id="pagination-wrapper">
                {{ $servis->links() }}
            </div>
        </section>

    </div>

    @include('servis::partials.live-search')
</x-app-layout>
