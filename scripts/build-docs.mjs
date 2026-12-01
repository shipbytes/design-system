/**
 * Documentation screenshots.
 *
 * Renders the REAL components through a host Laravel app, compiles exactly the
 * CSS that output needs, and photographs each one — light and dark side by side
 * in a single image, so the two themes can never drift apart in the docs.
 *
 *   node scripts/build-docs.mjs <path-to-host-app>
 *
 * Writes docs/images/<component>.png.
 *
 * The images are COMMITTED, because regenerating them needs a host app and a
 * browser and most people reading the docs have neither. Re-run this whenever a
 * component's appearance changes; `npm test` cannot tell you that it has.
 *
 * Needs a Chromium. It looks for one in DS_CHROME, then in the Playwright
 * browser cache, then in the usual system locations.
 */
import { readFile, writeFile, mkdir, rm, readdir } from 'node:fs/promises';
import { existsSync } from 'node:fs';
import { join, dirname } from 'node:path';
import { homedir } from 'node:os';
import { fileURLToPath } from 'node:url';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';
import { findChromium, NO_BROWSER, useDiskTmp } from './chromium.mjs';

const run = promisify(execFile);
const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const TMP = join(ROOT, '.docs-tmp');
// DS_OUT writes the images somewhere else (check-docs-stable.mjs compares
// two runs that way without touching the committed ones).
const OUT = process.env.DS_OUT || join(ROOT, 'docs/images');

const CHROME = await findChromium();
if (!CHROME) {
    console.error('\n' + NO_BROWSER);
    process.exit(1);
}

let chromium;
try {
    ({ chromium } = await import('playwright-core'));
} catch {
    console.error('\nplaywright-core is not installed — run `npm install`.\n');
    process.exit(1);
}

await rm(TMP, { recursive: true, force: true });
await mkdir(TMP, { recursive: true });
await mkdir(OUT, { recursive: true });

// ---------------------------------------------------------------- 1. render

console.log('\nrendering specimens through Laravel…');

/*
  Rendered by scripts/render.php, which boots Laravel through testbench — so this
  needs no host application. NOT `php artisan tinker --execute`: PsySH rewrites
  the markup on its way out, turning `...` into `..`, which breaks every spread
  operator in a component. See CLAUDE.md.
*/
let specimens;
try {
    const { stdout } = await run('php', [join(ROOT, 'scripts/render.php'), join(ROOT, 'scripts/docs-specimens.blade.php')], {
        cwd: ROOT,
        maxBuffer: 32 * 1024 * 1024,
    });
    specimens = stdout;
} catch (err) {
    console.error('render failed:');
    console.error(String(err.stderr || err).slice(0, 1200));
    console.error('\nIf this is a fresh clone, run `composer install` first.');
    process.exit(1);
}

if (!specimens.includes('<!--ds-canary [...ok]-->')) {
    console.error('the renderer altered the markup on its way out — the images would be a lie.');
    process.exit(1);
}
specimens = specimens.replace('<!--ds-canary [...ok]-->', '');

if (/<x-ds::|<x-dynamic-component/.test(specimens)) {
    console.error('render produced uncompiled component tags:');
    console.error(specimens.match(/<x-[^>]{0,120}/)?.[0]);
    process.exit(1);
}

await writeFile(join(TMP, 'specimens.html'), specimens);
console.log(`  ${(specimens.length / 1024).toFixed(1)} kB of specimen markup`);

/*
  The blocks (see tests/Blocks.php): each docs page's markup section is
  rewritten from the block's views first, so the code a reader copies and the
  picture above it come from the same files; then every state is rendered, so
  the CSS compiled below covers all of them, not just the one photographed.
*/
console.log('rendering the blocks…');
const { stdout: synced } = await run('php', [join(ROOT, 'scripts/blocks.php'), 'sync'], { cwd: ROOT });
process.stdout.write(synced);
const blocks = JSON.parse((await run('php', [join(ROOT, 'scripts/blocks.php'), 'render'], {
    cwd: ROOT,
    maxBuffer: 64 * 1024 * 1024,
})).stdout);

// A block's document is the host's base layout (docs/README.md, Blocks):
// this body, the include in the head, Alpine after everything.
const BLOCK_BODY = 'min-h-dvh bg-surface-sunken font-sans text-fg-body antialiased';
await writeFile(join(TMP, 'include.blade.php'), '<x-ds::scripts inline />');
const blockInclude = (await run('php', [join(ROOT, 'scripts/render.php'), join(TMP, 'include.blade.php')], {
    cwd: ROOT,
    maxBuffer: 32 * 1024 * 1024,
})).stdout.replace('<!--ds-canary [...ok]-->', '');
await writeFile(
    join(TMP, 'blocks.html'),
    `<body class="${BLOCK_BODY}">\n` + Object.values(blocks).flatMap((b) => Object.values(b.states)).join('\n'),
);

// ---------------------------------------------------------------- 2. css

console.log('compiling the CSS that markup needs…');

await writeFile(
    join(TMP, 'in.css'),
    `@import "tailwindcss";
@import "${join(ROOT, 'dist/tokens.css')}";
@import "${join(ROOT, 'dist/theme.css')}";
@source "${join(TMP, 'specimens.html')}";
@source "${join(TMP, 'blocks.html')}";
`,
);

await run('npx', ['@tailwindcss/cli', '-i', join(TMP, 'in.css'), '-o', join(TMP, 'out.css')], {
    cwd: ROOT,
    maxBuffer: 32 * 1024 * 1024,
});

const css = await readFile(join(TMP, 'out.css'), 'utf8');

// ---------------------------------------------------------------- 3. page

/*
  The viewport is 1000px WIDE on purpose: under Tailwind's `lg` (1024px) so the
  bottom nav and the sheet — both `lg:hidden` — actually render, and over `sm`
  (640px) so everything else takes its desktop size. A media query reads the
  viewport, not the container, so this is the only lever there is.
*/
/*
  Alpine is loaded, so components that manage their OWN state photograph in the
  state a reader actually meets them in — a select and a tooltip render closed,
  and the script below opens the ones whose image should show them open.

  Overlays are unaffected: `open="true"` with no x-data ancestor means Alpine
  never claims them, so they render visible, which is what their image needs.
*/
const alpine = await readFile(join(ROOT, 'node_modules/alpinejs/dist/cdn.min.js'), 'utf8');

/*
  The font is carried INTO the page, from a dev dependency, as `Inter` — the
  first entry of tokens/typography.json's sans stack and the face the system is
  drawn in. Left to the host, the stack fell through to whatever sans the
  machine had: the images committed before 2.0 were part DejaVu Sans and part
  Noto Sans, depending on which machine last regenerated them, so every rebuild
  rewrote images whose components had not changed. Embedded as data URIs rather
  than linked, so nothing depends on how Chromium resolves file:// fonts, and
  never fetched from a CDN, so the build stays offline and pinned by the lock.
*/
const fontDir = join(ROOT, 'node_modules/@fontsource-variable/inter');
if (!existsSync(join(fontDir, 'index.css'))) {
    console.error('\n@fontsource-variable/inter is not installed — run `npm install`.\n');
    process.exit(1);
}
let fontCss = (await readFile(join(fontDir, 'index.css'), 'utf8')).replaceAll("'Inter Variable'", 'Inter');
for (const [ref, file] of [...fontCss.matchAll(/url\(\.\/files\/([^)]+)\)/g)].map((m) => [m[0], m[1]])) {
    const data = (await readFile(join(fontDir, 'files', file))).toString('base64');
    fontCss = fontCss.replace(ref, `url(data:font/woff2;base64,${data})`);
}

// The charset is not optional: a file:// page without one is read as
// windows-1252, and every literal £ or é in a specimen photographs as Â£, Ã©.
const page = `<meta charset="utf-8">
<style>
${fontCss}
</style>
<style>
${css}
</style>
<style>
  body { margin: 0; background: #fff; }
  [x-cloak] { display: none !important; }
  .shot { width: 1000px; display: grid; grid-template-columns: 1fr 1fr; }
  .shot-wide { width: 1360px; }
  /* A 2xl drawer is 672px. In a 680px pane it fills the whole thing and the
     picture then shows a screen, not a drawer — the one distinction that
     size exists to preserve. 900px a side leaves the page visible behind it. */
  .shot-widest { width: 1800px; }
  .pane { padding: 28px; overflow: hidden; }
  /* A divider between the two themes, so the seam is deliberate rather than
     looking like a rendering artefact in the image. */
  .pane + .pane { box-shadow: inset 1px 0 0 rgb(128 128 128 / 0.35); }
  .shot-overlay .pane { height: 400px; padding: 0; }
  .shot-short .pane { height: 220px; padding: 0; }
  .shot-tall .pane { height: 320px; }
  .shot-calendar .pane { height: 460px; }
  .shot-colour .pane { height: 540px; }
  /* The crop dialog, open: taller than an overlay pane, because the stage
     is square and the zoom and the footer sit under it. */
  .shot-crop .pane { height: 700px; }
  /* Animations are frozen: a pulsing skeleton or a spinning button photographs
     at a random frame, so the image would change on every run and the diff
     would be noise.

     TRANSITIONS are left alone. Alpine drives x-transition by reading the
     computed duration, and killing transitions globally can leave an element
     parked at its enter-start state — opacity-0 — which photographs as an
     empty box. They are waited out below instead.

     The scroll area's edge shadows are let through: they are scroll-driven,
     not timed, so they photograph the same on every run, and frozen they
     would not photograph at all. */
  *:not([data-ds-scroll-edge]), *::before, *::after { animation: none !important; }
</style>
${specimens}
<script>${alpine}</script>
`;

await writeFile(join(TMP, 'page.html'), page);

// ---------------------------------------------------------------- 4. shoot

console.log(`photographing with ${CHROME}…\n`);

const dropTmp = await useDiskTmp(ROOT);
/*
  Two flags, so the same page always rasterises to the same pixels. Batch 31
  found each by rendering one block twenty times on a loaded machine; without
  them two builds in a row rewrote a handful of block images.

  --disable-partial-raster: every tile is rasterised whole, never just the
  part that changed since the last frame. An anti-aliased edge drawn under
  that clip can land a colour level off the same edge drawn whole, and which
  parts get repainted depends on timing (Alpine starting, a frame growing, a
  click's hover). The rounded selects in block-team-members and
  block-every-input, the bell's badge in block-notification-center, and the
  indeterminate boxes under the dim in block-roles-permissions-create-errors
  differed on up to 7 renders in 10 (1 to 69 pixels, 1 to 51 levels); with
  whole tiles, none in 20, under twice the usual load.

  --disable-lcd-text: text is anti-aliased in grey, never in colour per
  subpixel. Chromium turns subpixel text off for a layer while something
  over it animates (a modal's dim fading in) and turns it back on only when
  it next happens to re-raster, so the text under an open modal came out in
  either form: block-roles-permissions-create-errors, 2 renders in 20 under
  load, 4,000+ pixels. Grey text is also what a reader's screen gets right
  whatever its subpixel order, and what survives the image being scaled.
*/
const browser = await chromium.launch({ executablePath: CHROME, args: ['--disable-partial-raster', '--disable-lcd-text'] });
const tab = await browser.newPage({
    viewport: { width: 1000, height: 900 },
    deviceScaleFactor: 2,
});

const problems = [];
tab.on('pageerror', (e) => problems.push(String(e)));

await tab.goto('file://' + join(TMP, 'page.html'), { waitUntil: 'networkidle' });
await tab.waitForTimeout(600);

// A face is only fetched once text asks for it, and `swap` paints the fallback
// meanwhile — so wait for every weight the scale uses, and refuse to shoot if
// any of them did not arrive rather than photograph the host's fallback again.
const missingWeights = await tab.evaluate(async () => {
    const weights = [400, 500, 600, 700];
    await Promise.all(weights.map((w) => document.fonts.load(`${w} 14px Inter`)));
    await document.fonts.ready;
    const loaded = [...document.fonts].some((f) => f.family.replace(/"/g, '') === 'Inter' && f.status === 'loaded');
    return weights.filter((w) => !loaded || !document.fonts.check(`${w} 14px Inter`));
});
if (missingWeights.length) {
    console.error(`Inter did not load (weights ${missingWeights.join(', ')}) — the images would use a host font.`);
    process.exit(1);
}

const names = await tab.$$eval('[data-shot]', (nodes) => nodes.map((n) => n.dataset.shot));

/*
  Components whose open state lives inside themselves have to be operated, not
  configured — which is the point: the image then shows what the component
  actually does, not a pose arranged for the photograph.

  Both panes of a shot get the same treatment, so light and dark match.
*/
// A pointer resting on an element, as x-ds-chart hears one: a pointermove
// at its middle, bubbling to the plot. Nothing at the document listens.
const hoverAt = (locator) =>
    locator.evaluate((el) => {
        const r = el.getBoundingClientRect();
        el.dispatchEvent(new PointerEvent('pointermove', {
            bubbles: true, pointerType: 'mouse', clientX: r.left + r.width / 2, clientY: r.top + r.height / 2,
        }));
    });

const OPERATE = {
    /*
     * Dispatched directly on the element, and NOT bubbling.
     *
     * A real click reaches the document, and every open dropdown and listbox is
     * listening there for exactly that in order to close itself — so operating
     * the second pane closed the first, and the light half of the image came
     * back empty. `focus()` has the same problem for a different reason: focus
     * lives on one element at a time, so focusing the dark pane's trigger blanks
     * the light one's tooltip.
     *
     * A non-bubbling event still fires the listener on the element itself, which
     * is where Alpine put it, and nothing else ever hears it.
     */
    select: async (pane) =>
        pane.locator('[data-ds-select-trigger]').dispatchEvent('click', { bubbles: false }),
    tooltip: async (pane) => pane.locator('[data-ds-tooltip]').dispatchEvent('mouseenter'),
    // A mouse resting on the name, as dsHoverCard hears it: a pointerover
    // that bubbles to the card's root, and then the half-second it waits
    // before opening. Nothing at the document listens for pointerover.
    'hover-card': async (pane) => {
        await pane.locator('[data-shot-hover]').dispatchEvent('pointerover', { bubbles: true, pointerType: 'mouse' });
        await tab.waitForTimeout(650);
    },
    // A right-click on the second row, as the region hears it: a
    // contextmenu at a point, on the region itself and not bubbling.
    'context-menu': async (pane) =>
        pane.locator('[data-shot-region]').evaluate((el) => {
            const r = el.getBoundingClientRect();
            el.dispatchEvent(new MouseEvent('contextmenu', {
                bubbles: false, cancelable: true, button: 2, clientX: r.left + 150, clientY: r.top + 70,
            }));
        }),
    'date-picker': async (pane) =>
        pane.locator('[data-ds-date-trigger]').dispatchEvent('click', { bubbles: false }),
    combobox: async (pane) => pane.locator('input[type="text"]').dispatchEvent('focus'),
    // Typed the way the reader would, through the input event the meter
    // listens for, and the first field revealed with its own button. Neither
    // event bubbles past what it needs: the meter listens on the document for
    // input, and the reveal on its button for the click.
    'password-strength': async (pane) => {
        for (const field of await pane.locator('[data-shot-type]').all()) {
            await field.evaluate((el) => {
                el.value = el.dataset.shotType;
                el.dispatchEvent(new Event('input', { bubbles: true }));
            });
        }
        await pane.locator('button[aria-pressed]').first().dispatchEvent('click', { bubbles: false });
    },
    // Pressed for real: the image shows the copied face the reader sees, for
    // the 1.5 s it lasts, beside a button at rest.
    // A pointer over one toolbar item, so the image shows the highlight the
    // toolbar draws under it. Dispatched on the item and bubbling to the
    // toolbar, where x-ds-glide listens; nothing at the document does.
    toolbar: async (pane) =>
        pane.locator('[data-shot-hover]').dispatchEvent('pointermove', { bubbles: true, pointerType: 'mouse' }),
    'copy-button': async (pane) =>
        pane.locator('[data-shot-press]').dispatchEvent('click', { bubbles: false }),
    // The trigger pressed, so the image shows the question in its place.
    // The click is heard by a listener capturing on the component, which a
    // non-bubbling event still passes on its way down. Focus is then taken
    // off Cancel, or the ring would be drawn in one pane and not the other.
    'confirm-button': async (pane) => {
        await pane.locator('[data-shot-press] [data-ds-confirm-trigger]').dispatchEvent('click', { bubbles: false });
        await tab.waitForTimeout(100);
        await tab.evaluate(() => document.activeElement?.blur());
    },
    // A pointer resting near the eighth day, as x-ds-chart hears it: a
    // pointermove at a point, bubbling to the plot, which picks the nearest
    // point and shows its readout. Nothing at the document listens for it.
    'line-chart': async (pane) =>
        pane.locator('[data-shot-hover] [data-ds-chart-mark][data-ds-at="7"][data-ds-in="0"]').evaluate((el) => {
            const r = el.getBoundingClientRect();
            el.dispatchEvent(new PointerEvent('pointermove', {
                bubbles: true, pointerType: 'mouse', clientX: r.left + r.width / 2, clientY: r.top + r.height / 2,
            }));
        }),
    // The same resting pointer on one mark of each of the batch 13 charts:
    // the storage bar's video segment, a cell inside the waffle's second
    // part (not its first, so the readout stands beside the cell it is
    // over), the middle ring, and the slope chart's Social in Q2.
    'split-bar': async (pane) => hoverAt(pane.locator('[data-shot-hover] [data-ds-chart-mark][data-ds-at="1"]')),
    'waffle-chart': async (pane) => hoverAt(pane.locator('[data-shot-hover] [data-ds-chart-piece="1"]').nth(12)),
    'activity-rings': async (pane) => hoverAt(pane.locator('[data-shot-hover] [data-ds-chart-mark][data-ds-at="1"]')),
    'slope-chart': async (pane) => hoverAt(pane.locator('[data-shot-hover] [data-ds-chart-mark][data-ds-at="1"][data-ds-in="2"]')),
    // Batch 14, each placed so the readout covers no words: the checkout's
    // Payment, whose readout fits between its value and its bar; Acme's
    // Reliability, whose readout stands below the centre, clear of the
    // numbered axis; a tile whose readout stands over the empty middle of
    // the tile above it.
    'funnel-chart': async (pane) => hoverAt(pane.locator('[data-shot-hover] [data-ds-chart-mark][data-ds-at="2"]')),
    'radar-chart': async (pane) => hoverAt(pane.locator('[data-shot-hover] [data-ds-chart-mark][data-ds-at="3"][data-ds-in="0"]')),
    'treemap': async (pane) => hoverAt(pane.locator('[data-shot-hover] [data-ds-chart-mark][data-ds-label="Tools"]')),
    // A click no press began, as a screen reader sends one: it arms.
    'hold-button': async (pane) =>
        pane.locator('[data-shot-press]').dispatchEvent('click', { bubbles: false }),
    // A press on the field, as dsTimePicker hears it: it opens the list at
    // the chosen time without moving focus, so the other pane stays open.
    'time-picker': async (pane) =>
        pane.locator('[data-ds-time-input]').dispatchEvent('click', { bubbles: false }),
    // The text pressed: the field opens in its place. Bubbling, because
    // dsInlineEdit listens on its root, and harmless, because nothing at the
    // document closes an inline edit on a click. Buttons mode keeps it open
    // when the other pane's press takes focus away; focus is then taken off
    // the field, or the ring would show in one pane and not the other.
    'inline-edit': async (pane) => {
        await pane.locator('[data-shot-press] [data-ds-inline-read]').dispatchEvent('click', { bubbles: true });
        await tab.waitForTimeout(100);
        await tab.evaluate(() => document.activeElement?.blur());
    },
    // Scrolled the way the reader would, part way, so both edges have more
    // past them and the image shows both shadows.
    'scroll-area': async (pane) =>
        pane.locator('[data-ds-scroll-viewport]').evaluate((el) => { el.scrollTop = 56; }),
    // Opened by the event that names each pane's palette, and "in" typed
    // into it the way the reader would, so the image shows the filter and
    // its ranking. Focus is then taken off the field, or its ring would show
    // in one pane and not the other.
    'command-palette': async (pane) => {
        await pane.locator('[data-ds-command]').evaluate((el) => {
            window.dispatchEvent(new CustomEvent('open-command-palette', { detail: { name: el.dataset.shotName } }));
        });
        await tab.waitForTimeout(350);
        await pane.locator('[data-ds-command-input]').evaluate((el) => {
            el.value = 'in';
            el.dispatchEvent(new Event('input', { bubbles: true }));
        });
        await tab.waitForTimeout(50);
        await tab.evaluate(() => document.activeElement?.blur());
    },
    // A drag part way along, as dsSortable hears one: a press on the second
    // row's handle and a pointer moved 40px down, its edge past the third
    // row's middle, so that row has slid up and the placeholder shows where
    // it lands;
    // dispatched on the row so both panes can be mid-drag at once.
    'sortable-list': async (pane) =>
        pane.locator('[data-shot-drag]').evaluate(async (row) => {
            const handle = row.querySelector('[data-ds-sortable-handle]').getBoundingClientRect();
            const at = { clientX: handle.left + handle.width / 2, clientY: handle.top + handle.height / 2, pointerId: 7, pointerType: 'mouse', isPrimary: true, bubbles: true, button: 0, buttons: 1 };
            row.querySelector('[data-ds-sortable-handle]').dispatchEvent(new PointerEvent('pointerdown', at));
            for (const dy of [6, 20, 40]) {
                row.dispatchEvent(new PointerEvent('pointermove', { ...at, clientY: at.clientY + dy }));
                await new Promise((done) => requestAnimationFrame(done));
            }
        }),
    // Typed the way the reader would: the trigger as a typed character, then
    // two letters, each an input event with the inputType and data the
    // behaviour reads to tell typing from a paste. The field is never
    // focused, so the other pane's typing cannot close this one's list.
    'mention-input': async (pane) =>
        pane.locator('[data-ds-mention-input][data-shot-type]').evaluate(async (el) => {
            for (const ch of el.dataset.shotType) {
                el.value += ch;
                el.setSelectionRange(el.value.length, el.value.length);
                el.dispatchEvent(new InputEvent('input', { bubbles: true, inputType: 'insertText', data: ch }));
                await new Promise((done) => requestAnimationFrame(done));
            }
        }),
    // The swatch pressed, a click bubbling to the popover's root where
    // dsPopover hears it (nothing at the document closes on a click). It moves
    // focus into the panel; that is taken off again with nothing to go to,
    // which the popover does not count as leaving, so the other pane's press
    // cannot close this one and neither pane draws a ring.
    'color-picker': async (pane) => {
        await pane.locator('[data-ds-colour-trigger]').dispatchEvent('click', { bubbles: true });
        await tab.waitForTimeout(150);
        await tab.evaluate(() => document.activeElement?.blur());
    },
    // The row opened by its More button, which is where a swipe leaves it.
    'swipe-actions': async (pane) => {
        await pane.locator('[data-shot-open] [data-ds-swipe-more]').dispatchEvent('click', { bubbles: true });
        await tab.waitForTimeout(350);
    },
    // A photo drawn in the page (the repository holds none), chosen through
    // the component's own picker, so the crop dialog is its own doing.
    'avatar-upload': async (pane) =>
        pane.locator('[data-ds-avatar-picker]').evaluate(async (picker) => {
            const canvas = Object.assign(document.createElement('canvas'), { width: 640, height: 480 });
            const c = canvas.getContext('2d');
            const sky = c.createLinearGradient(0, 0, 0, 480);
            sky.addColorStop(0, '#9fb8d0');
            sky.addColorStop(1, '#e8d9c4');
            c.fillStyle = sky;
            c.fillRect(0, 0, 640, 480);
            c.fillStyle = '#4a5a6a';
            c.beginPath();
            c.ellipse(330, 470, 170, 120, 0, Math.PI, 0);
            c.fill();
            c.fillStyle = '#c99a7a';
            c.beginPath();
            c.ellipse(330, 230, 78, 96, 0, 0, Math.PI * 2);
            c.fill();
            c.fillStyle = '#3b2a20';
            c.beginPath();
            c.ellipse(330, 170, 86, 60, 0, Math.PI, 0);
            c.fill();
            const blob = await new Promise((done) => canvas.toBlob(done, 'image/png'));
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'ada.png', { type: 'image/png' }));
            picker.files = transfer.files;
            picker.dispatchEvent(new Event('change'));
        }),
    // Batch 22. The lightbox opened at its second opener by the directive's
    // own click (on the element, not bubbling), then given time to decode.
    lightbox: async (pane) => {
        await pane.locator('[data-shot-open]').dispatchEvent('click', { bubbles: false, button: 0 });
        await tab.waitForTimeout(500);
        await tab.evaluate(() => document.activeElement?.blur());
    },
    // Played to 0:34 the way a reader's seek does it: the third line current.
    'audio-player': async (pane) => {
        for (const media of await pane.locator('audio').all()) {
            await media.evaluate((el) => new Promise((done) => {
                setTimeout(done, 3000);
                const at = () => ((el.currentTime = 34), el.addEventListener('seeked', done, { once: true }));
                el.readyState >= 1 ? at() : el.addEventListener('loadedmetadata', at, { once: true });
            }));
        }
        await tab.waitForTimeout(150);
    },
    // Listening is a microphone and a person: drawn as dsDictation draws it.
    'dictation-button': async (pane) =>
        pane.locator('[data-shot-listening] [data-ds-dictation]').evaluate((root) => {
            root.dataset.dsState = 'listening';
            const button = root.querySelector('button');
            button.setAttribute('aria-pressed', 'true');
            button.setAttribute('aria-label', 'Stop dictation');
            root.querySelector('[role=status]').textContent = 'thanks for Thursday';
        }),
    // Real files, set on the real input, so the list and the thumbnail are the
    // component's own doing rather than a pose arranged for the photograph.
    'file-upload': async (pane) =>
        pane.locator('input[type="file"]').setInputFiles([
            join(ROOT, 'docs/images/badge.png'),
            join(ROOT, 'docs/images/breadcrumb.png'),
        ]),
};

/*
  Operated shots go LAST.

  Belt and braces on top of the non-bubbling dispatch above: whatever a future
  interaction turns out to need, the components that were photographed without
  being touched are already safely captured. The failure this guards against
  costs a blank image and reports nothing.
*/
// DS_SHOTS=<prefix> photographs only the shots whose name starts with it
// (`DS_SHOTS=block-` for the blocks alone), for a quick look while working;
// several prefixes are separated by commas.
/*
  Before a picture: two frames, then every transition and finite animation
  still running in the document has finished (3 s at most). A colour
  transition caught half-way (a theme class applied on load, a hover state
  let go) made the same specimen a different image on two runs.
*/
/*
  Asked again after each wait, because a transition can start late: Alpine's
  x-transition swaps enter-start for enter-end a frame after it begins, and
  one that ends can hand over to another. Whatever is still running after
  the wait is finished, jumped to its end, so the picture is the end state
  however slow the machine is (batch 31). Only animations on the document's
  clock: the scroll area's edge shadows run on a scroll timeline, never
  finish, and are already where the scroll put them.
*/
const settle = (where) => where.evaluate(async () => {
    const frames = () => new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
    const timed = () => document.getAnimations().filter((a) =>
        a.timeline === document.timeline && a.playState === 'running' && a.effect?.getComputedTiming().endTime !== Infinity);
    await frames();
    for (let pass = 0; pass < 5; pass++) {
        const running = timed();
        if (!running.length) return;
        await Promise.race([Promise.all(running.map((a) => a.finished.catch(() => {}))), new Promise((r) => setTimeout(r, 3000))]);
        for (const a of timed()) a.finish();
        await frames();
    }
});

const ONLY = (process.env.DS_SHOTS ?? '').split(',');
const picked = (name) => ONLY.some((prefix) => name.startsWith(prefix));
const order = [...names].filter(picked).sort((a, b) => Boolean(OPERATE[a]) - Boolean(OPERATE[b]));

let total = 0;
for (const name of order) {
    const target = tab.locator(`[data-shot="${name}"]`);

    /*
      Each shot is photographed ALONE at the top of the page. Text rasterises a
      hair differently depending on where on the page it lands, so with every
      shot stacked, adding one specimen shifted everything below it and
      rewrote images whose components had not changed. Alone, an image depends
      on its own specimen and nothing else.
    */
    await tab.evaluate((shot) => {
        for (const el of document.querySelectorAll('[data-shot]')) {
            el.style.display = el.dataset.shot === shot ? '' : 'none';
        }
        window.scrollTo(0, 0);
    }, name);

    if (OPERATE[name]) {
        const panes = target.locator('.pane');
        for (let i = 0; i < (await panes.count()); i++) {
            await OPERATE[name](panes.nth(i));
            // Settled one pane at a time: an opened listbox takes focus on the
            // next tick, and with both opened at once whichever pane won that
            // race drew the highlighted option, so the image flipped between runs.
            await tab.waitForTimeout(150);
        }
        await tab.waitForTimeout(400);
    }

    /*
      Every overlay specimen on this page is open at once, one per pane, so
      the overlay stack (partials/modal.php) takes each for a layer over the
      last: dims and scales back all but one, and drops the top one's
      backdrop. Two panes are two pages, not a stack, so the page's layers
      are made peers again before the picture.
    */
    const unstacked = await tab.evaluate(() => {
        const marked = document.querySelectorAll('[data-ds-covered], [data-ds-stacked]');
        for (const el of marked) {
            el.removeAttribute('data-ds-covered');
            el.removeAttribute('data-ds-stacked');
            if (el.style.scale) el.style.transition = 'none';
            el.style.scale = '';
        }
        for (const el of document.querySelectorAll('[data-ds-layer]')) el.style.zIndex = '';
        return marked.length;
    });
    if (unstacked) await tab.waitForTimeout(350);

    const box = await target.boundingBox();

    if (!box || box.height < 20) {
        problems.push(`${name}: rendered with no height — the specimen is empty`);
        continue;
    }

    await settle(tab);
    await target.screenshot({ path: join(OUT, `${name}.png`) });
    const { size } = await readFile(join(OUT, `${name}.png`)).then((b) => ({ size: b.length }));
    total += size;
    console.log(`  ${name.padEnd(14)} ${String(Math.round(box.width)).padStart(4)}×${String(Math.round(box.height)).padEnd(4)}  ${(size / 1024).toFixed(0)} kB`);
}

// ---------------------------------------------------------------- 5. contrast

/*
  Every specimen is on screen in both themes right now, which makes this the one
  cheap moment to ask the browser what the text ACTUALLY resolves to.

  This exists because the panel painted its own background and left the text
  colour to be inherited, so a row rendered at the browser's default black —
  1.4:1 on the dark surface, invisible — and every other check passed. The token
  tests verify the PAIRS the system defines; they cannot see an element that
  ended up using no token at all.

  Colours are composited through canvas so alpha resolves properly: the tints are
  translucent in dark, and comparing against the undiluted colour reports failures
  that are not there.
*/
// Every shot back on the page for the contrast pass, which reads them all.
await tab.evaluate(() => {
    for (const el of document.querySelectorAll('[data-shot]')) el.style.display = '';
});

console.log('\nchecking what the text actually resolves to…');

/*
  Run inside the page, or inside a block's frame: `scope` selects the text to
  read, and a block's frame names its shot and theme, which the specimen page
  reads from each element's shot and pane instead.
*/
const auditText = ({ scope, shot, theme }) => {
    const cv = document.createElement('canvas');
    cv.width = cv.height = 1;
    const cx = cv.getContext('2d', { willReadFrequently: true });

    const rgba = (css) => {
        cx.clearRect(0, 0, 1, 1);
        cx.fillStyle = css;
        cx.fillRect(0, 0, 1, 1);
        return [...cx.getImageData(0, 0, 1, 1).data];
    };
    const over = (f, b) => f.slice(0, 3).map((c, i) => c * (f[3] / 255) + b[i] * (1 - f[3] / 255));
    const lum = (c) => {
        const [r, g, b] = c.map((v) => {
            v /= 255;
            return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
        });
        return 0.2126 * r + 0.7152 * g + 0.0722 * b;
    };

    /*
      SVG text has no background of its own and sits on whatever is drawn
      under it: a treemap's label on its tile, a funnel's value in its bar.
      The topmost filled shape under the middle of the text is that ground,
      with its fill-opacity and opacity, over the HTML ground below it. Asked
      of the browser's own hit test, so it is the shape actually painted
      there; a stroked line (a gridline) has no fill and is not ground.
    */
    const SHAPES = new Set(['rect', 'path', 'polygon', 'circle', 'ellipse']);
    const shapeUnder = (el) => {
        if (!(el instanceof SVGElement) || !el.ownerSVGElement) return null;
        // A hit test sees only what is in the viewport.
        el.scrollIntoView({ block: 'center', inline: 'center' });
        const box = el.getBoundingClientRect();
        for (const hit of document.elementsFromPoint(box.left + box.width / 2, box.top + box.height / 2)) {
            if (hit === el || el.contains(hit) || !SHAPES.has(hit.tagName)) continue;
            const style = getComputedStyle(hit);
            if (style.fill === 'none') continue;
            const colour = rgba(style.fill);
            let alpha = (colour[3] / 255) * parseFloat(style.fillOpacity);
            for (let e = hit; e && e instanceof SVGElement; e = e.parentElement) alpha *= parseFloat(getComputedStyle(e).opacity);
            if (alpha <= 0) continue;
            return [...colour.slice(0, 3), alpha * 255];
        }
        return null;
    };

    const ground = (el) => {
        const layers = [];
        const shape = shapeUnder(el);
        if (shape) layers.push(shape);
        for (let e = el; e; e = e.parentElement) {
            const c = getComputedStyle(e).backgroundColor;
            if (c && c !== 'rgba(0, 0, 0, 0)') layers.push(rgba(c));
        }
        layers.push([255, 255, 255, 255]);
        return layers.reduceRight((under, layer) => over(layer, under), [255, 255, 255]);
    };

    const found = [];

    for (const el of document.querySelectorAll(scope)) {
        const hasOwnText = [...el.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim());
        if (!hasOwnText) continue;

        const style = getComputedStyle(el);
        if (style.visibility === 'hidden' || style.display === 'none') continue;

        // A visually hidden label (`sr-only`: a 1px clipped box) is read aloud,
        // never seen, so it has no contrast to fail. It also usually carries no
        // colour of its own, and would report the page's inherited black.
        // Its own box can be larger than the clip it sits in, so the clip is
        // looked for up the tree: a chart's hidden table is a whole table,
        // which a table's layout widens past sr-only's 1px.
        let clipped = false;
        for (let e = el; e && !clipped; e = e.parentElement) {
            const box = e.getBoundingClientRect();
            const cs = getComputedStyle(e);
            clipped = (box.width <= 1 && box.height <= 1) || cs.clipPath === 'inset(50%)' || cs.clip === 'rect(0px, 0px, 0px, 0px)';
        }
        if (clipped) continue;

        // Inactive controls are exempt from WCAG 1.4.3, and dimming them is the
        // point — a disabled menu item that reads at full strength is worse.
        if (el.closest('[aria-disabled="true"], [disabled], :disabled')) continue;

        const bg = ground(el);

        /*
          Text painted by its own background, clipped to the glyphs (the
          shimmer), has a transparent colour and is read in the colours of
          that gradient. Each colour in it is measured and the weakest is the
          one held to the line, since the band passes over all of them.
        */
        let colours = [style.color];
        if ((style.backgroundClip === 'text' || style.webkitBackgroundClip === 'text') && rgba(style.color)[3] === 0) {
            colours = style.backgroundImage.match(/(?:rgba?|hsla?|oklch|oklab|lch|lab|color)\([^()]*\)/g) ?? colours;
        }
        const ratio = Math.min(...colours.map((colour) => {
            const fg = over(rgba(colour), bg);
            const [hi, lo] = [lum(fg), lum(bg)].sort((a, b) => b - a);
            return (hi + 0.05) / (lo + 0.05);
        }));

        // 3.0 for large text, per WCAG: 24px, or 18.66px at 700+.
        const px = parseFloat(style.fontSize);
        const large = px >= 24 || (px >= 18.66 && parseInt(style.fontWeight, 10) >= 700);

        if (ratio < (large ? 3 : 4.5)) {
            found.push({
                shot: shot ?? el.closest('[data-shot]').dataset.shot,
                theme: theme ?? (el.closest('.pane').classList.contains('dark') ? 'dark' : 'light'),
                text: el.textContent.trim().slice(0, 40),
                color: style.color,
                ratio: Math.round(ratio * 100) / 100,
                needs: large ? 3 : 4.5,
            });
        }
    }

    return found;
};

const lowContrast = await tab.evaluate(auditText, { scope: '[data-shot] .pane *' });

// ---------------------------------------------------------------- 6. blocks

/*
  A block is a whole screen, so it is photographed as one: its own document
  in an iframe at a real viewport width, light and dark side by side. A frame
  gives it what the specimen page cannot: media and container queries that
  read 1024px (or 390px), and ids that only have to be unique in their own
  document. Each frame starts as tall as a laptop's (or a phone's) window, so
  a short screen keeps its `min-h-dvh` ground, and grows to a long one.

  Desktop at 1x, because 2 × 1024px is already twice what the docs column
  shows; the phone at 2x, as a phone draws it.
*/
const BLOCK_VIEW = {
    desktop: { width: 1024, height: 800, scale: 1 },
    phone: { width: 390, height: 844, scale: 2 },
};

/*
  A phone shot is taken at 2x, as a phone draws it, until the page is taller
  than this many CSS pixels; past that it is written at 1x (Playwright's
  `scale: 'css'`). A whole-page phone shot of a long block at 2x ran to more
  than a megabyte (block-metrics-dashboard-phone, 1,562 by 8,040), for detail
  nobody reading the docs zooms into, and a lossless re-encode saves nothing on
  what Chromium already writes. BLOCK_IMAGE_BUDGET is the ceiling every block
  image is held to here and by tests/DocsImagesTest.php.
*/
const TALL_PHONE = 2400;
const BLOCK_IMAGE_BUDGET = 1.25 * 1024 * 1024;

/*
  A state's steps (tests/Blocks.php) open what the state is about, a
  palette, a popover, the phone's drawer, the way a reader would: each on
  the first VISIBLE match, since a shell draws some controls only at one
  width. Run in each frame after the autofocus blur, so the ring they leave
  is the one a reader would see.
*/
const runSteps = async (frame, steps) => {
    for (const [action, target, text] of steps) {
        if (action === 'press') {
            await frame.locator('body').press(target);
        } else {
            const el = frame.locator(target).locator('visible=true').first();
            if (action === 'click') await el.click();
            else if (action === 'fill') await el.fill(text);
            else throw new Error(`unknown block step ${action}`);
        }
        await frame.waitForTimeout(150);
    }
};

const blockPage = (html) => `<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>if (location.hash === '#dark') document.documentElement.classList.add('dark');</script>
<style>
${fontCss}
</style>
<style>
${css}
</style>
<style>*:not([data-ds-scroll-edge]), *::before, *::after { animation: none !important; }</style>
${blockInclude}
</head><body class="${BLOCK_BODY}">
${html}
<script>${alpine}</script>
</body></html>`;

const missingInter = async () => {
    const weights = [400, 500, 600, 700];
    await Promise.all(weights.map((w) => document.fonts.load(`${w} 14px Inter`)));
    await document.fonts.ready;
    return weights.filter((w) => !document.fonts.check(`${w} 14px Inter`));
};

console.log('\nphotographing the blocks…');

// Each shot: [image name, block, state, view]. The main state at both widths, the
// extra states at desktop width, the phone extras at phone width.
const blockShots = Object.entries(blocks).flatMap(([slug, block]) => [
    [`block-${slug}`, slug, block.shot, 'desktop'],
    ...(block.phone ? [[`block-${slug}-phone`, slug, block.shot, 'phone']] : []),
    ...block.extra.map((state) => [`block-${slug}-${state}`, slug, state, 'desktop']),
    ...block.phoneExtra.map((state) => [`block-${slug}-${state}-phone`, slug, state, 'phone']),
]);

/*
  DS_REPEAT=<n> photographs each selected block n times, each in a fresh tab,
  writes nothing to docs/images/, and says how many came out byte-identical
  to the first: the quick way to chase a shot that changes between builds
  (`DS_KEEP_PAGE=1` keeps the renders in .docs-tmp/ as <name>.r<i>.png).
*/
const REPEAT = Number(process.env.DS_REPEAT || 0);
const shootBlock = async (name, slug, state, view, file) => {
    const { height, scale } = BLOCK_VIEW[view];
    const width = view === 'desktop' ? blocks[slug].width : BLOCK_VIEW[view].width;
    const steps = blocks[slug].steps[state] ?? [];

    await writeFile(join(TMP, `${name}.frames.html`), `<!doctype html><meta charset="utf-8">
<style>
  body { margin: 0; background: #fff; }
  #shot { display: flex; gap: 1px; width: max-content; background: rgb(128 128 128 / 0.35); }
  iframe { display: block; border: 0; width: ${width}px; height: ${height}px; }
</style>
<div id="shot"><iframe src="${name}.html" title="light"></iframe><iframe src="${name}.html#dark" title="dark"></iframe></div>`);

    const shotTab = await browser.newPage({ viewport: { width: width * 2 + 1, height }, deviceScaleFactor: scale });
    shotTab.on('pageerror', (e) => problems.push(`${name}: ${e}`));
    // A frame is cross-origin to the page around it (file://), so the
    // browser refuses autofocus there and says so; that is the harness,
    // not the block.
    shotTab.on('console', (m) => m.type() === 'error' && !m.text().startsWith('Blocked autofocusing') && problems.push(`${name}: ${m.text()}`));
    await shotTab.goto('file://' + join(TMP, `${name}.frames.html`), { waitUntil: 'networkidle' });
    await shotTab.waitForTimeout(600);

    const frames = shotTab.frames().filter((f) => f !== shotTab.mainFrame());
    let tallest = height;
    for (const frame of frames) {
        const missing = await frame.evaluate(missingInter);
        if (missing.length) problems.push(`${name}: Inter did not load (weights ${missing.join(', ')})`);
        // Autofocus lands in one frame and not the other; neither pane
        // should draw a ring the reader did not put there.
        await frame.evaluate(() => document.activeElement?.blur());
        if (steps.length) {
            await runSteps(frame, steps);
            await frame.waitForTimeout(500);
        }
        tallest = Math.max(tallest, await frame.evaluate(() => document.documentElement.scrollHeight));
    }
    await shotTab.evaluate((px) => {
        for (const frame of document.querySelectorAll('iframe')) frame.style.height = `${px}px`;
    }, tallest);
    await shotTab.waitForTimeout(300);

    for (const frame of frames) {
        const theme = frame.url().endsWith('#dark') ? 'dark' : 'light';
        lowContrast.push(...(await frame.evaluate(auditText, { scope: 'body *', shot: name, theme })));
    }

    for (const frame of frames) await settle(frame);
    const atScale = view === 'phone' && tallest > TALL_PHONE ? 1 : scale;
    await shotTab.locator('#shot').screenshot({ path: file, scale: atScale === scale ? 'device' : 'css' });
    await shotTab.close();
    return { width, tallest, atScale };
};

for (const [name, slug, state, view] of blockShots) {
    if (!picked(name)) continue;
    await writeFile(join(TMP, `${name}.html`), blockPage(blocks[slug].states[state]));
    if (REPEAT) {
        const first = join(TMP, `${name}.r0.png`);
        await shootBlock(name, slug, state, view, first);
        const a = await readFile(first);
        let same = 0;
        for (let r = 1; r < REPEAT; r++) {
            const f = join(TMP, `${name}.r${r}.png`);
            await shootBlock(name, slug, state, view, f);
            if (Buffer.compare(a, await readFile(f)) === 0) same++;
        }
        console.log(`  ${name}: ${same + 1} of ${REPEAT} renders identical to the first`);
        if (same + 1 < REPEAT) problems.push(`${name}: ${REPEAT - same - 1} of ${REPEAT} renders differ from the first`);
        continue;
    }
    const { width, tallest, atScale } = await shootBlock(name, slug, state, view, join(OUT, `${name}.png`));
    const { size } = await readFile(join(OUT, `${name}.png`)).then((b) => ({ size: b.length }));
    total += size;
    if (size > BLOCK_IMAGE_BUDGET) problems.push(`${name}: ${(size / 1024).toFixed(0)} kB is over the block image budget of ${(BLOCK_IMAGE_BUDGET / 1024).toFixed(0)} kB`);
    console.log(`  ${name.padEnd(26)} ${String(width * 2 + 1).padStart(4)}×${String(tallest).padEnd(5)} @${atScale}x  ${(size / 1024).toFixed(0)} kB`);
    names.push(name);

    // The blocks index shows each block small: the top of the light pane of
    // its main shot, 1.6 to 1, scaled down to 480×300 from the image above.
    if (name === `block-${slug}`) {
        const thumb = { width: 480, height: 300 };
        const thumbTab = await browser.newPage({ viewport: thumb, deviceScaleFactor: 1 });
        const shrink = thumb.width / width;
        await thumbTab.setContent(`<!doctype html><style>body{margin:0;background:#fff}div{width:${thumb.width}px;height:${thumb.height}px;overflow:hidden}img{display:block;width:${(width * 2 + 1) * shrink}px}</style><div><img src="data:image/png;base64,${(await readFile(join(OUT, `${name}.png`))).toString('base64')}"></div>`);
        await thumbTab.waitForFunction(() => document.querySelector('img').complete);
        await thumbTab.locator('div').screenshot({ path: join(OUT, `${name}-thumb.png`) });
        await thumbTab.close();
    }
}

/*
  Under 3:1 FAILS the build; 3:1 to AA is reported and allowed through.

  The split is the difference between broken and marginal. The panel's inherited
  black was 1.4:1 — text that is simply not there, and no image should ever ship
  carrying it. `fg-muted` and `danger` on the app's sunken ground were the
  known shortfalls (~4.39) until batch 30D darkened both tokens; they are now
  required pairs in test-tokens.mjs, which fails below 4.5.

  Since batch 30D the audit is hard at AA too: text under 4.5:1 fails the
  build unless its shot is in BELOW_AA, the known exceptions, each with its
  reason. Muted and error text can no longer slip back under AA unseen.
*/
const BELOW_AA = [
    // The hovered tile's label in dark (4.34:1): the tile lightens under
    // the pointer and the label is the series ink. On the polish list, left
    // for after 2.0; the readout beside it says the same text at full contrast.
    /^treemap \(dark\)$/,
];
const seen = new Set();
let broken = 0;

for (const row of lowContrast) {
    const key = `${row.shot}|${row.theme}|${row.text}`;
    if (seen.has(key)) continue;
    seen.add(key);

    const line = `${row.shot} (${row.theme}): "${row.text.replace(/\s+/g, ' ')}" is ${row.ratio}:1, needs ${row.needs}`;

    if (row.ratio < 3) {
        broken++;
        problems.push(`UNREADABLE — ${line} — ${row.color}`);
    } else if (!BELOW_AA.some((known) => known.test(`${row.shot} (${row.theme})`))) {
        broken++;
        problems.push(`BELOW AA — ${line} — ${row.color} (fix it, or add the shot to BELOW_AA with a reason)`);
    } else {
        console.log(`  \x1b[33m!\x1b[0m ${line}`);
    }
}

if (!seen.size) {
    console.log('  every specimen reads at 4.5:1 or better, in both themes');
} else if (!broken) {
    console.log(`  ${seen.size} below AA, all known (BELOW_AA in build-docs.mjs), none below 3:1`);
}

await browser.close();
await dropTmp();

// DS_KEEP_PAGE leaves the assembled page behind, for probing computed styles —
// which is how the panel's invisible text was found.
if (process.env.DS_KEEP_PAGE) {
    console.log(`\n  page kept at ${join(TMP, 'page.html')}`);
} else {
    await rm(TMP, { recursive: true, force: true });
}

if (problems.length) {
    console.error('\n\x1b[31mproblems:\x1b[0m\n' + problems.join('\n'));
    process.exit(1);
}

console.log(`\n  → docs/images/  (${names.length} images, ${(total / 1024 / 1024).toFixed(1)} MB)\n`);
