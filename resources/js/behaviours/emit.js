/*
 * dsEmit: a press on a button marked data-ds-emit dispatches the event it
 * names, from that button, bubbling, with data-ds-emit-detail (JSON) as the
 * detail. Behind the host-driven rows: ds::file-upload-item's Remove, Retry
 * and Cancel, ds::notification-item's Mark as read and Dismiss.
 *
 *   x-data="dsEmit"   on the row's root
 *
 * The host decides what the press means (a Livewire call, a fetch, a form
 * of its own) and re-renders the row; this draws nothing. It replaces an
 * inline onclick, which a Content Security Policy without 'unsafe-inline'
 * refuses, and goes through Behaviour::data() so a missing include names
 * itself rather than leaving dead buttons. The scope exposes nothing.
 */
export function emit(Alpine) {
    Alpine.data('dsEmit', () => {
        let off = null;

        return {
            init() {
                const root = this.$el;
                const onClick = (event) => {
                    const button = event.target.closest('[data-ds-emit]');
                    if (!button || !root.contains(button) || button.disabled) return;
                    let detail = null;
                    try {
                        detail = JSON.parse(button.dataset.dsEmitDetail ?? 'null');
                    } catch {
                        detail = null;
                    }
                    button.dispatchEvent(new CustomEvent(button.dataset.dsEmit, { bubbles: true, detail }));
                };
                root.addEventListener('click', onClick);
                off = () => root.removeEventListener('click', onClick);
            },

            destroy() {
                off?.();
            },
        };
    });
}
