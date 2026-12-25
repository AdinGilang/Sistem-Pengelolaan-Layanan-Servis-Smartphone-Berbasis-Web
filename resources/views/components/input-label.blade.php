@props(['value' => null])

<label {{ $attributes->merge(['class' => 'field__label']) }}>
    {{ $value ?? $slot }}
</label>
