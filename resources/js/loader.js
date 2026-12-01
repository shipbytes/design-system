/*
 * The loader: how the core file gets the rest of the script, and only the
 * rest a page uses.
 *
 * The script ships as a core (the plumbing, the shared helpers and the small
 * common behaviours) and a part per heavy or rarely used behaviour
 * (resources/js/parts.json says which). ds::scripts writes the core and,
 * after it, a script element for every part the page's components asked for
 * while they rendered (Support\Behaviour records them), so on a normal page
 * every behaviour is registered before Alpine starts, exactly as with one
 * file. This covers what the server could not know: a component that arrives
 * later, in a Livewire morph, a wire:navigate or HTML a script inserted, or
 * one rendered after the include (a page that writes the include in its head
 * in the same template as its body).
 *
 * How: an Alpine init interceptor looks at each element as Alpine reaches it.
 * One whose x-data names a behaviour, or that carries a directive, from a
 * part that is not registered yet is set aside the way x-ignore sets an
 * element aside (Alpine leaves it and everything inside it alone), the part
 * is fetched once, with the include's nonce, and when it has registered the
 * element is handed back to Alpine.initTree. Until then it is the markup the
 * server rendered, which is the no-script state every component already has
 * to get right; nothing in it runs half-started, so there is no error and no
 * control that is wired to a behaviour that is not there.
 *
 * Alpine.interceptInit arrived in Alpine 3.11 (January 2023). With an older
 * Alpine the loader says so once and fetches nothing; ds::scripts' `all`
 * writes the single file instead.
 */
import { register, registered } from './shared/register.js';
import { listen } from './press.js';

const NAME = /\bds[A-Z]\w*/g;
const LOADER = Symbol.for('shipbytes.blade-ui:loader');

// A behaviour's Alpine name -> [part, its key in BEHAVIOURS].
const names = {};
// part -> { behaviours, promise, resolve }
const parts = new Map();
// Where the parts are: the include's URL template, each part's hash, the nonce.
let source = null;

function entry(part) {
    if (!parts.has(part)) parts.set(part, {});
    return parts.get(part);
}

/*
 * Called once by the core file as it runs, with the core's behaviours, the
 * table of what lives in which part, and the include's script element. A
 * second copy of the core on the page calls it again: the registry gives
 * both copies this one module, so the second only adds what it knows.
 */
export function core(behaviours, table, script) {
    Object.assign(names, table);
    // The presses that need no Alpine (press.js), from the moment the core runs.
    listen();

    if (!source && script && script.dataset && script.dataset.dsSrc) {
        let hashes = {};
        try {
            hashes = JSON.parse(script.dataset.dsParts || '{}');
        } catch {
            // A mangled attribute: every part is then fetched by failing,
            // which says so in the console, rather than a page that throws.
        }
        source = { template: script.dataset.dsSrc, hashes, nonce: script.nonce || script.getAttribute('nonce') || '' };
    }

    const boot = (Alpine) => {
        if (!Alpine) return;
        register(Alpine, behaviours);
        for (const part of parts.values()) if (part.behaviours) register(Alpine, part.behaviours);
        install(Alpine);
    };

    // Alpine from a CDN with `defer` arrives after this file and announces
    // itself; Livewire's defines window.Alpine first and starts it later.
    // Both can happen for one Alpine, and register() makes the second free.
    if (window.Alpine) boot(window.Alpine);
    document.addEventListener('alpine:init', () => boot(window.Alpine));
}

/* Called by a part's file as it runs, with what it registers. */
export function arrived(part, behaviours) {
    const it = entry(part);
    it.behaviours = behaviours;
    if (window.Alpine) register(window.Alpine, behaviours);
    if (it.resolve) it.resolve();
    it.promise = Promise.resolve();
}

function install(Alpine) {
    if (Alpine[LOADER]) return;
    Alpine[LOADER] = true;

    if (typeof Alpine.interceptInit !== 'function' || typeof Alpine.initTree !== 'function') {
        console.error('blade-ui: this Alpine is older than 3.11 and cannot wait for a part of the script; write <x-ds::scripts all /> to load it as one file.');
        return;
    }

    Alpine.interceptInit((el, skip) => {
        if (el._x_dsWaiting) return skip();
        const wanted = needs(Alpine, el);
        if (!wanted.length) return;

        el._x_dsWaiting = true;
        el._x_ignore = true;
        skip();

        Promise.all(wanted.map(load)).then(() => {
            if (!el._x_dsWaiting) return;
            delete el._x_dsWaiting;
            delete el._x_ignore;
            if (!el.isConnected) return;
            Alpine.initTree(el);
            // For whoever measured the page before this element started
            // (dsSaveBar's baseline): it has now.
            el.dispatchEvent(new CustomEvent('ds-started', { bubbles: true }));
        }, (error) => console.error(error.message));
    });
}

/* The parts an element needs that are not registered yet, by name. */
function needs(Alpine, el) {
    let out = null;
    const want = (name) => {
        const known = names[name];
        if (!known || registered(Alpine, known[1])) return;
        (out ??= new Set()).add(known[0]);
    };
    for (const { name, value } of el.attributes) {
        if (name === 'x-data') {
            for (const [found] of value.matchAll(NAME)) want(found);
        } else if (name.startsWith('x-ds-')) {
            want(name.slice(2).split(/[.:]/)[0]);
        }
    }
    return out ? [...out] : [];
}

/* Fetch a part once; resolves when it has registered. */
function load(part) {
    const it = entry(part);
    if (it.promise) return it.promise;

    it.promise = new Promise((resolve, reject) => {
        it.resolve = resolve;
        const hash = source && source.hashes[part];
        if (!hash) {
            reject(new Error(`blade-ui: this page needs the "${part}" part of the script, and no include said where it is. Is <x-ds::scripts /> in the layout?`));
            return;
        }
        const tag = document.createElement('script');
        tag.src = source.template.replace('{part}', part).replace('{hash}', hash);
        if (source.nonce) tag.nonce = source.nonce;
        tag.dataset.dsPart = part;
        tag.addEventListener('error', () => {
            it.promise = null;
            reject(new Error(`blade-ui: could not load the "${part}" part of the script from ${tag.src}`));
        });
        document.head.append(tag);
    });

    return it.promise;
}
