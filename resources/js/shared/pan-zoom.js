/*
 * A picture moved and scaled under a fixed box: what avatar-upload's crop
 * and the lightbox's zoom share. Registers nothing.
 *
 * A view is { x, y, zoom }: the picture's offset from the middle of the box
 * in pixels, and its scale over the size it is drawn at to begin with.
 *
 *   const hands = pointers({ pan(dx, dy), pinch(ratio, x, y) });
 *   hands.down(event); hands.move(event); hands.up(event); hands.clear();
 *
 * pointers() follows every pointer pressed on one element: one moving pans
 * by what it moved (when `pan` is given), two pinch, `ratio` being their
 * spread over what it was when the second came down and x, y the point
 * between them. The caller captures the pointers and keeps its own view.
 */

export const clamp = (n, low, high) => Math.min(high, Math.max(low, n));

/*
 * How far the picture may move off centre along one axis before an edge of
 * it comes inside the box: half of what it overhangs, or nothing.
 */
export const edge = (extent, box) => Math.max(0, (extent - box) / 2);

/*
 * Scale the view to `zoom` about a point (x, y from the middle of the box),
 * so what is under that point stays under it. About the middle by default.
 */
export function zoomAt(view, zoom, x = 0, y = 0) {
    const k = zoom / view.zoom;
    view.x = x - (x - view.x) * k;
    view.y = y - (y - view.y) * k;
    view.zoom = zoom;
}

export function pointers(hooks) {
    const at = new Map();
    let spread = 0;

    const apart = () => {
        const [[ax, ay], [bx, by]] = [...at.values()];
        return [Math.hypot(ax - bx, ay - by) || 1, (ax + bx) / 2, (ay + by) / 2];
    };

    return {
        get count() {
            return at.size;
        },
        down(event) {
            at.set(event.pointerId, [event.clientX, event.clientY]);
            if (at.size === 2) spread = apart()[0];
        },
        move(event) {
            const last = at.get(event.pointerId);
            if (!last) return;
            at.set(event.pointerId, [event.clientX, event.clientY]);
            if (spread && at.size > 1) {
                const [now, x, y] = apart();
                hooks.pinch?.(now / spread, x, y);
            } else {
                hooks.pan?.(event.clientX - last[0], event.clientY - last[1]);
            }
        },
        up(event) {
            at.delete(event.pointerId);
            if (at.size < 2) spread = 0;
        },
        clear() {
            at.clear();
            spread = 0;
        },
    };
}
