@props(['source' => 'product'])

<span {{ $attributes->class(['pos-art']) }} :data-art="{{ $source }}.art" aria-hidden="true">
    <x-icon name="package" />
    <template x-if="{{ $source }}.referenceImage">
        <img :src="{{ $source }}.referenceImage" alt="" loading="lazy" decoding="async" x-on:error="$el.hidden = true">
    </template>
</span>
