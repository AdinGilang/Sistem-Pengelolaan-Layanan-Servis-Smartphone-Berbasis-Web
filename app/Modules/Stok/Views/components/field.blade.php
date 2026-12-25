@props(['name', 'label', 'hint' => null, 'wajib' => false])

{{-- Kolom isian lengkap: label, petunjuk, dan pesan galat yang saling tertaut. --}}
<div {{ $attributes->class('field') }}>
    <label class="field__label" for="{{ $name }}">{{ $label }}@if ($wajib) <span class="text-red-600" aria-hidden="true">*</span>@endif</label>
    {{ $slot }}
    @if ($hint)
        <p class="field__hint" id="{{ $name }}-hint">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="field__error" id="{{ $name }}-error">{{ $message }}</p>
    @enderror
</div>
