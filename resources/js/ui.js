/* =========================================================================
   Komponen UI imperatif: toast, modal, dropdown (Porting dari Figma UI)
   ========================================================================= */

const ICON_SVG = {
    'circle-check':
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>',
    'circle-x':
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>',
    info:
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
    x: '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
};

export function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;',
    })[char]);
}

export function toast(message, type = 'success') {
    let host = document.getElementById('toast-host');
    if (!host) {
        host = document.createElement('div');
        host.id = 'toast-host';
        host.setAttribute('data-print-hide', '');
        host.className =
            'pointer-events-none fixed inset-x-0 bottom-4 z-[70] flex flex-col items-center gap-2 px-4 sm:bottom-6 sm:right-6 sm:left-auto sm:items-end';
        document.body.appendChild(host);
    }

    const tone = {
        success: ['circle-check', 'text-emerald-600'],
        error: ['circle-x', 'text-rose-600'],
        info: ['info', 'text-brand-700'],
    }[type] ?? ['info', 'text-brand-700'];

    const el = document.createElement('div');
    el.setAttribute('role', 'status');
    el.className =
        'animate-fade-up pointer-events-auto flex max-w-sm items-start gap-3 rounded-xl border border-line bg-white px-4 py-3 text-sm text-ink shadow-[var(--shadow-pop)]';
    el.innerHTML = `<span class="${tone[1]} mt-0.5 shrink-0">${ICON_SVG[tone[0]]}</span><span class="leading-snug">${escapeHtml(message)}</span>`;
    host.appendChild(el);

    setTimeout(() => {
        el.style.transition = 'opacity .25s, transform .25s';
        el.style.opacity = '0';
        el.style.transform = 'translateY(6px)';
        setTimeout(() => el.remove(), 260);
    }, 3400);
}

export function openModal({ title, subtitle = '', body, footer = '', size = 'md', onMount = null }) {
    const width = { md: 'max-w-lg', lg: 'max-w-2xl', xl: 'max-w-4xl' }[size] ?? 'max-w-lg';
    const wrap = document.createElement('div');
    wrap.className = 'fixed inset-0 z-[60] flex items-end justify-center p-0 sm:items-center sm:p-6';
    wrap.setAttribute('data-print-hide', '');
    wrap.innerHTML = `
        <div class="absolute inset-0 bg-ink/40 backdrop-blur-[2px]" data-modal-close></div>
        <div role="dialog" aria-modal="true" aria-labelledby="modal-title"
            class="animate-fade-up relative flex max-h-[92vh] w-full ${width} flex-col overflow-hidden rounded-t-2xl bg-white shadow-[var(--shadow-pop)] sm:rounded-2xl">
            <div class="flex items-start justify-between gap-4 border-b border-line px-6 py-4">
                <div class="min-w-0">
                    <h2 id="modal-title" class="font-display text-base font-bold text-ink">${escapeHtml(title)}</h2>
                    ${subtitle ? `<p class="mt-0.5 text-xs text-muted">${escapeHtml(subtitle)}</p>` : ''}
                </div>
                <button type="button" class="btn btn-ghost btn-sm -mr-2 px-2" data-modal-close aria-label="Tutup">${ICON_SVG.x}</button>
            </div>
            <div class="scrollbar-thin overflow-y-auto px-6 py-5">${body}</div>
            ${footer ? `<div class="flex flex-wrap justify-end gap-2 border-t border-line bg-ice/40 px-6 py-3.5">${footer}</div>` : ''}
        </div>`;

    const close = () => {
        document.removeEventListener('keydown', onKey);
        wrap.remove();
        document.body.style.overflow = '';
    };
    const onKey = (event) => {
        if (event.key === 'Escape') {
            close();
        }
    };

    wrap.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('[data-modal-close]')) {
            close();
        }
    });
    document.addEventListener('keydown', onKey);
    document.body.appendChild(wrap);
    document.body.style.overflow = 'hidden';
    wrap.querySelector('[role="dialog"] button')?.focus();
    onMount?.(wrap, close);

    return close;
}

export function initDropdowns() {
    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) {
            return;
        }

        const toggle = target.closest('[data-dropdown-toggle]');
        const openMenus = document.querySelectorAll('[data-dropdown-menu]:not(.hidden)');

        if (toggle) {
            const menu = toggle.closest('[data-dropdown]')?.querySelector('[data-dropdown-menu]');
            openMenus.forEach((other) => {
                if (other !== menu) {
                    other.classList.add('hidden');
                    other.closest('[data-dropdown]')
                        ?.querySelector('[data-dropdown-toggle]')
                        ?.setAttribute('aria-expanded', 'false');
                }
            });
            if (menu) {
                const willOpen = menu.classList.contains('hidden');
                menu.classList.toggle('hidden');
                toggle.setAttribute('aria-expanded', String(willOpen));
            }
            return;
        }

        if (!target.closest('[data-dropdown-menu]') || target.closest('[data-dropdown-item]')) {
            openMenus.forEach((menu) => {
                menu.classList.add('hidden');
                menu.closest('[data-dropdown]')
                    ?.querySelector('[data-dropdown-toggle]')
                    ?.setAttribute('aria-expanded', 'false');
            });
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => {
            menu.classList.add('hidden');
            menu.closest('[data-dropdown]')
                ?.querySelector('[data-dropdown-toggle]')
                ?.setAttribute('aria-expanded', 'false');
        });
    });
}
