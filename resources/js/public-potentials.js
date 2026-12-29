import { formatRupiah, formatSingkat } from './charts';

export function initPublicPotentials() {
    const root = document.getElementById('public-potential-root');
    const initial = window.__publicPotentialInitial;
    const apiUrl = window.__publicPotentialUrl;

    if (!root || !initial || !apiUrl) {
        return;
    }

    const state = {
        filters: {
            search: '',
            priority: 'all',
            pic: 'all',
            has_issue: 'all',
            per_page: '5',
            sort_by: 'project',
            sort_dir: 'asc',
            page: 1,
        },
        compactCurrency: true,
        data: Array.isArray(initial.data) ? initial.data : [],
        summary: initial.summary || {},
        pagination: initial.pagination || {},
        loading: false,
        controller: null,
    };

    const els = {
        search: root.querySelector('#pp-search'),
        pic: root.querySelector('#pp-pic'),
        issueToggle: root.querySelector('#pp-issue-toggle'),
        issueCount: root.querySelector('#pp-issue-count'),
        otherCount: root.querySelector('#pp-other-count'),
        currencyToggle: root.querySelector('#pp-currency-toggle'),
        perPage: root.querySelector('#pp-per-page'),
        error: root.querySelector('#pp-error'),
        tbody: root.querySelector('#pp-tbody'),
        from: root.querySelector('#pp-from'),
        to: root.querySelector('#pp-to'),
        total: root.querySelector('#pp-total'),
        reset: root.querySelector('#pp-reset'),
        loading: root.querySelector('#pp-loading'),
        pagination: root.querySelector('#pp-pagination'),
        drawer: root.querySelector('#pp-drawer'),
        drawerBackdrop: root.querySelector('#pp-drawer-backdrop'),
        drawerClose: root.querySelector('#pp-drawer-close'),
        drawerPriority: root.querySelector('#pp-drawer-priority'),
        drawerTitle: root.querySelector('#pp-drawer-title'),
        drawerSubtitle: root.querySelector('#pp-drawer-subtitle'),
        drawerNominal: root.querySelector('#pp-drawer-nominal'),
        drawerPeriod: root.querySelector('#pp-drawer-period'),
        drawerEstimasi: root.querySelector('#pp-drawer-estimasi'),
        drawerMeta: root.querySelector('#pp-drawer-meta'),
        drawerProgressBadge: root.querySelector('#pp-drawer-progress-badge'),
        drawerProgress: root.querySelector('#pp-drawer-progress'),
        drawerIssue: root.querySelector('#pp-drawer-issue'),
        drawerNext: root.querySelector('#pp-drawer-next'),
    };

    const make = (tag, cls, text) => {
        const node = document.createElement(tag);
        if (cls) {
            node.className = cls;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    };

    const formatAmount = (value) => (state.compactCurrency ? formatSingkat(value) : formatRupiah(value));

    const initials = (name) =>
        String(name || '')
            .trim()
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((word) => word[0].toUpperCase())
            .join('') || '—';

    const formatSegment = (item) => {
        const raw = String(item.segmen_lokasi || item.segmen || '').trim();
        if (!raw) {
            return '—';
        }
        return raw.toLowerCase().startsWith('segmen:') ? raw : `Segmen: ${raw}`;
    };

    const prioBadgeClass = (priority) => ({
        High: 'badge-danger',
        Medium: 'badge-warning',
        Low: 'badge-brand',
    }[priority] || 'badge-neutral');

    const periodBadgeClass = (value) => {
        const lower = String(value || '').toLowerCase();
        if (lower.includes('tahun')) {
            return 'bg-soft text-brand-700';
        }
        if (lower.includes('bulan')) {
            return 'bg-ice text-brand-700 ring-1 ring-soft';
        }
        return 'badge-neutral';
    };

    const getProgressItems = (item) => {
        if (Array.isArray(item.progress_items)) {
            return item.progress_items;
        }
        const raw = String(item.progress_status || '').trim();
        if (!raw) {
            return [];
        }
        return raw
            .split(/\r?\n/)
            .map((line) => line.replace(/^[-•*]\s*/, '').trim())
            .filter(Boolean)
            .map((line) => ({
                done: /\[done\]/i.test(line),
                label: line.replace(/\[done\]/gi, '').trim(),
            }));
    };

    const hasActiveFilters = () =>
        state.filters.search.trim() !== ''
        || state.filters.priority !== 'all'
        || state.filters.pic !== 'all'
        || state.filters.has_issue === '1'
        || state.filters.per_page !== '5';

    const renderSummary = () => {
        ['high', 'medium', 'low', 'total'].forEach((key) => {
            const info = state.summary[key];
            if (!info) {
                return;
            }
            const countEl = root.querySelector(`[data-pp-card-count="${key}"]`);
            const amountEl = root.querySelector(`[data-pp-card-amount="${key}"]`);
            if (countEl) {
                countEl.textContent = String(info.project_count ?? 0);
            }
            if (amountEl) {
                amountEl.textContent = formatSingkat(info.estimasi_revenue_2027);
                amountEl.title = formatRupiah(info.estimasi_revenue_2027);
            }
        });
        if (els.otherCount && state.summary.other_count !== undefined) {
            els.otherCount.textContent = String(state.summary.other_count);
        }
        if (els.issueCount && state.summary.issue_count !== undefined) {
            els.issueCount.textContent = String(state.summary.issue_count);
        }
        root.querySelectorAll('[data-pp-card]').forEach((btn) => {
            btn.classList.toggle('is-active', btn.dataset.ppPriority === state.filters.priority);
        });
    };

    const renderSortIcons = () => {
        root.querySelectorAll('[data-pp-sort-icon]').forEach((span) => {
            const col = span.dataset.ppSortIcon;
            span.textContent = col === state.filters.sort_by
                ? (state.filters.sort_dir === 'asc' ? '▲' : '▼')
                : '↕';
        });
    };

    const openDetail = (item) => {
        els.drawerPriority.className = `badge ${prioBadgeClass(item.priority)}`;
        els.drawerPriority.textContent = item.priority || 'Tanpa Priority';
        els.drawerTitle.textContent = item.project || '—';
        els.drawerSubtitle.textContent = `PIC: ${item.pic || '—'} · ${formatSegment(item)}`;
        els.drawerNominal.textContent = formatRupiah(item.nominal_revenue);
        els.drawerPeriod.textContent = item.satuan_periode && item.satuan_periode !== '-' ? item.satuan_periode : '—';
        els.drawerEstimasi.textContent = formatRupiah(item.estimasi_revenue_2027);

        const metaPairs = [
            ['Target', item.target],
            ['Report Date', item.report_date],
            ['Next Report', item.next_report],
        ].filter(([, val]) => val !== undefined && val !== null && String(val).trim() !== '');

        els.drawerMeta.replaceChildren();
        els.drawerMeta.classList.toggle('hidden', metaPairs.length === 0);
        metaPairs.forEach(([key, val]) => {
            const box = make('div');
            box.appendChild(make('p', 'text-[10px] font-bold uppercase tracking-wider text-muted', key));
            box.appendChild(make('p', 'mt-0.5 text-xs font-semibold text-ink', String(val)));
            els.drawerMeta.appendChild(box);
        });

        const items = getProgressItems(item);
        const totalCount = Number(item.total_count ?? items.length);
        const doneCount = Number(item.done_count ?? items.filter((it) => it.done).length);
        els.drawerProgressBadge.textContent = totalCount > 0 ? `${doneCount}/${totalCount} item [DONE]` : '';
        els.drawerProgress.replaceChildren();

        if (items.length) {
            items.forEach((entry) => {
                const li = make('li', 'flex items-start gap-2.5 text-xs text-ink');
                li.appendChild(
                    make(
                        'span',
                        entry.done
                            ? 'mt-0.5 inline-flex size-4 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-[10px] font-bold text-emerald-700'
                            : 'mt-0.5 inline-flex size-4 shrink-0 items-center justify-center rounded-full border border-soft bg-white',
                        entry.done ? '✓' : '',
                    ),
                );
                li.appendChild(make('span', 'leading-relaxed', entry.label));
                els.drawerProgress.appendChild(li);
            });
        } else {
            els.drawerProgress.appendChild(make('li', 'text-xs text-muted', 'Belum ada catatan progress status.'));
        }

        els.drawerIssue.textContent = item.has_issue ? String(item.issue || '—') : 'Tidak ada issue tercatat.';
        els.drawerNext.textContent = item.has_next_to_do ? String(item.next_to_do || '—') : 'Belum ada next to do tercatat.';

        els.drawer.classList.remove('hidden');
        els.drawer.setAttribute('aria-hidden', 'false');
    };

    const closeDetail = () => {
        els.drawer.classList.add('hidden');
        els.drawer.setAttribute('aria-hidden', 'true');
    };

    const renderTable = () => {
        els.tbody.replaceChildren();
        if (!state.data.length) {
            const tr = make('tr');
            const totalProjects = Number(state.summary?.total?.project_count ?? 0);
            const td = make(
                'td',
                'py-10 text-center text-sm text-muted',
                totalProjects === 0 ? 'Belum ada data impor potensi publik.' : 'Tidak ada proyek yang sesuai dengan filter.',
            );
            td.colSpan = 10;
            tr.appendChild(td);
            els.tbody.appendChild(tr);
            return;
        }

        state.data.forEach((item) => {
            const tr = make('tr', 'cursor-pointer');
            tr.addEventListener('click', () => openDetail(item));

            const tdProj = make('td', 'min-w-[210px] max-w-[260px]');
            tdProj.appendChild(make('p', 'font-semibold text-ink leading-snug', item.project || '—'));
            tdProj.appendChild(make('p', 'mt-0.5 text-[11px] text-muted', formatSegment(item)));
            tr.appendChild(tdProj);

            const tdPic = make('td', 'whitespace-nowrap');
            const picWrap = make('div', 'inline-flex items-center gap-2');
            picWrap.appendChild(make('span', 'grid size-7 shrink-0 place-items-center rounded-full bg-soft text-[10px] font-bold text-brand-700', initials(item.pic)));
            picWrap.appendChild(make('span', 'text-xs font-medium text-ink', item.pic || '—'));
            tdPic.appendChild(picWrap);
            tr.appendChild(tdPic);

            const tdPrio = make('td', 'whitespace-nowrap');
            tdPrio.appendChild(make('span', `badge ${prioBadgeClass(item.priority)}`, item.priority || '—'));
            tr.appendChild(tdPrio);

            const tdNom = make('td', 'num whitespace-nowrap text-right text-xs font-medium text-ink', formatAmount(item.nominal_revenue));
            tdNom.title = formatRupiah(item.nominal_revenue);
            tr.appendChild(tdNom);

            const tdPer = make('td', 'whitespace-nowrap');
            const periodRaw = String(item.satuan_periode || '').trim();
            if (periodRaw && periodRaw !== '-' && periodRaw !== '—') {
                tdPer.appendChild(make('span', `badge ${periodBadgeClass(periodRaw)}`, periodRaw));
            } else {
                tdPer.appendChild(make('span', 'text-muted', '—'));
            }
            tr.appendChild(tdPer);

            const tdEst = make('td', 'num whitespace-nowrap text-right text-xs font-bold text-brand-700', formatAmount(item.estimasi_revenue_2027));
            tdEst.title = formatRupiah(item.estimasi_revenue_2027);
            tr.appendChild(tdEst);

            const tdProg = make('td', 'whitespace-nowrap');
            const totalCount = Number(item.total_count ?? 0);
            const doneCount = Number(item.done_count ?? 0);
            if (totalCount > 0) {
                const wrap = make('div', 'flex items-center gap-2 min-w-[140px]');
                const track = make('div', 'h-1.5 w-16 overflow-hidden rounded-full bg-ice shrink-0');
                const fill = make('div', 'h-full rounded-full bg-emerald-500');
                fill.style.width = `${Math.min(100, Math.round((doneCount / totalCount) * 100))}%`;
                track.appendChild(fill);
                wrap.appendChild(track);
                wrap.appendChild(make('span', 'num text-[11px] font-medium text-muted', `${doneCount}/${totalCount} [DONE]`));
                tdProg.appendChild(wrap);
            } else {
                tdProg.appendChild(make('span', 'text-muted', '—'));
            }
            tr.appendChild(tdProg);

            const tdIssue = make('td', 'min-w-[180px] max-w-[240px]');
            if (item.has_issue) {
                tdIssue.appendChild(make('span', 'badge badge-warning mb-1 text-[10px]', 'Ada Issue'));
                tdIssue.appendChild(make('p', 'line-clamp-2 text-xs text-muted', item.issue || ''));
            } else {
                tdIssue.appendChild(make('span', 'text-muted', '—'));
            }
            tr.appendChild(tdIssue);

            const tdNext = make('td', 'min-w-[150px] max-w-[200px]');
            if (item.has_next_to_do) {
                tdNext.appendChild(make('p', 'line-clamp-2 text-xs text-muted', item.next_to_do || '—'));
            } else {
                tdNext.appendChild(make('span', 'text-muted', '—'));
            }
            tr.appendChild(tdNext);

            const tdAct = make('td', 'text-right');
            tdAct.appendChild(make('span', 'text-lg font-semibold text-muted', '›'));
            tr.appendChild(tdAct);

            els.tbody.appendChild(tr);
        });
    };

    const renderPagination = () => {
        const pg = state.pagination || {};
        const total = Number(pg.total ?? 0);
        const current = Number(pg.current_page ?? 1);
        const last = Number(pg.last_page ?? 1);
        const pages = total === 0
            ? []
            : (Array.isArray(pg.pages) && pg.pages.length
                ? pg.pages
                : Array.from({ length: last }, (_, idx) => idx + 1));

        els.from.textContent = String(pg.from ?? 0);
        els.to.textContent = String(pg.to ?? 0);
        els.total.textContent = String(total);
        els.reset.classList.toggle('hidden', !hasActiveFilters());

        els.pagination.replaceChildren();

        const prevBtn = make('button', 'pp-page-btn', '‹');
        prevBtn.type = 'button';
        prevBtn.disabled = total === 0 || current <= 1 || state.loading;
        prevBtn.setAttribute('aria-label', 'Halaman sebelumnya');
        prevBtn.addEventListener('click', () => goToPage(current - 1));
        els.pagination.appendChild(prevBtn);

        pages.forEach((item) => {
            const isEllipsis = item === '...' || item === '…';
            const btn = make(
                'button',
                `pp-page-btn ${isEllipsis ? 'is-ellipsis' : (Number(item) === current ? 'is-active' : '')}`,
                String(item),
            );
            btn.type = 'button';
            btn.disabled = isEllipsis || state.loading;
            if (!isEllipsis) {
                btn.addEventListener('click', () => goToPage(Number(item)));
            }
            els.pagination.appendChild(btn);
        });

        const nextBtn = make('button', 'pp-page-btn', '›');
        nextBtn.type = 'button';
        nextBtn.disabled = total === 0 || current >= last || state.loading;
        nextBtn.setAttribute('aria-label', 'Halaman berikutnya');
        nextBtn.addEventListener('click', () => goToPage(current + 1));
        els.pagination.appendChild(nextBtn);
    };

    const fetchData = async () => {
        if (state.controller) {
            state.controller.abort();
        }
        state.controller = new AbortController();
        state.loading = true;
        els.loading.classList.remove('hidden');
        els.error.classList.add('hidden');
        renderPagination();

        const params = new URLSearchParams({
            search: state.filters.search.trim(),
            priority: state.filters.priority,
            pic: state.filters.pic,
            has_issue: state.filters.has_issue,
            per_page: state.filters.per_page,
            sort_by: state.filters.sort_by,
            sort_dir: state.filters.sort_dir,
            page: String(state.filters.page),
        });

        try {
            const response = await fetch(`${apiUrl}?${params.toString()}`, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
                signal: state.controller.signal,
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            const payload = await response.json();
            state.data = Array.isArray(payload.data) ? payload.data : [];
            if (payload.summary) {
                state.summary = payload.summary;
            }
            if (payload.pagination) {
                state.pagination = payload.pagination;
            }
            renderSummary();
            renderTable();
            renderSortIcons();
        } catch (err) {
            if (err && err.name === 'AbortError') {
                return;
            }
            els.error.textContent = 'Gagal memuat data potensi publik. Silakan coba lagi.';
            els.error.classList.remove('hidden');
        } finally {
            state.loading = false;
            els.loading.classList.add('hidden');
            renderPagination();
        }
    };

    const goToPage = (page) => {
        state.filters.page = Math.max(1, page);
        fetchData();
    };

    let searchTimer = null;
    els.search?.addEventListener('input', (event) => {
        state.filters.search = event.target.value;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            state.filters.page = 1;
            fetchData();
        }, 250);
    });

    els.pic?.addEventListener('change', (event) => {
        state.filters.pic = event.target.value;
        state.filters.page = 1;
        fetchData();
    });

    els.issueToggle?.addEventListener('click', () => {
        const nextActive = state.filters.has_issue !== '1';
        state.filters.has_issue = nextActive ? '1' : 'all';
        els.issueToggle.setAttribute('aria-pressed', String(nextActive));
        els.issueToggle.classList.toggle('border-amber-400', nextActive);
        els.issueToggle.classList.toggle('bg-amber-50', nextActive);
        els.issueToggle.classList.toggle('text-amber-800', nextActive);
        state.filters.page = 1;
        fetchData();
    });

    els.currencyToggle?.addEventListener('click', () => {
        state.compactCurrency = !state.compactCurrency;
        els.currencyToggle.textContent = state.compactCurrency ? 'Rp Ringkas' : 'Rp Penuh';
        renderTable();
    });

    els.perPage?.addEventListener('change', (event) => {
        state.filters.per_page = event.target.value;
        state.filters.page = 1;
        fetchData();
    });

    root.querySelectorAll('[data-pp-card]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.ppPriority || 'all';
            state.filters.priority = target !== 'all' && state.filters.priority === target ? 'all' : target;
            state.filters.page = 1;
            renderSummary();
            fetchData();
        });
    });

    root.querySelectorAll('[data-pp-sort]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const col = btn.dataset.ppSort;
            if (state.filters.sort_by === col) {
                state.filters.sort_dir = state.filters.sort_dir === 'asc' ? 'desc' : 'asc';
            } else {
                state.filters.sort_by = col;
                state.filters.sort_dir = 'asc';
            }
            state.filters.page = 1;
            renderSortIcons();
            fetchData();
        });
    });

    els.reset?.addEventListener('click', () => {
        state.filters = {
            search: '',
            priority: 'all',
            pic: 'all',
            has_issue: 'all',
            per_page: '5',
            sort_by: 'project',
            sort_dir: 'asc',
            page: 1,
        };
        if (els.search) els.search.value = '';
        if (els.pic) els.pic.value = 'all';
        if (els.perPage) els.perPage.value = '5';
        if (els.issueToggle) {
            els.issueToggle.setAttribute('aria-pressed', 'false');
            els.issueToggle.classList.remove('border-amber-400', 'bg-amber-50', 'text-amber-800');
        }
        renderSummary();
        renderSortIcons();
        fetchData();
    });

    els.drawerClose?.addEventListener('click', closeDetail);
    els.drawerBackdrop?.addEventListener('click', closeDetail);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && els.drawer && !els.drawer.classList.contains('hidden')) {
            closeDetail();
        }
    });

    renderSummary();
    renderTable();
    renderSortIcons();
    renderPagination();
}
