@props(['href' => null])

@php($tag = $href === null ? 'button' : 'a')

<{{ $tag }} {{ $attributes->class(['btn btn-sm records-filter-clear']) }} @if ($href === null) type="button" @else href="{{ $href }}" @endif>
    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Limpiar
</{{ $tag }}>
