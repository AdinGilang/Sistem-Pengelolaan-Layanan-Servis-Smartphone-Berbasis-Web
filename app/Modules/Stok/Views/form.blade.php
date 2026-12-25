@php
    use App\Modules\Stok\Models\Barang;

    $baru = ! $barang->exists;
@endphp

<x-app-layout>
    <x-slot name="header">{{ $baru ? 'Tambah Barang' : 'Ubah Barang' }}</x-slot>
    <x-slot name="backTo">{{ $baru ? route('stok.index') : route('stok.show', $barang) }}</x-slot>

    <form method="POST" action="{{ $baru ? route('stok.store') : route('stok.update', $barang) }}" class="susun max-w-3xl">
        @csrf
        @unless ($baru)
            @method('PUT')
        @endunless

        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">Data barang</h2>
            </div>

            <div class="form-grid">
                <x-stok::field name="nama" label="Nama barang" wajib class="col-span-full">
                    <input class="input" id="nama" name="nama" required maxlength="150" value="{{ old('nama', $barang->nama) }}"
                           placeholder="LCD Redmi Note 12" @error('nama') aria-invalid="true" aria-describedby="nama-error" @enderror>
                </x-stok::field>

                <x-stok::field name="kategori" label="Kategori" wajib>
                    <select class="input" id="kategori" name="kategori" required @error('kategori') aria-invalid="true" aria-describedby="kategori-error" @enderror>
                        <option value="">Pilih kategori</option>
                        @foreach (Barang::KATEGORI as $kategori)
                            <option value="{{ $kategori }}" @selected(old('kategori', $barang->kategori) === $kategori)>{{ $kategori }}</option>
                        @endforeach
                    </select>
                </x-stok::field>

                <x-stok::field name="kode" label="Kode barang" hint="{{ $baru ? 'Kosongkan untuk kode otomatis.' : 'Kosongkan untuk tetap memakai kode lama.' }}">
                    <input class="input" id="kode" name="kode" maxlength="30" autocapitalize="characters" value="{{ old('kode', $barang->kode) }}"
                           aria-describedby="kode-hint" @error('kode') aria-invalid="true" @enderror>
                </x-stok::field>

                <x-stok::field name="kompatibel" label="Cocok untuk tipe HP">
                    <input class="input" id="kompatibel" name="kompatibel" maxlength="150" value="{{ old('kompatibel', $barang->kompatibel) }}" placeholder="Redmi Note 12, 12 4G">
                </x-stok::field>

                <x-stok::field name="lokasi" label="Lokasi rak">
                    <input class="input" id="lokasi" name="lokasi" maxlength="60" value="{{ old('lokasi', $barang->lokasi) }}" placeholder="Laci A2">
                </x-stok::field>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <h2 class="panel__title">Harga dan stok</h2>
            </div>

            <div class="form-grid">
                <x-stok::field name="harga_beli" label="Harga beli per satuan (Rp)" wajib>
                    <input class="input" type="number" inputmode="numeric" min="0" id="harga_beli" name="harga_beli" required value="{{ old('harga_beli', $barang->harga_beli) }}" @error('harga_beli') aria-invalid="true" aria-describedby="harga_beli-error" @enderror>
                </x-stok::field>

                <x-stok::field name="harga_jual" label="Harga jual per satuan (Rp)" wajib>
                    <input class="input" type="number" inputmode="numeric" min="0" id="harga_jual" name="harga_jual" required value="{{ old('harga_jual', $barang->harga_jual) }}" @error('harga_jual') aria-invalid="true" aria-describedby="harga_jual-error" @enderror>
                </x-stok::field>

                <x-stok::field name="satuan" label="Satuan" wajib>
                    <select class="input" id="satuan" name="satuan" required>
                        @foreach (Barang::SATUAN as $satuan)
                            <option value="{{ $satuan }}" @selected(old('satuan', $barang->satuan) === $satuan)>{{ $satuan }}</option>
                        @endforeach
                    </select>
                </x-stok::field>

                <x-stok::field name="stok_minimum" label="Stok minimum" wajib hint="Barang ditandai menipis saat stoknya sampai angka ini.">
                    <input class="input" type="number" inputmode="numeric" min="0" id="stok_minimum" name="stok_minimum" required value="{{ old('stok_minimum', $barang->stok_minimum) }}" aria-describedby="stok_minimum-hint" @error('stok_minimum') aria-invalid="true" @enderror>
                </x-stok::field>

                @if ($baru)
                    <x-stok::field name="stok_awal" label="Stok awal" hint="Jumlah yang ada di rak sekarang.">
                        <input class="input" type="number" inputmode="numeric" min="0" id="stok_awal" name="stok_awal" value="{{ old('stok_awal', 0) }}" aria-describedby="stok_awal-hint" @error('stok_awal') aria-invalid="true" @enderror>
                    </x-stok::field>
                @endif
            </div>

            <div class="form-actions">
                <a href="{{ $baru ? route('stok.index') : route('stok.show', $barang) }}" class="btn btn--ghost">Batal</a>
                <button type="submit" class="btn btn--solid">{{ $baru ? 'Simpan barang' : 'Simpan perubahan' }}</button>
            </div>
        </section>
    </form>
</x-app-layout>
