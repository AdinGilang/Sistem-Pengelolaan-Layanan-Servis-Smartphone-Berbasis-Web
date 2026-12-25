@props(['disabled' => false])

@php
    $nama  = $attributes->get('name');
    $salah = $nama && isset($errors) && $errors->has($nama);
@endphp

<input @disabled($disabled) @if ($salah) aria-invalid="true" @endif {{ $attributes->merge(['class' => 'input']) }}>
