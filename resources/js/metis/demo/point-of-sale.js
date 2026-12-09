const currency = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' });
const quantityFormat = new Intl.NumberFormat('es-PE', { maximumFractionDigits: 4 });
const normalize = value => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase().trim();
const cents = value => Math.round(Number(value) * 100);
const baseUnits = value => Math.round(Number(value) * 10_000);

export function pointOfSale({ products, customers }) {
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

        get filteredProducts() {
            const query = normalize(this.query);
            return products.filter(product =>
                (!this.categoryId || product.categoryId === this.categoryId) &&
                (!this.type || product.type === this.type) &&
                normalize(`${product.name} ${product.category}`).includes(query));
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
        stockLabel: value => quantityFormat.format(Number(value)),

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
            return Number.isSafeInteger(quantity) && quantity > 0 &&
                this.usedStock(product, option, key) + quantity * baseUnits(option.base) <= baseUnits(option.stock);
        },

        canAdd(product, option) {
            const current = this.lines.find(line => line.product.id === product.id && line.option.id === option.id);
            return this.canSet(product, option, (current?.quantity ?? 0) + 1);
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
            this.message = `Agregado: ${product.name} · ${option.label}. ${this.itemCount} en el borrador.`;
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
            this.message = 'Borrador descartado.';
            this.$refs.cartHeading.focus();
        },

        suspend() {
            this.draft = { lines: this.lines, customerId: this.customerId, payments: this.payments };
            this.lines = [];
            this.payments = {};
            this.customerId = genericId;
            this.message = 'Borrador suspendido en esta página.';
            this.$nextTick(() => this.$refs.resume.focus());
        },

        resume() {
            ({ lines: this.lines, customerId: this.customerId, payments: this.payments } = this.draft);
            this.draft = null;
            this.message = 'Borrador recuperado.';
            this.$refs.cartHeading.focus();
        },
    };
}
