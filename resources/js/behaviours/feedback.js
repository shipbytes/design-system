/*
 * dsFeedback: thumbs up or down on an answer, and the follow-up a thumbs
 * down opens, behind ds::response-feedback.
 *
 *   x-data="dsFeedback"   on the component's root: a form when the host
 *                         gave an `action`, a plain element when it did not
 *
 * The markup is the component's, rendered complete by PHP: the two choices
 * are submit buttons marked data-ds-feedback-choice ("up", "down") with
 * aria-pressed, each posting its value, or nothing ('') when it is the one
 * pressed, so a second press clears; the follow-up is a details element
 * marked data-ds-feedback-more holding the reasons (checkboxes), the
 * comment (a textarea) and a Send button marked data-ds-feedback-send,
 * which posts the down again with them; the thanks is a
 * polite status marked data-ds-feedback-thanks. With no script that is a
 * working form.
 *
 * A press on a choice or on Send dispatches `feedback` from the root,
 * bubbling and cancelable, with { value, reasons, comment }. Then:
 *
 *   - in a form with an action, unless the host cancelled the event, the
 *     form posts as it would without the script, and the server's next
 *     page draws the result;
 *   - otherwise the press is the host's to save (Livewire, an Alpine
 *     listener) and this draws it here: the pressed choice, the follow-up
 *     open under a thumbs down, the thanks once the choice is final.
 *
 * The scope exposes nothing but Alpine's own init and destroy.
 */
export function feedback(Alpine) {
    Alpine.data('dsFeedback', () => {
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
    const own = (el) => el.closest('[data-ds-feedback]') === root;
    const all = (selector) => [...root.querySelectorAll(selector)].filter(own);
    const more = all('[data-ds-feedback-more]')[0] ?? null;
    const thanks = all('[data-ds-feedback-thanks]')[0] ?? null;
    const posts = root.tagName === 'FORM' && root.hasAttribute('action');

    function draw(value, sent) {
        for (const choice of all('[data-ds-feedback-choice]')) {
            const on = choice.dataset.dsFeedbackChoice === value;
            choice.setAttribute('aria-pressed', on ? 'true' : 'false');
            choice.value = on ? '' : choice.dataset.dsFeedbackChoice;
        }
        const asking = Boolean(more) && value === 'down' && !sent;
        if (more) {
            more.hidden = !asking;
            more.open = asking;
        }
        if (thanks) thanks.textContent = value !== '' && !asking ? thanks.dataset.dsFeedbackThanks : '';
    }

    function onClick(event) {
        const button = event.target.closest('[data-ds-feedback-choice], [data-ds-feedback-send]');
        if (!button || !own(button) || button.disabled) return;

        const send = button.hasAttribute('data-ds-feedback-send');
        const value = send ? 'down' : button.value;
        const detail = {
            value,
            reasons: send && more ? [...more.querySelectorAll('input[type="checkbox"]:checked')].map((input) => input.value) : [],
            comment: send && more ? (more.querySelector('textarea')?.value ?? '') : '',
        };

        const go = root.dispatchEvent(new CustomEvent('feedback', { bubbles: true, cancelable: true, detail }));
        if (go && posts) return;

        event.preventDefault();
        draw(value, send);
    }

    root.addEventListener('click', onClick);

    return () => root.removeEventListener('click', onClick);
}
