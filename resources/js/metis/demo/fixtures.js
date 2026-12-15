const money = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' });
const catalog = [
    ['Arroz extra', 'Víveres', 'Unidad fija', 'fixed'],
    ['Polo básico', 'Vestimenta', 'Vestimenta', 'clothing'],
    ['Aceite vegetal', 'Víveres', 'Fraccionable', 'fractional'],
    ['Ovillo de algodón', 'Hilos', 'Unidad fija', 'fixed'],
    ['Sandalias', 'Calzado', 'Vestimenta', 'clothing'],
    ['Agua de mesa', 'Bebidas', 'Fraccionable', 'fractional'],
    ['Set de cucharas', 'Utensilios', 'Unidad fija', 'fixed'],
    ['Gorro tejido', 'Vestimenta', 'Vestimenta', 'clothing'],
    ['Lentejas', 'Víveres', 'Fraccionable', 'fractional'],
    ['Ovillo acrílico', 'Hilos', 'Unidad fija', 'fixed'],
    ['Botella térmica', 'Utensilios', 'Unidad fija', 'fixed'],
    ['Bolsa reutilizable', 'Utensilios', 'Unidad fija', 'fixed'],
];
const statuses = {
    active: ['Activo', 'success'], inactive: ['Inactivo', 'secondary'],
    completed: ['Completada', 'success'], cancelled: ['Cancelada', 'danger'],
    processing: ['En proceso', 'warning'], delivered: ['Entregado', 'success'], cancelledOrder: ['Cancelado', 'danger'],
    available: ['Con stock', 'success'], low: ['Stock bajo', 'warning'], out: ['Sin stock', 'danger'],
    success: ['Exitoso', 'success'], failure: ['Fallido', 'danger'],
};

function rows(prefix, count, make) {
    return Array.from({ length: count }, (_, index) => {
        const id = `${prefix}-${String(index + 1).padStart(3, '0')}`;
        const date = `2026-11-${String(index % 28 + 1).padStart(2, '0')}`;
        return { id, ...make(index, id, date) };
    });
}

function sample(cells, filters = {}, state = null, amount = 0) {
    const [badge = '', tone = 'secondary'] = statuses[state] ?? [];
    return { cells, filters, state, amount, badge, tone };
}

const products = rows('PR', catalog.length, index => {
    const [name, category, label, type] = catalog[index];
    const price = (index + 2) * 2.5;
    const status = index % 7 === 6 ? 'inactive' : 'active';
    return sample([name, category, label, money.format(price), index * 3 + 2, statuses[status][0]], { type, status }, status, price);
});

const transactionDate = index => `2026-11-${String(1 + Math.floor(index * 0.7)).padStart(2, '0')}`;

const sales = rows('VT', 24, (index, id) => {
    const date = transactionDate(index);
    const total = 15 + ((index * 29) % 140);
    const status = index % 6 === 1 ? 'cancelled' : 'completed';
    return sample([id, date, `Cliente Demo ${index % 9 + 1}`, money.format(total), statuses[status][0]], { date, status }, status, total);
});

const orders = rows('PE', 16, (index, id) => {
    const date = transactionDate(index);
    const state = ['processing', 'delivered', 'delivered', 'cancelledOrder'][index % 4];
    const status = state === 'cancelledOrder' ? 'cancelled' : state;
    const type = index % 3 === 0 ? 'special' : 'delivery';
    const total = 12 + ((index * 19) % 75);
    return sample([id, `Cliente Demo ${index % 8 + 1}`, type === 'special' ? 'Especial' : 'A domicilio', money.format(total), statuses[state][0], date], { type, status, date }, state, total);
});

const inventory = rows('ST', catalog.length, index => {
    const [name, , label] = catalog[index];
    const stock = [28, 9, 4, 36, 0, 16][index % 6];
    const reserved = stock > 4 ? 2 : 0;
    const status = stock === 0 ? 'out' : stock <= 4 ? 'low' : 'available';
    return sample([name, label === 'Unidad fija' ? '—' : label, stock, reserved, stock - reserved, 5],
        { stock: status }, status, stock);
});

const customers = rows('CL', 18, index => {
    const status = index % 5 === 4 ? 'inactive' : 'active';
    return sample([`Cliente Demo ${String(index + 1).padStart(2, '0')}`, `DNI-DEMO-${index + 1}`, '—', `Sector ficticio ${index % 3 + 1}`, statuses[status][0]], { status }, status);
});

const employees = rows('EM', 11, (index, id, date) => {
    const status = index % 5 === 4 ? 'inactive' : 'active';
    return sample([`Empleado Demo ${index + 1}`, `demo-personal-${index + 1}`, statuses[status][0], date], { status }, status);
});

const accessLog = rows('AC', 15, (index, id, date) => {
    const result = index % 3 === 0 ? 'failure' : 'success';
    const username = `demo-personal-${index % 4 + 1}`;
    return sample([`${date} 09:30`, username, statuses[result][0], '192.0.2.1'], { date, result, user_id: username }, result);
});

const categories = rows('CA', 6, index => {
    const name = ['Víveres', 'Vestimenta', 'Hilos', 'Calzado', 'Bebidas', 'Utensilios'][index];
    return sample([name, 'Activa', products.filter(product => product.cells[1] === name).length], { status: 'active' }, 'active');
});

const movements = rows('MO', 14, (index, id, date) => {
    const [type, label] = [['entry', 'Entrada'], ['exit', 'Salida'], ['adjustment', 'Ajuste']][index % 3];
    return sample([date, catalog[index % catalog.length][0], '—', label, index % 6 + 1, `Personal Demo ${index % 3 + 1}`], { date, type });
});

const reports = rows('RE', 12, (index, id, date) => {
    const total = 90 + index * 23;
    return sample([date, index % 3 + 1, index % 4, money.format(total)], { date }, null, total);
});

const rotation = rows('RO', catalog.length, (index, id, date) => {
    const [name, category] = catalog[index];
    return sample([name, category, index * 3 + 1, money.format(12 + index * 7)], { date }, null, 12 + index * 7);
});

const pages = {
    'dashboard': sales,
    'sales.index': sales, 'sales.create': sales,
    'orders.index': orders, 'orders.create': orders, 'orders.special.create': orders,
    'products.index': products, 'admin.products.index': products,
    'inventory.index': inventory, 'admin.inventory.movements.index': movements,
    'customers.index': customers, 'admin.employees.index': employees,
    'admin.access-log.index': accessLog, 'admin.categories.index': categories,
    'admin.reports.daily': reports, 'admin.reports.monthly': reports, 'admin.reports.rotation': rotation,
};

export function getRows(route) {
    return pages[route] ?? [];
}

const count = (data, state) => data.filter(row => row.state === state).length;
const sum = data => data.reduce((total, row) => total + row.amount, 0);

export function getStatusBreakdown(route) {
    const states = route === 'sales.index'
        ? ['completed', 'cancelled']
        : ['processing', 'delivered', 'cancelledOrder'];
    const data = getRows(route);
    return states.map(state => {
        const total = count(data, state);
        return { label: statuses[state][0], tone: statuses[state][1], total, share: Math.round(total * 100 / data.length) };
    });
}

export function getStatistics(route) {
    const data = getRows(route);
    const totals = {
        'dashboard': [customers.length, sales.length, orders.length, inventory.length],
        'sales.index': [data.length, count(data, 'completed'), count(data, 'cancelled'), money.format(sum(data.filter(row => row.state === 'completed')))],
        'orders.index': [data.length, count(data, 'delivered'), count(data, 'processing'), count(data, 'cancelledOrder')],
        'products.index': [data.length, ...['fixed', 'clothing', 'fractional'].map(type => data.filter(row => row.filters.type === type).length)],
        'inventory.index': [data.length, ...['available', 'low', 'out'].map(state => count(data, state))],
        'customers.index': [data.length, count(data, 'active'), count(data, 'inactive'), 4],
        'admin.employees.index': [data.length, count(data, 'active'), count(data, 'inactive'), 4],
        'admin.reports.daily': [sumColumn(data, 1), sumColumn(data, 2), sumColumn(data, 1) + sumColumn(data, 2), money.format(sum(data))],
        'admin.reports.rotation': [data.length, sumColumn(data, 2), money.format(sum(data)), new Set(data.map(row => row.cells[1])).size],
    };
    return totals[route] ?? totals[route.replace('admin.products', 'products').replace('reports.monthly', 'reports.daily')] ?? [];
}

function sumColumn(data, index) {
    return data.reduce((total, row) => total + row.cells[index], 0);
}

export function getChart(route, type, days = 7, id = '') {
    let data = getRows(route);
    if (route === 'sales.index' || route === 'orders.index') {
        if (type === 'donut') {
            const breakdown = getStatusBreakdown(route);
            return {
                series: breakdown.map(item => item.total),
                labels: breakdown.map(item => item.label),
                colors: breakdown.map(item => `var(--bs-${item.tone})`),
                plotOptions: { pie: { donut: { size: '70%' } } },
                legend: { show: false },
                dataLabels: { enabled: true },
            };
        }
        if (type === 'area') {
            // Metis Orders usa un eje para operaciones y otro para importes.
            const operations = route === 'sales.index' ? 'Ventas' : 'Pedidos';
            const lastDate = new Date(data.at(-1).filters.date);
            const periods = Array.from({ length: days }, (_, index) => {
                const date = new Date(lastDate.getTime() - (days - index - 1) * 86_400_000).toISOString().slice(0, 10);
                return { date, rows: data.filter(row => row.filters.date === date) };
            });
            return {
                series: [
                    { name: operations, data: periods.map(period => period.rows.length) },
                    { name: 'Importe', data: periods.map(period => sum(period.rows)) },
                ],
                fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.7, opacityTo: 0.3 } },
                xaxis: { categories: periods.map(period => period.date.slice(5)), tickAmount: 7 },
                yaxis: [{ title: { text: operations }, decimalsInFloat: 0 }, { opposite: true, title: { text: 'Importe (S/)' } }],
                tooltip: { y: [{ formatter: value => String(value) }, { formatter: value => money.format(value) }] },
            };
        }
    }
    if (route === 'dashboard') {
        if (id === 'salesByCategoryChart') {
            const totals = new Map();
            sales.forEach((sale, index) => {
                if (sale.state !== 'completed') return;
                const category = catalog[index % catalog.length][1];
                totals.set(category, (totals.get(category) ?? 0) + sale.amount);
            });
            return { points: [...totals].map(([x, y]) => ({ x, y })) };
        }
        if (id === 'userGrowthChart') data = customers;
        if (type === 'donut') data = orders;
    }
    if (type === 'donut') {
        const groups = new Map();
        for (const row of data) {
            let label = row.badge || 'Registrado';
            if (row.filters.type && route.includes('products')) label = row.cells[2];
            if (route.includes('reports')) label = route.endsWith('rotation') ? row.cells[1] : ['Efectivo', 'Tarjeta', 'Transferencia'][groups.size % 3];
            groups.set(label, (groups.get(label) ?? 0) + 1);
        }
        return { series: [...groups.values()], labels: [...groups.keys()] };
    }
    if (type === 'radialBar') return { series: [Math.round(100 * count(inventory, 'available') / inventory.length)], labels: ['Con stock'] };
    const length = Math.min(data.length, days === 365 ? 12 : days);
    const points = data.slice(0, length);
    const useAmount = points.some(row => row.amount > 0);
    return {
        series: [{ name: useAmount ? 'Valor de muestra' : 'Registros de muestra', data: points.map((row, index) => useAmount ? row.amount : (index % 4) + 1) }],
        xaxis: { categories: points.map((row, index) => row.filters.date?.slice(5) ?? String(index + 1)), labels: { show: length <= 16 } },
        yaxis: { labels: { show: true } },
    };
}
