@props(['name', 'label', 'type' => 'search', 'options' => null, 'placeholder' => null, 'default' => '', 'min' => null, 'max' => null, 'model' => null])

@php
    $currentValue = $model === null ? request()->query($name, $default) : null;
    $value = is_scalar($currentValue) ? (string) $currentValue : '';
    $id = $model === null ? 'filter-'.$name : 'demo-filter-'.$name;
    $inputPlaceholder = $placeholder ?? match ($type) {
        'date' => 'AAAA-MM-DD',
        'month' => 'AAAA-MM',
        default => null,
    };
@endphp

<div {{ $attributes->class(['col-12 col-sm-6 col-lg']) }}>
    <label for="{{ $id }}" class="form-label small mb-1">{{ $label }}</label>
    @if (is_array($options))
        <select name="{{ $name }}" id="{{ $id }}" class="form-select form-select-sm" @if ($model !== null) x-model="{{ $model }}" @endif>
            <option value="">{{ $placeholder ?? 'Todos' }}</option>
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $key === $value)>{{ $text }}</option>
            @endforeach
        </select>
    @else
        <div class="position-relative">
            <input name="{{ $name }}" type="{{ $type }}" id="{{ $id }}" @if ($model !== null) x-model="{{ $model }}" @endif
                   value="{{ $value }}" placeholder="{{ $inputPlaceholder }}" @if ($min !== null) min="{{ $min }}" @endif
                   @if ($max !== null) max="{{ $max }}" @endif
                   @class(['form-control form-control-sm', 'records-search-field' => $type === 'search'])>
            @if ($type === 'search')
                <i class="bi bi-search records-search-icon" aria-hidden="true"></i>
            @endif
        </div>
    @endif
</div>
