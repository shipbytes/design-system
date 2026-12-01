/*
 * Row selection, behind ds::table's `selectable` and ds::selection-bar.
 *
 *   x-data="dsRowSelect"                       on the table element
 *   x-data="dsSelectionBar({ for: 'id' })"     on the bar
 *
 * The markup is the components', rendered complete by PHP: every row's box
 * is a real checkbox marked data-ds-select-row, posting `selected[]` with
 * its value, checked from the server; the header's select-all box is marked
 * data-ds-select-all and sits in a wrapper rendered `hidden`, since without
 * a script it could do nothing. With no script the table is a column of
 * checkboxes in a form.
 *
 * dsRowSelect shows the select-all box and keeps it checked, mixed
 * (indeterminate) or clear; a press on it sets every row; Shift with a
 * press sets the run of rows from the last one pressed, and so does
 * Shift+Space on a focused box (the click a key makes carries no Shift in
 * every browser, so the key is remembered until its click arrives). Every box it
 * changes gets a native `change` (an Event, never a CustomEvent, whose
 * detail x-model would take as the value), so wire:model / x-model follow.
 *
 * dsSelectionBar counts the checked rows inside the element `for` names
 * (else the form it is in), writes the count into data-ds-selection-count
 * from its data-ds-template, puts the same words into its polite status a
 * moment after the reader stops pressing, hides itself at none
 * (data-ds-selection="none") and empties the boxes on Clear. With `total`,
 * once every row on the page is checked it offers "Select all N": pressed,
 * it enables the hidden data-ds-selection-all-input, so the form posts it,
 * rewrites the count from data-ds-all-template and dispatches `select-all`;
 * any later change takes it back. Both scopes expose nothing.
 */
const fire = (box) => box.dispatchEvent(new Event('change', { bubbles: true }));

export function selection(Alpine) {
    Alpine.data('dsRowSelect', () => {
        let teardown = null;

        return {
            init() {
                teardown = rows(this.$el);
            },

            destroy() {
                teardown?.();
            },
        };
    });

    Alpine.data('dsSelectionBar', (options = {}) => {
        let teardown = null;

        return {
            init() {
                teardown = bar(this.$el, options);
            },

            destroy() {
                teardown?.();
            },
        };
    });
}

function rows(table) {
    const own = (el) => el.closest('table') === table;
    const boxes = () => [...table.querySelectorAll('[data-ds-select-row]')].filter((box) => own(box) && !box.disabled);
    const all = [...table.querySelectorAll('[data-ds-select-all]')].find(own) ?? null;
    let last = null;
    let shiftSpace = false;

    all?.closest('[data-ds-select-all-wrap]')?.removeAttribute('hidden');

    function sync() {
        if (!all) return;
        const list = boxes();
        const on = list.filter((box) => box.checked).length;
        all.checked = on > 0 && on === list.length;
        all.indeterminate = on > 0 && on < list.length;
    }

    function set(list, checked) {
        for (const box of list) {
            if (box.checked === checked) continue;
            box.checked = checked;
            fire(box);
        }
    }

    function onClick(event) {
        const box = event.target;
        if (!(box instanceof HTMLInputElement) || !own(box)) return;
        if (box === all) {
            set(boxes(), all.checked);
            last = null;
        } else if (box.hasAttribute('data-ds-select-row')) {
            const list = boxes();
            if ((event.shiftKey || shiftSpace) && last && list.includes(last) && last !== box) {
                const [a, b] = [list.indexOf(last), list.indexOf(box)].sort((x, y) => x - y);
                set(list.slice(a, b + 1).filter((other) => other !== box), box.checked);
            }
            last = box;
        }
        shiftSpace = false;
        sync();
    }

    const onKey = (event) => {
        shiftSpace = event.type === 'keydown' && event.key === ' ' && event.shiftKey && event.target.matches?.('[data-ds-select-row]');
    };

    const onChange = (event) => {
        if (event.target !== all) sync();
    };

    table.addEventListener('click', onClick);
    table.addEventListener('change', onChange);
    table.addEventListener('keydown', onKey);
    sync();

    return () => {
        table.removeEventListener('click', onClick);
        table.removeEventListener('change', onChange);
        table.removeEventListener('keydown', onKey);
    };
}

function bar(root, options) {
    const own = (selector) => root.querySelector(selector);
    const target = (options.for && document.getElementById(options.for)) || root.closest('form') || root.parentElement;
    const words = own('[data-ds-selection-count]');
    const status = own('[data-ds-selection-status]');
    const clear = own('[data-ds-selection-clear]');
    const everything = own('[data-ds-selection-all]');
    const input = own('[data-ds-selection-all-input]');
    const total = Number(options.total) || 0;
    let wide = false;
    let timer = 0;

    const boxes = () => [...target.querySelectorAll('[data-ds-select-row]')].filter((box) => !box.disabled);
    const fill = (template, n) => (template ?? '').replace(':count', n).replace(':total', total);

    function draw(announce) {
        const list = boxes();
        const on = list.filter((box) => box.checked).length;
        const text = wide ? fill(words?.dataset.dsAllTemplate, on) : fill(words?.dataset.dsTemplate, on);
        if (words) words.textContent = text;
        root.dataset.dsSelection = on ? 'some' : 'none';
        if (everything) everything.hidden = wide || !(total > on && on > 0 && on === list.length);
        if (input) input.disabled = !wide;
        if (!announce || !status) return;
        clearTimeout(timer);
        timer = setTimeout(() => (status.textContent = on ? text : ''), 400);
    }

    function onChange(event) {
        if (!event.target.matches?.('[data-ds-select-row], [data-ds-select-all]')) return;
        wide = false;
        draw(true);
    }

    function onClick(event) {
        if (clear && clear.contains(event.target)) {
            wide = false;
            for (const box of boxes()) {
                if (!box.checked) continue;
                box.checked = false;
                fire(box);
            }
            draw(true);
            // The bar is about to hide with focus in it.
            (target.querySelector('[data-ds-select-all]:not([disabled])') ?? boxes()[0])?.focus();
        } else if (everything && everything.contains(event.target)) {
            wide = true;
            draw(true);
            root.dispatchEvent(new CustomEvent('select-all', { bubbles: true, detail: { total } }));
            // The button just hid with focus on it.
            clear?.focus();
        }
    }

    clear?.removeAttribute('hidden');
    target.addEventListener('change', onChange);
    root.addEventListener('click', onClick);
    draw(false);

    return () => {
        clearTimeout(timer);
        target.removeEventListener('change', onChange);
        root.removeEventListener('click', onClick);
    };
}
