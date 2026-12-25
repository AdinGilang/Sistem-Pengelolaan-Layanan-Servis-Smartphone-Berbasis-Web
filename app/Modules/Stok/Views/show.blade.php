<x-app-layout>
    <x-slot name="header">Detail Barang</x-slot>
    <x-slot name="backTo">{{ route('stok.index') }}</x-slot>

    <div class="susun">
    <section class="panel">
        <div class="panel__head">
            <div class="min-w-0">
                <h2 class="panel__title">{{ $barang->nama }}</h2>
                <div class="mt-2 flex flex-wrap items-center gap-2 teks-redup">
                    <span class="kode">{{ $barang->kode }}</span>
                    <x-stok::kondisi :barang="$barang" />
                    <span>{{ $barang->kategori }}@if ($barang->kompatibel), cocok untuk {{ $barang->kompatibel }}@endif</span>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                @can('update', $barang)
                    <a href="{{ route('stok.edit', $barang) }}" class="btn btn--ghost">Ubah data</a>
                @endcan
                @can('delete', $barang)
                    @if ($barang->stok === 0)
                        <form method="POST" action="{{ route('stok.destroy', $barang) }}"
                              data-konfirmasi="Pindahkan {{ $barang->nama }} ke arsip? Riwayat stoknya tetap tersimpan.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn--danger">Arsipkan</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>

        <dl class="form-grid">
            <div>
                <dt class="teks-redup">Stok sekarang</dt>
                <dd class="text-2xl font-bold tabular-nums">{{ $barang->stok }} <span class="text-base font-normal">{{ $barang->satuan }}</span></dd>
                <dd class="teks-redup">Minimum {{ $barang->stok_minimum }}</dd>
            </div>
            <div>
                <dt class="teks-redup">Harga beli terakhir</dt>
                <dd class="text-lg tabular-nums">Rp {{ number_format($barang->harga_beli, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="teks-redup">Harga jual</dt>
                <dd class="text-lg tabular-nums">Rp {{ number_format($barang->harga_jual, 0, ',', '.') }}</dd>
            </div>
            <div>
                <dt class="teks-redup">Lokasi rak</dt>
                <dd class="text-lg">{{ $barang->lokasi ?: '-' }}</dd>
            </div>
        </dl>
    </section>

    @can('update', $barang)
        <section class="panel" x-data="{ jenis: @js(old('jenis', 'masuk')) }">
            <div class="panel__head">
                <div>
                    <h2 class="panel__title">Catat perubahan stok</h2>
                    <p class="panel__desc">Sparepart untuk servis dicatat dari halaman servisnya, bukan di sini.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('stok.mutasi.store', $barang) }}">
                @csrf
                <div class="form-grid">
                    <x-stok::field name="jenis" label="Jenis perubahan" wajib>
                        <select class="input" id="jenis" name="jenis" x-model="jenis">
                            <option value="masuk" @selected(old('jenis') === 'masuk')>Barang masuk</option>
                            <option value="keluar" @selected(old('jenis') === 'keluar')>Barang keluar</option>
                            <option value="opname" @selected(old('jenis') === 'opname')>Stok opname</option>
                        </select>
                    </x-stok::field>

                    <div class="field">
                        <label class="field__label" for="jumlah" x-text="jenis === 'opname' ? 'Jumlah hasil hitung di rak' : 'Jumlah'">Jumlah</label>
                        <input class="input" type="number" inputmode="numeric" min="0" id="jumlah" name="jumlah" required value="{{ old('jumlah') }}" @error('jumlah') aria-invalid="true" aria-describedby="jumlah-error" @enderror>
                        @error('jumlah') <p class="field__error" id="jumlah-error">{{ $message }}</p> @enderror
                    </div>

                    <x-stok::field name="harga_beli" label="Harga beli per satuan (Rp)" x-show="jenis === 'masuk'" hint="Kosongkan bila harganya sama.">
                        <input class="input" type="number" inputmode="numeric" min="0" id="harga_beli" name="harga_beli" value="{{ old('harga_beli') }}"
                               placeholder="{{ $barang->harga_beli }}" aria-describedby="harga_beli-hint" :disabled="jenis !== 'masuk'">
                    </x-stok::field>

                    <x-stok::field name="keterangan" label="Keterangan" hint="Barang keluar dan stok opname wajib diberi alasan.">
                        <input class="input" id="keterangan" name="keterangan" maxlength="200" value="{{ old('keterangan') }}"
                               aria-describedby="keterangan-hint" :required="jenis !== 'masuk'" @error('keterangan') aria-invalid="true" @enderror>
                    </x-stok::field>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn--solid">Simpan perubahan stok</button>
                </div>
            </form>
        </section>
    @endcan

    <section class="panel">
        <div class="panel__head">
            <h2 class="panel__title">Riwayat stok</h2>
        </div>

        @if ($mutasi->isEmpty())
            <div class="kosong"><strong>Belum ada perubahan stok</strong>Barang masuk pertama akan muncul di sini.</div>
        @else
            <div class="tabel-wrap">
                <table class="tabel tabel--tumpuk">
                    <thead>
                        <tr>
                            <th scope="col">Waktu</th>
                            <th scope="col">Perubahan</th>
                            <th scope="col" class="angka">Jumlah</th>
                            <th scope="col" class="angka">Sisa</th>
                            <th scope="col">Dicatat oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mutasi as $m)
                            <tr>
                                <td data-label="Waktu" class="whitespace-nowrap">{{ $m->created_at->translatedFormat('d M Y, H.i') }}</td>
                                <td data-label="Perubahan">
                                    <div>
                                        <div class="font-semibold">{{ $m->label() }}</div>
                                        <div class="teks-redup">
                                            @if ($m->servis && ! $m->servis->trashed())
                                                <a class="tautan-sel text-blue-600 hover:underline" href="{{ route('servis.show', $m->servis) }}">{{ $m->keterangan }}</a>
                                            @else
                                                {{ $m->keterangan }}
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Jumlah" class="angka font-semibold {{ $m->jumlah > 0 ? 'text-green-600' : 'text-red-600' }}">{{ $m->jumlah > 0 ? '+' : '-' }}{{ abs($m->jumlah) }}</td>
                                <td data-label="Sisa" class="angka">{{ $m->stok_sesudah }}</td>
                                <td data-label="Dicatat oleh">{{ $m->user?->name ?? 'Akun terhapus' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($mutasi->hasPages())
                <div class="mt-5">{{ $mutasi->links() }}</div>
            @endif
        @endif
    </section>
    </div>
</x-app-layout>
