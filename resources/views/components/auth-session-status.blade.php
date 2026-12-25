@props(['status'])

@if ($status)
    <p role="status" {{ $attributes->merge(['class' => 'text-sm font-semibold']) }} style="color:var(--green);">
        {{ $status }}
    </p>
@endif
