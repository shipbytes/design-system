/*
 * x-ds-indeterminate and x-ds-check-all: a checkbox's mixed state, and a
 * box that sets the boxes under it.
 *
 *   x-ds-indeterminate   on a checkbox: the server says it is mixed
 *
 * HTML has no indeterminate attribute; it is a DOM property. ds::checkbox
 * renders this directive when `indeterminate` is set, and it sets the
 * property. A Livewire morph that drops the attribute (the server no longer
 * says mixed) runs the cleanup, which clears it, and one that adds it sets
 * it again, so the mark follows the server either way. With no script the
 * box shows unchecked, which is what it posts and what a screen reader says.
 *
 *   x-ds-check-all       on a container (ds::checkbox-group's fieldset, a
 *                        table's tbody)
 *     [data-ds-check-all="key"]    the box that sets the others
 *     [data-ds-check-item="key"]   the boxes it sets
 *
 * The key pairs them, so one container can hold several sets (a column per
 * role); "" is fine for one. Pressing the all box sets every enabled item to
 * it (a disabled one is left, and not counted); any item's change makes the
 * all box checked, unchecked or mixed. A form reset puts the items back
 * natively; the all box is worked out again after it. Items set here dispatch nothing: the all box's own change, which
 * bubbles past this container on its way to the form, is the one event, so
 * a save bar listening on the form compares the boxes as they are left.
 *
 * Elements marked data-ds-check-all-hidden are shown once this runs: an all
 * box that does nothing without the script is not drawn without it.
 *
 * ENHANCEMENTS (test-js.mjs): without them each box still posts as checked.
 */
export function checkAll(Alpine) {
    Alpine.directive('ds-indeterminate', (el, _directive, { cleanup }) => {
        el.indeterminate = true;
        cleanup(() => {
            el.indeterminate = false;
        });
    });

    Alpine.directive('ds-check-all', (el, _directive, { cleanup }) => {
        // A disabled box is left as it is, and does not count: the all box says
        // what it can set.
        const items = (key) => [...el.querySelectorAll('[data-ds-check-item]')].filter((b) => b.dataset.dsCheckItem === key && !b.disabled);

        const recount = (all) => {
            const boxes = items(all.dataset.dsCheckAll);
            const on = boxes.filter((b) => b.checked).length;
            all.checked = boxes.length > 0 && on === boxes.length;
            all.indeterminate = on > 0 && on < boxes.length;
        };
        const recountAll = () => el.querySelectorAll('[data-ds-check-all]').forEach((all) => {
            if (!all.disabled) recount(all);
        });

        const change = (event) => {
            const box = event.target;
            if (box.matches?.('[data-ds-check-all]')) {
                items(box.dataset.dsCheckAll).forEach((b) => { b.checked = box.checked; });
                recount(box);
            } else if (box.matches?.('[data-ds-check-item]')) {
                el.querySelectorAll('[data-ds-check-all]').forEach((all) => {
                    if (all.dataset.dsCheckAll === box.dataset.dsCheckItem && !all.disabled) recount(all);
                });
            }
        };
        const reset = () => setTimeout(recountAll);
        const form = el.closest('form');

        el.addEventListener('change', change);
        form?.addEventListener('reset', reset);
        el.querySelectorAll('[data-ds-check-all-hidden]').forEach((h) => { h.hidden = false; });
        recountAll();

        cleanup(() => {
            el.removeEventListener('change', change);
            form?.removeEventListener('reset', reset);
        });
    });
}
