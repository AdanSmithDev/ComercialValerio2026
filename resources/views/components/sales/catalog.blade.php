@props(['types', 'count'])

<section class="pos-catalog" aria-labelledby="pos-title">
    <x-modules.page-heading title="Venta" description="Registro y gestión de ventas" icon="cart" heading-id="pos-title" class="pos-catalog-heading">
        <x-slot:actions>
        <a href="#pos-checkout-title" class="btn btn-outline-primary pos-jump" x-cloak>
            <x-icon name="cart" /> <span x-text="'Ver venta' + (itemCount ? ' (' + itemCount + ')' : '')">Ver venta</span>
        </a>
        <button class="btn btn-outline-primary" type="button" x-show="draft" x-cloak
                x-ref="resume" :disabled="lines.length > 0" @click="resume()">
            <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> Recuperar venta
        </button>
        </x-slot:actions>
    </x-modules.page-heading>

    <section aria-labelledby="pos-categories-title" class="pos-category-section" x-cloak>
        <div class="pos-category-header">
            <h2 class="pos-section-title mb-0" id="pos-categories-title">Categorías de productos</h2>
            <x-sales.picker id="pos-category" label="Buscar categoría" search-label="Nombre de la categoría"
                placeholder="Escribe una categoría…" items="categoryChoices" selection="categoryId"
                x-on:pos-select.stop="selectCategory($event.detail)" />
        </div>
        <div class="pos-category-carousel" x-init="$nextTick(() => updateCategoryScroll())" @resize.window="updateCategoryScroll()">
            <button type="button" class="pos-category-scroll" aria-label="Desplazar categorías hacia atrás"
                    aria-controls="pos-category-list" :hidden="!categoryScroll.hasOverflow" :disabled="!categoryScroll.canGoBack"
                    @click="scrollCategories(-1)">
                <i class="bi bi-chevron-left" aria-hidden="true"></i>
            </button>
            <ul id="pos-category-list" class="pos-categories list-unstyled mb-0" x-ref="categoryList" @scroll.passive="updateCategoryScroll()">
            <li>
                <button type="button" class="pos-category" :aria-pressed="categoryId === ''" @click="categoryId = ''">
                    <span class="pos-art pos-category-art" data-art="grocery" aria-hidden="true"><i class="bi bi-grid"></i></span>
                    <span class="fw-semibold">Todas</span><small>{{ $count }} {{ $count === 1 ? 'producto' : 'productos' }}</small>
                </button>
            </li>
            <template x-for="category in categories" :key="category.id">
                <li>
                    <button type="button" class="pos-category" :aria-pressed="categoryId === category.id" @click="categoryId = category.id">
                        <span class="pos-art pos-category-art" :data-art="category.art" aria-hidden="true"><x-icon name="package" /></span>
                        <span class="fw-semibold" x-text="category.name"></span>
                        <small x-text="category.count + (category.count === 1 ? ' producto' : ' productos')"></small>
                    </button>
                </li>
            </template>
            </ul>
            <button type="button" class="pos-category-scroll" aria-label="Desplazar categorías hacia adelante"
                    aria-controls="pos-category-list" :hidden="!categoryScroll.hasOverflow" :disabled="!categoryScroll.canGoForward"
                    @click="scrollCategories(1)">
                <i class="bi bi-chevron-right" aria-hidden="true"></i>
            </button>
        </div>
    </section>

    <section aria-labelledby="pos-products-title" x-cloak>
        <div class="pos-product-header">
            <h2 id="pos-products-title" class="pos-section-title mb-0">Catálogo de productos</h2>
            <div class="btn-group btn-group-sm pos-view-toggle" role="group" aria-label="Vista del catálogo">
                <button type="button" class="btn btn-outline-primary" :aria-pressed="catalogView === 'list'" @click="setCatalogView('list')">
                    <i class="bi bi-list-ul" aria-hidden="true"></i> Lista
                </button>
                <button type="button" class="btn btn-outline-primary" :aria-pressed="catalogView === 'cards'" @click="setCatalogView('cards')">
                    <i class="bi bi-grid" aria-hidden="true"></i> Tarjetas
                </button>
            </div>
        </div>
        <div class="pos-filters">
            <div class="position-relative">
                <i class="bi bi-search pos-search-icon" aria-hidden="true"></i>
                <input type="search" class="form-control" id="pos-search" aria-label="Buscar producto"
                       placeholder="Buscar por nombre o código" x-model="query">
            </div>
            <select class="form-select" aria-label="Modalidad de producto" x-model="type">
                <option value="">Todas las modalidades</option>
                @foreach ($types as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </select>
        </div>
        <p class="visually-hidden" role="status" x-text="filteredProducts.length + ' productos encontrados'"></p>
        <template x-if="catalogView === 'cards' && filteredProducts.length">
        <ul class="pos-products list-unstyled mb-0">
            <template x-for="product in filteredProducts" :key="product.id">
                <li>
                    <button type="button" class="pos-product" @click="chooseProduct(product)"
                            :disabled="!isAvailable(product)"
                            :aria-label="product.name + '. ' + catalogPrice(product) + '. ' + (product.type === 'Fixed' ? 'Agregar a la venta' : 'Elegir variante')">
                        <x-sales.product-art class="pos-product-art" />
                        <span class="pos-product-meta">
                            <small x-text="product.category"></small>
                            <span class="pos-product-name" x-text="product.name"></span>
                        </span>
                        <span class="pos-product-price">
                            <strong x-text="catalogPrice(product)"></strong><span class="pos-add" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                        </span>
                        <small x-text="'Stock: ' + product.stockLabel"></small>
                    </button>
                </li>
            </template>
        </ul>
        </template>
        <template x-if="catalogView === 'list' && filteredProducts.length">
            <div class="pos-product-list">
                <div class="pos-product-list-heading" aria-hidden="true">
                    <span>Producto</span><span>Categoría</span><span>Precio</span><span>Disponibilidad</span><span>Acción</span>
                </div>
                <ul class="list-unstyled mb-0">
                    <template x-for="product in filteredProducts" :key="product.id">
                        <li class="pos-product-row">
                            <div class="pos-product-row-main">
                                <x-sales.product-art class="pos-product-thumbnail" />
                                <div class="pos-product-meta">
                                    <strong class="pos-product-name" x-text="product.name"></strong>
                                    <small class="text-body-secondary" x-text="'Código #' + product.id"></small>
                                </div>
                            </div>
                            <span class="pos-product-row-category" x-text="product.category"></span>
                            <strong class="pos-product-row-price" x-text="catalogPrice(product)"></strong>
                            <small class="pos-product-row-stock"
                                   x-text="isAvailable(product) ? product.stockLabel : 'Sin disponibilidad'"></small>
                            <button type="button" class="btn btn-primary pos-product-add"
                                    :aria-label="'Agregar ' + product.name" :disabled="!isAvailable(product)"
                                    @click="chooseProduct(product)">
                                <i class="bi bi-plus-lg" aria-hidden="true"></i> Agregar
                            </button>
                        </li>
                    </template>
                </ul>
            </div>
        </template>
        <div class="pos-empty" x-show="filteredProducts.length === 0">
            <i class="bi bi-search" aria-hidden="true"></i>
            @if ($count > 0)
                <p>Los filtros actuales no encuentran productos.</p>
                <button type="button" class="btn btn-outline-primary" @click="resetFilters()">Limpiar filtros</button>
            @else
                <p class="mb-0">No hay productos activos en el catálogo.</p>
            @endif
        </div>
    </section>
</section>
