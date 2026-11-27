// ==========================================================================
// Dashboard Manager - Advanced data visualization and components
// ==========================================================================

import ApexCharts from '../utils/apex.js';
import { categorical, accent, STATUS, SEQUENTIAL_BLUE, axisInk, trackFill } from '../utils/chart-palette.js';
import {
  CHART_RESIZE_DEBOUNCE_MS,
  STAT_ANIMATION_DURATION_MS,
  STAT_ANIMATION_STEPS,
} from '../utils/constants.js';

export class DashboardManager {
  constructor() {
    this.locale = document.documentElement.lang === 'ar' ? 'ar' : 'en';
    this.isArabic = this.locale === 'ar';
    this.charts = new Map();
    this.intervals = new Set();
    this.timeouts = new Set();
    this.cleanupFns = [];
    this.currentPeriod = { count: 12, unit: 'month' };
    this.data = {
      revenue: [],
      users: [],
      orders: [],
      performance: [],
      recentOrders: [],
      salesByLocation: []
    };
    this.init();
  }

  async init() {
    await this.loadDashboardData();

    this.initRevenueChart();
    this.initUserGrowthChart();
    this.initOrderStatusChart();
    this.initStorageChart();
    this.initSalesByLocationChart();
    this.populateRecentOrders();

    this.startRealTimeUpdates();
    this.initInteractiveElements();
  }

  async loadDashboardData() {
    this.data.revenue = this.generateRevenueData();
    this.data.users = this.generateUserData();
    this.data.orders = this.generateOrderData();
    this.data.performance = this.generatePerformanceData();
    this.data.recentOrders = this.generateRecentOrders();
    this.data.salesByLocation = this.generateSalesByLocation();
  }

  generateRevenueData() {
    const months = this.isArabic
      ? ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر']
      : ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const revenue = [18500, 21300, 19700, 24800, 26400, 23900, 28700, 30100, 27800, 32200, 34600, 36900];
    const profit = [6200, 7100, 6800, 8400, 9100, 8200, 9900, 10800, 9600, 11500, 12200, 13600];

    return months.map((month, index) => ({ month, revenue: revenue[index], profit: profit[index] }));
  }

  generateUserData() {
    const days = Array.from({length: 30}, (_, i) => i + 1);
    return days.map(day => ({
      day,
      newUsers: 18 + (day % 9) * 4,
      activeUsers: 210 + (day % 11) * 17
    }));
  }

  generateOrderData() {
    return {
      completed: 1245,
      pending: 87,
      cancelled: 23,
      processing: 156
    };
  }

  generateRecentOrders() {
    const statuses = this.isArabic
      ? [
          { text: 'مكتمل', class: 'bg-success' },
          { text: 'قيد الانتظار', class: 'bg-warning' },
          { text: 'جارٍ التنفيذ', class: 'bg-info' },
          { text: 'ملغي', class: 'bg-danger' },
        ]
      : [
          { text: 'Completed', class: 'bg-success' },
          { text: 'Pending', class: 'bg-warning' },
          { text: 'In progress', class: 'bg-info' },
          { text: 'Cancelled', class: 'bg-danger' },
        ];

    return [
      { id: '#W-2048', customer: 'Ahmed Hassan', amount: '$125.00', status: statuses[0], date: this.isArabic ? '٢٢ نوفمبر ٢٠٢٦' : 'Nov 22, 2026' },
      { id: '#W-2047', customer: 'Mona Ali', amount: '$89.50', status: statuses[1], date: this.isArabic ? '٢٢ نوفمبر ٢٠٢٦' : 'Nov 22, 2026' },
      { id: '#W-2046', customer: 'Omar Khaled', amount: '$210.00', status: statuses[2], date: this.isArabic ? '٢١ نوفمبر ٢٠٢٦' : 'Nov 21, 2026' },
      { id: '#W-2045', customer: 'Salma Tarek', amount: '$74.00', status: statuses[3], date: this.isArabic ? '٢١ نوفمبر ٢٠٢٦' : 'Nov 21, 2026' },
      { id: '#W-2044', customer: 'Youssef Adel', amount: '$162.00', status: statuses[0], date: this.isArabic ? '٢٠ نوفمبر ٢٠٢٦' : 'Nov 20, 2026' },
    ];
  }

  generateSalesByLocation() {
    const locations = this.isArabic
      ? ['الولايات المتحدة', 'كندا', 'المملكة المتحدة', 'أستراليا', 'ألمانيا', 'البرازيل', 'الهند', 'الصين', 'اليابان', 'روسيا']
      : ['United States', 'Canada', 'United Kingdom', 'Australia', 'Germany', 'Brazil', 'India', 'China', 'Japan', 'Russia'];

    return [
      { name: locations[0], value: 2822 },
      { name: locations[1], value: 1432 },
      { name: locations[2], value: 980 },
      { name: locations[3], value: 780 },
      { name: locations[4], value: 650 },
      { name: locations[5], value: 450 },
      { name: locations[6], value: 1800 },
      { name: locations[7], value: 2100 },
      { name: locations[8], value: 850 },
      { name: locations[9], value: 550 },
    ];
  }

  generatePerformanceData() {
    const hours = Array.from({length: 24}, (_, i) => i);
    return hours.map(hour => ({
      hour: `${hour.toString().padStart(2, '0')}:00`,
      responseTime: 0.6 + (hour % 7) * 0.18,
      requests: 140 + (hour % 8) * 95
    }));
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
      series: [
        { name: this.isArabic ? 'الإيرادات' : 'Revenue', data: this.data.revenue.map(item => item.revenue) },
        { name: this.isArabic ? 'الأرباح' : 'Profit', data: this.data.revenue.map(item => item.profit) }
      ],
      xaxis: {
        categories: this.data.revenue.map(item => item.month),
        axisBorder: { show: false }
      },
      yaxis: {
        labels: {
          formatter: value => '$' + value.toLocaleString(this.locale)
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
        y: { formatter: value => '$' + value.toLocaleString(this.locale) }
      },
      grid: { borderColor: 'rgba(0,0,0,0.08)', strokeDashArray: 4 }
    };

    const chart = new ApexCharts(el, options);
    chart.render();
    this.charts.set('revenue', chart);

    if ('ResizeObserver' in window) {
      let raf = 0;
      const ro = new ResizeObserver(() => {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(() => {
          chart.updateOptions({ chart: { width: '100%' } }, false, false);
        });
      });
      ro.observe(el);
      this.cleanupFns.push(() => {
        cancelAnimationFrame(raf);
        ro.disconnect();
      });
    }
  }

  initUserGrowthChart() {
    const el = document.getElementById('userGrowthChart');
    if (!el) return;

    const recent = this.data.users.slice(-7);
    const options = {
      chart: { type: 'bar', height: 280, width: '100%', toolbar: { show: false } },
      series: [{ name: this.isArabic ? 'مستخدمون جدد' : 'New users', data: recent.map(item => item.newUsers) }],
      xaxis: {
        categories: recent.map(item => this.isArabic ? `يوم ${item.day}` : `Day ${item.day}`),
        axisBorder: { show: false }
      },
      colors: [accent()],
      plotOptions: { bar: { borderRadius: 6, columnWidth: '55%' } },
      dataLabels: { enabled: false },
      grid: { borderColor: 'rgba(0,0,0,0.08)', strokeDashArray: 4 }
    };

    const chart = new ApexCharts(el, options);
    chart.render();
    this.charts.set('userGrowth', chart);

    if ('ResizeObserver' in window) {
      let raf = 0;
      const ro = new ResizeObserver(() => {
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(() => {
          chart.updateOptions({ chart: { width: '100%' } }, false, false);
        });
      });
      ro.observe(el);
      this.cleanupFns.push(() => {
        cancelAnimationFrame(raf);
        ro.disconnect();
      });
    }
  }

  initOrderStatusChart() {
    const el = document.getElementById('orderStatusChart');
    if (!el) return;

    const options = {
      chart: { type: 'donut', height: 280, width: '100%' },
      series: [
        this.data.orders.completed,
        this.data.orders.processing,
        this.data.orders.pending,
        this.data.orders.cancelled
      ],
      labels: this.isArabic
        ? ['مكتمل', 'جارٍ التنفيذ', 'قيد الانتظار', 'ملغي']
        : ['Completed', 'Processing', 'Pending', 'Cancelled'],
      // Reserved status colours — these four slices are states, not series.
      colors: [STATUS.success, STATUS.info, STATUS.warning, STATUS.danger],
      legend: { position: 'bottom' },
      dataLabels: { enabled: false },
      plotOptions: { pie: { donut: { size: '60%' } } }
    };

    const chart = new ApexCharts(el, options);
    chart.render();
    this.charts.set('orderStatus', chart);
  }

  initStorageChart() {
    const el = document.querySelector('#storageStatusChart');
    if (!el) return;

    const options = {
      chart: { height: 280, width: '100%', type: 'radialBar' },
      series: [76],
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
      labels: [this.isArabic ? 'المساحة المستخدمة' : 'Used space']
    };

    const chart = new ApexCharts(el, options);
    chart.render();
    this.charts.set('storage', chart);
  }

  initSalesByLocationChart() {
    const chartElement = document.querySelector('#salesByLocationChart');
    if (!chartElement) return;

    const options = {
      series: [{
        name: this.isArabic ? 'الطلبات' : 'Orders',
        data: this.data.salesByLocation.map(c => ({ x: c.name, y: c.value }))
      }],
      chart: {
        type: 'treemap',
        height: 350,
        width: '100%',
        toolbar: {
          show: true,
          tools: { download: true, selection: false, zoom: false, zoomin: false, zoomout: false, pan: false, reset: false }
        },
        events: {
          mounted: (chart) => { chart.windowResizeHandler(); }
        }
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

    const chart = new ApexCharts(chartElement, options);
    chart.render();
    this.charts.set('salesByLocation', chart);

    const onResize = () => {
      if (!this.charts.has('salesByLocation')) return;
      const t = setTimeout(() => {
        chart.updateOptions({ chart: { width: '100%' } }, false, true);
        this.timeouts.delete(t);
      }, CHART_RESIZE_DEBOUNCE_MS);
      this.timeouts.add(t);
    };
    window.addEventListener('resize', onResize);
    this.cleanupFns.push(() => window.removeEventListener('resize', onResize));
  }

  populateRecentOrders() {
    const tableBody = document.getElementById('recent-orders-table');
    if (!tableBody) return;

    tableBody.replaceChildren();
    for (const order of this.data.recentOrders) {
      const tr = document.createElement('tr');

      const idCell = document.createElement('td');
      const strong = document.createElement('strong');
      strong.textContent = order.id;
      idCell.appendChild(strong);

      const customerCell = document.createElement('td');
      customerCell.textContent = order.customer;

      const amountCell = document.createElement('td');
      amountCell.textContent = order.amount;

      const statusCell = document.createElement('td');
      const badge = document.createElement('span');
      badge.className = `badge ${order.status.class}`;
      badge.textContent = order.status.text;
      statusCell.appendChild(badge);

      const dateCell = document.createElement('td');
      dateCell.textContent = order.date;

      tr.append(idCell, customerCell, amountCell, statusCell, dateCell);
      tableBody.appendChild(tr);
    }
  }

  startRealTimeUpdates() {
    // Dashboard values remain fixed until the reporting API is connected.
  }

  updateChartsWithRealTimeData() {
    return;
  }

  updateStatsCards() {
    return;
  }

  animateNumber(element, start, end) {
    const stepValue = (end - start) / STAT_ANIMATION_STEPS;
    let current = start;
    let step = 0;

    const timer = setInterval(() => {
      current += stepValue;
      step++;

      const formatted = Math.floor(current).toLocaleString();
      element.textContent = element.textContent.replace(/[\d,]+/, formatted);

      if (step >= STAT_ANIMATION_STEPS) {
        clearInterval(timer);
        this.intervals.delete(timer);
        element.textContent = element.textContent.replace(/[\d,]+/, end.toLocaleString());
      }
    }, STAT_ANIMATION_DURATION_MS / STAT_ANIMATION_STEPS);
    this.intervals.add(timer);
  }

  initInteractiveElements() {
    const onPeriodClick = (e) => {
      if (e.target.matches('[data-chart-period]')) {
        const period = e.target.dataset.chartPeriod;
        this.updateChartPeriod(period);
        document.querySelectorAll('[data-chart-period]').forEach(btn => btn.classList.remove('active'));
        e.target.classList.add('active');
      }
    };
    const onExportClick = (e) => {
      if (e.target.matches('[data-export-chart]')) {
        const chartName = e.target.dataset.exportChart;
        this.exportChart(chartName);
      }
    };

    document.addEventListener('click', onPeriodClick);
    document.addEventListener('click', onExportClick);
    this.cleanupFns.push(() => document.removeEventListener('click', onPeriodClick));
    this.cleanupFns.push(() => document.removeEventListener('click', onExportClick));
  }

  updateChartPeriod(period) {
    const config = {
      '7d':  { count: 7,  unit: 'day' },
      '30d': { count: 30, unit: 'day' },
      '90d': { count: 90, unit: 'day' },
      '1y':  { count: 12, unit: 'month' },
    }[period];
    if (!config) return;

    this.currentPeriod = config;
    const { count, unit } = config;
    const labels = this.buildPeriodLabels(count, unit);
    const revenue = [850, 1250, 1820, 2400, 3150, 3920, 4780, 5460, 6210, 7150, 8090, 9240];
    const profit = [320, 510, 740, 920, 1180, 1460, 1730, 2020, 2310, 2680, 3040, 3420];
    this.data.revenue = labels.map((label, index) => ({
      month: label,
      revenue: revenue[index % revenue.length],
      profit: profit[index % profit.length],
    }));

    const chart = this.charts.get('revenue');
    if (!chart) return;
    chart.updateOptions({
      xaxis: { categories: this.data.revenue.map(d => d.month) },
      series: [
        { name: this.isArabic ? 'الإيرادات' : 'Revenue', data: this.data.revenue.map(d => d.revenue) },
        { name: this.isArabic ? 'الأرباح' : 'Profit', data: this.data.revenue.map(d => d.profit) },
      ],
    });
  }

  buildPeriodLabels(count, unit) {
    const today = new Date();
    if (unit === 'day') {
      const locale = this.isArabic ? 'ar-EG' : 'en-US';

      return Array.from({ length: count }, (_, i) => {
        const d = new Date(today);
        d.setDate(d.getDate() - (count - 1 - i));
        return d.toLocaleDateString(locale, { month: 'short', day: 'numeric' });
      });
    }
    const months = this.isArabic
      ? ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر']
      : ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return Array.from({ length: count }, (_, i) => {
      const d = new Date(today.getFullYear(), today.getMonth() - (count - 1 - i), 1);
      return months[d.getMonth()];
    });
  }

  exportChart(chartName) {
    const chart = this.charts.get(chartName);
    if (chart && typeof chart.dataURI === 'function') {
      chart.dataURI().then(({ imgURI }) => {
        const link = document.createElement('a');
        link.download = `${chartName}-chart.png`;
        link.href = imgURI;
        link.click();
      });
    }
  }

  destroy() {
    this.intervals.forEach(id => clearInterval(id));
    this.intervals.clear();
    this.timeouts.forEach(id => clearTimeout(id));
    this.timeouts.clear();
    this.cleanupFns.forEach(fn => fn());
    this.cleanupFns = [];
    this.charts.forEach(chart => chart.destroy());
    this.charts.clear();
  }
}
