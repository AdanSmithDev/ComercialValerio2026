import ApexCharts from '../utils/apex.js';
import { categorical } from '../utils/chart-palette.js';

// Adaptado de los gráficos de Products, Orders y Reports de Metis.
const types = {
    area: {
        stroke: { curve: 'smooth', width: 2 },
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.05 } },
    },
    bar: { plotOptions: { bar: { borderRadius: 6, columnWidth: '55%' } } },
    donut: { plotOptions: { pie: { donut: { size: '60%' } } }, legend: { position: 'bottom' } },
    radar: { stroke: { width: 2 }, plotOptions: { radar: { polygons: { strokeColors: 'var(--bs-border-color)' } } } },
};

export function mountEmptyCharts(elements, demoChart) {
    for (const element of elements) {
        const type = element.dataset.emptyChart;
        const height = Number(element.dataset.chartHeight);
        if (!Object.hasOwn(types, type) || !Number.isFinite(height) || height <= 0) continue;
        const periodButtons = [...element.closest('.card').querySelectorAll('[data-overview-period]')];
        const emptyText = days => days ? `Sin datos para los últimos ${days} días.` : 'Sin datos disponibles.';

        const demoOptions = demoChart?.(type, Number(periodButtons[0]?.dataset.overviewPeriod ?? 7), element.id);
        const chart = new ApexCharts(element, {
            ...types[type],
            series: [],
            colors: categorical(3),
            dataLabels: { enabled: false },
            xaxis: { categories: [], labels: { show: false }, axisBorder: { show: false } },
            yaxis: { labels: { show: false } },
            grid: { borderColor: 'var(--bs-border-color)', strokeDashArray: 4 },
            noData: { text: emptyText(periodButtons[0]?.dataset.overviewPeriod), style: { color: 'var(--ink-secondary)', fontFamily: 'inherit' } },
            ...demoOptions,
            chart: { type, height, width: '100%', toolbar: { show: false }, zoom: { enabled: false },
                animations: { enabled: !matchMedia('(prefers-reduced-motion: reduce)').matches }, ...demoOptions?.chart },
        });

        chart.render();
        for (const button of periodButtons) {
            button.addEventListener('click', () => {
                for (const option of periodButtons) {
                    const active = option === button;
                    option.classList.toggle('active', active);
                    option.setAttribute('aria-pressed', String(active));
                }
                const days = button.dataset.overviewPeriod;
                chart.updateOptions(demoChart ? demoChart(type, Number(days), element.id) : { noData: { text: emptyText(days) } });
            });
        }
    }
}
