import ApexCharts from '../utils/apex.js';
import { categorical, accent, STATUS, SEQUENTIAL_BLUE, axisInk, trackFill } from '../utils/chart-palette.js';

const currency = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' });
const periods = {
  '7d': 'los últimos 7 días',
  '30d': 'los últimos 30 días',
  '90d': 'los últimos 90 días',
  '1y': 'el último año',
};

// Metis DashboardManager: se conservan las opciones de cada gráfico.
// Las vistas se conectarán a datos reales al implementar los módulos.
export class DashboardManager {
  constructor(demoChart) {
    this.demoChart = demoChart;
    this.initRevenueChart();
    this.initUserGrowthChart();
    this.initOrderStatusChart();
    this.initStorageChart();
    this.initSalesByLocationChart();
    this.initInteractiveElements();
  }

  mountChart(element, options) {
    const text = element.id === 'revenueChart'
      ? 'Sin ventas disponibles en los últimos 7 días.'
      : 'Sin datos disponibles.';
    const chart = new ApexCharts(element, {
      ...options,
      chart: { ...options.chart, animations: { enabled: !matchMedia('(prefers-reduced-motion: reduce)').matches } },
      noData: { text, style: { color: 'var(--ink-secondary)', fontFamily: 'inherit' } },
      ...this.demoChart?.(options.chart.type, 7, element.id),
    });
    if (element.id === 'revenueChart') this.revenue = chart;
    chart.render();
  }

  initRevenueChart() {
    const el = document.getElementById('revenueChart');
    if (!el) return;

    const options = {
      chart: {
        type: 'area',
        height: 320,
        width: '100%',
        toolbar: { show: false },
        zoom: { enabled: false }
      },
      series: [],
      xaxis: {
        categories: [],
        axisBorder: { show: false }
      },
      yaxis: {
        labels: {
          show: false,
          formatter: value => currency.format(value)
        }
      },
      colors: categorical(2),
      stroke: { curve: 'smooth', width: 2 },
      fill: {
        type: 'gradient',
        gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.05 }
      },
      dataLabels: { enabled: false },
      legend: { position: 'top' },
      tooltip: {
        y: { formatter: value => currency.format(value) }
      },
      grid: { borderColor: 'rgba(0,0,0,0.08)', strokeDashArray: 4 }
    };

    this.mountChart(el, options);
  }

  initUserGrowthChart() {
    const el = document.getElementById('userGrowthChart');
    if (!el) return;


    const options = {
      chart: { type: 'bar', height: 280, width: '100%', toolbar: { show: false } },
      series: [],
      xaxis: {
        categories: [],
        labels: { show: false },
        axisBorder: { show: false }
      },
      yaxis: { labels: { show: false } },
      colors: [accent()],
      plotOptions: { bar: { borderRadius: 6, columnWidth: '55%' } },
      dataLabels: { enabled: false },
      grid: { borderColor: 'rgba(0,0,0,0.08)', strokeDashArray: 4 }
    };

    this.mountChart(el, options);
  }

  initOrderStatusChart() {
    const el = document.getElementById('orderStatusChart');
    if (!el) return;

    const options = {
      chart: { type: 'donut', height: 280, width: '100%' },
      series: [],
      labels: ['Entregados', 'En proceso', 'Pendientes', 'Cancelados'],
      // Reserved status colours — these four slices are states, not series.
      colors: [STATUS.success, STATUS.info, STATUS.warning, STATUS.danger],
      legend: { position: 'bottom' },
      dataLabels: { enabled: false },
      plotOptions: { pie: { donut: { size: '60%' } } }
    };

    this.mountChart(el, options);
  }

  initStorageChart() {
    const el = document.querySelector('#storageStatusChart');
    if (!el) return;

    const options = {
      chart: { height: 280, width: '100%', type: 'radialBar' },
      series: [],
      // Was an ApexCharts demo config pasted in verbatim: neon green (#20E647)
      // on a navy hollow (#293450) with a drop-shadowed track and white labels —
      // a dark-theme gauge dropped onto a white card, matching nothing else.
      colors: [accent()],
      plotOptions: {
        radialBar: {
          hollow: { margin: 0, size: '70%', background: 'transparent' },
          track: { background: trackFill(), dropShadow: { enabled: false } },
          dataLabels: {
            name: { offsetY: -10, color: axisInk(), fontSize: '12px' },
            value: { color: axisInk(), fontSize: '28px', fontWeight: 600, show: true }
          }
        }
      },
      stroke: { lineCap: 'round' },
      labels: ['Inventario']
    };

    this.mountChart(el, options);
  }

  initSalesByLocationChart() {
    const chartElement = document.querySelector('#salesByLocationChart');
    if (!chartElement) return;

    const options = {
      series: [],
      chart: {
        type: 'treemap',
        height: 350,
        width: '100%',
        toolbar: { show: false }
      },
      dataLabels: {
        enabled: true,
        style: { fontSize: '12px' },
        formatter: (text, op) => [text, op.value],
        offsetY: -4
      },
      plotOptions: {
        treemap: {
          enableShades: true,
          shadeIntensity: 0.5,
          reverseNegativeShade: true,
          colorScale: {
            // Magnitude, so one hue stepped light -> dark. The old ranges were
            // three unrelated hues (sage, olive, slate-blue) for what is a single
            // measure — a reader could not tell bigger from smaller.
            ranges: [
              { from: 0, to: 1000, color: SEQUENTIAL_BLUE[1] },
              { from: 1001, to: 2000, color: SEQUENTIAL_BLUE[3] },
              { from: 2001, to: 3000, color: SEQUENTIAL_BLUE[5] }
            ]
          }
        }
      },
      responsive: [
        { breakpoint: 1200, options: { chart: { height: 350 }, dataLabels: { style: { fontSize: '11px' } } } },
        { breakpoint: 768, options: { chart: { height: 300 }, dataLabels: { style: { fontSize: '10px' } } } }
      ]
    };

    this.mountChart(chartElement, options);
  }

  initInteractiveElements() {
    const buttons = document.querySelectorAll('[data-chart-period]');
    buttons.forEach(button => button.addEventListener('click', () => {
      buttons.forEach(option => {
        const selected = option === button;
        option.classList.toggle('active', selected);
        option.setAttribute('aria-pressed', String(selected));
      });
      const period = periods[button.dataset.chartPeriod];
      const days = { '7d': 7, '30d': 30, '90d': 90, '1y': 365 }[button.dataset.chartPeriod];
      this.revenue?.updateOptions(this.demoChart
        ? this.demoChart('area', days, 'revenueChart')
        : { noData: { text: `Sin ventas disponibles en ${period}.` } });
    }));
  }
}
