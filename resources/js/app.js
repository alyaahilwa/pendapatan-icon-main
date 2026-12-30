import Chart from 'chart.js/auto';
import {
    COLORS,
    TOOLTIP_BASE,
    createMonthlyRevenueChart,
    formatPersen,
    formatRupiah,
    formatSingkat,
} from './charts';
import { initPublicPotentials } from './public-potentials';
import { escapeHtml, initDropdowns, openModal, toast } from './ui';

initDropdowns();

/* =========================================================================
   Flash Toast Notification dari Laravel Session
   ========================================================================= */
if (window.flashToast?.message) {
    toast(window.flashToast.message, window.flashToast.type || 'success');
}

/* =========================================================================
   Print / Export PDF Buttons
   ========================================================================= */
document.querySelectorAll('[data-print-report]').forEach((button) => {
    button.addEventListener('click', () => {
        toast('Menyiapkan laporan PDF — pilih "Simpan sebagai PDF" pada dialog cetak.', 'info');
        setTimeout(() => window.print(), 250);
    });
});

/* =========================================================================
   Responsive Sidebar Toggle (Admin) & Mobile Navbar Menu (Pimpinan/Pelihat)
   ========================================================================= */
const sidebar = document.getElementById('primary-sidebar');
const sidebarToggle = document.getElementById('sidebar-toggle');
const sidebarCloseButtons = document.querySelectorAll('[data-sidebar-close]');
const sidebarOverlay = document.getElementById('sidebar-overlay');
const viewerMobileMenu = document.getElementById('viewer-mobile-menu');

if (sidebar && sidebarToggle && sidebarOverlay) {
    const setSidebarOpen = (isOpen) => {
        sidebar.classList.toggle('-translate-x-full', !isOpen);
        sidebar.classList.toggle('translate-x-0', isOpen);
        sidebarOverlay.classList.toggle('hidden', !isOpen);
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
    };

    sidebarToggle.addEventListener('click', () => setSidebarOpen(true));
    sidebarCloseButtons.forEach((button) => button.addEventListener('click', () => setSidebarOpen(false)));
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
} else if (viewerMobileMenu && sidebarToggle) {
    const setMenuOpen = (isOpen) => {
        viewerMobileMenu.classList.toggle('hidden', !isOpen);
        sidebarToggle.setAttribute('aria-expanded', String(isOpen));
    };

    sidebarToggle.addEventListener('click', () => {
        const isOpen = sidebarToggle.getAttribute('aria-expanded') === 'true';
        setMenuOpen(!isOpen);
    });
    viewerMobileMenu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setMenuOpen(false));
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebarToggle.getAttribute('aria-expanded') === 'true') {
            setMenuOpen(false);
        }
    });
}

document.querySelectorAll('[data-scroll-to]').forEach((button) => {
    button.addEventListener('click', () => {
        const target = document.querySelector(button.dataset.scrollTo);
        target?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
});

/* =========================================================================
   Login Password Visibility Toggle
   ========================================================================= */
document.querySelectorAll('[data-toggle-pw]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.closest('div')?.querySelector('input');
        if (!input) {
            return;
        }
        const willShow = input.type === 'password';
        input.type = willShow ? 'text' : 'password';
        button.setAttribute('aria-label', willShow ? 'Sembunyikan password' : 'Tampilkan password');
        button.querySelector('[data-icon-eye]')?.classList.toggle('hidden', willShow);
        button.querySelector('[data-icon-eye-off]')?.classList.toggle('hidden', !willShow);
    });
});

/* =========================================================================
   Sales Table Search, Sort & Modal Detail Kinerja Sales (/sales)
   ========================================================================= */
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
        if (emptyState) {
            tableBody.append(emptyState);
            emptyState.hidden = visibleRows.length > 0;
            const emptyCell = emptyState.querySelector('td');
            if (emptyCell) {
                emptyCell.textContent = searchTerm
                    ? 'Tidak ada sales yang cocok dengan pencarian.'
                    : 'Belum ada data pada filter ini.';
            }
        }

        if (countLabel) {
            countLabel.textContent = `${visibleRows.length} dari ${salesRows.length} sales ditampilkan`;
        }

        sortButtons.forEach((button) => {
            const isActive = button.dataset.salesSort === sortKey;
            button.closest('th')?.setAttribute(
                'aria-sort',
                isActive ? (sortDirection === 'asc' ? 'ascending' : 'descending') : 'none',
            );
            const indicator = button.querySelector('[data-sort-indicator]');
            if (indicator) {
                indicator.textContent = isActive ? (sortDirection === 'asc' ? '↑' : '↓') : '↕';
            }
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

    salesTable.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element ? event.target.closest('[data-sales-detail]') : null;
        if (!trigger) {
            return;
        }
        let row;
        try {
            row = JSON.parse(trigger.dataset.salesDetail || '{}');
        } catch {
            return;
        }

        const optTotal = Number(row.optimism) || 0;
        const share = (val) => (optTotal > 0 ? Math.min(100, Math.max(0, (Number(val) / optTotal) * 100)) : 0);
        const initials = String(row.nama_sales || '')
            .trim()
            .split(/\s+/)
            .slice(0, 2)
            .map((p) => (p[0] || '').toUpperCase())
            .join('') || 'S';

        const parts = [
            { label: 'As Is (Realisasi)', value: row.realisasi, cls: 'bg-brand' },
            { label: 'BAA Open', value: row.baa_open, cls: 'bg-[#4DBFD0]' },
            { label: 'SO Open', value: row.so_open, cls: 'bg-[#A6E0E9]' },
        ];

        const box = (label, value, formula, strong = false) => `
            <div class="rounded-xl border ${strong ? 'border-brand-700 bg-brand-700 text-white' : 'border-line bg-ice/50'} p-4">
                <p class="text-[11px] font-semibold uppercase tracking-wider ${strong ? 'text-white/80' : 'text-muted'}">${label}</p>
                <p class="num mt-1 text-base font-bold">${formatRupiah(value)}</p>
                <p class="mt-0.5 text-[11px] ${strong ? 'text-white/80' : 'text-muted'}">${formula}</p>
            </div>`;

        openModal({
            title: 'Detail Kinerja Sales',
            subtitle: `Peringkat #${row.peringkat ?? '—'} · Kontribusi ${formatPersen(row.kontribusi ?? 0)}`,
            size: 'lg',
            body: `
                <div class="flex flex-wrap items-center gap-4">
                    <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-soft text-lg font-bold text-brand-700">${escapeHtml(initials)}</span>
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-lg font-bold text-ink">${escapeHtml(row.nama_sales)}</p>
                        <p class="mt-1 text-xs text-muted">Recurring terpisah: <b class="num text-ink">${formatRupiah(row.recurring)}</b></p>
                    </div>
                </div>
                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    ${box('As Is', row.as_is, 'Realisasi tercatat')}
                    ${box('Most Likely', row.most_likely, 'As Is + BAA Open')}
                    ${box('Optimism', row.optimism, 'Most Likely + SO Open', true)}
                </div>
                <div class="mt-6">
                    <p class="text-xs font-semibold text-ink">Komposisi Nilai Optimism</p>
                    <div class="mt-2 flex h-3 overflow-hidden rounded-full bg-ice">
                        ${parts.map((p) => `<div class="${p.cls}" style="width:${share(p.value)}%"></div>`).join('')}
                    </div>
                    <ul class="mt-3 grid gap-2 sm:grid-cols-3">
                        ${parts.map((p) => `
                            <li class="flex items-center justify-between gap-2 rounded-lg border border-line px-3 py-2 text-xs">
                                <span class="flex items-center gap-2 text-muted"><span class="size-2.5 rounded-sm ${p.cls}"></span>${p.label}</span>
                                <span class="num font-semibold text-ink">${formatPersen(share(p.value))}</span>
                            </li>`).join('')}
                    </ul>
                </div>`,
            footer: '<button type="button" class="btn btn-primary" data-modal-close>Tutup</button>',
        });
    });

    updateSalesTable();
}

/* =========================================================================
   Classic Filtered Dashboard Charts (dashboard/index.blade.php)
   ========================================================================= */
const classicCharts = {};
if (window.dashboardCharts) {
    const tsCanvas = document.getElementById('timeSeriesChart');
    if (tsCanvas && window.dashboardCharts.series) {
        classicCharts.timeSeries = new Chart(tsCanvas, {
            type: 'line',
            data: {
                labels: window.dashboardCharts.series.labels,
                datasets: window.dashboardCharts.series.datasets.map((dataset) => ({
                    ...dataset,
                    borderColor: COLORS.brand,
                    backgroundColor: COLORS.brand,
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
                        ...TOOLTIP_BASE,
                        callbacks: {
                            label: (context) => ` ${context.dataset.label}: ${formatSingkat(Number(context.raw) * 1_000_000_000)}`,
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: { beginAtZero: true, grid: { color: COLORS.grid }, border: { display: false }, ticks: { callback: (v) => `${v} M` } },
                },
            },
        });
    }

    const salesCanvas = document.getElementById('salesChart');
    if (salesCanvas && window.dashboardCharts.sales) {
        classicCharts.sales = new Chart(salesCanvas, {
            type: 'bar',
            data: {
                labels: window.dashboardCharts.sales.labels,
                datasets: [{
                    label: 'Prognosis (Rp Miliar)',
                    data: window.dashboardCharts.sales.data,
                    backgroundColor: COLORS.brand,
                    borderRadius: 6,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        ...TOOLTIP_BASE,
                        callbacks: {
                            label: (context) => ` ${formatSingkat(Number(context.raw) * 1_000_000_000)}`,
                        },
                    },
                },
                scales: {
                    x: { grid: { color: COLORS.grid }, border: { display: false }, ticks: { callback: (v) => `${v} M` } },
                    y: { grid: { display: false }, border: { display: false } },
                },
            },
        });
    }
}

/* =========================================================================
   Sales Scenario Chart (/sales & /performa-sales)
   ========================================================================= */
const salesScenarioCanvas = document.getElementById('salesScenarioChart');
if (salesScenarioCanvas && window.salesScenarioChart) {
    new Chart(salesScenarioCanvas, {
        type: 'bar',
        data: {
            labels: window.salesScenarioChart.labels,
            datasets: window.salesScenarioChart.datasets.map((dataset, index) => ({
                ...dataset,
                backgroundColor: [COLORS.brand, COLORS.baa, COLORS.navy][index] || COLORS.brand,
                borderRadius: 5,
            })),
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
                tooltip: {
                    ...TOOLTIP_BASE,
                    callbacks: {
                        label: (context) => ` ${context.dataset.label}: ${formatSingkat(Number(context.raw) * 1_000_000_000)}`,
                    },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: COLORS.grid },
                    border: { display: false },
                    ticks: { callback: (v) => `${v} M` },
                },
                y: { grid: { display: false }, border: { display: false } },
            },
        },
    });
}

/* =========================================================================
   Executive Monthly Revenue Chart + 2 Segment Mini Charts
   ========================================================================= */
let executiveMonthlyController = null;
const executiveChartCanvas = document.getElementById('revenueMonthlyChart');
if (executiveChartCanvas && window.executiveMonthlyData) {
    executiveMonthlyController = createMonthlyRevenueChart(executiveChartCanvas, window.executiveMonthlyData);

    document.querySelectorAll('[data-revenue-mode]').forEach((button) => {
        button.addEventListener('click', () => {
            executiveMonthlyController.setMode(button.dataset.revenueMode);
            document.querySelectorAll('[data-revenue-mode]').forEach((modeBtn) => {
                modeBtn.classList.toggle('is-active', modeBtn === button);
            });
        });
    });
}

const segmentMiniCharts = {};
if (window.revenueSummary?.segment_monthly_summaries) {
    ['PUBLIK', 'PLN'].forEach((segmentKey) => {
        const canvas = document.getElementById(`brk-${segmentKey.toLowerCase()}`);
        const series = window.revenueSummary.segment_monthly_summaries[segmentKey];
        if (canvas && series) {
            segmentMiniCharts[segmentKey] = createMonthlyRevenueChart(canvas, series, {
                barColor: segmentKey === 'PUBLIK' ? COLORS.navy : COLORS.brand,
            });
        }
    });
}

document.querySelectorAll('[data-seg-tab]').forEach((button) => {
    button.addEventListener('click', () => {
        const segKey = button.dataset.segTab;
        const target = button.dataset.segTarget;
        document.querySelectorAll(`[data-seg-tab="${segKey}"]`).forEach((tab) => {
            const active = tab.dataset.segTarget === target;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
        });
        const capaianPanel = document.querySelector(`[data-seg-panel="${segKey}-capaian"]`);
        const trenPanel = document.querySelector(`[data-seg-panel="${segKey}-tren"]`);
        capaianPanel?.classList.toggle('hidden', target !== 'capaian');
        trenPanel?.classList.toggle('hidden', target !== 'tren');
        trenPanel?.classList.toggle('flex', target === 'tren');

        if (target === 'tren') {
            requestAnimationFrame(() => segmentMiniCharts[segKey]?.chart?.resize());
        }
    });
});

/* =========================================================================
   Segment Page Monthly Chart & CO Breakdown Charts
   ========================================================================= */
const segmentChartCanvas = document.getElementById('segmentMonthlyChart');
if (segmentChartCanvas && window.segmentMonthlyData) {
    createMonthlyRevenueChart(segmentChartCanvas, window.segmentMonthlyData, {
        barColor: window.segmentMonthlyLabel === 'PUBLIK' ? COLORS.navy : COLORS.brand,
    });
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
                    label: 'Estimasi CO',
                    data: segItems.map((i) => i.amount / 1_000_000_000),
                    backgroundColor: COLORS.brand,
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
                        ...TOOLTIP_BASE,
                        callbacks: {
                            label: (ctx) => ` ${formatSingkat(Number(ctx.raw) * 1_000_000_000)} (${segItems[ctx.dataIndex].share}%)`,
                        },
                    },
                },
                scales: {
                    x: { beginAtZero: true, grid: { color: COLORS.grid }, border: { display: false }, ticks: { callback: (v) => `${v} M` } },
                    y: { grid: { display: false }, border: { display: false }, ticks: { color: COLORS.navy, font: { size: 11 } } },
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
                    backgroundColor: [COLORS.navy, COLORS.brand, COLORS.baa, '#D97706'],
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
                        ...TOOLTIP_BASE,
                        callbacks: {
                            label: (ctx) => ` ${ctx.label}: ${formatSingkat(ctx.raw)} (${svcItems[ctx.dataIndex].share}%)`,
                        },
                    },
                },
            },
        });
    }
}

/* =========================================================================
   Public Segment 5-Tab Explorer & AJAX Potentials
   ========================================================================= */
document.querySelectorAll('[data-pub-tab]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const target = btn.dataset.pubTab;
        document.querySelectorAll('[data-pub-tab]').forEach((other) => {
            const active = other.dataset.pubTab === target;
            other.classList.toggle('is-active', active);
            other.setAttribute('aria-selected', String(active));
        });
        document.querySelectorAll('[data-pub-tab-panel]').forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.pubTabPanel !== target);
        });
    });
});
initPublicPotentials();

/* =========================================================================
   Executive & Segment Sales Performance Module (AJAX /api/sales-performance)
   ========================================================================= */
const executiveSalesSection = document.getElementById('executive-sales');
const executiveTrendCanvas = document.getElementById('executiveTrendChart');
let executiveTrendChart = null;
let selectedExecutiveScenario = 'as_is';
let executiveSalesRequest = 0;
let executiveSalesData = null;

function isComponentActive(component) {
    return component === 'realisasi'
        || (component === 'baa_open' && selectedExecutiveScenario !== 'as_is')
        || (component === 'so_open' && selectedExecutiveScenario === 'optimism');
}

function shareOfScenario(amount, total, active) {
    if (!active) {
        return null;
    }
    const totalValue = Number(total);
    if (!Number.isFinite(totalValue) || totalValue <= 0) {
        return null;
    }
    return (Number(amount) / totalValue) * 100;
}

function updateExecutiveCompositionBar(data) {
    const compositionBar = document.querySelector('[data-sales-composition-bar]');
    if (!compositionBar) {
        return;
    }

    const total = data.composition_totals?.[`total_${selectedExecutiveScenario}`];
    const amounts = data.composition_totals ?? {};
    const componentLabels = {
        realisasi: 'Realisasi',
        baa_open: 'BAA Open',
        so_open: 'SO Open',
    };

    const description = Object.entries(componentLabels).map(([component, label]) => {
        const active = isComponentActive(component);
        const share = shareOfScenario(amounts[component], total, active);
        const width = active && share !== null ? share : 0;
        const barPart = compositionBar.querySelector(`[data-sales-composition-bar-part="${component}"]`);
        if (barPart) {
            barPart.style.width = `${width}%`;
        }
        return `${label}: ${formatRupiah(amounts[component])} (${share !== null ? formatPersen(share) : 'tidak dihitung'})`;
    }).join(' · ');

    compositionBar.setAttribute('aria-label', `Proporsi komponen: ${description}`);
    compositionBar.setAttribute('title', description);
}

function updateExecutiveScenarioControls(data) {
    document.querySelectorAll('[data-sales-scenario]').forEach((button) => {
        const selected = button.dataset.salesScenario === selectedExecutiveScenario;
        button.setAttribute('aria-pressed', String(selected));
        button.setAttribute('aria-selected', String(selected));
        button.classList.toggle('bg-white', selected);
        button.classList.toggle('text-brand-700', selected);
        button.classList.toggle('shadow-sm', selected);
        button.classList.toggle('ring-1', selected);
        button.classList.toggle('ring-soft', selected);
        button.classList.toggle('text-muted', !selected);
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
        chip.classList.toggle('line-through', !active);
        const amountEl = chip.querySelector(`[data-sales-chip-amount="${component}"]`);
        const shareEl = chip.querySelector(`[data-sales-chip-share="${component}"]`);
        if (amountEl) amountEl.textContent = formatSingkat(compositionTotals[component]);
        if (shareEl) shareEl.textContent = share === null ? 'N/A' : formatPersen(share);
    });

    const totalEl = document.querySelector('[data-sales-scenario-active-total]');
    const labelEl = document.querySelector('[data-sales-scenario-active-label]');
    const labels = { as_is: 'As Is', most_likely: 'Most Likely', optimism: 'Optimism' };
    if (totalEl) totalEl.textContent = formatSingkat(total);
    if (labelEl) labelEl.textContent = labels[selectedExecutiveScenario] || 'As Is';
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
    const subtitle = document.querySelector('[data-sales-trend-subtitle]');

    if (title) {
        title.textContent = `Tren Realisasi ${trend.period === 'mingguan' ? 'Mingguan' : 'Bulanan'}`;
    }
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
            up: 'text-emerald-700',
            down: 'text-rose-700',
            flat: 'text-muted',
            na: 'text-muted',
        };
        lastElement.classList.remove('text-emerald-700', 'text-rose-700', 'text-muted');

        if (!change || change.direction === 'na') {
            lastElement.textContent = 'N/A';
            lastElement.classList.add(directionStyles.na);
        } else if (change.delta_pct === null) {
            const arrow = change.direction === 'up' ? '▲' : change.direction === 'down' ? '▼' : '—';
            lastElement.textContent = `${arrow} Baru · N/A`;
            lastElement.classList.add(directionStyles[change.direction]);
        } else {
            const arrow = change.direction === 'up' ? '▲' : change.direction === 'down' ? '▼' : '—';
            const amount = formatSingkat(String(change.delta_nominal).replace(/^-/, ''));
            const sign = change.direction === 'up' ? '+' : change.direction === 'down' ? '-' : '';
            lastElement.textContent = `${arrow} ${sign}${amount} (${sign}${formatPersen(Math.abs(change.delta_pct))})`;
            lastElement.classList.add(directionStyles[change.direction]);
        }
    }

    if (!executiveTrendCanvas || !hasChartData) {
        return;
    }

    const actuals = periods.map((period) => Number(period.realisasi) / 1_000_000_000);
    const pointColors = periods.map((period) => ({
        up: COLORS.up,
        down: COLORS.down,
        flat: COLORS.flat,
        na: COLORS.flat,
    })[period.direction] ?? COLORS.flat);

    const chartData = {
        labels,
        datasets: [
            {
                type: 'bar',
                label: 'As Is (Realisasi)',
                data: [...actuals, 0],
                backgroundColor: COLORS.brand,
                borderRadius: 5,
                maxBarThickness: 38,
                stack: 'actual',
                order: 2,
            },
            {
                type: 'line',
                label: 'Tren Realisasi',
                data: [...actuals, null],
                borderColor: COLORS.navy,
                pointBackgroundColor: [...pointColors, COLORS.navy],
                pointBorderColor: [...pointColors, COLORS.navy],
                pointRadius: 3,
                pointHoverRadius: 5,
                tension: 0.25,
                spanGaps: false,
                segment: {
                    borderColor: (context) => ({
                        up: COLORS.up,
                        down: COLORS.down,
                        flat: COLORS.flat,
                        na: COLORS.flat,
                    })[periods[context.p1DataIndex]?.direction] ?? COLORS.flat,
                },
                order: 1,
            },
            {
                type: 'bar',
                label: 'BAA Open · Pipeline',
                data: [...periods.map(() => 0), pipelineBaa / 1_000_000_000],
                backgroundColor: COLORS.baa,
                borderRadius: 5,
                maxBarThickness: 38,
                stack: 'pipeline',
                order: 3,
            },
            {
                type: 'bar',
                label: 'SO Open · Pipeline',
                data: [...periods.map(() => 0), pipelineSo / 1_000_000_000],
                backgroundColor: COLORS.so,
                borderRadius: 5,
                maxBarThickness: 38,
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
            const ctx = chart.ctx;
            ctx.save();
            ctx.setLineDash([4, 4]);
            ctx.strokeStyle = '#94B8C4';
            ctx.beginPath();
            ctx.moveTo((previousX + pipelineX) / 2, chart.chartArea.top);
            ctx.lineTo((previousX + pipelineX) / 2, chart.chartArea.bottom);
            ctx.stroke();
            ctx.restore();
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
                period.direction === 'na' ? 'Perubahan: N/A' : `Perubahan: Baru · ${formatRupiah(period.delta_nominal)}`,
            ];
        }
        const arrow = period.direction === 'up' ? '▲' : period.direction === 'down' ? '▼' : '—';
        const sign = period.direction === 'up' ? '+' : period.direction === 'down' ? '-' : '';
        const amount = formatRupiah(period.delta_nominal).replace(/^Rp -?/, 'Rp ');
        return [
            `Realisasi: ${formatRupiah(period.realisasi)}`,
            `Perubahan: ${arrow} ${sign}${amount} (${sign}${formatPersen(Math.abs(period.delta_pct))})`,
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
                    legend: { display: false },
                    tooltip: {
                        ...TOOLTIP_BASE,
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
                        border: { display: false },
                        ticks: {
                            autoSkip: false,
                            font: { size: 10 },
                            callback(value) {
                                const label = this.getLabelForValue(value);
                                return label === 'Pipeline Open' ? ['Pipeline', 'Open'] : label.slice(0, 3);
                            },
                        },
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        grid: { color: COLORS.grid },
                        border: { display: false },
                        ticks: { callback: (v) => `${v} M` },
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

    const resetBtn = document.querySelector('[data-sp-sales-reset]');
    if (resetBtn) {
        resetBtn.classList.toggle('hidden', !selectedSales);
    }

    Object.entries(data.totals || {}).forEach(([key, value]) => {
        const element = document.querySelector(`[data-sales-scenario-value="${key}"]`);
        if (element) {
            element.textContent = formatSingkat(value);
            element.title = formatRupiah(value);
        }
    });

    const topSalesList = document.querySelector('[data-executive-top-sales]');
    if (topSalesList) {
        topSalesList.replaceChildren();
        const topSales = data.top_sales ?? data.topSales ?? [];
        const optimismMax = Math.max(0, ...topSales.map((row) => Number(row.optimism) || 0));
        const rankColors = [
            'bg-amber-400 text-brand-900',
            'bg-brand-700 text-white',
            'bg-brand text-white',
            'bg-ice text-brand-700 ring-1 ring-soft',
            'bg-ice text-brand-700 ring-1 ring-soft',
        ];
        const rankBorders = [
            'border-l-amber-400',
            'border-l-brand-700',
            'border-l-brand',
            'border-l-soft',
            'border-l-soft',
        ];

        const salesIndexUrl = topSalesList.dataset.salesIndexUrl || '/sales';
        const activeYear = document.getElementById('revenue-year-picker')?.value
            ?? executiveSalesSection?.dataset.year
            ?? '';

        const createSalesRow = (row, rank, selected, positionLabel = null) => {
            const item = document.createElement('li');

            const optVal = Number(row.optimism) || 0;
            const asIsVal = Number(row.as_is) || 0;
            const optWidth = optimismMax > 0 ? Math.min(100, Math.max(0, (optVal / optimismMax) * 100)) : 0;
            const asIsWidth = optimismMax > 0 ? Math.min(optWidth, Math.max(0, (asIsVal / optimismMax) * 100)) : 0;
            const ratioAsIs = optVal > 0 ? (asIsVal / optVal) * 100 : 0;

            const rowWrap = document.createElement('div');
            const borderCls = positionLabel ? 'border-l-brand-700' : (rankBorders[rank - 1] || 'border-l-soft');
            rowWrap.className = `flex items-center gap-1 rounded-xl border border-line border-l-4 ${borderCls} bg-white p-1.5 transition hover:border-brand/50 hover:bg-ice/40 ${
                selected ? 'bg-ice ring-1 ring-brand/40' : ''
            }`;

            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.executiveTopSalesName = row.nama_sales;
            button.setAttribute('aria-pressed', String(selected));
            button.className = 'flex min-w-0 flex-1 items-center gap-2.5 rounded-lg p-1.5 text-left';

            const rankBadge = document.createElement('span');
            rankBadge.className = `grid size-7 shrink-0 place-items-center rounded-full text-xs font-extrabold ${
                positionLabel ? 'bg-brand-700 text-white' : (rankColors[rank - 1] || 'bg-ice text-muted')
            }`;
            rankBadge.textContent = String(rank);

            const initials = row.nama_sales.trim().split(/\s+/).slice(0, 2)
                .map((part) => (part[0] || '').toUpperCase())
                .join('');
            const avatar = document.createElement('span');
            avatar.className = 'grid size-8 shrink-0 place-items-center rounded-full bg-soft text-[11px] font-bold text-brand-700';
            avatar.setAttribute('aria-hidden', 'true');
            avatar.textContent = initials;

            const details = document.createElement('span');
            details.className = 'min-w-0 flex-1';
            const titleRow = document.createElement('span');
            titleRow.className = 'flex flex-wrap items-center gap-1.5';
            const name = document.createElement('span');
            name.className = 'truncate text-xs font-bold text-ink sm:text-sm';
            name.textContent = positionLabel ?? row.nama_sales;
            const ratioPill = document.createElement('span');
            ratioPill.className = 'rounded bg-ice px-1.5 py-0.5 text-[10px] font-bold text-brand-700 num';
            ratioPill.textContent = `${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(ratioAsIs)}% As Is`;
            titleRow.append(name, ratioPill);

            const track = document.createElement('span');
            track.className = 'relative mt-1.5 block h-2 overflow-hidden rounded-full bg-ice';
            const fillOpt = document.createElement('span');
            fillOpt.className = 'absolute inset-y-0 left-0 rounded-full bg-brand';
            fillOpt.style.width = `${optWidth.toFixed(2)}%`;
            const fillAsIs = document.createElement('span');
            fillAsIs.className = 'absolute inset-y-0 left-0 rounded-full bg-brand-700';
            fillAsIs.style.width = `${asIsWidth.toFixed(2)}%`;
            track.append(fillOpt, fillAsIs);
            details.append(titleRow, track);

            const amounts = document.createElement('span');
            amounts.className = 'shrink-0 text-right num';
            const opt = document.createElement('span');
            opt.className = 'block text-xs font-extrabold text-ink sm:text-sm';
            opt.textContent = formatSingkat(row.optimism);
            opt.title = formatRupiah(row.optimism);
            const asIs = document.createElement('span');
            asIs.className = 'block text-[10px] text-muted';
            asIs.textContent = `As Is ${formatSingkat(row.as_is)}`;
            amounts.append(opt, asIs);

            button.append(rankBadge, avatar, details, amounts);

            const detailLink = document.createElement('a');
            const detailUrl = new URL(salesIndexUrl, window.location.origin);
            if (activeYear) detailUrl.searchParams.set('tahun', activeYear);
            detailUrl.searchParams.set('sales', row.nama_sales);
            detailLink.href = detailUrl.toString();
            detailLink.title = `Buka laporan detail ${row.nama_sales}`;
            detailLink.setAttribute('aria-label', `Buka laporan detail ${row.nama_sales}`);
            detailLink.className = 'grid size-8 shrink-0 place-items-center rounded-lg text-muted transition hover:bg-ice hover:text-brand-700';
            detailLink.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M7 7h10v10"/><path d="M7 17 17 7"/></svg>';

            rowWrap.append(button, detailLink);
            item.append(rowWrap);
            return item;
        };

        if (topSales.length === 0) {
            const empty = document.createElement('li');
            empty.className = 'py-8 text-center text-sm text-muted';
            empty.textContent = 'Belum ada data sales pada periode ini.';
            topSalesList.append(empty);
        } else {
            topSales.forEach((row, index) => {
                topSalesList.append(createSalesRow(row, index + 1, selectedSales === row.nama_sales));
            });
        }

        if (data.selected_sales_rank) {
            const pos = createSalesRow(
                data.selected_sales_rank,
                data.selected_sales_rank.rank,
                true,
                `Posisi #${data.selected_sales_rank.rank} · ${data.selected_sales_rank.nama_sales}`,
            );
            pos.classList.add('border-t', 'border-line', 'pt-3');
            topSalesList.append(pos);
        }
    }

    updateExecutiveCompositionBar(data);
    updateExecutiveScenarioControls(data);
    updateExecutiveTrend(data);
}

async function refreshExecutiveSales(year = null) {
    if (!executiveSalesSection) {
        return;
    }

    const requestNumber = ++executiveSalesRequest;
    const url = new URL(executiveSalesSection.dataset.apiUrl, window.location.origin);
    const activeYear = year
        ?? document.getElementById('revenue-year-picker')?.value
        ?? executiveSalesSection.dataset.year
        ?? '';
    if (activeYear) {
        url.searchParams.set('tahun', activeYear);
    }
    url.searchParams.set('scenario', selectedExecutiveScenario);

    const activeViewBtn = executiveSalesSection.querySelector('[data-sales-period].is-active');
    if (activeViewBtn?.dataset.salesPeriod) {
        url.searchParams.set('frekuensi', activeViewBtn.dataset.salesPeriod);
    }

    const activeSegBtn = executiveSalesSection.querySelector('[data-sales-segment].is-active');
    if (activeSegBtn?.dataset.salesSegment) {
        url.searchParams.set('segmen', activeSegBtn.dataset.salesSegment);
    } else if (executiveSalesSection.dataset.fixedSegment) {
        url.searchParams.set('segmen', executiveSalesSection.dataset.fixedSegment);
    }

    document.querySelectorAll('[data-executive-sales-filter]').forEach((filter) => {
        if (filter.value) {
            url.searchParams.set(filter.dataset.executiveSalesFilter, filter.value);
        }
    });

    const errorEl = executiveSalesSection.querySelector('[data-sales-error]');
    const loadingEl = executiveSalesSection.querySelector('[data-sales-loading]');
    errorEl?.classList.add('hidden');
    loadingEl?.classList.remove('hidden');
    executiveSalesSection.setAttribute('aria-busy', 'true');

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
        if (requestNumber === executiveSalesRequest && errorEl) {
            errorEl.textContent = exception.message;
            errorEl.classList.remove('hidden');
        }
    } finally {
        if (requestNumber === executiveSalesRequest) {
            loadingEl?.classList.add('hidden');
            executiveSalesSection.setAttribute('aria-busy', 'false');
        }
    }
}

if (executiveSalesSection && window.executiveSalesData) {
    updateExecutiveSales(window.executiveSalesData);

    executiveSalesSection.querySelectorAll('[data-sales-scenario]').forEach((button) => {
        button.addEventListener('click', () => {
            selectedExecutiveScenario = button.dataset.salesScenario;
            if (executiveSalesData) {
                updateExecutiveCompositionBar(executiveSalesData);
                updateExecutiveScenarioControls(executiveSalesData);
                updateExecutiveTrend(executiveSalesData);
            }
            refreshExecutiveSales();
        });
    });

    executiveSalesSection.querySelectorAll('[data-sales-period]').forEach((button) => {
        button.addEventListener('click', () => {
            executiveSalesSection.querySelectorAll('[data-sales-period]').forEach((b) => {
                b.classList.toggle('is-active', b === button);
                b.setAttribute('aria-pressed', String(b === button));
            });
            refreshExecutiveSales();
        });
    });

    executiveSalesSection.querySelectorAll('[data-sales-segment]').forEach((button) => {
        button.addEventListener('click', () => {
            executiveSalesSection.querySelectorAll('[data-sales-segment]').forEach((b) => {
                b.classList.toggle('is-active', b === button);
                b.setAttribute('aria-pressed', String(b === button));
            });
            refreshExecutiveSales();
        });
    });

    executiveSalesSection.querySelectorAll('[data-executive-sales-filter]').forEach((filter) => {
        filter.addEventListener('change', () => refreshExecutiveSales());
    });

    executiveSalesSection.querySelector('[data-sp-sales-reset]')?.addEventListener('click', () => {
        const salesSelect = executiveSalesSection.querySelector('[data-executive-sales-filter="sales"]');
        if (salesSelect) {
            salesSelect.value = '';
            refreshExecutiveSales();
        }
    });

    document.querySelector('[data-executive-top-sales]')?.addEventListener('click', (event) => {
        const target = event.target instanceof Element
            ? event.target.closest('[data-executive-top-sales-name]')
            : null;
        const salesFilter = executiveSalesSection.querySelector('[data-executive-sales-filter="sales"]');
        if (!target || !salesFilter) {
            return;
        }
        salesFilter.value = salesFilter.value === target.dataset.executiveTopSalesName
            ? ''
            : target.dataset.executiveTopSalesName;
        refreshExecutiveSales();
    });
}

/* =========================================================================
   Executive Dashboard Year Switching (/api/v1/revenue-summary)
   ========================================================================= */
const revenueDashboard = document.getElementById('revenue-dashboard');

function updateRevenueSummary(summary) {
    document.querySelectorAll('[data-summary-year]').forEach((el) => {
        el.textContent = String(summary.year);
    });

    const cardValues = summary.summary_cards || {};
    Object.entries(cardValues).forEach(([key, value]) => {
        const el = document.querySelector(`[data-kpi="${key}"]`);
        if (el) {
            el.textContent = value === null ? 'Rp —' : formatSingkat(value);
            el.title = value === null ? 'Belum ada sumber data' : formatRupiah(value);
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
        const el = document.querySelector(`[data-kpi-label="${key}"]`);
        if (el) el.textContent = label;
    });

    const targetDesc = document.querySelector('[data-kpi-description="target_gabungan"]');
    if (targetDesc) {
        targetDesc.textContent = `Publik ${formatSingkat(cardValues.target_publik)} + PLN ${formatSingkat(cardValues.target_pln)}`;
        targetDesc.title = `Publik ${formatRupiah(cardValues.target_publik)} + PLN ${formatRupiah(cardValues.target_pln)}`;
    }

    // Update Segment Breakdown Cards (Metrics + Gauge + Progress Bars)
    (summary.segments || []).forEach((segment) => {
        const card = document.querySelector(`[data-segment-card="${segment.segmen}"]`);
        if (card) {
            card.querySelectorAll('[data-segment-metric]').forEach((el) => {
                const key = el.dataset.segmentMetric;
                const val = segment[key];
                el.textContent = key.startsWith('persen_') ? formatPersen(val) : formatSingkat(val);
                if (!key.startsWith('persen_')) {
                    el.title = formatRupiah(val);
                }
            });

            const progEl = card.querySelector('[data-segment-prognosis]');
            if (progEl) {
                progEl.textContent = formatSingkat(segment.prognosis);
                progEl.title = formatRupiah(segment.prognosis);
            }
            const gapEl = card.querySelector('[data-segment-gap]');
            if (gapEl) {
                gapEl.textContent = Number(segment.gap_target) > 0
                    ? `Kurang ${formatSingkat(segment.gap_target)} menuju Target RKAP`
                    : 'Target RKAP tercapai';
            }
            const targetLabel = card.querySelector('[data-segment-target-label]');
            if (targetLabel) {
                targetLabel.textContent = formatRupiah(segment.target_rkap);
            }
            const gaugeVal = card.querySelector('[data-gauge-value]');
            const gaugeArc = card.querySelector('[data-gauge-arc]');
            const pctVal = Math.min(100, Math.max(0, Number(segment.persen_pencapaian) || 0));
            if (gaugeVal) gaugeVal.textContent = formatPersen(segment.persen_pencapaian);
            if (gaugeArc) gaugeArc.style.strokeDasharray = `${(pctVal * 3.08).toFixed(2)} 308`;

            const targetNum = Number(segment.target_rkap) || 0;
            const progBar = card.querySelector('[data-prognosis-bar]');
            const asIsBar = card.querySelector('[data-asis-bar]');
            if (progBar) {
                const w = targetNum > 0 ? Math.min(100, Math.max(0, (Number(segment.prognosis) / targetNum) * 100)) : 0;
                progBar.style.width = `${w.toFixed(2)}%`;
            }
            if (asIsBar) {
                const w = targetNum > 0 ? Math.min(100, Math.max(0, (Number(segment.as_is) / targetNum) * 100)) : 0;
                asIsBar.style.width = `${w.toFixed(2)}%`;
            }
        }

        const row = document.querySelector(`[data-summary-row="${segment.segmen}"]`);
        if (row) {
            row.querySelectorAll('[data-summary-value]').forEach((el) => {
                const key = el.dataset.summaryValue;
                const val = segment[key];
                el.textContent = key.startsWith('persen_') ? formatPersen(val) : formatSingkat(val);
                if (!key.startsWith('persen_')) {
                    el.title = formatRupiah(val);
                }
            });
        }
    });

    const totalRow = document.querySelector('[data-summary-row="TOTAL"]');
    if (totalRow && summary.total) {
        totalRow.querySelectorAll('[data-summary-value]').forEach((el) => {
            const key = el.dataset.summaryValue;
            const val = summary.total[key];
            el.textContent = key.startsWith('persen_') ? formatPersen(val) : formatSingkat(val);
            if (!key.startsWith('persen_')) {
                el.title = formatRupiah(val);
            }
        });
    }

    if (summary.monthly_summary) {
        const ms = summary.monthly_summary;
        document.querySelectorAll('[data-monthly-total]').forEach((el) => {
            el.textContent = formatSingkat(ms[el.dataset.monthlyTotal]);
            el.title = formatRupiah(ms[el.dataset.monthlyTotal]);
        });
        const achEl = document.querySelector('[data-monthly-achievement]');
        const progEl = document.querySelector('[data-monthly-progress]');
        if (achEl) achEl.textContent = formatPersen(ms.achievement);
        if (progEl) progEl.style.width = `${Math.min(100, Math.max(0, ms.achievement))}%`;
        const cutoffDetail = document.querySelector('[data-cutoff-detail]');
        if (cutoffDetail) {
            cutoffDetail.textContent = ms.cutoff?.month_name
                ? `Realisasi LK terakhir tersedia sampai ${ms.cutoff.month_name} ${summary.year}. Bagian arsir adalah proyeksi recurring bulan setelah cutoff.`
                : `Belum ada data realisasi LK untuk tahun ${summary.year}.`;
        }
        executiveMonthlyController?.updateData(ms);
    }

    if (summary.segment_monthly_summaries) {
        ['PUBLIK', 'PLN'].forEach((seg) => {
            if (summary.segment_monthly_summaries[seg]) {
                segmentMiniCharts[seg]?.updateData(summary.segment_monthly_summaries[seg]);
            }
        });
    }

    refreshExecutiveSales(summary.year);
}

if (revenueDashboard) {
    const yearPicker = document.getElementById('revenue-year-picker');
    yearPicker?.addEventListener('change', async () => {
        const skeleton = document.getElementById('revenue-loading');
        const content = document.getElementById('revenue-content');
        const error = document.getElementById('revenue-error');
        const url = new URL(revenueDashboard.dataset.apiUrl, window.location.origin);
        url.searchParams.set('year', yearPicker.value);

        revenueDashboard.setAttribute('aria-busy', 'true');
        skeleton?.classList.remove('hidden');
        content?.classList.add('hidden');
        error?.classList.add('hidden');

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
            toast(`Data tahun ${summary.year} berhasil dimuat.`, 'info');
        } catch (exception) {
            if (error) {
                error.textContent = exception.message;
                error.classList.remove('hidden');
            }
        } finally {
            revenueDashboard.setAttribute('aria-busy', 'false');
            skeleton?.classList.add('hidden');
            content?.classList.remove('hidden');
        }
    });
}

/* =========================================================================
   Admin Upload Excel Dropzone & Loading State
   ========================================================================= */
const uploadForm = document.querySelector('[data-upload-form]');
if (uploadForm) {
    const fileInput = uploadForm.querySelector('#file');
    const dropzone = uploadForm.querySelector('[data-dropzone]');
    const fileCard = uploadForm.querySelector('[data-file-card]');
    const fileNameEl = uploadForm.querySelector('[data-file-name]');
    const fileSizeEl = uploadForm.querySelector('[data-file-size]');
    const removeBtn = uploadForm.querySelector('[data-remove-file]');
    const clientErr = uploadForm.querySelector('[data-file-client-error]');
    const submitBtn = uploadForm.querySelector('[data-upload-submit]');

    const formatBytes = (bytes) => (bytes < 1048576 ? `${(bytes / 1024).toFixed(0)} KB` : `${(bytes / 1048576).toFixed(2)} MB`);

    const applyFile = (file) => {
        if (clientErr) {
            clientErr.textContent = '';
            clientErr.classList.add('hidden');
        }
        if (file && !/\.(xlsx|xls)$/i.test(file.name)) {
            if (fileInput) fileInput.value = '';
            if (clientErr) {
                clientErr.textContent = `Format file "${file.name}" tidak didukung. Gunakan .xlsx atau .xls.`;
                clientErr.classList.remove('hidden');
            }
            fileCard?.classList.add('hidden');
            dropzone?.classList.remove('hidden');
            return;
        }
        if (file && file.size > 100 * 1024 * 1024) {
            if (fileInput) fileInput.value = '';
            if (clientErr) {
                clientErr.textContent = 'Ukuran file melebihi batas maksimal 100 MB.';
                clientErr.classList.remove('hidden');
            }
            fileCard?.classList.add('hidden');
            dropzone?.classList.remove('hidden');
            return;
        }
        if (file) {
            if (fileNameEl) fileNameEl.textContent = file.name;
            if (fileSizeEl) fileSizeEl.textContent = `${formatBytes(file.size)} · siap diimpor`;
            fileCard?.classList.remove('hidden');
            dropzone?.classList.add('hidden');
        } else {
            fileCard?.classList.add('hidden');
            dropzone?.classList.remove('hidden');
        }
    };

    fileInput?.addEventListener('change', () => applyFile(fileInput.files?.[0] ?? null));
    removeBtn?.addEventListener('click', () => {
        if (fileInput) fileInput.value = '';
        applyFile(null);
    });

    if (dropzone) {
        ['dragenter', 'dragover'].forEach((ev) => {
            dropzone.addEventListener(ev, (event) => {
                event.preventDefault();
                dropzone.classList.add('border-brand', 'bg-soft/40');
            });
        });
        ['dragleave', 'drop'].forEach((ev) => {
            dropzone.addEventListener(ev, (event) => {
                event.preventDefault();
                dropzone.classList.remove('border-brand', 'bg-soft/40');
            });
        });
        dropzone.addEventListener('drop', (event) => {
            const dropped = event.dataTransfer?.files?.[0] ?? null;
            if (dropped && fileInput) {
                const dt = new DataTransfer();
                dt.items.add(dropped);
                fileInput.files = dt.files;
                applyFile(dropped);
            }
        });
    }

    uploadForm.addEventListener('submit', () => {
        if (!submitBtn) return;
        submitBtn.disabled = true;
        submitBtn.querySelector('[data-upload-label]')?.classList.add('hidden');
        submitBtn.querySelector('[data-upload-loading]')?.classList.remove('hidden');
    });
}

/* =========================================================================
   Admin Riwayat Upload Detail Modal
   ========================================================================= */
document.querySelectorAll('[data-batch-detail]').forEach((button) => {
    button.addEventListener('click', () => {
        let batch;
        try {
            batch = JSON.parse(button.dataset.batchDetail || '{}');
        } catch {
            return;
        }

        const sheets = Object.entries(batch.rows_stored || {});
        const sheetRows = sheets.map(([sheet, count]) => {
            const read = batch.rows_read?.[sheet] ?? count;
            const skippedObj = batch.rows_skipped?.[sheet] ?? {};
            const skipped = typeof skippedObj === 'object'
                ? Object.values(skippedObj).reduce((acc, v) => acc + Number(v || 0), 0)
                : Number(skippedObj || 0);
            const totals = Object.entries(batch.sheet_totals?.[sheet] || {})
                .map(([col, val]) => `<p class="text-[11px] text-muted">${escapeHtml(col.replace(/_/g, ' '))}: <b class="num text-ink">${formatRupiah(val)}</b></p>`)
                .join('');

            return `
                <div class="rounded-xl border border-line bg-ice/40 p-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold text-ink">${escapeHtml(sheet)}</p>
                        <span class="num text-[11px] text-muted">${Number(count).toLocaleString('id-ID')} tersimpan · ${skipped.toLocaleString('id-ID')} dilewati (dibaca ${Number(read).toLocaleString('id-ID')})</span>
                    </div>
                    ${totals ? `<div class="mt-1.5 space-y-0.5">${totals}</div>` : ''}
                </div>`;
        }).join('');

        const anomaliesHtml = batch.anomalies && Object.keys(batch.anomalies).length > 0
            ? `<div class="mt-4">
                    <p class="text-xs font-semibold text-amber-800">Catatan Anomali</p>
                    <pre class="mt-1.5 max-h-48 overflow-auto rounded-xl border border-amber-200 bg-amber-50 p-3 text-[11px] text-amber-900">${escapeHtml(JSON.stringify(batch.anomalies, null, 2))}</pre>
               </div>`
            : '';

        openModal({
            title: 'Detail Riwayat Upload',
            subtitle: `${batch.source_filename} · ${batch.created_at}`,
            size: 'lg',
            body: `
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-ice/60 p-4">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-ink">${escapeHtml(batch.source_filename)}</p>
                        <p class="mt-0.5 text-xs text-muted">Pengunggah: ${escapeHtml(batch.importer || '—')}</p>
                    </div>
                    <span class="badge ${batch.status === 'completed' ? 'badge-success' : 'badge-danger'}">${batch.status === 'completed' ? 'Berhasil' : 'Gagal'}</span>
                </div>
                <div class="mt-4 space-y-2.5">${sheetRows || '<p class="text-xs text-muted">Tidak ada rincian sheet.</p>'}</div>
                ${anomaliesHtml}`,
            footer: '<button type="button" class="btn btn-primary" data-modal-close>Tutup</button>',
        });
    });
});

/* =========================================================================
   Admin Target RKAP Live Rupiah Preview
   ========================================================================= */
const targetNominalInput = document.getElementById('target_nominal');
const targetNominalHint = document.getElementById('target-nominal-hint');
if (targetNominalInput && targetNominalHint) {
    const syncTargetHint = () => {
        const val = Number(targetNominalInput.value);
        targetNominalHint.textContent = Number.isFinite(val) && val > 0
            ? `${formatRupiah(val)} · ${formatSingkat(val)}`
            : 'Masukkan nominal target dalam Rupiah';
    };
    targetNominalInput.addEventListener('input', syncTargetHint);
    syncTargetHint();
}
