@props(['active' => false])

@php
$classes = $active
    ? 'flex items-center w-full min-h-[44px] px-4 py-2 rounded-md text-start text-base font-semibold text-blue-700 bg-blue-50 transition'
    : 'flex items-center w-full min-h-[44px] px-4 py-2 rounded-md text-start text-base text-gray-600 hover:text-gray-800 hover:bg-gray-50 transition';
@endphp

<a @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
