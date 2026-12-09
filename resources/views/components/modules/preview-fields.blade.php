@props(['prefix', 'fields', 'interactive' => false, 'required' => false])

<fieldset @disabled(! $interactive) class="row g-3">
    <legend class="visually-hidden">Campos de vista previa</legend>
    @foreach ($fields as $field)
        <div class="col-12 col-md-6">
            <label for="{{ $prefix }}-{{ $loop->index }}" class="form-label">{{ $field[0] }}</label>
            @if (($field[1] ?? 'text') === 'select')
                @php($source = $interactive ? ($field[3] ?? null) : null)
                <select id="{{ $prefix }}-{{ $loop->index }}" class="form-select"
                        @required($required && ($loop->first || ($source && $source !== 'variants')))
                        @if ($source) x-data="demoSelect(@js($source))" @endif>
                    @if ($source)
                        <option value="">{{ $field[2][0] }}</option>
                        <template x-for="option in options" x-bind:key="option">
                            <option x-bind:value="option" x-text="option"></option>
                        </template>
                    @else
                        @foreach ($field[2] as $option)
                            <option>{{ $option }}</option>
                        @endforeach
                    @endif
                </select>
            @else
                <input id="{{ $prefix }}-{{ $loop->index }}" type="{{ $field[1] ?? 'text' }}" class="form-control"
                       @required($required && $loop->first) @if ($interactive && ($field[1] ?? null) === 'number') step="any" @endif>
            @endif
        </div>
    @endforeach
</fieldset>
