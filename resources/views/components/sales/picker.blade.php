@props(['id', 'label', 'searchLabel', 'placeholder', 'items', 'selection'])

<div {{ $attributes->class(['pos-picker']) }} x-data="posPicker(() => {{ $items }}, () => {{ $selection }})"
     @click.outside="close()" @focusout="if (!$el.contains($event.relatedTarget)) close()" @keydown.escape.stop.prevent="close(true)">
    <label class="form-label pos-picker-label" id="{{ $id }}-label" for="{{ $id }}">{{ $label }}</label>
    <button class="form-control pos-picker-trigger" type="button" id="{{ $id }}" x-ref="trigger" @click="toggle()"
            aria-haspopup="listbox" :aria-controls="open ? '{{ $id }}-options' : null"
            aria-labelledby="{{ $id }}-label {{ $id }}-selection" :aria-expanded="open">
        <i class="bi bi-search" aria-hidden="true"></i>
        <span id="{{ $id }}-selection" x-text="selected?.name ?? @js($placeholder)"></span>
        <i class="bi bi-chevron-down" aria-hidden="true"></i>
    </button>
    <template x-if="open">
        <div class="pos-picker-menu" x-init="$nextTick(() => $el.querySelector('input').focus())">
            <div class="position-relative">
                <i class="bi bi-search pos-search-icon" aria-hidden="true"></i>
                <input type="search" class="form-control" role="combobox" aria-label="{{ $searchLabel }}"
                       placeholder="{{ $placeholder }}" autocomplete="off" x-model="searchText"
                       aria-controls="{{ $id }}-options" aria-autocomplete="list" aria-expanded="true"
                       :aria-activedescendant="matches[active] ? '{{ $id }}-option-' + active : null"
                       @input="active = 0" @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="choose()">
            </div>
            <div class="pos-picker-options" role="listbox" id="{{ $id }}-options" aria-labelledby="{{ $id }}-label" x-ref="options">
                <template x-for="(item, index) in matches" :key="item.id">
                    <button type="button" role="option" tabindex="-1" class="pos-picker-option" @mousedown.prevent @click="choose(item)"
                            :id="'{{ $id }}-option-' + index" :aria-selected="item.id === selected?.id" :data-highlighted="active === index">
                        <span>
                            <span class="d-block" x-text="item.name"></span>
                            <small class="d-block text-body-secondary" x-show="item.detail" x-text="item.detail"></small>
                        </span>
                        <i class="bi bi-check-lg" x-show="item.id === selected?.id" aria-hidden="true"></i>
                    </button>
                </template>
            </div>
            <p class="pos-picker-empty text-body-secondary mb-0" role="status" x-show="matches.length === 0">Sin coincidencias.</p>
        </div>
    </template>
</div>
