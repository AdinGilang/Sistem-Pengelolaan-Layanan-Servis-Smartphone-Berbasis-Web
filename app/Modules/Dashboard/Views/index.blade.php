@php
    $belumSelesai = $ringkasan['menunggu'] + $ringkasan['proses'];
    $angka = static fn (int $n): string => number_format($n, 0, ',', '.');
@endphp

<x-app-layout>
    <x-slot name="header">Dashboard</x-slot>

    @push('styles')
    <style>
        .status-baris {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            border-top: 1px solid var(--line);
        }

        .status-baris a {
            display: grid;
            justify-items: start;
            gap: 6px;
            padding: 16px 8px 4px 16px;
            border-left: 1px solid var(--line);
            color: var(--navy);
        }

        .status-baris a:first-child { padding-left: 0; border-left: 0; }
        .status-baris__angka { font-size: 28px; font-weight: 700; line-height: 34px; font-variant-numeric: tabular-nums; }
        .status-baris a:hover .status-baris__angka { color: var(--blue); }

        .dasbor-kolom { display: grid; gap: 20px; }
        @media (min-width: 1024px) {
            .dasbor-kolom { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        .daftar { margin: 0; padding: 0; list-style: none; }
        .daftar li { border-top: 1px solid var(--line); }

        .daftar a {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            min-height: 64px;
            padding: 10px 0;
            color: var(--text);
        }

        .daftar a:hover .daftar__nama { color: var(--blue); }
        .daftar__isi { min-width: 0; }
        .daftar__nama { font-size: 14px; font-weight: 600; transition: color var(--cepat) var(--ease); }
        .daftar__ket { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; margin-top: 4px; }
        .daftar__nilai { flex-shrink: 0; font-size: 14px; font-weight: 600; text-align: right; }
        .daftar__nilai--telat { color: var(--red); }
    </style>
    @endpush

    <div class="susun">

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2 class="panel__title">
                        {{ $belumSelesai > 0 ? $angka($belumSelesai) . ' unit belum selesai' : 'Tidak ada unit yang menunggu' }}
                    </h2>
                    <p class="panel__desc">{{ $angka($ringkasan['total']) }} servis tercatat seluruhnya.</p>
                </div>
                @can('create', \App\Modules\Servis\Models\Servis::class)
                    <a href="{{ route('servis.create') }}" class="btn btn--solid">Tambah servis</a>
                @endcan
            </div>

            <div class="status-baris">
                @foreach (['Menunggu' => 'menunggu', 'Proses' => 'proses', 'Selesai' => 'selesai'] as $status => $kunci)
                    <a href="{{ route('servis.index', ['status' => $status]) }}">
                        <x-status-badge :status="$status" />
                        <span class="status-baris__angka">{{ $angka($ringkasan[$kunci]) }}<span class="sr-only"> unit, buka daftarnya</span></span>
                    </a>
                @endforeach
            </div>
        </section>

        <div class="dasbor-kolom">
            <section class="panel" id="terlambat">
                <div class="panel__head">
                    <div>
                        <h2 class="panel__title">Lewat estimasi</h2>
                        <p class="panel__desc">
                            @if ($jumlahTerlambat === 0)
                                Semua servis berjalan masih dalam estimasi.
                            @elseif ($jumlahTerlambat > $terlambat->count())
                                {{ $angka($jumlahTerlambat) }} unit, ditampilkan {{ $terlambat->count() }} yang paling lama.
                            @else
                                {{ $angka($jumlahTerlambat) }} unit perlu dikabari ke pelanggan.
                            @endif
                        </p>
                    </div>
                </div>

                @if ($terlambat->isNotEmpty())
                    <ul class="daftar">
                        @foreach ($terlambat as $item)
                            <li>
                                <a href="{{ route('servis.show', $item) }}">
                                    <span class="daftar__isi">
                                        <span class="daftar__nama potong-2">{{ $item->pelanggan }}</span>
                                        <span class="daftar__ket teks-redup">
                                            <span class="kode">{{ $item->kode_unik }}</span>
                                            {{ trim("{$item->merk_hp} {$item->tipe_hp}") }}
                                        </span>
                                    </span>
                                    <span class="daftar__nilai daftar__nilai--telat">{{ (int) $item->estimasi_selesai->diffInDays(today()) }} hari</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="panel" id="perlu-dibeli">
                <div class="panel__head">
                    <div>
                        <h2 class="panel__title">Perlu dibeli</h2>
                        <p class="panel__desc">
                            {{ $perluDibeli->isEmpty() ? 'Semua stok masih di atas batas minimum.' : 'Stok habis atau sudah menyentuh batas minimum.' }}
                        </p>
                    </div>
                    <a href="{{ route('stok.index') }}" class="btn btn--ghost">Buka stok</a>
                </div>

                @if ($perluDibeli->isNotEmpty())
                    <ul class="daftar">
                        @foreach ($perluDibeli as $barang)
                            <li>
                                <a href="{{ route('stok.show', $barang) }}">
                                    <span class="daftar__isi">
                                        <span class="daftar__nama potong-2">{{ $barang->nama }}</span>
                                        <span class="daftar__ket teks-redup">
                                            <span class="kode">{{ $barang->kode }}</span>
                                            minimum {{ $barang->stok_minimum }} {{ $barang->satuan }}
                                        </span>
                                    </span>
                                    <span class="daftar__nilai">
                                        <span class="badge badge--{{ $barang->kondisi() }}">{{ $barang->stok === 0 ? 'Habis' : "Sisa {$barang->stok}" }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">Servis terbaru</h2>
                <a href="{{ route('servis.index') }}" class="btn btn--ghost">Lihat semua</a>
            </div>

            @if ($servisTerbaru->isEmpty())
                <p class="kosong">Belum ada data servis yang tercatat.</p>
            @else
                <ul class="daftar">
                    @foreach ($servisTerbaru as $item)
                        <li>
                            <a href="{{ route('servis.show', $item) }}">
                                <span class="daftar__isi">
                                    <span class="daftar__nama potong-2">{{ $item->pelanggan }}</span>
                                    <span class="daftar__ket teks-redup">
                                        <span class="kode">{{ $item->kode_unik }}</span>
                                        {{ Str::limit($item->kerusakan, 60, '...') }}
                                    </span>
                                </span>
                                <x-status-badge :status="$item->status" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

    </div>
</x-app-layout>
