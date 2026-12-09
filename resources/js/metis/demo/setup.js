import { getChart, getRows, getStatistics, getStatusBreakdown } from './fixtures.js';
import { createRegistry } from './registry.js';
import { pointOfSale } from './point-of-sale.js';

const money = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' });

export const chartFor = route => (type, days, id) => getChart(route, type, days, id);

export function registerDemo(Alpine, route) {
    if (route === 'sales.create') Alpine.data('pointOfSale', pointOfSale);
    Alpine.data('demoRegistry', createRegistry(route));
    Alpine.data('demoDashboard', () => ({ orders: getRows('orders.index').slice(0, 5) }));
    Alpine.data('demoBreakdown', () => ({ statuses: getStatusBreakdown(route) }));
    Alpine.data('demoSelect', source => ({
        options: source === 'variants' ? ['Sin variante', 'Talla de prueba', 'Presentación de prueba']
            : getRows(source).map(row => row.cells[0]),
    }));
    Alpine.data('demoTransaction', () => ({
        customers: getRows('customers.index').slice(0, 6),
        products: getRows('products.index').filter(row =>
            route !== 'orders.special.create' || row.cells[1] === 'Hilos'),
        customerId: '',
        productId: '',
        quantity: 1,
        items: [],
        status: '',

        get total() {
            return money.format(this.items.reduce((sum, item) => sum + item.price * item.quantity, 0));
        },

        addItem() {
            const product = this.products.find(row => row.id === this.productId);
            const quantity = Number(this.quantity);
            if (!product || !Number.isSafeInteger(quantity) || quantity <= 0 || quantity > 999) return;

            const existing = this.items.find(item => item.id === product.id);
            if (existing) {
                existing.quantity += quantity;
            } else {
                this.items.push({ id: product.id, name: product.cells[0], price: product.amount, quantity });
            }

            this.status = '';
            this.$refs.closeProduct.click();
        },

        removeItem(id) {
            this.items = this.items.filter(item => item.id !== id);
            this.status = '';
        },

        showSummary() {
            this.status = 'Simulación completada. El total y los productos permanecen en esta pantalla.';
        },

        formatPrice: value => money.format(value),
    }));

    const values = getStatistics(route);
    document.querySelectorAll('[data-demo-stat]').forEach((element, index) => {
        const value = values[index];
        if (value !== undefined) element.textContent = typeof value === 'number' ? value.toLocaleString('es-PE') : value;
    });
}
