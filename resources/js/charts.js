/* =========================================================================
   Konfigurasi Chart.js — Palet Korporat PLN Icon Plus Sumbagsel (Figma UI)
   ========================================================================= */
import Chart from 'chart.js/auto';

Chart.defaults.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
Chart.defaults.font.size = 11;
Chart.defaults.color = '#4A7482';

export const COLORS = {
    brand: '#00A2B9',
    brandFaded: 'rgba(0, 162, 185, 0.22)',
    baa: '#4DBFD0',
    baaFaded: 'rgba(77, 191, 208, 0.25)',
    so: '#A6E0E9',
    soFaded: 'rgba(166, 224, 233, 0.35)',
    proj: '#D97706',
    navy: '#035B71',
    navyDark: '#023E4E',
    grid: '#DDF0F3',
    up: '#059669',
    down: '#E11D48',
    flat: '#64748B',
};

export const TOOLTIP_BASE = {
    backgroundColor: '#033F4F',
    titleColor: '#FFFFFF',
    bodyColor: '#D5F0F5',
    footerColor: '#FFFFFF',
    titleFont: { weight: 600, size: 12 },
    footerFont: { weight: 600 },
    padding: 12,
    cornerRadius: 10,
    boxPadding: 4,
    usePointStyle: true,
};

export function createHatchPattern(lineColor = '#4DBFD0', bgColor = '#E6F6F8') {
    const canvas = document.createElement('canvas');
    canvas.width = 8;
    canvas.height = 8;
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return bgColor;
    }
    ctx.fillStyle = bgColor;
    ctx.fillRect(0, 0, 8, 8);
    ctx.strokeStyle = lineColor;
    ctx.lineWidth = 1.6;
    ctx.beginPath();
    ctx.moveTo(-2, 10);
    ctx.lineTo(10, -2);
    ctx.moveTo(-2, 2);
    ctx.lineTo(2, -2);
    ctx.moveTo(6, 10);
    ctx.lineTo(10, 6);
    ctx.stroke();

    return ctx.createPattern(canvas, 'repeat') ?? bgColor;
}

export function formatRupiah(value) {
    if (value === null || value === undefined || value === '') {
        return 'Rp —';
    }

    const numeric = Number(value);
    const match = String(value).trim().match(/^(-?)(\d+)(?:\.(\d+))?$/);
    if (!match) {
        if (!Number.isFinite(numeric)) {
            return 'Rp —';
        }
        return `Rp ${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(numeric)}`;
    }

    const whole = match[2].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const fraction = (match[3] || '').padEnd(2, '0').slice(0, 2);

    return `Rp ${match[1] ? '-' : ''}${whole},${fraction}`;
}

export function formatSingkat(value) {
    if (value === null || value === undefined || value === '') {
        return 'Rp —';
    }

    const amount = Number(value);
    if (!Number.isFinite(amount)) {
        return 'Rp —';
    }

    const absolute = Math.abs(amount);
    const [divisor, suffix] = absolute >= 1_000_000_000_000
        ? [1_000_000_000_000, 'T']
        : absolute >= 1_000_000_000
            ? [1_000_000_000, 'M']
            : absolute >= 1_000_000
                ? [1_000_000, 'Jt']
                : [1, ''];

    return suffix
        ? `Rp ${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(amount / divisor)} ${suffix}`
        : formatRupiah(value);
}

export function formatPersen(value) {
    const percentage = Number(value);

    return `${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number.isFinite(percentage) ? percentage : 0)}%`;
}

function shortMonthLabels(labels) {
    return (labels || []).map((label) => (typeof label === 'string' && label.length > 3 ? label.slice(0, 3) : label));
}

export function createMonthlyRevenueChart(canvas, initialData, { mode = 'nominal', barColor = COLORS.brand } = {}) {
    let monthlyData = initialData;
    let displayMode = mode;
    const hatchPattern = createHatchPattern('#4DBFD0', '#E6F6F8');

    const buildDatasets = (data, currentMode) => {
        const monthlyTarget = Number(data.target_total || 0) / 12 / 1_000_000_000;
        const scale = (arr) => (arr || []).map((v) => {
            const num = Number(v || 0);
            if (currentMode === 'percentage') {
                return monthlyTarget > 0 ? (num / monthlyTarget) * 100 : 0;
            }
            return num;
        });

        const actualData = scale(data.actuals).map((v) => (v === 0 ? null : v));
        const recurringData = scale(data.recurring).map((v) => (v === 0 ? null : v));
        const projectionData = scale(data.projection);

        return [
            {
                type: 'line',
                label: 'Nilai Proyeksi',
                data: projectionData,
                borderColor: COLORS.proj,
                backgroundColor: COLORS.proj,
                borderDash: [6, 5],
                borderWidth: 2,
                pointRadius: 3,
                pointHoverRadius: 5,
                pointBackgroundColor: '#FFFFFF',
                pointBorderColor: COLORS.proj,
                pointBorderWidth: 2,
                tension: 0.35,
                order: 0,
            },
            {
                type: 'bar',
                label: 'Pendapatan Terealisasi',
                data: actualData,
                backgroundColor: barColor,
                borderRadius: 6,
                stack: 'rev',
                maxBarThickness: 38,
                order: 1,
            },
            {
                type: 'bar',
                label: 'Recurring Belum Terealisasi',
                data: recurringData,
                backgroundColor: hatchPattern,
                borderColor: '#4DBFD0',
                borderWidth: 1,
                borderRadius: 6,
                stack: 'rev',
                maxBarThickness: 38,
                order: 1,
            },
        ];
    };

    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: shortMonthLabels(monthlyData.labels),
            datasets: buildDatasets(monthlyData, displayMode),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...TOOLTIP_BASE,
                    callbacks: {
                        title: (items) => {
                            const idx = items[0]?.dataIndex ?? 0;
                            return monthlyData.labels?.[idx] ?? items[0]?.label ?? '';
                        },
                        label: (context) => {
                            if (context.parsed.y === null || context.parsed.y === undefined) {
                                return '';
                            }
                            return displayMode === 'nominal'
                                ? ` ${context.dataset.label}: ${formatSingkat(Number(context.parsed.y) * 1_000_000_000)}`
                                : ` ${context.dataset.label}: ${formatPersen(context.parsed.y)}`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    stacked: true,
                    grid: { display: false },
                    border: { display: false },
                },
                y: {
                    stacked: displayMode === 'nominal',
                    beginAtZero: true,
                    grid: { color: COLORS.grid },
                    border: { display: false },
                    ticks: {
                        padding: 8,
                        callback: (value) => (displayMode === 'nominal'
                            ? `${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 1 })} M`
                            : `${Number(value).toLocaleString('id-ID')}%`),
                    },
                },
            },
        },
    });

    return {
        chart,
        updateData(nextData) {
            monthlyData = nextData;
            chart.data.labels = shortMonthLabels(monthlyData.labels);
            chart.data.datasets = buildDatasets(monthlyData, displayMode);
            chart.update();
        },
        setMode(nextMode) {
            displayMode = nextMode;
            chart.data.datasets = buildDatasets(monthlyData, displayMode);
            chart.options.scales.y.stacked = displayMode === 'nominal';
            chart.update();
        },
    };
}
