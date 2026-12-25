{{--
    Ukuran mengikuti printer thermal 58mm: kertasnya 58mm, tetapi kepala
    cetaknya hanya menjangkau 48mm (384 titik) dihitung dari tepi kiri
    halaman. Isi di luar 48mm itu tidak akan tercetak.

    Lebar 46mm ditambah padding 1mm di tiap sisi. DomPDF mengabaikan
    box-sizing: border-box, jadi padding harus dihitung terpisah.

    Tata letak memakai tabel karena berkas ini juga dirender DomPDF, yang
    tidak mengenal flex. Semua warna hitam: abu-abu keluar sebagai titik-titik
    pudar di kertas thermal.
--}}
<style>
    .struk { width: 46mm; padding: 2mm 1mm 4mm; box-sizing: content-box; color: #000; font-size: 8pt; line-height: 1.3; }
    .struk div, .struk table, .struk p { margin: 0; }
    .struk table { width: 100%; border-collapse: collapse; table-layout: fixed; }
    .struk td { padding: 0 0 1.5pt; vertical-align: top; word-wrap: break-word; overflow-wrap: anywhere; }
    .struk tr { page-break-inside: avoid; }
    .struk .tengah { text-align: center; }
    .struk .kanan { text-align: right; }
    .struk .tebal { font-weight: bold; }
    .struk .merek { font-size: 12pt; font-weight: bold; line-height: 1.2; }
    .struk .judul { font-size: 10pt; font-weight: bold; }
    .struk .kode-struk { font-size: 9pt; font-weight: bold; }
    .struk .bagian { font-weight: bold; padding-bottom: 1.5pt; }
    .struk .label { width: 41%; }
    .struk .garis { height: 0; border-top: 1px dashed #000; margin: 4pt 0; }
    .struk .garis--tebal { border-top: 1.5px solid #000; }
    .struk .teks { word-wrap: break-word; overflow-wrap: anywhere; }
    .struk .total td { font-size: 10pt; font-weight: bold; padding: 0; }
    .struk .total .label { width: 31%; }
    .struk .kaki { text-align: center; }
    .struk .ttd { page-break-inside: avoid; text-align: center; padding-top: 4pt; }
    .struk .ttd__ruang { height: 30pt; }
    .struk .ttd__nama { width: 34mm; margin: 0 auto; border-top: 1px solid #000; padding-top: 2pt; }
</style>
