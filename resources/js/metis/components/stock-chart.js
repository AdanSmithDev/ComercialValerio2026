import ApexCharts from '../utils/apex.js';

const seriesTokens = ['fixed', 'clothing', 'fractional'];

export async function mountStockChart(element) {
    const data = JSON.parse(element.dataset.stockChart)
        .map((row, index) => ({ ...row, token: seriesTokens[index] }))
        .filter(row => row.count > 0);

    function themeOptions() {
        const style = getComputedStyle(element);
        return {
            colors: data.map(row => style.getPropertyValue(`--valerio-chart-${row.token}`).trim()),
            stroke: { colors: [style.getPropertyValue('--surface-panel').trim()] },
            chart: { foreColor: style.getPropertyValue('--ink-secondary').trim() },
        };
    }

    const theme = themeOptions();
    const chart = new ApexCharts(element, {
        ...theme,
        chart: {
            ...theme.chart,
            type: 'donut',
            height: 260,
            animations: { enabled: !matchMedia('(prefers-reduced-motion: reduce)').matches },
            accessibility: { description: 'Productos por modalidad' },
        },
        labels: data.map(row => row.label),
        series: data.map(row => row.count),
        legend: { show: false },
        dataLabels: { enabled: false },
        plotOptions: {
            pie: {
                donut: {
                    size: '72%',
                    labels: {
                        show: true,
                        total: { show: true, showAlways: true, label: 'Productos' },
                        value: { fontSize: '1.625rem', fontWeight: 700 },
                    },
                },
            },
        },
    });
    await chart.render();
    new MutationObserver(() => chart.updateOptions(themeOptions(), false, false))
        .observe(document.documentElement, { attributeFilter: ['data-bs-theme'] });
}
