@props(['name', 'label', 'type' => 'search', 'options' => null, 'placeholder' => null])

@php
    $currentValue = request()->query($name);
    $value = is_scalar($currentValue) ? (string) $currentValue : '';
@endphp

<div {{ $attributes->class(['col-12 col-sm-6 col-lg']) }}>
    <label for="filter-{{ $name }}" class="form-label small mb-1">{{ $label }}</label>
    @if (is_array($options))
        <select name="{{ $name }}" id="filter-{{ $name }}" class="form-select form-select-sm">
            <option value="">{{ $placeholder ?? 'Todos' }}</option>
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $key === $value)>{{ $text }}</option>
            @endforeach
        </select>
    @else
        <div class="position-relative">
            <input name="{{ $name }}" type="{{ $type }}" id="filter-{{ $name }}"
                   value="{{ $value }}" placeholder="{{ $placeholder }}" @class(['form-control form-control-sm', 'pe-4' => $type === 'search'])>
            @if ($type === 'search')
                <i class="bi bi-search position-absolute top-50 end-0 translate-middle-y me-2 text-muted pe-none" aria-hidden="true"></i>
            @endif
        </div>
    @endif
</div>
