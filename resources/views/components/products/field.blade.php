@props(['name', 'label', 'value' => null, 'type' => 'text', 'required' => false, 'options' => null, 'id' => null])

@php
    $id ??= $name;
    $path = str_replace(['[', ']'], ['.', ''], $name);
    $value = old($path, $value);
    $value = is_scalar($value) ? (string) $value : '';
@endphp

<div>
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" @required($required)
            {{ $attributes->class(['form-select', 'is-invalid' => $errors->has($path)]) }}
            @error($path) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
            <option value="">Selecciona una opción</option>
            @foreach ($options as $key => $option)
                <option value="{{ $key }}" @selected($value === (string) $key)>{{ $option }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" @required($required)
            {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($path)]) }}
            @error($path) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>{{ $value }}</textarea>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}" @required($required)
            {{ $attributes->class(['form-control', 'is-invalid' => $errors->has($path)]) }}
            @error($path) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
    @endif
    @error($path)
        <div class="invalid-feedback" id="{{ $id }}-error">{{ $message }}</div>
    @enderror
</div>
