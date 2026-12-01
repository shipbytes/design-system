/*
 * x-ds-prompt: a suggested prompt goes into the reader's message field,
 * behind ds::starter-prompts.
 *
 *   x-data x-ds-prompt="message"   on the list; "message" is the id of the
 *                                  field to fill, or empty for none
 *
 * Each suggestion is marked data-ds-prompt with its full text. A press:
 *
 *   - dispatches `choose` from the suggestion, bubbling and cancelable,
 *     (not `select`, the native event a field fires on selected text),
 *     with { prompt } as its detail;
 *   - if the host cancelled it, the press does nothing more (a Livewire
 *     host that sends the prompt itself);
 *   - else, with a field to fill, writes the prompt into it, dispatches a
 *     native `input` (an Event, not a CustomEvent: x-model and wire:model
 *     take a CustomEvent's detail as the value), focuses it with the caret
 *     at the end, and stops the link or the submit;
 *   - else leaves the link or the submit to do what it does.
 *
 * An ENHANCEMENT (test-js.mjs): without it each suggestion is a link or a
 * submit button posting `name=prompt` in the host's form. It exposes
 * nothing.
 */
export function prompt(Alpine) {
    Alpine.directive('ds-prompt', (el, { expression }, { cleanup }) => {
        const target = (expression || '').trim();

        const onClick = (event) => {
            const item = event.target.closest('[data-ds-prompt]');
            if (!item || !el.contains(item)) return;
            const text = item.getAttribute('data-ds-prompt') ?? '';

            const chosen = item.dispatchEvent(new CustomEvent('choose', { bubbles: true, cancelable: true, detail: { prompt: text } }));
            if (!chosen) {
                event.preventDefault();
                return;
            }

            const field = target ? document.getElementById(target) : null;
            if (!field || !('value' in field)) return;

            event.preventDefault();
            field.value = text;
            field.dispatchEvent(new Event('input', { bubbles: true }));
            field.focus();
            // Not every field type has a caret (email, number throw).
            try {
                field.setSelectionRange(text.length, text.length);
            } catch {
                // The value is in; where the caret sits is a nicety.
            }
        };

        el.addEventListener('click', onClick);
        cleanup(() => el.removeEventListener('click', onClick));
    });
}
