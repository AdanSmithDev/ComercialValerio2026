@props(['name'])

@php
    $icons = [
        'dashboard' => 'speedometer2',
        'users' => 'people',
        'user' => 'person',
        'package' => 'box',
        'boxes' => 'archive',
        'cart' => 'cart',
        'shop' => 'shop',
        'order' => 'bag-check',
        'trend' => 'graph-up',
        'truck' => 'truck',
        'activity' => 'activity',
        'chart' => 'file-earmark-text',
        'settings' => 'gear',
    ];
@endphp

<i {{ $attributes->class(['bi', 'bi-'.($icons[$name] ?? 'circle')]) }} aria-hidden="true"></i>
