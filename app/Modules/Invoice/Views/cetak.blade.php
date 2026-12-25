<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Invoice {{ $servis->kode_unik }}</title>
@include('invoice::partials.struk-gaya')
<style>
    body { margin: 0; background: #eef1f6; font-family: Arial, Helvetica, sans-serif; }
    .pratinjau { display: flex; flex-direction: column; align-items: center; gap: 16px; padding: 24px 16px 40px; }
    .aksi { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
    .tombol { min-height: 44px; padding: 0 20px; border-radius: 8px; border: 1px solid #1a1f36; font: 700 14px Arial, Helvetica, sans-serif; cursor: pointer; }
    .tombol--utama { background: #1a1f36; color: #fff; }
    .tombol--utama:hover { background: #2d3557; }
    .tombol--biasa { background: #fff; color: #1a1f36; }
    .tombol--biasa:hover { background: #e3e7f0; }
    .tombol:focus-visible { outline: 3px solid #3b5bdb; outline-offset: 2px; }
    .petunjuk { max-width: 46ch; margin: 0; font-size: 14px; line-height: 1.6; color: #3d4663; text-align: center; }
    /* Printer menaruh area cetak 48mm di tengah kertas 58mm. */
    .kertas { width: 48mm; padding: 0 5mm; background: #fff; border: 1px solid #c9d0de; }

    @media print {
        /* Panjang kertas sengaja tidak ditulis di sini. Bila ukurannya berbeda
           dari kertas printer, Chrome menggeser struk ke tengah kertas atau
           mengecilkannya. Tanpa ukuran, struk mengikuti kertas yang dipilih. */
        @page { margin: 0; }
        body { background: #fff; }
        .layar { display: none; }
        .pratinjau { display: block; padding: 0; }
        .kertas { width: 48mm; padding: 0; border: 0; }
    }
</style>
</head>
<body>
<main class="pratinjau">
    <div class="aksi layar">
        <button type="button" class="tombol tombol--utama" data-aksi="cetak">Cetak struk</button>
        <button type="button" class="tombol tombol--biasa" data-aksi="tutup">Tutup</button>
    </div>
    <p class="petunjuk layar">Pilih printer <strong>POS-58</strong>, margin <strong>Default</strong>, skala <strong>100</strong>. Jangan pilih printer PDF, karena kertasnya bukan ukuran struk.</p>

    <div class="kertas">
        @include('invoice::partials.struk')
    </div>
</main>

<script>
document.querySelectorAll("[data-aksi]").forEach(function (el) {
    el.addEventListener("click", function () {
        if (el.dataset.aksi === "cetak") { window.print(); }
        if (el.dataset.aksi === "tutup") { window.close(); }
    });
});
</script>
</body>
</html>
