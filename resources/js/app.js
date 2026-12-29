import Chart from 'chart.js/auto';

const currency = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 2,
});

function formatCurrency(value) {
    const [whole, fraction = '00'] = String(value).split('.');
    const formattedWhole = whole.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return `Rp ${formattedWhole},${fraction.padEnd(2, '0').slice(0, 2)}`;
}

document.querySelectorAll('[data-print-report]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});

const sidebar = document.getElementById('primary-sidebar');
const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarClose = document.getElementById('sidebar-close');
const sidebarOverlay = document.getElementById('sidebar-overlay');

if (sidebar && sidebarToggle && sidebarClose && sidebarOverlay) {
    const setSidebarOpen = (isOpen) => {
        sidebar.classList.toggle('-translate-x-full', !isOpen);
        sidebar.classList.toggle('translate-x-0', isOpen);
        sidebarOverlay.classList.toggle('hidden', !isOpen);
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));

        if (isOpen) {
            sidebarClose.focus();
        } else {
            sidebarToggle.focus();
        }
    };

    sidebarToggle.addEventListener('click', () => setSidebarOpen(true));
    sidebarClose.addEventListener('click', () => setSidebarOpen(false));
    sidebarOverlay.addEventListener('click', () => setSidebarOpen(false));
    sidebar.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 1023px)').matches) {
                setSidebarOpen(false);
            }
        });
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebarToggle.getAttribute('aria-expanded') === 'true') {
            setSidebarOpen(false);
        }
    });
}

const salesTable = document.querySelector('[data-sales-table]');
if (salesTable) {
    const searchInput = document.getElementById('sales-table-search');
    const countLabel = document.getElementById('sales-table-count');
    const tableBody = salesTable.querySelector('tbody');
    const emptyState = tableBody.querySelector('[data-sales-empty]');
    const salesRows = Array.from(tableBody.querySelectorAll('[data-sales-row]'));
    const sortButtons = Array.from(salesTable.querySelectorAll('[data-sales-sort]'));
    let sortKey = 'optimism';
    let sortDirection = 'desc';

    const updateSalesTable = () => {
        const searchTerm = (searchInput?.value ?? '').trim().toLocaleLowerCase('id-ID');
        const sortedRows = [...salesRows].sort((first, second) => {
            const firstValue = first.querySelector(`[data-sort-key="${sortKey}"]`)?.dataset.sortValue ?? '';
            const secondValue = second.querySelector(`[data-sort-key="${sortKey}"]`)?.dataset.sortValue ?? '';
            const comparison = sortKey === 'name'
                ? firstValue.localeCompare(secondValue, 'id-ID', { sensitivity: 'base' })
                : Number(firstValue) - Number(secondValue);

            return sortDirection === 'asc' ? comparison : -comparison;
        });
        const visibleRows = sortedRows.filter((row) => row.textContent.toLocaleLowerCase('id-ID').includes(searchTerm));

        sortedRows.forEach((row) => {
            row.hidden = !visibleRows.includes(row);
            tableBody.append(row);
        });
        tableBody.append(emptyState);
        emptyState.hidden = visibleRows.length > 0;
        emptyState.querySelector('td').textContent = searchTerm
            ? 'Tidak ada sales yang cocok dengan pencarian.'
            : 'Belum ada data pada filter ini.';

        if (countLabel) {
            countLabel.textContent = `${visibleRows.length} dari ${salesRows.length} sales ditampilkan`;
        }

        sortButtons.forEach((button) => {
            const isActive = button.dataset.salesSort === sortKey;
            button.closest('th').setAttribute(
                'aria-sort',
                isActive ? (sortDirection === 'asc' ? 'ascending' : 'descending') : 'none',
            );
            button.querySelector('[data-sort-indicator]').textContent = isActive
                ? (sortDirection === 'asc' ? '↑' : '↓')
                : '↕';
        });
    };

    searchInput?.addEventListener('input', updateSalesTable);
    sortButtons.forEach((button) => {
        button.addEventListener('click', () => {
            if (sortKey === button.dataset.salesSort) {
                sortDirection = sortDirection === 'asc' ? 'desc' : 'asc';
            } else {
                sortKey = button.dataset.salesSort;
                sortDirection = sortKey === 'name' ? 'asc' : 'desc';
            }

            updateSalesTable();
        });
    });
    updateSalesTable();
}

const dashboardCharts = {};

function renderTimeSeries(data) {
    const canvas = document.getElementById('timeSeriesChart');

    if (!canvas || !data) {
        return;
    }

    dashboardCharts.timeSeries = new Chart(canvas, {
        type: 'line',
        data: {
            labels: data.labels,
            datasets: data.datasets.map((dataset) => ({
                ...dataset,
                borderColor: '#0F4C5C',
                backgroundColor: '#1B7F79',
                borderWidth: 2,
                fill: false,
                tension: 0.3,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                tooltip: {
                    callbacks: {
                        label: (context) => `${context.dataset.label}: ${currency.format(context.raw * 1_000_000_000)}`,
                    },
                },
            },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { callback: (value) => `${value} M` }, grid: { color: '#edf2f2' } },
            },
        },
    });
}

function renderSales(data) {
    const canvas = document.getElementById('salesChart');

    if (!canvas || !data) {
        return;
    }

    dashboardCharts.sales = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [{
                label: 'Prognosis (Rp Miliar)',
                data: data.data,
                backgroundColor: '#1B7F79',
                borderRadius: 8,
            }],
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (context) => currency.format(context.raw * 1_000_000_000) } },
            },
            scales: {
                x: { ticks: { callback: (value) => `${value} M` }, grid: { color: '#edf2f2' } },
                y: { grid: { display: false } },
            },
        },
    });
}

function updateChart(chart, data) {
    if (!chart || !data) {
        return;
    }

    chart.data.labels = data.labels;
    if (chart === dashboardCharts.timeSeries) {
        chart.data.datasets = data.datasets.map((dataset) => ({
            ...dataset,
            borderColor: '#0F4C5C',
            backgroundColor: '#1B7F79',
            borderWidth: 2,
            fill: false,
            tension: 0.3,
        }));
    } else {
        chart.data.datasets[0].data = data.data;
    }
    chart.update();
}

function updateMetrics(summary) {
    const values = {
        'PLN.realisasi': summary.metrics.PLN.realisasi,
        'PUBLIK.realisasi': summary.metrics.PUBLIK.realisasi,
        'TOTAL.realisasi': summary.totalRow.realisasi,
        'TOTAL.target': summary.totalRow.target,
        'TOTAL.prognosa': summary.totalRow.prognosa,
        'TOTAL.potensi_publik': summary.totalRow.potensi_publik,
    };

    Object.entries(values).forEach(([key, value]) => {
        const element = document.querySelector(`[data-metric="${key}"]`);
        if (element) {
            element.textContent = formatCurrency(value);
        }
    });
}

if (window.dashboardCharts) {
    renderTimeSeries(window.dashboardCharts.series);
    renderSales(window.dashboardCharts.sales);
}

const salesScenarioCanvas = document.getElementById('salesScenarioChart');
if (salesScenarioCanvas && window.salesScenarioChart) {
    new Chart(salesScenarioCanvas, {
        type: 'bar',
        data: {
            labels: window.salesScenarioChart.labels,
            datasets: window.salesScenarioChart.datasets.map((dataset, index) => ({
                ...dataset,
                backgroundColor: ['#005EB8', '#7C3AED', '#F59E0B'][index],
                borderRadius: 5,
            })),
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: {
                    callbacks: {
                        label: (context) => `${context.dataset.label}: ${currency.format(context.raw * 1_000_000_000)}`,
                    },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    ticks: { callback: (value) => `${value} M` },
                },
                y: { grid: { display: false } },
            },
        },
    });
}

const executiveChartCanvas = document.getElementById('revenueMonthlyChart');
if (executiveChartCanvas && window.executiveMonthlyData) {
    let monthlyData = window.executiveMonthlyData;
    const patternCanvas = document.createElement('canvas');
    patternCanvas.width = 8;
    patternCanvas.height = 8;
    const patternContext = patternCanvas.getContext('2d');
    patternContext.strokeStyle = '#7DB4E2';
    patternContext.lineWidth = 2;
    patternContext.beginPath();
    patternContext.moveTo(-2, 8);
    patternContext.lineTo(8, -2);
    patternContext.stroke();
    const recurringPattern = patternContext.createPattern(patternCanvas, 'repeat');
    let monthlyTarget = Number(monthlyData.target_total) / 12 / 1_000_000_000;
    const buildNominalDatasets = (data) => [
        { label: 'Terealisasi', data: data.actuals, type: 'bar', backgroundColor: '#005EB8', stack: 'revenue' },
        { label: 'Recurring belum terealisasi', data: data.recurring, type: 'bar', backgroundColor: recurringPattern, stack: 'revenue' },
        { label: 'Nilai Proyeksi', data: data.projection, type: 'line', borderColor: '#F59E0B', borderDash: [7, 5], pointRadius: 2, fill: false },
    ];
    let nominalDatasets = buildNominalDatasets(monthlyData);
    let percentageDatasets = nominalDatasets.map((dataset) => ({
        ...dataset,
        data: dataset.data.map((value) => monthlyTarget > 0 ? Number(value) / monthlyTarget * 100 : 0),
    }));
    let revenueDisplayMode = 'nominal';
    const monthlyChart = new Chart(executiveChartCanvas, {
        type: 'bar',
        data: { labels: monthlyData.labels, datasets: nominalDatasets },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                tooltip: {
                    callbacks: {
                        label: (context) => revenueDisplayMode === 'nominal'
                            ? `${context.dataset.label}: ${currency.format(Number(context.raw) * 1_000_000_000)}`
                            : `${context.dataset.label}: ${Number(context.raw).toLocaleString('id-ID', { maximumFractionDigits: 2 })}%`,
                    },
                },
            },
            scales: {
                x: { stacked: true, grid: { display: false } },
                y: {
                    stacked: true,
                    beginAtZero: true,
                    ticks: {
                        callback: (value) => revenueDisplayMode === 'nominal'
                            ? `${value} M`
                            : `${Number(value).toLocaleString('id-ID')}%`,
                    },
                },
            },
        },
    });
    window.updateExecutiveMonthlyData = (data) => {
        monthlyData = data;
        monthlyTarget = Number(data.target_total) / 12 / 1_000_000_000;
        nominalDatasets = buildNominalDatasets(data);
        percentageDatasets = nominalDatasets.map((dataset) => ({
            ...dataset,
            data: dataset.data.map((value) => monthlyTarget > 0 ? Number(value) / monthlyTarget * 100 : 0),
        }));
        monthlyChart.data.labels = data.labels;
        monthlyChart.data.datasets = revenueDisplayMode === 'nominal' ? nominalDatasets : percentageDatasets;
        monthlyChart.update();
    };

    document.querySelectorAll('[data-revenue-mode]').forEach((button) => {
        button.addEventListener('click', () => {
            revenueDisplayMode = button.dataset.revenueMode;
            monthlyChart.data.datasets = revenueDisplayMode === 'nominal' ? nominalDatasets : percentageDatasets;
            monthlyChart.options.scales.y.stacked = revenueDisplayMode === 'nominal';
            monthlyChart.update();
            document.querySelectorAll('[data-revenue-mode]').forEach((modeButton) => {
                modeButton.classList.toggle('bg-blue-700', modeButton === button);
                modeButton.classList.toggle('text-white', modeButton === button);
                modeButton.classList.toggle('text-slate-600', modeButton !== button);
            });
        });
    });
}

const filters = document.getElementById('dashboard-filters');
if (filters) {
    filters.addEventListener('submit', async (event) => {
        event.preventDefault();
        const query = new URLSearchParams(new FormData(filters));
        const status = document.getElementById('dashboard-filter-status');
        status.textContent = 'Memuat data...';

        try {
            const response = await fetch(`${window.dashboardDataUrl}?${query}`, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                throw new Error('Data filter gagal dimuat.');
            }

            const payload = await response.json();
            const summary = payload.summary;
            updateChart(dashboardCharts.timeSeries, summary.series);
            updateChart(dashboardCharts.sales, {
                labels: summary.topSales.map((row) => row.nama_sales),
                data: summary.topSales.map((row) => Number(row.prognosa) / 1_000_000_000),
            });
            updateMetrics(summary);
            window.history.replaceState({}, '', `${window.location.pathname}?${query}`);
            status.textContent = 'Grafik dan ringkasan diperbarui.';
        } catch (error) {
            status.textContent = error.message;
        }
    });
}

function formatRupiah(value) {
    if (value === null || value === undefined || value === '') {
        return 'Rp —';
    }

    const match = String(value).trim().match(/^(-?)(\d+)(?:\.(\d+))?$/);
    if (!match) {
        return 'Rp —';
    }

    const whole = match[2].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    const fraction = (match[3] || '').padEnd(2, '0').slice(0, 2);

    return `Rp ${match[1] ? '-' : ''}${whole},${fraction}`;
}

function formatSingkat(value) {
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

function formatPersen(value) {
    const percentage = Number(value);

    return `${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number.isFinite(percentage) ? percentage : 0)}%`;
}

function createDiagonalHatchPattern(strokeColor = '#00A2C2', backgroundColor = '#EAF9FC') {
    const patternCanvas = document.createElement('canvas');
    patternCanvas.width = 10;
    patternCanvas.height = 10;
    const ctx = patternCanvas.getContext('2d');
    if (!ctx) {
        return backgroundColor;
    }
    ctx.fillStyle = backgroundColor;
    ctx.fillRect(0, 0, 10, 10);
    ctx.strokeStyle = strokeColor;
    ctx.lineWidth = 1.4;
    ctx.beginPath();
    ctx.moveTo(-2, 10);
    ctx.lineTo(10, -2);
    ctx.moveTo(0, 12);
    ctx.lineTo(12, 0);
    ctx.stroke();

    return ctx.createPattern(patternCanvas, 'repeat') || backgroundColor;
}

const segmentChartCanvas = document.getElementById('segmentMonthlyChart');
if (segmentChartCanvas && window.segmentMonthlyData) {
    const isPlnFigma = window.segmentMonthlyLabel === 'PLN' && Boolean(document.getElementById('pln-segment-figma'));

    if (isPlnFigma) {
        const shortMonthNames = (label) => {
            const map = {
                Januari: 'Jan', Februari: 'Feb', Maret: 'Mar', April: 'Apr',
                Mei: 'Mei', Juni: 'Jun', Juli: 'Jul', Agustus: 'Agu',
                September: 'Sep', Oktober: 'Okt', November: 'Nov', Desember: 'Des',
            };
            return map[label] ?? label;
        };
        const fullLabels = window.segmentMonthlyData.labels ?? [];
        const shortLabels = fullLabels.map(shortMonthNames);
        const hatchPattern = createDiagonalHatchPattern('#00A2C2', '#EAF9FC');

        new Chart(segmentChartCanvas, {
            type: 'bar',
            data: {
                labels: shortLabels,
                datasets: [
                    {
                        label: 'Pendapatan Terealisasi',
                        data: window.segmentMonthlyData.actuals,
                        backgroundColor: '#0099B8',
                        borderRadius: { topLeft: 6, topRight: 6 },
                        borderSkipped: false,
                        barPercentage: 0.46,
                        categoryPercentage: 0.72,
                        stack: 'pendapatan',
                        order: 2,
                    },
                    {
                        label: 'Recurring Pelanggan Aktif (Belum Terealisasi)',
                        data: window.segmentMonthlyData.recurring,
                        backgroundColor: hatchPattern,
                        borderColor: '#3BBAD2',
                        borderWidth: 1.2,
                        borderRadius: { topLeft: 6, topRight: 6 },
                        borderSkipped: false,
                        barPercentage: 0.46,
                        categoryPercentage: 0.72,
                        stack: 'pendapatan',
                        order: 2,
                    },
                    {
                        label: 'Nilai Proyeksi (Prognosa)',
                        data: window.segmentMonthlyData.projection,
                        type: 'line',
                        borderColor: '#D97706',
                        borderWidth: 2,
                        borderDash: [5, 4],
                        pointBackgroundColor: '#FFFFFF',
                        pointBorderColor: '#D97706',
                        pointBorderWidth: 2,
                        pointRadius: 3.5,
                        pointHoverRadius: 5.5,
                        tension: 0.25,
                        fill: false,
                        order: 1,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#083A4A',
                        titleColor: '#FFFFFF',
                        bodyColor: '#E2F3F7',
                        borderColor: '#13576B',
                        borderWidth: 1,
                        padding: 12,
                        cornerRadius: 10,
                        usePointStyle: true,
                        callbacks: {
                            title: (items) => {
                                const idx = items[0]?.dataIndex ?? 0;
                                const monthName = fullLabels[idx] ?? items[0]?.label ?? '';
                                return window.segmentMonthlyYear ? `${monthName} ${window.segmentMonthlyYear}` : monthName;
                            },
                            label: (context) => {
                                const rawVal = Number(context.raw ?? 0) * 1_000_000_000;
                                return ` ${context.dataset.label}: ${formatSingkat(rawVal)}`;
                            },
                            afterBody: (items) => {
                                const idx = items[0]?.dataIndex ?? 0;
                                const actual = (window.segmentMonthlyData.actuals[idx] ?? 0) * 1_000_000_000;
                                const recurring = (window.segmentMonthlyData.recurring[idx] ?? 0) * 1_000_000_000;
                                return [`Total bulan ini: ${formatSingkat(actual + recurring)}`];
                            },
                        },
                    },
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#5B7A88', font: { size: 11, weight: '500' } },
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#EBF4F7' },
                        ticks: {
                            color: '#6B8896',
                            font: { size: 11 },
                            callback: (value) => `${value} M`,
                        },
                    },
                },
            },
        });
    } else {
        const segmentColor = window.segmentMonthlyLabel === 'PLN' ? '#005EB8' : '#7C3AED';
        new Chart(segmentChartCanvas, {
            type: 'bar',
            data: {
                labels: window.segmentMonthlyData.labels,
                datasets: [
                    {
                        label: 'Realisasi',
                        data: window.segmentMonthlyData.actuals,
                        backgroundColor: segmentColor,
                        stack: 'pendapatan',
                    },
                    {
                        label: 'Recurring belum terealisasi',
                        data: window.segmentMonthlyData.recurring,
                        backgroundColor: '#BFDBFE',
                        stack: 'pendapatan',
                    },
                    {
                        label: 'Proyeksi bulanan',
                        data: window.segmentMonthlyData.projection,
                        type: 'line',
                        borderColor: '#F59E0B',
                        borderDash: [6, 4],
                        pointRadius: 2,
                        fill: false,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.dataset.label}: ${currency.format(context.raw * 1_000_000_000)}`,
                        },
                    },
                },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: { stacked: true, beginAtZero: true, ticks: { callback: (value) => `${value} M` } },
                },
            },
        });
    }
}

if (window.coBreakdownData) {
    const segCanvas = document.getElementById('coSegmentBarChart');
    if (segCanvas) {
        const segItems = window.coBreakdownData.segments_top || [];
        new Chart(segCanvas, {
            type: 'bar',
            data: {
                labels: segItems.map((i) => i.label),
                datasets: [{
                    label: 'Estimasi CO 2027',
                    data: segItems.map((i) => i.amount / 1_000_000_000),
                    backgroundColor: '#7C3AED',
                    borderRadius: 6,
                    barThickness: 18,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${currency.format(ctx.raw * 1_000_000_000)} (${segItems[ctx.dataIndex].share}%)`,
                        },
                    },
                },
                scales: {
                    x: { beginAtZero: true, grid: { color: '#E2E8F0' }, ticks: { callback: (v) => `${v} M` } },
                    y: { grid: { display: false }, ticks: { color: '#334155', font: { size: 11 } } },
                },
            },
        });
    }

    const svcCanvas = document.getElementById('coServiceDonutChart');
    if (svcCanvas) {
        const svcItems = window.coBreakdownData.services_donut || [];
        new Chart(svcCanvas, {
            type: 'doughnut',
            data: {
                labels: svcItems.map((i) => i.label),
                datasets: [{
                    data: svcItems.map((i) => i.amount),
                    backgroundColor: ['#1D6FD8', '#00AEEF', '#F59E0B', '#94A3B8'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => `${ctx.label}: ${currency.format(ctx.raw)} (${svcItems[ctx.dataIndex].share}%)`,
                        },
                    },
                },
            },
        });
    }
}

const executiveTrendCanvas = document.getElementById('executiveTrendChart');
let executiveTrendChart;
let selectedExecutiveScenario = 'as_is';
let executiveSalesRequest = 0;
let executiveSalesData = null;

function shareOfScenario(amount, total, active) {
    if (!active) {
        return null;
    }

    const totalValue = Number(total);
    if (!Number.isFinite(totalValue) || totalValue <= 0) {
        return null;
    }

    return Number(amount) / totalValue * 100;
}

function isComponentActive(component) {
    return component === 'realisasi'
        || (component === 'baa_open' && selectedExecutiveScenario !== 'as_is')
        || (component === 'so_open' && selectedExecutiveScenario === 'optimism');
}

function updateExecutiveCompositionBar(data) {
    const salesFilter = document.querySelector('[data-executive-sales-filter="sales"]');
    const compositionBar = document.querySelector('[data-sales-composition-bar]');

    if (!compositionBar) {
        return;
    }

    const shares = data.composition_totals?.shares ?? {};
    const amounts = data.composition_totals ?? {};
    const componentLabels = {
        realisasi: 'Realisasi',
        baa_open: 'BAA Open',
        so_open: 'SO Open',
    };
    const description = Object.entries(componentLabels).map(([component, label]) => {
        const active = isComponentActive(component);
        const share = shares[component];
        const amount = amounts[component];
        const percent = active && share !== null && share !== undefined ? formatPersen(share) : 'tidak dihitung';
        const width = active && Number.isFinite(Number(share)) ? Number(share) : 0;
        const barPart = compositionBar.querySelector(`[data-sales-composition-bar-part="${component}"]`);

        if (barPart) {
            barPart.style.width = `${width}%`;
        }

        return `${label}: ${formatRupiah(amount)} (${percent})`;
    }).join(' · ');

    const salesScope = salesFilter?.value || 'seluruh sales';
    compositionBar.setAttribute('aria-label', `Proporsi komponen ${salesScope}: ${description}`);
    compositionBar.setAttribute('title', description);
}

function updateExecutiveScenarioControls(data) {
    document.querySelectorAll('[data-sales-scenario]').forEach((button) => {
        const selected = button.dataset.salesScenario === selectedExecutiveScenario;
        button.setAttribute('aria-pressed', String(selected));
        button.classList.toggle('border-blue-300', selected);
        button.classList.toggle('bg-blue-50', selected);
        button.classList.toggle('border-slate-200', !selected);
        button.classList.toggle('bg-white', !selected);
    });

    const compositionTotals = data?.composition_totals;
    if (!compositionTotals) {
        return;
    }

    const total = compositionTotals[`total_${selectedExecutiveScenario}`];
    ['realisasi', 'baa_open', 'so_open'].forEach((component) => {
        const chip = document.querySelector(`[data-sales-chip="${component}"]`);
        if (!chip) {
            return;
        }

        const active = isComponentActive(component);
        const share = shareOfScenario(compositionTotals[component], total, active);
        chip.classList.toggle('opacity-40', !active);
        chip.querySelector(`[data-sales-chip-amount="${component}"]`).textContent = formatRupiah(compositionTotals[component]);
        chip.querySelector(`[data-sales-chip-share="${component}"]`).textContent = share === null ? 'N/A' : formatPersen(share);
    });
}

function updateExecutiveTrend(data) {
    const trend = data.trend ?? { period: 'bulanan', periods: [] };
    const periods = trend.periods ?? [];
    const pipeline = data.pipeline_open ?? { baa_open: '0.00', so_open: '0.00' };
    const baaActive = isComponentActive('baa_open');
    const soActive = isComponentActive('so_open');
    const pipelineBaa = baaActive ? Number(pipeline.baa_open) : 0;
    const pipelineSo = soActive ? Number(pipeline.so_open) : 0;
    const hasPipeline = pipelineBaa !== 0 || pipelineSo !== 0;
    const hasTrendData = periods.length > 0;
    const hasChartData = hasTrendData || hasPipeline;
    const labels = [...periods.map((period) => period.label), 'Pipeline Open'];
    const wrap = document.querySelector('[data-sales-trend-wrap]');
    const emptyState = document.querySelector('[data-sales-trend-empty]');
    const note = document.querySelector('[data-sales-trend-note]');
    const title = document.querySelector('[data-sales-trend-title]');

    if (title) {
        title.textContent = `Tren Realisasi ${trend.period === 'mingguan' ? 'Mingguan' : 'Bulanan'}`;
    }
    const subtitle = document.querySelector('[data-sales-trend-subtitle]');
    if (subtitle) {
        const periodLabel = trend.period === 'mingguan' ? 'mingguan' : 'bulanan';
        subtitle.textContent = `Pipeline Open (BAA & SO) ditampilkan terpisah dan tidak memengaruhi hitungan naik/turun ${periodLabel}.`;
    }
    if (wrap) {
        wrap.hidden = !hasChartData;
    }
    emptyState?.classList.toggle('hidden', hasChartData);
    if (emptyState) {
        emptyState.textContent = trend.period === 'mingguan'
            ? 'Belum ada data realisasi mingguan tercatat.'
            : 'Belum ada realisasi pada tahun dan filter ini.';
    }
    note?.classList.toggle('hidden', hasTrendData || !hasPipeline);
    if (note && !hasTrendData && hasPipeline) {
        note.textContent = 'Data realisasi mingguan belum tersedia; grafik hanya menampilkan pipeline open yang tidak dialokasikan ke minggu tertentu.';
    }

    const highest = trend.highest_period;
    const lowest = trend.lowest_period;
    const highestElement = document.querySelector('[data-sales-trend-summary="highest"]');
    const lowestElement = document.querySelector('[data-sales-trend-summary="lowest"]');
    const lastElement = document.querySelector('[data-sales-trend-summary="last"]');
    if (highestElement) {
        highestElement.textContent = highest ? `${highest.label} · ${formatSingkat(highest.realisasi)}` : 'N/A';
        highestElement.title = highest ? `${highest.label}: ${formatRupiah(highest.realisasi)}` : 'Belum ada periode dengan realisasi.';
    }
    if (lowestElement) {
        lowestElement.textContent = lowest ? `${lowest.label} · ${formatSingkat(lowest.realisasi)}` : 'N/A';
        lowestElement.title = lowest ? `${lowest.label}: ${formatRupiah(lowest.realisasi)}` : 'Belum ada periode dengan realisasi.';
    }
    if (lastElement) {
        const change = trend.last_change;
        const directionStyles = {
            up: 'text-green-700',
            down: 'text-red-700',
            flat: 'text-slate-600',
            na: 'text-slate-500',
        };
        lastElement.classList.remove('text-green-700', 'text-red-700', 'text-slate-600', 'text-slate-500');

        if (!change || change.direction === 'na') {
            lastElement.textContent = 'N/A';
            lastElement.title = 'Belum ada perubahan antarperiode yang dapat dibandingkan.';
            lastElement.classList.add(directionStyles.na);
        } else if (change.delta_pct === null) {
            const direction = change.direction === 'up' ? '▲' : change.direction === 'down' ? '▼' : '—';
            lastElement.textContent = `${direction} Baru · N/A`;
            lastElement.title = `Perubahan nominal: ${formatRupiah(change.delta_nominal)}; persentase N/A karena nilai periode sebelumnya nol atau negatif.`;
            lastElement.classList.add(directionStyles[change.direction]);
        } else {
            const direction = change.direction === 'up' ? '▲' : change.direction === 'down' ? '▼' : '—';
            const amount = formatSingkat(String(change.delta_nominal).replace(/^-/, ''));
            const amountSign = change.direction === 'up' ? '+' : change.direction === 'down' ? '-' : '';
            const percentSign = change.direction === 'up' ? '+' : change.direction === 'down' ? '-' : '';
            lastElement.textContent = `${direction} ${amountSign}${amount} (${percentSign}${formatPersen(Math.abs(change.delta_pct))})`;
            lastElement.title = `Perubahan nominal: ${formatRupiah(change.delta_nominal)} (${formatPersen(change.delta_pct)}).`;
            lastElement.classList.add(directionStyles[change.direction]);
        }
    }

    if (!executiveTrendCanvas || !hasChartData) {
        return;
    }

    const actuals = periods.map((period) => Number(period.realisasi) / 1_000_000_000);
    const pointColors = periods.map((period) => ({
        up: '#16A34A',
        down: '#DC2626',
        flat: '#94A3B8',
        na: '#94A3B8',
    })[period.direction] ?? '#94A3B8');
    const chartData = {
        labels,
        datasets: [
            {
                type: 'bar',
                label: 'Realisasi',
                data: [...actuals, 0],
                backgroundColor: '#1D6FD8',
                borderRadius: 4,
                stack: 'actual',
                order: 2,
            },
            {
                type: 'line',
                label: 'Tren Realisasi',
                data: [...actuals, null],
                borderColor: '#94A3B8',
                pointBackgroundColor: [...pointColors, '#94A3B8'],
                pointBorderColor: [...pointColors, '#94A3B8'],
                pointRadius: 3,
                pointHoverRadius: 5,
                tension: 0.25,
                spanGaps: false,
                segment: {
                    borderColor: (context) => ({
                        up: '#16A34A',
                        down: '#DC2626',
                        flat: '#94A3B8',
                        na: '#94A3B8',
                    })[periods[context.p1DataIndex]?.direction] ?? '#94A3B8',
                },
                order: 1,
            },
            {
                type: 'bar',
                label: 'BAA Open · Pipeline',
                data: [...periods.map(() => 0), pipelineBaa / 1_000_000_000],
                backgroundColor: '#7C3AED',
                borderRadius: 4,
                stack: 'pipeline',
                order: 3,
            },
            {
                type: 'bar',
                label: 'SO Open · Pipeline',
                data: [...periods.map(() => 0), pipelineSo / 1_000_000_000],
                backgroundColor: '#F59E0B',
                borderRadius: 4,
                stack: 'pipeline',
                order: 3,
            },
        ],
    };
    const pipelineSeparator = {
        id: 'salesPipelineSeparator',
        afterDraw(chart) {
            const periodCount = chart.data.labels.length - 1;
            if (periodCount < 1) {
                return;
            }

            const scale = chart.scales.x;
            const previousX = scale.getPixelForTick(periodCount - 1);
            const pipelineX = scale.getPixelForTick(periodCount);
            const context = chart.ctx;
            context.save();
            context.setLineDash([4, 4]);
            context.strokeStyle = '#94A3B8';
            context.beginPath();
            context.moveTo((previousX + pipelineX) / 2, chart.chartArea.top);
            context.lineTo((previousX + pipelineX) / 2, chart.chartArea.bottom);
            context.stroke();
            context.restore();
        },
    };
    const tooltipLines = (index) => {
        if (index === periods.length) {
            return [
                `BAA Open: ${baaActive ? formatRupiah(pipeline.baa_open) : 'Tidak aktif pada skenario ini'}`,
                `SO Open: ${soActive ? formatRupiah(pipeline.so_open) : 'Tidak aktif pada skenario ini'}`,
                'Pipeline tidak dihitung dalam perubahan realisasi.',
            ];
        }

        const period = periods[index];
        if (!period) {
            return [];
        }
        if (period.delta_pct === null) {
            return [
                `Realisasi: ${formatRupiah(period.realisasi)}`,
                period.direction === 'na' ? 'Perubahan: N/A' : `Perubahan: Baru · ${formatRupiah(period.delta_nominal)} (persentase N/A)`,
            ];
        }

        const arrow = period.direction === 'up' ? '▲' : period.direction === 'down' ? '▼' : '—';
        const amount = formatRupiah(period.delta_nominal).replace(/^Rp -?/, 'Rp ');
        const amountSign = period.direction === 'up' ? '+' : period.direction === 'down' ? '-' : '';
        const percentSign = period.direction === 'up' ? '+' : period.direction === 'down' ? '-' : '';

        return [
            `Realisasi: ${formatRupiah(period.realisasi)}`,
            `Perubahan: ${arrow} ${amountSign}${amount} (${percentSign}${formatPersen(Math.abs(period.delta_pct))})`,
        ];
    };

    if (!executiveTrendChart) {
        executiveTrendChart = new Chart(executiveTrendCanvas, {
            type: 'bar',
            data: chartData,
            plugins: [pipelineSeparator],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, padding: 10, font: { size: 10 } } },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                        callbacks: {
                            label: () => '',
                            afterBody: (contexts) => tooltipLines(contexts[0]?.dataIndex),
                        },
                    },
                },
                scales: {
                    x: {
                        stacked: true,
                        grid: { display: false },
                        ticks: {
                            autoSkip: false,
                            minRotation: 0,
                            maxRotation: 0,
                            font: { size: 9 },
                            callback(value) {
                                const label = this.getLabelForValue(value);

                                return label === 'Pipeline Open' ? ['Pipeline', 'Open'] : label;
                            },
                        },
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: { callback: (value) => `${value} Miliar` },
                    },
                },
            },
        });
    } else {
        executiveTrendChart.data.labels = chartData.labels;
        executiveTrendChart.data.datasets = chartData.datasets;
        executiveTrendChart.options.plugins.tooltip.callbacks.afterBody = (contexts) => tooltipLines(contexts[0]?.dataIndex);
        executiveTrendChart.update();
    }
}

function updateExecutiveSales(data) {
    executiveSalesData = data;
    const salesFilter = document.querySelector('[data-executive-sales-filter="sales"]');
    const selectedSales = salesFilter?.value ?? '';

    Object.entries(data.totals).forEach(([key, value]) => {
        const element = document.querySelector(`[data-sales-scenario-value="${key}"]`);
        if (element) {
            element.textContent = formatRupiah(value);
        }
    });

    const topSalesList = document.querySelector('[data-executive-top-sales]');
    topSalesList.replaceChildren();
    const topSales = data.top_sales ?? data.topSales ?? [];
    const optimismMax = Math.max(0, ...topSales.map((row) => Number(row.optimism) || 0));
    const createSalesRow = (row, rank, selected, positionLabel = null) => {
        const item = document.createElement('li');
        item.className = 'w-full';
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.executiveTopSalesName = row.nama_sales;
        button.setAttribute('aria-pressed', String(selected));
        button.setAttribute('aria-label', selected
            ? `Hapus filter sales ${row.nama_sales}`
            : `Filter berdasarkan sales ${row.nama_sales}`);
        button.className = `flex w-full flex-col gap-2 rounded-xl p-3 text-left transition sm:flex-row sm:items-center sm:justify-between ${selected ? 'bg-blue-50 ring-1 ring-blue-300' : 'bg-slate-50 hover:bg-blue-50'}`;

        const identity = document.createElement('span');
        identity.className = 'flex min-w-0 flex-1 items-center gap-3.5';
        const rankBadge = document.createElement('span');
        const rankColor = positionLabel
            ? 'bg-slate-200 text-slate-700'
            : rank === 1
                ? 'bg-amber-100 text-amber-800'
                : 'bg-blue-100 text-blue-800';
        rankBadge.className = `grid size-8 shrink-0 place-items-center rounded-full text-xs font-bold ${rankColor}`;
        rankBadge.textContent = String(rank);
        const initials = row.nama_sales.trim().split(/\s+/).slice(0, 2)
            .map((part) => Array.from(part)[0] ?? '')
            .join('')
            .toLocaleUpperCase('id-ID');
        const avatar = document.createElement('span');
        avatar.className = 'grid size-9 shrink-0 place-items-center rounded-full bg-[#EBF3FC] text-xs font-bold text-[#005EB8]';
        avatar.setAttribute('aria-hidden', 'true');
        avatar.textContent = initials;

        const details = document.createElement('span');
        details.className = 'min-w-0 flex-1';
        const name = document.createElement('span');
        name.className = 'block break-words text-sm font-semibold text-slate-800';
        name.textContent = positionLabel ?? row.nama_sales;
        const progressTrack = document.createElement('span');
        progressTrack.className = 'mt-1 block h-1.5 overflow-hidden rounded-full bg-slate-100';
        progressTrack.setAttribute('aria-hidden', 'true');
        const progress = document.createElement('span');
        progress.className = 'block h-full rounded-full bg-[#1D6FD8]';
        progress.style.width = optimismMax > 0
            ? `${Math.min(100, Math.max(0, Number(row.optimism) / optimismMax * 100))}%`
            : '0%';
        progressTrack.append(progress);
        details.append(name, progressTrack);
        identity.append(rankBadge, avatar, details);

        const amounts = document.createElement('span');
        amounts.className = 'shrink-0 whitespace-nowrap text-right tabular-nums';
        const optimism = document.createElement('span');
        optimism.className = 'block text-sm font-bold text-slate-900 sm:text-base';
        optimism.textContent = `${positionLabel ? 'Optimism ' : ''}${formatRupiah(row.optimism)}`;
        const asIs = document.createElement('span');
        asIs.className = 'block whitespace-nowrap text-xs text-slate-500';
        asIs.textContent = `As Is: ${formatRupiah(row.as_is)}`;
        amounts.append(optimism, asIs);
        button.append(identity, amounts);
        item.append(button);

        return item;
    };
    if (topSales.length === 0) {
        const empty = document.createElement('li');
        empty.className = 'rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-600';
        empty.textContent = 'Belum ada data sales pada periode ini.';
        topSalesList.append(empty);
    } else {
        topSales.forEach((row, index) => {
            const isSelected = selectedSales === row.nama_sales;
            topSalesList.append(createSalesRow(row, index + 1, isSelected));
        });
    }

    const selectedRank = data.selected_sales_rank;
    if (selectedRank) {
        const separator = document.createElement('li');
        separator.className = 'w-full border-t border-slate-200 pt-2';
        separator.setAttribute('aria-hidden', 'true');
        topSalesList.append(separator);

        const position = createSalesRow(selectedRank, selectedRank.rank, true, `Posisi saat ini: #${selectedRank.rank} · ${selectedRank.nama_sales} —`);
        topSalesList.append(position);
    }

    updateExecutiveCompositionBar(data);
    updateExecutiveScenarioControls(data);
    updateExecutiveTrend(data);
}

function applyExecutiveScenario(scenario) {
    selectedExecutiveScenario = scenario;
    if (executiveSalesData) {
        updateExecutiveCompositionBar(executiveSalesData);
        updateExecutiveScenarioControls(executiveSalesData);
        updateExecutiveTrend(executiveSalesData);
    }
}

async function refreshExecutiveSales(year = null) {
    const section = document.getElementById('executive-sales');
    if (!section) {
        return;
    }

    const requestNumber = ++executiveSalesRequest;
    const url = new URL(section.dataset.apiUrl, window.location.origin);
    url.searchParams.set('tahun', year ?? document.getElementById('revenue-year-picker')?.value ?? '');
    url.searchParams.set('scenario', selectedExecutiveScenario);
    document.querySelectorAll('[data-executive-sales-filter]').forEach((filter) => {
        if (filter.value) {
            url.searchParams.set(filter.dataset.executiveSalesFilter, filter.value);
        }
    });

    const error = section.querySelector('[data-sales-error]');
    const loading = section.querySelector('[data-sales-loading]');
    error.classList.add('hidden');
    loading.classList.remove('hidden');
    section.setAttribute('aria-busy', 'true');

    try {
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!response.ok) {
            throw new Error('Data performa sales gagal dimuat.');
        }

        const data = await response.json();
        if (requestNumber !== executiveSalesRequest) {
            return;
        }
        window.executiveSalesData = data;
        updateExecutiveSales(data);
    } catch (exception) {
        if (requestNumber === executiveSalesRequest) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
        }
    } finally {
        if (requestNumber === executiveSalesRequest) {
            loading.classList.add('hidden');
            section.setAttribute('aria-busy', 'false');
        }
    }
}

if (executiveTrendCanvas && window.executiveSalesData) {
    updateExecutiveSales(window.executiveSalesData);
    document.querySelectorAll('[data-sales-scenario]').forEach((button) => {
        button.addEventListener('click', () => {
            applyExecutiveScenario(button.dataset.salesScenario);
            refreshExecutiveSales();
        });
    });
    document.querySelectorAll('[data-executive-sales-filter]').forEach((filter) => {
        filter.addEventListener('change', () => refreshExecutiveSales());
    });
    document.querySelector('[data-executive-top-sales]')?.addEventListener('click', (event) => {
        const target = event.target instanceof Element
            ? event.target.closest('[data-executive-top-sales-name]')
            : null;
        const salesFilter = document.querySelector('[data-executive-sales-filter="sales"]');
        if (!target || !salesFilter) {
            return;
        }

        salesFilter.value = salesFilter.value === target.dataset.executiveTopSalesName
            ? ''
            : target.dataset.executiveTopSalesName;
        salesFilter.dispatchEvent(new Event('change', { bubbles: true }));
    });
}

const revenueDashboard = document.getElementById('revenue-dashboard');

function percentageOfTarget(amount, target) {
    const targetValue = Number(target);

    return targetValue > 0 ? Number(amount) / targetValue * 100 : 0;
}

function updateRevenueSummary(summary) {
    document.getElementById('revenue-header-total').textContent = formatSingkat(summary.total.prognosis);
    document.querySelectorAll('[data-summary-year]').forEach((element) => {
        element.textContent = String(summary.year);
    });

    const cardValues = summary.summary_cards;
    Object.entries(cardValues).forEach(([key, value]) => {
        const element = document.querySelector(`[data-kpi="${key}"]`);
        if (element) {
            element.textContent = formatRupiah(value);
        }
    });
    const projectionYear = summary.year + 1;
    const cardLabels = {
        target_gabungan: `TARGET GABUNGAN ${summary.year} (RP)`,
        as_is: `AS IS JAN–DES ${summary.year} (RP)`,
        prognosis: `PROGNOSA PENDAPATAN ${summary.year} (RP)`,
        estimasi_co_2027: `ESTIMASI CO ${projectionYear} / SETAHUN (RP)`,
        potensi_nr_publik_2027: `POTENSI NR PUBLIK ${projectionYear} (RP)`,
        total_proyeksi_publik_2027: `TOTAL PROYEKSI ${projectionYear} (RP)`,
    };
    Object.entries(cardLabels).forEach(([key, label]) => {
        const element = document.querySelector(`[data-kpi-label="${key}"]`);
        if (element) {
            element.textContent = label;
        }
    });
    const targetValue = document.querySelector('[data-kpi="target_gabungan"]');
    if (targetValue) {
        targetValue.title = formatRupiah(cardValues.target_gabungan);
    }
    const targetBreakdown = document.querySelector('[data-kpi-description="target_gabungan"]');
    if (targetBreakdown) {
        targetBreakdown.textContent = `Publik ${formatSingkat(cardValues.target_publik)} + PLN ${formatSingkat(cardValues.target_pln)}`;
        targetBreakdown.title = `Publik ${formatRupiah(cardValues.target_publik)} + PLN ${formatRupiah(cardValues.target_pln)}`;
    }

    summary.segments.forEach((segment) => {
        const card = document.querySelector(`[data-segment-card="${segment.segmen}"]`);
        if (!card) {
            return;
        }

        card.dataset.segmentTotal = segment.target_rkap;
        card.querySelectorAll('[data-segment-metric]').forEach((element) => {
            const key = element.dataset.segmentMetric;
            element.dataset.nominal = segment[key];
            element.dataset.percent = segment.relative_percentages[key] ?? percentageOfTarget(segment[key], segment.target_rkap);
        });

        card.querySelector('[data-as-is-percent]').textContent = formatPersen(segment.persen_as_is);
        card.querySelector('[data-gauge-value]').textContent = formatPersen(segment.persen_pencapaian);
        card.querySelector('[data-segment-prognosis]').textContent = formatRupiah(segment.prognosis);
        card.querySelector('[data-segment-gap]').textContent = Number(segment.gap_target) > 0
            ? `Kurang ${formatSingkat(segment.gap_target)} menuju Target`
            : 'Target tercapai';

        const gaugeArc = card.querySelector('[data-gauge-arc]');
        gaugeArc.style.strokeDasharray = `${Math.min(100, Math.max(0, Number(segment.persen_pencapaian))) * 3.08} 308`;
        card.querySelector('svg[aria-label]').setAttribute(
            'aria-label',
            `Pencapaian prognosis ${segment.segmen} ${formatPersen(segment.persen_pencapaian)}`,
        );

        const progressWidth = percentageOfTarget(segment.prognosis, segment.target_rkap);
        const asIsWidth = percentageOfTarget(segment.as_is, segment.target_rkap);
        card.querySelector('[data-prognosis-bar]').style.width = `${Math.min(100, Math.max(0, progressWidth))}%`;
        card.querySelector('[data-asis-bar]').style.width = `${Math.min(100, Math.max(0, asIsWidth))}%`;

        card.querySelectorAll('[data-tooltip-value]').forEach((element) => {
            element.textContent = formatRupiah(segment[element.dataset.tooltipValue]);
        });

        applySegmentDisplayMode(card);
    });

    const total = summary.total;
    const totalRow = document.querySelector('[data-summary-row="TOTAL"]');
    if (totalRow) {
        totalRow.querySelectorAll('[data-summary-value]').forEach((element) => {
            const value = total[element.dataset.summaryValue];
            element.textContent = element.dataset.summaryValue.startsWith('persen_')
                ? formatPersen(value)
                : formatRupiah(value);
        });
    }

    summary.segments.forEach((segment) => {
        const row = document.querySelector(`[data-summary-row="${segment.segmen}"]`);
        if (!row) {
            return;
        }

        row.querySelectorAll('[data-summary-value]').forEach((element) => {
            const value = segment[element.dataset.summaryValue];
            element.textContent = element.dataset.summaryValue.startsWith('persen_')
                ? formatPersen(value)
                : formatRupiah(value);
        });
    });

    const monthlySummary = summary.monthly_summary;
    if (monthlySummary) {
        document.querySelectorAll('[data-monthly-total]').forEach((element) => {
            element.textContent = formatRupiah(monthlySummary[element.dataset.monthlyTotal]);
        });
        document.querySelector('[data-monthly-achievement]').textContent = formatPersen(monthlySummary.achievement);
        document.querySelector('[data-monthly-progress]').style.width = `${Math.min(100, Math.max(0, monthlySummary.achievement))}%`;
        document.querySelector('[data-cutoff-summary]').textContent = monthlySummary.cutoff.month_name
            ? `Realisasi LK terakhir tersedia sampai ${monthlySummary.cutoff.month_name} ${summary.year}. Kelengkapan bulan tersebut tidak dapat dipastikan dari kolom periode sumber.`
            : `Belum ada realisasi LK untuk tahun ${summary.year}.`;
        document.querySelector('[data-cutoff-detail]').textContent = monthlySummary.cutoff.month_name
            ? `Cutoff berdasarkan bulan posting terakhir: ${monthlySummary.cutoff.month_name}. Recurring diproyeksikan untuk bulan setelah cutoff; status penuh/sebagian tidak tersedia dari kolom sumber.`
            : 'Belum ada data realisasi; grafik menampilkan kondisi kosong dan proyeksi recurring jika tersedia.';
        window.updateExecutiveMonthlyData?.(monthlySummary);
    }

    const picker = document.getElementById('revenue-year-picker');
    if (picker) {
        picker.value = String(summary.year);
        refreshExecutiveSales(summary.year);
    }
}

function applySegmentDisplayMode(card) {
    const isPercentage = card.dataset.displayMode === 'percentage';
    card.querySelectorAll('[data-segment-metric]').forEach((element) => {
        element.textContent = isPercentage ? formatPersen(element.dataset.percent) : formatRupiah(element.dataset.nominal);
    });

    const toggle = card.querySelector('[data-segment-toggle]');
    toggle.setAttribute('aria-pressed', String(isPercentage));
    toggle.setAttribute(
        'aria-label',
        `Tampilkan metrik ${card.dataset.segmentCard} dalam ${isPercentage ? 'Rupiah' : 'persentase'}`,
    );
}

if (revenueDashboard && window.revenueSummary) {
    document.querySelectorAll('[data-segment-card]').forEach((card) => {
        const segment = window.revenueSummary.segments.find((row) => row.segmen === card.dataset.segmentCard);
        if (!segment) {
            return;
        }

        const gaugeArc = card.querySelector('[data-gauge-arc]');
        gaugeArc.style.strokeDasharray = '0 308';
        requestAnimationFrame(() => {
            gaugeArc.style.strokeDasharray = `${Math.min(100, Math.max(0, Number(segment.persen_pencapaian))) * 3.08} 308`;
        });

        card.querySelector('[data-segment-toggle]').addEventListener('click', () => {
            card.dataset.displayMode = card.dataset.displayMode === 'nominal' ? 'percentage' : 'nominal';
            applySegmentDisplayMode(card);
        });
    });

    const yearPicker = document.getElementById('revenue-year-picker');
    yearPicker?.addEventListener('change', async () => {
        const skeleton = document.getElementById('revenue-loading');
        const content = document.getElementById('revenue-content');
        const error = document.getElementById('revenue-error');
        const url = new URL(revenueDashboard.dataset.apiUrl, window.location.origin);
        url.searchParams.set('year', yearPicker.value);

        revenueDashboard.setAttribute('aria-busy', 'true');
        skeleton.classList.remove('hidden');
        content.classList.add('hidden');
        error.classList.add('hidden');

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error(response.status === 422 ? 'Tahun yang dipilih tidak valid.' : 'Ringkasan pendapatan gagal dimuat.');
            }

            const summary = await response.json();
            updateRevenueSummary(summary);
            window.revenueSummary = summary;
            window.history.replaceState({}, '', `${window.location.pathname}?tahun=${encodeURIComponent(summary.year)}`);
        } catch (exception) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
        } finally {
            revenueDashboard.setAttribute('aria-busy', 'false');
            skeleton.classList.add('hidden');
            content.classList.remove('hidden');
        }
    });
}

const plnSegmentRoot = document.getElementById('pln-segment-figma');
if (plnSegmentRoot) {
    // 1. PLN Sales Performance + Top 5 Sales
    const salesSection = document.getElementById('pln-sales-section');
    const salesCanvas = document.getElementById('plnSalesTrendChart');
    if (salesSection && salesCanvas) {
        let plnScenario = 'as_is';
        let plnFreq = salesSection.dataset.frekuensi || 'bulanan';
        let plnSalesRequestId = 0;
        let plnSalesData = window.plnSalesData ?? null;
        let plnSalesChart = null;

        const salesSelect = salesSection.querySelector('[data-pln-sales-select]');
        const freqButtons = salesSection.querySelectorAll('[data-pln-sales-freq]');
        const scenarioButtons = salesSection.querySelectorAll('[data-pln-scenario]');
        const errorEl = salesSection.querySelector('[data-pln-sales-error]');
        const loadingEl = salesSection.querySelector('[data-pln-sales-loading]');
        const emptyEl = salesSection.querySelector('[data-pln-sales-empty]');
        const chartWrap = salesSection.querySelector('[data-pln-sales-chart-wrap]');
        const topSalesListEl = salesSection.querySelector('[data-pln-top-sales]');

        const scenarioMeta = {
            as_is: { label: 'As Is', totalKey: 'total_as_is' },
            most_likely: { label: 'Most Likely', totalKey: 'total_most_likely' },
            optimism: { label: 'Optimism', totalKey: 'total_optimism' },
        };

        const isPlnComponentActive = (component) => component === 'realisasi'
            || (component === 'baa_open' && plnScenario !== 'as_is')
            || (component === 'so_open' && plnScenario === 'optimism');

        const shortMonth = (label) => {
            const map = {
                Januari: 'Jan', Februari: 'Feb', Maret: 'Mar', April: 'Apr',
                Mei: 'Mei', Juni: 'Jun', Juli: 'Jul', Agustus: 'Agu',
                September: 'Sep', Oktober: 'Okt', November: 'Nov', Desember: 'Des',
            };
            return map[label] ?? label;
        };

        const renderPlnFormula = (data) => {
            const comp = data?.composition_totals ?? {};
            ['realisasi', 'baa_open', 'so_open'].forEach((component) => {
                const chip = salesSection.querySelector(`[data-pln-formula-chip="${component}"]`);
                const valEl = salesSection.querySelector(`[data-pln-formula-val="${component}"]`);
                const active = isPlnComponentActive(component);
                if (chip) {
                    chip.classList.toggle('opacity-45', !active);
                    chip.classList.toggle('bg-[#F1F9FB]', active);
                    chip.classList.toggle('text-[#0B4F6C]', active);
                    chip.classList.toggle('bg-[#F4F8FA]', !active);
                    chip.classList.toggle('text-[#476775]', !active);
                }
                if (valEl) {
                    const raw = comp[component] ?? '0.00';
                    valEl.textContent = formatSingkat(raw);
                    valEl.title = formatRupiah(raw);
                }
            });

            const meta = scenarioMeta[plnScenario] ?? scenarioMeta.as_is;
            const totalEl = salesSection.querySelector('[data-pln-formula-total]');
            if (totalEl) {
                const totalRaw = comp[meta.totalKey] ?? data?.totals?.[plnScenario] ?? '0.00';
                totalEl.textContent = `${meta.label} ${formatSingkat(totalRaw)}`;
                totalEl.title = formatRupiah(totalRaw);
            }

            scenarioButtons.forEach((btn) => {
                const active = btn.dataset.plnScenario === plnScenario;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-pressed', String(active));
            });
        };

        const renderPlnSalesChart = (data) => {
            const trend = data?.trend ?? { period: plnFreq, periods: [] };
            const periods = Array.isArray(trend.periods) ? trend.periods : [];
            const pipeline = data?.pipeline_open ?? { baa_open: '0.00', so_open: '0.00' };
            const baaActive = isPlnComponentActive('baa_open');
            const soActive = isPlnComponentActive('so_open');
            const pipelineBaa = baaActive ? Number(pipeline.baa_open || 0) : 0;
            const pipelineSo = soActive ? Number(pipeline.so_open || 0) : 0;
            const hasPipeline = pipelineBaa !== 0 || pipelineSo !== 0;
            const hasData = periods.length > 0 || hasPipeline;

            if (chartWrap) {
                chartWrap.hidden = !hasData;
            }
            if (emptyEl) {
                emptyEl.classList.toggle('hidden', hasData);
                emptyEl.textContent = plnFreq === 'mingguan'
                    ? 'Belum ada realisasi mingguan sales PLN pada periode ini.'
                    : 'Belum ada realisasi bulanan sales PLN pada periode ini.';
            }

            if (!hasData) {
                return;
            }

            const labels = hasPipeline
                ? [...periods.map((p) => shortMonth(p.label)), 'Pipeline']
                : periods.map((p) => shortMonth(p.label));
            const fullLabels = hasPipeline
                ? [...periods.map((p) => p.label), 'Pipeline Open']
                : periods.map((p) => p.label);
            const actualValues = periods.map((p) => Number(p.realisasi || 0) / 1_000_000_000);
            const barData = hasPipeline ? [...actualValues, 0] : actualValues;
            const lineData = hasPipeline ? [...actualValues, null] : actualValues;
            const baaData = hasPipeline ? [...periods.map(() => 0), pipelineBaa / 1_000_000_000] : [];
            const soData = hasPipeline ? [...periods.map(() => 0), pipelineSo / 1_000_000_000] : [];

            const datasets = [
                {
                    type: 'bar',
                    label: 'As Is (Realisasi)',
                    data: barData,
                    backgroundColor: '#0099B8',
                    borderRadius: { topLeft: 6, topRight: 6 },
                    borderSkipped: false,
                    barPercentage: 0.48,
                    categoryPercentage: 0.72,
                    stack: 'sales',
                    order: 2,
                },
                {
                    type: 'line',
                    label: 'Tren Realisasi',
                    data: lineData,
                    borderColor: '#0B5D73',
                    borderWidth: 1.8,
                    borderDash: [3, 3],
                    pointBackgroundColor: '#0B5D73',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 1.5,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    tension: 0.25,
                    fill: false,
                    order: 1,
                },
            ];

            if (hasPipeline) {
                datasets.push(
                    {
                        type: 'bar',
                        label: 'BAA Open · Pipeline',
                        data: baaData,
                        backgroundColor: '#0EA5E9',
                        borderRadius: { topLeft: 6, topRight: 6 },
                        borderSkipped: false,
                        barPercentage: 0.48,
                        categoryPercentage: 0.72,
                        stack: 'sales',
                        order: 2,
                    },
                    {
                        type: 'bar',
                        label: 'SO Open · Pipeline',
                        data: soData,
                        backgroundColor: '#F59E0B',
                        borderRadius: { topLeft: 6, topRight: 6 },
                        borderSkipped: false,
                        barPercentage: 0.48,
                        categoryPercentage: 0.72,
                        stack: 'sales',
                        order: 2,
                    },
                );
            }

            const tooltipAfterBody = (items) => {
                const idx = items[0]?.dataIndex ?? 0;
                if (hasPipeline && idx === periods.length) {
                    return [
                        `BAA Open: ${baaActive ? formatSingkat(pipeline.baa_open) : 'Tidak aktif'}`,
                        `SO Open: ${soActive ? formatSingkat(pipeline.so_open) : 'Tidak aktif'}`,
                    ];
                }
                const period = periods[idx];
                if (!period) {
                    return [];
                }
                return [
                    `As Is (Realisasi): ${formatSingkat(period.realisasi)}`,
                    `Nominal penuh: ${formatRupiah(period.realisasi)}`,
                ];
            };

            if (!plnSalesChart) {
                plnSalesChart = new Chart(salesCanvas, {
                    type: 'bar',
                    data: { labels, datasets },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#083A4A',
                                titleColor: '#FFFFFF',
                                bodyColor: '#E2F3F7',
                                borderColor: '#13576B',
                                borderWidth: 1,
                                padding: 12,
                                cornerRadius: 10,
                                callbacks: {
                                    title: (items) => fullLabels[items[0]?.dataIndex ?? 0] ?? '',
                                    label: () => '',
                                    afterBody: tooltipAfterBody,
                                },
                            },
                        },
                        scales: {
                            x: {
                                stacked: true,
                                grid: { display: false },
                                border: { display: false },
                                ticks: { color: '#5B7A88', font: { size: 11, weight: '500' } },
                            },
                            y: {
                                stacked: true,
                                beginAtZero: true,
                                border: { display: false },
                                grid: { color: '#EBF4F7' },
                                ticks: {
                                    color: '#6B8896',
                                    font: { size: 11 },
                                    callback: (value) => `${value} M`,
                                },
                            },
                        },
                    },
                });
            } else {
                plnSalesChart.data.labels = labels;
                plnSalesChart.data.datasets = datasets;
                plnSalesChart.options.plugins.tooltip.callbacks.title = (items) => fullLabels[items[0]?.dataIndex ?? 0] ?? '';
                plnSalesChart.options.plugins.tooltip.callbacks.afterBody = tooltipAfterBody;
                plnSalesChart.update();
            }
        };

        const renderPlnTopSales = (data) => {
            if (!topSalesListEl) {
                return;
            }

            const selectedSales = salesSelect?.value ?? '';
            const rows = data?.top_sales ?? data?.topSales ?? [];
            const maxOpt = Math.max(0, ...rows.map((r) => Number(r.optimism) || 0));
            topSalesListEl.replaceChildren();

            const buildRow = (row, rank, isSelected, extraLabel = null) => {
                const li = document.createElement('li');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.plnTopSalesName = row.nama_sales;
                btn.setAttribute('aria-pressed', String(isSelected));
                btn.className = `group flex w-full items-center gap-3 rounded-xl p-2 text-left transition ${isSelected ? 'bg-[#E6F5F9] ring-1 ring-[#0093B2]' : 'hover:bg-[#F1F9FB]'}`;

                const rankBadge = document.createElement('span');
                const rankStyle = extraLabel
                    ? 'bg-slate-200 text-slate-700'
                    : rank <= 2
                        ? 'bg-[#0A586E] text-white'
                        : 'bg-[#E5F2F6] text-[#0A586E]';
                rankBadge.className = `grid size-6 shrink-0 place-items-center rounded-md text-[11px] font-bold ${rankStyle}`;
                rankBadge.textContent = String(rank);

                const initials = String(row.nama_sales ?? '').trim().split(/\s+/).slice(0, 2)
                    .map((part) => Array.from(part)[0] ?? '')
                    .join('')
                    .toLocaleUpperCase('id-ID') || '—';
                const avatar = document.createElement('span');
                avatar.className = 'grid size-8 shrink-0 place-items-center rounded-full bg-[#E3F4F8] text-[11px] font-bold text-[#0A586E]';
                avatar.setAttribute('aria-hidden', 'true');
                avatar.textContent = initials;

                const body = document.createElement('span');
                body.className = 'min-w-0 flex-1';

                const topLine = document.createElement('span');
                topLine.className = 'flex items-baseline justify-between gap-2';
                const nameSpan = document.createElement('span');
                nameSpan.className = 'truncate text-xs font-bold text-[#084C61]';
                nameSpan.textContent = extraLabel ?? row.nama_sales;
                const optSpan = document.createElement('span');
                optSpan.className = 'shrink-0 text-xs font-extrabold text-[#084C61] tabular-nums';
                optSpan.textContent = formatSingkat(row.optimism);
                optSpan.title = formatRupiah(row.optimism);
                topLine.append(nameSpan, optSpan);

                const subLine = document.createElement('span');
                subLine.className = 'mt-0.5 flex items-baseline justify-between gap-2';
                const segSpan = document.createElement('span');
                segSpan.className = 'text-[10px] text-[#7B99A7]';
                segSpan.textContent = 'Segmen PLN';
                const asIsSpan = document.createElement('span');
                asIsSpan.className = 'shrink-0 text-[10px] text-[#7B99A7] tabular-nums';
                asIsSpan.textContent = `As Is ${formatSingkat(row.as_is)}`;
                asIsSpan.title = formatRupiah(row.as_is);
                subLine.append(segSpan, asIsSpan);

                const track = document.createElement('span');
                track.className = 'mt-1.5 block h-1.5 overflow-hidden rounded-full bg-[#E4F1F5]';
                track.setAttribute('aria-hidden', 'true');
                const bar = document.createElement('span');
                bar.className = 'block h-full rounded-full bg-[#0099B8]';
                const pct = maxOpt > 0 ? Math.min(100, Math.max(0, (Number(row.optimism) / maxOpt) * 100)) : 0;
                bar.style.width = `${pct.toFixed(2)}%`;
                track.append(bar);

                body.append(topLine, subLine, track);
                btn.append(rankBadge, avatar, body);
                li.append(btn);
                return li;
            };

            if (rows.length === 0) {
                const empty = document.createElement('li');
                empty.className = 'rounded-xl bg-[#F4FAFC] px-4 py-8 text-center text-xs text-[#647F8C]';
                empty.textContent = 'Belum ada data sales PLN pada periode ini.';
                topSalesListEl.append(empty);
            } else {
                rows.forEach((row, index) => {
                    topSalesListEl.append(buildRow(row, index + 1, selectedSales === row.nama_sales));
                });
            }

            if (data?.selected_sales_rank) {
                const sr = data.selected_sales_rank;
                const sep = document.createElement('li');
                sep.className = 'border-t border-[#ECF5F8] pt-2';
                sep.append(buildRow(sr, sr.rank, true, `#${sr.rank} · ${sr.nama_sales}`));
                topSalesListEl.append(sep);
            }
        };

        const renderPlnSalesAll = (data) => {
            plnSalesData = data;
            renderPlnFormula(data);
            renderPlnSalesChart(data);
            renderPlnTopSales(data);
        };

        const fetchPlnSales = async () => {
            const apiUrl = salesSection.dataset.apiUrl;
            if (!apiUrl) {
                return;
            }
            const reqId = ++plnSalesRequestId;
            const url = new URL(apiUrl, window.location.origin);
            url.searchParams.set('tahun', salesSection.dataset.tahun || '');
            url.searchParams.set('segmen', 'PLN');
            url.searchParams.set('frekuensi', plnFreq);
            url.searchParams.set('scenario', plnScenario);
            if (salesSection.dataset.bulan) {
                url.searchParams.set('bulan', salesSection.dataset.bulan);
            }
            if (salesSection.dataset.minggu) {
                url.searchParams.set('minggu', salesSection.dataset.minggu);
            }
            if (salesSelect?.value) {
                url.searchParams.set('sales', salesSelect.value);
            }

            errorEl?.classList.add('hidden');
            loadingEl?.classList.remove('hidden');
            salesSection.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!response.ok) {
                    throw new Error('Data performa sales PLN gagal dimuat.');
                }
                const data = await response.json();
                if (reqId !== plnSalesRequestId) {
                    return;
                }
                window.plnSalesData = data;
                renderPlnSalesAll(data);
            } catch (err) {
                if (reqId === plnSalesRequestId && errorEl) {
                    errorEl.textContent = err.message;
                    errorEl.classList.remove('hidden');
                }
            } finally {
                if (reqId === plnSalesRequestId) {
                    loadingEl?.classList.add('hidden');
                    salesSection.setAttribute('aria-busy', 'false');
                }
            }
        };

        freqButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextFreq = btn.dataset.plnSalesFreq;
                if (!nextFreq || nextFreq === plnFreq) {
                    return;
                }
                plnFreq = nextFreq;
                freqButtons.forEach((b) => {
                    const active = b.dataset.plnSalesFreq === plnFreq;
                    b.classList.toggle('is-active', active);
                    b.setAttribute('aria-pressed', String(active));
                });
                fetchPlnSales();
            });
        });

        scenarioButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const nextScenario = btn.dataset.plnScenario;
                if (!nextScenario || nextScenario === plnScenario) {
                    return;
                }
                plnScenario = nextScenario;
                if (plnSalesData) {
                    renderPlnFormula(plnSalesData);
                    renderPlnSalesChart(plnSalesData);
                }
            });
        });

        salesSelect?.addEventListener('change', () => {
            fetchPlnSales();
        });

        topSalesListEl?.addEventListener('click', (event) => {
            const btn = event.target.closest('[data-pln-top-sales-name]');
            if (!btn || !salesSelect) {
                return;
            }
            const name = btn.dataset.plnTopSalesName;
            salesSelect.value = salesSelect.value === name ? '' : name;
            fetchPlnSales();
        });

        if (plnSalesData) {
            renderPlnSalesAll(plnSalesData);
        }
    }

    // 2. PLN Unit Chips, Rekapitulasi Table Search/Pagination, Tabs, and Detail Modal
    const unitChips = plnSegmentRoot.querySelectorAll('[data-pln-unit-chip]');
    const tabButtons = plnSegmentRoot.querySelectorAll('[data-pln-tab]');
    const tabPanels = plnSegmentRoot.querySelectorAll('[data-pln-tab-panel]');
    const unitRows = Array.from(plnSegmentRoot.querySelectorAll('[data-pln-unit-row]'));
    const unitSearch = document.getElementById('pln-unit-search');
    const unitPerPageSelect = document.getElementById('pln-unit-per-page');
    const unitNoMatch = document.getElementById('pln-unit-no-match');
    const paginationInfo = document.getElementById('pln-unit-pagination-info');
    const paginationControls = document.getElementById('pln-unit-pagination-controls');
    const clearChipBtn = document.getElementById('pln-unit-clear-chip');
    const activeUnitLabel = plnSegmentRoot.querySelector('[data-pln-active-unit-label]');

    let activeUnitChip = '';
    let unitPage = 1;

    const switchPlnTab = (targetTab) => {
        tabButtons.forEach((btn) => {
            const active = btn.dataset.plnTab === targetTab;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', String(active));
        });
        tabPanels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.plnTabPanel !== targetTab);
        });
    };

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => switchPlnTab(btn.dataset.plnTab));
    });

    const renderUnitTable = () => {
        if (unitRows.length === 0) {
            return;
        }
        const query = (unitSearch?.value ?? '').trim().toLowerCase();
        const perPageRaw = unitPerPageSelect?.value ?? '8';
        const perPage = perPageRaw === 'all' ? unitRows.length : Math.max(1, Number(perPageRaw) || 8);

        const matched = unitRows.filter((row) => {
            const name = (row.dataset.unitName || '').toLowerCase();
            if (activeUnitChip && name !== activeUnitChip.toLowerCase()) {
                return false;
            }
            if (query && !name.includes(query)) {
                return false;
            }
            return true;
        });

        const total = matched.length;
        const totalPages = Math.max(1, Math.ceil(total / perPage));
        if (unitPage > totalPages) {
            unitPage = totalPages;
        }
        const start = (unitPage - 1) * perPage;
        const end = start + perPage;

        unitRows.forEach((row) => row.classList.add('hidden'));
        matched.slice(start, end).forEach((row) => row.classList.remove('hidden'));
        unitNoMatch?.classList.toggle('hidden', total > 0);

        if (clearChipBtn && activeUnitLabel) {
            clearChipBtn.classList.toggle('hidden', !activeUnitChip);
            activeUnitLabel.textContent = activeUnitChip;
        }

        if (paginationInfo) {
            const from = total === 0 ? 0 : start + 1;
            const to = Math.min(end, total);
            paginationInfo.replaceChildren();
            paginationInfo.append('Menampilkan ');
            const strongRange = document.createElement('strong');
            strongRange.className = 'text-[#084C61]';
            strongRange.textContent = `${from}–${to}`;
            paginationInfo.append(strongRange, ' dari ');
            const strongTotal = document.createElement('strong');
            strongTotal.className = 'text-[#084C61]';
            strongTotal.textContent = String(total);
            paginationInfo.append(strongTotal, ' data');
        }

        if (paginationControls) {
            paginationControls.replaceChildren();
            const makeBtn = (label, targetPage, disabled, isActive = false) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = `pln-page-btn${isActive ? ' is-active' : ''}`;
                button.textContent = label;
                button.disabled = disabled;
                button.addEventListener('click', () => {
                    unitPage = targetPage;
                    renderUnitTable();
                });
                return button;
            };
            paginationControls.append(makeBtn('‹', unitPage - 1, unitPage <= 1));
            for (let p = 1; p <= totalPages; p += 1) {
                paginationControls.append(makeBtn(String(p), p, false, p === unitPage));
            }
            paginationControls.append(makeBtn('›', unitPage + 1, unitPage >= totalPages));
        }
    };

    const setActiveUnitChip = (unitName, scrollToTable = false) => {
        activeUnitChip = unitName;
        unitPage = 1;
        unitChips.forEach((chip) => {
            const active = (chip.dataset.plnUnitChip || '') === activeUnitChip;
            chip.classList.toggle('is-active', active);
            chip.setAttribute('aria-pressed', String(active));
        });
        if (activeUnitChip) {
            switchPlnTab('units');
        }
        renderUnitTable();
        if (scrollToTable && activeUnitChip) {
            document.getElementById('pln-recap-section')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    };

    unitChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            const val = chip.dataset.plnUnitChip || '';
            const nextVal = val && val === activeUnitChip ? '' : val;
            setActiveUnitChip(nextVal, Boolean(nextVal));
        });
    });

    clearChipBtn?.addEventListener('click', () => setActiveUnitChip('', false));
    unitSearch?.addEventListener('input', () => {
        unitPage = 1;
        renderUnitTable();
    });
    unitPerPageSelect?.addEventListener('change', () => {
        unitPage = 1;
        renderUnitTable();
    });
    renderUnitTable();

    // 3. Unit Detail Modal
    const modal = document.getElementById('pln-unit-modal');
    if (modal) {
        const titleEl = document.getElementById('pln-unit-modal-title');
        const shortEl = document.getElementById('pln-modal-amount-short');
        const fullEl = document.getElementById('pln-modal-amount-full');
        const custEl = document.getElementById('pln-modal-customers');
        const shareEl = document.getElementById('pln-modal-share');
        const trxEl = document.getElementById('pln-modal-transactions');

        const closeModal = () => {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        plnSegmentRoot.addEventListener('click', (event) => {
            const detailBtn = event.target.closest('[data-pln-unit-detail]');
            if (!detailBtn) {
                return;
            }
            const row = detailBtn.closest('[data-pln-unit-row]');
            if (!row) {
                return;
            }
            if (titleEl) titleEl.textContent = row.dataset.unitName || '—';
            if (shortEl) shortEl.textContent = row.dataset.unitAmountShort || '—';
            if (fullEl) fullEl.textContent = row.dataset.unitAmountFull || '—';
            if (custEl) custEl.textContent = Number(row.dataset.unitCustomers || 0).toLocaleString('id-ID');
            if (shareEl) shareEl.textContent = row.dataset.unitShare || '0,0%';
            if (trxEl) trxEl.textContent = `${Number(row.dataset.unitTransactions || 0).toLocaleString('id-ID')} transaksi`;

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });

        modal.querySelectorAll('[data-pln-modal-close]').forEach((el) => {
            el.addEventListener('click', closeModal);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    }
}

