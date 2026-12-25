{{-- Isi struk untuk halaman cetak dan PDF. --}}
<div class="struk">
    <div class="tengah merek">PHONE REPAIR</div>
    <div class="tengah">Jasa Perbaikan Smartphone</div>
    <div class="garis garis--tebal"></div>

    <div class="tengah judul">INVOICE</div>
    <div class="tengah kode-struk">{{ $servis->kode_unik }}</div>
    <div class="garis"></div>

    <table>
        <tr><td class="label">Tanggal</td><td class="tebal">{{ $servis->tanggal?->format('d/m/Y') ?? '-' }}</td></tr>
        <tr><td class="label">Status</td><td class="tebal">{{ $servis->status }}</td></tr>
        <tr><td class="label">Teknisi</td><td class="tebal">{{ $servis->teknisi ?: '-' }}</td></tr>
    </table>
    <div class="garis"></div>

    <div class="bagian">Pelanggan</div>
    <table>
        <tr><td class="label">Nama</td><td class="tebal">{{ $servis->pelanggan }}</td></tr>
        @if (filled($servis->alamat))
            <tr><td class="label">Alamat</td><td class="tebal">{{ $servis->alamat }}</td></tr>
        @endif
        @if (filled($servis->no_wa))
            <tr><td class="label">WhatsApp</td><td class="tebal">{{ $servis->no_wa }}</td></tr>
        @endif
    </table>
    <div class="garis"></div>

    <div class="bagian">Handphone</div>
    <table>
        <tr><td class="label">Merk</td><td class="tebal">{{ $servis->merk_hp ?: '-' }}</td></tr>
        <tr><td class="label">Tipe</td><td class="tebal">{{ $servis->tipe_hp ?: '-' }}</td></tr>
        @if ($kelengkapan !== [])
            <tr><td class="label">Kelengkapan</td><td class="tebal">{{ implode(', ', $kelengkapan) }}</td></tr>
        @endif
    </table>
    <div class="garis"></div>

    <div class="bagian">Kerusakan</div>
    <div class="teks">{{ $servis->kerusakan }}</div>
    <div class="garis"></div>

    <div class="bagian">Rincian biaya</div>
    @foreach ($rincian as $baris)
        @if ($baris['jumlah'] !== '')
            <div class="teks">{{ $baris['nama'] }}</div>
        @endif
        <table>
            <tr>
                <td class="label">{{ $baris['jumlah'] ?: $baris['nama'] }}</td>
                <td class="kanan tebal">{{ $baris['harga'] }}</td>
            </tr>
        </table>
    @endforeach
    <div class="garis garis--tebal"></div>

    <table class="total">
        <tr><td class="label">TOTAL</td><td class="kanan">{{ $biayaTeks }}</td></tr>
    </table>
    <div class="garis"></div>

    <div class="kaki teks">{{ $footerThanks }}</div>
    <div class="kaki teks">{{ $footerGaransi }}</div>
    <div class="kaki teks tebal">{{ $footerBatas }}</div>

    <div class="ttd">
        <div>Teknisi</div>
        <div class="ttd__ruang"></div>
        <div class="ttd__nama teks">{{ $servis->teknisi ?: 'Teknisi' }}</div>
    </div>
    <div id="akhir-struk"></div>
</div>
