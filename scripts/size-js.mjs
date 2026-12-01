/**
 * What each behaviour costs: the table the core / chunk cut is chosen from.
 *
 * For every behaviour file BEHAVIOURS lists in resources/js/blade-ui.js: the
 * Alpine names it registers, the views that ask for them, its own module, and
 * the shared helpers it imports, with how many behaviours share each. Sizes
 * are of the module as the classic build writes it (wrapped, comments and
 * indentation stripped) and of the same text minified by esbuild, raw, gzip
 * (level 9) and brotli (quality 11), in bytes. A module's gzip size on its
 * own overstates its share of a compressed file, so the totals at the foot
 * are measured, not summed.
 *
 *   node scripts/size-js.mjs            the table
 *   node scripts/size-js.mjs --json     the same as JSON
 */
import { readFile, readdir } from 'node:fs/promises';
import { join, dirname, relative } from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';
import { gzipSync, brotliCompressSync, constants } from 'node:zlib';
import { transformSync } from 'esbuild';
import { collect, wrap, stripComments } from './build-js.mjs';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const SRC = join(ROOT, 'resources/js');

const gz = (s) => gzipSync(Buffer.from(s), { level: 9 }).length;
const br = (s) => brotliCompressSync(Buffer.from(s), { params: { [constants.BROTLI_PARAM_QUALITY]: 11 } }).length;
const min = (s) => transformSync(s, { minify: true, target: 'esnext', legalComments: 'none' }).code;
const measure = (s) => {
    const m = min(s);
    return { raw: Buffer.byteLength(s), min: Buffer.byteLength(m), minGz: gz(m), minBr: br(m), gz: gz(s), br: br(s) };
};

// BEHAVIOURS, in the order the plugin lists them, mapped to their files.
const plugin = await readFile(join(SRC, 'blade-ui.js'), 'utf8');
const importOf = new Map([...plugin.matchAll(/import \{ (\w+) \} from '\.\/(behaviours\/[\w-]+\.js)'/g)].map((m) => [m[1], m[2]]));
const order = plugin.match(/const BEHAVIOURS = \[([^\]]+)\]/)[1].split(',').map((s) => s.trim());

// Which names a behaviour registers: run it against an Alpine that records.
async function namesOf(file, fn) {
    const mod = await import(pathToFileURL(join(SRC, file)).href);
    const names = [];
    mod[fn](new Proxy({}, { get: (_, key) => (name) => { names.push(key === 'directive' ? `x-${name}` : name); return { before() {} }; } }));
    return names;
}

// Which views ask for a name.
async function views(dir) {
    const out = [];
    for (const e of await readdir(dir, { withFileTypes: true })) {
        const p = join(dir, e.name);
        if (e.isDirectory()) out.push(...(await views(p)));
        else if (e.name.endsWith('.blade.php')) out.push([relative(join(ROOT, 'resources/views'), p).replace(/^components\//, '').replace(/\.blade\.php$/, ''), await readFile(p, 'utf8')]);
    }
    return out;
}
const allViews = await views(join(ROOT, 'resources/views'));
const usedBy = (name) => allViews.filter(([, src]) => (name.startsWith('x-')
    ? new RegExp(`\\b${name}\\b`).test(src)
    : src.includes(`'${name}'`) || src.includes(`"${name}"`))).map(([v]) => v);

const rows = [];
const shared = new Map(); // file -> { users: Set, size }
for (const fn of order) {
    const file = importOf.get(fn);
    const mods = [...(await collect(join(SRC, file))).values()];
    const own = mods.find((m) => m.name === file);
    const deps = mods.filter((m) => m !== own).map((m) => m.name);
    for (const m of mods.filter((x) => x !== own)) {
        if (!shared.has(m.name)) shared.set(m.name, { users: new Set(), ...measure(stripComments(wrap(m))) });
        shared.get(m.name).users.add(fn);
    }
    const names = await namesOf(file, fn);
    rows.push({ fn, file, names, views: [...new Set(names.flatMap(usedBy))], deps, ...measure(stripComments(wrap(own))) });
}

// The whole classic build as it is today, and minified.
const everything = [...(await collect(join(SRC, 'global.js'))).values()];
const whole = `(function () {\n'use strict';\n${stripComments(everything.map(wrap).join('\n'))}\n})();\n`;
const total = measure(whole);

if (process.argv.includes('--json')) {
    console.log(JSON.stringify({ rows, shared: Object.fromEntries([...shared].map(([k, v]) => [k, { ...v, users: [...v.users] }])), total }, null, 2));
    process.exit(0);
}

const kb = (n) => (n / 1024).toFixed(1).padStart(6);
console.log('\nBehaviours, largest first (own module only; kB of 1,024 bytes)\n');
console.log('behaviour        stripped  min  min.gz min.br  registers / used by / shared helpers');
for (const r of [...rows].sort((a, b) => b.raw - a.raw)) {
    console.log(`${r.fn.padEnd(16)} ${kb(r.raw)} ${kb(r.min)} ${kb(r.minGz)} ${kb(r.minBr)}  ${r.names.join(' ')} — ${r.views.join(', ') || '(documented only)'}${r.deps.length ? ` — ${r.deps.map((d) => d.replace('shared/', '')).join(' ')}` : ''}`);
}
console.log('\nShared helpers\n');
console.log('helper              stripped  min  min.gz  used by');
for (const [name, s] of [...shared].sort((a, b) => b[1].raw - a[1].raw)) {
    console.log(`${name.padEnd(19)} ${kb(s.raw)} ${kb(s.min)} ${kb(s.minGz)}  ${[...s.users].join(' ')}`);
}
console.log('\nThe whole classic build');
console.log(`  as shipped (stripped): ${kb(total.raw)} raw ${kb(total.gz)} gzip ${kb(total.br)} brotli`);
console.log(`  minified:              ${kb(total.min)} raw ${kb(total.minGz)} gzip ${kb(total.minBr)} brotli\n`);
