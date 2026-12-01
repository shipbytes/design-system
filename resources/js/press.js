/*
 * The presses that need no Alpine: one listener for each of `click` and
 * `input` on the document, installed once by the core as it runs (and by the
 * plugin for a host that bundles Alpine), whatever else the page has.
 *
 * Until 2.0 these were inline handlers (onclick, oninput) on the elements,
 * which worked with no script at all but which a Content Security Policy
 * without 'unsafe-inline' refuses, each refusal a console error on load and
 * on every press. They are data attributes now, read here:
 *
 *   data-ds-emit="name"            a press dispatches `name` from the element,
 *   data-ds-emit-detail="json"     bubbling, with the JSON as its detail
 *                                  (filter-chip's remove, filter-bar's reset,
 *                                  file-upload-item's and notification-item's
 *                                  buttons; yours to use too)
 *   data-ds-remove="selector"      a press removes the nearest ancestor that
 *   data-ds-remove-event="name"    matches, after dispatching `name` from it
 *                                  (alert's and upgrade-prompt's dismiss)
 *   data-ds-ticker-pause           a press flips its aria-pressed, which the
 *                                  metric ticker's track reads
 *   data-ds-colour-native,         typing in either field of a colour picker
 *   data-ds-colour-text="field"    without its script copies the colour to
 *                                  the other (a valid #rrggbb only, that way)
 *
 * A disabled element does nothing. A host without the include gets the
 * markup only: the buttons render and do nothing, as every other
 * script-driven control does there.
 */

const INSTALLED = Symbol.for('shipbytes.blade-ui:press');
const HEX = /^#[\da-f]{6}$/i;

function onClick(event) {
    const target = event.target instanceof Element ? event.target : null;
    if (!target) return;

    const emitter = target.closest('[data-ds-emit]');
    if (emitter && !emitter.disabled) {
        let detail = null;
        try {
            detail = JSON.parse(emitter.getAttribute('data-ds-emit-detail') ?? 'null');
        } catch {
            detail = null;
        }
        emitter.dispatchEvent(new CustomEvent(emitter.getAttribute('data-ds-emit'), { bubbles: true, detail }));
    }

    const remover = target.closest('[data-ds-remove]');
    if (remover && !remover.disabled) {
        const gone = remover.closest(remover.getAttribute('data-ds-remove'));
        const name = remover.getAttribute('data-ds-remove-event');
        if (gone) {
            if (name) gone.dispatchEvent(new CustomEvent(name, { bubbles: true }));
            gone.remove();
        }
    }

    const pause = target.closest('[data-ds-ticker-pause]');
    if (pause && !pause.disabled) {
        pause.setAttribute('aria-pressed', pause.getAttribute('aria-pressed') === 'true' ? 'false' : 'true');
    }
}

function onInput(event) {
    const field = event.target instanceof Element ? event.target : null;
    if (!field) return;
    const picker = field.closest('[data-ds-colour]');
    if (!picker) return;

    if (field.hasAttribute('data-ds-colour-native')) {
        const text = picker.querySelector('[data-ds-colour-text="field"]');
        if (text) text.value = field.value;
    } else if (field.getAttribute('data-ds-colour-text') === 'field' && HEX.test(field.value)) {
        const native = picker.querySelector('[data-ds-colour-native]');
        if (native) native.value = field.value;
    }
}

export function listen() {
    if (typeof document === 'undefined' || document[INSTALLED]) return;
    document[INSTALLED] = true;
    document.addEventListener('click', onClick);
    document.addEventListener('input', onInput);
}
