<x-app-layout>
    <x-slot name="header">Statistik</x-slot>

    @push('styles')
    <style>
        .statistik-filter { display: flex; align-items: flex-end; gap: 10px; }
        .statistik-filter .input { width: 120px; }

        .statistik-stat-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin: 0; }
        .statistik-stat-grid > div { padding: 0 20px; border-left: 1px solid var(--line); }
        .statistik-stat-grid > div:first-child { padding-left: 0; border-left: 0; }
        .statistik-stat-grid dt { font-size: 14px; color: var(--muted); }
        .statistik-stat-grid dd { margin: 4px 0 0; }
        .statistik-stat-grid .nilai { font-size: 22px; font-weight: 700; line-height: 1.3; color: var(--navy); }

        .statistik-chart-row { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(0, 1fr); gap: 20px; }

        /* Tinggi dikunci di pembungkus. Chart.js mengisi ruang ini penuh,
           jadi bentuk grafik tidak ikut berubah saat lebar layar berubah. */
        .grafik { position: relative; width: 100%; height: 280px; }
        .grafik canvas { position: absolute; inset: 0; }

        .donat { position: relative; width: 200px; height: 200px; margin: 6px auto 20px; }
        .donat canvas { position: absolute; inset: 0; }
        .donat__tengah { position: absolute; inset: 0; display: grid; place-content: center; text-align: center; pointer-events: none; }
        .donat__tengah strong { font-size: 28px; line-height: 1.1; color: var(--navy); }

        .legenda { margin: 0; padding: 0; list-style: none; }
        .legenda li { display: flex; align-items: center; gap: 10px; padding: 9px 0; border-top: 1px solid var(--line); font-size: 14px; }
        .legenda i { width: 12px; height: 12px; border-radius: 3px; flex-shrink: 0; }
        .legenda strong { margin-left: auto; }
        .legenda .persen { width: 44px; text-align: right; color: var(--muted); font-variant-numeric: tabular-nums; }

        .tabel-data { padding-top: 10px; padding-bottom: 10px; }
        .tabel-data .tabel { margin: 6px 0 10px; }
        .tabel-data summary { display: flex; align-items: center; min-height: 44px; font-size: 14px; font-weight: 600; color: var(--blue); }

        @media (max-width: 1000px) {
            .statistik-chart-row { grid-template-columns: minmax(0, 1fr); }
        }

        @media (max-width: 720px) {
            .statistik-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px 16px; }
            .statistik-stat-grid > div { padding: 0; border-left: 0; }
            .statistik-stat-grid .nilai { font-size: 18px; }
            .grafik { height: 230px; }
        }
    </style>
    @endpush

    @php $kosong = $totalTahunIni === 0; @endphp

    <div class="susun">

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2 class="panel__title">Ringkasan tahun {{ $tahun }}</h2>
                    <p class="panel__desc">Dihitung dari tanggal data servis dibuat.</p>
                </div>
                <form method="GET" action="{{ route('statistik.index') }}" class="statistik-filter">
                    <div class="field">
                        <label for="filter-tahun" class="field__label">Tahun</label>
                        <select name="tahun" id="filter-tahun" class="input">
                            @foreach ($listTahun as $y)
                                <option value="{{ $y }}" @selected($tahun == $y)>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn--ghost">Terapkan</button>
                </form>
            </div>

            <dl class="statistik-stat-grid">
                <div>
                    <dt>Servis masuk</dt>
                    <dd class="nilai">{{ number_format($totalTahunIni, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt>Servis selesai</dt>
                    <dd class="nilai">{{ number_format($totalSelesai, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt>Rata-rata per bulan</dt>
                    <dd class="nilai">{{ str_replace('.', ',', (string) $rataPerBulan) }}</dd>
                </div>
                <div>
                    <dt>Pendapatan</dt>
                    <dd class="nilai">Rp {{ number_format($totalPendapatan, 0, ',', '.') }}</dd>
                </div>
            </dl>
        </section>

        @if ($kosong)
            <section class="panel">
                <div class="kosong">
                    <strong>Belum ada servis pada tahun {{ $tahun }}</strong>
                    Pilih tahun lain, atau tunggu sampai ada data servis yang dicatat.
                </div>
            </section>
        @else
            <div class="statistik-chart-row">
                <section class="panel">
                    <div class="panel__head">
                        <div>
                            <h2 class="panel__title">Servis masuk per bulan</h2>
                            <p class="panel__desc">Terbanyak pada {{ $puncakServis['bulan'] }}, {{ $puncakServis['nilai'] }} servis.</p>
                        </div>
                    </div>
                    <div class="grafik">
                        <canvas id="chartServis" role="img"
                                aria-label="Grafik garis servis masuk per bulan tahun {{ $tahun }}. Angkanya ada di tabel di bawah."></canvas>
                    </div>
                </section>

                <section class="panel">
                    <h2 class="panel__title">Status servis</h2>
                    <div class="donat">
                        <canvas id="chartStatus" role="img" aria-label="Grafik lingkaran pembagian status servis tahun {{ $tahun }}"></canvas>
                        <div class="donat__tengah" aria-hidden="true">
                            <strong>{{ number_format($totalTahunIni, 0, ',', '.') }}</strong>
                            <span class="teks-redup">servis</span>
                        </div>
                    </div>
                    {{-- Warna sama dengan WARNA di resources/js/statistik.js. --}}
                    <ul class="legenda">
                        @foreach (['#b45309', '#6d28d9', '#15803d'] as $i => $warna)
                            <li>
                                <i style="background:{{ $warna }}" aria-hidden="true"></i>
                                {{ $statusLabels[$i] }}
                                <strong>{{ $statusData[$i] }}</strong>
                                <span class="persen">{{ round($statusData[$i] / $totalTahunIni * 100) }}%</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <section class="panel">
                <div class="panel__head">
                    <div>
                        <h2 class="panel__title">Pendapatan per bulan</h2>
                        <p class="panel__desc">
                            Hanya servis berstatus Selesai.
                            @if ($puncakPendapatan['nilai'] > 0)
                                Tertinggi pada {{ $puncakPendapatan['bulan'] }}, Rp {{ number_format($puncakPendapatan['nilai'], 0, ',', '.') }}.
                            @endif
                        </p>
                    </div>
                </div>
                @if ($totalPendapatan > 0)
                    <div class="grafik">
                        <canvas id="chartPendapatan" role="img"
                                aria-label="Grafik batang pendapatan per bulan tahun {{ $tahun }}. Angkanya ada di tabel di bawah."></canvas>
                    </div>
                @else
                    <div class="kosong">
                        <strong>Belum ada pendapatan</strong>
                        Pendapatan muncul setelah servis berstatus Selesai dan biayanya diisi.
                    </div>
                @endif
            </section>

            <details class="panel tabel-data">
                <summary>Lihat angka dalam tabel</summary>
                <table class="tabel">
                    <thead>
                        <tr>
                            <th scope="col">Bulan</th>
                            <th scope="col" class="angka">Servis masuk</th>
                            <th scope="col" class="angka">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($labels as $i => $bulan)
                            @continue($i >= $bulanTerakhir)
                            <tr>
                                <td>{{ $bulan }}</td>
                                <td class="angka">{{ $dataServis[$i] }}</td>
                                <td class="angka">Rp {{ number_format($dataPendapatan[$i], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @endif
    </div>

    @php
        $dataGrafik = compact('labels', 'dataServis', 'dataPendapatan', 'statusLabels', 'statusData', 'bulanTerakhir');
    @endphp
    <script type="application/json" id="statistik-data">@json($dataGrafik)</script>

    @push('scripts')
        @vite('resources/js/statistik.js')
    @endpush
</x-app-layout>
