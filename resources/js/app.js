import '@fontsource-variable/inter';
import Alpine from 'alpinejs';
import Dropdown from 'bootstrap/js/dist/dropdown';
import Modal from 'bootstrap/js/dist/modal';
import Tooltip from 'bootstrap/js/dist/tooltip';
import { SidebarManager } from './metis/components/sidebar.js';
import { mountTableFilters } from './metis/components/table-filters.js';
import { createSearchComponent } from './metis/utils/search-component.js';
import { ThemeManager } from './metis/utils/theme-manager.js';
import './metis/components/catalog.js';
import './metis/components/inventory.js';

document.querySelectorAll('[data-table-filters]').forEach(mountTableFilters);

new ThemeManager();
new SidebarManager();

document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(element => Tooltip.getOrCreateInstance(element));
document.querySelectorAll('[data-bs-toggle="dropdown"]').forEach(element => Dropdown.getOrCreateInstance(element));
document.querySelectorAll('.modal').forEach(element => Modal.getOrCreateInstance(element));

const sections = [...document.querySelectorAll('[data-section-title]')].map(item => ({
    title: item.dataset.sectionTitle,
    url: item.querySelector('a').href,
}));
const normalize = text => text.trim().toLocaleLowerCase('es').normalize('NFD').replace(/\p{Diacritic}/gu, '');

const searchComponent = createSearchComponent({
    delayMs: 0,
    getResults: query => sections.filter(section => normalize(section.title).includes(normalize(query))),
});

Alpine.data('searchComponent', () => ({ ...searchComponent(), open: false }));
const demoRoute = document.body.dataset.metisDemo;
const demo = demoRoute ? await import('./metis/demo/setup.js') : null;
demo?.registerDemo(Alpine, demoRoute);
if (document.body.dataset.page === 'point-of-sale') {
    const { pointOfSale, posPicker } = await import('./metis/components/point-of-sale.js');
    Alpine.data('pointOfSale', pointOfSale);
    Alpine.data('posPicker', posPicker);
}
if (document.querySelector('[data-order-builder]')) {
    const { orderBuilder } = await import('./metis/components/order-builder.js');
    Alpine.data('orderBuilder', orderBuilder);
}
Alpine.start();

document.querySelectorAll('button[data-metis-action]').forEach(button => {
    button.disabled = false;
});

const searchInput = document.querySelector('[data-search-input]');
const isMac = /Mac|iPhone|iPad|iPod/i.test(navigator.userAgentData?.platform || navigator.platform);

if (searchInput && isMac) {
    searchInput.placeholder = searchInput.placeholder.replace('Ctrl+K', '⌘K');
}

document.addEventListener('keydown', event => {
    const isSearchShortcut = (event.ctrlKey || event.metaKey) && !event.altKey && !event.shiftKey && event.code === 'KeyK';
    if (isSearchShortcut && searchInput?.getClientRects().length) {
        event.preventDefault();
        searchInput.focus();
    }
});

const fullscreenButton = document.querySelector('[data-fullscreen-toggle]');
if (fullscreenButton && !document.fullscreenEnabled) fullscreenButton.disabled = true;

fullscreenButton?.addEventListener('click', async () => {
    try {
        if (document.fullscreenElement) {
            await document.exitFullscreen();
        } else {
            await document.documentElement.requestFullscreen();
        }
    } catch (error) {
        // El navegador puede rechazar la acción si se pierde el gesto del usuario.
        if (error.name !== 'TypeError' && error.name !== 'NotAllowedError') throw error;
    }
});
if (fullscreenButton) fullscreenButton.dataset.fullscreenReady = 'true';

const dashboard = document.querySelector('[data-dashboard-charts]');
if (dashboard || demoRoute === 'dashboard') {
    const { DashboardManager, operationalChart } = await import('./metis/components/dashboard.js');
    const chartData = dashboard
        ? operationalChart(JSON.parse(dashboard.dataset.dashboardCharts))
        : demo.chartFor(demoRoute);
    new DashboardManager(chartData);
} else {
    const chartElements = document.querySelectorAll('[data-empty-chart]');
    if (chartElements.length) {
        const { mountEmptyCharts } = await import('./metis/components/empty-charts.js');
        mountEmptyCharts(chartElements, demo?.chartFor(demoRoute));
    }
}

const stockChart = document.querySelector('[data-stock-chart]');
if (stockChart) {
    const { mountStockChart } = await import('./metis/components/stock-chart.js');
    await mountStockChart(stockChart);
}

const activityChart = document.querySelector('[data-activity-chart]');
if (activityChart) {
    const { mountActivityChart } = await import('./metis/components/activity-chart.js');
    await mountActivityChart(activityChart);
}
