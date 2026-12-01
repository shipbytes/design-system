/*
 * Registering behaviours with an Alpine, each at most once.
 *
 * The script reaches a page in pieces (the core, and a part per heavy
 * behaviour), and may reach it twice: the include in a layout and a Vite
 * import of the ES module, or two includes. Each behaviour is marked on the
 * Alpine it registered with by its own Symbol.for key, which every copy of
 * the script shares, so whichever copy or piece gets there first registers
 * it and the rest stand down. Keyed by the name it has in BEHAVIOURS (an
 * object, so the key is a property name, which minifying never renames).
 */
export function register(Alpine, behaviours) {
    for (const [name, fn] of Object.entries(behaviours)) {
        const key = Symbol.for(`shipbytes.blade-ui:${name}`);
        if (Alpine[key]) continue;
        Alpine[key] = true;
        fn(Alpine);
    }
    // The 1.x mark, "the script has registered on this Alpine", which a host
    // or a test may look for; set by every copy and piece, read by none.
    Alpine[Symbol.for('shipbytes.blade-ui')] = true;
}

/** Whether a behaviour (by its BEHAVIOURS key) is registered on this Alpine. */
export function registered(Alpine, name) {
    return Boolean(Alpine && Alpine[Symbol.for(`shipbytes.blade-ui:${name}`)]);
}
