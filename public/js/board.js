// Kanban board: drag and drop, quick add, filters, collapsible columns, the card menu (move, assign, delete)
// and live updates from other members.
(function () {
    const board = document.querySelector('[data-board]');
    if (!board) return;

    const editable = board.dataset.editable === '1';

    // Local changes in flight: a sync answer that started before one of them ends is dropped
    let busy = 0;
    let edits = 0;
    const send = (...args) => {
        busy++;
        return window.api(...args).finally(() => { busy--; edits++; });
    };

    const columns = () => Array.from(board.querySelectorAll('[data-column]'));
    const cardsOf = (column) => Array.from(column.querySelectorAll('[data-card]'));
    const listOf = (column) => column.querySelector('[data-column-cards]');
    const taskUrl = (number) => `${board.dataset.taskUrl}/${number}`;
    const fromHtml = (html) => {
        const template = document.createElement('template');
        template.innerHTML = html.trim();
        return template.content.firstElementChild;
    };

    // Columns fill the viewport below the board's top edge
    const fit = () => board.style.setProperty('--board-top', `${board.getBoundingClientRect().top + window.scrollY}px`);
    fit();
    window.addEventListener('resize', fit);

    // Count and WIP limit of a column
    const refresh = (column) => {
        const count = cardsOf(column).length;
        const wip = parseInt(column.dataset.wip, 10) || 0;
        column.querySelector('[data-column-count]').textContent = wip ? `${count} / ${wip}` : `${count}`;
        column.classList.toggle('is-over', wip > 0 && count > wip);
        const chip = document.querySelector(`[data-jump="${column.dataset.column}"] [data-jump-count]`);
        if (chip) chip.textContent = `${count}`;
    };
    columns().forEach(refresh);

    // Column chips on phones: jump to a column and follow the one in view
    const jump = document.querySelector('[data-board-jump]');
    if (jump) {
        const startOf = (column) => column.getBoundingClientRect().left - board.getBoundingClientRect().left + board.scrollLeft
            - parseFloat(getComputedStyle(board).paddingLeft);
        jump.addEventListener('click', (event) => {
            const chip = event.target.closest('[data-jump]');
            const column = chip && board.querySelector(`[data-column="${chip.dataset.jump}"]`);
            if (column) board.scrollTo({ left: startOf(column), behavior: 'smooth' });
        });
        let ticking = false;
        const follow = () => {
            ticking = false;
            const current = columns().reduce((best, column) => (
                Math.abs(startOf(column) - board.scrollLeft) < Math.abs(startOf(best) - board.scrollLeft) ? column : best
            ));
            jump.querySelectorAll('[data-jump]').forEach((chip) => {
                const on = chip.dataset.jump === current.dataset.column;
                if (on === (chip.getAttribute('aria-current') === 'true')) return;
                chip.setAttribute('aria-current', on ? 'true' : 'false');
                if (on) jump.scrollTo({ left: chip.offsetLeft - jump.clientWidth / 2 + chip.offsetWidth / 2, behavior: 'smooth' });
            });
        };
        board.addEventListener('scroll', () => {
            if (!ticking) { ticking = true; requestAnimationFrame(follow); }
        }, { passive: true });
        follow();
    }

    // Collapsed columns, remembered per project in this browser
    const collapseKey = `kanban:collapsed:${board.dataset.project}`;
    const collapsed = new Set(JSON.parse(localStorage.getItem(collapseKey) || '[]'));
    const setCollapsed = (column, on) => {
        column.classList.toggle('is-collapsed', on);
        if (on) collapsed.add(column.dataset.column);
        else collapsed.delete(column.dataset.column);
        localStorage.setItem(collapseKey, JSON.stringify([...collapsed]));
    };
    columns().forEach((column) => column.classList.toggle('is-collapsed', collapsed.has(column.dataset.column)));

    // Columns that do not fit fold on their own: the done column first, then empty ones.
    // Columns with open work never do, one always stays open, and a column opened by hand stays open.
    const autoFolded = new Set();
    const opened = new Set();
    const autoFold = () => {
        autoFolded.forEach((id) => board.querySelector(`[data-column="${id}"]`)?.classList.remove('is-collapsed'));
        autoFolded.clear();
        if (window.innerWidth < 640) return;
        const free = (column) => !collapsed.has(column.dataset.column) && !opened.has(column.dataset.column);
        const candidates = [
            ...columns().filter((c) => c.dataset.done === '1'),
            ...columns().filter((c) => c.dataset.done !== '1' && cardsOf(c).length === 0),
        ].filter(free);
        for (const column of candidates) {
            if (board.scrollWidth <= board.clientWidth + 1) break;
            if (columns().filter((c) => !c.classList.contains('is-collapsed')).length <= 1) break;
            column.classList.add('is-collapsed');
            autoFolded.add(column.dataset.column);
        }
    };
    autoFold();
    let foldFrame = null;
    window.addEventListener('resize', () => {
        cancelAnimationFrame(foldFrame);
        foldFrame = requestAnimationFrame(autoFold);
    });

    board.addEventListener('click', (event) => {
        const column = event.target.closest('[data-column]');
        if (!column) return;
        const id = column.dataset.column;
        if (event.target.closest('[data-column-collapse]')) {
            setCollapsed(column, !column.classList.contains('is-collapsed'));
        } else if (column.classList.contains('is-collapsed')) {
            setCollapsed(column, false);
        } else {
            return;
        }
        autoFolded.delete(id);
        if (column.classList.contains('is-collapsed')) opened.delete(id);
        else opened.add(id);
    });

    // Filters
    const filters = document.querySelector('[data-board-filters]');
    const state = { search: '', assignee: new Set(), priority: new Set(), due: new Set(), labels: new Set() };

    const active = () => state.search !== '' || ['assignee', 'priority', 'due', 'labels'].some((k) => state[k].size > 0);

    const assigneesOf = (card) => (card.dataset.assignees ? card.dataset.assignees.split(',') : []);

    const inDueBucket = (card, bucket) => {
        const due = card.dataset.due;
        const { today, weekEnd } = board.dataset;
        if (bucket === 'none') return !due;
        if (!due) return false;
        if (bucket === 'overdue') return due < today && card.dataset.done !== '1';
        if (bucket === 'today') return due === today;
        return due >= today && due <= weekEnd;
    };

    const matches = (card) => {
        if (state.search && !card.dataset.search.includes(state.search)) return false;
        if (state.assignee.size) {
            const ids = assigneesOf(card);
            if (!(ids.length ? ids.some((id) => state.assignee.has(id)) : state.assignee.has('none'))) return false;
        }
        if (state.priority.size && !state.priority.has(card.dataset.priority)) return false;
        if (state.due.size && ![...state.due].some((bucket) => inDueBucket(card, bucket))) return false;
        if (state.labels.size) {
            const labels = card.dataset.labels ? card.dataset.labels.split(',') : [];
            if (!labels.some((id) => state.labels.has(id))) return false;
        }
        return true;
    };

    const applyFilters = () => {
        let visible = 0;
        let total = 0;
        board.querySelectorAll('[data-card]').forEach((card) => {
            const show = matches(card);
            card.classList.toggle('hidden', !show);
            total++;
            if (show) visible++;
        });
        const clear = filters?.querySelector('[data-filter-clear]');
        if (clear) clear.hidden = !active();
        filters?.querySelectorAll('[data-filter-button]').forEach((button) => {
            const size = state[button.dataset.filterButton]?.size ?? 0;
            const badge = button.querySelector('[data-filter-count]');
            badge.textContent = size;
            badge.classList.toggle('hidden', size === 0);
        });
        document.querySelector('[data-board-empty]')?.classList.toggle('hidden', !(active() && total > 0 && visible === 0));
        board.classList.toggle('is-filtered', active());
    };

    filters?.addEventListener('input', (event) => {
        if (event.target.matches('[data-filter-search]')) {
            state.search = event.target.value.trim().toLowerCase();
            applyFilters();
        }
    });

    filters?.addEventListener('change', (event) => {
        const box = event.target.closest('[data-filter]');
        if (!box) return;
        const set = state[box.dataset.filter];
        if (box.checked) set.add(box.value);
        else set.delete(box.value);
        applyFilters();
    });

    filters?.addEventListener('click', (event) => {
        const avatar = event.target.closest('[data-filter-assignee]');
        if (avatar) {
            const id = avatar.dataset.filterAssignee;
            const on = !state.assignee.has(id);
            if (on) state.assignee.add(id);
            else state.assignee.delete(id);
            avatar.setAttribute('aria-pressed', on ? 'true' : 'false');
            applyFilters();
            return;
        }
        if (event.target.closest('[data-filter-clear]')) {
            state.search = '';
            ['assignee', 'priority', 'due', 'labels'].forEach((k) => state[k].clear());
            filters.querySelector('[data-filter-search]').value = '';
            filters.querySelectorAll('[data-filter]').forEach((box) => { box.checked = false; });
            filters.querySelectorAll('[data-filter-assignee]').forEach((a) => a.setAttribute('aria-pressed', 'false'));
            applyFilters();
        }
    });

    // Quick add at the bottom of a column
    const closeQuickAdd = (column) => {
        const form = column.querySelector('[data-quick-add]');
        form.classList.add('hidden');
        form.reset();
        column.querySelector('[data-quick-add-open]').classList.remove('hidden');
    };

    board.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-quick-add-open]');
        const cancel = event.target.closest('[data-quick-add-cancel]');
        const column = event.target.closest('[data-column]');
        if (opener) {
            board.querySelectorAll('[data-column]').forEach((c) => c !== column && closeQuickAdd(c));
            opener.classList.add('hidden');
            const form = column.querySelector('[data-quick-add]');
            form.classList.remove('hidden');
            form.querySelector('textarea').focus();
            listOf(column).scrollTop = listOf(column).scrollHeight;
        } else if (cancel) {
            closeQuickAdd(column);
        }
    });

    board.addEventListener('keydown', (event) => {
        const textarea = event.target.closest('[data-quick-add] textarea');
        if (!textarea) return;
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            textarea.form.requestSubmit();
        } else if (event.key === 'Escape') {
            closeQuickAdd(textarea.closest('[data-column]'));
        }
    });

    board.addEventListener('submit', (event) => {
        const form = event.target.closest('[data-quick-add]');
        if (!form) return;
        event.preventDefault();
        const column = form.closest('[data-column]');
        const textarea = form.querySelector('textarea');
        const title = textarea.value.trim();
        if (!title || form.dataset.busy) return;

        form.dataset.busy = '1';
        send('POST', board.dataset.storeUrl, { title, status_id: Number(column.dataset.column) })
            .then((data) => {
                const card = fromHtml(data.card);
                listOf(column).appendChild(card);
                if (!matches(card)) card.classList.add('hidden');
                refresh(column);
                textarea.value = '';
                textarea.focus();
                listOf(column).scrollTop = listOf(column).scrollHeight;
            })
            .catch(() => {})
            .finally(() => { delete form.dataset.busy; });
    });

    // Shared card menu
    const menu = document.getElementById('card-menu');
    let menuCard = null;

    const closeMenu = () => {
        if (!menu) return;
        menu.classList.add('hidden');
        menuCard = null;
    };

    let menuButton = null;

    const placeMenu = () => {
        const margin = 8;
        const btn = menuButton.getBoundingClientRect();
        const box = menu.getBoundingClientRect();
        const left = Math.min(Math.max(btn.right - box.width, margin), window.innerWidth - box.width - margin);
        let top = btn.bottom + 4;
        if (top + box.height > window.innerHeight - margin) top = Math.max(margin, btn.top - box.height - 4);
        menu.style.left = `${left}px`;
        menu.style.top = `${top}px`;
    };

    const showView = (name) => {
        menu.querySelectorAll('[data-card-view]').forEach((view) => { view.hidden = view.dataset.cardView !== name; });
        placeMenu();
    };

    const syncAssignees = (card) => {
        const ids = assigneesOf(card);
        menu.querySelectorAll('[data-card-assign]').forEach((item) => {
            const id = item.dataset.cardAssign;
            const on = id === '' ? ids.length === 0 : ids.includes(id);
            item.setAttribute('aria-checked', on ? 'true' : 'false');
            item.querySelector('[data-check]').hidden = !on;
        });
        menu.querySelector('[data-card-assignees]').textContent = ids.length > 1
            ? `${ids.length}`
            : (ids.length ? menu.querySelector(`[data-card-assign="${ids[0]}"] [data-name]`)?.textContent ?? '' : '');
    };

    const openMenu = (card, button) => {
        menuCard = card;
        menuButton = button;
        const current = card.closest('[data-column]').dataset.column;
        menu.querySelector('[data-card-open]').href = card.dataset.href;
        menu.querySelectorAll('[data-card-move]').forEach((item) => {
            item.disabled = item.dataset.cardMove === current;
            item.classList.toggle('opacity-40', item.disabled);
        });
        syncAssignees(card);
        menu.classList.remove('hidden');
        showView('main');
    };

    const moveViaMenu = (card, statusId) => {
        const from = card.closest('[data-column]');
        const to = board.querySelector(`[data-column="${statusId}"]`);
        send('PATCH', taskUrl(card.dataset.card), { status_id: Number(statusId) })
            .then((data) => {
                const fresh = fromHtml(data.card);
                card.remove();
                listOf(to).appendChild(fresh);
                if (!matches(fresh)) fresh.classList.add('hidden');
                refresh(from);
                refresh(to);
            })
            .catch(() => {});
    };

    const assignViaMenu = (card, contactId) => {
        const current = assigneesOf(card);
        if (contactId === '' && !current.length) return;
        const ids = contactId === ''
            ? []
            : (current.includes(contactId) ? current.filter((id) => id !== contactId) : [...current, contactId]);
        send('PATCH', taskUrl(card.dataset.card), { assignees: ids.map(Number) })
            .then((data) => {
                const fresh = fromHtml(data.card);
                card.replaceWith(fresh);
                if (!matches(fresh)) fresh.classList.add('hidden');
                if (menuCard === card) {
                    menuCard = fresh;
                    menuButton = fresh.querySelector('[data-card-menu]');
                    syncAssignees(fresh);
                }
            })
            .catch(() => {});
    };

    const deleteViaMenu = (card) => {
        window.confirmDialog(board.dataset.deleteConfirm, { variant: 'danger', ok: menu.querySelector('[data-card-delete]').textContent.trim() })
            .then((confirmed) => {
                if (!confirmed) return;
                const column = card.closest('[data-column]');
                send('DELETE', taskUrl(card.dataset.card))
                    .then((data) => {
                        card.remove();
                        refresh(column);
                        window.toast(data.message, 'success');
                    })
                    .catch(() => {});
            });
    };

    document.addEventListener('click', (event) => {
        if (!menu) return;
        const button = event.target.closest('[data-card-menu]');
        if (button) {
            event.preventDefault();
            const card = button.closest('[data-card]');
            if (menuCard === card) closeMenu();
            else openMenu(card, button);
            return;
        }
        if (!menuCard || !menu.contains(event.target)) {
            closeMenu();
            return;
        }
        const card = menuCard;
        const move = event.target.closest('[data-card-move]');
        const assign = event.target.closest('[data-card-assign]');
        const view = event.target.closest('[data-card-view-open]');
        if (view) {
            showView(view.dataset.cardViewOpen);
        } else if (move && !move.disabled) {
            closeMenu();
            moveViaMenu(card, move.dataset.cardMove);
        } else if (assign) {
            assignViaMenu(card, assign.dataset.cardAssign);
        } else if (event.target.closest('[data-card-delete]')) {
            closeMenu();
            deleteViaMenu(card);
        }
    });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeMenu(); });
    window.addEventListener('resize', closeMenu);
    board.addEventListener('scroll', closeMenu, true);

    // A click on the card body opens the task
    let suppressClick = false;
    board.addEventListener('click', (event) => {
        if (suppressClick) {
            event.preventDefault();
            event.stopPropagation();
            return;
        }
        if (event.target.closest('a, button, input, textarea, form')) return;
        const card = event.target.closest('[data-card]');
        if (card) window.location.href = card.dataset.href;
    }, true);

    // Drag and drop: mouse starts after a few pixels, touch after a long press so swiping still scrolls
    let pending = null;
    let drag = null;

    const startDrag = (card, x, y) => {
        const box = card.getBoundingClientRect();
        const ghost = card.cloneNode(true);
        ghost.classList.add('is-ghost');
        ghost.style.width = `${box.width}px`;
        ghost.style.left = '0px';
        ghost.style.top = '0px';
        document.body.appendChild(ghost);

        card.style.height = `${box.height}px`;
        card.classList.add('is-placeholder');
        document.body.classList.add('is-dragging-card');
        closeMenu();

        drag = {
            card,
            ghost,
            dx: x - box.left,
            dy: y - box.top,
            x,
            y,
            origin: { column: card.closest('[data-column]'), next: card.nextElementSibling },
            frame: null,
            target: null,
        };
        moveGhost();
        drag.frame = requestAnimationFrame(autoScroll);
    };

    const moveGhost = () => {
        drag.ghost.style.transform = `translate(${drag.x - drag.dx}px, ${drag.y - drag.dy}px) rotate(2deg) scale(1.03)`;
    };

    // Nearest column, so the gaps between columns still count
    const columnAt = (x) => {
        let best = null;
        let distance = Infinity;
        columns().forEach((column) => {
            const box = column.getBoundingClientRect();
            const d = x < box.left ? box.left - x : x > box.right ? x - box.right : 0;
            if (d < distance) { distance = d; best = column; }
        });
        return distance < 120 ? best : null;
    };

    // Other cards slide into their new place instead of jumping
    const slide = (lists, change) => {
        const cards = lists.flatMap((list) => Array.from(list.children)).filter((c) => c !== drag.card);
        const first = new Map(cards.map((c) => [c, c.getBoundingClientRect().top]));
        change();
        cards.forEach((c) => {
            const dy = first.get(c) - c.getBoundingClientRect().top;
            if (!dy) return;
            c.style.transition = 'none';
            c.style.transform = `translateY(${dy}px)`;
            requestAnimationFrame(() => {
                c.style.transition = 'transform 180ms cubic-bezier(0.2, 0, 0, 1)';
                c.style.transform = '';
            });
        });
    };

    // Midpoints come from the layout position, so a card still sliding does not flicker the target
    const layoutMiddle = (card, list) => list.getBoundingClientRect().top + card.offsetTop - list.scrollTop + card.offsetHeight / 2;

    const target = (column) => {
        if (drag.target === column) return;
        drag.target?.classList.remove('is-drop-target');
        column?.classList.add('is-drop-target');
        drag.target = column;
    };

    const place = () => {
        const column = columnAt(drag.x);
        target(column);
        if (!column) return;
        const list = listOf(column);
        const from = drag.card.parentNode;
        let before = null;
        if (!column.classList.contains('is-collapsed')) {
            before = cardsOf(column).filter((c) => c !== drag.card && !c.classList.contains('hidden'))
                .find((c) => drag.y < layoutMiddle(c, list)) ?? null;
        }
        if (from === list && (before ? drag.card.nextElementSibling === before : list.lastElementChild === drag.card)) return;
        slide(from === list ? [list] : [from, list], () => list.insertBefore(drag.card, before));
    };

    const autoScroll = () => {
        if (!drag) return;
        const edge = 60;
        const box = board.getBoundingClientRect();
        if (drag.x < box.left + edge) board.scrollLeft -= Math.ceil((box.left + edge - drag.x) / 4);
        else if (drag.x > box.right - edge) board.scrollLeft += Math.ceil((drag.x - box.right + edge) / 4);

        const column = columnAt(drag.x);
        if (column) {
            const list = listOf(column);
            const lb = list.getBoundingClientRect();
            if (drag.y < lb.top + edge && drag.y > lb.top - edge) list.scrollTop -= Math.ceil((lb.top + edge - drag.y) / 4);
            else if (drag.y > lb.bottom - edge && drag.y < lb.bottom + edge) list.scrollTop += Math.ceil((drag.y - lb.bottom + edge) / 4);
        }
        place();
        drag.frame = requestAnimationFrame(autoScroll);
    };

    const finishDrag = (cancelled) => {
        if (!drag) return;
        const { card, ghost, origin, frame } = drag;
        cancelAnimationFrame(frame);
        target(null);
        ghost.remove();
        card.classList.remove('is-placeholder');
        card.style.height = '';
        board.querySelectorAll('[data-card]').forEach((c) => { c.style.transition = ''; c.style.transform = ''; });
        document.body.classList.remove('is-dragging-card');
        drag = null;

        suppressClick = true;
        setTimeout(() => { suppressClick = false; }, 0);

        const restore = () => {
            listOf(origin.column).insertBefore(card, origin.next && origin.next.parentNode === listOf(origin.column) ? origin.next : null);
            columns().forEach(refresh);
        };

        if (cancelled) {
            restore();
            return;
        }

        const column = card.closest('[data-column]');
        if (column === origin.column && card.nextElementSibling === origin.next) return;

        refresh(origin.column);
        refresh(column);

        send('POST', board.dataset.moveUrl, {
            task: Number(card.dataset.card),
            status_id: Number(column.dataset.column),
            order: cardsOf(column).map((c) => Number(c.dataset.card)),
        })
            .then((data) => {
                card.dataset.done = data.done ? '1' : '0';
                card.dataset.version = data.version;
            })
            .catch(restore);
    };

    board.addEventListener('pointerdown', (event) => {
        if (!editable || event.button > 0 || drag) return;
        const card = event.target.closest('[data-card]');
        if (!card || event.target.closest('button, input, textarea')) return;

        pending = { card, x: event.clientX, y: event.clientY, id: event.pointerId, touch: event.pointerType !== 'mouse', timer: null };
        if (pending.touch) {
            pending.timer = setTimeout(() => {
                if (!pending) return;
                navigator.vibrate?.(15);
                startDrag(pending.card, pending.x, pending.y);
                pending = null;
            }, 280);
        }
    });

    document.addEventListener('pointermove', (event) => {
        if (pending && event.pointerId === pending.id) {
            const distance = Math.hypot(event.clientX - pending.x, event.clientY - pending.y);
            if (pending.touch) {
                if (distance > 8) {
                    clearTimeout(pending.timer);
                    pending = null;
                }
            } else if (distance > 5) {
                startDrag(pending.card, pending.x, pending.y);
                pending = null;
            }
        }
        if (drag) {
            drag.x = event.clientX;
            drag.y = event.clientY;
            moveGhost();
        }
    });

    const release = (cancelled) => () => {
        if (pending) {
            clearTimeout(pending.timer);
            pending = null;
        }
        finishDrag(cancelled);
    };
    document.addEventListener('pointerup', release(false));
    document.addEventListener('pointercancel', release(true));
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && drag) finishDrag(true); });

    // While dragging on touch screens the page must not scroll or open the context menu
    document.addEventListener('touchmove', (event) => { if (drag) event.preventDefault(); }, { passive: false });
    board.addEventListener('contextmenu', (event) => { if (drag || pending?.touch) event.preventDefault(); });
    board.addEventListener('dragstart', (event) => event.preventDefault());

    // Live updates: every few seconds the board asks what changed since the last look and redraws only that.
    // A change to columns, labels or people reloads the page instead.
    const known = new Map();
    let since = Number(board.dataset.since) || 0;
    let syncing = false;

    const idle = () => !drag && !pending && !busy && !menuCard && !document.hidden && !document.querySelector('dialog[open]');

    const apply = (data) => {
        let missing = false;
        const wantedAll = new Set();
        columns().forEach((column) => {
            const list = listOf(column);
            const wanted = (data.columns[column.dataset.column] || []).map(String);
            const cards = [];
            wanted.forEach((number) => {
                wantedAll.add(number);
                let card = board.querySelector(`[data-card="${number}"]`);
                const html = data.cards[number];
                if (html !== undefined && known.get(number) !== html) {
                    known.set(number, html);
                    const fresh = fromHtml(html);
                    const changed = !card || card.dataset.version !== fresh.dataset.version;
                    if (card) card.replaceWith(fresh);
                    card = fresh;
                    if (changed) {
                        card.classList.add('is-fresh');
                        card.addEventListener('animationend', () => card.classList.remove('is-fresh'), { once: true });
                    }
                }
                if (card) cards.push(card);
                else missing = true;
            });
            const current = cardsOf(column);
            if (cards.length !== current.length || cards.some((card, i) => card !== current[i])) {
                cards.forEach((card) => list.appendChild(card));
            }
        });
        board.querySelectorAll('[data-card]').forEach((card) => {
            if (!wantedAll.has(card.dataset.card)) card.remove();
        });
        applyFilters();
        columns().forEach(refresh);
        return !missing;
    };

    const sync = () => {
        if (syncing || !idle()) return;
        syncing = true;
        const mark = edits;
        fetch(`${board.dataset.syncUrl}?since=${since}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then((response) => {
                if ([401, 403, 404, 419].includes(response.status)) window.location.reload();
                return response.ok ? response.json() : Promise.reject(new Error(String(response.status)));
            })
            .then((data) => {
                if (data.structure !== board.dataset.structure) {
                    if (idle()) window.location.reload();
                    return;
                }
                if (mark !== edits || !idle()) return;
                since = apply(data) ? data.now : 0;
            })
            .catch(() => {})
            .finally(() => { syncing = false; });
    };

    setInterval(sync, 12000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) sync(); });
})();
