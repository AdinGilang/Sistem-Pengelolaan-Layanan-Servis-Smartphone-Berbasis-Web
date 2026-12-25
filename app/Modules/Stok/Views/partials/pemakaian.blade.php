{{-- Dipanggil dari halaman detail servis. $rincian dan $barangTersedia
     disiapkan view composer di StokServiceProvider. --}}
<section class="panel" id="sparepart" style="scroll-margin-top:90px;">
    <div class="panel__head">
        <div>
            <h2 class="panel__title">Sparepart terpakai</h2>
            <p class="panel__desc">Stok berkurang otomatis setiap sparepart dicatat di sini.</p>
        </div>
    </div>

    @if ($rincian['pemakaian']->isEmpty())
        <p class="teks-redup">Belum ada sparepart yang dicatat untuk servis ini.</p>
    @else
        <div class="tabel-wrap">
            <table class="tabel tabel--tumpuk">
                <thead>
                    <tr>
                        <th scope="col">Sparepart</th>
                        <th scope="col" class="angka">Jumlah</th>
                        <th scope="col" class="angka">Harga</th>
                        <th scope="col" class="angka">Subtotal</th>
                        @can('update', $servis) <th scope="col"><span class="sr-only">Aksi</span></th> @endcan
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rincian['pemakaian'] as $p)
                        <tr>
                            <td class="utama"><span class="font-semibold">{{ $p->nama_barang }}</span></td>
                            <td class="angka" data-label="Jumlah">{{ $p->jumlah }} {{ $p->barang->satuan }}</td>
                            <td class="angka" data-label="Harga">Rp {{ number_format($p->harga_jual, 0, ',', '.') }}</td>
                            <td class="angka" data-label="Subtotal">Rp {{ number_format($p->subtotal(), 0, ',', '.') }}</td>
                            @can('update', $servis)
                                <td class="angka">
                                    <form method="POST" action="{{ route('stok.pemakaian.destroy', [$servis, $p]) }}"
                                          data-konfirmasi="Batalkan pemakaian {{ $p->nama_barang }}? Barangnya kembali ke stok.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn--danger" aria-label="Batalkan {{ $p->nama_barang }}">Batalkan</button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="mt-4 text-sm">
            @if ($rincian['kurang'])
                <span class="font-semibold text-red-600">
                    Harga sparepart Rp {{ number_format($rincian['sparepart'], 0, ',', '.') }} melebihi biaya servis Rp {{ number_format($rincian['total'], 0, ',', '.') }}.
                </span>
                @can('update', $servis)
                    <a class="text-blue-600 underline" href="{{ route('servis.edit', $servis) }}">Perbarui biaya servis</a>
                @endcan
            @else
                Total Rp {{ number_format($rincian['total'], 0, ',', '.') }}: sparepart Rp {{ number_format($rincian['sparepart'], 0, ',', '.') }}
                dan jasa Rp {{ number_format($rincian['jasa'], 0, ',', '.') }}.
            @endif
        </p>
    @endif

    @can('update', $servis)
        @if ($barangTersedia->isEmpty())
            <p class="mt-4 text-sm">Tidak ada barang yang tersedia di stok. <a class="text-blue-600 underline" href="{{ route('stok.index') }}">Buka stok barang</a></p>
        @else
            <form method="POST" action="{{ route('stok.pemakaian.store', $servis) }}" class="form-grid mt-5">
                @csrf
                <x-stok::field name="barang_id" label="Pilih sparepart">
                    <select class="input" id="barang_id" name="barang_id" required @error('barang_id') aria-invalid="true" aria-describedby="barang_id-error" @enderror>
                        <option value="">Pilih dari stok</option>
                        @foreach ($barangTersedia->groupBy('kategori') as $kategori => $isi)
                            <optgroup label="{{ $kategori }}">
                                @foreach ($isi as $b)
                                    <option value="{{ $b->id }}" @selected((int) old('barang_id') === $b->id)>{{ $b->nama }} (sisa {{ $b->stok }}, Rp {{ number_format($b->harga_jual, 0, ',', '.') }})</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </x-stok::field>
                <x-stok::field name="jumlah" label="Jumlah">
                    <input class="input" type="number" inputmode="numeric" min="1" id="jumlah" name="jumlah" required value="{{ old('jumlah', 1) }}" @error('jumlah') aria-invalid="true" aria-describedby="jumlah-error" @enderror>
                </x-stok::field>
                <div class="flex items-end">
                    <button type="submit" class="btn btn--solid">Pakai sparepart</button>
                </div>
            </form>
        @endif
    @endcan
</section>
