/**
 * Are the docs screenshots deterministic?
 *
 *   npm run check:docs-stable            # the representative subset, twice
 *   node scripts/check-docs-stable.mjs 3 # three runs
 *   DS_SHOTS=block-sign-in node scripts/check-docs-stable.mjs
 *
 * Runs build-docs.mjs on a subset of shots N times (default 2), each run a
 * fresh process writing into its own folder under .docs-stable/ (DS_OUT), and
 * fails if any image's BYTES differ between runs. docs/images/ is not touched.
 *
 * RELEASE.md asks that two `npm run build:docs` in a row leave docs/images/
 * unchanged. Until batch 31 that failed quietly on a loaded machine: Chromium
 * re-rastered only the changed part of a tile, and switched subpixel text on
 * and off under a fading modal, both on timing, so a few block images came
 * out slightly different on every build (build-docs.mjs, the launch flags).
 * A full build takes ten minutes or more; this takes a few, on the shots
 * that showed it.
 *
 * Not part of `npm test`: two runs cost more than the whole behaviour suite
 * adds, and it needs the docs build's PHP and Tailwind steps.
 */
import { readFile, readdir, rm, mkdir } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { spawn } from 'node:child_process';
import { inflateSync } from 'node:zlib';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const WORK = join(ROOT, '.docs-stable');

/*
  The subset: shots that were seen to differ between runs (the block images
  with rounded controls on a 1x desktop pane, the bell's badge, a modal opened
  over a dim), a phone shot at 2x, and components that are operated (opened,
  hovered) before the picture. Prefixes, as DS_SHOTS takes them.
*/
const SUBSET = [
    'button',
    'select',
    'modal',
    'line-chart',
    'date-picker',
    'block-team-members',
    'block-every-input',
    'block-notification-center',
    'block-roles-permissions-create-errors',
].join(',');

const runs = Math.max(2, Number(process.argv[2] ?? 2));
const shots = process.env.DS_SHOTS || SUBSET;

const buildOnce = (out) => new Promise((done, fail) => {
    const child = spawn(process.execPath, [join(ROOT, 'scripts/build-docs.mjs')], {
        cwd: ROOT,
        env: { ...process.env, DS_SHOTS: shots, DS_OUT: out },
        stdio: ['ignore', 'pipe', 'pipe'],
    });
    let log = '';
    child.stdout.on('data', (d) => (log += d));
    child.stderr.on('data', (d) => (log += d));
    child.on('close', (code) => (code === 0 ? done() : fail(new Error(`build-docs exited ${code}:\n${log.slice(-3000)}`))));
});

/*
  Decoded only to say WHERE two images differ, which is what the next person
  needs to find the cause. 8-bit RGB or RGBA, not interlaced: what Chromium
  writes.
*/
const decode = (buf) => {
    let at = 8, width, height, channels;
    const idat = [];
    while (at < buf.length) {
        const length = buf.readUInt32BE(at);
        const type = buf.toString('ascii', at + 4, at + 8);
        const data = buf.subarray(at + 8, at + 8 + length);
        if (type === 'IHDR') {
            width = data.readUInt32BE(0);
            height = data.readUInt32BE(4);
            channels = { 2: 3, 6: 4 }[data[9]];
            if (data[8] !== 8 || !channels || data[12] !== 0) return null;
        } else if (type === 'IDAT') idat.push(data);
        at += 12 + length;
    }
    const raw = inflateSync(Buffer.concat(idat));
    const stride = width * channels;
    const px = Buffer.alloc(stride * height);
    for (let y = 0; y < height; y++) {
        const filter = raw[y * (stride + 1)];
        const line = raw.subarray(y * (stride + 1) + 1, (y + 1) * (stride + 1));
        for (let x = 0; x < stride; x++) {
            const a = x >= channels ? px[y * stride + x - channels] : 0;
            const b = y ? px[(y - 1) * stride + x] : 0;
            const c = x >= channels && y ? px[(y - 1) * stride + x - channels] : 0;
            const p = a + b - c;
            const pa = Math.abs(p - a), pb = Math.abs(p - b), pc = Math.abs(p - c);
            const predict = [0, a, b, (a + b) >> 1, pa <= pb && pa <= pc ? a : pb <= pc ? b : c][filter];
            px[y * stride + x] = (line[x] + predict) & 0xff;
        }
    }
    return { width, height, channels, px };
};

const where = (a, b) => {
    const [p, q] = [decode(a), decode(b)];
    if (!p || !q) return 'bytes differ';
    if (p.width !== q.width || p.height !== q.height) return `size ${p.width}×${p.height} vs ${q.width}×${q.height}`;
    let count = 0, most = 0, x0 = Infinity, y0 = Infinity, x1 = -1, y1 = -1;
    for (let y = 0; y < p.height; y++) {
        for (let x = 0; x < p.width; x++) {
            let d = 0;
            for (let c = 0; c < 3; c++) {
                d = Math.max(d, Math.abs(p.px[(y * p.width + x) * p.channels + c] - q.px[(y * q.width + x) * q.channels + c]));
            }
            if (!d) continue;
            count++;
            most = Math.max(most, d);
            x0 = Math.min(x0, x); y0 = Math.min(y0, y); x1 = Math.max(x1, x); y1 = Math.max(y1, y);
        }
    }
    return count
        ? `${count} px, up to ${most} levels, in x ${x0}–${x1}, y ${y0}–${y1}`
        : 'same pixels, different encoding';
};

await rm(WORK, { recursive: true, force: true });
const dirs = [];
for (let i = 1; i <= runs; i++) {
    const out = join(WORK, `run-${i}`);
    await mkdir(out, { recursive: true });
    const load = existsSync('/proc/loadavg') ? ` (load ${(await readFile('/proc/loadavg', 'utf8')).split(' ')[0]})` : '';
    console.log(`run ${i} of ${runs}${load}: DS_SHOTS=${shots}`);
    await buildOnce(out);
    dirs.push(out);
}

const files = (await readdir(dirs[0])).filter((f) => f.endsWith('.png')).sort();
if (!files.length) {
    console.error('no images were written: does DS_SHOTS match any shot?');
    process.exit(1);
}

let differ = 0;
for (const file of files) {
    const first = await readFile(join(dirs[0], file));
    for (const dir of dirs.slice(1)) {
        const other = existsSync(join(dir, file)) ? await readFile(join(dir, file)) : null;
        if (other && first.equals(other)) continue;
        differ++;
        console.log(`  \x1b[31m✗\x1b[0m ${file}, ${dir.split('/').pop()}: ${other ? where(first, other) : 'missing'}`);
    }
}

if (differ) {
    console.error(`\n${differ} image(s) differ between runs; the runs are kept in .docs-stable/ to compare.`);
    process.exit(1);
}

await rm(WORK, { recursive: true, force: true });
console.log(`\n  ${files.length} images, byte-identical across ${runs} runs`);
