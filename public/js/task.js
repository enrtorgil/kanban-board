// Task page: fields save on change, inline title, description and comment editors, subtasks,
// and a notice when someone else changes the task meanwhile.
(function () {
    const root = document.querySelector('[data-task]');
    if (!root) return;

    // Every save carries the version the page was drawn from; the server refuses it if the task moved on
    const stale = document.querySelector('[data-task-stale]');
    const showStale = () => { if (stale) stale.hidden = false; };
    stale?.querySelector('[data-task-reload]').addEventListener('click', () => window.location.reload());

    const save = (data) => window.api('PATCH', root.dataset.url, { ...data, version: Number(root.dataset.version) })
        .then((response) => {
            if (response.version) root.dataset.version = response.version;
            window.toast(response.message || root.dataset.savedText, 'success');
            return response;
        })
        .catch((error) => {
            if (error.status === 409) showStale();
            throw error;
        });

    let checking = false;
    const check = () => {
        if (checking || document.hidden || !stale?.hidden) return;
        checking = true;
        fetch(root.dataset.versionUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then((response) => {
                if (response.status === 404) showStale();
                return response.ok ? response.json() : null;
            })
            .then((data) => { if (data && data.version > Number(root.dataset.version)) showStale(); })
            .catch(() => {})
            .finally(() => { checking = false; });
    };
    setInterval(check, 15000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });

    // Sidebar fields
    root.querySelectorAll('[data-task-field]').forEach((field) => {
        let previous = field.value;
        field.addEventListener('change', () => {
            const value = field.value === '' ? null : field.value;
            save({ [field.dataset.taskField]: value })
                .then(() => {
                    previous = field.value;
                    if (field.dataset.taskField === 'status_id') window.location.reload();
                })
                .catch(() => {
                    field.value = previous;
                    field.dispatchEvent(new Event('ss:sync'));
                });
        });
    });

    // Title
    const title = root.querySelector('[data-task-title]');
    if (title) {
        let saved = title.value;
        const commit = () => {
            const value = title.value.replace(/\s+/g, ' ').trim();
            if (value === '' || value === saved) {
                title.value = saved;
                window.autosize?.(title);
                return;
            }
            save({ title: value }).then(() => {
                saved = value;
                title.value = value;
            }).catch(() => { title.value = saved; });
        };
        title.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                title.blur();
            } else if (event.key === 'Escape') {
                title.value = saved;
                title.blur();
            }
        });
        title.addEventListener('blur', commit);
    }

    // Assignees
    const assignees = root.querySelector('[data-task-assignees]');
    if (assignees) {
        const ids = () => Array.from(assignees.selectedOptions).map((o) => Number(o.value));
        let previous = ids();
        assignees.addEventListener('change', () => {
            save({ assignees: ids() })
                .then(() => { previous = ids(); })
                .catch(() => {
                    Array.from(assignees.options).forEach((o) => { o.selected = previous.includes(Number(o.value)); });
                    assignees.dispatchEvent(new Event('ss:sync'));
                });
        });
    }

    // Labels
    const chips = root.querySelector('[data-label-chips]');
    const empty = root.querySelector('[data-label-empty]');
    root.querySelectorAll('[data-task-label]').forEach((box) => {
        box.addEventListener('change', () => {
            const checked = Array.from(root.querySelectorAll('[data-task-label]:checked'));
            save({ labels: checked.map((b) => Number(b.value)) }).then(() => {
                chips.innerHTML = '';
                checked.forEach((b) => {
                    const chip = document.createElement('span');
                    chip.className = 'label-chip rounded px-1.5 py-0.5 text-[11px] font-semibold';
                    chip.style.setProperty('--label', b.dataset.color);
                    chip.textContent = b.dataset.name;
                    chips.appendChild(chip);
                });
                empty.classList.toggle('hidden', checked.length > 0);
            }).catch(() => { box.checked = !box.checked; });
        });
    });

    // Description editor
    const description = root.querySelector('[data-description]');
    if (description) {
        const view = description.querySelector('[data-description-view]');
        const form = description.querySelector('[data-description-form]');
        const textarea = form.querySelector('textarea');
        const original = textarea.value;
        const toggle = (editing) => {
            view.classList.toggle('hidden', editing);
            form.classList.toggle('hidden', !editing);
            description.querySelectorAll('[data-description-edit]').forEach((b) => { b.hidden = editing; });
            if (editing) {
                window.autosize?.(textarea);
                textarea.focus();
            }
        };
        description.addEventListener('click', (event) => {
            if (event.target.closest('[data-description-edit]')) toggle(true);
            if (event.target.closest('[data-description-cancel]')) {
                textarea.value = original;
                toggle(false);
            }
        });
        if (form.hasAttribute('data-open')) toggle(true);
    }

    // Comment editors
    document.addEventListener('click', (event) => {
        const comment = event.target.closest('[data-comment]');
        if (!comment) return;
        const edit = event.target.closest('[data-comment-edit]');
        const cancel = event.target.closest('[data-comment-cancel]');
        if (!edit && !cancel) return;
        comment.querySelector('[data-comment-view]').classList.toggle('hidden', Boolean(edit));
        comment.querySelector('[data-comment-form]').classList.toggle('hidden', !edit);
        if (edit) {
            const textarea = comment.querySelector('[data-comment-form] textarea');
            window.autosize?.(textarea);
            textarea.focus();
        }
    });

    // Subtasks
    const subtasks = root.querySelector('[data-subtasks]');
    if (subtasks) {
        const list = subtasks.querySelector('[data-subtasks-list]');
        const form = subtasks.querySelector('[data-subtasks-form]');

        const progress = () => {
            const all = list.querySelectorAll('[data-subtask]').length;
            const done = list.querySelectorAll('[data-subtask-done]:checked').length;
            subtasks.querySelector('[data-subtasks-count]').textContent = `${done}/${all}`;
            subtasks.querySelector('[data-subtasks-bar]').style.width = `${all ? Math.round(done / all * 100) : 0}%`;
        };

        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const input = form.querySelector('input[name="title"]');
            const value = input.value.trim();
            if (!value || form.dataset.busy) return;
            form.dataset.busy = '1';
            window.api('POST', subtasks.dataset.storeUrl, { title: value })
                .then((data) => {
                    const template = document.createElement('template');
                    template.innerHTML = data.html.trim();
                    list.appendChild(template.content.firstElementChild);
                    input.value = '';
                    input.focus();
                    progress();
                })
                .catch(() => {})
                .finally(() => { delete form.dataset.busy; });
        });

        list.addEventListener('change', (event) => {
            const row = event.target.closest('[data-subtask]');
            if (!row) return;
            if (event.target.matches('[data-subtask-done]')) {
                const box = event.target;
                progress();
                window.api('PATCH', row.dataset.url, { is_done: box.checked }).catch(() => {
                    box.checked = !box.checked;
                    progress();
                });
            } else if (event.target.matches('[data-subtask-title]')) {
                const input = event.target;
                const value = input.value.trim();
                if (!value) {
                    input.value = input.defaultValue;
                    return;
                }
                window.api('PATCH', row.dataset.url, { title: value })
                    .then(() => { input.defaultValue = value; })
                    .catch(() => { input.value = input.defaultValue; });
            }
        });

        list.addEventListener('keydown', (event) => {
            if (event.target.matches('[data-subtask-title]') && event.key === 'Enter') {
                event.preventDefault();
                event.target.blur();
            }
        });

        list.addEventListener('click', (event) => {
            const button = event.target.closest('[data-subtask-delete]');
            if (!button) return;
            const row = button.closest('[data-subtask]');
            window.api('DELETE', row.dataset.url).then(() => {
                row.remove();
                progress();
            }).catch(() => {});
        });
    }
})();
