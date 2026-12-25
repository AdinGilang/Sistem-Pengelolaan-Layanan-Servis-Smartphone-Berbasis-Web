<x-app-layout>
    <x-slot name="header">Stok Barang</x-slot>

    <div class="susun">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2 class="panel__title">
                    @if ($ringkasan['jenis'] === 0)
                        Belum ada barang
                    @elseif ($ringkasan['habis'] + $ringkasan['menipis'] === 0)
                        Semua stok aman
                    @else
                        {{ $ringkasan['habis'] + $ringkasan['menipis'] }} barang perlu dibeli
                    @endif
                </h2>
                <p class="panel__desc">
                    {{ $ringkasan['jenis'] }} jenis barang, {{ $ringkasan['habis'] }} habis, {{ $ringkasan['menipis'] }} menipis.
                    Nilai persediaan Rp {{ number_format($ringkasan['nilai'], 0, ',', '.') }} menurut harga beli terakhir.
                </p>
            </div>

            @can('create', \App\Modules\Stok\Models\Barang::class)
                <a href="{{ route('stok.create') }}" class="btn btn--solid">Tambah barang</a>
            @endcan
        </div>

        <form method="GET" action="{{ route('stok.index') }}" class="form-grid" role="search">
            <div class="field">
                <label class="field__label" for="search">Cari barang</label>
                <input class="input" type="search" id="search" name="search" maxlength="100"
                       value="{{ $filter['search'] ?? '' }}" placeholder="Nama, kode, atau rak">
            </div>
            <div class="field">
                <label class="field__label" for="kategori">Kategori</label>
                <select class="input" id="kategori" name="kategori">
                    <option value="">Semua kategori</option>
                    @foreach (\App\Modules\Stok\Models\Barang::KATEGORI as $kategori)
                        <option value="{{ $kategori }}" @selected(($filter['kategori'] ?? '') === $kategori)>{{ $kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label class="field__label" for="kondisi">Kondisi stok</label>
                <select class="input" id="kondisi" name="kondisi">
                    <option value="">Semua kondisi</option>
                    @foreach (\App\Modules\Stok\Models\Barang::KONDISI as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(($filter['kondisi'] ?? '') === $nilai)>{{ $label }}</option>
                    @endforeach
                    <option value="arsip" @selected(($filter['kondisi'] ?? '') === 'arsip')>Diarsipkan</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn btn--ghost">Terapkan</button>
                @if ($filter)
                    <a href="{{ route('stok.index') }}" class="btn btn--ghost">Hapus filter</a>
                @endif
            </div>
        </form>
    </section>

    <section class="panel" aria-label="Daftar barang">
        @if ($daftar->isEmpty())
            <div class="kosong">
                @if ($filter)
                    <strong>Tidak ada barang yang cocok</strong>
                    Ubah kata kunci atau <a class="text-blue-600 underline" href="{{ route('stok.index') }}">hapus filter</a>.
                @else
                    <strong>Rak masih kosong</strong>
                    Barang yang dicatat di sini bisa dipilih saat mengisi sparepart servis.
                @endif
            </div>
        @else
            <div class="tabel-wrap">
                <table class="tabel tabel--tumpuk">
                    <thead>
                        <tr>
                            <th scope="col">Barang</th>
                            <th scope="col">Kondisi</th>
                            <th scope="col" class="angka">Stok</th>
                            <th scope="col" class="angka">Minimum</th>
                            <th scope="col" class="angka">Harga jual</th>
                            <th scope="col">Rak</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($daftar as $barang)
                            <tr>
                                <td class="utama"><div class="max-w-md break-words">
                                    @if ($barang->trashed())
                                        <span class="font-semibold">{{ $barang->nama }}</span>
                                    @else
                                        <a href="{{ route('stok.show', $barang) }}" class="tautan-sel font-semibold text-blue-600 hover:underline">{{ $barang->nama }}</a>
                                    @endif
                                    <div class="mt-1 flex flex-wrap items-center gap-2 teks-redup">
                                        <span class="kode">{{ $barang->kode }}</span>
                                        <span>{{ $barang->kategori }}@if ($barang->kompatibel), {{ $barang->kompatibel }}@endif</span>
                                    </div>
                                </div></td>
                                <td data-label="Kondisi">
                                    @if ($barang->trashed())
                                        @can('restore', $barang)
                                            <form method="POST" action="{{ route('stok.restore', $barang->id) }}">
                                                @csrf
                                                <button type="submit" class="btn btn--ghost" aria-label="Pulihkan {{ $barang->nama }}">Pulihkan</button>
                                            </form>
                                        @else
                                            <span class="badge badge--netral">Diarsipkan</span>
                                        @endcan
                                    @else
                                        <x-stok::kondisi :barang="$barang" />
                                    @endif
                                </td>
                                <td class="angka" data-label="Stok"><span><strong>{{ $barang->stok }}</strong> {{ $barang->satuan }}</span></td>
                                <td class="angka" data-label="Minimum">{{ $barang->stok_minimum }}</td>
                                <td class="angka" data-label="Harga jual">Rp {{ number_format($barang->harga_jual, 0, ',', '.') }}</td>
                                <td data-label="Rak">{{ $barang->lokasi ?: '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($daftar->hasPages())
                <div class="mt-5">{{ $daftar->links() }}</div>
            @endif
        @endif
    </section>
    </div>
</x-app-layout>
