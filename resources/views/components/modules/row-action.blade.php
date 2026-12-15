@props(['href' => null, 'icon', 'tone' => 'secondary'])

@php($tag = $href === null ? 'button' : 'a')

<{{ $tag }} {{ $attributes->class(['btn btn-sm records-action', 'records-action-'.$tone]) }} @if ($href === null) type="button" @else href="{{ $href }}" @endif>
    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i><span>{{ $slot }}</span>
</{{ $tag }}>
