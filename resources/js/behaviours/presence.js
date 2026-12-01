/*
 * x-ds-presence: ds::presence-stack's arrivals and departures, when a host
 * re-renders the list (a Livewire morph on an Echo event, say).
 *
 *   x-data x-ds-presence
 *
 * A face arriving needs nothing from here: the view draws it in from
 * @starting-style. A face leaving is gone from the page before CSS can do
 * anything with it, so this puts it back where it was, inert, hidden from
 * assistive technology and marked data-ds-ghost (no entrance), raises
 * data-ds-leaving, which the view fades and shrinks, and removes it when
 * that is done. Not under reduced motion: it simply goes.
 *
 * With [data-ds-presence-live] in the stack (the view's `announce`), the
 * names before and after a change, from data-ds-presence-people, are
 * compared and the region told who joined and who left, in the words its
 * data-ds-joined and data-ds-left give (":name joined").
 *
 * An ENHANCEMENT (test-js.mjs): without it the faces still come and go and
 * the stack is right; nothing fades out and nothing is announced.
 */

const LEAVE_FOR = 400;

export function presence(Alpine) {
    Alpine.directive('ds-presence', (el, _, { cleanup }) => {
        const reduced = () => typeof matchMedia === 'function' && matchMedia('(prefers-reduced-motion: reduce)').matches;
        const names = () => {
            try {
                return JSON.parse(el.dataset.dsPresencePeople || '[]');
            } catch {
                return [];
            }
        };
        let before = names();
        const timers = new Set();

        function announce() {
            const now = names();
            const live = el.querySelector('[data-ds-presence-live]');
            const said = (list, words) => list.map((name) => (words ?? '').replace(':name', name));
            const joined = now.filter((name) => !before.includes(name));
            const left = before.filter((name) => !now.includes(name));
            before = now;
            if (live && (joined.length || left.length)) {
                live.textContent = [...said(joined, live.dataset.dsJoined), ...said(left, live.dataset.dsLeft)].join('. ');
            }
        }

        function ghost(node, next) {
            node.setAttribute('data-ds-ghost', '');
            node.setAttribute('aria-hidden', 'true');
            // Alpine started and stopped its tooltip once; not again.
            node.setAttribute('x-ignore', '');
            node.inert = true;
            el.insertBefore(node, next && next.parentNode === el ? next : el.querySelector(':scope > :not([data-ds-presence-person])'));
            void node.offsetWidth;
            node.setAttribute('data-ds-leaving', '');
            const timer = setTimeout(() => {
                timers.delete(timer);
                node.remove();
            }, LEAVE_FOR);
            timers.add(timer);
        }

        const observer = new MutationObserver((records) => {
            for (const record of records) {
                if (record.type === 'attributes') continue;
                for (const node of record.removedNodes) {
                    if (node.nodeType !== 1 || !node.hasAttribute('data-ds-presence-person') || node.hasAttribute('data-ds-ghost')) continue;
                    // A face a keyed morph MOVED is removed and put back in
                    // one go: still here by now, so it is not leaving.
                    if (node.parentNode === el) continue;
                    if (!reduced()) ghost(node, record.nextSibling);
                }
            }
            if (records.some((record) => record.type === 'attributes')) announce();
        });
        observer.observe(el, { childList: true, attributes: true, attributeFilter: ['data-ds-presence-people'] });

        cleanup(() => {
            observer.disconnect();
            for (const timer of timers) clearTimeout(timer);
        });
    });
}
