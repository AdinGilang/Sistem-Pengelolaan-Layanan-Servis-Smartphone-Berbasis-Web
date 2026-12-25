@props(['active' => false])

@php
$classes = $active
    ? 'inline-flex items-center px-1 pt-1 border-b-2 border-blue-600 text-sm font-semibold text-gray-900 transition'
    : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-semibold text-gray-500 hover:text-gray-700 hover:border-gray-300 transition';
@endphp

<a @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
