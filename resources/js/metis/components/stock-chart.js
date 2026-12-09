import ApexCharts from '../utils/apex.js';
import { categorical } from '../utils/chart-palette.js';

export function mountStockChart(element) {
    const data = JSON.parse(element.dataset.stockChart).filter(row => row.count > 0);
    const chart = new ApexCharts(element, {
        chart: {
            type: 'donut',
            height: 260,
            animations: { enabled: !matchMedia('(prefers-reduced-motion: reduce)').matches },
        },
        labels: data.map(row => row.label),
        series: data.map(row => row.count),
        colors: categorical(data.length),
        legend: { show: false },
        dataLabels: { enabled: false },
        plotOptions: { pie: { donut: { size: '68%' } } },
    });
    return chart.render();
}
