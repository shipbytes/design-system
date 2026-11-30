/*
 * dsAudio: a recording with its own controls, behind ds::audio-player.
 *
 *   x-data="dsAudio({ duration, speeds: [0.75, 1, 1.5, 2], independent, title, artist, words })"
 *
 * The view renders a real audio element with the browser's controls
 * (data-ds-audio-media), which is the player without this; this takes the
 * controls attribute off, marks the root data-ds-ready (the view then shows
 * its own controls) and drives them:
 *
 *   - play / pause (data-ds-audio-play, named from words.play and .pause),
 *     data-ds-playing on the root while it plays;
 *   - the scrubber, a native range (data-ds-audio-seek): dragged or pressed
 *     it seeks; arrows move 5 s, Page Up and Down 30 s, Home and End to the
 *     ends; its aria-valuetext "1 minute 12 seconds of 4 minutes" changes
 *     once a second. --ds-audio-at (0 to 1) on the root draws the played part;
 *   - elapsed and remaining (data-ds-audio-elapsed, -remaining), skips by
 *     data-ds-audio-skip seconds, the speed button stepping through `speeds`
 *     (data-ds-audio-rate shows it), mute (aria-pressed) and volume;
 *   - cues: any [data-ds-audio-cue] with data-start and data-end inside, the
 *     one playing marked aria-current and kept in view in its list; a press
 *     on one seeks there and plays;
 *   - Space plays and pauses while focus is in the player, but not on a
 *     button, a link or a field, which have their own use for it.
 *
 * One plays at a time: starting one pauses the others, unless either is
 * `independent`. Dispatches play, pause and ended, and timeupdate at most
 * once a second, from the root, bubbling, with { currentTime, duration }.
 * Media Session metadata is set from `title` and `artist` on play, where the
 * browser has it. The scope exposes nothing.
 */

const playing = new Set();
const KEYS = { ArrowLeft: -5, ArrowDown: -5, ArrowRight: 5, ArrowUp: 5, PageDown: -30, PageUp: 30 };

export function audio(Alpine) {
    Alpine.data('dsAudio', (options = {}) => {
        let control = null;

        return {
            init() {
                control = wire(this.$el, options);
            },

            destroy() {
                control?.teardown();
            },
        };
    });
}

function wire(root, options) {
    const q = (s) => root.querySelector(s);
    const media = q('[data-ds-audio-media]');
    const seek = q('[data-ds-audio-seek]');
    const play = q('[data-ds-audio-play]');
    const words = options.words ?? {};
    const units = words.units ?? {};
    const speeds = options.speeds?.length ? options.speeds : [1];
    const me = { media, independent: Boolean(options.independent) };
    let whole = -1;
    let sent = 0;
    let held = false;

    const length = () => (Number.isFinite(media.duration) ? media.duration : Number(options.duration) || 0);
    const emit = (type) => root.dispatchEvent(new CustomEvent(type, { bubbles: true, detail: { currentTime: media.currentTime, duration: length() } }));
    const set = (selector, text) => {
        const el = q(selector);
        if (el) el.textContent = text;
    };

    function spoken(seconds) {
        const s = Math.max(0, Math.floor(seconds));
        const part = (n, [one, many] = []) => `${n} ${n === 1 ? one : many}`;
        const [h, m, r] = [Math.floor(s / 3600), Math.floor((s % 3600) / 60), s % 60];
        return [h && part(h, units.hour), m && part(m, units.minute), (r || s === 0) && part(r, units.second)].filter(Boolean).join(' ');
    }

    function clock(seconds) {
        const s = Math.max(0, Math.floor(seconds));
        const pad = (n) => String(n).padStart(2, '0');
        const m = Math.floor((s % 3600) / 60);
        return s >= 3600 ? `${Math.floor(s / 3600)}:${pad(m)}:${pad(s % 60)}` : `${m}:${pad(s % 60)}`;
    }

    function draw(force) {
        const t = media.currentTime;
        const d = length();
        root.style.setProperty('--ds-audio-at', String(d ? Math.min(1, t / d) : 0));
        if (Math.floor(t) === whole && !force) return;
        whole = Math.floor(t);
        if (!held) {
            seek.max = String(d);
            seek.value = String(t);
        }
        seek.setAttribute('aria-valuetext', d ? String(words.of ?? ':now of :total').replace(':now', spoken(t)).replace(':total', spoken(d)) : spoken(t));
        set('[data-ds-audio-elapsed]', clock(t));
        set('[data-ds-audio-remaining]', `−${clock(d - t)}`);

        for (const cue of root.querySelectorAll('[data-ds-audio-cue]')) {
            const on = t >= Number(cue.dataset.start) && t < Number(cue.dataset.end ?? Infinity);
            if (on === (cue.getAttribute('aria-current') === 'true')) continue;
            cue.setAttribute('aria-current', String(on));
            const list = cue.closest('[data-ds-audio-cues]');
            if (on && list && (cue.offsetTop < list.scrollTop || cue.offsetTop + cue.offsetHeight > list.scrollTop + list.clientHeight)) {
                list.scrollTop = cue.offsetTop - list.clientHeight / 3;
            }
        }
    }

    function to(seconds) {
        media.currentTime = Math.min(length() || Infinity, Math.max(0, seconds));
        draw(true);
    }

    function toggle() {
        if (media.paused) media.play().catch(() => {});
        else media.pause();
    }

    function onMedia(event) {
        const type = event.type;
        if (type === 'play') {
            for (const other of playing) if (other !== me && !other.independent && !me.independent) other.media.pause();
            playing.add(me);
            root.setAttribute('data-ds-playing', '');
            play.setAttribute('aria-label', words.pause ?? 'Pause');
            if (options.title && 'mediaSession' in navigator && typeof MediaMetadata === 'function') {
                navigator.mediaSession.metadata = new MediaMetadata({ title: options.title, artist: options.artist ?? '' });
            }
        } else if (type === 'pause') {
            playing.delete(me);
            root.removeAttribute('data-ds-playing');
            play.setAttribute('aria-label', words.play ?? 'Play');
        } else if (type === 'timeupdate') {
            draw();
            if (event.timeStamp - sent < 1000) return;
            sent = event.timeStamp;
        } else if (type === 'error') {
            set('[data-ds-audio-error]', words.error ?? 'This recording could not be played.');
            return;
        } else if (type === 'volumechange') {
            q('[data-ds-audio-mute]')?.setAttribute('aria-pressed', String(media.muted || media.volume === 0));
            const volume = q('[data-ds-audio-volume]');
            if (volume) volume.value = String(media.muted ? 0 : media.volume);
            return;
        } else if (type === 'ratechange') {
            set('[data-ds-audio-rate]', `${media.playbackRate}×`);
            return;
        } else {
            draw(true);
            if (type !== 'ended') return;
        }
        emit(type);
    }

    function onClick(event) {
        const target = event.target.closest('button, [data-ds-audio-cue]');
        if (!target || !root.contains(target)) return;
        if (target === play) toggle();
        else if (target.dataset.dsAudioSkip) to(media.currentTime + Number(target.dataset.dsAudioSkip));
        else if (target.matches('[data-ds-audio-speed]')) {
            media.playbackRate = speeds[(speeds.indexOf(media.playbackRate) + 1) % speeds.length];
        } else if (target.matches('[data-ds-audio-mute]')) {
            media.muted = !(media.muted || media.volume === 0);
            if (!media.muted && media.volume === 0) media.volume = 1;
        } else {
            const cue = target.closest('[data-ds-audio-cue]');
            if (!cue || getSelection()?.toString()) return;
            to(Number(cue.dataset.start));
            if (media.paused) toggle();
        }
    }

    function onInput(event) {
        if (event.target === seek) to(Number(seek.value));
        else if (event.target.matches('[data-ds-audio-volume]')) {
            media.volume = Number(event.target.value);
            media.muted = media.volume === 0;
        }
    }

    function onKeyDown(event) {
        if (event.altKey || event.ctrlKey || event.metaKey) return;
        if (event.target === seek && (event.key in KEYS || event.key === 'Home' || event.key === 'End')) {
            to(event.key === 'Home' ? 0 : event.key === 'End' ? length() : media.currentTime + KEYS[event.key]);
        } else if (event.key === ' ' && !event.target.closest('button, a, textarea, select, input:not([type=range])')) toggle();
        else return;
        event.preventDefault();
    }

    const hold = (on) => () => (held = on);
    const listeners = [
        [root, 'click', onClick], [root, 'input', onInput], [root, 'keydown', onKeyDown],
        [seek, 'pointerdown', hold(true)], [seek, 'change', hold(false)], [seek, 'pointerup', hold(false)],
        ...['play', 'pause', 'ended', 'timeupdate', 'loadedmetadata', 'durationchange', 'error', 'volumechange', 'ratechange'].map((type) => [media, type, onMedia]),
    ];
    for (const [target, type, fn] of listeners) target.addEventListener(type, fn);
    media.removeAttribute('controls');
    root.setAttribute('data-ds-ready', '');
    draw(true);
    if (media.error) onMedia({ type: 'error' });

    return {
        teardown() {
            for (const [target, type, fn] of listeners) target.removeEventListener(type, fn);
            playing.delete(me);
            media.setAttribute('controls', '');
            root.removeAttribute('data-ds-ready');
        },
    };
}
