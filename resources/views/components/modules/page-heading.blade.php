@props(['title', 'description' => null, 'icon' => null, 'headingId' => null])

@php
    $icon ??= match (true) {
        request()->routeIs('dashboard') => 'dashboard',
        request()->routeIs('customers.*') => 'users',
        request()->routeIs('products.*', 'admin.products.*', 'admin.categories.*') => 'package',
        request()->routeIs('inventory.*', 'admin.inventory.movements.*') => 'boxes',
        request()->routeIs('sales.*') => 'cart',
        request()->routeIs('orders.*') => 'truck',
        request()->routeIs('admin.employees.*') => 'user',
        request()->routeIs('admin.reports.*') => 'chart',
        request()->routeIs('admin.settings.*') => 'settings',
        default => 'activity',
    };
@endphp

<header {{ $attributes->class(['module-banner']) }}>
    <x-ui.aurora-waves variant="banner" />
    <div class="module-banner-copy">
        <span class="module-banner-icon"><x-icon :name="$icon" /></span>
        <div>
            <h1 @if ($headingId) id="{{ $headingId }}" @endif>{{ $title }}</h1>
            @if ($description)
                <p>{{ $description }}</p>
            @endif
        </div>
    </div>
    <img class="module-banner-art" src="{{ asset(in_array($icon, ['package', 'boxes', 'truck'], true) ? 'brand/catalog-illustration.webp' : 'brand/store-aurora.webp') }}" alt="" decoding="async">
    @isset($actions)
        <div class="module-banner-actions">{{ $actions }}</div>
    @endisset
</header>
