@props(['title', 'columns', 'filters' => [], 'grid' => false])

<section class="files-page mb-4" x-data="demoRegistry" x-cloak aria-label="{{ $title }} de demostración">
    <div @class(['card mb-3', 'files-main-header p-0' => $grid])>
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h2 class="h5 card-title mb-0">{{ $title }}</h2>
            @if ($grid)
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="view-toggle" role="group" aria-label="Vista del catálogo">
                        <button type="button" class="view-btn" x-bind:class="{ active: viewMode === 'grid' }"
                                x-bind:aria-pressed="viewMode === 'grid'" x-on:click="setViewMode('grid')" aria-label="Cuadrícula">
                            <i class="bi bi-grid" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="view-btn" x-bind:class="{ active: viewMode === 'list' }"
                                x-bind:aria-pressed="viewMode === 'list'" x-on:click="setViewMode('list')" aria-label="Lista">
                            <i class="bi bi-list-ul" aria-hidden="true"></i>
                        </button>
                    </div>
                    <select class="form-select form-select-sm w-auto" aria-label="Orden de la cuadrícula" x-show="viewMode === 'grid'"
                            x-model.number="sortColumn" x-on:change="currentPage = 1; direction = 1">
                        @foreach ($columns as $column)
                            <option value="{{ $loop->index }}">{{ $column }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
        @if ($filters !== [])
            <form class="records-filters m-3 mt-0" aria-label="Filtros de demostración" x-on:submit.prevent="filterRows"
                  x-on:input="if (['search', 'text'].includes($event.target.type) && !$event.isComposing) scheduleFilters()"
                  x-on:compositionend="scheduleFilters"
                  x-on:change="if ($event.target.type !== 'search') filterRows()">
                <div class="row g-2 align-items-end">
                    @foreach ($filters as [$key, $label, $type, $options])
                        <x-modules.filter-field :name="$key" :label="$label" :type="$type" :options="$options" :model="'filters.'.$key" />
                    @endforeach
                    <div class="col-auto">
                        <x-modules.filter-clear x-on:click="clearFilters" />
                    </div>
                </div>
            </form>
        @endif
    </div>

    <div class="bulk-actions-bar d-flex flex-wrap align-items-center justify-content-between gap-2 rounded border bg-primary bg-opacity-10 p-3 mb-3"
         x-show="selected.length > 0" x-transition role="status">
        <span x-text="selected.length + ' seleccionados'"></span>
        <button class="btn btn-sm btn-outline-secondary" type="button" x-on:click="selected = []">Quitar selección</button>
    </div>

    @if ($grid)
        <div class="file-grid" x-show="viewMode === 'grid' && paginatedRows.length" x-transition.opacity>
            <template x-for="row in paginatedRows" x-bind:key="row.id">
                <button type="button" class="file-item w-100" x-on:click="openDetail(row, $event.currentTarget)"
                        x-bind:aria-label="'Detalle de ' + row.cells[0]">
                    <div class="file-icon" x-bind:class="{ fixed: 'spreadsheet', clothing: 'image', fractional: 'presentation' }[row.filters.type]">
                        <i class="bi" x-bind:class="{ fixed: 'bi-box', clothing: 'bi-bag', fractional: 'bi-droplet' }[row.filters.type]" aria-hidden="true"></i>
                    </div>
                    <div class="file-name fw-medium text-truncate" x-text="row.cells[0]"></div>
                    <div class="file-size" x-text="row.cells[1]"></div>
                    <div class="file-date" x-text="row.cells[3]"></div>
                </button>
            </template>
        </div>
    @endif

    <div class="card" x-show="viewMode === 'list'" x-transition.opacity>
        <div class="table-responsive" tabindex="0" role="region" aria-label="{{ $title }}">
            <table class="table table-hover mb-0" aria-label="{{ $title }}">
                <thead class="table-light">
                    <tr>
                        <th scope="col"><input class="form-check-input" type="checkbox" aria-label="Seleccionar página"
                            x-bind:checked="allSelected" x-bind:disabled="!paginatedRows.length" x-on:change="toggleAll($event.target.checked)"></th>
                        @foreach ($columns as $column)
                            <th scope="col" x-bind:aria-sort="sortColumn === {{ $loop->index }} ? (direction === 1 ? 'ascending' : 'descending') : null">
                                <button class="btn btn-link p-0 text-reset text-decoration-none" type="button" x-on:click="sortBy({{ $loop->index }})">
                                    {{ $column }}
                                    <i x-show="sortColumn === {{ $loop->index }}" class="bi" x-bind:class="direction === 1 ? 'bi-arrow-up' : 'bi-arrow-down'" aria-hidden="true"></i>
                                </button>
                            </th>
                        @endforeach
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="row in paginatedRows" x-bind:key="row.id">
                        <tr x-bind:class="{ 'table-active': selected.includes(row.id) }">
                            <td><input class="form-check-input" type="checkbox" x-model="selected" x-bind:value="row.id"
                                x-bind:aria-label="'Seleccionar ' + row.cells[0]"></td>
                            <template x-for="(cell, column) in row.cells" x-bind:key="column">
                                <td>
                                    <span x-bind:class="cell === row.badge ? 'badge text-bg-' + row.tone : (column === 0 ? 'fw-medium' : '')" x-text="cell"></span>
                                </td>
                            </template>
                            <x-modules.row-actions>
                                <x-modules.row-action icon="eye" x-on:click="openDetail(row, $event.currentTarget)"
                                    x-bind:aria-label="'Ver detalle de ' + row.cells[0]">Ver detalle</x-modules.row-action>
                            </x-modules.row-actions>
                        </tr>
                    </template>
                    <tr x-show="!paginatedRows.length">
                        <td colspan="{{ count($columns) + 2 }}" class="text-center text-muted py-5">Sin coincidencias en los datos de prueba.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <p x-show="viewMode === 'grid' && !paginatedRows.length" class="text-center text-muted py-5">Sin coincidencias en los datos de prueba.</p>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3">
        <small class="text-muted" role="status" x-text="filteredRows.length + ' resultados de demostración'"></small>
        <nav x-show="totalPages > 1" aria-label="Páginas de demostración">
            <ul class="pagination pagination-sm flex-wrap mb-0">
                <li class="page-item" x-bind:class="{ disabled: currentPage === 1 }">
                    <button class="page-link" type="button" x-bind:disabled="currentPage === 1" x-on:click="goToPage(currentPage - 1)">Anterior</button>
                </li>
                <template x-for="page in totalPages" x-bind:key="page">
                    <li class="page-item" x-bind:class="{ active: page === currentPage }">
                        <button class="page-link" type="button" x-bind:aria-current="page === currentPage ? 'page' : null"
                                x-on:click="goToPage(page)" x-text="page"></button>
                    </li>
                </template>
                <li class="page-item" x-bind:class="{ disabled: currentPage >= totalPages }">
                    <button class="page-link" type="button" x-bind:disabled="currentPage >= totalPages" x-on:click="goToPage(currentPage + 1)">Siguiente</button>
                </li>
            </ul>
        </nav>
    </div>

    <div class="modal fade" id="metis-demo-detail" x-ref="detailModal" tabindex="-1" aria-labelledby="metis-demo-detail-title" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 id="metis-demo-detail-title" class="modal-title h5">Detalle de demostración</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted" x-text="detail?.id"></p>
                    <dl class="row mb-0">
                        @foreach ($columns as $column)
                            <dt class="col-sm-4">{{ $column }}</dt>
                            <dd class="col-sm-8" x-text="detail?.cells[{{ $loop->index }}] ?? ''"></dd>
                        @endforeach
                    </dl>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</section>
