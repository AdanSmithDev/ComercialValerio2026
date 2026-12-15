@props(['payments' => false, 'fields' => []])

<div x-data="demoTransaction" x-cloak>
    <div class="row g-4">
        <div class="col-lg-8">
            <section class="card mb-4">
                <div class="card-header"><h2 class="h5 card-title mb-0">Datos del registro</h2></div>
                <div class="card-body">
                    <label for="demo-customer" class="form-label">Cliente de prueba</label>
                    <select id="demo-customer" class="form-select" x-model="customerId">
                        <option value="">Selecciona un cliente ficticio</option>
                        <template x-for="customer in customers" x-bind:key="customer.id">
                            <option x-bind:value="customer.id" x-text="customer.cells[0]"></option>
                        </template>
                    </select>
                    @if (count($fields) > 1)
                        <div class="mt-3"><x-modules.preview-fields prefix="demo-order-fields" :fields="array_slice($fields, 1)" interactive /></div>
                    @endif
                </div>
            </section>

            <section class="card">
                <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                    <h2 class="h5 card-title mb-0">Productos</h2>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                            data-bs-target="#demo-order-product" data-metis-action disabled>
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Agregar producto
                    </button>
                </div>
                <div class="table-responsive" tabindex="0" role="region" aria-label="Productos del borrador">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr><th scope="col">Producto</th><th scope="col">Cantidad</th><th scope="col">Importe</th><th scope="col">Acción</th></tr>
                        </thead>
                        <tbody>
                            <template x-for="item in items" x-bind:key="item.id">
                                <tr>
                                    <th scope="row" x-text="item.name"></th>
                                    <td x-text="item.quantity"></td>
                                    <td x-text="formatPrice(item.price * item.quantity)"></td>
                                    <x-modules.row-actions>
                                        <x-modules.row-action icon="trash" tone="danger" x-on:click="removeItem(item.id)"
                                            x-bind:aria-label="'Quitar ' + item.name">Quitar</x-modules.row-action>
                                    </x-modules.row-actions>
                                </tr>
                            </template>
                            <tr x-show="!items.length"><td colspan="4" class="text-muted text-center py-4">Agrega un producto de muestra.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-lg-4">
            <section class="card">
                <div class="card-header"><h2 class="h5 card-title mb-0">Resumen de demostración</h2></div>
                <div class="card-body">
                    <dl class="d-flex justify-content-between mb-0"><dt>Total de prueba</dt><dd class="mb-0 fw-semibold" x-text="total"></dd></dl>
                    @if ($payments)
                        <div class="mt-3">
                            <label for="demo-payment" class="form-label">Medio de pago de prueba</label>
                            <select id="demo-payment" class="form-select">
                                <option value="">Selecciona un medio</option>
                                <option>Efectivo</option><option>Tarjeta</option><option>Transferencia</option>
                            </select>
                        </div>
                    @endif
                </div>
                <div class="card-footer">
                    <button class="btn btn-primary w-100" type="button" x-bind:disabled="!items.length" x-on:click="showSummary">Revisar simulación</button>
                    <p class="alert alert-success mt-3 mb-0" role="status" x-show="status" x-transition x-text="status"></p>
                </div>
            </section>
        </div>
    </div>

    <div class="modal fade" id="demo-order-product" tabindex="-1" aria-labelledby="demo-order-product-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" x-on:submit.prevent="addItem">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="demo-order-product-title">Agregar producto</h2>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar" x-ref="closeProduct"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="demo-product">Producto de prueba</label>
                        <select id="demo-product" class="form-select" x-model="productId" required>
                            <option value="">Selecciona un producto</option>
                            <template x-for="product in products" x-bind:key="product.id">
                                <option x-bind:value="product.id" x-text="product.cells[0]"></option>
                            </template>
                        </select>
                    </div>
                    <label class="form-label" for="demo-quantity">Cantidad de prueba</label>
                    <input id="demo-quantity" type="number" class="form-control" x-model.number="quantity" min="1" max="999" required>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cerrar</button>
                    <button class="btn btn-primary" type="submit">Agregar a la muestra</button>
                </div>
            </form>
        </div>
    </div>
</div>
