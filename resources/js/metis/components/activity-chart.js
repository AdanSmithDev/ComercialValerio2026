import ApexCharts from '../utils/apex.js';

export async function mountActivityChart(element) {
    const source = element.parentElement.querySelector('[data-activity-chart-source]');
    const dataOptions = rows => ({
        series: [
            { name: 'Ventas', data: rows.map(row => row.Sale) },
            { name: 'Entregas', data: rows.map(row => row.Order) },
        ],
        xaxis: { categories: rows.map(row => row.label), tickAmount: Math.min(rows.length, 7) },
    });
    const themeOptions = () => {
        const style = getComputedStyle(element);
        return {
            colors: ['fixed', 'clothing'].map(name => style.getPropertyValue('--valerio-chart-' + name).trim()),
            chart: { foreColor: style.getPropertyValue('--ink-secondary').trim() },
            grid: { borderColor: style.getPropertyValue('--bs-border-color').trim() },
            tooltip: { theme: document.documentElement.dataset.bsTheme },
        };
    };
    let chart;
    let rendered;
    let data;

    async function refresh() {
        const nextData = source.textContent;
        if (nextData === data) return;
        data = nextData;
        const rows = JSON.parse(data);
        element.hidden = rows.length === 0;
        if (element.hidden) return;
        const theme = themeOptions();

        if (!chart) {
            chart = new ApexCharts(element, {
                ...theme,
                ...dataOptions(rows),
                chart: {
                    ...theme.chart,
                    type: 'bar',
                    stacked: true,
                    height: 260,
                    toolbar: { show: false },
                    animations: { enabled: !matchMedia('(prefers-reduced-motion: reduce)').matches },
                    accessibility: { description: 'Ventas completadas y pedidos entregados por fecha' },
                },
                yaxis: { decimalsInFloat: 0, min: 0 },
                dataLabels: { enabled: false },
            });
            rendered = chart.render();
            return rendered;
        }

        await rendered;
        if (data === nextData) await chart.updateOptions({ ...theme, ...dataOptions(rows) }, false, false);
    }

    new MutationObserver(refresh).observe(source, { childList: true });
    new MutationObserver(async () => {
        await rendered;
        if (chart && !element.hidden) await chart.updateOptions(themeOptions(), false, false);
    }).observe(document.documentElement, { attributeFilter: ['data-bs-theme'] });
    await refresh();
}
