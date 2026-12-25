<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Invoice {{ $servis->kode_unik }}</title>
{{-- Ukuran kertas diatur InvoiceController lewat setPaper(), bukan di sini. --}}
<style>
    @page { margin: 0; }
    body { margin: 0; font-family: 'DejaVu Sans', sans-serif; }
</style>
@include('invoice::partials.struk-gaya')
{{-- DejaVu Sans lebih lebar daripada huruf bawaan browser. --}}
<style>
    .struk { font-size: 7.5pt; line-height: 1.2; }
</style>
</head>
<body>
@include('invoice::partials.struk')
</body>
</html>
