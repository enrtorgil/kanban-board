// Shared behavior for every page

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

// Theme: the header button flips it; the settings page can also pick "system".
const applyTheme = (mode) => {
    if (mode === 'system') {
        localStorage.removeItem('theme');
    } else {
        localStorage.setItem('theme', mode);
    }
    const dark = mode === 'dark' || (mode === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
};

document.addEventListener('click', (event) => {
    if (event.target.closest('[data-theme-toggle]')) {
        applyTheme(document.documentElement.classList.contains('dark') ? 'light' : 'dark');
        document.querySelectorAll('[data-theme-choice]').forEach((input) => {
            input.checked = input.value === (localStorage.getItem('theme') ?? 'system');
        });
    }
});

document.querySelectorAll('[data-theme-choice]').forEach((input) => {
    input.checked = input.value === (localStorage.getItem('theme') ?? 'system');
    input.addEventListener('change', () => applyTheme(input.value));
});

// Menus anchored to a button are nudged back inside the screen on narrow viewports
const keepInView = (menu) => {
    const margin = 8;
    menu.style.left = '';
    menu.style.right = '';
    menu.style.maxWidth = `calc(100vw - ${margin * 2}px)`;
    const box = menu.getBoundingClientRect();
    const width = document.documentElement.clientWidth;
    let shift = 0;
    if (box.right > width - margin) shift = width - margin - box.right;
    if (box.left + shift < margin) shift = margin - box.left;
    if (shift) {
        menu.style.left = `${Math.round(menu.offsetLeft + shift)}px`;
        menu.style.right = 'auto';
    }
};

// Dropdowns: a click outside (or on another trigger) closes the rest
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-dropdown-trigger]');
    const inside = event.target.closest('[data-dropdown-menu][data-keep-open]');

    document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
        const menu = dropdown.querySelector('[data-dropdown-menu]');
        if (!menu) return;
        if (trigger && dropdown.contains(trigger)) {
            menu.classList.toggle('hidden');
            if (!menu.classList.contains('hidden')) keepInView(menu);
        } else if (!(inside && dropdown.contains(inside))) {
            menu.classList.add('hidden');
        }
    });
});

// Silence one alert or all of them; both copies of the bell (mobile and desktop) follow
document.addEventListener('click', (event) => {
    const one = event.target.closest('[data-alert-dismiss]');
    const all = event.target.closest('[data-alerts-dismiss-all]');
    if (!one && !all) return;
    const root = event.target.closest('[data-alerts]');
    const key = one ? one.dataset.alertDismiss : null;
    window.api('POST', root.dataset.dismissUrl, { key }).then(({ count }) => {
        document.querySelectorAll('[data-alerts]').forEach((box) => {
            box.querySelectorAll('[data-alert]').forEach((row) => { if (key === null || row.dataset.alert === key) row.remove(); });
            box.querySelector('[data-alerts-empty]').hidden = count > 0;
            box.querySelector('[data-alerts-dismiss-all]').hidden = count === 0;
            box.querySelector('[data-alerts-count]').textContent = count === 0 ? '' : (count === 1 ? box.dataset.countOne : box.dataset.countMany.replace('#', count));
            const badge = box.querySelector('[data-alerts-badge]');
            badge.hidden = count === 0;
            badge.textContent = count > 9 ? '9+' : String(count);
        });
    }).catch(() => {});
});

// Dialogs by id: <button data-dialog-open="id">, and data-dialog-close inside
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');
    if (opener) {
        const dialog = document.getElementById(opener.dataset.dialogOpen);
        dialog?.showModal();
        dialog?.querySelectorAll('textarea[data-autosize]').forEach((textarea) => window.autosize?.(textarea));
        dialog?.querySelector('[autofocus]')?.focus();
        return;
    }

    event.target.closest('[data-dialog-close]')?.closest('dialog')?.close();
});

document.querySelector('dialog[data-open-on-load]')?.showModal();

// A click on the backdrop closes the dialog
document.addEventListener('mousedown', (event) => {
    if (event.target.tagName === 'DIALOG' && event.target.open) {
        const box = event.target.getBoundingClientRect();
        const outside = event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom;
        if (outside) event.target.close();
    }
});

// Show/hide password
document.addEventListener('click', (event) => {
    const toggle = event.target.closest('[data-password-toggle]');
    if (!toggle) return;
    const input = toggle.closest('div').querySelector('input');
    if (!input) return;
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    toggle.querySelector('[data-eye-open]')?.classList.toggle('hidden', visible);
    toggle.querySelector('[data-eye-closed]')?.classList.toggle('hidden', !visible);
});

// Sidebar folded to icons on large screens, remembered in this browser. The board measures again once the width settles.
(function () {
    const shell = document.querySelector('.app-shell');
    const setMini = (mini) => {
        document.documentElement.classList.toggle('sidebar-mini', mini);
        localStorage.setItem('sidebar', mini ? 'mini' : 'full');
        let done = false;
        const settle = () => {
            if (done) return;
            done = true;
            window.dispatchEvent(new Event('resize'));
        };
        shell?.addEventListener('transitionend', (e) => { if (e.propertyName === 'padding-left') settle(); }, { once: true });
        setTimeout(settle, 300);
    };
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-sidebar-mini]')) setMini(!document.documentElement.classList.contains('sidebar-mini'));
    });
})();

// Sidebar filter: hides items and empty sections
document.addEventListener('input', (event) => {
    const filter = event.target.closest('[data-nav-filter]');
    if (!filter) return;

    const query = filter.value.trim().toLowerCase();
    document.querySelectorAll('[data-nav-section]').forEach((section) => {
        let visible = 0;
        section.querySelectorAll('[data-nav-item]').forEach((item) => {
            const match = item.dataset.navName.includes(query);
            item.classList.toggle('hidden', !match);
            if (match) visible++;
        });
        section.classList.toggle('hidden', visible === 0);
    });
});

// Client-side list filter: <input data-list-filter="id"> over #id [data-list-item="text"]
document.addEventListener('input', (event) => {
    const filter = event.target.closest('[data-list-filter]');
    if (!filter) return;
    const name = filter.dataset.listFilter;
    const query = filter.value.trim().toLowerCase();
    let visible = 0;
    document.querySelectorAll(`#${name} [data-list-item]`).forEach((item) => {
        const match = item.dataset.listItem.includes(query);
        item.classList.toggle('hidden', !match);
        if (match) visible++;
    });
    document.querySelector(`[data-list-empty="${name}"]`)?.classList.toggle('hidden', visible > 0);
});

// Datatables: search, sortable headers, page size and pager over server-rendered rows
document.querySelectorAll('[data-datatable]').forEach((root) => {
    const body = root.querySelector('tbody');
    const rows = [...body.rows];
    const headers = [...root.querySelectorAll('thead th')];
    const search = root.querySelector('[data-datatable-search]');
    const size = root.querySelector('[data-datatable-size]');
    const info = root.querySelector('[data-datatable-info]');
    const pager = root.querySelector('[data-datatable-pager]');
    const empty = root.querySelector('[data-datatable-empty]');
    const collator = new Intl.Collator(document.documentElement.lang, { numeric: true, sensitivity: 'base' });
    const value = (row, index) => row.cells[index].dataset.value ?? row.cells[index].textContent.trim();
    let sort = headers.findIndex((th) => th.hasAttribute('aria-sort'));
    let direction = headers[sort]?.getAttribute('aria-sort') === 'descending' ? -1 : 1;
    let page = 0;

    const button = (label, target, { current = false, disabled = false, aria = null } = {}) => {
        const el = document.createElement('button');
        el.type = 'button';
        el.textContent = label;
        el.disabled = disabled;
        if (aria) el.setAttribute('aria-label', aria);
        if (current) el.setAttribute('aria-current', 'page');
        el.className = 'grid h-8 min-w-8 place-items-center rounded-md px-2 text-sm font-medium tabular-nums transition '
            + (current ? 'bg-brand-600 text-white' : 'text-neutral-600 hover:bg-neutral-100 disabled:pointer-events-none disabled:opacity-40 dark:text-neutral-300 dark:hover:bg-white/5');
        el.addEventListener('click', () => { page = target; render(); });
        return el;
    };

    const pageButtons = (pages) => {
        if (pages < 2) return [];
        const numbers = [...Array(pages).keys()].filter((p) => p === 0 || p === pages - 1 || Math.abs(p - page) <= 1);
        const items = [button('‹', page - 1, { disabled: page === 0, aria: root.dataset.prev })];
        numbers.forEach((p, i) => {
            if (i && p - numbers[i - 1] > 1) {
                const gap = document.createElement('span');
                gap.textContent = '…';
                gap.className = 'px-1 text-neutral-400';
                items.push(gap);
            }
            items.push(button(String(p + 1), p, { current: p === page }));
        });
        items.push(button('›', page + 1, { disabled: page === pages - 1, aria: root.dataset.next }));
        return items;
    };

    const render = () => {
        const term = search.value.trim().toLowerCase();
        const list = rows.filter((row) => row.dataset.search.includes(term));
        if (sort >= 0) {
            list.sort((a, b) => {
                const x = value(a, sort);
                const y = value(b, sort);
                if (x === '' || y === '') return (x === '') - (y === '');
                return collator.compare(x, y) * direction;
            });
        }
        const perPage = Number(size.value);
        const pages = Math.max(1, Math.ceil(list.length / perPage));
        page = Math.min(page, pages - 1);
        const from = page * perPage;
        body.replaceChildren(...list.slice(from, from + perPage));
        empty.hidden = list.length > 0;
        info.textContent = list.length
            ? root.dataset.info.replace(':total', list.length).replace(':from', from + 1).replace(':to', Math.min(from + perPage, list.length))
            : '';
        pager.replaceChildren(...pageButtons(pages));
    };

    headers.forEach((th, index) => {
        th.querySelector('[data-datatable-sort]')?.addEventListener('click', () => {
            direction = sort === index ? -direction : 1;
            sort = index;
            headers.forEach((other) => other.removeAttribute('aria-sort'));
            th.setAttribute('aria-sort', direction === 1 ? 'ascending' : 'descending');
            render();
        });
    });
    search.addEventListener('input', () => { page = 0; render(); });
    size.addEventListener('change', () => { page = 0; render(); });
    render();
});

// Contact photo: preview the chosen file before saving
document.querySelectorAll('[data-photo-field]').forEach((field) => {
    const input = field.querySelector('[data-photo-input]');
    const preview = field.querySelector('[data-photo-preview]');
    input.addEventListener('change', () => {
        const file = input.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.addEventListener('load', () => {
            const img = document.createElement('img');
            img.src = reader.result;
            img.alt = '';
            img.className = 'size-16 rounded-full object-cover ring-2 ring-white dark:ring-neutral-900';
            preview.replaceChildren(img);
        });
        reader.readAsDataURL(file);
    });
});

// Off-canvas sidebar on mobile
document.addEventListener('click', (event) => {
    const sidebar = document.getElementById('sidebar');
    const backdrop = document.getElementById('sidebar-backdrop');
    if (event.target.closest('[data-sidebar-toggle]')) {
        sidebar?.classList.toggle('-translate-x-full');
        backdrop?.classList.toggle('hidden');
    } else if (event.target.closest('#sidebar-backdrop')) {
        sidebar?.classList.add('-translate-x-full');
        backdrop?.classList.add('hidden');
    }
});

// Selects and file inputs that submit their form on change
document.addEventListener('change', (event) => {
    const field = event.target.closest('[data-autosubmit]');
    if (field?.form) field.form.requestSubmit();
});

// Textareas that grow with their content
const autosize = (textarea) => {
    if (!textarea.offsetParent) return;
    textarea.style.height = 'auto';
    textarea.style.height = `${textarea.scrollHeight + 2}px`;
};
document.addEventListener('input', (event) => {
    if (event.target.matches('textarea[data-autosize]')) autosize(event.target);
});
document.querySelectorAll('textarea[data-autosize]').forEach(autosize);
window.autosize = autosize;

// Toasts. window.toast(message, type) works from any script.
window.toast = (function () {
    const container = document.getElementById('toast-container');
    const styles = {
        success: ['ring-green-200 dark:ring-green-500/30', 'text-green-600 dark:text-green-400', 'M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z'],
        error: ['ring-red-200 dark:ring-red-500/30', 'text-red-600 dark:text-red-400', 'M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z'],
        warning: ['ring-amber-200 dark:ring-amber-500/30', 'text-amber-600 dark:text-amber-400', 'M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z'],
    };

    return function show(message, type = 'success') {
        if (!message || !container) return;
        const [ring, tone, path] = styles[type] || styles.success;

        const el = document.createElement('div');
        el.setAttribute('role', type === 'error' ? 'alert' : 'status');
        el.className = `app-toast pointer-events-auto flex translate-x-2 items-start gap-3 rounded-xl border border-neutral-200 bg-white px-4 py-3 opacity-0 shadow-lg shadow-neutral-950/10 ring-1 transition-all duration-300 dark:border-neutral-800 dark:bg-neutral-900 dark:shadow-black/40 ${ring}`;
        el.innerHTML = `<svg class="mt-0.5 size-5 shrink-0 ${tone}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="${path}"/></svg>`
            + '<p class="min-w-0 flex-1 text-sm text-neutral-700 dark:text-neutral-200"></p>'
            + '<button type="button" class="-mr-1 shrink-0 rounded-md p-0.5 text-neutral-500 transition hover:text-neutral-700 dark:text-neutral-400 dark:hover:text-neutral-200">'
            + '<svg class="size-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>';
        el.querySelector('p').textContent = message;
        el.querySelector('button').setAttribute('aria-label', container.dataset.closeLabel || 'Close');
        container.appendChild(el);
        requestAnimationFrame(() => el.classList.remove('translate-x-2', 'opacity-0'));

        let timer;
        let remaining = type === 'error' ? 7000 : 4500;
        let startedAt = Date.now();
        const dismiss = () => {
            clearTimeout(timer);
            el.classList.add('translate-x-2', 'opacity-0');
            setTimeout(() => el.remove(), 300);
        };
        const resume = () => {
            if (remaining <= 0) return dismiss();
            startedAt = Date.now();
            timer = setTimeout(dismiss, remaining);
        };
        const pause = () => {
            clearTimeout(timer);
            remaining -= Date.now() - startedAt;
        };

        el.addEventListener('mouseenter', pause);
        el.addEventListener('mouseleave', resume);
        el.addEventListener('click', dismiss);
        resume();
    };
})();

try {
    JSON.parse(document.getElementById('flash-messages')?.textContent || '[]')
        .forEach(([type, message]) => window.toast(message, type));
} catch (e) { /* malformed flash data: nothing to show */ }

// JSON requests with the CSRF token. Errors become a toast and a rejected promise.
window.api = async (method, url, data) => {
    const container = document.getElementById('toast-container');
    const response = await fetch(url, {
        method,
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: data === undefined ? undefined : JSON.stringify(data),
    }).catch(() => null);

    let body = null;
    try { body = await response?.json(); } catch (e) { body = null; }

    if (!response || !response.ok) {
        let message = container?.dataset.errorText;
        if (response?.status === 419) message = container?.dataset.expiredText;
        else if (body?.errors) message = Object.values(body.errors)[0]?.[0] ?? message;
        else if (response?.status === 429 || response?.status === 403) message = body?.message ?? message;
        window.toast(message, 'error');
        throw new Error(message);
    }

    return body ?? {};
};

// Confirmation modal for <form data-confirm="..."> and <button data-confirm="...">
(function () {
    const dialog = document.getElementById('confirm-dialog');
    if (!dialog) return;

    const title = dialog.querySelector('[data-confirm-title]');
    const body = dialog.querySelector('[data-confirm-body]');
    const ok = dialog.querySelector('[data-confirm-ok]');
    const defaults = { title: title.textContent, ok: ok.textContent, className: ok.className };
    let pending = null;

    const show = (message, options) => {
        body.textContent = message;
        title.textContent = options.title || defaults.title;
        ok.textContent = options.ok || defaults.ok;
        ok.className = defaults.className;
        if (options.variant === 'danger') {
            ok.classList.remove('bg-brand-600', 'hover:bg-brand-500');
            ok.classList.add('bg-red-600', 'hover:bg-red-500');
        }
        dialog.showModal();
    };

    const ask = (el) => {
        pending = el;
        show(el.dataset.confirm, { title: el.dataset.confirmTitle, ok: el.dataset.confirmOk, variant: el.dataset.confirmVariant });
    };

    // Promise-based use from scripts: window.confirmDialog(message, { title, ok, variant })
    window.confirmDialog = (message, options = {}) => new Promise((resolve) => {
        pending = resolve;
        show(message, options);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form || form.dataset.confirmed === '1') return;
        event.preventDefault();
        ask(form);
    }, true);

    document.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-confirm]');
        if (!button || button.form || button.dataset.confirmed === '1') return;
        event.preventDefault();
        event.stopImmediatePropagation();
        ask(button);
    }, true);

    ok.addEventListener('click', () => {
        const target = pending;
        pending = null;
        dialog.close();
        if (!target) return;
        if (typeof target === 'function') {
            target(true);
            return;
        }
        target.dataset.confirmed = '1';
        if (target.tagName === 'FORM') target.requestSubmit();
        else target.click();
        delete target.dataset.confirmed;
    });

    dialog.querySelector('[data-confirm-cancel]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        if (typeof pending === 'function') pending(false);
        pending = null;
    });
})();

// Floating action menus (fixed position, never clipped by scrolling containers)
(function () {
    const closeAll = () => {
        document.querySelectorAll('[data-actions-panel]:not(.hidden)').forEach((panel) => {
            panel.classList.add('hidden');
            panel.closest('[data-actions-menu]')?.querySelector('[data-actions-toggle]')?.setAttribute('aria-expanded', 'false');
        });
    };

    const open = (toggle, panel) => {
        const margin = 8;
        panel.classList.remove('hidden');
        const btn = toggle.getBoundingClientRect();
        const menu = panel.getBoundingClientRect();
        const left = Math.min(Math.max(btn.right - menu.width, margin), window.innerWidth - menu.width - margin);
        let top = btn.bottom + 4;
        if (top + menu.height > window.innerHeight - margin) top = Math.max(margin, btn.top - menu.height - 4);
        panel.style.left = `${left}px`;
        panel.style.top = `${top}px`;
        toggle.setAttribute('aria-expanded', 'true');
    };

    document.addEventListener('click', (event) => {
        const toggle = event.target.closest('[data-actions-toggle]');
        if (toggle) {
            event.preventDefault();
            event.stopPropagation();
            const panel = toggle.closest('[data-actions-menu]').querySelector('[data-actions-panel]');
            const wasOpen = !panel.classList.contains('hidden');
            closeAll();
            if (!wasOpen) open(toggle, panel);
            return;
        }
        closeAll();
    });

    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeAll(); });
    window.addEventListener('resize', closeAll);
    window.addEventListener('scroll', closeAll, true);
    window.closeActionMenus = closeAll;
})();

// Color pickers: preset swatches plus a native color input
document.querySelectorAll('[data-swatches]').forEach((root) => {
    const input = root.querySelector('input[type="color"]');
    const buttons = root.querySelectorAll('[data-swatch]');
    if (!input) return;

    const sync = () => {
        buttons.forEach((button) => {
            button.setAttribute('aria-pressed', button.dataset.swatch.toLowerCase() === input.value.toLowerCase() ? 'true' : 'false');
        });
        root.dispatchEvent(new CustomEvent('swatch:change', { bubbles: true, detail: { color: input.value } }));
    };

    buttons.forEach((button) => button.addEventListener('click', () => {
        input.value = button.dataset.swatch;
        sync();
    }));
    input.addEventListener('input', sync);
    sync();
});

// Project key suggested from the name until the user types one
document.querySelectorAll('[data-key-source]').forEach((source) => {
    const target = document.getElementById(source.dataset.keySource);
    if (!target) return;
    let touched = target.value !== '';

    const suggest = (name) => {
        const words = name.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase().split(/[^A-Z0-9]+/).filter(Boolean);
        let key = words.length > 1 ? words.slice(0, 4).map((w) => w[0]).join('') : (words[0] || '').slice(0, 4);
        return /^[A-Z][A-Z0-9]+$/.test(key) ? key : '';
    };

    target.addEventListener('input', () => {
        touched = target.value !== '';
        target.value = target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    });
    source.addEventListener('input', () => {
        if (!touched) target.value = suggest(source.value);
    });
});

// Palette picker: repaints the page while choosing, before saving
document.querySelectorAll('[data-palette-option]').forEach((input) => {
    input.addEventListener('change', () => {
        if (!input.checked || !input.dataset.preview) return;
        const shades = JSON.parse(input.dataset.shades);
        Object.entries(shades).forEach(([step, hex]) => {
            document.documentElement.style.setProperty(`--color-brand-${step}`, hex);
        });
    });
});

// In-page tabs: [data-tabs] with [data-tab="x"] buttons and [data-tab-panel="x"] panels
document.querySelectorAll('[data-tabs]').forEach((root) => {
    const tabs = root.querySelectorAll('[data-tab]');
    const panels = root.querySelectorAll('[data-tab-panel]');

    const select = (name) => {
        tabs.forEach((tab) => {
            const active = tab.dataset.tab === name;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.toggleAttribute('data-active', active);
        });
        panels.forEach((panel) => panel.classList.toggle('hidden', panel.dataset.tabPanel !== name));
    };

    tabs.forEach((tab) => tab.addEventListener('click', () => select(tab.dataset.tab)));
});

// Segmented controls: the active pill slides to the clicked option
document.querySelectorAll('[data-segmented]').forEach((group) => {
    const pill = document.createElement('span');
    pill.className = 'seg-pill seg-pill-still';
    pill.setAttribute('aria-hidden', 'true');
    group.prepend(pill);
    group.classList.add('seg-ready');

    const place = (tab, animate) => {
        if (!tab) {
            pill.hidden = true;
            return;
        }
        pill.hidden = false;
        pill.classList.toggle('seg-pill-still', !animate);
        pill.style.width = `${tab.offsetWidth}px`;
        pill.style.height = `${tab.offsetHeight}px`;
        pill.style.transform = `translate(${tab.offsetLeft}px, ${tab.offsetTop}px)`;
    };

    const placeActive = () => place(group.querySelector('[data-active], [aria-current]'), false);
    placeActive();
    document.fonts?.ready.then(placeActive);
    new ResizeObserver(placeActive).observe(group);

    group.addEventListener('click', (event) => {
        const tab = Array.from(group.children).find((el) => el !== pill && el.contains(event.target));
        if (tab) place(tab, true);
    });
});

// Searchable select: progressive enhancement of <select data-searchable>, single or multiple
(function () {
    const texts = {
        es: { search: 'Buscar...', empty: 'Sin resultados' },
        en: { search: 'Search...', empty: 'No results' },
    };
    const t = texts[document.documentElement.lang] || texts.en;
    const caret = '<svg class="ss-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>';

    const dotFor = (color) => {
        const dot = document.createElement('span');
        dot.className = 'ss-dot';
        dot.style.background = color;
        return dot;
    };

    // Options carry either a color dot or icon markup rendered by the server
    const markFor = ({ dot, icon }) => {
        if (icon) {
            const mark = document.createElement('span');
            mark.className = 'ss-dot ss-icon';
            mark.innerHTML = icon;
            return mark;
        }
        return dot ? dotFor(dot) : null;
    };

    const enhance = (select) => {
        if (select.dataset.ssReady) return;
        select.dataset.ssReady = '1';

        const root = document.createElement('div');
        root.className = select.multiple ? 'ss-root ss-multi' : 'ss-root';
        select.parentNode.insertBefore(root, select);
        root.appendChild(select);
        select.classList.add('ss-native');
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'ss-button';
        button.setAttribute('aria-haspopup', 'listbox');
        button.setAttribute('aria-expanded', 'false');
        if (select.id) {
            document.querySelector(`label[for="${select.id}"]`)?.addEventListener('click', (e) => { e.preventDefault(); button.click(); });
        }
        const value = document.createElement('span');
        value.className = 'ss-value';
        button.appendChild(value);
        button.insertAdjacentHTML('beforeend', caret);

        const panel = document.createElement('div');
        panel.className = 'ss-panel';
        panel.hidden = true;
        const search = document.createElement('input');
        search.type = 'text';
        search.className = 'ss-search';
        search.autocomplete = 'off';
        search.placeholder = t.search;
        const list = document.createElement('ul');
        list.className = 'ss-list';
        list.setAttribute('role', 'listbox');
        panel.append(search, list);
        root.append(button, panel);

        let active = -1;
        const multi = select.multiple;
        const options = () => Array.from(select.options).map((o) => ({ value: o.value, label: o.text, dot: o.dataset.dot || '', icon: o.dataset.icon || '', selected: o.selected }));

        const syncButton = () => {
            const selected = Array.from(select.selectedOptions);
            value.textContent = selected.length ? selected.map((o) => o.text).join(', ') : (select.dataset.placeholder || '');
            value.classList.toggle('ss-placeholder', !selected.length);
            button.querySelectorAll('.ss-dot, .ss-stack').forEach((el) => el.remove());
            const marks = selected.slice(0, 3).map((o) => markFor(o.dataset)).filter(Boolean);
            if (marks.length > 1) {
                const stack = document.createElement('span');
                stack.className = 'ss-stack';
                stack.append(...marks);
                button.insertBefore(stack, button.querySelector('.ss-caret'));
            } else if (marks.length) {
                button.insertBefore(marks[0], button.querySelector('.ss-caret'));
            }
        };

        const render = () => {
            const all = options();
            search.classList.toggle('is-hidden', all.length <= 8);
            const q = search.value.trim().toLowerCase();
            const matches = all.filter((o) => o.label.toLowerCase().includes(q));
            list.innerHTML = '';
            const keep = active;
            active = multi ? Math.min(Math.max(keep, 0), matches.length - 1) : matches.findIndex((o) => o.value === select.value);
            if (active < 0 && matches.length) active = 0;
            matches.forEach((o, i) => {
                const li = document.createElement('li');
                li.className = `ss-option${o.selected ? ' is-selected' : ''}${i === active ? ' is-active' : ''}`;
                li.textContent = o.label;
                const mark = markFor(o);
                if (mark) li.prepend(mark);
                li.dataset.value = o.value;
                li.setAttribute('role', 'option');
                li.setAttribute('aria-selected', o.selected ? 'true' : 'false');
                list.appendChild(li);
            });
            if (!matches.length) {
                const li = document.createElement('li');
                li.className = 'ss-empty';
                li.textContent = t.empty;
                list.appendChild(li);
            }
        };

        const paint = () => {
            const items = list.querySelectorAll('.ss-option');
            items.forEach((li, i) => li.classList.toggle('is-active', i === active));
            items[active]?.scrollIntoView({ block: 'nearest' });
        };

        const open = () => { panel.hidden = false; button.setAttribute('aria-expanded', 'true'); search.value = ''; active = -1; render(); search.focus(); };
        const close = () => { panel.hidden = true; button.setAttribute('aria-expanded', 'false'); };
        const choose = (val) => {
            if (multi) {
                const option = Array.from(select.options).find((o) => o.value === val);
                option.selected = !option.selected;
                select.dispatchEvent(new Event('change', { bubbles: true }));
                render();
                search.focus();
                return;
            }
            select.value = val;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            syncButton();
            close();
            button.focus();
        };

        button.addEventListener('click', () => (panel.hidden ? open() : close()));
        search.addEventListener('input', render);
        list.addEventListener('click', (e) => {
            const li = e.target.closest('.ss-option');
            if (li) choose(li.dataset.value);
        });
        list.addEventListener('mousemove', (e) => {
            const li = e.target.closest('.ss-option');
            if (!li) return;
            const i = Array.prototype.indexOf.call(list.querySelectorAll('.ss-option'), li);
            if (i !== active) { active = i; paint(); }
        });
        search.addEventListener('keydown', (e) => {
            const count = list.querySelectorAll('.ss-option').length;
            if (e.key === 'ArrowDown') { e.preventDefault(); active = Math.min(active + 1, count - 1); paint(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); active = Math.max(active - 1, 0); paint(); }
            else if (e.key === 'Enter') { e.preventDefault(); const li = list.querySelectorAll('.ss-option')[active]; if (li) choose(li.dataset.value); }
            else if (e.key === 'Escape') { e.preventDefault(); close(); button.focus(); }
        });
        document.addEventListener('click', (e) => { if (!root.contains(e.target)) close(); });
        select.addEventListener('change', syncButton);
        select.addEventListener('ss:sync', syncButton);
        syncButton();
    };

    document.querySelectorAll('select[data-searchable]').forEach(enhance);
})();

// Sidebar reordering with Pointer Events (mouse and touch). The server revalidates the order.
(function () {
    const nav = document.querySelector('[data-nav]');
    const toggle = document.querySelector('[data-nav-reorder]');
    if (!nav || !toggle) return;

    const bar = nav.querySelector('[data-nav-editbar]');
    const sections = () => Array.from(nav.querySelectorAll('[data-nav-section]'));
    const itemsOf = (section) => Array.from(section.querySelectorAll('[data-nav-item]'));

    const save = () => {
        const order = {};
        sections().forEach((s) => { order[s.dataset.navSection] = itemsOf(s).map((i) => i.dataset.navItem); });
        return window.api('PUT', nav.dataset.saveUrl, { order });
    };

    let editing = false;
    const setEditing = (on) => {
        editing = on;
        nav.classList.toggle('nav-reordering', on);
        bar.classList.toggle('hidden', !on);
    };

    toggle.addEventListener('click', () => {
        setEditing(true);
        toggle.closest('[data-dropdown-menu]')?.classList.add('hidden');
    });

    nav.querySelector('[data-nav-done]').addEventListener('click', () => {
        save().then(() => {
            setEditing(false);
            window.toast(nav.dataset.savedText, 'success');
        }).catch(() => {});
    });

    nav.querySelector('[data-nav-reset]').addEventListener('click', () => {
        window.api('DELETE', nav.dataset.resetUrl).then(() => window.location.reload()).catch(() => {});
    });

    nav.addEventListener('click', (event) => {
        if (editing && event.target.closest('[data-nav-item]')) event.preventDefault();
    });

    let drag = null;

    nav.addEventListener('pointerdown', (event) => {
        if (!editing || event.button > 0) return;
        const row = event.target.closest('[data-nav-item]');
        if (!row) return;

        event.preventDefault();
        row.setPointerCapture(event.pointerId);

        const box = row.getBoundingClientRect();
        const ghost = row.cloneNode(true);
        ghost.classList.add('is-ghost');
        ghost.style.width = `${box.width}px`;
        ghost.style.left = `${box.left}px`;
        ghost.style.top = `${box.top}px`;
        document.body.appendChild(ghost);
        row.classList.add('is-dragging');

        drag = { row, ghost, offsetY: event.clientY - box.top, section: row.parentNode };
    });

    nav.addEventListener('pointermove', (event) => {
        if (!drag) return;
        drag.ghost.style.top = `${event.clientY - drag.offsetY}px`;
        const before = itemsOf(drag.section).filter((el) => el !== drag.row).find((el) => {
            const box = el.getBoundingClientRect();
            return event.clientY < box.top + box.height / 2;
        });
        drag.section.insertBefore(drag.row, before ?? null);
    });

    const endDrag = () => {
        if (!drag) return;
        drag.ghost.remove();
        drag.row.classList.remove('is-dragging');
        drag = null;
    };

    nav.addEventListener('pointerup', endDrag);
    nav.addEventListener('pointercancel', endDrag);
})();
