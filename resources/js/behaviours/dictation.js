/*
 * dsDictation: a microphone button that types what is said, behind
 * ds::dictation-button, on the browser's Web Speech API.
 *
 *   x-data="dsDictation({ for: 'notes', lang: 'en-GB', continuous, interim, timeout, words })"
 *
 * Where there is no SpeechRecognition (or webkitSpeechRecognition) the
 * view's root stays hidden, so there is never a control that does nothing.
 * Where there is, the root is shown and its button (data-ds-dictation-button)
 * starts and stops listening; nothing starts it but a press.
 *
 *   - Listening: aria-pressed true, named words.stop, data-ds-state
 *     "listening" on the root (the view's ring); the status line
 *     (data-ds-dictation-status, role=status) says words.listening, and
 *     with `interim` the words as they are heard.
 *   - A final result goes into the field named by `for`, at its caret
 *     (replacing a selection; at the end of a field never focused), spaced
 *     from the text either side, followed by
 *     an `input` event so x-model and wire:model hear it. Without `for` it
 *     is only dispatched.
 *   - It stops on a second press, on Escape (stopped there, so a dialog
 *     around it stays open), when the page is hidden or loses focus, and
 *     after `timeout` ms with nothing heard.
 *   - An error ("not-allowed", "no-speech", "network"…) sets data-ds-state
 *     "error" and says the matching line from words.errors.
 *
 * Dispatches start, end, result ({ text, final }) and error ({ error })
 * from the root, bubbling. The scope exposes nothing.
 */

export function dictation(Alpine) {
    Alpine.data('dsDictation', (options = {}) => {
        let control = null;

        return {
            init() {
                const Recognition = window.SpeechRecognition ?? window.webkitSpeechRecognition;
                if (typeof Recognition === 'function') control = wire(this.$el, options, Recognition);
            },

            destroy() {
                control?.teardown();
            },
        };
    });
}

function wire(root, options, Recognition) {
    const button = root.querySelector('[data-ds-dictation-button]');
    const status = root.querySelector('[data-ds-dictation-status]');
    const words = options.words ?? {};
    let recognition = null;
    let timer = 0;
    let touched = false;

    const emit = (type, detail) => root.dispatchEvent(new CustomEvent(type, { bubbles: true, detail }));
    const say = (text) => (status.textContent = text ?? '');

    function draw(state) {
        root.dataset.dsState = state;
        const on = state === 'listening';
        button.setAttribute('aria-pressed', String(on));
        button.setAttribute('aria-label', on ? words.stop ?? 'Stop dictation' : words.start ?? 'Dictate');
    }

    function quiet() {
        clearTimeout(timer);
        if (options.timeout > 0) timer = setTimeout(stop, options.timeout);
    }

    // A field nobody has been in has its caret at the start, where no one
    // means to dictate: there, the words go at the end.
    function insert(text) {
        const field = options.for ? document.getElementById(options.for) : null;
        if (!field || !('value' in field) || field.disabled || field.readOnly) return;
        const start = touched ? field.selectionStart ?? field.value.length : field.value.length;
        const end = touched ? field.selectionEnd ?? start : start;
        const before = field.value.slice(0, start);
        const after = field.value.slice(end);
        const spaced = (before && !/\s$/.test(before) ? ' ' : '') + text + (after && !/^\s/.test(after) ? ' ' : '');
        field.setRangeText(spaced, start, end, 'end');
        field.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function start() {
        recognition = new Recognition();
        recognition.lang = options.lang || document.documentElement.lang || '';
        recognition.continuous = Boolean(options.continuous);
        recognition.interimResults = Boolean(options.interim);

        recognition.onstart = () => {
            draw('listening');
            say(words.listening);
            quiet();
            emit('start');
        };
        recognition.onresult = (event) => {
            quiet();
            let heard = '';
            for (let i = event.resultIndex; i < event.results.length; i++) {
                const text = event.results[i][0].transcript;
                if (event.results[i].isFinal) {
                    insert(text.trim());
                    emit('result', { text: text.trim(), final: true });
                } else heard += text;
            }
            if (heard) emit('result', { text: heard.trim(), final: false });
            if (options.interim) say(heard.trim() || words.listening);
        };
        recognition.onerror = (event) => {
            const errors = words.errors ?? {};
            draw('error');
            say(errors[event.error] ?? errors.other);
            emit('error', { error: event.error });
        };
        recognition.onend = () => {
            clearTimeout(timer);
            recognition = null;
            if (root.dataset.dsState !== 'error') {
                draw('idle');
                say('');
            }
            emit('end');
        };
        try {
            recognition.start();
        } catch {
            recognition = null;
        }
    }

    function stop() {
        clearTimeout(timer);
        recognition?.stop();
    }

    const onClick = () => (recognition ? stop() : start());
    const onKey = (event) => {
        if (event.key !== 'Escape' || !recognition) return;
        event.stopPropagation();
        stop();
    };
    const onFocus = (event) => (touched ||= Boolean(options.for) && event.target.id === options.for);
    const onLeave = (event) => {
        if (recognition && (event.type === 'blur' || document.hidden)) stop();
    };

    const listeners = [[button, 'click', onClick], [document, 'keydown', onKey], [document, 'focusin', onFocus], [document, 'visibilitychange', onLeave], [window, 'blur', onLeave]];
    for (const [target, type, fn] of listeners) target.addEventListener(type, fn);
    draw('idle');
    root.hidden = false;

    return {
        teardown() {
            for (const [target, type, fn] of listeners) target.removeEventListener(type, fn);
            recognition?.abort();
            root.hidden = true;
        },
    };
}
