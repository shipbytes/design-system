/*
 * dsSaveBar: the "unsaved changes" bar behind ds::save-bar.
 *
 *   x-data="dsSaveBar({ form: 'settings', watch: true, guard: false, pinned: false })"
 *
 * The markup is the component's, rendered complete by PHP: an ordinary row
 * whose Save is the form's own submit button and whose Discard is its own
 * reset button (both carry `form`), so with no script it is the end of a
 * form. On start this marks the root data-ds-save-bar="floating", and the
 * view's variants make it sticky and hide it while it lacks data-ds-dirty.
 *
 *   watch    compare what the form would post (FormData, so checkboxes,
 *            radios, multiple selects and the hidden inputs other components
 *            post through all count) with what it posted on load, after
 *            every input, change and reset, and when a field's value
 *            attribute or the set of fields changes: a hidden input written
 *            by a script fires no event, but writing it sets its attribute.
 *   false    the host owns data-ds-dirty: rendered by PHP from `dirty`, or
 *            set by Livewire's wire:dirty.attr="data-ds-dirty".
 *   pinned   an error is showing: stay up whatever the form says.
 *   guard    while dirty, ask before the page unloads (not on its own
 *            submit). Browsers show their own words, and only after the
 *            reader has interacted with the page.
 *
 * "What it posted on load" waits for the form's controls to start. A control
 * from a part of the script that the page fetched later (the loader hands
 * it to Alpine with a `ds-started` event) may rewrite its hidden input as
 * it starts; until the reader has typed or chosen something, each such
 * start takes the baseline again, a frame later, so a control starting is
 * never read as an edit.
 *
 * Whoever sets data-ds-dirty, the bar's message is put into its polite
 * status (data-ds-save-bar-status) once per appearance, and focus is never
 * moved. A reset (Discard) dispatches `discard` from the form, after the
 * browser has reset it, for the controls a native reset cannot restore.
 * The scope exposes nothing.
 */
export function saveBar(Alpine) {
    Alpine.data('dsSaveBar', (options = {}) => {
        let teardown = null;

        return {
            init() {
                teardown = wire(this.$el, options);
            },

            destroy() {
                teardown?.();
            },
        };
    });
}

function snapshot(form) {
    return JSON.stringify([...new FormData(form)].map(([key, value]) => [key, typeof value === 'string' ? value : `${value.name}:${value.size}`]));
}

function wire(root, options) {
    const form = (options.form && document.getElementById(options.form)) || root.closest('form');
    const status = root.querySelector('[data-ds-save-bar-status]');
    const watching = options.watch !== false && form instanceof HTMLFormElement;
    let initial = watching ? snapshot(form) : null;
    let touched = false;
    let submitting = false;
    let frame = 0;

    root.setAttribute('data-ds-save-bar', 'floating');

    const dirty = () => root.hasAttribute('data-ds-dirty');

    function check() {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => {
            if (!watching || options.pinned) return;
            root.toggleAttribute('data-ds-dirty', snapshot(form) !== initial);
        });
    }

    // Cleared, then written a frame later, so a second appearance is a
    // change of text and is read again.
    function speak() {
        if (!status) return;
        status.textContent = '';
        if (dirty()) requestAnimationFrame(() => (status.textContent = status.dataset.dsMessage ?? ''));
    }

    function onReset() {
        // The reset event fires BEFORE the browser resets the fields.
        setTimeout(() => {
            form.dispatchEvent(new CustomEvent('discard', { bubbles: true }));
            check();
        });
    }

    // The reader's own edits, as against a script writing a field.
    function onTouch(event) {
        if (event.isTrusted) touched = true;
    }

    function onStarted() {
        if (touched) return;
        requestAnimationFrame(() => requestAnimationFrame(() => {
            if (touched) return;
            initial = snapshot(form);
            check();
        }));
    }

    function onSubmit() {
        submitting = true;
    }

    function onBeforeUnload(event) {
        if (!dirty() || submitting) return;
        event.preventDefault();
        event.returnValue = '';
    }

    const self = new MutationObserver(speak);
    self.observe(root, { attributes: true, attributeFilter: ['data-ds-dirty'] });

    const fields = watching ? new MutationObserver(check) : null;
    if (watching) {
        form.addEventListener('input', check);
        form.addEventListener('change', check);
        form.addEventListener('input', onTouch, true);
        form.addEventListener('change', onTouch, true);
        form.addEventListener('ds-started', onStarted);
        fields.observe(form, { subtree: true, childList: true, attributes: true, attributeFilter: ['value', 'name', 'disabled'] });
    }
    form?.addEventListener('reset', onReset);
    form?.addEventListener('submit', onSubmit);
    if (options.guard) window.addEventListener('beforeunload', onBeforeUnload);

    return () => {
        cancelAnimationFrame(frame);
        self.disconnect();
        fields?.disconnect();
        form?.removeEventListener('input', check);
        form?.removeEventListener('change', check);
        form?.removeEventListener('input', onTouch, true);
        form?.removeEventListener('change', onTouch, true);
        form?.removeEventListener('ds-started', onStarted);
        form?.removeEventListener('reset', onReset);
        form?.removeEventListener('submit', onSubmit);
        window.removeEventListener('beforeunload', onBeforeUnload);
    };
}
