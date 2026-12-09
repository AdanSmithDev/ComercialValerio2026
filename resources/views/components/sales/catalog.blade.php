@props(['types', 'count'])

<section class="pos-catalog" aria-labelledby="pos-title">
    <header class="pos-catalog-heading">
        <div>
            <h1 id="pos-title" class="mb-1">Punto de venta</h1>
            <p class="text-body-secondary mb-0">Catálogo de Comercial's Valerio</p>
        </div>
        <a href="#pos-checkout-title" class="btn btn-outline-primary pos-jump" x-cloak>
            <x-icon name="cart" /> Ver borrador <span x-text="itemCount ? '(' + itemCount + ')' : ''"></span>
        </a>
        <button class="btn btn-outline-primary" type="button" x-show="draft" x-cloak
                x-ref="resume" :disabled="lines.length > 0" @click="resume()">
            <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> Recuperar borrador
        </button>
    </header>

    <section aria-labelledby="pos-categories-title" class="mb-4" x-cloak>
        <h2 class="pos-section-title" id="pos-categories-title">Categorías</h2>
        <ul class="pos-categories list-unstyled mb-0">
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
    </section>

    <section aria-labelledby="pos-products-title" x-cloak>
        <div class="pos-product-header">
            <h2 id="pos-products-title" class="pos-section-title mb-0">Productos</h2>
            <div class="pos-filters">
                <div class="position-relative">
                    <i class="bi bi-search pos-search-icon" aria-hidden="true"></i>
                    <input type="search" class="form-control" id="pos-search" aria-label="Buscar producto"
                           placeholder="Buscar producto" x-model="query">
                </div>
                <select class="form-select" aria-label="Modalidad de producto" x-model="type">
                    <option value="">Todas las modalidades</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <p class="visually-hidden" role="status" x-text="filteredProducts.length + ' productos encontrados'"></p>
        <ul class="pos-products list-unstyled mb-0">
            <template x-for="product in filteredProducts" :key="product.id">
                <li>
                    <button type="button" class="pos-product" @click="chooseProduct(product)"
                            :disabled="!product.options.some(option => canAdd(product, option))"
                            :aria-label="product.name + '. ' + catalogPrice(product) + '. ' + (product.type === 'Fixed' ? 'Agregar al borrador' : 'Elegir variante')">
                        <span class="pos-art pos-product-art" :data-art="product.art" aria-hidden="true"><x-icon name="package" /></span>
                        <span class="pos-product-meta">
                            <small x-text="product.category"></small>
                            <span class="pos-product-name" x-text="product.name"></span>
                        </span>
                        <span class="pos-product-price">
                            <strong x-text="catalogPrice(product)"></strong><span class="pos-add" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                        </span>
                        <small x-text="'Stock: ' + stockLabel(product.stock) + ' (' + product.unit + ')'"></small>
                    </button>
                </li>
            </template>
        </ul>
        <div class="pos-empty" x-show="filteredProducts.length === 0">
            <i class="bi bi-search" aria-hidden="true"></i>
            @if ($count > 0)
                <p>Los filtros actuales no encuentran productos.</p>
                <button type="button" class="btn btn-outline-primary" @click="resetFilters()">Limpiar filtros</button>
            @else
                <p class="mb-0">No hay productos activos en el catálogo de prueba.</p>
            @endif
        </div>
    </section>

    <x-template-credit class="pos-credit small text-body-secondary" />
</section>
