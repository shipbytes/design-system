/*
 * dsLightbox and x-ds-lightbox: photos one at a time, large, in the modal
 * layer, behind ds::lightbox (ds::photo-grid's `lightbox` renders one).
 *
 *   x-data="dsLightbox({ name: 'trip', label: 'Photo :n of :total', dismissible: true })"
 *   x-ds-lightbox="trip"            on each opener: a name, not an expression
 *
 * An opener is a link to the full photo, usually around its thumbnail. A
 * plain click on one (no modifier key, the main button) opens the lightbox
 * of the same name at it, if there is one on the page, and is prevented;
 * anything else is followed, which is all that happens without the script.
 * The photos are every opener of that name in document order, hidden ones
 * included (ds::photo-grid's past `max`), read at each open: the full image
 * from data-ds-lightbox-src or the href; alt, thumbnail and size from the
 * img inside; caption, srcset and size from data-ds-lightbox-caption,
 * -srcset, -width and -height. ds::photo-grid writes all of them.
 *
 * The view is the modal recipe's layer (partials/modal.php: trap, Escape,
 * scroll lock, the stack, focus back out), and this fills it per photo:
 *
 *   - the dialog's name "Photo 2 of 5: alt", said in a status region on
 *     each move; the counter, the caption, previous and next (disabled at
 *     the ends), the link to the original, the thumbnail strip;
 *   - loading: after 100 ms without the decoded photo, data-ds-state
 *     "loading" on the panel, which shows the thumbnail blurred under the
 *     loader; "error" shows the message and Retry. Neighbours are fetched
 *     ahead. The new photo slides in from the side it came from, by the
 *     image's own motion-safe transition;
 *   - Left and Right (reading direction), Home and End move; swiping does
 *     too (shared/drag.js, axis decided as it starts), and a swipe down
 *     closes when `dismissible`;
 *   - zoom between fit and the photo's full size (at least twice fit): a
 *     click on it, a double tap, + and -, or the Zoom button; dragged to pan,
 *     arrows pan, two pointers pinch (shared/pan-zoom.js, as the avatar
 *     crop). Bounded so an edge never comes inside the stage;
 *   - a click on the empty stage around the photo closes it.
 *
 * Focus goes back to the opener of the photo last shown, if it can be seen,
 * else to the one it opened from. The scope exposes `dsOpen` and nothing else.
 */
import { drag } from '../shared/drag.js';
import { roving } from '../shared/roving.js';
import { clamp, edge, zoomAt, pointers } from '../shared/pan-zoom.js';

const LATE = 100;
const SLIDE = 40;
const TAP = 300;

export function lightbox(Alpine) {
    Alpine.directive('ds-lightbox', (el, { expression }, { cleanup }) => {
        const onClick = (event) => {
            if (event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            const box = document.querySelector(`[data-ds-lightbox="${CSS.escape(expression)}"]`);
            if (!box) return;
            event.preventDefault();
            box.dispatchEvent(new CustomEvent('ds-lightbox-open', { detail: el }));
        };
        el.addEventListener('click', onClick);
        cleanup(() => el.removeEventListener('click', onClick));
    });

    Alpine.data('dsLightbox', (options = {}) => {
        let control = null;

        return {
            dsOpen: false,

            init() {
                control = wire(this.$el, options, (open) => {
                    this.dsOpen = open;
                });
                this.$watch('dsOpen', (open) => open || control.closed());
            },

            destroy() {
                control?.teardown();
            },
        };
    });
}

function photoOf(el) {
    const img = el.querySelector('img');
    const d = el.dataset;
    return {
        el,
        src: d.dsLightboxSrc || el.getAttribute('href') || img?.getAttribute('src') || '',
        srcset: d.dsLightboxSrcset || '',
        alt: d.dsLightboxAlt ?? img?.getAttribute('alt') ?? '',
        thumb: img?.currentSrc || img?.getAttribute('src') || '',
        caption: d.dsLightboxCaption || '',
    };
}

function wire(root, options, setOpen) {
    const q = (s) => root.querySelector(s);
    const layer = q('[data-ds-lightbox-layer]');
    const panel = q('[data-ds-lightbox-panel]');
    const stage = q('[data-ds-lightbox-stage]');
    const image = q('[data-ds-lightbox-image]');
    const ghost = q('[data-ds-lightbox-placeholder]');
    const status = q('[data-ds-lightbox-status]');
    const strip = q('[data-ds-lightbox-strip]');
    const template = q('template[data-ds-lightbox-thumb]');
    const zoomButton = q('[data-ds-lightbox-zoom]');
    const original = q('[data-ds-lightbox-original]');
    const name = root.dataset.dsLightbox;

    let photos = [];
    let at = 0;
    let view = { x: 0, y: 0, zoom: 1 };
    let ticket = 0;
    let late = 0;
    let mode = null;
    let from = null;
    let pinchFrom = 1;
    let tapped = 0;

    const reduced = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
    const rtl = () => getComputedStyle(root).direction === 'rtl';
    const thumbs = () => (strip ? [...strip.querySelectorAll('button')] : []);
    const set = (selector, fn) => q(selector) && fn(q(selector));
    const still = (on) => stage.toggleAttribute('data-ds-still', on);
    const full = () => Math.max(2, image.naturalWidth / (image.clientWidth || 1));
    const label = () => {
        const p = photos[at];
        const said = String(options.label ?? 'Photo :n of :total').replace(':n', at + 1).replace(':total', photos.length);
        return p?.alt ? `${said}: ${p.alt}` : said;
    };

    function draw() {
        const W = stage.clientWidth;
        const H = stage.clientHeight;
        view.x = clamp(view.x, -edge(image.clientWidth * view.zoom, W), edge(image.clientWidth * view.zoom, W));
        view.y = clamp(view.y, -edge(image.clientHeight * view.zoom, H), edge(image.clientHeight * view.zoom, H));
        image.style.transform = view.zoom === 1 ? '' : `translate(${view.x}px, ${view.y}px) scale(${view.zoom})`;
        stage.toggleAttribute('data-ds-zoomed', view.zoom > 1);
        zoomButton?.setAttribute('aria-pressed', String(view.zoom > 1));
    }

    // About a point given from the stage's top-left, or its middle.
    function zoomTo(zoom, x, y) {
        const box = stage.getBoundingClientRect();
        zoomAt(view, clamp(zoom, 1, full()), x === undefined ? 0 : x - box.left - box.width / 2, y === undefined ? 0 : y - box.top - box.height / 2);
        if (view.zoom === 1) view = { x: 0, y: 0, zoom: 1 };
        draw();
    }

    const toggleZoom = (x, y) => zoomTo(view.zoom > 1 ? 1 : full(), x, y);

    function state(value) {
        panel.dataset.dsState = value;
    }

    async function show(index, direction = 0) {
        at = clamp(index, 0, photos.length - 1);
        const p = photos[at];
        const mine = ++ticket;
        view = { x: 0, y: 0, zoom: 1 };
        image.style.transform = '';
        image.style.translate = '';
        draw();

        panel.setAttribute('aria-label', label());
        if (direction) status.textContent = label();
        set('[data-ds-lightbox-counter]', (c) => (c.textContent = `${at + 1} / ${photos.length}`));
        set('[data-ds-lightbox-caption]', (c) => {
            c.textContent = p.caption;
            c.hidden = !p.caption;
        });
        set('[data-ds-lightbox-prev]', (b) => (b.disabled = at === 0));
        set('[data-ds-lightbox-next]', (b) => (b.disabled = at === photos.length - 1));
        if (original) original.href = p.src;
        thumbs().forEach((b, i) => b.setAttribute('aria-current', String(i === at)));
        stopRoving?.settle();
        if (p.el.checkVisibility?.()) layer._returnFocusTo = p.el;

        ghost.src = p.thumb;
        clearTimeout(late);
        if (!image.getAttribute('src') || panel.dataset.dsState === 'error') state('loading');
        else late = setTimeout(() => mine === ticket && state('loading'), LATE);

        const next = new Image();
        if (p.srcset) next.srcset = p.srcset;
        next.src = p.src;
        try {
            await next.decode();
        } catch {
            if (mine === ticket) {
                clearTimeout(late);
                state('error');
            }
            return;
        }
        if (mine !== ticket) return;
        clearTimeout(late);

        still(true);
        if (p.srcset) image.srcset = p.srcset;
        else image.removeAttribute('srcset');
        image.src = next.currentSrc || p.src;
        image.alt = p.alt;
        if (direction && !reduced()) {
            image.style.translate = `${direction * (rtl() ? -SLIDE : SLIDE)}px 0`;
            image.style.opacity = '0';
            void image.offsetWidth;
        }
        still(false);
        image.style.translate = '';
        image.style.opacity = '';
        state('ready');

        for (const n of [at + 1, at - 1]) if (photos[n]) new Image().src = photos[n].src;
    }

    const go = (index) => {
        if (index >= 0 && index < photos.length && index !== at) show(index, index > at ? 1 : -1);
    };

    function open(opener) {
        photos = [...document.querySelectorAll('[x-ds-lightbox]')].filter((el) => el.getAttribute('x-ds-lightbox') === name).map(photoOf);
        const index = Math.max(0, photos.findIndex((p) => p.el === opener));
        if (!photos.length) return;
        if (strip) {
            strip.replaceChildren(...photos.map((p, i) => {
                const button = template.content.firstElementChild.cloneNode(true);
                button.setAttribute('aria-label', p.alt || String(options.label ?? 'Photo :n of :total').replace(':n', i + 1).replace(':total', photos.length));
                button.querySelector('img').src = p.thumb;
                return button;
            }));
            strip.hidden = photos.length < 2;
        }
        // The recipe remembers what had focus as the layer opens.
        opener.focus?.({ preventScroll: true });
        image.removeAttribute('src');
        status.textContent = '';
        setOpen(true);
        show(index);
    }

    const stopRoving = strip
        ? roving(strip, {
            items: thumbs,
            current: () => thumbs()[at],
            moved: (button) => go(thumbs().indexOf(button)),
        })
        : null;

    const hands = pointers({
        pinch(ratio, x, y) {
            if (mode !== 'pinch') return;
            zoomTo(pinchFrom * ratio, x, y);
        },
    });

    const dragging = drag(stage, {
        slop: 8,
        swallowClick: true,
        press: (event) => (event.target.closest('button, a') || mode === 'pinch' ? null : stage),
        start(d) {
            mode = view.zoom > 1 ? 'pan' : Math.abs(d.dx) > Math.abs(d.dy) ? 'swipe' : options.dismissible && d.dy > 0 ? 'dismiss' : null;
            if (!mode) return false;
            from = { ...view };
            still(true);
        },
        move(d) {
            if (mode === 'pan') {
                view.x = from.x + d.dx;
                view.y = from.y + d.dy;
                draw();
            } else if (mode === 'swipe') image.style.translate = `${d.dx}px 0`;
            else if (mode === 'dismiss') {
                image.style.translate = `0 ${Math.max(0, d.dy)}px`;
                image.style.opacity = String(1 - Math.min(0.6, Math.max(0, d.dy) / stage.clientHeight));
            }
        },
        end(d) {
            const done = mode;
            mode = null;
            still(false);
            image.style.translate = '';
            image.style.opacity = '';
            if (done === 'swipe' && (Math.abs(d.dx) > stage.clientWidth / 4 || Math.abs(d.vx) > 0.5)) {
                go(at + ((d.dx < 0) !== rtl() ? 1 : -1));
            } else if (done === 'dismiss' && (d.dy > stage.clientHeight / 5 || d.vy > 0.5)) setOpen(false);
        },
        cancel() {
            if (mode !== 'pinch') mode = null;
            still(false);
            image.style.translate = '';
            image.style.opacity = '';
        },
    });

    function onPointerDown(event) {
        hands.down(event);
        if (hands.count === 2) {
            dragging.cancel();
            mode = 'pinch';
            pinchFrom = view.zoom;
            still(true);
        }
    }

    function onPointerUp(event) {
        hands.up(event);
        if (mode === 'pinch' && hands.count < 2) {
            mode = null;
            still(false);
        }
    }

    function onClick(event) {
        const button = event.target.closest('button');
        if (button) {
            if (button.matches('[data-ds-lightbox-prev]')) go(at - 1);
            else if (button.matches('[data-ds-lightbox-next]')) go(at + 1);
            else if (button.matches('[data-ds-lightbox-zoom]')) toggleZoom();
            else if (button.matches('[data-ds-lightbox-retry]')) show(at);
            else if (strip?.contains(button)) go(thumbs().indexOf(button));
            return;
        }
        if (event.target === stage || event.target === ghost) return setOpen(false);
        if (event.target !== image) return;
        // A tap zooms on the second of two; a mouse on the first.
        if (event.pointerType === 'touch' && event.timeStamp - tapped > TAP) {
            tapped = event.timeStamp;
            return;
        }
        tapped = 0;
        toggleZoom(event.clientX, event.clientY);
    }

    function onKeyDown(event) {
        if (event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey) return;
        const ahead = rtl() ? -1 : 1;
        const step = event.shiftKey ? 120 : 40;
        const pan = { ArrowLeft: [step, 0], ArrowRight: [-step, 0], ArrowUp: [0, step], ArrowDown: [0, -step] }[event.key];
        if (view.zoom > 1 && pan) {
            view.x += pan[0];
            view.y += pan[1];
            draw();
        } else if (event.key === 'ArrowLeft') go(at - ahead);
        else if (event.key === 'ArrowRight') go(at + ahead);
        else if (event.key === 'Home') go(0);
        else if (event.key === 'End') go(photos.length - 1);
        else if (event.key === '+' || event.key === '=') zoomTo(full());
        else if (event.key === '-' || event.key === '_') zoomTo(1);
        else return;
        event.preventDefault();
    }

    const onOpen = (event) => open(event.detail);
    const resized = new ResizeObserver(() => draw());
    const listeners = [
        [root, 'ds-lightbox-open', onOpen], [panel, 'click', onClick], [panel, 'keydown', onKeyDown],
        [stage, 'pointerdown', onPointerDown], [stage, 'pointermove', hands.move], [stage, 'pointerup', onPointerUp],
        [stage, 'pointercancel', onPointerUp], [image, 'dragstart', (event) => event.preventDefault()],
    ];
    for (const [target, type, fn] of listeners) target.addEventListener(type, fn);
    resized.observe(stage);

    return {
        closed() {
            ticket++;
            clearTimeout(late);
            dragging.cancel();
            hands.clear();
            mode = null;
            view = { x: 0, y: 0, zoom: 1 };
            draw();
        },

        teardown() {
            clearTimeout(late);
            dragging.stop();
            stopRoving?.();
            resized.disconnect();
            for (const [target, type, fn] of listeners) target.removeEventListener(type, fn);
        },
    };
}
