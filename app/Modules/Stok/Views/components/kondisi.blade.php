@props(['barang'])

@php $kondisi = $barang->kondisi(); @endphp

<span class="badge badge--{{ $kondisi }}">{{ \App\Modules\Stok\Models\Barang::KONDISI[$kondisi] }}</span>
