/*
 * The keyboard of a tree: one tab stop kept where the reader last was, and
 * the keys of the WAI-ARIA tree pattern. dsTree, dsTreegrid and dsJsonView
 * walk their rows through it, each describing its own structure: nested
 * lists, flat table rows by level, native details. Registers nothing.
 *
 *   const nav = treeNav(root, {
 *       rowOf: (el) => row | null,     the row an event target is, or null
 *       rows: () => [...],             every row, in reading order
 *       showing: (row) => bool,        not inside anything closed
 *       isParent, isOpen: (row) => bool
 *       setOpen: (row, open) => {},
 *       parentOf: (row) => row | null,
 *       childrenOf: (row) => [...],
 *       siblingsOf: (row) => [...],    the row's own level, itself included
 *       label: (row) => string,        lower case, for type-ahead
 *       initial: (rows) => row | null, the stop before the reader moves it
 *       activate: (row, key) => bool,  Enter or Space; true if it was used
 *   });
 *   nav.settle(row?), nav.focus(row), nav.teardown()
 *
 *   Down / Up        the next or previous row showing
 *   Right            a closed parent opens; an open one moves to its first child
 *   Left             an open parent closes; anything else moves to its parent
 *                    (the two swap on a right-to-left page)
 *   Home / End       the first and last rows showing
 *   a letter         the next row whose words start with it; typed quickly,
 *                    the letters run together
 *   *                opens every parent beside this one
 *   Enter / Space    whatever `activate` makes of them
 *
 * Keys pressed on a control inside a row (a link in a cell) are the
 * control's: only a key on the row itself is read.
 */

const TYPE_AHEAD_FOR = 500;

export function treeNav(root, m) {
    let stop = null;
    let typed = '';
    let typedAt = 0;

    const shown = () => m.rows().filter(m.showing);

    function settle(preferred = null) {
        const all = m.rows();
        let next = preferred ?? stop;
        if (!next || !all.includes(next)) next = m.initial(all) ?? all.find(m.showing) ?? null;
        // A stop inside a closed parent moves up to the nearest one showing.
        while (next && !m.showing(next)) next = m.parentOf(next) ?? all.find(m.showing) ?? null;

        stop = next;
        for (const row of all) {
            const want = row === stop ? '0' : '-1';
            // Written only when it differs: an observer may hear every write.
            if (row.getAttribute('tabindex') !== want) row.setAttribute('tabindex', want);
        }
    }

    function focus(row) {
        if (!row) return;
        settle(row);
        row.focus();
    }

    function step(row, by) {
        const list = shown();
        return list[list.indexOf(row) + by] ?? null;
    }

    function typeAhead(row, key) {
        const now = Date.now();
        typed = now - typedAt > TYPE_AHEAD_FOR ? key : typed + key;
        typedAt = now;

        // The same letter again cycles through the rows that start with it.
        const same = [...typed].every((c) => c === typed[0]);
        const wanted = same ? typed[0] : typed;
        const list = shown();
        const at = list.indexOf(row);
        const from = same || typed.length === 1 ? at + 1 : at;
        const order = [...list.slice(from), ...list.slice(0, from)];
        return order.find((r) => m.label(r).startsWith(wanted)) ?? null;
    }

    function onKeyDown(event) {
        const row = m.rowOf(event.target);
        if (!row || event.target !== row || event.defaultPrevented) return;
        if (event.altKey || event.ctrlKey || event.metaKey) return;

        const rtl = getComputedStyle(root).direction === 'rtl';
        const key = event.key;
        let used = true;

        if (key === 'ArrowDown' || key === 'ArrowUp') {
            focus(step(row, key === 'ArrowDown' ? 1 : -1) ?? row);
        } else if (key === 'Home' || key === 'End') {
            const list = shown();
            focus(key === 'Home' ? list[0] : list[list.length - 1]);
        } else if (key === (rtl ? 'ArrowLeft' : 'ArrowRight')) {
            if (m.isParent(row) && !m.isOpen(row)) m.setOpen(row, true);
            else if (m.isParent(row)) focus(m.childrenOf(row)[0] ?? row);
        } else if (key === (rtl ? 'ArrowRight' : 'ArrowLeft')) {
            if (m.isParent(row) && m.isOpen(row)) m.setOpen(row, false);
            else focus(m.parentOf(row) ?? row);
        } else if (key === '*') {
            for (const sibling of m.siblingsOf(row)) if (m.isParent(sibling)) m.setOpen(sibling, true);
        } else if (key === 'Enter' || key === ' ') {
            used = m.activate(row, key);
        } else if (key.length === 1 && key.trim() !== '') {
            const found = typeAhead(row, key.toLowerCase());
            used = Boolean(found);
            if (found) focus(found);
        } else {
            used = false;
        }

        if (used) event.preventDefault();
    }

    function onFocusIn(event) {
        const row = m.rowOf(event.target);
        if (row && row !== stop) settle(row);
    }

    root.addEventListener('keydown', onKeyDown);
    root.addEventListener('focusin', onFocusIn);

    // Rows a host adds later (children loaded on `expand`, a Livewire
    // update) join the one tab stop rather than each being one.
    const observer = new MutationObserver(() => settle());
    observer.observe(root, { childList: true, subtree: true });

    settle();

    return {
        settle,
        focus,
        stop: () => stop,
        teardown() {
            observer.disconnect();
            root.removeEventListener('keydown', onKeyDown);
            root.removeEventListener('focusin', onFocusIn);
        },
    };
}
