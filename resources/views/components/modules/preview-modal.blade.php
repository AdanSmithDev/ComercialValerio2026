@props(['id', 'title', 'fields'])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content" x-data="{ validated: false }" x-on:submit.prevent="validated = true"
              x-on:input="validated = false">
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $id }}-title">{{ $title }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                @metisDemo
                    <p class="alert alert-info">Usa valores ficticios para probar los campos.</p>
                    <x-modules.preview-fields :prefix="$id" :fields="$fields" interactive required />
                    <p class="alert alert-success mt-3 mb-0" x-show="validated" x-transition x-cloak role="status">Muestra validada en esta pantalla.</p>
                @else
                    <p class="alert alert-info">Vista previa. El registro estará disponible cuando se habilite esta operación.</p>
                    <x-modules.preview-fields :prefix="$id" :fields="$fields" />
                @endmetisDemo
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                @metisDemo
                    <button type="submit" class="btn btn-primary">Validar muestra</button>
                @else
                    <button type="button" class="btn btn-primary" disabled>Guardar</button>
                @endmetisDemo
            </div>
        </form>
    </div>
</div>
