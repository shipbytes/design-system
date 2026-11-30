/*
 * dsTreegrid: a ds::table with `tree`, after the WAI-ARIA treegrid pattern,
 * rows focused (not cells).
 *
 *   x-data="dsTreegrid()"
 *
 * The rows are flat table rows in display order, rendered complete by PHP
 * (Support\TreeGrid): tr[data-ds-treegrid-row] with aria-level, -setsize and
 * -posinset counted, aria-expanded on a row with rows under it, and
 * `data-ds-row-hidden` on every row under a closed one. A row's children are
 * the rows after it one level deeper, up to the next row at its own level or
 * above. Nothing here adds a class: hiding is the view's variant on that
 * attribute, and the chevron reads aria-expanded.
 *
 * The keys are the tree's (shared/tree-nav.js), on the rows: one tab stop,
 * Up and Down, Right and Left to open, close and move in and out, Home, End,
 * type-ahead on the first cell's words. Enter follows the row's first link,
 * or opens and closes a row that has none. Links and buttons in the cells are
 * their own Tab stops and keep their own keys.
 *
 * Closing a row hides everything under it and leaves each row's own
 * aria-expanded alone, so opening it again brings back what was open inside.
 * Opening or closing dispatches `expand` or `collapse` from the row,
 * bubbling, with `{ id }`: the row's id, for a host that loads children.
 * The scope exposes nothing.
 */

import { treeNav } from '../shared/tree-nav.js';

export function treegrid(Alpine) {
    Alpine.data('dsTreegrid', () => {
        let teardown = null;

        return {
            init() {
                teardown = wire(this.$el);
            },

            destroy() {
                teardown?.();
            },
        };
    });
}

function wire(root) {
    const mine = (el) => el.closest('[data-ds-treegrid]') === root;
    const rows = () => [...root.querySelectorAll('tr[data-ds-treegrid-row]')].filter(mine);
    const level = (row) => Number(row.getAttribute('aria-level')) || 1;
    const isParent = (row) => row.hasAttribute('aria-expanded');
    const isOpen = (row) => row.getAttribute('aria-expanded') === 'true';

    function below(row, all = rows()) {
        const out = [];
        for (let i = all.indexOf(row) + 1; i < all.length && level(all[i]) > level(row); i++) out.push(all[i]);
        return out;
    }

    function parentOf(row) {
        const all = rows();
        for (let i = all.indexOf(row) - 1; i >= 0; i--) if (level(all[i]) < level(row)) return all[i];
        return null;
    }

    const childrenOf = (row) => below(row).filter((r) => level(r) === level(row) + 1);

    function setOpen(row, open) {
        if (!isParent(row) || isOpen(row) === open) return;
        row.setAttribute('aria-expanded', open ? 'true' : 'false');

        // The levels of the closed rows above the one being looked at.
        const closed = open ? [] : [level(row)];
        const under = below(row);
        for (const r of under) {
            while (closed.length && closed[closed.length - 1] >= level(r)) closed.pop();
            r.toggleAttribute('data-ds-row-hidden', closed.length > 0);
            if (isParent(r) && !isOpen(r)) closed.push(level(r));
        }

        if (!open && under.some((r) => r.contains(document.activeElement))) nav.focus(row);
        if (!open && under.includes(nav.stop())) nav.settle(row);

        row.dispatchEvent(new CustomEvent(open ? 'expand' : 'collapse', { bubbles: true, detail: { id: row.id || null } }));
    }

    function onClick(event) {
        const row = event.target.closest?.('tr[data-ds-treegrid-row]');
        if (!row || !mine(row)) return;
        nav.settle(row);
        if (event.target.closest('[data-ds-treegrid-toggle]')) setOpen(row, !isOpen(row));
    }

    const nav = treeNav(root, {
        // The row a control in a cell sits in, too: focusing that control
        // makes its row the stop, so Shift+Tab from it lands on the row.
        rowOf: (el) => {
            const row = el.closest?.('tr[data-ds-treegrid-row]');
            return row && mine(row) ? row : null;
        },
        rows,
        showing: (row) => !row.hasAttribute('data-ds-row-hidden'),
        isParent,
        isOpen,
        setOpen,
        parentOf,
        childrenOf,
        siblingsOf: (row) => {
            const parent = parentOf(row);
            return parent ? childrenOf(parent) : rows().filter((r) => level(r) === 1);
        },
        label: (row) => (row.cells[0]?.textContent ?? '').trim().toLowerCase(),
        initial: () => null,
        activate: (row, key) => {
            if (key !== 'Enter') return false;
            const link = row.querySelector('a[href]');
            if (link) link.click();
            else if (isParent(row)) setOpen(row, !isOpen(row));
            return Boolean(link) || isParent(row);
        },
    });

    root.addEventListener('click', onClick);

    return () => {
        nav.teardown();
        root.removeEventListener('click', onClick);
    };
}
