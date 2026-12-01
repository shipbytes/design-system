/*
 * x-ds-keep-toggle: a details element keeps the reader's open or closed
 * when the host re-renders it.
 *
 *   x-data x-ds-keep-toggle   on a details element (the agent components
 *                             put it on each one they draw)
 *
 * A Livewire morph sets every attribute to what the server rendered, so a
 * tool call the reader opened closed again on the next streamed token, and
 * a reasoning block the reader closed opened again. This tells the reader's
 * change (a press on the summary: a click, or Enter or Space, which click)
 * from any other, and for any other:
 *
 *   - once the reader has opened or closed it, that choice stands;
 *   - closing it while focus is inside its content (not on its summary) is
 *     refused: it is in use, and closing it would drop the focus;
 *   - with data-ds-open-required, an opening stands over a reader's earlier
 *     close: a tool call waiting for approval must show its buttons.
 *
 * Watched with a MutationObserver, whose callback runs before the next
 * paint, so a refused change is never seen, and before the browser moves
 * focus out of a closed box, so the focus check sees where it was.
 *
 * An ENHANCEMENT (test-js.mjs): without it every details still opens and
 * closes natively, and a re-render sets it to what the server says. It
 * exposes nothing.
 */
export function keepToggle(Alpine) {
    Alpine.directive('ds-keep-toggle', (el, _directive, { cleanup }) => {
        if (el.tagName !== 'DETAILS' || typeof MutationObserver !== 'function') return;

        const summary = el.querySelector(':scope > summary');
        let chosen = null;
        let byReader = false;
        let timer = 0;

        // The press's own change is observed before the timeout runs, so a
        // press that changed nothing (prevented) leaves no flag behind.
        const press = () => {
            byReader = true;
            clearTimeout(timer);
            timer = setTimeout(() => (byReader = false));
        };

        const observer = new MutationObserver(() => {
            if (byReader) {
                byReader = false;
                chosen = el.open;
                return;
            }
            if (el.open) {
                if (el.hasAttribute('data-ds-open-required')) chosen = null;
                else if (chosen === false) el.open = false;
                return;
            }
            const focused = document.activeElement;
            const inUse = focused && focused !== document.body && el.contains(focused) && !summary?.contains(focused);
            if (chosen === true || inUse) el.open = true;
        });

        observer.observe(el, { attributes: true, attributeFilter: ['open'] });
        summary?.addEventListener('click', press);

        cleanup(() => {
            observer.disconnect();
            summary?.removeEventListener('click', press);
            clearTimeout(timer);
        });
    });
}
