// Lists reordered by dragging a row (with the mouse) or its [data-sortable-handle]; the new order is sent as { order: [ids] } to data-url
document.querySelectorAll('[data-sortable]').forEach((list) => {
    const items = () => Array.from(list.querySelectorAll('[data-sortable-item]'));
    let drag = null;

    list.addEventListener('pointerdown', (event) => {
        const row = event.target.closest('[data-sortable-item]');
        const onHandle = event.target.closest('[data-sortable-handle]');
        if (!row || event.button > 0 || event.target.closest('button, a, input')) return;
        if (!onHandle && event.pointerType !== 'mouse') return;
        const handle = onHandle ?? row;

        event.preventDefault();
        handle.setPointerCapture(event.pointerId);

        const box = row.getBoundingClientRect();
        const ghost = row.cloneNode(true);
        ghost.classList.add('is-ghost');
        ghost.style.width = `${box.width}px`;
        ghost.style.left = `${box.left}px`;
        ghost.style.top = `${box.top}px`;
        document.body.appendChild(ghost);
        row.classList.add('is-dragging');

        drag = { row, ghost, handle, offsetY: event.clientY - box.top, before: items().map((i) => i.dataset.sortableItem).join() };
    });

    list.addEventListener('pointermove', (event) => {
        if (!drag) return;
        drag.ghost.style.top = `${event.clientY - drag.offsetY}px`;
        const before = items().filter((el) => el !== drag.row).find((el) => {
            const box = el.getBoundingClientRect();
            return event.clientY < box.top + box.height / 2;
        });
        list.insertBefore(drag.row, before ?? null);
    });

    const end = () => {
        if (!drag) return;
        drag.ghost.remove();
        drag.row.classList.remove('is-dragging');
        const order = items().map((i) => i.dataset.sortableItem);
        const changed = order.join() !== drag.before;
        drag = null;

        if (changed) {
            window.api('PUT', list.dataset.url, { order: order.map(Number) })
                .then(() => window.toast(list.dataset.savedText, 'success'))
                .catch(() => window.location.reload());
        }
    };

    list.addEventListener('pointerup', end);
    list.addEventListener('pointercancel', end);
});
