const money = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' });
const cents = value => Math.round(Number(value ?? 0) * 100);

export function orderBuilder({ products, lines, special, charge, discount, voucher }) {
    const catalog = new Map(products.map(product => [String(product.id), product]));
    let nextKey = 0;
    const row = (line = {}) => ({
        key: nextKey++,
        product: String(line?.product_id ?? ''),
        variant: String(line?.variant_id ?? ''),
        quantity: line?.quantity ?? 1,
    });

    return {
        lines: lines.length ? lines.map(row) : [row()],
        voucher,
        product(line) { return catalog.get(line.product); },
        add() { this.lines.push(row()); },
        remove(index) { this.lines.splice(index, 1); },
        selectProduct(line) { line.variant = ''; },
        option(line) {
            const product = this.product(line);
            if (product?.type === 'Fixed') return product.options[0];
            return product?.options.find(item => String(item.id) === line.variant);
        },
        price(line) {
            const product = this.product(line);
            const option = this.option(line);
            if (!option) return 0;
            const wholesale = product.wholesalePrice !== null && (special || Number(line.quantity) >= product.wholesaleMinimum);
            return cents(wholesale ? product.wholesalePrice : option.price);
        },
        get subtotal() { return this.lines.reduce((sum, line) => sum + this.price(line) * Number(line.quantity || 0), 0); },
        get total() { return this.subtotal + cents(charge) - (this.voucher ? cents(discount) : 0); },
        format(centsValue) { return money.format(centsValue / 100); },
        stockLabel(line) {
            return this.option(line)?.stockLabel ?? '';
        },
    };
}
