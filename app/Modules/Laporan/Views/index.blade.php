@php
    $listBulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $periode = ['bulan' => $bulan, 'tahun' => $tahun];
    $rupiah  = static fn (int|float|null $n): string => 'Rp ' . number_format($n ?? 0, 0, ',', '.');
@endphp

<x-app-layout>
    <x-slot name="header">Laporan</x-slot>

    @push('styles')
    <style>
        .laporan-stat-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px 24px; margin: 0; }
        .laporan-stat-grid dt { font-size: 13px; color: var(--muted); }
        .laporan-stat-grid dd { margin: 2px 0 0; font-size: 22px; line-height: 28px; font-weight: 700; font-variant-numeric: tabular-nums; }

        @media (max-width: 720px) {
            .laporan-stat-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .laporan-stat-grid > :first-child { grid-column: 1 / -1; }
        }

        .unduhan { display: flex; flex-wrap: wrap; gap: 8px; }
        .kolom-kerusakan { max-width: 260px; overflow-wrap: anywhere; }
        .tabel tfoot td { border-top: 1px solid var(--line); border-bottom: 0; font-weight: 700; }

        @media (max-width: 1023px) {
            .kolom-kerusakan { max-width: none; }
            .tabel tfoot td { border-top: 0; }
            .tabel tfoot tr { border-top: 1px solid var(--line); }
            .tabel tfoot td:empty { display: none; }
        }
    </style>
    @endpush

    <div class="susun">

        <section class="panel" aria-label="Periode laporan">
            {{-- Dikirim lewat tombol, bukan saat pilihan berubah, supaya
                 daftar bulan bisa dijelajahi dengan tombol panah. --}}
            <form method="GET" action="{{ route('laporan.index') }}" id="filterForm" class="form-grid">
                <div class="field">
                    <label class="field__label" for="laporan-bulan">Bulan</label>
                    <select class="input" name="bulan" id="laporan-bulan">
                        @foreach ($listBulan as $nomor => $nama)
                            <option value="{{ $nomor }}" @selected($bulan == $nomor)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label class="field__label" for="laporan-tahun">Tahun</label>
                    <select class="input" name="tahun" id="laporan-tahun">
                        @foreach ($listTahun as $y)
                            <option value="{{ $y }}" @selected($tahun == $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="btn btn--solid">Terapkan</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2 class="panel__title">{{ $namaBulan }} {{ $tahun }}</h2>
                    <p class="panel__desc">Pendapatan dihitung dari servis yang selesai.</p>
                </div>

                <div class="unduhan">
                    <a href="{{ route('laporan.excel', $periode) }}" class="btn btn--ghost">Unduh Excel</a>
                    <a href="{{ route('laporan.pdf', $periode) }}" class="btn btn--ghost">Unduh PDF</a>
                    <a href="{{ route('laporan.cetak', $periode) }}" class="btn btn--ghost" target="_blank" rel="noopener">Cetak</a>

                    {{-- Ringkasan disimpan sementara selama satu jam. Tombol ini
                         membuangnya, dan memakai POST karena mengubah keadaan
                         server. --}}
                    <form method="POST" action="{{ route('laporan.cache.clear') }}" id="form-segarkan">
                        @csrf
                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <button type="submit" class="btn btn--ghost" title="Hitung ulang dari data terbaru">Segarkan</button>
                    </form>
                </div>
            </div>

            <dl class="laporan-stat-grid">
                <div><dt>Pendapatan</dt><dd>{{ $rupiah($totalPendapatan) }}</dd></div>
                <div><dt>Servis masuk</dt><dd>{{ $totalServis }}</dd></div>
                <div><dt>Menunggu</dt><dd>{{ $totalMenunggu }}</dd></div>
                <div><dt>Proses</dt><dd>{{ $totalProses }}</dd></div>
            </dl>
        </section>

        <section class="panel" aria-label="Daftar servis {{ $namaBulan }} {{ $tahun }}">
            @if ($data->isEmpty())
                <div class="kosong">
                    <strong>Belum ada servis pada {{ $namaBulan }} {{ $tahun }}</strong>
                    Pilih bulan atau tahun lain di atas.
                </div>
            @else
                <div class="tabel-wrap">
                    <table class="tabel tabel--tumpuk">
                        <thead>
                            <tr>
                                <th scope="col">Servis</th>
                                <th scope="col">Pelanggan</th>
                                <th scope="col">Kerusakan</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="angka">Biaya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($data as $item)
                                <tr>
                                    <td class="utama">
                                        <span class="kode">{{ $item->kode_unik }}</span>
                                        <div class="teks-redup mt-1">{{ $item->created_at->translatedFormat('d M Y') }}</div>
                                    </td>
                                    <td data-label="Pelanggan" class="font-semibold"><div class="sel-teks potong-2">{{ $item->pelanggan }}</div></td>
                                    <td data-label="Kerusakan"><div class="kolom-kerusakan">{{ Str::limit($item->kerusakan, 90) }}</div></td>
                                    <td data-label="Status"><x-status-badge :status="$item->status" /></td>
                                    <td data-label="Biaya" class="angka">{{ $item->biaya === null ? '-' : $rupiah($item->biaya) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4">Total pendapatan dari servis selesai</td>
                                <td class="angka">{{ $rupiah($totalPendapatan) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </section>

    </div>
</x-app-layout>
