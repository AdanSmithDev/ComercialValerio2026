const currency = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' });
const normalize = value => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
const cents = value => Math.round(Number(value) * 100);
const baseUnits = value => Math.round(Number(value) * 10_000);
const catalogViewKey = 'valerio.pos.catalogView';

export function posPicker(items, selectedId) {
    return {
        open: false,
        searchText: '',
        active: -1,

        get selected() {
            return items().find(item => item.id === selectedId());
        },

        get matches() {
            const query = normalize(this.searchText);
            if (!query) return items();
            const digits = /^[\d\s()+-]+$/.test(query) ? query.replace(/\D/g, '') : '';
            return items().filter(item => normalize(item.name).includes(query) || (digits && (
                (item.dni ?? '').includes(digits) || (item.phone ?? '').replace(/\D/g, '').includes(digits)
            )));
        },

        toggle() {
            if (this.open) {
                this.close(true);
                return;
            }
            this.open = true;
            this.searchText = '';
            this.active = -1;
        },

        close(returnFocus = false) {
            if (!this.open) return;
            this.open = false;
            if (returnFocus) this.$refs.trigger.focus();
        },

        move(direction) {
            const last = this.matches.length - 1;
            if (last < 0) return;
            this.active = this.active < 0 && direction < 0 ? last : Math.max(0, Math.min(last, this.active + direction));
            this.$nextTick(() => this.$refs.options?.querySelector('[data-highlighted="true"]')?.scrollIntoView({ block: 'nearest' }));
        },

        choose(item = this.matches[Math.max(this.active, 0)]) {
            if (!item) return;
            this.$dispatch('pos-select', item.id);
            this.close(true);
        },
    };
}

export function pointOfSale({ products, customers, submissionId }) {
    const genericId = customers.find(customer => customer.generic)?.id ?? '';
    const categories = new Map();
    for (const product of products) {
        const category = categories.get(product.categoryId) ?? {
            id: product.categoryId, name: product.category, count: 0, art: product.art,
        };
        category.count += 1;
        category.art ||= product.art;
        categories.set(category.id, category);
    }

    return {
        categories: [...categories.values()],
        customerChoices: customers.map(customer => ({
            ...customer,
            detail: [customer.dni && 'DNI ' + customer.dni, customer.phone && 'Tel. ' + customer.phone].filter(Boolean).join(' · '),
        })),
        catalogView: 'list',
        categoryScroll: { hasOverflow: false, canGoBack: false, canGoForward: false },
        customerId: genericId,
        categoryId: '',
        query: '',
        type: '',
        lines: [],
        payments: {},
        draft: null,
        message: '',
        selectedProduct: null,
        optionId: '',
        submitting: false,
        checkoutError: '',

        init() {
            try {
                if (localStorage.getItem(catalogViewKey) === 'cards') this.catalogView = 'cards';
            } catch {
                // La vista seleccionada sigue disponible durante esta sesión de página.
            }
        },

        setCatalogView(view) {
            this.catalogView = view;
            try {
                localStorage.setItem(catalogViewKey, view);
            } catch {
                // Algunos navegadores restringen el almacenamiento local.
            }
        },

        get categoryChoices() {
            return [{ id: '', name: 'Todas' }, ...this.categories];
        },

        get filteredProducts() {
            const query = normalize(this.query);
            const code = query.match(/^#?(\d+)$/)?.[1];
            return products.filter(product =>
                (!this.categoryId || product.categoryId === this.categoryId) &&
                (!this.type || product.type === this.type) &&
                (normalize(`${product.name} ${product.category}`).includes(query) || String(product.id) === code));
        },

        get itemCount() {
            return this.lines.reduce((sum, line) => sum + line.quantity, 0);
        },

        get total() {
            return this.lines.reduce((sum, line) => sum + this.lineTotal(line), 0);
        },

        get paymentCodes() {
            return Object.keys(this.payments);
        },

        get canCheckout() {
            return this.total > 0 && this.total <= 99_999_999_999_999 && this.customerId && this.paymentCodes.length > 0 &&
                this.paymentDifference === 0 && (this.paymentCodes.length === 1 ||
                    Object.values(this.payments).every(amount => /^\d+(?:\.\d{1,2})?$/.test(String(amount)) && cents(amount) > 0));
        },

        async checkout(form) {
            if (!this.canCheckout || this.submitting) return;
            this.submitting = true;
            this.checkoutError = '';
            const payload = {
                submission_id: submissionId,
                customer_id: Number(this.customerId),
                lines: this.lines.map(line => ({
                    product_id: line.product.id,
                    variant_id: line.option.id || null,
                    quantity: line.quantity,
                })),
                payments: this.paymentCodes.map(code => ({
                    code,
                    amount: this.paymentCodes.length === 1 ? (this.total / 100).toFixed(2) : String(this.payments[code]),
                })),
            };

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': new FormData(form).get('_token'),
                    },
                    body: JSON.stringify(payload),
                });
                if (response.status === 422) {
                    const { errors } = await response.json();
                    this.checkoutError = Object.values(errors).flat().join(' ');
                    return;
                }
                if (!response.ok) throw new Error('Error al registrar la venta');
                const { location } = await response.json();
                window.location.assign(location);
            } catch {
                this.checkoutError = 'No fue posible confirmar la venta. Reintenta con este mismo borrador para evitar duplicados.';
            } finally {
                this.submitting = false;
            }
        },

        get paymentDifference() {
            const paid = this.paymentCodes.length === 1
                ? this.total
                : Object.values(this.payments).reduce((sum, amount) => sum + (cents(amount) || 0), 0);
            return this.total - paid;
        },

        get paymentStatus() {
            const difference = this.paymentDifference;
            if (Object.values(this.payments).some(amount => amount !== '' && (!/^\d+(?:\.\d{1,2})?$/.test(String(amount)) || cents(amount) <= 0))) {
                return 'Ingresa importes positivos con hasta dos decimales.';
            }
            if (difference !== 0) {
                return (difference > 0 ? 'Por asignar ' : 'Excedente ') + this.money(Math.abs(difference));
            }
            return Object.values(this.payments).some(amount => amount === '')
                ? 'Completa el importe de cada medio seleccionado.'
                : 'Importes asignados al total';
        },

        get customerName() {
            return customers.find(customer => String(customer.id) === String(this.customerId))?.name
                ?? 'Selecciona un cliente';
        },

        money: value => currency.format(value / 100),

        scrollCategories(direction) {
            const list = this.$refs.categoryList;
            list.scrollBy({ left: direction * list.clientWidth * .8 });
        },

        selectCategory(id) {
            this.categoryId = id;
            this.$nextTick(() => this.$refs.categoryList.querySelector('[aria-pressed="true"]')
                ?.scrollIntoView({ block: 'nearest', inline: 'nearest' }));
        },

        updateCategoryScroll() {
            const list = this.$refs.categoryList;
            const maxScroll = list.scrollWidth - list.clientWidth;
            this.categoryScroll = {
                hasOverflow: maxScroll > 1,
                canGoBack: list.scrollLeft > 1,
                canGoForward: list.scrollLeft < maxScroll - 1,
            };
        },

        resetFilters() {
            this.categoryId = '';
            this.query = '';
            this.type = '';
        },

        catalogPrice(product) {
            const prices = product.options.map(option => cents(option.price));
            return prices.length
                ? (product.type === 'Fractional' && prices.length > 1 ? 'Desde ' : '') + this.money(Math.min(...prices))
                : 'Sin precio';
        },

        usedStock(product, option, key) {
            return this.lines
                .filter(line => line.key !== key && line.product.id === product.id &&
                    (product.type !== 'Clothing' || line.option.id === option.id))
                .reduce((used, line) => used + line.quantity * baseUnits(line.option.base), 0);
        },

        canSet(product, option, quantity) {
            const key = `${product.id}:${option.id}`;
            return Number.isSafeInteger(quantity) && quantity > 0 && quantity <= 2_147_483_647 &&
                this.usedStock(product, option, key) + quantity * baseUnits(option.base) <= baseUnits(option.stock);
        },

        canAdd(product, option) {
            const current = this.lines.find(line => line.product.id === product.id && line.option.id === option.id);
            return this.canSet(product, option, (current?.quantity ?? 0) + 1);
        },

        isAvailable(product) {
            return product.options.some(option => this.canAdd(product, option));
        },

        chooseProduct(product) {
            if (product.type === 'Fixed') {
                this.addLine(product, product.options[0]);
                return;
            }
            this.selectedProduct = product;
            this.optionId = String(product.options.find(option => this.canAdd(product, option))?.id ?? '');
            this.$nextTick(() => this.$refs.variantDialog.showModal());
        },

        addVariant() {
            const product = this.selectedProduct;
            const option = product.options.find(item => String(item.id) === this.optionId);
            if (option && this.addLine(product, option)) this.$refs.variantDialog.close();
        },

        addLine(product, option) {
            const key = `${product.id}:${option.id}`;
            const line = this.lines.find(line => line.key === key);
            if (!this.canAdd(product, option)) return false;

            if (line) {
                line.quantity += 1;
            } else {
                this.lines.push({ key, product, option, quantity: 1 });
            }
            this.message = `Agregado: ${product.name} · ${option.label}. ${this.itemCount} en la venta.`;
            return true;
        },

        setQuantity(line, value) {
            if (this.canSet(line.product, line.option, value)) {
                line.quantity = value;
                this.message = `${line.product.name} · Cantidad actualizada a ${value}.`;
            } else {
                this.message = 'Ingresa una cantidad entera dentro del stock disponible.';
            }
        },

        removeLine(line) {
            this.lines = this.lines.filter(item => item.key !== line.key);
            this.message = `Retirado: ${line.product.name}.`;
            this.$refs.cartHeading.focus();
        },

        linePrice(line) {
            const { wholesalePrice, wholesaleMinimum, type } = line.product;
            if (type !== 'Fractional' && wholesalePrice !== null && line.quantity >= wholesaleMinimum) {
                return cents(wholesalePrice);
            }
            return cents(line.option.price);
        },

        lineTotal(line) {
            return this.linePrice(line) * line.quantity;
        },

        togglePayment(code) {
            if (Object.hasOwn(this.payments, code)) {
                delete this.payments[code];
            } else {
                this.payments[code] = '';
            }
        },

        clearCart() {
            this.lines = [];
            this.payments = {};
            this.customerId = genericId;
            this.message = 'Venta descartada.';
            this.$refs.cartHeading.focus();
        },

        suspend() {
            this.draft = { lines: this.lines, customerId: this.customerId, payments: this.payments };
            this.lines = [];
            this.payments = {};
            this.customerId = genericId;
            this.message = 'Venta suspendida en esta página.';
            this.$nextTick(() => this.$refs.resume.focus());
        },

        resume() {
            ({ lines: this.lines, customerId: this.customerId, payments: this.payments } = this.draft);
            this.draft = null;
            this.message = 'Venta recuperada.';
            this.$refs.cartHeading.focus();
        },
    };
}
