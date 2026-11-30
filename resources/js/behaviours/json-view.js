/*
 * x-ds-json: the optional extras of ds::json-viewer. The viewer is complete
 * without it, nested native details that open and close with no script, so
 * this is an ENHANCEMENT (test-js.mjs) and the behaviour suite renders the
 * viewer with no include to prove it.
 *
 *   x-data x-ds-json
 *
 * The markup is the view's (Support\Json): every row, a summary or a leaf,
 * marked data-ds-json-row, inside li[data-ds-json-node]; the path of each
 * node as a JSON array of keys in data-ds-json-path on its details or leaf;
 * pre[data-ds-json-source], hidden, the document as text. What this adds:
 *
 *   - the tree's keys on the rows (shared/tree-nav.js): one tab stop, the
 *     arrows, Home and End, type-ahead, `*` opens the nodes beside this one,
 *     Enter and Space open and close
 *   - "Expand all" and "Collapse all" (data-ds-json-expand, -collapse,
 *     rendered hidden), over every node drawn, never a stub
 *   - the node actions, data-ds-json-actions: one small bar, moved to the
 *     row under the pointer or holding focus, whose buttons copy that node's
 *     value (a string as its text, anything else as JSON) or its path
 *     (data.items[3].id), and say so in data-ds-json-status
 *   - `expand` and `collapse` from a node the READER opens or closes,
 *     bubbling, with `{ path, keys, stub }`: `stub` is true for a node past
 *     the budget, whose children are not in the page, for a host to load
 *
 * Classes are never added: the bar and the buttons are the view's, shown
 * with `hidden` and the swap recipe's data-ds-swapped.
 */

import { treeNav } from '../shared/tree-nav.js';
import { copyText } from '../shared/copy.js';
import { timedFlag } from '../shared/flag.js';

const COPIED_FOR = 1500;
const NAME = /^[A-Za-z_$][\w$]*$/;

export function jsonView(Alpine) {
    Alpine.directive('ds-json', (el, _, { cleanup }) => {
        cleanup(wire(el));
    });
}

function wire(root) {
    const mine = (el) => el.closest('[data-ds-json]') === root;
    const rows = () => [...root.querySelectorAll('[data-ds-json-row]')].filter(mine);
    const nodeOf = (row) => row.closest('[data-ds-json-node]');
    const isParent = (row) => row.tagName === 'SUMMARY';
    const isOpen = (row) => isParent(row) && row.parentElement.open;
    const above = (row) => nodeOf(row).parentElement?.closest('details');
    const firstRow = (li) => li.querySelector(':scope > [data-ds-json-row], :scope > details > summary');

    function showing(row) {
        for (let d = above(row); d && root.contains(d); d = d.parentElement?.closest('details')) {
            if (!d.open) return false;
        }
        return true;
    }

    const parentOf = (row) => {
        const d = above(row);
        return d && root.contains(d) ? d.querySelector(':scope > summary') : null;
    };

    const keysOf = (row) => {
        try {
            return JSON.parse((isParent(row) ? row.parentElement : row).dataset.dsJsonPath ?? 'null');
        } catch {
            return null;
        }
    };

    function setOpen(row, open) {
        const details = row.parentElement;
        if (!isParent(row) || details.open === open) return;
        details.open = open;
        if (!open && details.contains(document.activeElement) && document.activeElement !== row) nav.focus(row);

        // Only the nodes: a long string's "Show more" and a "Show 40 more"
        // are this viewer's business, not the host's.
        if (details.matches('[data-ds-json-more], [data-ds-json-rest]')) return;
        const keys = keysOf(row) ?? [];
        row.dispatchEvent(new CustomEvent(open ? 'expand' : 'collapse', {
            bubbles: true,
            detail: { path: pathText(keys), keys, stub: details.hasAttribute('data-ds-json-stub') },
        }));
    }

    const nav = treeNav(root, {
        rowOf: (el) => (el.matches?.('[data-ds-json-row]') && mine(el) ? el : null),
        rows,
        showing,
        isParent,
        isOpen,
        setOpen,
        parentOf,
        childrenOf: (row) => [...(row.parentElement.querySelector(':scope > ul')?.children ?? [])].map(firstRow).filter(Boolean),
        // `*` opens the nodes beside this one, as Expand all does: never a
        // long string's "Show more" or a "Show 40 more".
        siblingsOf: (row) => [...nodeOf(row).parentElement.children].map(firstRow)
            .filter((r) => r && !r.parentElement.matches('[data-ds-json-more], [data-ds-json-rest]')),
        label: (row) => row.textContent.trim().toLowerCase(),
        initial: () => null,
        activate: (row) => {
            if (!isParent(row)) return false;
            setOpen(row, !isOpen(row));
            return true;
        },
    });

    // ------------------------------------------------- the path and the value

    const rootName = root.dataset.dsJsonRoot ?? '';

    function pathText(keys) {
        let out = rootName;
        for (const key of keys) {
            if (typeof key === 'number') out += `[${key}]`;
            else if (NAME.test(key)) out += (out ? '.' : '') + key;
            else out += `[${JSON.stringify(key)}]`;
        }
        return out;
    }

    let doc;
    function valueAt(keys) {
        const source = root.querySelector('[data-ds-json-source]');
        if (doc === undefined) doc = JSON.parse(source?.textContent ?? 'null');
        let value = doc;
        for (const key of keys) value = value?.[key];
        return typeof value === 'string' ? value : JSON.stringify(value, null, 2);
    }

    // ---------------------------------------------------------- the actions

    const actions = root.querySelector('[data-ds-json-actions]');
    const status = root.querySelector('[data-ds-json-status]');
    const flags = new Map();
    let target = null;

    function place(row) {
        if (!actions) return;
        const keys = row ? keysOf(row) : null;
        if (!keys) {
            actions.hidden = true;
            target = null;
            return;
        }
        target = row;
        if (actions.parentElement !== nodeOf(row)) nodeOf(row).append(actions);
        // The document itself has no path, unless the view gave it a name.
        const path = actions.querySelector('[data-ds-json-copy="path"]');
        if (path) path.hidden = pathText(keys) === '';
        actions.hidden = false;
    }

    async function copy(button) {
        const keys = target && keysOf(target);
        if (!keys) return;
        const ok = await copyText(button.dataset.dsJsonCopy === 'path' ? pathText(keys) : valueAt(keys));

        if (!flags.has(button)) {
            flags.set(button, timedFlag((on) => button.toggleAttribute('data-ds-swapped', on), COPIED_FOR));
        }
        flags.get(button).set(ok);
        if (status) status.textContent = ok ? status.dataset.dsJsonCopied ?? '' : '';
    }

    function onClick(event) {
        const button = event.target.closest?.('[data-ds-json-copy]');
        if (button && mine(button)) return copy(button);

        if (event.target.closest?.('[data-ds-json-expand], [data-ds-json-collapse]')) {
            const open = Boolean(event.target.closest('[data-ds-json-expand]'));
            for (const details of root.querySelectorAll('details:not([data-ds-json-stub], [data-ds-json-more], [data-ds-json-rest])')) {
                // Collapse all leaves the document itself open.
                if (mine(details) && (open || above(details.querySelector(':scope > summary')))) details.open = open;
            }
            return nav.settle();
        }

        // A press on a summary goes through setOpen, so it says `expand`;
        // a press on a link inside one (a long string, linkified) is the
        // link's.
        const row = event.target.closest?.('summary[data-ds-json-row]');
        if (!row || !mine(row) || event.target.closest('a')) return;
        event.preventDefault();
        nav.settle(row);
        setOpen(row, !isOpen(row));
    }

    function onFocusIn(event) {
        const row = event.target.closest?.('[data-ds-json-row]');
        if (row && mine(row)) place(row);
    }

    function onPointerOver(event) {
        if (actions?.contains(document.activeElement)) return;
        const row = event.target.closest?.('[data-ds-json-row]');
        if (row && mine(row) && row !== target) place(row);
    }

    function onPointerLeave() {
        if (!root.contains(document.activeElement)) place(null);
    }

    for (const button of root.querySelectorAll('[data-ds-json-expand], [data-ds-json-collapse]')) button.hidden = false;
    root.addEventListener('click', onClick);
    root.addEventListener('focusin', onFocusIn);
    root.addEventListener('pointerover', onPointerOver);
    root.addEventListener('pointerleave', onPointerLeave);

    return () => {
        nav.teardown();
        for (const flag of flags.values()) flag.stop();
        root.removeEventListener('click', onClick);
        root.removeEventListener('focusin', onFocusIn);
        root.removeEventListener('pointerover', onPointerOver);
        root.removeEventListener('pointerleave', onPointerLeave);
    };
}
