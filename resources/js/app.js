const alpineSource = 'https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js';
const chartSource = 'https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js';

function loadScript(source) {
    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = source;
        script.addEventListener('load', resolve, { once: true });
        script.addEventListener('error', reject, { once: true });
        document.head.append(script);
    });
}

let chartLibrary;

function ensureChartLibrary() {
    if (window.ApexCharts) {
        return Promise.resolve();
    }

    chartLibrary ??= loadScript(chartSource).catch((error) => {
        chartLibrary = undefined;
        throw error;
    });
    return chartLibrary;
}

function healinkShell() {
    const desktop = window.matchMedia('(min-width: 64rem)');
    let closeOnDesktop;
    let scrollObserver;
    let timer;
    const formatter = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta', weekday: 'long', day: '2-digit', month: 'long', year: 'numeric',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false,
    });

    return {
        collapsed: false,
        clock: '',
        init() {
            try { this.collapsed = localStorage.getItem('healink.sidebar.collapsed') === 'true'; } catch {}
            const tick = () => { this.clock = formatter.format(new Date()) + ' WIB'; };
            tick();
            timer = window.setInterval(tick, 1000);
            const main = this.$el.querySelector('main');
            if (main) {
                const alignContent = () => main.style.setProperty('--scrollbar-width', (main.offsetWidth - main.clientWidth) + 'px');
                scrollObserver = new ResizeObserver(alignContent);
                scrollObserver.observe(main);
                alignContent();
            }
            closeOnDesktop = ({ matches }) => {
                if (matches && this.$refs.navigation.open) {
                    this.$refs.navigation.close();
                }
            };
            desktop.addEventListener('change', closeOnDesktop);
        },
        toggleRail() {
            this.collapsed = !this.collapsed;
            try { localStorage.setItem('healink.sidebar.collapsed', String(this.collapsed)); } catch {}
        },
        closeOnBackdrop(event) {
            const drawer = this.$refs.navigation;
            if (event.target !== drawer) return;
            const box = drawer.getBoundingClientRect();
            if (event.clientX < box.left || event.clientX >= box.right || event.clientY < box.top || event.clientY >= box.bottom) drawer.close();
        },
        openNavigation() {
            if (!desktop.matches && !this.$refs.navigation.open) {
                this.$refs.navigation.showModal();
            }
        },
        destroy() {
            scrollObserver?.disconnect();
            clearInterval(timer);
            desktop.removeEventListener('change', closeOnDesktop);
        },
    };
}

function healinkChart(type, series, categories, height) {
    let chart;
    let destroyed = false;

    return {
        async init() {
            const { plot, status } = this.$refs;
            status.textContent = 'Memuat grafik…';

            try {
                await ensureChartLibrary();
                if (destroyed) return;

                const style = getComputedStyle(this.$el);
                const color = (token) => style.getPropertyValue(token).trim();
                const axisColors = color('--color-healink-ink-muted');
                const composition = ['donut', 'pie'].includes(type);
                const seriesColors = [
                    color('--color-healink-chart-primary'),
                    color('--color-healink-chart-secondary'),
                    color('--color-healink-chart-tertiary'),
                ];

                plot.hidden = false;
                chart = new window.ApexCharts(plot, {
                    series,
                    ...(composition ? { labels: categories } : { xaxis: { categories } }),
                    chart: {
                        type,
                        height,
                        fontFamily: color('--healink-chart-font'),
                        foreColor: axisColors,
                        toolbar: { show: false },
                        zoom: { enabled: false },
                        animations: { enabled: false },
                    },
                    colors: seriesColors,
                    grid: { borderColor: color('--color-healink-chart-grid') },
                    dataLabels: { enabled: false },
                    stroke: { curve: 'straight', width: type === 'line' ? 2 : 0 },
                    markers: { size: type === 'line' ? 3 : 0 },
                    legend: { position: 'bottom', show: composition || series.length > 1,
                        onItemClick: { toggleDataSeries: false },
                        onItemHover: { highlightDataSeries: false },
                    },
                });
                await chart.render();
                if (!destroyed) status.hidden = true;
            } catch {
                if (destroyed) return;
                chart?.destroy();
                chart = undefined;
                plot.hidden = true;
                status.textContent = 'Grafik gagal dimuat. Lihat data di bawah.';
            }
        },
        destroy() {
            destroyed = true;
            chart?.destroy();
        },
    };
}

if (document.querySelector('[x-data="healinkShell"], [x-data^="healinkChart("]')) {
    document.addEventListener('alpine:init', () => {
        window.Alpine.data('healinkShell', healinkShell);
        window.Alpine.data('healinkChart', healinkChart);
    }, { once: true });

    loadScript(alpineSource).catch(() => {
        // The native dialog and the chart's data disclosure remain usable.
    });
}
