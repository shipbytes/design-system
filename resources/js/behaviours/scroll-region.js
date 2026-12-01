/*
 * x-ds-scroll-region: a scrolling box is a keyboard stop only while it
 * scrolls and holds nothing focusable of its own.
 *
 *   x-data x-ds-scroll-region     on the box that scrolls; its tabindex is
 *                                 kept to that rule
 *   data-ds-region-label="…"      and its role=region and aria-label too:
 *                                 a landmark only while it scrolls
 *
 * The server decides first, from the markup it rendered: ds::scroll-area
 * makes its viewport a stop when its slot has no focusable element, and
 * ds::code-block makes every block a named region and a stop, because
 * without a script nothing can tell whether a box will scroll at the width
 * it lands at. A page of short snippets was then a page of landmarks, each a
 * Tab stop that scrolled nothing. Here the box is measured (again whenever
 * it or its content changes size, and when its content changes, which is
 * what a Livewire morph or an x-for does), and the stop and the landmark
 * follow what is true now. A box that has focus keeps its stop until focus
 * leaves, so a measurement never drops the reader.
 *
 * An ENHANCEMENT (test-js.mjs): without it the server's answer stands, which
 * errs towards a stop too many, never a box a keyboard cannot scroll.
 */

const SLACK = 1;

const FOCUSABLE = [
    'a[href]', 'area[href]', 'button:not([disabled])', 'input:not([type="hidden"]):not([disabled])',
    'select:not([disabled])', 'textarea:not([disabled])', 'summary', 'iframe', 'audio[controls]',
    'video[controls]', '[contenteditable]:not([contenteditable="false"])', '[tabindex]:not([tabindex^="-"])',
].join(',');

export function scrollRegion(Alpine) {
    Alpine.directive('ds-scroll-region', (el, _directive, { cleanup }) => {
        const label = el.dataset.dsRegionLabel ?? null;
        let frame = 0;
        let pending = false;

        const set = (name, value) => {
            if (value === null) {
                if (el.hasAttribute(name)) el.removeAttribute(name);
            } else if (el.getAttribute(name) !== value) {
                el.setAttribute(name, value);
            }
        };

        function measure() {
            frame = 0;
            const scrolls = el.scrollHeight > el.clientHeight + SLACK || el.scrollWidth > el.clientWidth + SLACK;
            const inner = [...el.querySelectorAll(FOCUSABLE)].some((node) => !node.closest('[inert],[hidden]'));
            const stop = scrolls && !inner;

            // Never take the stop away from under the reader: wait for blur.
            if (!stop && document.activeElement === el) {
                pending = true;
                return;
            }
            pending = false;
            set('tabindex', stop ? '0' : null);
            if (label !== null) {
                set('role', scrolls ? 'region' : null);
                set('aria-label', scrolls ? label : null);
            }
        }

        const soon = () => {
            if (!frame) frame = requestAnimationFrame(measure);
        };
        const blurred = () => {
            if (pending) soon();
        };

        el.addEventListener('focusout', blurred);

        let resize = null;
        if (typeof ResizeObserver === 'function') {
            resize = new ResizeObserver(soon);
            resize.observe(el);
            for (const child of el.children) resize.observe(child);
        } else {
            window.addEventListener('resize', soon);
        }

        // Content arriving or leaving (a morph, an x-for), and a morph putting
        // the server's tabindex back: measured again. Writing only what
        // differs keeps this from feeding itself.
        const mutation = new MutationObserver((records) => {
            if (resize) {
                for (const record of records) {
                    for (const node of record.addedNodes) if (node.parentNode === el && node.nodeType === 1) resize.observe(node);
                }
            }
            soon();
        });
        mutation.observe(el, { childList: true, subtree: true, attributes: true, attributeFilter: ['tabindex', 'role', 'href', 'disabled', 'hidden', 'inert'] });

        soon();

        cleanup(() => {
            if (frame) cancelAnimationFrame(frame);
            el.removeEventListener('focusout', blurred);
            mutation.disconnect();
            if (resize) resize.disconnect();
            else window.removeEventListener('resize', soon);
        });
    });
}
