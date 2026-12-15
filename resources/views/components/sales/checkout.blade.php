@props(['methods'])
@php($paymentIcons = ['Card' => 'credit-card', 'Transfer' => 'bank'])

<section class="pos-checkout" aria-labelledby="pos-checkout-title" x-cloak>
    <div class="pos-checkout-body">
        <header class="pos-checkout-heading">
            <x-ui.aurora-waves class="pos-checkout-waves" />
            <div class="pos-checkout-icon" aria-hidden="true"><x-icon name="cart" /></div>
            <div>
                <h2 class="pos-section-title mb-0" id="pos-checkout-title" tabindex="-1" x-ref="cartHeading">Venta en curso</h2>
                <span class="small text-body-secondary" x-text="itemCount + (itemCount === 1 ? ' artículo' : ' artículos')"></span>
            </div>
        </header>

        <x-sales.picker id="pos-customer" label="Seleccionar cliente" search-label="Nombre, DNI o teléfono"
            placeholder="Buscar por nombre, DNI o teléfono" items="customerChoices" selection="customerId"
            class="pos-customer-picker" x-on:pos-select.stop="customerId = $event.detail" />

        <section aria-labelledby="pos-cart-title">
            <h3 id="pos-cart-title" class="pos-section-title">Detalle de venta</h3>
            <div class="pos-empty pos-cart-empty" x-show="lines.length === 0">
                <span class="pos-empty-icon"><x-icon name="cart" /></span>
                <p class="fw-semibold mb-1">Aún no hay productos</p>
                <p class="mb-0">Selecciona un producto del catálogo para agregarlo a la venta.</p>
            </div>
            <ul class="pos-cart list-unstyled mb-0">
                <template x-for="line in lines" :key="line.key">
                    <li class="pos-line">
                        <x-sales.product-art class="pos-line-art" source="line.product" />
                        <div class="pos-line-name">
                            <strong x-text="line.product.name"></strong>
                            <small x-text="line.option.label + ' · ' + money(linePrice(line))"></small>
                        </div>
                        <div class="pos-line-controls">
                            <div class="pos-stepper" role="group" :aria-label="'Cantidad de ' + line.product.name + ', ' + line.option.label">
                                <button class="btn" type="button" @click="setQuantity(line, line.quantity - 1)" :disabled="line.quantity <= 1"
                                        :aria-label="'Reducir cantidad de ' + line.product.name"><i class="bi bi-dash" aria-hidden="true"></i></button>
                                <input class="form-control" type="number" min="1" step="1" inputmode="numeric"
                                       :aria-label="'Cantidad de ' + line.product.name + ', ' + line.option.label" :value="line.quantity"
                                       @change="setQuantity(line, Number($event.target.value)); $event.target.value = line.quantity">
                                <button class="btn" type="button" @click="setQuantity(line, line.quantity + 1)"
                                        :disabled="!canSet(line.product, line.option, line.quantity + 1)"
                                        :aria-label="'Aumentar cantidad de ' + line.product.name"><i class="bi bi-plus" aria-hidden="true"></i></button>
                            </div>
                            <strong class="pos-line-total" x-text="money(lineTotal(line))"></strong>
                            <button type="button" class="btn pos-remove" @click="removeLine(line)" :aria-label="'Quitar ' + line.product.name + ', ' + line.option.label">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                    </li>
                </template>
            </ul>
        </section>

        <section class="pos-payment-section" aria-labelledby="pos-payments-title">
            <h3 id="pos-payments-title" class="pos-section-title">Métodos de pago</h3>
            <div class="pos-payments">
                @forelse ($methods as $method)
                    <button type="button" class="pos-payment" :disabled="lines.length === 0"
                            :aria-pressed="paymentCodes.includes(@js($method->code))" @click="togglePayment(@js($method->code))">
                        <span class="pos-payment-mark" aria-hidden="true">
                            @if ($method->code === 'Cash')
                                <span class="pos-payment-symbol">S/</span>
                            @elseif ($method->code === 'Yape')
                                <img src="{{ asset('brand/yape-logo.png') }}" width="38" height="38" alt="">
                            @else
                                <i class="bi bi-{{ $paymentIcons[$method->code] ?? 'file-text' }}"></i>
                            @endif
                        </span>
                        <span class="pos-payment-label">{{ $method->name }}</span>
                    </button>
                @empty
                    <p class="text-body-secondary mb-0">No hay métodos de pago activos.</p>
                @endforelse
            </div>
            <div x-show="paymentCodes.length > 0" class="pos-payment-amounts">
                @foreach ($methods as $method)
                    <div x-show="paymentCodes.includes(@js($method->code))" class="pos-payment-amount">
                        <label for="amount-{{ $loop->index }}">Importe en {{ $method->name }}</label>
                        <span x-show="paymentCodes.length === 1" x-text="money(total)"></span>
                        <input id="amount-{{ $loop->index }}" class="form-control" type="number" inputmode="decimal" min="0.01" step="0.01"
                               x-show="paymentCodes.length > 1" x-model="payments[@js($method->code)]" :disabled="paymentCodes.length < 2">
                    </div>
                @endforeach
                <p class="mb-0" role="status" x-show="paymentCodes.length > 1" x-text="paymentStatus"></p>
            </div>
        </section>
    </div>

    <footer class="pos-checkout-footer">
        <dl class="pos-totals">
            <div><dt>Subtotal</dt><dd x-text="money(total)"></dd></div>
            <div><dt>Descuento</dt><dd x-text="money(0)"></dd></div>
        </dl>
        <div class="pos-grand-total">
            <x-ui.aurora-waves class="pos-total-waves" />
            <span>Total a pagar</span><strong x-text="money(total)"></strong>
        </div>
        <div class="pos-checkout-actions">
            <button class="btn btn-outline-secondary" type="button" :disabled="!lines.length || draft" @click="suspend()">
                <i class="bi bi-clock" aria-hidden="true"></i> Suspender venta
            </button>
            <button class="btn btn-outline-danger" type="button" :disabled="!lines.length" @click="$refs.discardDialog.showModal()">
                <i class="bi bi-trash" aria-hidden="true"></i> Descartar venta
            </button>
            <button type="button" class="btn btn-primary" :disabled="!lines.length" @click="$refs.summaryDialog.showModal()">
                <i class="bi bi-check-lg" aria-hidden="true"></i> Revisar venta
            </button>
        </div>
    </footer>

    <dialog class="pos-dialog" x-ref="variantDialog" aria-labelledby="pos-variant-title">
        <div class="pos-dialog-content">
            <h2 class="h4" id="pos-variant-title">Elige una <span x-text="selectedProduct?.type === 'Clothing' ? 'talla' : 'presentación'"></span></h2>
            <p class="text-body-secondary" x-text="selectedProduct?.name"></p>
            <label for="pos-variant" class="form-label fw-semibold">Variante</label>
            <select class="form-select" id="pos-variant" x-model="optionId" autofocus>
                <option value="" disabled>Elige una opción</option>
                <template x-for="option in selectedProduct?.options ?? []" :key="option.id">
                    <option :value="option.id" :disabled="!canAdd(selectedProduct, option)"
                            x-text="option.label + ' · ' + money(Math.round(Number(option.price) * 100)) + (canAdd(selectedProduct, option) ? '' : ' · Sin disponibilidad')"></option>
                </template>
            </select>
            <div class="pos-dialog-actions">
                <button class="btn btn-outline-secondary" type="button" @click="$refs.variantDialog.close()">Volver</button>
                <button class="btn btn-primary" type="button" :disabled="optionId === ''" @click="addVariant()">Agregar a la venta</button>
            </div>
        </div>
    </dialog>

    <dialog class="pos-dialog" x-ref="discardDialog" aria-labelledby="pos-discard-title">
        <div class="pos-dialog-content">
            <h2 class="h4" id="pos-discard-title">¿Descartar la venta?</h2>
            <p>Se quitarán los productos, el cliente y los importes de la venta en curso.</p>
            <div class="pos-dialog-actions">
                <button class="btn btn-outline-secondary" type="button" autofocus @click="$refs.discardDialog.close()">Seguir editando</button>
                <button class="btn btn-danger" type="button" @click="$refs.discardDialog.close(); clearCart()">Descartar venta</button>
            </div>
        </div>
    </dialog>

    <dialog class="pos-dialog" x-ref="summaryDialog" aria-labelledby="pos-summary-title" @cancel="if (submitting) $event.preventDefault()">
        <div class="pos-dialog-content">
            <h2 class="h4" id="pos-summary-title">Revisar venta</h2>
            <dl class="pos-totals my-3">
                <div><dt>Cliente</dt><dd x-text="customerName"></dd></div>
                <div><dt>Artículos</dt><dd x-text="itemCount"></dd></div>
                <div><dt>Total</dt><dd x-text="money(total)"></dd></div>
            </dl>
            @metisDemo
                <p id="pos-sale-unavailable" class="alert alert-info mb-0">El cobro estará disponible cuando se habilite el registro de ventas.</p>
                <div class="pos-dialog-actions">
                    <button class="btn btn-outline-secondary" type="button" autofocus @click="$refs.summaryDialog.close()">Volver</button>
                    <button class="btn btn-primary" type="button" disabled aria-describedby="pos-sale-unavailable">Finalizar venta</button>
                </div>
            @else
                <p class="alert alert-danger mb-0" role="alert" x-show="checkoutError" x-text="checkoutError"></p>
                <form class="pos-dialog-actions" method="post" action="{{ route('sales.store') }}" @submit.prevent="checkout($el)">
                    @csrf
                    <button class="btn btn-outline-secondary" type="button" autofocus :disabled="submitting" @click="$refs.summaryDialog.close()">Volver</button>
                    <button class="btn btn-primary" type="submit" :disabled="!canCheckout || submitting" x-text="submitting ? 'Registrando…' : 'Finalizar venta'">Finalizar venta</button>
                </form>
            @endmetisDemo
        </div>
    </dialog>
</section>
