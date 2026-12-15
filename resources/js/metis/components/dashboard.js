import ApexCharts from '../utils/apex.js';
import 'apexcharts/features/legend';
import 'apexcharts/features/keyboard';
import { STATUS } from '../utils/chart-palette.js';

const currency = new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' });
const periods = {
  '7d': 7,
  '30d': 30,
  '90d': 90,
  '1y': 365,
};

const formatDay = date => date.slice(8) + '/' + date.slice(5, 7);
const formatMonth = date => date.slice(5, 7) + '/' + date.slice(2, 4);

function monthlyRevenue(rows) {
  const months = new Map();
  for (const row of rows) {
    const month = row.date.slice(0, 7);
    if (!months.has(month)) months.set(month, { date: month, sales: 0, orders: 0 });
    const total = months.get(month);
    total.sales += row.sales;
    total.orders += row.orders;
  }
  return [...months.values()];
}

export function operationalChart(data) {
  return (_type, days, id) => {
    switch (id) {
      case 'revenueChart': {
        const recent = data.revenue.slice(-days);
        const points = days === 365 ? monthlyRevenue(recent) : recent;
        return {
          series: [
            { name: 'Ventas completadas', data: points.map(point => point.sales / 100) },
            { name: 'Pedidos entregados', data: points.map(point => point.orders / 100) },
          ],
          xaxis: {
            categories: points.map(point => days === 365 ? formatMonth(point.date) : formatDay(point.date)),
            tickAmount: Math.min(6, points.length - 1),
          },
        };
      }
      case 'userGrowthChart':
        return {
          series: [{ name: 'Clientes nuevos', data: data.customers.map(point => point.count) }],
          xaxis: { categories: data.customers.map(point => formatDay(point.date)), labels: { show: true } },
          yaxis: { min: 0, decimalsInFloat: 0, forceNiceScale: true },
        };
      case 'orderStatusChart': {
        const orders = [data.orders.Delivered, data.orders.InProgress, data.orders.Cancelled];
        return {
          series: orders.some(Boolean) ? orders : [],
          labels: ['Entregados', 'En proceso', 'Cancelados'],
          colors: [STATUS.success, STATUS.info, STATUS.danger],
        };
      }
      case 'storageStatusChart':
        return {
          series: data.activeProducts ? [Math.round(100 * data.inStock / data.activeProducts)] : [],
          labels: ['Productos con stock'],
        };
      case 'salesByCategoryChart':
        return { points: data.categories };
      default:
        return {};
    }
  };
}

export class DashboardManager {
  constructor(chartData) {
    this.chartData = chartData;
    this.charts = [];
    this.initRevenueChart();
    this.initUserGrowthChart();
    this.initOrderStatusChart();
    this.initStorageChart();
    this.initSalesByCategoryChart();
    this.initInteractiveElements();
    new MutationObserver(() => {
      this.charts.forEach(({ chart, element, type }) => {
        chart.updateOptions(this.themeOptions(element, type), false, false);
      });
    }).observe(document.documentElement, { attributeFilter: ['data-bs-theme'] });
  }

  themeOptions(element, type) {
    const styles = getComputedStyle(element);
    const token = name => styles.getPropertyValue(name).trim();
    const blue = token('--valerio-chart-fixed');
    const green = token('--valerio-chart-clothing');
    const border = token('--bs-border-color');
    const panel = token('--surface-panel');
    return {
      ...(type === 'area' && {
        colors: [blue, green],
        markers: { colors: [panel], strokeColors: [blue, green] },
      }),
      ...(['bar', 'radialBar'].includes(type) && { colors: [blue] }),
      ...(['area', 'bar'].includes(type) && { grid: { borderColor: border } }),
      ...(type === 'donut' && { stroke: { colors: [panel], width: 3 } }),
      ...(type === 'radialBar' && {
        plotOptions: { radialBar: { track: { background: border } } },
      }),
    };
  }

  mountChart(element, options) {
    const settings = this.chartData(options.chart.type, 7, element.id);
    const theme = this.themeOptions(element, options.chart.type);
    const chart = new ApexCharts(element, {
      ...options,
      ...settings,
      ...theme,
      chart: {
        ...options.chart,
        animations: { enabled: !matchMedia('(prefers-reduced-motion: reduce)').matches },
        accessibility: { description: document.getElementById(element.id + '-title')?.textContent },
      },
      noData: { text: 'Sin datos disponibles.', style: { color: 'var(--ink-secondary)', fontFamily: 'inherit' } },
      xaxis: { ...options.xaxis, ...settings.xaxis },
      yaxis: { ...options.yaxis, ...settings.yaxis },
      grid: { ...options.grid, ...theme.grid },
      markers: { ...options.markers, ...theme.markers },
      plotOptions: {
        ...options.plotOptions,
        ...settings.plotOptions,
        ...(theme.plotOptions && {
          radialBar: { ...options.plotOptions.radialBar, ...theme.plotOptions.radialBar },
        }),
      },
    });
    if (element.id === 'revenueChart') this.revenue = chart;
    return chart.render().then(() => {
      this.charts.push({ chart, element, type: options.chart.type });
    });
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
        min: 0,
        labels: { formatter: value => currency.format(value) },
      },
      stroke: { curve: 'smooth', width: 3 },
      markers: { size: 4, strokeWidth: 2, hover: { sizeOffset: 2 } },
      fill: {
        type: 'gradient',
        gradient: { shadeIntensity: 0.3, opacityFrom: 0.37, opacityTo: 0.045 }
      },
      dataLabels: { enabled: false },
      legend: { position: 'top' },
      tooltip: {
        y: { formatter: value => currency.format(value) }
      },
      grid: { borderColor: 'rgba(0,0,0,0.08)', strokeDashArray: 4 }
    };

    this.revenueReady = this.mountChart(el, options);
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
      yaxis: { labels: { show: true } },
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
      chart: { type: 'donut', height: 300, width: '100%' },
      series: [],
      labels: ['Entregados', 'En proceso', 'Pendientes', 'Cancelados'],
      // Reserved status colours — these four slices are states, not series.
      colors: [STATUS.success, STATUS.info, STATUS.warning, STATUS.danger],
      legend: {
        position: 'bottom',
        formatter(label, { seriesIndex, w }) {
          const volumes = w.config.series;
          const total = volumes.reduce((sum, volume) => sum + volume, 0);
          return total ? label + ' (' + Math.round(volumes[seriesIndex] * 100 / total) + '%)' : label;
        },
      },
      dataLabels: { enabled: false },
      plotOptions: {
        pie: {
          donut: {
            size: '64%',
            labels: {
              show: true,
              name: { offsetY: 23, fontSize: '0.875rem' },
              value: { offsetY: -17, fontSize: '2.2rem', fontWeight: 750 },
              total: {
                show: true,
                label: 'Pedidos totales',
                formatter: chart => chart.globals.seriesTotals.reduce((total, count) => total + count, 0),
              },
            },
          },
        },
      },
    };

    this.mountChart(el, options);
  }

  initStorageChart() {
    const el = document.querySelector('#storageStatusChart');
    if (!el) return;

    const options = {
      chart: { height: 280, width: '100%', type: 'radialBar' },
      series: [],
      plotOptions: {
        radialBar: {
          hollow: { margin: 0, size: '70%', background: 'transparent' },
          dataLabels: {
            name: { offsetY: -10, fontSize: '12px' },
            value: { fontSize: '28px', fontWeight: 600, show: true },
          }
        }
      },
      stroke: { lineCap: 'round' },
      labels: ['Inventario']
    };

    this.mountChart(el, options);
  }

  initSalesByCategoryChart() {
    const chart = document.getElementById('salesByCategoryChart');
    if (!chart) return;

    const { points } = this.chartData('bar', 30, chart.id);
    if (!points.length) {
      const message = document.createElement('p');
      message.className = 'text-body-secondary mb-0';
      message.textContent = 'No hay ventas por categoría para este periodo.';
      chart.append(message);
      return;
    }

    const sortedPoints = [...points].sort((first, second) => second.y - first.y);
    const maxAmount = sortedPoints[0].y;
    const list = document.createElement('ol');
    list.className = 'dashboard-category-bars list-unstyled mb-0';
    list.setAttribute('role', 'list');

    for (const { x: category, y: amount } of sortedPoints) {
      const row = document.createElement('li');
      const label = document.createElement('span');
      const track = document.createElement('span');
      const fill = document.createElement('span');
      const value = document.createElement('strong');

      label.textContent = category;
      track.className = 'dashboard-category-track';
      track.setAttribute('aria-hidden', 'true');
      fill.style.width = `${amount / maxAmount * 100}%`;
      track.append(fill);
      value.className = 'dashboard-category-amount';
      value.textContent = currency.format(amount);
      row.append(label, track, value);
      list.append(row);
    }

    chart.append(list);
  }

  initInteractiveElements() {
    const buttons = document.querySelectorAll('[data-chart-period]');
    buttons.forEach(button => button.addEventListener('click', async () => {
      if (button.getAttribute('aria-pressed') === 'true') return;
      buttons.forEach(option => {
        const selected = option === button;
        option.classList.toggle('active', selected);
        option.setAttribute('aria-pressed', String(selected));
      });
      await this.revenueReady;
      this.revenue.updateOptions(this.chartData('area', periods[button.dataset.chartPeriod], 'revenueChart'));
    }));
  }
}
