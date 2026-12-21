/**
 * LUMIÈRE ADMIN - dashboard JavaScript.
 * Alpine.js for UI state, Chart.js (lazy loaded) for the charts.
 * All data comes from Laravel: charts read JSON that Blade printed into the page.
 */
import Alpine from 'alpinejs';
import { registerThemeToggle } from './modules/theme.js';

document.addEventListener('alpine:init', () => {
    registerThemeToggle(Alpine);

    // Sidebar: collapsible on desktop (remembered), slide-over on mobile.
    Alpine.data('adminShell', () => ({
        collapsed: false,
        mobileOpen: false,
        init() {
            try {
                this.collapsed = localStorage.getItem('lumiere-admin-sidebar') === 'collapsed';
            } catch { /* storage unavailable */ }
        },
        toggle() {
            if (window.matchMedia('(min-width: 1024px)').matches) {
                this.collapsed = !this.collapsed;
                try {
                    localStorage.setItem('lumiere-admin-sidebar', this.collapsed ? 'collapsed' : 'open');
                } catch { /* ignore */ }
            } else {
                this.mobileOpen = !this.mobileOpen;
            }
        },
    }));

    // Generic dropdown (notifications, profile, row actions).
    Alpine.data('dropdown', () => ({
        open: false,
        toggle() { this.open = !this.open; },
        close() { this.open = false; },
    }));

    // Image upload preview (object URLs only - nothing is uploaded until the form is saved).
    Alpine.data('imagePreview', (initial = []) => ({
        previews: initial,
        pick(event) {
            this.previews.forEach((url) => url.startsWith('blob:') && URL.revokeObjectURL(url));
            this.previews = [...event.target.files].map((file) => URL.createObjectURL(file));
        },
    }));

    // Repeatable rows (product variants, benefits).
    Alpine.data('repeater', (rows = [], blank = {}) => ({
        rows: rows.map((row, i) => ({ _key: i, ...row })),
        next: rows.length,
        add() { this.rows.push({ _key: this.next++, ...blank }); },
        remove(key) { this.rows = this.rows.filter((row) => row._key !== key); },
    }));

    // Slug suggestion while typing a name (the server still validates / generates the final slug).
    Alpine.data('slugger', (name = '', slug = '', locked = false) => ({
        name,
        slug,
        locked: locked || slug !== '',
        sync() {
            if (this.locked) return;
            this.slug = this.name.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
        },
    }));
});

window.Alpine = Alpine;
Alpine.start();

/* ------------------------------------------------------------------ confirm dialogs */

document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

/* ------------------------------------------------------------------ charts
   <canvas data-chart='{"type":"line","labels":[...],"datasets":[...]}'>      */

const palette = {
    brand: '#0B1320',
    accent: '#2A9D8F',
    champagne: '#FFB703',
    sage: '#1F3A5F',
    cream: '#F7F5F2',
    series: ['#0B1320', '#1F3A5F', '#2A9D8F', '#FFB703', '#456B95', '#62B8AC', '#FFC943', '#71849A', '#8FD0C7'],
};

async function renderCharts() {
    const canvases = document.querySelectorAll('canvas[data-chart]');

    if (!canvases.length) {
        return;
    }

    const { Chart, registerables } = await import('chart.js');
    Chart.register(...registerables);

    Chart.defaults.font.family = "'Inter Variable', Inter, system-ui, sans-serif";
    Chart.defaults.font.size = 11;
    Chart.defaults.color = '#1F3A5F';
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.boxHeight = 6;
    Chart.defaults.plugins.tooltip.backgroundColor = '#0B1320';
    Chart.defaults.plugins.tooltip.padding = 10;
    Chart.defaults.plugins.tooltip.cornerRadius = 8;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    canvases.forEach((canvas) => {
        const config = JSON.parse(canvas.dataset.chart);
        const currency = config.currency || '';
        const money = (value) => currency + Number(value).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });
        const isRound = ['doughnut', 'pie'].includes(config.type);
        const horizontal = config.indexAxis === 'y';

        const datasets = config.datasets.map((dataset, index) => {
            const color = dataset.color ? palette[dataset.color] || dataset.color : palette.series[index % palette.series.length];
            const base = { label: dataset.label, data: dataset.data, yAxisID: dataset.axis || 'y' };

            if (isRound) {
                return { ...base, yAxisID: undefined, backgroundColor: palette.series, borderColor: '#fff', borderWidth: 2, hoverOffset: 6 };
            }

            if ((dataset.type || config.type) === 'line') {
                const ctx = canvas.getContext('2d');
                const gradient = ctx.createLinearGradient(0, 0, 0, canvas.parentElement.clientHeight || 300);
                gradient.addColorStop(0, color + '33');
                gradient.addColorStop(1, color + '00');

                return {
                    ...base, type: 'line', borderColor: color, backgroundColor: gradient, fill: dataset.fill !== false,
                    tension: 0.35, borderWidth: 2, pointRadius: 0, pointHoverRadius: 4, pointBackgroundColor: color,
                };
            }

            return {
                ...base, type: 'bar', backgroundColor: color, borderRadius: 5, maxBarThickness: 26,
                xAxisID: horizontal ? 'x' : undefined, yAxisID: horizontal ? 'y' : base.yAxisID,
            };
        });

        const hasSecondAxis = datasets.some((dataset) => dataset.yAxisID === 'y1');
        const valueAxis = {
            beginAtZero: true,
            border: { display: false },
            grid: { color: '#E1E6EC' },
            ticks: { maxTicksLimit: 6, callback: (value) => (config.money ? money(value) : value) },
        };
        const labelAxis = { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 14 } };

        const scales = isRound ? {} : horizontal
            ? { x: valueAxis, y: labelAxis }
            : {
                x: labelAxis,
                y: valueAxis,
                ...(hasSecondAxis ? { y1: { position: 'right', beginAtZero: true, border: { display: false }, grid: { display: false }, ticks: { precision: 0, maxTicksLimit: 6 } } } : {}),
            };

        new Chart(canvas, {
            type: config.type,
            data: { labels: config.labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: reduced ? false : { duration: 700 },
                indexAxis: config.indexAxis || 'x',
                interaction: { mode: isRound ? 'nearest' : 'index', intersect: false },
                cutout: config.type === 'doughnut' ? '68%' : undefined,
                scales,
                plugins: {
                    legend: { display: config.legend ?? (datasets.length > 1 || isRound), position: isRound ? 'right' : 'top', align: 'end' },
                    tooltip: {
                        callbacks: {
                            label(context) {
                                const value = isRound ? context.parsed : (horizontal ? context.parsed.x : context.parsed.y);
                                const isMoney = config.money && context.dataset.yAxisID !== 'y1';

                                return ` ${context.dataset.label || context.label}: ${isMoney ? money(value) : value}`;
                            },
                        },
                    },
                },
            },
        });
    });
}

renderCharts();
