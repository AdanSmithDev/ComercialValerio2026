import Modal from 'bootstrap/js/dist/modal';
import { tableSearchDelay } from '../components/table-filters.js';
import { getRows } from './fixtures.js';

const normalize = value => String(value).normalize('NFD').replace(/\p{Diacritic}/gu, '').toLocaleLowerCase('es');

export function createRegistry(route) {
    return () => ({
        rows: getRows(route),
        filters: {},
        appliedFilters: {},
        filterTimer: null,
        sortColumn: 0,
        direction: 1,
        viewMode: 'list',
        currentPage: 1,
        itemsPerPage: 6,
        selected: [],
        detail: null,

        setViewMode(mode) {
            this.viewMode = mode;
        },

        filterRows() {
            window.clearTimeout(this.filterTimer);
            this.appliedFilters = { ...this.filters };
            this.currentPage = 1;
            this.selected = [];
        },

        scheduleFilters() {
            window.clearTimeout(this.filterTimer);
            this.filterTimer = window.setTimeout(() => this.filterRows(), tableSearchDelay);
        },

        clearFilters() {
            this.filters = {};
            this.filterRows();
        },

        get filteredRows() {
            const query = normalize(this.appliedFilters.q ?? '').trim();
            const matches = this.rows.filter(row => row.cells.some(value => normalize(value).includes(query))
                && Object.entries(this.appliedFilters).every(([key, value]) => {
                    if (key === 'q' || key === 'limit' || !value) return true;
                    if (key === 'from') return row.filters.date >= value;
                    if (key === 'to') return row.filters.date <= value;
                    if (key === 'period') return row.filters.date?.startsWith(value);
                    return row.filters[key] === value;
                }))
                .sort((a, b) => this.direction * String(a.cells[this.sortColumn]).localeCompare(
                    String(b.cells[this.sortColumn]), 'es', { numeric: true },
                ));
            const limit = Number(this.appliedFilters.limit);
            return Number.isSafeInteger(limit) && limit > 0 ? matches.slice(0, limit) : matches;
        },

        sortBy(column) {
            if (this.sortColumn === column) {
                this.direction = -this.direction;
            } else {
                this.sortColumn = column;
                this.direction = 1;
            }
            this.currentPage = 1;
        },

        // Paginación del componente Orders de Metis, sobre registros de muestra.
        get paginatedRows() {
            const start = (this.currentPage - 1) * this.itemsPerPage;
            return this.filteredRows.slice(start, start + this.itemsPerPage);
        },

        get totalPages() {
            return Math.ceil(this.filteredRows.length / this.itemsPerPage);
        },

        goToPage(page) {
            if (page >= 1 && page <= this.totalPages) {
                this.currentPage = page;
            }
        },

        get allSelected() {
            return this.paginatedRows.length > 0 && this.paginatedRows.every(row => this.selected.includes(row.id));
        },

        toggleAll(checked) {
            const pageIds = this.paginatedRows.map(row => row.id);
            this.selected = this.selected.filter(id => !pageIds.includes(id));
            if (checked) this.selected.push(...pageIds);
        },

        openDetail(row, button) {
            this.detail = row;
            const modal = this.$refs.detailModal;
            modal.addEventListener('hidden.bs.modal', () => button.focus(), { once: true });
            Modal.getOrCreateInstance(modal).show();
        },
    });
}
