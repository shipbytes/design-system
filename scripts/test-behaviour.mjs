/**
 * Behaviour tests.
 *
 * The render tests check that a component emits the right markup. These check
 * that it DOES the right thing — in a real browser, with real Alpine, driven by
 * real presses.
 *
 * That gap is why they exist. A component's markup can be perfect while its
 * handler throws: the modal's focus trap was dead for an afternoon and the
 * "is Tab trapped?" check passed anyway, because `.prevent` had already stopped
 * the default. Every assertion here that can pass vacuously says so and tests
 * the other half too.
 *
 *   npm run test:behaviour
 *
 * Needs a Chromium. It SKIPS rather than fails when there is none, so a clean
 * clone with no browser still gets a green `npm test` and a clear line saying
 * what was not run.
 *
 *   npx playwright install chromium
 */
import { readFile, writeFile, mkdir, rm } from 'node:fs/promises';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';
import { findChromium, NO_BROWSER, useDiskTmp } from './chromium.mjs';

const run = promisify(execFile);
const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const TMP = join(ROOT, '.behaviour-tmp');

const CHROME = await findChromium();
if (!CHROME) {
    console.log(`\n\x1b[33m!\x1b[0m behaviour tests skipped — ${NO_BROWSER.split('\n')[0]}`);
    console.log('  Every interactive component is unverified in this run.');
    console.log('  npx playwright install chromium\n');
    process.exit(0);
}

let chromium;
try {
    ({ chromium } = await import('playwright-core'));
} catch {
    console.log('\n\x1b[33m!\x1b[0m behaviour tests skipped — run `npm install`.\n');
    process.exit(0);
}

// ------------------------------------------------------------ 1. build a page

await rm(TMP, { recursive: true, force: true });
await mkdir(TMP, { recursive: true });

const render = async (file) => {
    const { stdout } = await run('php', [join(ROOT, 'scripts/render.php'), file], {
        cwd: ROOT,
        maxBuffer: 32 * 1024 * 1024,
    });
    return stdout.replace('<!--ds-canary [...ok]-->', '');
};

let specimens;
let include;
let includeWithNonce;
let allSpecimens;
try {
    specimens = await render(join(ROOT, 'scripts/behaviour-specimens.blade.php'));
    // The include, rendered through the component a consumer writes in their
    // layout rather than read from dist/, so the page gets exactly what a host
    // gets: a script element whose src is the package's route.
    await writeFile(join(TMP, 'include.blade.php'), '<x-ds::scripts />');
    include = await render(join(TMP, 'include.blade.php'));
    await writeFile(join(TMP, 'include-nonce.blade.php'), '<x-ds::scripts nonce="t3st" />');
    includeWithNonce = await render(join(TMP, 'include-nonce.blade.php'));
    // Every component specimen the render tests use (tests/Specimens.php), on
    // one page, for the strict-CSP run (batch 30D). Rendered as a host with
    // Vite::useCspNonce() would render them, so every inline script a view
    // prints takes the nonce; the specimens that pass their own test nonce
    // get the page's instead.
    await writeFile(join(TMP, 'all-specimens.blade.php'), `@php Illuminate\\Support\\Facades\\Vite::useCspNonce('t3st'); @endphp
@foreach (Shipbytes\\BladeUi\\Tests\\Specimens::all() as $key => $blade)
@continue(str_starts_with($key, 'scripts/'))
<section data-specimen="{{ $key }}">{!! Illuminate\\Support\\Facades\\Blade::render($blade, ['errors' => new Illuminate\\Support\\ViewErrorBag()]) !!}</section>
@endforeach
@stack('scripts')`);
    allSpecimens = (await render(join(TMP, 'all-specimens.blade.php'))).replaceAll('nonce="abc123"', 'nonce="t3st"');
} catch (err) {
    console.error('\nrender failed — run `composer install`?\n');
    console.error(String(err.stderr || err).slice(0, 800));
    process.exit(1);
}

await writeFile(join(TMP, 'specimens.html'), specimens);

/*
  Two fields from one part of the split script (number-field), for the pages
  that prove how a part reaches a page: written by the include of a layout,
  fetched by the core for a page whose include came first, brought by a
  Livewire morph, and fetched under a nonce policy.
*/
await writeFile(join(TMP, 'split-fields.blade.php'), '<x-ds::number-field name="qty" id="sp-qty" label="Quantity" :value="2" :min="1" :max="5" />'
    + '<x-ds::number-field name="more" id="sp-more" label="More" :value="2" :min="1" :max="5" />');
const splitFields = await render(join(TMP, 'split-fields.blade.php'));
await writeFile(join(TMP, 'split-layout.blade.php'), `<!doctype html><html><head><meta charset="utf-8">
<x-ds::scripts />
<script>document.addEventListener('alpine:init', () => { window.spAtInit = Boolean(window.Alpine[Symbol.for('shipbytes.blade-ui:numberField')]); });</script>
<script defer src="http://localhost:7357/alpine.js"></script>
</head><body>@yield('body')</body></html>`);
await writeFile(join(TMP, 'split-hinted.blade.php'), `@extends('pages::split-layout')
@section('body')
<x-ds::number-field name="qty" id="sp-qty" label="Quantity" :value="2" :min="1" :max="5" />
@endsection`);

/*
  The overlays whose x-ds-anchor is an enhancement, for a page with Alpine and
  NO include: each must still open, where its absolute classes put it, and
  say nothing in the console. Rendered here so its classes are compiled into
  the page's CSS with everything else.
*/
await writeFile(join(TMP, 'fallback.blade.php'), `<div class="p-8">
<div class="mt-6">
    <x-ds::dropdown id="fb-dropdown">
        <x-slot:trigger><x-ds::button id="fb-dropdown-trigger" size="sm">Actions</x-ds::button></x-slot:trigger>
        <x-ds::dropdown-item id="fb-dropdown-first" href="#a">Edit</x-ds::dropdown-item>
        <x-ds::dropdown-item href="#b">Duplicate</x-ds::dropdown-item>
    </x-ds::dropdown>
</div>
<div class="mt-6 max-w-xs">
    <x-ds::select name="fb-select" id="fb-select" label="Plan" :options="['free' => 'Free', 'pro' => 'Pro']" value="pro" />
</div>
<div class="mt-6 flex justify-center">
    <x-ds::tooltip text="Delete this report permanently">
        <x-ds::button id="fb-tip-trigger" variant="secondary" size="sm" iconOnly aria-label="Delete">
            <x-ds::icon name="trash" size="4" />
        </x-ds::button>
    </x-ds::tooltip>
</div>
<div class="mt-6 max-w-xs">
    <x-ds::combobox name="fb-combobox" id="fb-combobox" label="Tags" :options="['a11y' => 'Accessibility', 'billing' => 'Billing']" />
</div>
</div>`);
const fallbackMarkup = await render(join(TMP, 'fallback.blade.php'));
await writeFile(join(TMP, 'fallback.html'), fallbackMarkup);

// The date picker needs the script in 2.0: without it, native date fields.
await writeFile(join(TMP, 'date-fallback.blade.php'), `<form id="form" class="flex max-w-sm flex-col gap-6 p-6">
    <x-ds::date-picker name="due" id="nd-due" label="Due" value="2026-09-10" />
    <x-ds::date-picker name="period" id="nd-period" label="Period" :range="true" :value="['2026-09-01', '2026-09-30']" :presets="true" />
    <x-ds::calendar name="day" aria-label="Day" value="2026-09-17" today="2026-09-14" />
</form>`);
const dateFallbackMarkup = await render(join(TMP, 'date-fallback.blade.php'));

// One of each focusable component, for the focus-indicator walk.
const focusMarkup = await render(join(ROOT, 'scripts/focus-specimens.blade.php'));
await writeFile(join(TMP, 'focus.html'), focusMarkup);

/*
  The theme switcher and the pre-paint script, for host pages of their own:
  they own <html>, localStorage and the colour scheme, which the main page
  must not have changed under it. Two switchers on the default key, one on
  another, and a probe that only a `dark:` utility colours.
*/
await writeFile(join(TMP, 'theme.blade.php'), `<div class="p-8">
<x-ds::theme-switcher id="ts-a" />
<x-ds::theme-switcher id="ts-b" variant="button" />
<x-ds::theme-switcher id="ts-other" storageKey="other-theme" label="Other" />
<p id="ts-probe" class="text-fg dark:text-accent">probe</p>
</div>`);
const themeMarkup = await render(join(TMP, 'theme.blade.php'));
await writeFile(join(TMP, 'theme.html'), themeMarkup);
await writeFile(join(TMP, 'theme-script.blade.php'), '<x-ds::theme-script />');
const themeScript = await render(join(TMP, 'theme-script.blade.php'));
await writeFile(join(TMP, 'theme-script-nonce.blade.php'), '<x-ds::theme-script nonce="t3st" />');
const themeScriptNonce = await render(join(TMP, 'theme-script-nonce.blade.php'));

/*
  The guards against a destructive press, for host pages WITHOUT the script
  (Alpine and no include) and without Alpine at all: in neither may one press
  act. Each form records a submit rather than leaving the page.
*/
await writeFile(join(TMP, 'guards.blade.php'), `<div class="p-8">
<x-ds::announcement-bar id="g-ab" dismissKey="guards-ab">Remembered.</x-ds::announcement-bar>
<form id="g-form" onsubmit="event.preventDefault(); window.gSent = (window.gSent ?? 0) + 1">
    <x-ds::confirm-button id="g-cb" @click="window.gClicks = (window.gClicks ?? 0) + 1" />
    <x-ds::hold-button id="g-hb" type="submit" label="Hold to delete" />
    <x-ds::confirm-popover id="g-cp" title="Delete?">
        <x-slot:trigger><x-ds::button id="g-cp-trigger" size="sm">Delete</x-ds::button></x-slot:trigger>
    </x-ds::confirm-popover>
</form>
</div>`);
const guardsMarkup = await render(join(TMP, 'guards.blade.php'));
await writeFile(join(TMP, 'guards.html'), guardsMarkup);

// A remembered bar for the pre-paint check, with and without the nonce.
await writeFile(join(TMP, 'announce.blade.php'), '<x-ds::announcement-bar id="pre-ab" dismissKey="pre-ab">Remembered.</x-ds::announcement-bar>');
const announceMarkup = await render(join(TMP, 'announce.blade.php'));
await writeFile(join(TMP, 'announce-nonce.blade.php'), '<x-ds::announcement-bar id="pre-ab" dismissKey="pre-ab" nonce="t3st">Remembered.</x-ds::announcement-bar>');
const announceNonceMarkup = await render(join(TMP, 'announce-nonce.blade.php'));

/*
  Counters for host pages of their own: one below the fold for animateIn, and
  a server counter at two values, the second for Alpine.morph to turn the
  first into, exactly as a Livewire re-render would.
*/
await writeFile(join(TMP, 'roll-in.blade.php'), '<div class="p-8"><div style="height: 2400px"></div><x-ds::counter id="ct-in" :value="742" :animateIn="true" size="xl" /></div>');
const rollInMarkup = await render(join(TMP, 'roll-in.blade.php'));
await writeFile(join(TMP, 'roll-a.blade.php'), '<x-ds::counter id="ct-morph" :value="998" />');
const rollBefore = await render(join(TMP, 'roll-a.blade.php'));
await writeFile(join(TMP, 'roll-b.blade.php'), '<x-ds::counter id="ct-morph" :value="1003" />');
const rollAfter = await render(join(TMP, 'roll-b.blade.php'));
await writeFile(join(TMP, 'roll.html'), rollInMarkup + rollBefore + rollAfter);

// The time picker, slider and inline edit as a Livewire re-render brings
// them back: the same server markup, a new value. The morph must keep what
// the script turned them into.
const morphBlade = (time, title, volume) => `<div id="c-morph"><x-ds::time-picker id="tp-morph" name="at" label="At" value="${time}" format="12" />`
    + `<x-ds::inline-edit id="ie-morph" name="t" label="Title" value="${title}" />`
    + `<x-ds::slider id="sl-morph" name="v" label="Volume" :value="${volume}" /></div>`;
await writeFile(join(TMP, 'c-morph-a.blade.php'), morphBlade('09:30', 'One', 40));
const cMorphBefore = await render(join(TMP, 'c-morph-a.blade.php'));
await writeFile(join(TMP, 'c-morph-b.blade.php'), morphBlade('10:00', 'Two', 70));
const cMorphAfter = await render(join(TMP, 'c-morph-b.blade.php'));
await writeFile(join(TMP, 'c-morph.html'), cMorphBefore + cMorphAfter);

// The sortable list, the palette and the split as a Livewire re-render brings
// them back: the rows in the order the server saved, one more option.
const b12Blade = (order, options) => '<div id="b12-morph">'
    + `<x-ds::sortable-list id="som" name="m" label="Morphed">${[...order].map((v) => `<x-ds::sortable-item value="${v}" label="Row ${v}">Row ${v}</x-ds::sortable-item>`).join('')}</x-ds::sortable-list>`
    + `<x-ds::command-palette id="cpm" name="morph">${options.map((o) => `<x-ds::command-item label="${o}" href="#${o}" />`).join('')}</x-ds::command-palette>`
    + '<div class="h-40 w-[600px]"><x-ds::split id="spm" name="m"><x-ds::split-pane id="spm-a" size="30%">A</x-ds::split-pane><x-ds::split-pane>B</x-ds::split-pane></x-ds::split></div></div>';
await writeFile(join(TMP, 'b12-morph-a.blade.php'), b12Blade('abc', ['One']));
const b12MorphBefore = await render(join(TMP, 'b12-morph-a.blade.php'));
await writeFile(join(TMP, 'b12-morph-b.blade.php'), b12Blade('cab', ['One', 'Two']));
const b12MorphAfter = await render(join(TMP, 'b12-morph-b.blade.php'));

// The team switcher and a swap toggle as a Livewire re-render brings them
// back after a switch: the same list, another current team.
const b15Teams = "[['id' => 1, 'name' => 'Acme Inc'], ['id' => 2, 'name' => 'Globex'], ['id' => 3, 'name' => 'Initech']]";
const b15Blade = (current) => '<div id="b15-morph">'
    + `<x-ds::team-switcher id="tsm" :teams="${b15Teams}" current="${current}" name="team" />`
    + '<x-ds::swap-button id="swm" :revert="0">Follow<x-slot:swapped>Following</x-slot:swapped></x-ds::swap-button></div>';
await writeFile(join(TMP, 'b15-morph-a.blade.php'), b15Blade(1));
const b15MorphBefore = await render(join(TMP, 'b15-morph-a.blade.php'));
await writeFile(join(TMP, 'b15-morph-b.blade.php'), b15Blade(2));
const b15MorphAfter = await render(join(TMP, 'b15-morph-b.blade.php'));

// Batch 16's fields as a Livewire re-render brings them back with the
// server's new values: each name has to stay where the script put it.
const b16Blade = ([amount, phone, keys]) => '<div id="b16-morph">'
    + `<x-ds::money-input id="mim" name="amount" label="Amount" value="${amount}" />`
    + `<x-ds::phone-input id="phm" name="phone" label="Phone" value="${phone}" country="GB" />`
    + `<x-ds::shortcut-input id="scm" name="keys" label="Keys" value="${keys}" />`
    + '<x-ds::input id="srm" name="q" label="Search" :expanding="true" /></div>';
await writeFile(join(TMP, 'b16-morph-a.blade.php'), b16Blade(['10', '+447911123456', 'mod+k']));
const b16MorphBefore = await render(join(TMP, 'b16-morph-a.blade.php'));
await writeFile(join(TMP, 'b16-morph-b.blade.php'), b16Blade(['2500.5', '+14155550123', 'mod+shift+p']));
const b16MorphAfter = await render(join(TMP, 'b16-morph-b.blade.php'));

// Batch 17's fields as a Livewire re-render brings them back with new values:
// the mention's ids, the colour's moved name and the histogram's bars and
// number fields all have to survive it.
const b17Blade = ([text, colour, range]) => '<div id="b17-morph">'
    + `<x-ds::mention-input id="mnm" name="note" label="Note" value="${text}" :items="[['id' => 7, 'label' => 'Maya Patel'], ['id' => 8, 'label' => 'Omar Malik']]" />`
    + `<x-ds::color-picker id="cpm" name="tint" label="Tint" value="${colour}" />`
    + `<x-ds::slider id="hsm" name="span" label="Span" :range="true" :value="[${range}]" lowLabel="From" highLabel="To" :histogram="[4, 5, 1, 1]" countLabel=":count" :inputs="true" /></div>`;
await writeFile(join(TMP, 'b17-morph-a.blade.php'), b17Blade(['Ask @Maya Patel', '#336699', '20, 60']));
const b17MorphBefore = await render(join(TMP, 'b17-morph-a.blade.php'));
await writeFile(join(TMP, 'b17-morph-b.blade.php'), b17Blade(['Ask @Omar Malik', '#ff0000', '0, 40']));
const b17MorphAfter = await render(join(TMP, 'b17-morph-b.blade.php'));

// Batch 21 as a Livewire re-render brings it back: a tree table whose
// closed Globex comes back open with the children the host loaded on
// `expand`, a presence stack one person changed, a ticker and a stat tile
// with new figures.
const b21Blade = (loaded, people, figure) => '<div id="b21-morph">'
    + '<x-ds::table tree label="Morphed" id="b21m-tg">'
    + '<x-ds::table-row id="b21m-acme" :level="1" :expandable="true"><x-ds::table-cell>Acme</x-ds::table-cell></x-ds::table-row>'
    + '<x-ds::table-row id="b21m-acme-uk" :level="2"><x-ds::table-cell>Acme UK</x-ds::table-cell></x-ds::table-row>'
    + `<x-ds::table-row id="b21m-globex" :level="1" :expandable="true" :open="${loaded}"><x-ds::table-cell>Globex</x-ds::table-cell></x-ds::table-row>`
    + (loaded ? '<x-ds::table-row id="b21m-globex-1" :level="2"><x-ds::table-cell>Globex One</x-ds::table-cell></x-ds::table-row><x-ds::table-row id="b21m-globex-2" :level="2"><x-ds::table-cell>Globex Two</x-ds::table-cell></x-ds::table-row>' : '')
    + '</x-ds::table>'
    + `<x-ds::presence-stack id="b21m-ps" :announce="true" :people="[${people.map((n) => `['name' => '${n}', 'status' => 'online']`).join(', ')}]" />`
    + `<x-ds::metric-ticker id="b21m-mt" :items="[['label' => 'Orders', 'value' => ${figure}]]" />`
    + `<x-ds::stat-tile id="b21m-st" label="Users" value="${figure * 10}" :roll="true" :countUp="false" />`
    + '</div>';
await writeFile(join(TMP, 'b21-morph-a.blade.php'), b21Blade(false, ['Maya Patel', 'Sam Lee', 'Ola Nordmann'], 100));
const b21MorphBefore = await render(join(TMP, 'b21-morph-a.blade.php'));
await writeFile(join(TMP, 'b21-morph-b.blade.php'), b21Blade(true, ['Maya Patel', 'Ola Nordmann', 'Kim Ito'], 250));
const b21MorphAfter = await render(join(TMP, 'b21-morph-b.blade.php'));

// The parts of batch 21 that are complete without the script, for a host
// with Alpine and no include.
await writeFile(join(TMP, 'b21-missing.blade.php'), '<x-ds::json-viewer id="b21n-jv" :copy="false" :data="[\'a\' => [1, 2], \'b\' => [\'c\' => true]]" />'
    + '<x-ds::presence-stack id="b21n-ps" :announce="true" :people="[[\'name\' => \'Maya Patel\', \'status\' => \'online\']]" />'
    + '<x-ds::metric-ticker id="b21n-mt" scroll="marquee" :items="[[\'label\' => \'Orders\', \'value\' => 5]]" />');
const b21MissingMarkup = await render(join(TMP, 'b21-missing.blade.php'));
await writeFile(join(TMP, 'b21-nojs.blade.php'), `<x-ds::table tree label="Accounts" id="b21-tg">
<x-ds::table-row :level="1" :open="true"><x-ds::table-cell>Acme</x-ds::table-cell></x-ds::table-row>
<x-ds::table-row :level="2" :expandable="true"><x-ds::table-cell>Acme UK</x-ds::table-cell></x-ds::table-row>
<x-ds::table-row :level="3"><x-ds::table-cell>London</x-ds::table-cell></x-ds::table-row>
<x-ds::table-row :level="1" :expandable="true"><x-ds::table-cell>Globex</x-ds::table-cell></x-ds::table-row>
<x-ds::table-row :level="2"><x-ds::table-cell>Globex One</x-ds::table-cell></x-ds::table-row>
<x-ds::table-row :level="2"><x-ds::table-cell>Globex Two</x-ds::table-cell></x-ds::table-row>
</x-ds::table>`);
const b21NoJsMarkup = await render(join(TMP, 'b21-nojs.blade.php'));
await writeFile(join(TMP, 'b21-morph.html'), b21MorphBefore + b21MorphAfter + b21MissingMarkup);

// Batch 23 as a Livewire re-render brings a run back a step later: the
// reasoning has finished, a row has been added, and nothing the reader
// opened or closed is any of the server's business.
const b23Blade = (later) => '<div id="b23-morph">'
    + `<x-ds::reasoning id="b23m-a" status="${later ? 'done' : 'running'}" :duration="${later ? 5 : 'null'}">A</x-ds::reasoning>`
    + `<x-ds::reasoning id="b23m-b" status="${later ? 'done' : 'running'}" :openWhileRunning="false" :duration="${later ? 7 : 'null'}">B</x-ds::reasoning>`
    + '<x-ds::tool-call id="b23m-c" name="lookup" :copy="false" result="C" />'
    + '<x-ds::agent-timeline id="b23m-tl" label="Run" :fold="1">'
    + '<x-ds::agent-timeline-item id="b23m-r1" title="One" />'
    + `<x-ds::agent-timeline-item id="b23m-r2" title="Two" status="${later ? 'done' : 'running'}" />`
    + (later ? '<x-ds::agent-timeline-item id="b23m-r3" title="Three" status="running" />' : '')
    + '</x-ds::agent-timeline></div>';
await writeFile(join(TMP, 'b23-morph-a.blade.php'), b23Blade(false));
const b23MorphBefore = await render(join(TMP, 'b23-morph-a.blade.php'));
await writeFile(join(TMP, 'b23-morph-b.blade.php'), b23Blade(true));
const b23MorphAfter = await render(join(TMP, 'b23-morph-b.blade.php'));

// A snapping sheet for a host with Alpine and no include: it must open at its
// natural height, with its handle still only a picture.
await writeFile(join(TMP, 'b19-missing.blade.php'), `<div x-data="{ open: false }">
<button type="button" id="nsh-open" @click="open = true">Open</button>
<x-ds::sheet open="open" title="Places" :snap="['25%', '60%', 'full']" id="nsh"><p class="px-5 py-4">Places</p></x-ds::sheet>
</div>`);
const b19MissingMarkup = await render(join(TMP, 'b19-missing.blade.php'));

/*
  The blocks (tests/Blocks.php), every state, for the few checks of how a
  block's components work together that no component's own check covers.
  Each state is a host page of its own (block-<slug>-<state>.html at ORIGIN,
  below), so its ids only have to be unique in its own document, as in an app.
*/
const BLOCK_BODY = 'min-h-dvh bg-surface-sunken font-sans text-fg-body antialiased';
let blocks;
try {
    blocks = JSON.parse((await run('php', [join(ROOT, 'scripts/blocks.php'), 'render'], {
        cwd: ROOT,
        maxBuffer: 64 * 1024 * 1024,
    })).stdout);
} catch (err) {
    console.error('\nthe blocks did not render:\n');
    console.error(String(err.stderr || err).slice(0, 800));
    process.exit(1);
}
await writeFile(
    join(TMP, 'blocks.html'),
    `<body class="${BLOCK_BODY}">\n` + Object.values(blocks).flatMap((b) => Object.values(b.states)).join('\n'),
);

await writeFile(
    join(TMP, 'in.css'),
    `@import "tailwindcss";
@import "${join(ROOT, 'dist/tokens.css')}";
@import "${join(ROOT, 'dist/theme.css')}";
@source "${join(TMP, 'specimens.html')}";
@source "${join(TMP, 'fallback.html')}";
@source "${join(TMP, 'focus.html')}";
@source "${join(TMP, 'theme.html')}";
@source "${join(TMP, 'guards.html')}";
@source "${join(TMP, 'roll.html')}";
@source "${join(TMP, 'c-morph.html')}";
@source "${join(TMP, 'b21-morph.html')}";
@source "${join(TMP, 'blocks.html')}";
`,
);

await run('npx', ['@tailwindcss/cli', '-i', join(TMP, 'in.css'), '-o', join(TMP, 'out.css')], {
    cwd: ROOT,
    maxBuffer: 32 * 1024 * 1024,
});

const css = await readFile(join(TMP, 'out.css'), 'utf8');

/*
  Alpine as a file with `defer`, exactly as the CDN snippet in getting-started
  loads it, and ds::scripts above it in the head: host setup (a).

  This used to inline Alpine into the head, where `defer` does nothing — an
  inline classic script runs at once and starts Alpine before the body exists.
  That was harmless while nothing had to register before Alpine started. The
  shared script does, and an inlined Alpine would have fired alpine:init before
  any include below it could listen for it.
*/
await writeFile(join(TMP, 'alpine.js'), await readFile(join(ROOT, 'node_modules/alpinejs/dist/cdn.min.js')));

/*
  Whether the include had run, and registered, by the moment Alpine announced
  it was starting. Written as an inline script straight AFTER the include, so
  its listener is added after the include's: if the include ran first, its
  listener runs first and the plugin's mark is already on Alpine when this one
  looks. An include that ran late, deferred or async, adds its listener after
  this one, and this one sees no mark.
*/
const orderProbe = `<script>
document.addEventListener('alpine:init', () => {
    window.dsRegisteredAtInit = Boolean(window.Alpine && window.Alpine[Symbol.for('shipbytes.blade-ui')]);
});
</script>`;

await writeFile(
    join(TMP, 'page.html'),
    `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<!-- No hand-written [x-cloak] rule here on purpose. It ships in dist/theme.css,
    which is imported above, so this page proves the SHIPPED one works — an
    injected copy would hide a regression in the thing consumers actually get. -->
${include}
${orderProbe}
<script defer src="alpine.js"></script>
</head><body>${specimens}</body></html>`,
);

await writeFile(
    join(TMP, 'focus-page.html'),
    `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
<script defer src="alpine.js"></script>
</head><body class="bg-surface">${focusMarkup}</body></html>`,
);

for (const [slug, block] of Object.entries(blocks)) {
    for (const [state, html] of Object.entries(block.states)) {
        await writeFile(
            join(TMP, `block-${slug}-${state}.html`),
            `<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>${css}</style>
${include}
<script defer src="/alpine.js"></script>
</head><body class="${BLOCK_BODY}">${html}</body></html>`,
        );
    }
}

// ------------------------------------------------------------ 2. drive it

const dropTmp = await useDiskTmp(ROOT);
const browser = await chromium.launch({ executablePath: CHROME });
const context = await browser.newContext({
    viewport: { width: 1200, height: 1000 },
    permissions: ['clipboard-read', 'clipboard-write'],
});
const page = await context.newPage();

/*
  Every request for http://localhost/… is answered by Laravel, through
  scripts/request.php: the include's src is the package's route, and the
  browser gets what the route returns, headers and all. Serving a copy of
  dist/ here instead would prove the script works and nothing about the URL
  the include actually writes.
*/
const LARAVEL = 'http://localhost';
const fromLaravel = [];

const serveFromLaravel = async (route) => {
    const request = route.request();
    const headers = {};
    const etag = await request.headerValue('if-none-match');
    if (etag) headers['If-None-Match'] = etag;

    const { stdout } = await run('php', [join(ROOT, 'scripts/request.php'), request.url(), JSON.stringify(headers)], {
        cwd: ROOT,
        maxBuffer: 64 * 1024 * 1024,
        env: { ...process.env, DS_PAGES: TMP },
    });
    const response = JSON.parse(stdout);
    fromLaravel.push({ path: new URL(request.url()).pathname, status: response.status, headers: response.headers, cookies: response.cookies });

    await route.fulfill({ status: response.status, headers: response.headers, body: Buffer.from(response.body, 'base64') });
};

await context.route(`${LARAVEL}/**`, serveFromLaravel);

/*
  Batch 22's photos and recording, from tests/Fixtures/media, at
  http://localhost/_media/. Registered after Laravel's route, so it wins for
  these paths. `media.hold` names files (with their query) to keep waiting
  (a slow photo) until released, `media.fail` files to answer with junk
  (flaky.svg fails until a test takes it off, then is served as
  harbour.svg: the retry; missing.ogg always fails). Ranges are
  honoured, as a real server's are, or the browser cannot seek the audio.
*/
const media = { hold: new Map(), fail: new Set(['flaky.svg']), asked: [] };
const MEDIA_TYPES = { svg: 'image/svg+xml', ogg: 'audio/ogg' };
const serveMedia = async (route) => {
    const url = new URL(route.request().url());
    const file = url.pathname.replace('/_media/', '');
    media.asked.push(file + url.search);
    // A 200 of junk, not a 404: it fails to decode all the same, without the
    // console line a 404 writes, which the page's error check would count.
    if (media.fail.has(file) || file === 'missing.ogg') return route.fulfill({ status: 200, body: 'not media', contentType: 'text/plain' });
    if (media.hold.has(file + url.search)) await media.hold.get(file + url.search).promise;
    let body;
    try {
        body = await readFile(join(ROOT, 'tests/Fixtures/media', file === 'flaky.svg' ? 'harbour.svg' : file));
    } catch {
        return route.fulfill({ status: 404, body: '' });
    }
    const contentType = MEDIA_TYPES[file.split('.').pop()] ?? 'application/octet-stream';
    const range = /bytes=(\d+)-(\d*)/.exec((await route.request().headerValue('range')) ?? '');
    if (!range) return route.fulfill({ status: 200, body, contentType, headers: { 'Accept-Ranges': 'bytes' } });
    const from = Number(range[1]);
    const to = range[2] ? Math.min(Number(range[2]), body.length - 1) : body.length - 1;
    return route.fulfill({
        status: 206,
        body: body.subarray(from, to + 1),
        contentType,
        headers: { 'Accept-Ranges': 'bytes', 'Content-Range': `bytes ${from}-${to}/${body.length}` },
    });
};
const holdMedia = (file) => {
    let release;
    const promise = new Promise((resolve) => (release = resolve));
    media.hold.set(file, { promise });
    return () => (media.hold.delete(file), release());
};
await context.route(`${LARAVEL}/_media/**`, serveMedia);

const jsErrors = [];
page.on('pageerror', (e) => jsErrors.push('uncaught: ' + e.message));
page.on('console', (m) => m.type() === 'error' && jsErrors.push('console: ' + m.text()));

await page.goto('file://' + join(TMP, 'page.html'), { waitUntil: 'networkidle' });
await page.waitForTimeout(500);

let passed = 0;
let failed = 0;

const group = (name) => console.log(`\n${name}`);
const check = async (name, fn) => {
    try {
        const result = await fn();
        if (result === true) {
            passed++;
            console.log(`  \x1b[32m✓\x1b[0m ${name}`);
        } else {
            failed++;
            console.log(`  \x1b[31m✗\x1b[0m ${name}  → ${result}`);
        }
    } catch (error) {
        failed++;
        console.log(`  \x1b[31m✗\x1b[0m ${name}  → threw ${error.message.split('\n')[0]}`);
    }
};

const active = () => page.evaluate(() =>
    document.activeElement?.id || document.activeElement?.dataset?.day || document.activeElement?.tagName);

/** Everything the form would actually post. */
const posted = () => page.evaluate(() => {
    const data = new FormData(document.getElementById('form'));
    const out = {};
    for (const [key, value] of data.entries()) {
        (out[key] ||= []).push(typeof value === 'string' ? value : value.name);
    }
    return out;
});

const settle = (ms = 300) => page.waitForTimeout(ms);

// ---------------------------------------------------------------- modal

group('modal');

await check('closed on load', async () =>
    (await page.locator('[role=dialog]').first().isVisible()) === false || 'visible before opening');

await page.click('#open-modal');
await settle(350);

await check('opens', async () => (await page.locator('#modal-cancel').isVisible()) || 'not visible');

await check('focus moves into the panel', async () =>
    (await page.evaluate(() => document.querySelector('[data-ds-modal-panel]').contains(document.activeElement)))
    || `focus is on ${await active()}`);

await check('the page behind is scroll-locked', async () =>
    (await page.evaluate(() => document.body.classList.contains('overflow-hidden'))) || 'body not locked');

await check('the visible title is the accessible name', async () => {
    const result = await page.evaluate(() => {
        const dialog = document.querySelector('[role=dialog]');
        const id = dialog.getAttribute('aria-labelledby');
        return { label: dialog.getAttribute('aria-label'), text: id && document.getElementById(id)?.textContent?.trim() };
    });
    if (result.label) return 'uses aria-label, which drifts from the visible title';
    return result.text === 'Delete report?' || `labelledby resolves to ${JSON.stringify(result.text)}`;
});

await check('Tab is trapped — and focus actually moves', async () => {
    /*
     * Both halves matter. A handler that THROWS still passes the "never left"
     * half, because .prevent already stopped the default — which is exactly how
     * a dead focus trap looked green the first time this ran.
     */
    const seen = new Set();
    for (let i = 0; i < 12; i++) {
        await page.keyboard.press('Tab');
        const inside = await page.evaluate(() =>
            document.querySelector('[data-ds-modal-panel]').contains(document.activeElement));
        if (!inside) return `escaped to ${await active()} after ${i + 1} tabs`;
        seen.add(await active());
    }
    return seen.size > 1 || `focus never moved — it sat on ${[...seen]}, so the handler is throwing`;
});

await check('Escape closes it', async () => {
    await page.keyboard.press('Escape');
    await settle();
    return (await page.locator('#modal-cancel').isVisible()) === false || 'still visible';
});

await check('focus returns to the trigger', async () =>
    (await active()) === 'open-modal' || `focus landed on ${await active()}`);

await check('the scroll lock is released', async () =>
    (await page.evaluate(() => !document.body.classList.contains('overflow-hidden'))) || 'body still locked');

// ---------------------------------------------------------------- drawer

group('drawer');

await page.click('#open-drawer');
await settle(400);

await check('opens and takes focus', async () =>
    (await page.evaluate(() => document.querySelector('[data-ds-drawer-panel]').contains(document.activeElement)))
    || `focus is on ${await active()}`);

await check('Tab is trapped — and focus actually moves', async () => {
    const seen = new Set();
    for (let i = 0; i < 10; i++) {
        await page.keyboard.press('Tab');
        const inside = await page.evaluate(() =>
            document.querySelector('[data-ds-drawer-panel]').contains(document.activeElement));
        if (!inside) return `escaped to ${await active()}`;
        seen.add(await active());
    }
    return seen.size > 1 || 'focus never moved — the handler is throwing';
});

await check('Escape closes and restores focus', async () => {
    await page.keyboard.press('Escape');
    await settle(350);
    return (await active()) === 'open-drawer' || `focus on ${await active()}`;
});

/*
 * The three dismiss paths, each pressed for real.
 *
 * These would not have caught the bug that prompted them — that one was in the
 * CONSUMER, who passed a comparison as `open` so that `{{ $open }} = false`
 * compiled to an assignment to an expression. But all three dismiss paths write
 * to `open` through the same mechanism, so any change to how that is emitted
 * breaks all three at once and in silence: the dialog opens, and nothing closes
 * it. Cheap insurance on the half of the contract we own.
 */
const drawerOpen = () => page.locator('#drawer-apply').isVisible();

await check('the close button closes it', async () => {
    await page.click('#open-drawer');
    await settle(400);
    if (!(await drawerOpen())) return 'did not open';

    await page.locator('[data-ds-drawer-panel] button[aria-label=Close]').first().click();
    await settle(400);
    return (await drawerOpen()) === false || 'the ✕ did nothing';
});

await check('the backdrop closes it', async () => {
    await page.click('#open-drawer');
    await settle(400);
    if (!(await drawerOpen())) return 'did not open';

    // The backdrop is the sibling of the panel, so a corner click cannot land on
    // the panel by accident whichever side the drawer is on.
    await page.mouse.click(8, 8);
    await settle(400);
    return (await drawerOpen()) === false || 'clicking the backdrop did nothing';
});

// ---------------------------------------------------------------- dropdown

group('dropdown');

const trigger = page.locator('#menu-trigger');

await check('the trigger advertises the menu', async () =>
    (await trigger.getAttribute('aria-haspopup')) === 'menu' || 'no aria-haspopup');

await check('aria-expanded is false when closed', async () =>
    (await trigger.getAttribute('aria-expanded')) === 'false'
    || `got ${await trigger.getAttribute('aria-expanded')}`);

await trigger.click();
await settle();

await check('aria-expanded flips to true', async () =>
    (await trigger.getAttribute('aria-expanded')) === 'true' || 'still false');

await check('focus lands on the first item', async () =>
    (await active()) === 'item-edit' || `focus on ${await active()}`);

await check('ArrowDown moves to the next item', async () => {
    await page.keyboard.press('ArrowDown');
    return (await active()) === 'item-dup' || `focus on ${await active()}`;
});

await check('ArrowDown SKIPS the disabled item', async () => {
    await page.keyboard.press('ArrowDown');
    const at = await active();
    return at === 'item-delete' || (at === 'item-archive' ? 'landed on the disabled item' : `focus on ${at}`);
});

await check('Escape closes and returns focus to the trigger', async () => {
    await page.keyboard.press('Escape');
    await settle();
    return (await active()) === 'menu-trigger' || `focus on ${await active()}`;
});

// ---------------------------------------------------------------- tooltip

group('tooltip');

// Scoped to this specimen's tip: the toolbar further down has tips of its own.
const tip = () => page.locator('[data-ds-tooltip]:has(#tip-trigger) [role=tooltip]');

await check('hidden until asked for', async () =>
    (await tip().isVisible()) === false || 'visible on load');

await check('describes its trigger without stealing its name', async () => {
    const result = await page.evaluate(() => {
        const button = document.querySelector('#tip-trigger');
        // On the button itself: until 2.0 it sat on the tooltip's own
        // wrapper, which nothing focuses, so the button was never described.
        const id = button.getAttribute('aria-describedby');
        return { text: id && document.getElementById(id)?.textContent?.trim(), label: button.getAttribute('aria-label') };
    });
    if (result.text !== 'Delete this report permanently') return `describedby resolves to ${JSON.stringify(result.text)}`;
    return result.label === 'Delete' || 'the trigger lost its own accessible name';
});

await check('appears on FOCUS, not only on hover', async () => {
    await page.focus('#tip-trigger');
    await settle(200);
    return (await tip().isVisible()) || 'invisible to a keyboard';
});

await check('Escape dismisses it (WCAG 1.4.13)', async () => {
    await page.keyboard.press('Escape');
    await settle(200);
    return (await tip().isVisible()) === false || 'still visible';
});

// ---------------------------------------------------------------- select

group('select');

await check('the trigger shows the selected label', async () =>
    (await page.locator('#plan').innerText()).trim() === 'Pro'
    || `shows ${(await page.locator('#plan').innerText()).trim()}`);

await check('the hidden input carries the value', async () =>
    (await posted()).plan?.[0] === 'pro' || `posted ${JSON.stringify((await posted()).plan)}`);

await check('ArrowDown opens it', async () => {
    await page.locator('#plan').focus();
    await page.keyboard.press('ArrowDown');
    await settle();
    return (await page.locator('#plan-listbox, [role=listbox]').first().isVisible()) || 'not open';
});

await check('focus lands on the SELECTED option, not the first', async () => {
    const value = await page.evaluate(() => document.activeElement?.dataset?.value);
    return value === 'pro' || `focus on option ${value}`;
});

await check('Enter chooses, and the form posts the new value', async () => {
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Enter');
    await settle();
    return (await posted()).plan?.[0] === 'team' || `posted ${JSON.stringify((await posted()).plan)}`;
});

await check('a pick fires a bubbling change from the hidden input, detail the value; the same pick again fires none', async () => {
    await page.evaluate(() => {
        window.__selectChanges = [];
        document.addEventListener('change', (e) => {
            if (e.target.name === 'plan') window.__selectChanges.push({ detail: e.detail, value: e.target.value, custom: e instanceof CustomEvent });
        });
    });
    await page.locator('#plan').click();
    await settle();
    await page.locator('#plan-listbox [data-value="pro"]').click();
    await settle();
    await page.locator('#plan').click();
    await settle();
    await page.locator('#plan-listbox [data-value="pro"]').click();
    await settle();
    const seen = await page.evaluate(() => window.__selectChanges);
    return (seen.length === 1 && seen[0].detail === 'pro' && seen[0].value === 'pro' && seen[0].custom) || JSON.stringify(seen);
});

// ---------------------------------------------------------------- combobox

group('combobox');

await check('posts the initial selection', async () =>
    JSON.stringify((await posted())['tags[]']) === '["a11y"]'
    || `posted ${JSON.stringify((await posted())['tags[]'])}`);

await check('typing filters the list', async () => {
    await page.click('#tags');
    await page.fill('#tags', 'comp');
    await settle(200);
    const shown = await page.locator('[role=option]:visible').allInnerTexts();
    return (shown.length === 1 && shown[0].includes('Compliance')) || `showing ${JSON.stringify(shown)}`;
});

await check('choosing adds a chip AND a posted value', async () => {
    await page.click('[role=option]:visible');
    await settle(200);
    return JSON.stringify((await posted())['tags[]']) === '["a11y","compliance"]'
        || `posted ${JSON.stringify((await posted())['tags[]'])}`;
});

await check('backspace on an empty query removes the last chip', async () => {
    await page.click('#tags');
    await page.keyboard.press('Backspace');
    await settle(200);
    return JSON.stringify((await posted())['tags[]']) === '["a11y"]'
        || `posted ${JSON.stringify((await posted())['tags[]'])}`;
});

await check('no matches says so rather than rendering an empty box', async () => {
    await page.fill('#tags', 'zzzz');
    await settle(200);
    const text = await page.locator('#tags').evaluate((el) =>
        el.closest('[x-data]').querySelector('[role=listbox]').innerText);
    return text.includes('No matches') || `the listbox reads: ${text.trim()}`;
});

await page.fill('#tags', '');
await page.keyboard.press('Escape');

// ---------------------------------------------------------------- switch

group('switch');

await check('announces as a switch, not a checkbox', async () =>
    (await page.locator('#notify').getAttribute('role')) === 'switch' || 'no role=switch');

await check('posts 0 when off — the reason the hidden input exists', async () =>
    JSON.stringify((await posted()).notify) === '["0"]'
    || `posted ${JSON.stringify((await posted()).notify)}`);

await check('posts 1 when on', async () => {
    await page.locator('#notify').check();
    await settle(100);
    return JSON.stringify((await posted()).notify) === '["0","1"]'
        || `posted ${JSON.stringify((await posted()).notify)}`;
});

// ---------------------------------------------------------------- checkbox, hidden label

group('checkbox, hidden label');

await check('the hidden label is still the accessible name', async () => {
    const name = await page.locator('#pick').evaluate((el) => el.labels?.[0]?.textContent.trim());
    return name === 'Select Invoice 42' || `named "${name}"`;
});

await check('and it is not visible', async () => {
    const box = await page.locator('label[for=pick] span').boundingBox();
    return (box && box.width <= 1 && box.height <= 1) || `the label text renders at ${JSON.stringify(box)}`;
});

await check('a press BESIDE the box toggles it — the 44px target', async () => {
    const box = await page.locator('#pick').boundingBox();
    // 10px left of the box: outside the 18px control, inside the 44px square.
    await page.mouse.click(box.x - 10, box.y + box.height / 2);
    await settle(100);
    return (await page.locator('#pick').isChecked()) || 'unchanged — the margin is not a target';
});

await check('a press ON the box still reaches the input itself', async () => {
    const box = await page.locator('#pick').boundingBox();
    const hit = await page.evaluate(([x, y]) => document.elementFromPoint(x, y)?.id, [box.x + box.width / 2, box.y + box.height / 2]);
    await page.locator('#pick').click();
    await settle(100);
    return (hit === 'pick' && !(await page.locator('#pick').isChecked()))
        || `the topmost element at the box is #${hit}, so the box's hover state never fires`;
});

await check('the target is 44px, not the whole cell', async () => {
    const t = await page.locator('label[for=pick]').boundingBox();
    return (Math.round(t.width) === 44 && Math.round(t.height) === 44) || `${t.width}x${t.height}`;
});

// ---------------------------------------------------------------- accordion

group('accordion');

await check('the open section is expanded before anything is pressed', async () =>
    (await page.locator('#ds-acc-billing-trigger').getAttribute('aria-expanded')) === 'true' || 'not expanded');

await check('a collapsed panel is NOT reachable by keyboard', async () => {
    // visibility:hidden, not overflow:hidden — the difference between a
    // collapsed section and a collapsed section whose links are still tabbable.
    const visible = await page.evaluate(() =>
        getComputedStyle(document.getElementById('in-security').closest('[role=region]')).visibility);
    return visible === 'hidden' || `the collapsed panel is ${visible} — its links are still tabbable`;
});

await check('opening one closes the other', async () => {
    await page.click('#ds-acc-security-trigger');
    await settle(350);
    const security = await page.locator('#ds-acc-security-trigger').getAttribute('aria-expanded');
    const billing = await page.locator('#ds-acc-billing-trigger').getAttribute('aria-expanded');
    return (security === 'true' && billing === 'false') || `security=${security} billing=${billing}`;
});

await check('the newly opened panel IS reachable', async () =>
    (await page.evaluate(() =>
        getComputedStyle(document.getElementById('in-security').closest('[role=region]')).visibility)) === 'visible'
    || 'still hidden');

// ---------------------------------------------------------------- date picker

group('date picker');

await check('posts start and end as two separate fields', async () => {
    const form = await posted();
    return (form.period_start?.[0] === '2026-09-10' && form.period_end?.[0] === '')
        || `posted ${JSON.stringify(form)}`;
});

await page.click('#period');
await settle();

await check('the grid opens on the month of the value', async () => {
    const shown = await page.locator('[x-data]:has(> #period) [data-ds-cal-month]').first().getAttribute('data-ds-cal-month');
    return shown === '2026-09' || `shows ${shown}`;
});

await check('picking a later day completes the range', async () => {
    await page.click('[x-data]:has(> #period) [data-day="2026-09-17"]');
    await settle();
    const form = await posted();
    return (form.period_start?.[0] === '2026-09-10' && form.period_end?.[0] === '2026-09-17')
        || `posted ${JSON.stringify(form)}`;
});

await page.click('#period');
await settle();

await check('the days between are marked', async () =>
    (await page.locator('[x-data]:has(> #period) [data-day="2026-09-14"]').getAttribute('data-between')) !== null
    || 'the mid-range day is unmarked');

await check('arrow keys move a day — and land on the right one', async () => {
    /*
     * The focus happens in $nextTick, so this HAS to wait. Reading
     * activeElement synchronously reports the previous keypress's result, which
     * looks exactly like an off-by-one bug in the component.
     */
    await page.locator('[x-data]:has(> #period) [data-day="2026-09-17"]').focus();
    await page.keyboard.press('ArrowRight');
    await settle(150);
    return (await active()) === '2026-09-18' || `focus on ${await active()}`;
});

await check('ArrowDown moves a week', async () => {
    await page.keyboard.press('ArrowDown');
    await settle(150);
    return (await active()) === '2026-09-25' || `focus on ${await active()}`;
});

await check('crossing a month boundary follows the grid', async () => {
    await page.keyboard.press('ArrowDown');
    await settle(250);
    return (await active()) === '2026-10-02' || `focus on ${await active()}`;
});

await check('Clear empties both fields', async () => {
    await page.click('[x-data]:has(> #period) [data-ds-cal-clear]');
    await settle();
    const form = await posted();
    return (form.period_start?.[0] === '' && form.period_end?.[0] === '') || `posted ${JSON.stringify(form)}`;
});

await page.keyboard.press('Escape');

// ---------------------------------------------------------------- file upload

group('file upload');

await check('accepts files and lists them', async () => {
    await page.setInputFiles('#files', [
        join(ROOT, 'docs/images/badge.png'),
        join(ROOT, 'docs/images/icon.png'),
    ]);
    await settle();
    const rows = await page.locator('ul[aria-live] li').allInnerTexts();
    return rows.length === 2 || `listed ${JSON.stringify(rows)}`;
});

await check('an image gets a real local thumbnail', async () =>
    (await page.locator('ul[aria-live] img').first().getAttribute('src')).startsWith('blob:')
    || 'no preview was generated');

await check('removing takes it out of the INPUT, not just the list', async () => {
    // A FileList is read-only. Without rebuilding it through a DataTransfer the
    // row disappears and the file is still submitted, which is worse than
    // having no remove control at all.
    await page.locator('ul[aria-live] button').first().click();
    await settle();
    return JSON.stringify((await posted())['files[]']) === '["icon.png"]'
        || `the form still carries ${JSON.stringify((await posted())['files[]'])}`;
});

// ---------------------------------------------------------------- tabs

/*
 * The host wiring from specs/tabs.md, driven rather than described.
 *
 * The spec used to document `::active="tab === 'overview'"`. That binds an
 * `active` ATTRIBUTE, which nothing reads — the component computes its classes
 * from the PHP prop at render time — so the panel switched and the tab never
 * changed appearance. No error, no warning, a tab row with no selected tab.
 *
 * The obvious repair is worse, because it half works: the STRING form of
 * `:class` only ADDS classes, so the server-rendered `border-transparent`
 * stays on the element and wins, and the element ends up carrying both. The
 * object form is what removes a class it did not add. That is the distinction
 * these checks exist to hold in place, so the spec cannot drift back.
 */
group('tabs (the host wiring the spec documents)');

const tabState = async (id) => page.evaluate((tabId) => {
    const tab = document.getElementById(tabId);
    const panel = document.getElementById(tab.getAttribute('aria-controls'));
    return {
        selected: tab.getAttribute('aria-selected'),
        tabindex: tab.getAttribute('tabindex'),
        classes: tab.className,
        panelHidden: panel.hasAttribute('hidden'),
    };
}, id);

await check('renders the right tab selected BEFORE Alpine could have run', async () => {
    // The PHP `:active` half. Bound-only wiring flashes the wrong tab on load
    // and is simply wrong in anything that never runs the JS.
    const overview = await tabState('tab-overview');
    return (overview.selected === 'true' && !overview.panelHidden)
        || `overview came up selected=${overview.selected}, panel hidden=${overview.panelHidden}`;
});

await check('the unselected tab is out of the tab order', async () => {
    const activity = await tabState('tab-activity');
    return (activity.tabindex === '-1' && activity.panelHidden)
        || `activity has tabindex=${activity.tabindex}, panel hidden=${activity.panelHidden}`;
});

await check('clicking a tab actually CHANGES ITS APPEARANCE', async () => {
    await page.click('#tab-activity');
    await settle();

    const activity = await tabState('tab-activity');

    if (!activity.classes.includes('border-fg')) {
        return `still not marked selected — classes are "${activity.classes}"`;
    }
    // The half the string form of :class fails. Both classes present means the
    // underline is being drawn by whichever rule Tailwind emitted last.
    if (activity.classes.includes('border-transparent')) {
        return 'carries border-fg AND border-transparent — the string form of :class only adds';
    }
    return activity.selected === 'true' || `aria-selected is ${activity.selected}`;
});

await check('the tab it replaced gives up its selection', async () => {
    const overview = await tabState('tab-overview');
    return (overview.selected === 'false'
        && overview.tabindex === '-1'
        && overview.classes.includes('border-transparent')
        && !overview.classes.includes('border-fg'))
        || `overview is still selected=${overview.selected}, classes "${overview.classes}"`;
});

await check('the panels swapped with it', async () => {
    const [overview, activity] = [await tabState('tab-overview'), await tabState('tab-activity')];
    return (overview.panelHidden && !activity.panelHidden)
        || `overview hidden=${overview.panelHidden}, activity hidden=${activity.panelHidden}`;
});

await check('the arrow keys the spec says the host owns actually move it', async () => {
    await page.keyboard.press('ArrowRight');
    await settle();

    const overview = await tabState('tab-overview');
    if (overview.selected !== 'true') return `ArrowRight left activity selected`;

    // Selection without focus is the half that is easy to miss: the reader
    // presses again and moves from the tab they were on two presses ago.
    return (await active()) === 'tab-overview' || `selection moved but focus is on ${await active()}`;
});

// ---------------------------------------------------------------- ds::scripts

group('ds::scripts (served by the package\'s route)');

const scriptSrc = include.match(/src="([^"]+)"/)?.[1] ?? '';
const scriptResponse = () => fromLaravel.find((r) => r.path === new URL(scriptSrc, LARAVEL).pathname);

await check('the include is a src, at a URL carrying a content hash', async () =>
    /\/blade-ui\/blade-ui\.core\.[0-9a-f]{16}\.js$/.test(scriptSrc) || `src is ${JSON.stringify(scriptSrc)}`);

await check('a classic script: no defer, no async, no type=module', async () =>
    !/\b(defer|async)\b|type="module"/.test(include) || include);

await check('the browser fetched it from the route, as JavaScript, cacheable for a year', async () => {
    const r = scriptResponse();
    if (!r) return `no request reached the route: ${JSON.stringify(fromLaravel.map((x) => x.path))}`;
    if (r.status !== 200) return `status ${r.status}`;
    if (!r.headers['Content-Type']?.startsWith('text/javascript')) return `Content-Type ${r.headers['Content-Type']}`;
    if (!/immutable/.test(r.headers['Cache-Control']) || !/max-age=31536000/.test(r.headers['Cache-Control'])) return `Cache-Control ${r.headers['Cache-Control']}`;
    if (!r.headers.ETag) return 'no ETag';
    return r.cookies === 0 || `the route set ${r.cookies} cookie(s)`;
});

await check('it had run, and registered, by the time Alpine announced its start', async () =>
    (await page.evaluate(() => window.dsRegisteredAtInit)) === true
    || `at alpine:init the plugin had${(await page.evaluate(() => window.dsRegisteredAtInit)) === false ? ' not' : ' never been looked for, and had not'} registered`);

// ---------------------------------------------------------------- dsClipboard

/*
 * The one registration the shared script ships with, driven on the main page,
 * which loads Alpine the CDN way: host setup (a). Setups (b) and (c) get pages
 * of their own at the bottom.
 */
group('dsClipboard (the shared script, host setup a: Alpine from a CDN with defer)');

const clipState = () => page.locator('#clip-state').innerText();
const clipboardText = () => page.evaluate(() => navigator.clipboard.readText());

await check('registered before Alpine initialised the element', async () => {
    // The PHP-rendered "idle" would read the same with the script missing, so
    // ask Alpine for the scope rather than reading the text.
    const kind = await page.evaluate(() => typeof Alpine.$data(document.getElementById('clip')).copy);
    return kind === 'function' || `the scope has no copy() — got ${kind}`;
});

await check('copy() writes the default text to the clipboard', async () => {
    await page.click('#clip-copy');
    await settle(100);
    const text = await clipboardText();
    return text === 'sk_live_42' || `the clipboard holds ${JSON.stringify(text)}`;
});

await check('and `copied` goes up', async () => (await clipState()) === 'copied' || `reads ${await clipState()}`);

await check('copy(value) copies the value it was given', async () => {
    await page.waitForTimeout(1000);
    await page.click('#clip-other');
    await settle(100);
    const text = await clipboardText();
    return text === 'other value' || `the clipboard holds ${JSON.stringify(text)}`;
});

await check('a second copy restarts the 1.5 s rather than inheriting what was left', async () => {
    // 1.1 s after the second copy and 2.1 s after the first: up if restarted,
    // already down if the first timer was still the one running.
    await page.waitForTimeout(1000);
    return (await clipState()) === 'copied' || 'fell back on the FIRST copy\'s timer';
});

await check('`copied` falls back on its own', async () => {
    await page.waitForTimeout(700);
    return (await clipState()) === 'idle' || `still reads ${await clipState()} 1.8 s after the last copy`;
});

await check('without the async clipboard API it falls back, copies, and gives focus back', async () => {
    // A plain-http page has no navigator.clipboard at all. The copy event is
    // what execCommand('copy') fires, and its target holds the selection.
    await page.evaluate(() => {
        window.dsCopyEvent = null;
        document.addEventListener('copy', (event) => {
            const area = event.target;
            window.dsCopyEvent = area.value?.slice(area.selectionStart, area.selectionEnd) ?? '(not a field)';
        }, { once: true });
        Object.defineProperty(navigator, 'clipboard', { value: undefined, configurable: true });
    });

    await page.click('#clip-copy');
    await settle(100);

    const result = await page.evaluate(() => ({
        copied: window.dsCopyEvent,
        leftover: document.querySelectorAll('textarea[readonly]').length,
        focus: document.activeElement?.id,
    }));
    await page.evaluate(() => delete navigator.clipboard);

    if (result.copied !== 'sk_live_42') return `the fallback copied ${JSON.stringify(result.copied)}`;
    if ((await clipState()) !== 'copied') return 'copied, but `copied` never went up';
    if (result.leftover) return 'left its textarea in the page';
    return result.focus === 'clip-copy' || `focus ended on ${result.focus}, not the button that was pressed`;
});

// ---------------------------------------------------------------- copy button

group('copy button (on dsClipboard)');

// 200 ms rather than 100 after a press: the face going away keeps its
// visibility until its 150 ms fade is over.
const copyLook = (id) => page.evaluate((buttonId) => {
    const button = document.getElementById(buttonId);
    const shown = (el) => el && getComputedStyle(el).visibility !== 'hidden';
    const [copyIcon, checkIcon] = button.querySelectorAll('[aria-hidden] > span');
    const faces = [...button.querySelectorAll('.grid:not([aria-hidden]) > span')];
    return {
        width: button.getBoundingClientRect().width,
        label: faces.find(shown)?.textContent.trim() ?? null,
        icon: shown(checkIcon) ? 'check' : shown(copyIcon) ? 'clipboard' : 'none',
        live: button.parentElement.querySelector('[aria-live]').textContent,
        name: button.getAttribute('aria-label'),
    };
}, id);

await check('copies its value; label and icon swap, and the change is announced', async () => {
    const before = await copyLook('copy-value');
    await page.click('#copy-value');
    await settle(200);
    const after = await copyLook('copy-value');
    if ((await clipboardText()) !== 'sk_live_42') return `the clipboard holds ${JSON.stringify(await clipboardText())}`;
    if (before.label !== 'Copy' || after.label !== 'Copied') return `label ${before.label} → ${after.label}`;
    if (before.icon !== 'clipboard' || after.icon !== 'check') return `icon ${before.icon} → ${after.icon}`;
    if (before.live !== '' || after.live !== 'Copied') return `live region ${JSON.stringify(before.live)} → ${JSON.stringify(after.live)}`;
    return before.width === after.width || `the button jumped from ${before.width}px to ${after.width}px`;
});

await check('and goes back on its own, with the live region emptied', async () => {
    await page.waitForTimeout(1700);
    const look = await copyLook('copy-value');
    return (look.label === 'Copy' && look.icon === 'clipboard' && look.live === '') || JSON.stringify(look);
});

await check('target by id copies the element\'s text, trimmed', async () => {
    await page.click('#copy-text');
    await settle(200);
    return (await clipboardText()) === 'sk_live_77' || `the clipboard holds ${JSON.stringify(await clipboardText())}`;
});

await check('target by selector copies a field\'s value as it is now, not as rendered', async () => {
    await page.fill('#key-field', 'edited since');
    await page.click('#copy-field');
    await settle(200);
    return (await clipboardText()) === 'edited since' || `the clipboard holds ${JSON.stringify(await clipboardText())}`;
});

await check('icon-only keeps its name; the live region carries the news', async () => {
    const look = await copyLook('copy-field');
    return (look.name === 'Copy field' && look.icon === 'check' && look.live === 'Copied') || JSON.stringify(look);
});

await check('a target not on the page: no false "Copied", and copy-failed reaches the tag and the window', async () => {
    await page.evaluate(() => { window.copyFailedHere = 0; window.copyFailedWindow = 0; });
    await page.click('#copy-missing');
    await settle(200);
    const look = await copyLook('copy-missing');
    const heard = await page.evaluate(() => [window.copyFailedHere, window.copyFailedWindow]);
    if (look.label !== 'Copy' || look.live !== '') return `it claims success: ${JSON.stringify(look)}`;
    return JSON.stringify(heard) === '[1,1]' || `heard on the tag ${heard[0]}, on the window ${heard[1]} times`;
});

await check('a clipboard that refuses: no false "Copied", and copy-failed is dispatched', async () => {
    await page.evaluate(() => {
        window.copyFailedWindow = 0;
        window.dsRealWrite = navigator.clipboard.writeText;
        navigator.clipboard.writeText = () => Promise.reject(new DOMException('denied', 'NotAllowedError'));
        window.dsRealExec = document.execCommand;
        document.execCommand = () => false;
    });
    await page.click('#copy-value');
    await settle(200);
    const look = await copyLook('copy-value');
    const heard = await page.evaluate(() => window.copyFailedWindow);
    await page.evaluate(() => {
        navigator.clipboard.writeText = window.dsRealWrite;
        document.execCommand = window.dsRealExec;
    });
    if (look.label !== 'Copy' || look.icon !== 'clipboard') return `it claims success: ${JSON.stringify(look)}`;
    return heard === 1 || `copy-failed reached the window ${heard} times`;
});

// ---------------------------------------------------------------- progress

/*
 * The live wiring from docs/components/progress.md, driven rather than
 * described. The component computes its width from a number in PHP, so the
 * claim worth proving is that ONE binding on the tag moves the fill: a host
 * that reached for `::value` would bind an attribute nothing reads, the same
 * silence as `::tone` (see CLAUDE.md).
 */
group('progress (driven live by the host)');

const progressState = (id) => page.evaluate((barId) => {
    const bar = document.getElementById(barId);
    const track = bar.querySelector('.bg-fg\\/10');
    const fill = track.querySelector('.h-full.shrink-0');
    return {
        now: bar.getAttribute('aria-valuenow'),
        ratio: Math.round((fill.getBoundingClientRect().width / track.getBoundingClientRect().width) * 100),
        text: bar.textContent.replace(/\s+/g, ' ').trim(),
        transition: getComputedStyle(fill).transitionDuration,
    };
}, id);

await check('renders its value from PHP before anything is bound', async () => {
    const s = await progressState('live-progress');
    return (s.now === '10' && s.ratio === 10) || `aria-valuenow ${s.now}, fill at ${s.ratio}%`;
});

await check('a bound --ds-progress and aria-valuenow move the bar', async () => {
    await page.click('#progress-advance');
    // The width transitions over duration-slide-enter (300ms); read after it.
    await settle(500);
    const s = await progressState('live-progress');
    if (s.now !== '75') return `aria-valuenow is ${s.now}`;
    if (s.ratio !== 75) return `the fill sits at ${s.ratio}% of the track`;
    return s.text.includes('75%') || `the slot still reads "${s.text}"`;
});

await check('the fill animates only when motion is allowed', async () => {
    const moving = (await progressState('live-progress')).transition;
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const still = (await progressState('live-progress')).transition;
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    return (moving !== '0s' && still === '0s') || `transition is ${moving} with motion, ${still} without`;
});

await check('an indeterminate bar sweeps, and under reduced motion stands still in stripes', async () => {
    const look = () => page.evaluate(() => {
        const track = document.querySelector('#busy-progress .bg-fg\\/10');
        const [stripes, sweep] = track.children;
        return {
            stripes: getComputedStyle(stripes).display,
            sweep: getComputedStyle(sweep).display,
            animation: getComputedStyle(sweep).animationName,
            now: document.getElementById('busy-progress').hasAttribute('aria-valuenow'),
        };
    });

    const moving = await look();
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const still = await look();
    await page.emulateMedia({ reducedMotion: 'no-preference' });

    if (moving.now) return 'an indeterminate bar carries aria-valuenow';
    if (moving.animation !== 'ds-progress-indeterminate' || moving.stripes !== 'none') {
        return `with motion: sweep animation "${moving.animation}", stripes display ${moving.stripes}`;
    }
    return (still.sweep === 'none' && still.stripes !== 'none')
        || `reduced motion: sweep display ${still.sweep}, stripes display ${still.stripes}`;
});

// ---------------------------------------------------------------- otp input

/*
 * dsOtp, from the shared script. Everything is checked against what the form
 * would POST, not against what the boxes show: one field, named by the
 * component, carrying the joined code. The boxes carry no name of their own.
 */
group('otp input (dsOtp)');

const otpBox = (n) => `#otp-${n}`;
const otpPosted = async () => (await posted()).otp;

await check('renders the value from PHP into the boxes and the posted field', async () => {
    const boxes = await page.evaluate(() =>
        [...document.querySelectorAll('[id^="otp-"][data-ds-otp-box]')].map((b) => b.value));
    if (JSON.stringify(boxes) !== '["1","2","","","",""]') return `boxes hold ${JSON.stringify(boxes)}`;
    return JSON.stringify(await otpPosted()) === '["12"]' || `posted ${JSON.stringify(await otpPosted())}`;
});

await check('the boxes post nothing themselves: one field, one value', async () => {
    const named = await page.evaluate(() =>
        [...document.querySelectorAll('[data-ds-otp-box]')].filter((b) => b.name).length);
    return named === 0 || `${named} boxes carry a name and would post alongside the code`;
});

await check('named for the job: a group labelled by the label, each box "Digit n of 6"', async () => {
    const a11y = await page.evaluate(() => {
        const group = document.getElementById('otp-1').closest('[role=group]');
        return {
            group: document.getElementById(group?.getAttribute('aria-labelledby'))?.textContent.trim(),
            second: document.getElementById('otp-2').getAttribute('aria-label'),
            first: document.getElementById('otp-1').getAttribute('autocomplete'),
            rest: document.getElementById('otp-2').getAttribute('autocomplete'),
            mode: document.getElementById('otp-1').getAttribute('inputmode'),
        };
    });
    if (a11y.group !== 'Verification code') return `the group is named ${JSON.stringify(a11y.group)}`;
    if (a11y.second !== 'Digit 2 of 6') return `box 2 is named ${JSON.stringify(a11y.second)}`;
    if (a11y.first !== 'one-time-code' || a11y.rest !== 'off') return `autocomplete is ${a11y.first} / ${a11y.rest}`;
    return a11y.mode === 'numeric' || `inputmode is ${a11y.mode}`;
});

await check('typing a digit fills the box and moves on', async () => {
    await page.focus(otpBox(3));
    await page.keyboard.type('3');
    if ((await active()) !== 'otp-4') return `focus is on ${await active()}`;
    return JSON.stringify(await otpPosted()) === '["123"]' || `posted ${JSON.stringify(await otpPosted())}`;
});

await check('a character the field does not take is ignored, and focus stays', async () => {
    await page.keyboard.type('x');
    const value = await page.locator(otpBox(4)).inputValue();
    if (value !== '') return `box 4 holds ${JSON.stringify(value)}`;
    return (await active()) === 'otp-4' || `focus moved to ${await active()}`;
});

await check('typing into a filled box replaces its digit', async () => {
    await page.focus(otpBox(1));
    await page.keyboard.type('9');
    const value = await page.locator(otpBox(1)).inputValue();
    if (value !== '9') return `box 1 holds ${JSON.stringify(value)}`;
    return JSON.stringify(await otpPosted()) === '["923"]' || `posted ${JSON.stringify(await otpPosted())}`;
});

await check('…and does so with the caret after the digit, not only with it selected', async () => {
    await page.focus(otpBox(2));
    await page.evaluate(() => document.getElementById('otp-2').setSelectionRange(1, 1));
    await page.keyboard.type('5');
    const value = await page.locator(otpBox(2)).inputValue();
    return (value === '5' && JSON.stringify(await otpPosted()) === '["953"]')
        || `box 2 holds ${JSON.stringify(value)}, posted ${JSON.stringify(await otpPosted())}`;
});

await check('Backspace on an empty box steps back and clears the one before', async () => {
    await page.focus(otpBox(4));
    await page.keyboard.press('Backspace');
    if ((await active()) !== 'otp-3') return `focus is on ${await active()}`;
    const value = await page.locator(otpBox(3)).inputValue();
    return (value === '' && JSON.stringify(await otpPosted()) === '["95"]')
        || `box 3 holds ${JSON.stringify(value)}, posted ${JSON.stringify(await otpPosted())}`;
});

await check('Left and Right move between boxes', async () => {
    await page.keyboard.press('ArrowLeft');
    const left = await active();
    await page.keyboard.press('ArrowRight');
    const right = await active();
    return (left === 'otp-2' && right === 'otp-3') || `Left went to ${left}, Right to ${right}`;
});

const paste = (selector, text) => page.evaluate(([sel, value]) => {
    const target = document.querySelector(sel);
    target.focus();
    const data = new DataTransfer();
    data.setData('text/plain', value);
    target.dispatchEvent(new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true }));
}, [selector, text]);

await check('a whole code pasted into any box fills from the first, separators dropped', async () => {
    await paste(otpBox(3), '123 456');
    if (JSON.stringify(await otpPosted()) !== '["123456"]') return `posted ${JSON.stringify(await otpPosted())}`;
    return (await active()) === 'otp-6' || `focus is on ${await active()}, not the last filled box`;
});

await check('filling every box dispatches `complete`, heard on the component tag', async () => {
    const heard = await page.evaluate(() => window.otpHeard);
    return JSON.stringify(heard) === '["123456"]' || `heard ${JSON.stringify(heard)}`;
});

await check('x-model on the tag follows the code', async () =>
    (await page.locator('#otp-mirror').innerText()) === '123456'
    || `the host's state reads ${await page.locator('#otp-mirror').innerText()}`);

await check('a shorter paste fills from the box it lands in, and a new whole code completes again', async () => {
    await paste(otpBox(5), '78');
    if (JSON.stringify(await otpPosted()) !== '["123478"]') return `posted ${JSON.stringify(await otpPosted())}`;
    const heard = await page.evaluate(() => window.otpHeard);
    return JSON.stringify(heard) === '["123456","123478"]' || `heard ${JSON.stringify(heard)}`;
});

await check('the browser\'s one-time-code autofill, which writes the whole code into one box, is spread out', async () => {
    await page.evaluate(() => {
        const first = document.getElementById('otp-1');
        first.focus();
        first.value = '654321';
        first.dispatchEvent(new InputEvent('input', { inputType: 'insertReplacementText', bubbles: true }));
    });
    return JSON.stringify(await otpPosted()) === '["654321"]' || `posted ${JSON.stringify(await otpPosted())}`;
});

const otpBoxes = () => page.evaluate(() =>
    [...document.querySelectorAll('[id^="otp-"][data-ds-otp-box]')].map((b) => b.value).join(''));

await check('a code the HOST sets through x-model is written into the boxes and the posted field', async () => {
    const heardBefore = JSON.stringify(await page.evaluate(() => window.otpHeard));
    await page.click('#otp-host-set');
    await settle(100);
    if ((await otpBoxes()) !== '246810') return `the boxes hold ${JSON.stringify(await otpBoxes())}`;
    if (JSON.stringify(await otpPosted()) !== '["246810"]') return `posted ${JSON.stringify(await otpPosted())}`;
    // The reader did not complete anything; the host did.
    return JSON.stringify(await page.evaluate(() => window.otpHeard)) === heardBefore || 'a code set by the host dispatched `complete`';
});

await check('what the field cannot hold is dropped, and the host is handed back what is there', async () => {
    await page.click('#otp-host-bad');
    await settle(100);
    if ((await otpBoxes()) !== '12') return `the boxes hold ${JSON.stringify(await otpBoxes())}`;
    return (await page.locator('#otp-mirror').innerText()) === '12'
        || `the host's state reads ${JSON.stringify(await page.locator('#otp-mirror').innerText())}`;
});

await check('masked: a PIN shows dots', async () => {
    const types = await page.evaluate(() =>
        [...document.querySelectorAll('[id^="pin-"][data-ds-otp-box]')].map((b) => b.type));
    return types.every((t) => t === 'password') && types.length === 4 || `box types ${JSON.stringify(types)}`;
});

await check('numeric=false takes letters, refuses the rest, and names its boxes characters', async () => {
    await page.focus('#ref-1');
    await page.keyboard.type('a-B');
    const name = await page.locator('#ref-1').getAttribute('aria-label');
    if (name !== 'Character 1 of 5') return `box 1 is named ${JSON.stringify(name)}`;
    return JSON.stringify((await posted()).ref) === '["aB"]' || `posted ${JSON.stringify((await posted()).ref)}`;
});

// ---------------------------------------------------------------- tag input

group('tag input (dsTagInput)');

const tags = async () => (await posted())['emails[]'] ?? [];
const tagNote = () => page.evaluate(() => {
    const note = document.querySelector('[data-ds-tag-note]');
    return note.hidden ? null : note.textContent.trim();
});
const tagStatus = () => page.locator('[data-ds-tag-status]').innerText();

await check('renders the initial chips from PHP, each posting its own value', async () =>
    JSON.stringify(await tags()) === '["maya@example.com"]' || `posted ${JSON.stringify(await tags())}`);

await check('Enter commits, and the addition is announced', async () => {
    await page.focus('#emails');
    await page.keyboard.type('ada@example.com');
    await page.keyboard.press('Enter');
    if (JSON.stringify(await tags()) !== '["maya@example.com","ada@example.com"]') return `posted ${JSON.stringify(await tags())}`;
    if ((await page.locator('#emails').inputValue()) !== '') return 'the text box was not emptied';
    return (await tagStatus()) === 'Added ada@example.com.' || `the live region says ${JSON.stringify(await tagStatus())}`;
});

await check('a comma commits', async () => {
    await page.keyboard.type('bo@example.com,');
    return JSON.stringify(await tags()) === '["maya@example.com","ada@example.com","bo@example.com"]'
        || `posted ${JSON.stringify(await tags())}`;
});

await check('an invalid entry stays in the box with a message, and is not posted', async () => {
    await page.keyboard.type('nope');
    await page.keyboard.press('Enter');
    const left = await page.locator('#emails').inputValue();
    if (left !== 'nope') return `the box holds ${JSON.stringify(left)} — the entry was dropped`;
    if ((await tags()).includes('nope')) return 'it was posted anyway';
    const note = await tagNote();
    if (note !== 'nope is not an email address.') return `the message reads ${JSON.stringify(note)}`;
    return (await page.locator('#emails').getAttribute('aria-invalid')) === 'true' || 'the box is not marked invalid';
});

await check('the message takes the help line\'s place, and goes when the box is cleared', async () => {
    const helpHidden = await page.evaluate(() => document.querySelector('[data-ds-tag-help]').hidden);
    if (!helpHidden) return 'help and message are stacked';
    await page.fill('#emails', '');
    const note = await tagNote();
    const helpBack = await page.evaluate(() => !document.querySelector('[data-ds-tag-help]').hidden);
    return (note === null && helpBack) || `message ${JSON.stringify(note)}, help shown ${helpBack}`;
});

await check('a duplicate, in any case, stays in the box with a message', async () => {
    await page.keyboard.type('Maya@Example.com');
    await page.keyboard.press('Enter');
    const note = await tagNote();
    return (note === 'Maya@Example.com is already in the list.' && (await tags()).length === 3)
        || `message ${JSON.stringify(note)}, posted ${JSON.stringify(await tags())}`;
});

await check('a pasted list commits every good entry and keeps the bad one', async () => {
    await page.fill('#emails', '');
    await paste('#emails', 'cy@example.com\ndee@example.com, nope2');
    const list = await tags();
    if (JSON.stringify(list.slice(3)) !== '["cy@example.com","dee@example.com"]') return `posted ${JSON.stringify(list)}`;
    const left = await page.locator('#emails').inputValue();
    return left === 'nope2' || `the box holds ${JSON.stringify(left)}`;
});

await check('past `max`, an entry stays in the box with a message', async () => {
    await page.fill('#emails', 'eve@example.com');
    await page.keyboard.press('Enter');
    const note = await tagNote();
    return (note === 'No more than 5 can be added.' && (await tags()).length === 5)
        || `message ${JSON.stringify(note)}, posted ${(await tags()).length}`;
});

await check('each chip\'s remove button is named for its tag', async () =>
    (await page.locator('[data-ds-tag-remove]').first().getAttribute('aria-label')) === 'Remove maya@example.com'
    || `named ${JSON.stringify(await page.locator('[data-ds-tag-remove]').first().getAttribute('aria-label'))}`);

await check('removing one takes its value out, says so, clears "too many", and keeps focus in the field', async () => {
    await page.locator('[data-ds-tag-remove]').first().click();
    const list = await tags();
    if (list.includes('maya@example.com')) return `still posted: ${JSON.stringify(list)}`;
    if ((await tagStatus()) !== 'Removed maya@example.com.') return `the live region says ${JSON.stringify(await tagStatus())}`;
    if ((await tagNote()) !== null) return `the "too many" message is still up: ${await tagNote()}`;
    return (await active()) === 'emails' || `focus fell to ${await active()}`;
});

await check('Backspace in an empty box focuses the last chip, and a second press removes it', async () => {
    await page.fill('#emails', '');
    await page.keyboard.press('Backspace');
    const focused = await page.evaluate(() => document.activeElement.getAttribute('aria-label'));
    if (focused !== 'Remove dee@example.com') return `first press focused ${JSON.stringify(focused)}`;
    if ((await tags()).length !== 4) return 'the first press already removed it';
    await page.keyboard.press('Backspace');
    if ((await tags()).includes('dee@example.com')) return 'the second press did not remove it';
    return (await active()) === 'emails' || `focus is on ${await active()}`;
});

await check('leaving the field commits what was typed', async () => {
    await page.keyboard.type('gus@example.com');
    await page.keyboard.press('Tab');
    return (await tags()).includes('gus@example.com') || `posted ${JSON.stringify(await tags())}`;
});

await check('a comma that arrives as text, as a phone keyboard sends it, commits too', async () => {
    await page.fill('#emails', 'hal@example.com,');
    const left = await page.locator('#emails').inputValue();
    return ((await tags()).includes('hal@example.com') && left === '')
        || `posted ${JSON.stringify(await tags())}, the box holds ${JSON.stringify(left)}`;
});

await check('Enter in an empty box is left alone, so it still submits the form', async () => {
    await page.fill('#emails', '');
    const prevented = await page.evaluate(() => {
        const press = new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true });
        document.getElementById('emails').dispatchEvent(press);
        return press.defaultPrevented;
    });
    return prevented === false || 'Enter was swallowed with nothing to commit';
});

await check('a chip added by the script is the same markup the server renders', async () => {
    const shape = await page.evaluate(() => [...document.querySelectorAll('[data-ds-tag]')]
        .map((chip) => [chip.className, chip.querySelector('[data-ds-tag-remove]').className].join('|')));
    return new Set(shape).size === 1 || 'server-rendered and script-added chips differ';
});

await check('x-model on the tag followed every add and remove', async () =>
    (await page.locator('#emails-mirror').innerText()) === (await tags()).join(' ')
    || `the host holds ${JSON.stringify(await page.locator('#emails-mirror').innerText())}, the form posts ${JSON.stringify(await tags())}`);

await check('a list the HOST sets through x-model is rendered as chips, and posted', async () => {
    const said = await tagStatus();
    await page.click('#emails-host-set');
    await settle(100);
    const labels = await page.locator('[data-ds-tag-label]').allInnerTexts();
    if (JSON.stringify(labels) !== '["zoe@example.com","yan@example.com"]') return `chips read ${JSON.stringify(labels)}`;
    if (JSON.stringify(await tags()) !== '["zoe@example.com","yan@example.com"]') return `posted ${JSON.stringify(await tags())}`;
    if ((await page.locator('#emails-mirror').innerText()) !== 'zoe@example.com yan@example.com') return 'the blank entry was handed back to the host';
    return (await tagStatus()) === said || `the live region announced the host's change: ${JSON.stringify(await tagStatus())}`;
});

await check('and an empty list from the host empties the field and hides the list', async () => {
    await page.click('#emails-host-clear');
    await settle(100);
    const hidden = await page.evaluate(() => document.querySelector('#emails').closest('[x-data]').querySelector('[data-ds-tag-list]').hidden);
    return ((await tags()).length === 0 && hidden) || `posted ${JSON.stringify(await tags())}, list hidden ${hidden}`;
});

// ---------------------------------------------------------------- rating

/*
 * No script: what is pressed and posted is native radios, and every star's
 * look is CSS reading them. So "lit" is read from the computed fill, which is
 * the thing a reader sees.
 */
group('rating (radios and CSS, no script)');

const ratingLit = () => page.evaluate(() =>
    [...document.querySelectorAll('#rating .group\\/stars > label')]
        .map((star) => (getComputedStyle(star).fill === 'rgba(0, 0, 0, 0)' ? 0 : 1)).join(''));
const score = async () => JSON.stringify((await posted()).score ?? null);
const star = (n) => `#rating input[name=score][value="${n}"]`;

await page.mouse.move(0, 0);

await check('posts the value it was rendered with, and lights that many stars', async () =>
    ((await score()) === '["2"]' && (await ratingLit()) === '11000') || `posted ${await score()}, lit ${await ratingLit()}`);

await check('a press on a star chooses it, natively', async () => {
    await page.click(`${star(4)} >> xpath=..`);
    await page.mouse.move(0, 0);
    await settle(150);
    return ((await score()) === '["4"]' && (await ratingLit()) === '11110') || `posted ${await score()}, lit ${await ratingLit()}`;
});

await check('hovering previews "up to here" over the chosen value, and leaving restores it', async () => {
    await page.hover(`${star(2)} >> xpath=..`);
    await settle(150);
    const preview = await ratingLit();
    await page.mouse.move(0, 0);
    await settle(150);
    const after = await ratingLit();
    return (preview === '11000' && after === '11110') || `while hovering 2: ${preview}; after: ${after}`;
});

await check('the arrow keys move the rating, as in any radio group', async () => {
    await page.focus(star(4));
    await page.keyboard.press('ArrowRight');
    await settle(150);
    return ((await score()) === '["5"]' && (await ratingLit()) === '11111') || `posted ${await score()}, lit ${await ratingLit()}`;
});

await check('past the last star is "No rating": posts empty, lights nothing, and is named', async () => {
    await page.keyboard.press('ArrowRight');
    await settle(150);
    const name = await page.evaluate(() => document.activeElement.parentElement.textContent.trim());
    if (name !== 'No rating') return `focus is on ${JSON.stringify(name)}`;
    return ((await score()) === '[""]' && (await ratingLit()) === '00000') || `posted ${await score()}, lit ${await ratingLit()}`;
});

await check('focus shows on the star it is on, before anything is chosen there', async () => {
    await page.keyboard.press('ArrowRight');
    await settle(150);
    const ring = await page.evaluate(() => getComputedStyle(document.activeElement.parentElement).outlineStyle);
    return ((await score()) === '["1"]' && ring !== 'none') || `posted ${await score()}, outline ${ring}`;
});

await check('readonly is one image, named for the value, half a star drawn as half', async () => {
    const r = await page.evaluate(() => {
        const img = document.querySelector('#avg [role=img]');
        const half = img.children[3].querySelector('.overflow-hidden');
        return {
            name: img.getAttribute('aria-label'),
            focusable: img.querySelectorAll('input, button, [tabindex]').length,
            ratio: half ? half.getBoundingClientRect().width / img.children[3].getBoundingClientRect().width : null,
        };
    });
    if (r.name !== '3.5 out of 5') return `named ${JSON.stringify(r.name)}`;
    if (r.focusable) return 'a readonly rating has something to focus';
    return r.ratio === 0.5 || `the fourth star is ${r.ratio} filled`;
});

// ---------------------------------------------------------------- chip group

group('link and divider (pure CSS)');

await check('link: underlined, 4.5:1 or more on the app ground in each variant, and no space before the full stop', async () => {
    const s = await page.evaluate(() => {
        // Through a canvas, so a colour the browser reports as oklch() or
        // color(srgb …) reads as sRGB bytes like any other.
        const ctx = Object.assign(document.createElement('canvas'), { width: 1, height: 1 }).getContext('2d', { willReadFrequently: true });
        const rgb = (c) => {
            ctx.clearRect(0, 0, 1, 1);
            ctx.fillStyle = c;
            ctx.fillRect(0, 0, 1, 1);
            return [...ctx.getImageData(0, 0, 1, 1).data].slice(0, 3).map((v) => v / 255).map((v) => (v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
        };
        const lum = ([r, g, b]) => 0.2126 * r + 0.7152 * g + 0.0722 * b;
        const ground = lum(rgb(getComputedStyle(document.getElementById('ln-row')).backgroundColor));
        return {
            ratios: ['ln-default', 'ln-muted', 'ln-danger'].map((id) => {
                const l = lum(rgb(getComputedStyle(document.getElementById(id)).color));
                return Math.round(((Math.max(l, ground) + 0.05) / (Math.min(l, ground) + 0.05)) * 100) / 100;
            }),
            underlined: ['ln-default', 'ln-muted', 'ln-danger'].every((id) => getComputedStyle(document.getElementById(id)).textDecorationLine === 'underline'),
            prose: document.getElementById('ln-prose').textContent,
        };
    });
    return (s.ratios.every((r) => r >= 4.5) && s.underlined && s.prose === 'Read the terms.') || JSON.stringify(s);
});

await check('link: keyboard focus draws the ring; external opens a new tab and says so', async () => {
    await page.focus('#ln-muted');
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Tab');
    const s = await page.evaluate(() => {
        const a = document.getElementById('ln-external');
        return {
            ring: getComputedStyle(document.getElementById('ln-muted')).outlineStyle,
            target: a.target, rel: a.rel,
            spoken: a.querySelector('.sr-only')?.textContent.trim(),
            icon: a.querySelector('svg')?.getAttribute('aria-hidden'),
        };
    });
    return (s.ring === 'solid' && s.target === '_blank' && s.rel === 'noopener noreferrer' && s.spoken === '(opens in a new tab)' && s.icon === 'true') || JSON.stringify(s);
});

await check('divider: a hairline across, a labelled one with its word centred, a vertical one as tall as its row and a separator', async () => {
    const s = await page.evaluate(() => {
        const box = (id) => document.getElementById(id).getBoundingClientRect();
        const label = document.querySelector('#dv-label > span:nth-child(2)').getBoundingClientRect();
        const row = box('dv-label');
        return {
            plain: [Math.round(box('dv-plain').height), Math.round(box('dv-plain').width) === Math.round(box('ln-row').width - 32)],
            centred: Math.abs((label.left + label.width / 2) - (row.left + row.width / 2)) < 2,
            vertical: [Math.round(box('dv-vertical').width), Math.round(box('dv-vertical').height)],
            role: document.getElementById('dv-vertical').getAttribute('role'),
            hidden: document.getElementById('dv-plain').getAttribute('aria-hidden'),
        };
    });
    return (s.plain[0] === 1 && s.plain[1] && s.centred && s.vertical[0] === 1 && s.vertical[1] === 40 && s.role === 'separator' && s.hidden === 'true') || JSON.stringify(s);
});

group('table: sticky head and first column, row headers, loading (CSS)');

{
    const stuck = () => page.evaluate(() => {
        const box = document.getElementById('st-tbl');
        const head = box.querySelector('thead th:nth-child(2)');
        const first = box.querySelector('tbody tr:nth-child(6) > :first-child');
        const rect = (el) => el.getBoundingClientRect();
        return {
            headTop: Math.round(rect(head).top - rect(box).top),
            firstLeft: Math.round(rect(first).left - rect(box).left),
            headShadow: getComputedStyle(head, '::after').opacity,
            firstShadow: getComputedStyle(first, '::before').opacity,
            firstBg: getComputedStyle(first).backgroundColor,
            rowHeader: first.tagName + ':' + first.getAttribute('scope'),
        };
    });
    await page.evaluate(() => document.getElementById('st-tbl').scrollIntoView({ block: 'center' }));
    await settle(50);
    await check('at rest: no shadow under the head or beside the first column, and the first cell is a row header with a background', async () => {
        const s = await stuck();
        return (s.headShadow === '0' && s.firstShadow === '0' && s.rowHeader === 'TH:row' && s.firstBg !== 'rgba(0, 0, 0, 0)') || JSON.stringify(s);
    });
    await check('scrolled down and across inside its box: the head stays at the top, the first column at the start, both with shadows', async () => {
        await page.evaluate(() => document.getElementById('st-tbl').scrollTo(200, 120));
        await settle(100);
        const s = await stuck();
        return (s.headTop <= 1 && s.firstLeft <= 1 && s.headShadow === '1' && s.firstShadow === '1') || JSON.stringify(s);
    });
    await check('loading: busy, the slot left out, three hidden skeleton rows and a spoken "Loading"', async () => {
        const s = await page.evaluate(() => {
            const t = document.querySelector('#st-loading table');
            return {
                busy: t.getAttribute('aria-busy'),
                text: t.querySelector('tbody').textContent.trim(),
                hidden: t.querySelectorAll('tbody tr[aria-hidden="true"]').length,
                heads: t.querySelectorAll('thead th').length,
            };
        });
        return (s.busy === 'true' && s.text === 'Loading' && s.hidden === 3 && s.heads === 2) || JSON.stringify(s);
    });
}

group('chip group (inputs and CSS, no script)');

const checkWidths = (scope) => page.evaluate((sel) =>
    [...document.querySelectorAll(`${sel} label > span[aria-hidden]`)].map((c) => Math.round(c.getBoundingClientRect().width)), scope);
const chip = (scope, value) => `${scope} input[value="${value}"] >> xpath=..`;

await check('posts what it was rendered with: one value from radios, an array from checkboxes', async () => {
    const p = await posted();
    return (JSON.stringify(p.status) === '["open"]' && JSON.stringify(p['labels[]']) === '["billing"]') || JSON.stringify(p);
});

await check('the chosen chip shows its check, the others give it no width', async () =>
    JSON.stringify(await checkWidths('#chips-single')) === '[20,0,0]' || `check widths ${JSON.stringify(await checkWidths('#chips-single'))}`);

await check('a press chooses it natively; the check moves, by a width transition', async () => {
    await page.click(chip('#chips-single', 'closed'));
    const style = await page.evaluate(() => {
        const c = getComputedStyle(document.querySelector('#chips-single input[value="closed"] ~ span'));
        return `${c.transitionProperty} ${c.transitionDuration}`;
    });
    await settle(300);
    const p = await posted();
    if (JSON.stringify(p.status) !== '["closed"]') return `posted ${JSON.stringify(p.status)}`;
    if (style !== 'width 0.15s') return `the check moves by ${style}`;
    return JSON.stringify(await checkWidths('#chips-single')) === '[0,20,0]' || `check widths ${JSON.stringify(await checkWidths('#chips-single'))}`;
});

await check('with reduced motion the check appears at once', async () => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const duration = await page.evaluate(() =>
        getComputedStyle(document.querySelector('#chips-single input[value="closed"] ~ span')).transitionDuration);
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    return duration === '0s' || `transition-duration ${duration}`;
});

await check('a disabled chip cannot be chosen', async () => {
    await page.click(chip('#chips-single', 'spam'), { force: true });
    return JSON.stringify((await posted()).status) === '["closed"]' || `posted ${JSON.stringify((await posted()).status)}`;
});

await check('single: the arrow keys move the choice, past the disabled chip', async () => {
    await page.focus('#chips-single input[value="closed"]');
    await page.keyboard.press('ArrowRight');
    await settle(50);
    return JSON.stringify((await posted()).status) === '["open"]' || `posted ${JSON.stringify((await posted()).status)}`;
});

await check('multiple: Space toggles the focused chip, and focus is drawn on the chip', async () => {
    await page.focus('#chips-multi input[value="bug"]');
    await page.keyboard.press('Space');
    await settle(250);
    const ring = await page.evaluate(() => getComputedStyle(document.activeElement.parentElement).outlineStyle);
    const p = await posted();
    if (JSON.stringify(p['labels[]']) !== '["billing","bug"]') return `posted ${JSON.stringify(p['labels[]'])}`;
    if (ring === 'none') return 'no outline on the focused chip';
    return JSON.stringify(await checkWidths('#chips-multi')) === '[18,18,0]' || `check widths ${JSON.stringify(await checkWidths('#chips-multi'))}`;
});

await check('x-model on the group: a press reaches the host, and the host sets the chips', async () => {
    await page.click(chip('#chips-model', 'billing'));
    await settle(50);
    const mirrored = await page.textContent('#picked-mirror');
    if (mirrored !== '["bug","billing"]') return `the host has ${mirrored}`;
    await page.click('#picked-host-set');
    await settle(250);
    const p = await posted();
    return (JSON.stringify(p['picked[]']) === '["sales"]' && JSON.stringify(await checkWidths('#chips-model')) === '[0,0,20]')
        || `posted ${JSON.stringify(p['picked[]'])}, check widths ${JSON.stringify(await checkWidths('#chips-model'))}`;
});

// ---------------------------------------------------------------- radio cards

group('radio cards (radios and CSS, no script)');

const card = (value) => `#cards input[value="${value}"] >> xpath=ancestor::label`;
const plan = async () => JSON.stringify((await posted()).tier ?? null);
const cardLook = (value) => page.evaluate((v) => {
    const style = getComputedStyle(document.querySelector(`#cards input[value="${v}"]`).closest('label'));
    return { ring: style.boxShadow !== 'none', outline: style.outlineStyle !== 'none' };
}, value);

await check('posts the card it was rendered with, and only that card wears the ring', async () => {
    const [free, pro] = [await cardLook('free'), await cardLook('pro')];
    return ((await plan()) === '["pro"]' && pro.ring && !free.ring) || `posted ${await plan()}, ring free ${free.ring} pro ${pro.ring}`;
});

await check('a press anywhere on the card chooses it, its description included', async () => {
    await page.click('#cards input[value="free"] >> xpath=ancestor::label >> text=For trying it out.');
    await settle(250);
    return ((await plan()) === '["free"]' && (await cardLook('free')).ring) || `posted ${await plan()}`;
});

await check('the arrow keys move the choice, past the disabled card; focus is drawn on the card', async () => {
    await page.focus('#cards input[value="pro"]');
    await page.keyboard.press('ArrowLeft');
    await page.keyboard.press('ArrowLeft');
    await settle(250);
    const look = await cardLook('pro');
    const radioRing = await page.evaluate(() => getComputedStyle(document.activeElement).outlineStyle);
    if ((await plan()) !== '["pro"]') return `posted ${await plan()} after Left, Left from Free`;
    return (look.outline && radioRing === 'none') || `card outline ${look.outline}, radio outline ${radioRing}`;
});

await check('a press on a disabled card does nothing', async () => {
    await page.click(card('scale'), { force: true });
    return (await plan()) === '["pro"]' || `posted ${await plan()}`;
});

await check('the name is the title and meta; the description is the description', async () => {
    const r = await page.evaluate(() => {
        const radio = document.querySelector('#cards input[value="pro"]');
        const text = (ids) => ids.split(' ').map((id) => document.getElementById(id).textContent.trim()).join(', ');
        return { name: text(radio.getAttribute('aria-labelledby')), desc: text(radio.getAttribute('aria-describedby')) };
    });
    return (r.name === 'Pro, $12 a month' && r.desc === 'For a small team.') || JSON.stringify(r);
});

await check('required on the group: the browser holds the form until a card is chosen', async () => {
    const missing = await page.evaluate(() => document.querySelector('#cards-required input').validity.valueMissing);
    await page.click('#cards-required input[value="express"] >> xpath=ancestor::label');
    const after = await page.evaluate(() => document.querySelector('#cards-required input').validity.valueMissing);
    return (missing && !after) || `valueMissing before ${missing}, after ${after}`;
});

await check('three columns on a wide screen, one on a phone', async () => {
    const tops = () => page.evaluate(() =>
        [...document.querySelectorAll('#cards label')].map((l) => Math.round(l.getBoundingClientRect().top)));
    const size = page.viewportSize();
    await page.setViewportSize({ width: 1280, height: size.height });
    const wide = new Set(await tops()).size;
    await page.setViewportSize({ width: 375, height: size.height });
    const narrow = new Set(await tops()).size;
    await page.setViewportSize(size);
    return (wide === 1 && narrow === 3) || `rows: ${wide} wide, ${narrow} on a phone`;
});

// ---------------------------------------------------------------- glide

/** Where a container's highlight is, against where an item is: true, or what is off. */
const glideOn = (container, item) => page.evaluate(async ([c, i]) => {
    const root = document.querySelector(c);
    const h = [...root.querySelectorAll('[data-ds-glide-highlight]')].find((x) => x.closest('[data-ds-glide]') === root);
    const target = typeof i === 'string' ? document.querySelector(i) : null;
    // A slide still under way on a loaded machine is not a wrong place: this
    // reads where the highlight comes to rest, by the slide's own end rather
    // than by a guess at how long the machine needs.
    if (h) await Promise.race([Promise.all(h.getAnimations().map((a) => a.finished.catch(() => {}))), new Promise((r) => setTimeout(r, 3000))]);
    if (!h || h.hidden || getComputedStyle(h).display === 'none') return 'the highlight is hidden';
    if (getComputedStyle(h).opacity === '0') return 'the highlight is transparent';
    const a = h.getBoundingClientRect();
    const b = target.getBoundingClientRect();
    const off = Math.max(Math.abs(a.left - b.left), Math.abs(a.top - b.top), Math.abs(a.width - b.width), Math.abs(a.height - b.height));
    return off < 1 || `the highlight is ${off.toFixed(1)}px off ${i}`;
}, [container, item]);

const glideShown = (container) => page.evaluate((c) => {
    const root = document.querySelector(c);
    const h = [...root.querySelectorAll('[data-ds-glide-highlight]')].find((x) => x.closest('[data-ds-glide]') === root);
    return Boolean(h && !h.hidden && getComputedStyle(h).opacity !== '0');
}, container);

/** The highlight's translate, as it is drawn this moment (mid-transition included). */
const glideX = (container) => page.evaluate((c) => {
    const root = document.querySelector(c);
    const h = [...root.querySelectorAll('[data-ds-glide-highlight]')].find((x) => x.closest('[data-ds-glide]') === root);
    return Math.round(h.getBoundingClientRect().left - root.getBoundingClientRect().left - root.clientLeft);
}, container);

const itemX = (container, item) => page.evaluate(([c, i]) => {
    const root = document.querySelector(c);
    return Math.round(document.querySelector(i).getBoundingClientRect().left - root.getBoundingClientRect().left - root.clientLeft);
}, [container, item]);

group('x-ds-glide on its own (selected mode, markup no component wrote)');

await check('placed under the current item on start, and the container marked ready', async () => {
    const ready = await page.evaluate(() => document.getElementById('glide-raw').hasAttribute('data-ds-glide-ready'));
    if (!ready) return 'no data-ds-glide-ready on the container';
    return glideOn('#glide-raw', '#glide-b');
});

// Sampling the position 60 ms after the click failed on a loaded machine: the
// 150 ms slide had already arrived. So the slide is read from the transition
// itself, caught as it starts: a CSS transition on `translate`, 150 ms long,
// from the old item's x to the new one's, which then runs to its end.
await check('follows the watched expression to the new item, by a 150 ms slide', async () => {
    const from = await glideX('#glide-raw');
    const to = await itemX('#glide-raw', '#glide-c');
    await page.evaluate(() => {
        const h = document.querySelector('#glide-raw [data-ds-glide-highlight]');
        const seen = window.dsGlideRun = { runs: 0, ended: false };
        h.addEventListener('transitionrun', (e) => {
            if (e.propertyName !== 'translate') return;
            seen.runs++;
            const a = h.getAnimations().find((x) => x.transitionProperty === 'translate');
            seen.duration = a?.effect.getTiming().duration;
            seen.frames = a?.effect.getKeyframes().map((k) => parseFloat(k.translate));
        });
        h.addEventListener('transitionend', (e) => { if (e.propertyName === 'translate') seen.ended = true; });
    });
    await page.click('#glide-to-c');
    const ended = await page.waitForFunction(() => window.dsGlideRun.ended, null, { timeout: 2000 }).then(() => true, () => false);
    const seen = await page.evaluate(() => window.dsGlideRun);
    if (!seen.runs) return 'no transition on translate started: it jumped';
    if (seen.duration !== 150) return `the translate transition lasts ${seen.duration} ms`;
    const [a, b] = seen.frames ?? [];
    if (!(Math.abs(a - from) <= 1 && Math.abs(b - to) <= 1)) return `it slid from ${a} to ${b}, not from ${from} to ${to}`;
    if (!ended) return 'the slide never ended';
    return glideOn('#glide-raw', '#glide-c');
});

await check('an item that changes width is re-measured (ResizeObserver)', async () => {
    await page.click('#glide-grow');
    await settle(300);
    return glideOn('#glide-raw', '#glide-c');
});

await check('with reduced motion it jumps', async () => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const duration = await page.evaluate(() =>
        getComputedStyle(document.querySelector('#glide-raw [data-ds-glide-highlight]')).transitionDuration);
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    return duration === '0s' || `transition-duration ${duration}`;
});

// ---------------------------------------------------------------- anchor

/** A panel's box, its reference's, the viewport, and the side it took. */
const anchorBoxes = (panel, reference) => page.evaluate(([p, r]) => {
    const el = document.querySelector(p);
    const a = el.getBoundingClientRect();
    const b = document.querySelector(r).getBoundingClientRect();
    return {
        panel: { left: a.left, top: a.top, right: a.right, bottom: a.bottom, width: a.width, height: a.height },
        ref: { left: b.left, top: b.top, right: b.right, bottom: b.bottom },
        vw: document.documentElement.clientWidth,
        vh: document.documentElement.clientHeight,
        side: el.dataset.side,
        shown: getComputedStyle(el).display !== 'none',
        // What is actually painted at the panel's centre: the panel, or
        // whatever clipped it. A tooltip never takes the pointer, and
        // elementFromPoint looks straight through a pointer-events-none
        // element, so that is lifted for the instant of the probe.
        onTop: (() => {
            const was = el.style.pointerEvents;
            el.style.pointerEvents = 'auto';
            const hit = document.elementFromPoint(a.left + a.width / 2, a.top + a.height / 2);
            el.style.pointerEvents = was;
            return el.contains(hit);
        })(),
    };
}, [panel, reference]);

/** Inside the viewport, less the 8 px margin: true, or by how much it is not. */
const insideViewport = (box, margin = 8) => {
    const out = Math.max(
        margin - box.panel.left,
        margin - box.panel.top,
        box.panel.right - (box.vw - margin),
        box.panel.bottom - (box.vh - margin),
    );
    return out <= 0.5 || `${Math.round(out)}px outside the viewport less its margin`;
};

group('x-ds-anchor on its own (markup no component wrote)');

await page.evaluate(() => document.getElementById('anchor-ref').scrollIntoView({ block: 'center' }));
await settle(100);
await page.click('#anchor-ref');
await settle(250);

await check('placed below its reference, start-aligned, 8 px off it', async () => {
    const b = await anchorBoxes('#anchor-panel', '#anchor-ref');
    if (!b.shown) return 'not shown';
    if (b.side !== 'bottom') return `data-side is ${b.side}`;
    const gap = Math.round(b.panel.top - b.ref.bottom);
    const lean = Math.round(b.panel.left - b.ref.left);
    return (gap === 8 && lean === 0) || `${gap}px below and ${lean}px across from the reference`;
});

await check('not clipped by the overflow-hidden box it sits in (position: fixed)', async () => {
    const b = await anchorBoxes('#anchor-panel', '#anchor-ref');
    const clip = await page.evaluate(() => document.getElementById('anchor-clip').getBoundingClientRect().bottom);
    if (b.panel.bottom <= clip) return 'the panel never leaves the box, so this proves nothing';
    return b.onTop || 'something else is painted where the panel is: the box clipped it';
});

await check('follows its reference on scroll', async () => {
    await page.mouse.wheel(0, 120);
    await settle(150);
    const b = await anchorBoxes('#anchor-panel', '#anchor-ref');
    const gap = Math.round(b.panel.top - b.ref.bottom);
    return gap === 8 || `after scrolling it is ${gap}px below the reference`;
});

await check('flips above when the reference reaches the bottom of the window', async () => {
    await page.evaluate(() => document.getElementById('anchor-ref').scrollIntoView({ block: 'end' }));
    await settle(150);
    const b = await anchorBoxes('#anchor-panel', '#anchor-ref');
    if (b.side !== 'top') return `data-side is ${b.side}`;
    const gap = Math.round(b.ref.top - b.panel.bottom);
    if (gap !== 8) return `${gap}px above the reference`;
    return insideViewport(b);
});

await check('stops listening once closed', async () => {
    await page.click('#anchor-ref');
    await settle(250);
    const before = await page.evaluate(() => document.getElementById('anchor-panel').style.top);
    await page.evaluate(() => document.getElementById('anchor-ref').scrollIntoView({ block: 'center' }));
    await settle(150);
    const after = await page.evaluate(() => document.getElementById('anchor-panel').style.top);
    return before === after || `the closed panel moved from ${before} to ${after}`;
});

await check('shifts back inside the viewport when wider than the room beside its reference', async () => {
    await page.evaluate(() => document.getElementById('anchor-wide-ref').scrollIntoView({ block: 'center' }));
    await page.click('#anchor-wide-ref');
    await settle(250);
    const b = await anchorBoxes('#anchor-wide', '#anchor-wide-ref');
    await page.click('#anchor-wide-ref');
    await settle(200);
    if (b.ref.left + b.panel.width < b.vw - 8) return 'there was room after all, so this proves nothing';
    if (Math.round(b.panel.top - b.ref.bottom) !== 8) return 'it moved off its side';
    return insideViewport(b);
});

await check('taller than the window: capped at the room there is, scrolling inside', async () => {
    await page.evaluate(() => document.getElementById('anchor-tall-ref').scrollIntoView({ block: 'center' }));
    await page.click('#anchor-tall-ref');
    await settle(250);
    const b = await anchorBoxes('#anchor-tall', '#anchor-tall-ref');
    const style = await page.evaluate(() => getComputedStyle(document.getElementById('anchor-tall')).overflowY);
    await page.click('#anchor-tall-ref');
    await settle(200);
    if (style !== 'auto') return `overflow-y is ${style}`;
    return insideViewport(b);
});

await check('lands beside its reference inside a transformed ancestor (its containing block)', async () => {
    await page.evaluate(() => document.getElementById('anchor-boxed-ref').scrollIntoView({ block: 'center' }));
    await page.click('#anchor-boxed-ref');
    await settle(250);
    const b = await anchorBoxes('#anchor-boxed', '#anchor-boxed-ref');
    await page.click('#anchor-boxed-ref');
    await settle(200);
    if (b.side !== 'right') return `data-side is ${b.side}`;
    const gap = Math.round(b.panel.left - b.ref.right);
    const lean = Math.round(b.panel.top - b.ref.top);
    return (gap === 4 && lean === 0) || `${gap}px right of and ${lean}px down from the reference`;
});

// ---------------------------------------------------------------- popover

const shownById = (id) => page.evaluate((i) => {
    const el = document.getElementById(i);
    return Boolean(el) && getComputedStyle(el).display !== 'none';
}, id);
const inside = (id) => page.evaluate((i) => document.getElementById(i).contains(document.activeElement), id);

group('popover (dsPopover, x-ds-anchor)');

await page.evaluate(() => document.getElementById('pop-trigger').scrollIntoView({ block: 'center' }));

await check('closed on load, and the trigger says so and names the panel it controls', async () => {
    const r = await page.evaluate(() => {
        const t = document.getElementById('pop-trigger');
        return { expanded: t.getAttribute('aria-expanded'), controls: t.getAttribute('aria-controls') };
    });
    if (await shownById('pop-filters')) return 'visible before opening';
    return (r.expanded === 'false' && r.controls === 'pop-filters') || JSON.stringify(r);
});

await check('a press opens it, flips aria-expanded, and moves focus to the first control inside', async () => {
    await page.click('#pop-trigger');
    await settle(250);
    if (!(await shownById('pop-filters'))) return 'not shown';
    const expanded = await page.getAttribute('#pop-trigger', 'aria-expanded');
    if (expanded !== 'true') return `aria-expanded is ${expanded}`;
    return (await active()) === 'pop-first' || `focus on ${await active()}`;
});

await check('a named, NON-modal dialog', async () => {
    const r = await page.evaluate(() => {
        const p = document.getElementById('pop-filters');
        return { role: p.getAttribute('role'), label: p.getAttribute('aria-label'), modal: p.getAttribute('aria-modal') };
    });
    return (r.role === 'dialog' && r.label === 'Filters' && r.modal === null) || JSON.stringify(r);
});

await check('Tab is not trapped: past the last control it leaves, and the panel closes', async () => {
    await page.keyboard.press('Tab');
    if ((await active()) !== 'pop-last') return `the second Tab stop was ${await active()}`;
    await page.keyboard.press('Tab');
    await settle(250);
    if ((await active()) !== 'pop-after') return `focus went to ${await active()}`;
    return (await shownById('pop-filters')) === false || 'still open after focus left';
});

await check('Escape closes it and returns focus to the trigger', async () => {
    await page.click('#pop-trigger');
    await settle(250);
    await page.keyboard.press('Escape');
    await settle(250);
    if (await shownById('pop-filters')) return 'still open';
    return (await active()) === 'pop-trigger' || `focus on ${await active()}`;
});

await check('a press outside closes it, without pulling focus back to the trigger', async () => {
    await page.click('#pop-trigger');
    await settle(250);
    await page.click('#pop-after');
    await settle(250);
    if (await shownById('pop-filters')) return 'still open';
    return (await active()) === 'pop-after' || `focus on ${await active()}`;
});

await check('a press on the trigger closes it again', async () => {
    await page.click('#pop-trigger');
    await settle(250);
    await page.click('#pop-trigger');
    await settle(250);
    if (await shownById('pop-filters')) return 'still open';
    return (await page.getAttribute('#pop-trigger', 'aria-expanded')) === 'false' || 'aria-expanded stayed true';
});

await check('host-owned: the host opens it, and the panel is named by its heading', async () => {
    await page.click('#pop-share-host');
    await settle(250);
    if (!(await shownById('pop-share'))) return 'the host set it and nothing opened';
    const name = await page.evaluate(() => {
        const id = document.getElementById('pop-share').getAttribute('aria-labelledby');
        return document.getElementById(id)?.textContent.trim();
    });
    if (name !== 'Share this report') return `named ${JSON.stringify(name)}`;
    return (await page.getAttribute('#pop-share-trigger', 'aria-expanded')) === 'true' || 'aria-expanded not in step';
});

await check('host-owned: closed by the host from inside, focus goes back to the trigger', async () => {
    await page.click('#pop-share-done');
    await settle(250);
    if (await shownById('pop-share')) return 'still open';
    if ((await page.textContent('#pop-share-mirror')) !== 'false') return 'the host still thinks it is open';
    return (await active()) === 'pop-share-trigger' || `focus on ${await active()}`;
});

await check('host-owned: the trigger writes back to the host (two-way)', async () => {
    await page.click('#pop-share-trigger');
    await settle(250);
    const mirror = await page.textContent('#pop-share-mirror');
    await page.keyboard.press('Escape');
    await settle(250);
    const after = await page.textContent('#pop-share-mirror');
    return (mirror === 'true' && after === 'false') || `host saw ${mirror}, then ${after}`;
});

await check('nested: a press inside the inner one leaves the outer one open', async () => {
    await page.evaluate(() => document.getElementById('pop-outer-trigger').scrollIntoView({ block: 'center' }));
    await page.click('#pop-outer-trigger');
    await settle(250);
    await page.click('#pop-inner-trigger');
    await settle(250);
    await page.click('#pop-inner-button');
    await settle(150);
    const outer = await shownById('pop-outer');
    const inner = await shownById('pop-inner');
    return (outer && inner) || `outer ${outer ? 'open' : 'closed'}, inner ${inner ? 'open' : 'closed'}`;
});

await check('nested: Escape closes the inner one only, and focus returns to ITS trigger', async () => {
    await page.keyboard.press('Escape');
    await settle(250);
    if (await shownById('pop-inner')) return 'the inner one is still open';
    if (!(await shownById('pop-outer'))) return 'Escape closed the outer one too';
    return (await active()) === 'pop-inner-trigger' || `focus on ${await active()}`;
});

await check('a combobox inside: choosing an option leaves the popover open', async () => {
    await page.click('#pop-tags');
    await settle(200);
    await page.locator('#pop-outer [role=option]:visible').first().click();
    await settle(200);
    if (!(await shownById('pop-outer'))) return 'the popover closed';
    const chosen = await page.evaluate(() => [...document.querySelectorAll('#pop-outer input[type=hidden][name="pop-tags[]"]')].map((i) => i.value));
    return chosen.includes('a11y') || `chosen ${JSON.stringify(chosen)}`;
});

await check('a combobox inside: its Escape closes its list, not the popover', async () => {
    await page.click('#pop-tags');
    await settle(200);
    await page.keyboard.press('Escape');
    await settle(250);
    if (!(await shownById('pop-outer'))) return 'the popover closed too';
    await page.keyboard.press('Escape');
    await settle(250);
    return (await shownById('pop-outer')) === false || 'a second Escape did not close the popover';
});

await check('nothing focusable inside: focus goes to the panel itself', async () => {
    await page.evaluate(() => document.getElementById('pop-pinned-trigger').scrollIntoView({ block: 'center' }));
    await page.click('#pop-pinned-trigger');
    await settle(250);
    return (await active()) === 'pop-pinned' || `focus on ${await active()}`;
});

await check('not dismissible: Escape and a press outside leave it open; the trigger closes it', async () => {
    await page.keyboard.press('Escape');
    await settle(150);
    if (!(await shownById('pop-pinned'))) return 'Escape closed it';
    await page.click('#pop-after');
    await settle(150);
    if (!(await shownById('pop-pinned'))) return 'a press outside closed it';
    await page.click('#pop-pinned-trigger');
    await settle(250);
    return (await shownById('pop-pinned')) === false || 'the trigger did not close it';
});

await check('no name given: the panel is named by its trigger', async () => {
    const name = await page.evaluate(() => {
        const id = document.getElementById('pop-edge').getAttribute('aria-labelledby');
        return id && document.getElementById(id)?.textContent.trim();
    });
    return name === 'Edge' || `named ${JSON.stringify(name)}`;
});

await check('with reduced motion it appears at once (no transition)', async () => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.click('#pop-pinned-trigger');
    await settle(50);
    const r = await page.evaluate(() => {
        const s = getComputedStyle(document.getElementById('pop-pinned'));
        return { duration: s.transitionDuration, opacity: s.opacity };
    });
    await page.click('#pop-pinned-trigger');
    await settle(100);
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    return (r.duration === '0s' && r.opacity === '1') || JSON.stringify(r);
});

// ---------------------------------------------------------------- hover card

const cardShown = () => shownById('hc-card');

/** The pointer somewhere that is neither the trigger nor the card. */
const pointerAway = async () => {
    const box = await page.locator('#hc-away').boundingBox();
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2, { steps: 4 });
};

group('hover card (dsHoverCard, x-ds-anchor)');

await page.evaluate(() => document.getElementById('hc-prose').scrollIntoView({ block: 'center' }));
await pointerAway();
await settle(100);

await check('hidden on load, and the trigger keeps its own semantics', async () => {
    if (await cardShown()) return 'visible on load';
    const r = await page.evaluate(() => {
        const a = document.getElementById('hc-trigger');
        return ['aria-expanded', 'aria-describedby', 'aria-haspopup', 'aria-controls', 'role'].filter((n) => a.hasAttribute(n));
    });
    return !r.length || `the trigger gained ${r.join(', ')}`;
});

await check('a pointer passing over opens nothing', async () => {
    await page.hover('#hc-trigger');
    await settle(200);
    await pointerAway();
    await settle(600);
    return (await cardShown()) === false || 'opened on a pass';
});

await check('a pointer resting on the trigger opens it after the delay, not before', async () => {
    await page.hover('#hc-trigger');
    await settle(250);
    if (await cardShown()) return 'open at 250 ms: no delay';
    await settle(500);
    return (await cardShown()) || 'not open after 750 ms';
});

await check('the pointer can travel from the trigger into the card', async () => {
    const card = await page.locator('#hc-card').boundingBox();
    await page.mouse.move(card.x + card.width / 2, card.y + card.height / 2, { steps: 6 });
    await settle(500);
    return (await cardShown()) || 'it closed on the way';
});

await check('leaving both closes it, after a short delay', async () => {
    await pointerAway();
    await settle(100);
    if (!(await cardShown())) return 'closed at once: no time to cross the gap';
    await settle(450);
    return (await cardShown()) === false || 'still open';
});

await check('Escape dismisses a card shown by hover, the pointer still on it (WCAG 1.4.13)', async () => {
    await page.hover('#hc-trigger');
    await settle(750);
    if (!(await cardShown())) return 'did not open';
    await page.keyboard.press('Escape');
    await settle(200);
    const shut = (await cardShown()) === false;
    await pointerAway();
    await settle(400);
    return shut || 'still open';
});

await check('keyboard focus opens it, after the same delay', async () => {
    await page.focus('#hc-before');
    await page.keyboard.press('Tab');
    if ((await active()) !== 'hc-trigger') return `Tab went to ${await active()}`;
    await settle(250);
    if (await cardShown()) return 'open at 250 ms';
    await settle(500);
    return (await cardShown()) || 'not open after 750 ms';
});

await check('Tab moves into the card\'s link, and the card stays open', async () => {
    await page.keyboard.press('Tab');
    await settle(150);
    if ((await active()) !== 'hc-link') return `Tab went to ${await active()}`;
    return (await cardShown()) || 'closed when focus went in';
});

await check('Tab on past it closes it: nothing is trapped', async () => {
    await page.keyboard.press('Tab');
    await settle(250);
    if ((await active()) !== 'hc-after') return `focus on ${await active()}`;
    return (await cardShown()) === false || 'still open';
});

await check('a mouse click on the trigger (focus without :focus-visible) does not open it by focus', async () => {
    await page.evaluate(() => document.getElementById('hc-trigger').addEventListener('click', (e) => e.preventDefault(), { once: true }));
    await page.click('#hc-trigger');
    await pointerAway();
    await settle(750);
    return (await cardShown()) === false || 'opened from the focus a click left behind';
});

group('hover card on a touch screen');
{
    const touch = await browser.newContext({ viewport: { width: 1200, height: 1000 }, hasTouch: true, isMobile: true });
    await touch.route(`${LARAVEL}/**`, serveFromLaravel);
    const tab = await touch.newPage();
    await tab.goto('file://' + join(TMP, 'page.html'), { waitUntil: 'networkidle' });
    await tab.waitForTimeout(400);

    await check('a tap runs the trigger\'s own link and opens no card', async () => {
        await tab.evaluate(() => document.getElementById('hc-trigger').scrollIntoView({ block: 'center' }));
        await tab.tap('#hc-trigger');
        await tab.waitForTimeout(800);
        const r = await tab.evaluate(() => ({
            hash: location.hash,
            shown: getComputedStyle(document.getElementById('hc-card')).display !== 'none',
        }));
        if (r.hash !== '#ada') return `the link did not run (hash ${r.hash})`;
        return r.shown === false || 'a card opened on touch';
    });
    await touch.close();
}

// ---------------------------------------------------------------- sortable table

const sortIconOpacity = (n) => page.evaluate((i) =>
    getComputedStyle(document.querySelectorAll('#sort-table th svg')[i]).opacity, n);

group('sortable table (links, no script)');

await page.evaluate(() => document.getElementById('sort-table').scrollIntoView({ block: 'center' }));
await pointerAway();
await settle(200);

await check('one header says how the rows are sorted, with its arrow showing', async () => {
    const r = await page.evaluate(() => [...document.querySelectorAll('#sort-table th')].map((th) => th.getAttribute('aria-sort')));
    if (JSON.stringify(r) !== JSON.stringify([null, 'descending'])) return `aria-sort ${JSON.stringify(r)}`;
    return (await sortIconOpacity(1)) === '1' || 'the sorted arrow is hidden';
});

await check('an unsorted sortable header shows its affordance on hover only', async () => {
    if ((await sortIconOpacity(0)) !== '0') return 'visible at rest';
    await page.hover('#sort-table th:first-child a');
    await settle(250);
    const shown = await sortIconOpacity(0);
    await pointerAway();
    await settle(250);
    return shown === '1' || `opacity ${shown} under the pointer`;
});

await check('and on keyboard focus', async () => {
    await page.focus('#hc-after');
    await page.evaluate(() => document.querySelector('#sort-table th:first-child a').focus());
    await page.keyboard.press('Shift+Tab');
    await page.keyboard.press('Tab');
    await settle(250);
    const focused = await page.evaluate(() => document.activeElement === document.querySelector('#sort-table th:first-child a'));
    if (!focused) return `focus on ${await active()}`;
    return (await sortIconOpacity(0)) === '1' || 'hidden while focused';
});

await check('a press asks for the other direction on the sorted column, ascending on the rest', async () => {
    await page.click('#sort-table th:nth-child(2) a');
    const second = await page.evaluate(() => location.hash);
    await page.click('#sort-table th:first-child a');
    const first = await page.evaluate(() => location.hash);
    return (second === '#sort-total-asc' && first === '#sort-name-asc') || `went to ${second} and ${first}`;
});

// ---------------------------------------------------------------- sub-nav

group('sub-nav (inline Alpine)');

const subNav = (id) => page.evaluate((id) => {
    const root = document.getElementById(id);
    const button = root.querySelector(':scope > button');
    const pages = root.querySelector(':scope > [role="group"]');
    const link = root.querySelector(':scope > a');
    // The button's own child: the section's icon is an svg too, in a span.
    const chevron = button.querySelector(':scope > svg');
    return {
        expanded: button.getAttribute('aria-expanded'),
        controls: button.getAttribute('aria-controls') === pages.id,
        buttonShown: button.offsetParent !== null,
        pagesShown: pages.offsetParent !== null,
        linkShown: link ? link.offsetParent !== null : null,
        linkHref: link ? link.getAttribute('href') : null,
        rotated: getComputedStyle(chevron).rotate,
    };
}, id);

await page.evaluate(() => document.getElementById('sub-rail').scrollIntoView({ block: 'center' }));
await settle(100);

await check('the section holding the current page is open; the other is closed', async () => {
    const [reports, settings] = [await subNav('sub-reports'), await subNav('sub-settings')];
    if (!reports.controls || !settings.controls) return 'aria-controls does not name the pages';
    if (reports.expanded !== 'true' || !reports.pagesShown) return `Reports ${JSON.stringify(reports)}`;
    if (settings.expanded !== 'false' || settings.pagesShown) return `Settings ${JSON.stringify(settings)}`;
    const current = await page.evaluate(() => [...document.querySelectorAll('#sub-rail [aria-current]')].map((a) => a.textContent.trim()));
    return JSON.stringify(current) === '["Churn"]' || `aria-current on ${JSON.stringify(current)}`;
});

await check('a closed section\'s pages are out of the tab order', async () => {
    await page.focus('#sub-settings > button');
    await page.keyboard.press('Tab');
    return (await page.evaluate(() => document.activeElement.id)) === 'sub-rail-toggle' || `Tab went to ${await active()}`;
});

await check('Enter opens it, the chevron turns, and Tab then reaches its pages', async () => {
    await page.focus('#sub-settings > button');
    await page.keyboard.press('Enter');
    await settle(250);
    const s = await subNav('sub-settings');
    if (s.expanded !== 'true' || !s.pagesShown) return `after Enter ${JSON.stringify(s)}`;
    if (s.rotated !== '180deg') return `chevron rotate ${s.rotated}`;
    await page.keyboard.press('Tab');
    return (await page.evaluate(() => document.activeElement.getAttribute('href'))) === '#sub-profile' || `Tab went to ${await active()}`;
});

await check('a click closes it again', async () => {
    await page.click('#sub-settings > button');
    await settle(250);
    const s = await subNav('sub-settings');
    return (s.expanded === 'false' && !s.pagesShown && s.rotated !== '180deg') || JSON.stringify(s);
});

await check('collapsed, each section is a link to its first page and no pages show', async () => {
    await page.click('#sub-rail-toggle');
    await settle(100);
    const [reports, settings] = [await subNav('sub-reports'), await subNav('sub-settings')];
    for (const [name, s, href] of [['Reports', reports, '#sub-revenue'], ['Settings', settings, '#sub-profile']]) {
        if (s.buttonShown || s.pagesShown || !s.linkShown) return `${name} ${JSON.stringify(s)}`;
        if (s.linkHref !== href) return `${name} links to ${s.linkHref}`;
    }
    const named = await page.evaluate(() => document.querySelector('#sub-reports > a').getAttribute('title'));
    return named === 'Reports' || `the collapsed link's title is ${named}`;
});

await check('expanded again, each section is as it was left', async () => {
    await page.click('#sub-rail-toggle');
    await settle(100);
    const [reports, settings] = [await subNav('sub-reports'), await subNav('sub-settings')];
    if (reports.linkShown || settings.linkShown) return 'a collapsed link is still showing';
    return (reports.pagesShown && !settings.pagesShown) || `Reports ${reports.pagesShown}, Settings ${settings.pagesShown}`;
});

// ---------------------------------------------------------------- sidebar

group('sidebar (dsSidebar; the drawer is checked on the sidebar shell block)');

const sidebar = () => page.evaluate(() => {
    const root = document.querySelector('#sb').closest('[data-ds-sidebar]');
    const home = document.querySelector('#sb a[href="#sb-home"]');
    return {
        width: Math.round(root.getBoundingClientRect().width),
        folded: root.hasAttribute('data-ds-sidebar-collapsed'),
        role: document.querySelector('#sb').getAttribute('role'),
        homeWidth: Math.round(home.getBoundingClientRect().width),
        homeLabel: home.querySelector('span.truncate').checkVisibility(),
        teamName: getComputedStyle(document.querySelector('#sb-team [data-ds-team-name]').parentElement).position,
        account: document.querySelector('#sb-account [data-ds-user-menu-trigger]').getAttribute('aria-label'),
        pressed: document.querySelector('#sb [data-ds-sidebar-collapse]').getAttribute('aria-pressed'),
        toggleShown: document.querySelector('#sb [data-ds-sidebar-collapse]').checkVisibility(),
    };
});

await page.evaluate(() => document.getElementById('sb-row').scrollIntoView({ block: 'center' }));
await settle(100);

await check('above its breakpoint it is a rail in the row: one nav, named, no dialog, the toggle at its foot', async () => {
    const s = await sidebar();
    const navs = await page.evaluate(() => [...document.querySelectorAll('#sb nav')].map((n) => n.getAttribute('aria-label')));
    return (s.width === 240 && !s.folded && s.role === null && s.toggleShown && s.pressed === 'false' && s.homeLabel
        && JSON.stringify(navs) === '["Sidebar specimen"]') || JSON.stringify({ ...s, navs });
});

await check('Tab walks through the rail and out of it: no trap while it is not a drawer', async () => {
    await page.focus('#sb [data-ds-sidebar-collapse]');
    await page.keyboard.press('Tab');
    return (await page.evaluate(() => document.activeElement.id)) === 'sb-after' || `Tab went to ${await active()}`;
});

await check('the toggle folds it to icons as you watch: items, switchers, pressed (the cookie: on the shell block, served over http)', async () => {
    await page.click('#sb [data-ds-sidebar-collapse]');
    await settle(150);
    const s = await sidebar();
    return (s.width === 56 && s.folded && s.homeWidth === 32 && !s.homeLabel && s.teamName === 'absolute'
        && s.account === 'Ada Lovelace' && s.pressed === 'true') || JSON.stringify(s);
});

await check('pressed again, it unfolds', async () => {
    await page.click('#sb [data-ds-sidebar-collapse]');
    await settle(150);
    const s = await sidebar();
    return (s.width === 240 && !s.folded && s.homeLabel && s.teamName !== 'absolute' && s.account === null
        && s.pressed === 'false') || JSON.stringify(s);
});
// The pointer off the specimen: left over the toasts' corner it would pause them.
await page.mouse.move(0, 0);

// ---------------------------------------------------------------- segmented control

group('segmented control (radios and CSS; x-ds-glide when the script is there)');

const segLabel = (scope, value) => `${scope} input[value="${value}"] >> xpath=..`;
const segBg = (scope, value) => page.evaluate(([s, v]) =>
    getComputedStyle(document.querySelector(`${s} input[value="${v}"]`).parentElement).backgroundColor, [scope, value]);

await check('posts the checked value, and the highlight sits under it', async () => {
    const p = await posted();
    if (JSON.stringify(p.view) !== '["list"]') return `posted ${JSON.stringify(p.view)}`;
    return glideOn('#seg [data-ds-glide]', '#seg label:has(input[value="list"])');
});

await check('once the highlight is in place the chosen segment stops drawing its own face', async () => {
    const bg = await segBg('#seg', 'list');
    return bg === 'rgba(0, 0, 0, 0)' || `the chosen segment still paints ${bg} under a highlight`;
});

await check('a press chooses natively, reaches x-model, and the highlight slides over', async () => {
    await page.click(segLabel('#seg', 'board'));
    await settle(300);
    const p = await posted();
    const mirror = await page.textContent('#seg-mirror');
    if (JSON.stringify(p.view) !== '["board"]' || mirror !== 'board') return `posted ${JSON.stringify(p.view)}, host has ${mirror}`;
    return glideOn('#seg [data-ds-glide]', '#seg label:has(input[value="board"])');
});

await check('the arrow keys are the radios\' own, and skip the disabled segment', async () => {
    await page.focus('#seg input[value="board"]');
    await page.keyboard.press('ArrowRight');
    await page.keyboard.press('ArrowRight');
    await settle(300);
    const p = await posted();
    if (JSON.stringify(p.view) !== '["list"]') return `posted ${JSON.stringify(p.view)} after two presses from board`;
    const ring = await page.evaluate(() => getComputedStyle(document.activeElement.parentElement).outlineStyle);
    if (ring === 'none') return 'no ring on the focused segment';
    return glideOn('#seg [data-ds-glide]', '#seg label:has(input[value="list"])');
});

await check('a value the host sets through x-model moves the highlight too, with no event fired', async () => {
    await page.click('#seg-host-set');
    await settle(300);
    const checked = await page.evaluate(() => document.querySelector('#seg input:checked')?.value);
    if (checked !== 'calendar') return `checked ${checked}`;
    return glideOn('#seg [data-ds-glide]', '#seg label:has(input[value="calendar"])');
});

await check('right to left: the highlight is under the chosen segment, not its mirror image', async () =>
    glideOn('#seg-rtl [data-ds-glide]', '#seg-rtl label:has(input[value="week"])'));

await check('fullWidth: the segments share the width equally', async () => {
    const widths = await page.evaluate(() => [...document.querySelectorAll('#seg-rtl label')].map((l) => Math.round(l.getBoundingClientRect().width)));
    return new Set(widths).size === 1 || `widths ${JSON.stringify(widths)}`;
});

await check('links: the highlight sits under the aria-current="page" segment', async () =>
    glideOn('#seg-links [data-ds-glide]', '#seg-links a[aria-current="page"]'));

// ---------------------------------------------------------------- button group

group('button group (plain Blade) and the split button');

await check('joined: the outer corners are rounded and the inner ones square', async () => {
    const r = await page.evaluate(() => ['bgroup-save', 'bgroup-more'].map((id) => {
        const s = getComputedStyle(document.getElementById(id));
        return [s.borderStartStartRadius, s.borderStartEndRadius].join(' ');
    }));
    return JSON.stringify(r) === '["8px 0px","0px 8px"]' || `radii ${JSON.stringify(r)}`;
});

await check('collapsed borders: the two buttons share one hairline', async () => {
    const [a, b] = await page.evaluate(() => ['bgroup-save', 'bgroup-more'].map((id) => document.getElementById(id).getBoundingClientRect()));
    return Math.round((a.right - b.left) * 10) / 10 === 1 || `overlap ${a.right - b.left}px`;
});

await check('the hovered button rises above its neighbour, so the shared border is drawn whole', async () => {
    await page.hover('#bgroup-save');
    const z = await page.evaluate(() => getComputedStyle(document.getElementById('bgroup-save')).zIndex);
    return z === '10' || `z-index ${z}`;
});

await check('the split trigger opens its menu and says so', async () => {
    await page.click('#bgroup-more');
    await settle(200);
    const expanded = await page.getAttribute('#bgroup-more', 'aria-expanded');
    const open = await page.isVisible('#bgroup-draft');
    await page.keyboard.press('Escape');
    await settle(200);
    return (expanded === 'true' && open) || `aria-expanded ${expanded}, menu visible ${open}`;
});

// ---------------------------------------------------------------- toolbar

group('toolbar (dsToolbar, x-ds-glide.hover) with a toggle group inside');

const tabStops = (scope) => page.evaluate((s) =>
    [...document.querySelectorAll(`${s} [data-ds-toolbar-item]`)].filter((i) => i.getAttribute('tabindex') === '0').map((i) => i.id), scope);

await check('one tab stop, the first usable item; every other item, toggles included, is -1', async () => {
    const stops = await tabStops('#tb');
    const all = await page.evaluate(() => [...document.querySelectorAll('#tb [data-ds-toolbar-item]')].map((i) => i.getAttribute('tabindex')).join(''));
    return (JSON.stringify(stops) === '["tb-undo"]' && all === '0-1-1-1-1-1') || `stops ${JSON.stringify(stops)}, tabindex ${all}`;
});

await check('the arrows move, skip the disabled button, and wrap; Home and End go to the ends', async () => {
    await page.focus('#tb-undo');
    const seen = [];
    for (const key of ['ArrowRight', 'ArrowRight', 'ArrowRight', 'ArrowRight', 'ArrowRight', 'ArrowLeft', 'End', 'Home', 'ArrowUp']) {
        await page.keyboard.press(key);
        seen.push(await active());
    }
    const want = ['tb-bold', 'tb-italic', 'tb-star', 'tb-share', 'tb-undo', 'tb-share', 'tb-share', 'tb-undo', 'tb-undo'];
    return JSON.stringify(seen) === JSON.stringify(want) || `focus went ${seen.join(' → ')}`;
});

await check('the tab stop follows focus, so Tab leaves the toolbar and Shift+Tab comes back to the same item', async () => {
    await page.focus('#tb-undo');
    await page.keyboard.press('ArrowRight');
    await page.keyboard.press('Tab');
    const out = await page.evaluate(() => Boolean(document.activeElement.closest('#tb')));
    await page.keyboard.press('Shift+Tab');
    return (!out && (await active()) === 'tb-bold') || `left the toolbar: ${!out}, came back to ${await active()}`;
});

await check('keyboard focus is marked by the highlight as well as the ring', async () => {
    await page.focus('#tb-undo');
    await page.keyboard.press('ArrowRight');
    await settle(250);
    return glideOn('#tb', '#tb-bold');
});

await check('the highlight follows the pointer, and holds over the gap between items', async () => {
    await page.mouse.move(0, 0);
    await page.focus('#seg-host-set');
    await settle(250);
    await page.hover('#tb-italic');
    await settle(250);
    const on = await glideOn('#tb', '#tb-italic');
    if (on !== true) return on;
    const gap = await page.evaluate(() => {
        const a = document.getElementById('tb-bold').getBoundingClientRect();
        const b = document.getElementById('tb-italic').getBoundingClientRect();
        return { x: (a.right + b.left) / 2, y: a.top + a.height / 2 };
    });
    await page.mouse.move(gap.x, gap.y);
    await settle(250);
    return glideOn('#tb', '#tb-italic');
});

/*
  Watch the highlight's `translate` transitions from the page itself: each one
  that starts, with its keyframes and duration, and whether it ended. Reading
  the transition rather than sampling the position some milliseconds later is
  what keeps these checks true on a loaded machine (the batch 25 glide check
  is the model): the sample landed after the slide on a slow run and before
  it on a fast one.
*/
const watchSlides = (container) => page.evaluate((c) => {
    const root = document.querySelector(c);
    const h = [...root.querySelectorAll('[data-ds-glide-highlight]')].find((x) => x.closest('[data-ds-glide]') === root);
    const seen = window.dsSlides = { runs: [], ended: 0 };
    const off = new AbortController();
    window.dsSlidesOff = () => off.abort();
    h.addEventListener('transitionrun', (e) => {
        if (e.propertyName !== 'translate') return;
        const a = h.getAnimations().find((x) => x.transitionProperty === 'translate');
        seen.runs.push({ duration: a?.effect.getTiming().duration, frames: a?.effect.getKeyframes().map((k) => parseFloat(k.translate)) });
    }, { signal: off.signal });
    h.addEventListener('transitionend', (e) => { if (e.propertyName === 'translate') seen.ended++; }, { signal: off.signal });
}, container);
const slides = () => page.evaluate(() => { window.dsSlidesOff(); return window.dsSlides; });

await check('it hides when the pointer leaves, and appears in place rather than sliding in', async () => {
    await page.mouse.move(5, 5);
    await settle(250);
    if (await glideShown('#tb')) return 'still shown after the pointer left';
    await watchSlides('#tb');
    await page.hover('#tb-share');
    await page.waitForFunction(() => {
        const h = document.querySelector('#tb > [data-ds-glide-highlight]');
        return !h.hidden && getComputedStyle(h).opacity !== '0';
    }, null, { timeout: 3000 }).catch(() => {});
    const placed = await glideOn('#tb', '#tb-share');
    const target = await itemX('#tb', '#tb-share');
    const seen = await slides();
    // A slide that starts and ends on the item is no slide at all.
    const moved = seen.runs.filter((r) => !(r.frames?.every((x) => Math.abs(x - target) <= 1)));
    if (moved.length) return `it slid in: ${JSON.stringify(moved)}`;
    return placed;
});

await check('between two items it slides', async () => {
    await page.hover('#tb-share');
    await settle(250);
    const from = await glideX('#tb');
    const to = await itemX('#tb', '#tb-undo');
    await watchSlides('#tb');
    await page.hover('#tb-undo');
    await page.waitForFunction(() => window.dsSlides.ended > 0, null, { timeout: 3000 }).catch(() => {});
    const seen = await slides();
    const run = seen.runs[0];
    if (!run) return 'no transition on translate started: it jumped';
    if (!(run.duration > 0)) return `the slide lasts ${run.duration} ms`;
    const [a, b] = run.frames ?? [];
    if (!(Math.abs(a - from) <= 1 && Math.abs(b - to) <= 1)) return `it slid from ${a} to ${b}, not from ${from} to ${to}`;
    if (!seen.ended) return 'the slide never ended';
    return glideOn('#tb', '#tb-undo');
});

await check('a press darkens and shrinks the highlight, never the button', async () => {
    await page.hover('#tb-star');
    await settle(250);
    await page.mouse.down();
    // Read the press once its shrink has run to its end, however long the
    // machine takes to get there, instead of 250 ms on.
    const during = await page.evaluate(async () => {
        const h = document.querySelector('#tb > [data-ds-glide-highlight]');
        const b = document.getElementById('tb-star');
        for (let i = 0; i < 100 && !h.hasAttribute('data-pressing'); i++) await new Promise((r) => requestAnimationFrame(r));
        await Promise.race([Promise.all(h.getAnimations().map((a) => a.finished.catch(() => {}))), new Promise((r) => setTimeout(r, 3000))]);
        return { pressing: h.hasAttribute('data-pressing'), scale: getComputedStyle(h).scale, button: getComputedStyle(b).scale + ' ' + getComputedStyle(b).transform };
    });
    await page.mouse.up();
    const after = await page.waitForFunction(() => !document.querySelector('#tb > [data-ds-glide-highlight]').hasAttribute('data-pressing'), null, { timeout: 3000 })
        .then(() => false, () => true);
    return (during.pressing && parseFloat(during.scale) === 0.95 && during.button === 'none none' && !after) || JSON.stringify({ during, after });
});

await check('touch input draws no highlight', async () => {
    await page.mouse.move(5, 5);
    await settle(250);
    await page.evaluate(() => {
        const item = document.getElementById('tb-italic');
        for (const type of ['pointerover', 'pointermove', 'pointerdown']) {
            item.dispatchEvent(new PointerEvent(type, { bubbles: true, pointerType: 'touch', isPrimary: true, button: 0 }));
        }
    });
    await settle(250);
    return !(await glideShown('#tb')) || 'a touch drew the highlight';
});

await check('the toggle group inside stands its own highlight down; there is one, the toolbar\'s', async () => {
    const own = await page.evaluate(() => document.querySelector('#tb-marks > [data-ds-glide-highlight]').hidden);
    return own === true || 'the toggle group drew a second highlight';
});

await check('a toggle in the toolbar: reached by the toolbar\'s arrows, pressed by Space, posted', async () => {
    await page.focus('#tb-undo');
    await page.keyboard.press('ArrowRight');
    await page.keyboard.press('ArrowRight');
    await page.keyboard.press('Space');
    await settle(100);
    const pressed = await page.getAttribute('#tb-italic', 'aria-pressed');
    const p = await posted();
    return (pressed === 'true' && JSON.stringify(p['marks[]']) === '["bold","italic"]') || `aria-pressed ${pressed}, posted ${JSON.stringify(p['marks[]'])}`;
});

await check('an icon-only button\'s tip shows on keyboard focus, and its name stays its label', async () => {
    await page.focus('#tb-undo');
    await settle(200);
    const shown = await page.locator('[data-ds-tooltip]:has(#tb-undo) [role=tooltip]').isVisible();
    const name = await page.evaluate(() => document.getElementById('tb-undo').textContent.trim());
    await page.keyboard.press('Escape');
    return (shown && name === 'Undo') || `tip shown ${shown}, name ${JSON.stringify(name)}`;
});

await check('vertical: Up and Down move, Left and Right do not', async () => {
    await page.focus('#tbv-a');
    await page.keyboard.press('ArrowRight');
    const across = await active();
    await page.keyboard.press('ArrowDown');
    const down = await active();
    await page.keyboard.press('ArrowUp');
    await page.keyboard.press('ArrowUp');
    const wrapped = await active();
    return (across === 'tbv-a' && down === 'tbv-b' && wrapped === 'tbv-c') || `right → ${across}, down → ${down}, up twice → ${wrapped}`;
});

// ---------------------------------------------------------------- toggle group

group('toggle group on its own (dsToggleGroup)');

await check('single: posts the pressed value, and the tab stop is the checked toggle', async () => {
    const p = await posted();
    const stops = await page.evaluate(() =>
        [...document.querySelectorAll('#tg-single [data-ds-toggle]')].filter((t) => t.tabIndex === 0).map((t) => t.id));
    return (JSON.stringify(p.align) === '["left"]' && JSON.stringify(stops) === '["tg-left"]') || `posted ${JSON.stringify(p.align)}, stops ${JSON.stringify(stops)}`;
});

await check('single: the arrows move the choice, as a radio group\'s do, past the disabled toggle', async () => {
    await page.focus('#tg-left');
    await page.keyboard.press('ArrowRight');
    const first = [await active(), (await posted()).align?.join()];
    await page.keyboard.press('ArrowRight');
    const second = [await active(), (await posted()).align?.join()];
    const checked = await page.evaluate(() =>
        [...document.querySelectorAll('#tg-single [data-ds-toggle]')].map((t) => t.getAttribute('aria-checked')).join(' '));
    return (first.join() === 'tg-center,center' && second.join() === 'tg-right,right' && checked === 'false false false true')
        || `${first} then ${second}; aria-checked ${checked}`;
});

await check('single: pressing the chosen toggle leaves it chosen', async () => {
    await page.click('#tg-right');
    return JSON.stringify((await posted()).align) === '["right"]' || `posted ${JSON.stringify((await posted()).align)}`;
});

await check('multiple, x-model: a press reaches the host, and the host sets the toggles', async () => {
    await page.click('#tgm-bold');
    await settle(50);
    const mirror = await page.textContent('#tg-mirror');
    if (mirror !== '["bold","italic"]') return `the host has ${mirror}`;
    await page.click('#tg-host-set');
    await settle(50);
    const pressed = await page.evaluate(() =>
        [...document.querySelectorAll('#tg-model [data-ds-toggle]')].map((t) => t.getAttribute('aria-pressed')).join(' '));
    return pressed === 'false false true' || `aria-pressed ${pressed}`;
});

await check('multiple: the arrows move focus without pressing, and Space presses', async () => {
    await page.focus('#tgm-bold');
    await page.keyboard.press('ArrowRight');
    const moved = await active();
    const before = await page.getAttribute('#tgm-italic', 'aria-pressed');
    await page.keyboard.press('Space');
    const after = await page.getAttribute('#tgm-italic', 'aria-pressed');
    return (moved === 'tgm-italic' && before === 'false' && after === 'true') || `moved to ${moved}, pressed ${before} → ${after}`;
});

await check('standing alone, the group has its own highlight under the pointer', async () => {
    await page.hover('#tg-center');
    await settle(250);
    return glideOn('#tg-single', '#tg-center');
});

// ---------------------------------------------------------------- number field

group('number field (dsNumberField)');

const seats = () => page.locator('#seats').inputValue();
const seatButton = (step) => page.locator(`#seats ~ span [data-ds-step="${step}"]`);

await page.evaluate(() => {
    window.seatEvents = { input: 0, change: 0 };
    const field = document.getElementById('seats');
    field.addEventListener('input', () => window.seatEvents.input++);
    field.addEventListener('change', () => window.seatEvents.change++);
});
const seatEvents = () => page.evaluate(() => ({ ...window.seatEvents }));
const resetSeatEvents = () => page.evaluate(() => { window.seatEvents = { input: 0, change: 0 }; });

await check('the buttons are named, never submit, and stay out of the tab order', async () => {
    const attrs = await page.evaluate(() =>
        [...document.querySelectorAll('#seats ~ span [data-ds-step]')].map((b) =>
            [b.getAttribute('aria-label'), b.type, b.getAttribute('tabindex')].join('/')));
    return JSON.stringify(attrs) === '["Decrease Seats/button/-1","Increase Seats/button/-1"]' || `got ${JSON.stringify(attrs)}`;
});

await check('+ steps up, dispatches input and change once each, and leaves focus in the field', async () => {
    await page.focus('#seats');
    await resetSeatEvents();
    await seatButton('up').click();
    const events = await seatEvents();
    if ((await seats()) !== '3') return `value is ${await seats()}`;
    if (events.input !== 1 || events.change !== 1) return `dispatched ${JSON.stringify(events)}`;
    return (await active()) === 'seats' || `focus moved to ${await active()}`;
});

await check('− down to the minimum, where it disables itself', async () => {
    await seatButton('down').click();
    await seatButton('down').click();
    if ((await seats()) !== '1') return `value is ${await seats()}`;
    return (await seatButton('down').isDisabled()) && !(await seatButton('up').isDisabled())
        || `− disabled ${await seatButton('down').isDisabled()}, + disabled ${await seatButton('up').isDisabled()}`;
});

await check('holding + repeats after a delay, and stops when released', async () => {
    await resetSeatEvents();
    await seatButton('up').scrollIntoViewIfNeeded();
    const box = await seatButton('up').boundingBox();
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
    await page.mouse.down();
    await page.waitForTimeout(560);
    await page.mouse.up();
    const released = Number(await seats());
    await page.waitForTimeout(400);
    const later = Number(await seats());
    const events = await seatEvents();
    if (released < 3) return `only reached ${released}: it never repeated`;
    if (later !== released) return `kept going after release, ${released} → ${later}`;
    return events.change === 1 || `one press dispatched change ${events.change} times`;
});

await check('held to the maximum, it stops there and disables +', async () => {
    await seatButton('up').scrollIntoViewIfNeeded();
    const box = await seatButton('up').boundingBox();
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
    await page.mouse.down();
    await page.waitForTimeout(900);
    await page.mouse.up();
    if ((await seats()) !== '5') return `value is ${await seats()}`;
    return (await seatButton('up').isDisabled()) || '+ is still enabled at the maximum';
});

await check('the native arrow keys still work, and the buttons follow them', async () => {
    await page.focus('#seats');
    await page.keyboard.press('ArrowDown');
    if ((await seats()) !== '4') return `ArrowDown left ${await seats()}`;
    return !(await seatButton('up').isDisabled()) || '+ stayed disabled after the value left the maximum';
});

await check('a press with no pointer, as a screen reader sends it, steps once', async () => {
    await resetSeatEvents();
    await page.evaluate(() => document.querySelector('#seats ~ span [data-ds-step="down"]').click());
    const events = await seatEvents();
    return ((await seats()) === '3' && events.input === 1 && events.change === 1)
        || `value ${await seats()}, dispatched ${JSON.stringify(events)}`;
});

await check('posts the stepped value', async () =>
    JSON.stringify((await posted()).seats) === '["3"]' || `posted ${JSON.stringify((await posted()).seats)}`);

// ---------------------------------------------------------------- password

group('password: reveal (dsPassword) and strength (dsPasswordStrength)');

const revealButton = page.locator('#password ~ button[aria-controls="password"]');

await check('the reveal is a named toggle button that never submits', async () => {
    const a = await revealButton.evaluate((b) => [b.type, b.getAttribute('aria-pressed'), b.getAttribute('aria-label')]);
    return JSON.stringify(a) === '["button","false","Show password"]' || `got ${JSON.stringify(a)}`;
});

await check('pressing it shows the password, says so, and keeps focus and caret in the field', async () => {
    await page.fill('#password', 'abcdef');
    await page.evaluate(() => document.getElementById('password').setSelectionRange(2, 2));
    await revealButton.click();
    const state = await page.evaluate(() => {
        const field = document.getElementById('password');
        return { type: field.type, caret: field.selectionStart, focus: document.activeElement.id };
    });
    if (state.type !== 'text') return `the field is type=${state.type}`;
    if ((await revealButton.getAttribute('aria-pressed')) !== 'true') return 'aria-pressed did not flip';
    if (state.focus !== 'password') return `focus moved to ${state.focus}`;
    return state.caret === 2 || `the caret moved to ${state.caret}`;
});

await check('the icon swaps with it', async () => {
    const shown = await revealButton.evaluate((b) => [...b.querySelectorAll('svg')].map((s) => getComputedStyle(s).display));
    return JSON.stringify(shown) === '["none","block"]' || `icon display ${JSON.stringify(shown)}`;
});

await check('the name stays "Show password": aria-pressed carries the state', async () =>
    (await revealButton.getAttribute('aria-label')) === 'Show password'
    || `renamed to ${await revealButton.getAttribute('aria-label')}`);

await check('pressing again hides it', async () => {
    await revealButton.click();
    return (await page.locator('#password').getAttribute('type')) === 'password'
        && (await revealButton.getAttribute('aria-pressed')) === 'false'
        || 'still showing';
});

await check('submitting the form hides it again', async () => {
    await revealButton.click();
    await page.evaluate(() => {
        const form = document.getElementById('form');
        form.addEventListener('submit', (e) => e.preventDefault(), { once: true });
        form.requestSubmit();
    });
    return (await page.locator('#password').getAttribute('type')) === 'password' || 'submitted as plain text';
});

const strength = () => page.evaluate(() => {
    const root = document.getElementById('strength');
    return {
        level: root.dataset.level,
        words: root.querySelector('[aria-live]').textContent.replace(/\s+/g, ' ').trim(),
    };
});

await check('says nothing until something is typed', async () => {
    await page.fill('#password', '');
    const s = await strength();
    return (s.level === '0' && s.words === 'Password strength:') || `level ${s.level}, reads "${s.words}"`;
});

for (const [typed, level, word] of [
    ['abc', '1', 'Weak'],
    ['P@ssw0rd!', '1', 'Weak'],
    ['aaaaaaaa1', '1', 'Weak'],
    ['Sunflower7', '2', 'Fair'],
    ['Tr0ub4dor&3', '3', 'Good'],
    ['correct horse battery staple', '4', 'Strong'],
]) {
    await check(`"${typed}" scores ${word}, in words a screen reader hears`, async () => {
        await page.fill('#password', typed);
        const s = await strength();
        return (s.level === level && s.words === `Password strength: ${word}`)
            || `level ${s.level}, reads "${s.words}"`;
    });
}

await check('the bars light up to the level', async () => {
    await page.fill('#password', 'Tr0ub4dor&3');
    // The colour transitions, so it is read once the bars have arrived.
    await settle(300);
    const lit = await page.evaluate(() => {
        const bars = [...document.querySelectorAll('#strength [aria-hidden] > span')];
        const off = getComputedStyle(bars[3]).backgroundColor;
        return bars.filter((bar) => getComputedStyle(bar).backgroundColor !== off).length;
    });
    return lit === 3 || `${lit} bars lit for Good`;
});

await check('the live region changes only when the level does, not on every key', async () => {
    await page.fill('#password', '');
    const changes = await page.evaluate(async () => {
        const words = document.querySelector('#strength [data-ds-strength-text]');
        let n = 0;
        const watch = new MutationObserver((m) => { n += m.length; });
        watch.observe(words, { childList: true, characterData: true, subtree: true });
        const field = document.getElementById('password');
        for (const c of 'abcdefg') {
            field.value += c;
            field.dispatchEvent(new Event('input', { bubbles: true }));
        }
        await new Promise((r) => setTimeout(r, 0));
        watch.disconnect();
        return n;
    });
    return changes === 1 || `the region changed ${changes} times for seven keys at one level`;
});

// ---------------------------------------------------------------- x-cloak

/*
 * The rule ships in dist/theme.css, and this page deliberately injects no copy
 * of its own — see where page.html is written.
 *
 * Without it every overlay marked x-cloak renders in full from first paint until
 * Alpine boots and x-show takes over. On the consumer gallery that prompted this
 * it was every modal on the page at once, stacked with their backdrops.
 */
group('[x-cloak] (the rule the package now ships)');

await check('the shipped stylesheet hides a cloaked element', async () => {
    const display = await page.evaluate(() => {
        const probe = document.createElement('div');
        probe.setAttribute('x-cloak', '');
        // `flex` is what the modal root carries, and it sets display at the same
        // specificity — so this probes the rule that has to WIN, not just exist.
        probe.className = 'flex';
        document.body.appendChild(probe);
        const result = getComputedStyle(probe).display;
        probe.remove();
        return result;
    });

    return display === 'none'
        || `a cloaked .flex element computes display:${display} — the shipped rule is missing or is being overridden`;
});

// ---------------------------------------------------------------- announcement bar

const shownAt = (selector) => page.evaluate((s) => {
    const el = document.querySelector(s);
    if (!el) return null;
    const style = getComputedStyle(el);
    return style.display !== 'none' && style.visibility !== 'hidden';
}, selector);

group('announcement bar (dsDismiss)');

await page.evaluate(() => {
    localStorage.removeItem('behaviour-ab');
    document.getElementById('ab-box').scrollIntoView({ block: 'center' });
});

await check('a named region, not a live region; an urgent outage is an alert', async () => {
    const r = await page.evaluate(() => ({
        role: document.getElementById('ab').getAttribute('role'),
        label: document.getElementById('ab').getAttribute('aria-label'),
        live: document.getElementById('ab').getAttribute('aria-live'),
        urgent: document.getElementById('ab-urgent').getAttribute('role'),
    }));
    return (r.role === 'region' && r.label === 'Announcement' && r.live === null && r.urgent === 'alert') || JSON.stringify(r);
});

await check('the close control is shown once the script has started, and only on a dismissible bar', async () => {
    const r = await page.evaluate(() => ({
        ab: getComputedStyle(document.querySelector('#ab [data-ds-dismiss]')).visibility,
        plain: document.querySelector('#ab-plain [data-ds-dismiss]'),
        name: document.querySelector('#ab [data-ds-dismiss]').getAttribute('aria-label'),
    }));
    return (r.ab === 'visible' && r.plain === null && r.name === 'Dismiss') || JSON.stringify(r);
});

await check('the keyboard dismisses it: Enter on the close control collapses it to nothing', async () => {
    await page.focus('#ab [data-ds-dismiss]');
    await page.keyboard.press('Enter');
    await settle(400);
    const r = await page.evaluate(() => {
        const el = document.getElementById('ab');
        return { height: el.getBoundingClientRect().height, visibility: getComputedStyle(el).visibility, state: el.dataset.dsState };
    });
    return (r.height === 0 && r.visibility === 'hidden' && r.state === 'dismissed') || JSON.stringify(r);
});

await check('remembered under its key, and the host hears one `dismiss`', async () => {
    const r = await page.evaluate(() => ({ stored: localStorage.getItem('behaviour-ab'), events: window.abDismissed }));
    return (r.stored === '1' && r.events === 1) || JSON.stringify(r);
});

await check('collapsed means gone for the keyboard too: nothing in it takes focus', async () => {
    await page.focus('#ab-box');
    const reachable = await page.evaluate(() => {
        const link = document.querySelector('#ab a[href]');
        link.focus();
        return document.activeElement === link;
    });
    return reachable === false || 'the link in a dismissed bar still takes focus';
});

await check('a button in the action slot marked data-ds-dismiss dismisses too, with no key to remember', async () => {
    await page.click('#ab-got');
    await settle(400);
    const r = await page.evaluate(() => ({
        height: document.getElementById('ab-action').getBoundingClientRect().height,
        keys: Object.keys(localStorage).filter((k) => !k.startsWith('behaviour-ab')),
    }));
    return (r.height === 0 && !r.keys.length) || JSON.stringify(r);
});

await check('with motion allowed it collapses over the dialog-leave token', async () => {
    const r = await page.evaluate(() => {
        const s = getComputedStyle(document.getElementById('ab-plain'));
        return { property: s.transitionProperty, duration: s.transitionDuration };
    });
    return (r.property.includes('grid-template-rows') && r.duration.split(',')[0].trim() === '0.15s') || JSON.stringify(r);
});

await check('with reduced motion there is no transition: it is simply gone', async () => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const duration = await page.evaluate(() => getComputedStyle(document.getElementById('ab-plain')).transitionDuration);
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    return duration === '0s' || `transition-duration ${duration}`;
});

// ---------------------------------------------------------------- batch 20: undo toast

const countdown = (id) => page.evaluate((i) => {
    const bar = document.querySelector(`#${i} [data-ds-countdown]`);
    if (!bar) return null;
    const a = bar.getAnimations()[0];
    return a ? { name: a.animationName, state: a.playState, duration: getComputedStyle(bar).animationDuration } : { name: null };
}, id);
const utLog = () => page.evaluate(() => Alpine.$data(document.getElementById('ut-box')).utLog.slice());

group('undo toast (duration, actionLabel)');

await page.evaluate(() => document.getElementById('ut-box').scrollIntoView({ block: 'center' }));
await settle(100);

await check('the countdown bar is a running CSS animation, hidden from assistive technology', async () => {
    const r = await countdown('ut-1');
    const hidden = await page.evaluate(() => document.querySelector('#ut-1 [data-ds-countdown]').getAttribute('aria-hidden'));
    return (r.name === 'ds-countdown' && r.state === 'running' && r.duration === '600s' && hidden === 'true') || JSON.stringify({ ...r, hidden });
});

await check('with an action, a duration under five seconds is raised to five (WCAG 2.2.1)', async () => {
    const r = await page.evaluate(() => document.querySelector('#ut-floor [data-ds-countdown]').style.getPropertyValue('--ds-countdown-duration').trim());
    return r === '5000ms' || r;
});

await check('the pointer over the toast pauses it, and leaving resumes it', async () => {
    await page.hover('#ut-1');
    const over = (await countdown('ut-1')).state;
    await page.mouse.move(0, 0);
    const out = (await countdown('ut-1')).state;
    return (over === 'paused' && out === 'running') || JSON.stringify({ over, out });
});

await check('focus inside pauses it: Tab reaches Undo and the time stops', async () => {
    await page.focus('#ut-1 button');
    const r = await countdown('ut-1');
    const name = await page.evaluate(() => document.activeElement.textContent.trim());
    await page.evaluate(() => document.activeElement.blur());
    return (r.state === 'paused' && name === 'Undo') || JSON.stringify({ ...r, name });
});

await check('a hidden page pauses it (visibilitychange), and a visible one resumes it', async () => {
    const hidden = await page.evaluate(() => {
        Object.defineProperty(document, 'hidden', { configurable: true, get: () => true });
        document.dispatchEvent(new Event('visibilitychange'));
        return document.getElementById('ut-1').hasAttribute('data-ds-paused');
    });
    const paused = (await countdown('ut-1')).state;
    const shown = await page.evaluate(() => {
        delete document.hidden;
        document.dispatchEvent(new Event('visibilitychange'));
        return document.getElementById('ut-1').hasAttribute('data-ds-paused');
    });
    const running = (await countdown('ut-1')).state;
    return (hidden && paused === 'paused' && !shown && running === 'running') || JSON.stringify({ hidden, paused, shown, running });
});

await check('the toast does not take focus when it appears', async () => {
    const active = await page.evaluate(() => document.activeElement?.closest('[data-ds-toast]') ?? null);
    return active === null || 'focus is inside a toast';
});

await check('the shortcut is a hint (checked while the toasts carrying it are up): a key drawn beside the action, read as words', async () => {
    const r = await page.evaluate(() => {
        const k = document.querySelector('#ut-box [data-ds-shortcut]');
        return k ? k.querySelector('[data-ds-kbd-words]')?.textContent : null;
    });
    return /Z$/.test(r ?? '') || r;
});

await check('Undo dispatches `action`, then runs dismiss: the host list drops it, and no timeout follows', async () => {
    await page.click('#ut-1 button');
    await settle(100);
    const r = await page.evaluate(() => ({ gone: !document.getElementById('ut-1'), log: Alpine.$data(document.getElementById('ut-box')).utLog.slice() }));
    return (r.gone && JSON.stringify(r.log) === JSON.stringify(['timeout plain', 'action 1'])) || JSON.stringify(r);
});

await check('the countdown ending dispatches `timeout`, then runs dismiss', async () => {
    await page.evaluate(() => document.querySelector('#ut-2 [data-ds-countdown]').getAnimations()[0].finish());
    await settle(100);
    const r = await page.evaluate(() => ({ gone: !document.getElementById('ut-2'), log: Alpine.$data(document.getElementById('ut-box')).utLog.slice(-1) }));
    return (r.gone && r.log[0] === 'timeout 2') || JSON.stringify(r);
});

await check('a toast with no time to act on (ut-plain) timed out by itself, on the real clock', async () => {
    const r = await page.evaluate(() => ({ gone: !document.getElementById('ut-plain') }));
    const log = await utLog();
    return (r.gone && log.includes('timeout plain')) || JSON.stringify({ ...r, log });
});

await check('with no dismiss the toast removes its own element', async () => {
    await page.click('#ut-self button');
    await settle(100);
    const r = await page.evaluate(() => !document.getElementById('ut-self'));
    const log = await utLog();
    return (r && log.includes('action self')) || JSON.stringify({ gone: r, log });
});

await check('pressed while the host is slow to remove it, a countdown that then ends is not a timeout', async () => {
    await page.click('#ut-slow button');
    await page.evaluate(() => document.querySelector('#ut-slow [data-ds-countdown]').getAnimations()[0].finish());
    await settle(100);
    const log = await utLog();
    return (log.includes('action slow') && !log.includes('timeout slow')) || JSON.stringify(log);
});

await check('with reduced motion the bar is not drawn and the time still runs', async () => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const r = await page.evaluate(() => {
        const bar = document.querySelector('#ut-floor [data-ds-countdown]');
        return { visibility: getComputedStyle(bar).visibility, name: bar.getAnimations()[0]?.animationName };
    });
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    return (r.visibility === 'hidden' && r.name === 'ds-countdown') || JSON.stringify(r);
});

// ---------------------------------------------------------------- batch 20: trial banner, upgrade prompt

group('trial banner, upgrade prompt');

await page.evaluate(() => {
    localStorage.removeItem('behaviour-tb');
    document.getElementById('b20-box').scrollIntoView({ block: 'start' });
});
await settle(100);

await check('the bar is the announcement bar: a region named Trial, warning with two days left', async () => {
    const r = await page.evaluate(() => {
        const el = document.getElementById('tb-bar');
        return { role: el.getAttribute('role'), label: el.getAttribute('aria-label'), state: el.dataset.dsTrial, text: el.textContent.replace(/\s+/g, ' ').trim() };
    });
    return (r.role === 'region' && r.label === 'Trial' && r.state === 'days' && r.text.startsWith('Your trial ends in 2 days.')) || JSON.stringify(r);
});

await check('the ring is hidden from assistive technology: the sentence carries the time', async () => {
    const r = await page.evaluate(() => document.querySelector('#tb-bar [role=progressbar]').closest('[aria-hidden=true]') !== null);
    return r || 'the ring is exposed';
});

await check('the card\'s ✕ shows once the script runs; pressed, it collapses, remembers the key and dispatches dismiss', async () => {
    const visible = await page.evaluate(() => getComputedStyle(document.querySelector('#tb-card [data-ds-dismiss]')).visibility);
    await page.click('#tb-card [data-ds-dismiss]');
    await settle(400);
    const r = await page.evaluate(() => ({
        height: document.getElementById('tb-card').getBoundingClientRect().height,
        stored: localStorage.getItem('behaviour-tb'),
        events: window.tbDismissed,
    }));
    return (visible === 'visible' && r.height === 0 && r.stored === '1' && r.events === 1) || JSON.stringify({ visible, ...r });
});

await check('the upgrade prompt is a region named by its headline, in the at-the-limit state', async () => {
    const r = await page.evaluate(() => {
        const el = document.getElementById('up');
        return { tag: el.tagName, name: document.getElementById(el.getAttribute('aria-labelledby'))?.textContent, meter: el.querySelector('[role=meter]')?.getAttribute('aria-valuetext') };
    });
    return (r.tag === 'SECTION' && r.name === 'You have reached your limit' && r.meter === '10 of 10') || JSON.stringify(r);
});

await check('its ✕ is a plain handler: it dispatches dismiss and removes the prompt', async () => {
    await page.click('#up [aria-label=Dismiss]');
    const r = await page.evaluate(() => ({ gone: !document.getElementById('up'), events: window.upDismissed }));
    return (r.gone && r.events === 1) || JSON.stringify(r);
});

// ---------------------------------------------------------------- batch 20: checklist

group('checklist');

await check('counted from its items: 1 of 3 done, the optional one left out; a progressbar named by the title', async () => {
    const r = await page.evaluate(() => {
        const el = document.getElementById('cl');
        const bar = el.querySelector('[role=progressbar]');
        return { sub: el.querySelector('h2 + p')?.textContent.trim(), name: bar.getAttribute('aria-label'), now: bar.getAttribute('aria-valuenow'), max: bar.getAttribute('aria-valuemax') };
    });
    return (r.sub === '1 of 3 done' && r.name === 'Get set up' && r.now === '1' && r.max === '3') || JSON.stringify(r);
});

await check('the first item not done is open on first paint, and only that one', async () => {
    const r = await page.evaluate(() => [...document.querySelectorAll('#cl details')].map((d) => d.open));
    return JSON.stringify(r) === JSON.stringify([false, true, false]) || JSON.stringify(r);
});

await check('each state is in words before the label', async () => {
    const r = await page.evaluate(() => [...document.querySelectorAll('#cl li')].map((li) => li.querySelector('.sr-only')?.textContent.trim()));
    return JSON.stringify(r) === JSON.stringify(['Done:', 'Not done:', 'Not done:', 'Not done:']) || JSON.stringify(r);
});

await check('the keyboard opens another item and the open one closes (one shared name)', async () => {
    await page.focus('#cl li:nth-child(3) summary');
    await page.keyboard.press('Enter');
    await settle(100);
    const r = await page.evaluate(() => [...document.querySelectorAll('#cl details')].map((d) => d.open));
    return JSON.stringify(r) === JSON.stringify([false, false, true]) || JSON.stringify(r);
});

await check('complete: the Dismiss button puts the list away for good and dispatches dismiss', async () => {
    await page.evaluate(() => localStorage.removeItem('behaviour-cl'));
    const text = await page.evaluate(() => document.querySelector('#cl-done').textContent.includes('You are all set.'));
    await page.click('#cl-done [data-ds-dismiss]');
    await settle(400);
    const r = await page.evaluate(() => ({
        height: document.getElementById('cl-done').getBoundingClientRect().height,
        stored: localStorage.getItem('behaviour-cl'),
        events: window.clDismissed,
    }));
    return (text && r.height === 0 && r.stored === '1' && r.events === 1) || JSON.stringify({ text, ...r });
});

// ---------------------------------------------------------------- batch 20: skeleton swap, loader, shimmer

group('skeleton swap, loader, shimmer');

const swapState = () => page.evaluate(() => {
    const el = document.getElementById('sw');
    const face = (s) => getComputedStyle(el.querySelector(s)).visibility;
    return { busy: el.getAttribute('aria-busy'), placeholder: face('[data-ds-skeleton-placeholder]'), content: face('[data-ds-skeleton-content]') };
});

await check('loading: aria-busy, the placeholder shown and hidden from assistive technology, the content unreachable', async () => {
    const r = await swapState();
    const focusable = await page.evaluate(() => {
        document.getElementById('sw-link').focus();
        return document.activeElement.id === 'sw-link';
    });
    const hidden = await page.evaluate(() => document.querySelector('#sw [data-ds-skeleton-placeholder]').getAttribute('aria-hidden'));
    return (r.busy === 'true' && r.placeholder === 'visible' && r.content === 'hidden' && !focusable && hidden === 'true') || JSON.stringify({ ...r, focusable, hidden });
});

await check('both faces share one cell, so the box keeps its height across the swap', async () => {
    const before = await page.evaluate(() => document.getElementById('sw').getBoundingClientRect().height);
    await page.evaluate(() => window.dispatchEvent(new CustomEvent('b20-ready')));
    await settle(400);
    const after = await page.evaluate(() => document.getElementById('sw').getBoundingClientRect().height);
    return before === after || `${before} → ${after}`;
});

await check('the event removes aria-busy, and the content fades in and can be reached', async () => {
    const r = await swapState();
    const focusable = await page.evaluate(() => {
        document.getElementById('sw-link').focus();
        return document.activeElement.id === 'sw-link';
    });
    return (r.busy === null && r.placeholder === 'hidden' && r.content === 'visible' && focusable) || JSON.stringify({ ...r, focusable });
});

await check('aria-busy set again (as wire:loading.attr does) brings the placeholder back', async () => {
    await page.evaluate(() => document.getElementById('sw').setAttribute('aria-busy', 'true'));
    await settle(400);
    const r = await swapState();
    return (r.placeholder === 'visible' && r.content === 'hidden') || JSON.stringify(r);
});

await check('the crossfade runs on the dialog-enter token, and at once under reduced motion', async () => {
    const motion = await page.evaluate(() => getComputedStyle(document.querySelector('#sw [data-ds-skeleton-content]')).transitionDuration);
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const reduced = await page.evaluate(() => getComputedStyle(document.querySelector('#sw [data-ds-skeleton-content]')).transitionDuration);
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    return (motion.split(',')[0].trim() === '0.2s' && reduced === '0s') || JSON.stringify({ motion, reduced });
});

await check('each loader is a status with its words, and moves with motion allowed', async () => {
    const r = await page.evaluate(() => ['spinner', 'dots', 'bars', 'pulse', 'morph'].map((v) => {
        const el = document.getElementById(`ld-${v}`);
        return [el.getAttribute('role'), el.querySelector('.sr-only').textContent, el.getAnimations({ subtree: true }).length > 0];
    }));
    const ok = r.every(([role, , moving]) => role === 'status' && moving) && r[4][1] === 'Rebuilding' && r[0][1] === 'Loading';
    return ok || JSON.stringify(r);
});

await check('with reduced motion nothing in a loader moves, and each still form is drawn', async () => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const r = await page.evaluate(() => ({
        moving: ['spinner', 'dots', 'bars', 'pulse', 'morph'].filter((v) => document.getElementById(`ld-${v}`).getAnimations({ subtree: true }).length),
        ring: getComputedStyle(document.querySelector('#ld-spinner circle')).display,
        arc: getComputedStyle(document.querySelector('#ld-spinner path')).display,
        shapes: getComputedStyle(document.querySelector('#ld-morph [aria-hidden] > span:last-child')).display,
        dots: [...document.querySelectorAll('#ld-dots [aria-hidden] > span')].map((d) => getComputedStyle(d).opacity),
    }));
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    return (!r.moving.length && r.ring !== 'none' && r.arc === 'none' && r.shapes === 'flex' && r.dots.join() === '0.3,0.6,1') || JSON.stringify(r);
});

await check('the shimmer sweeps clipped text with motion, and is the muted colour, still, without', async () => {
    const motion = await page.evaluate(() => {
        const s = getComputedStyle(document.getElementById('sh'));
        return { clip: s.backgroundClip || s.webkitBackgroundClip, color: s.color, name: s.animationName };
    });
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const still = await page.evaluate(() => {
        const s = getComputedStyle(document.getElementById('sh'));
        return { color: s.color, name: s.animationName };
    });
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    const transparent = (c) => c === 'rgba(0, 0, 0, 0)' || c === 'transparent';
    return (motion.clip === 'text' && transparent(motion.color) && motion.name === 'ds-shimmer-text' && still.name === 'none' && !transparent(still.color)) || JSON.stringify({ motion, still });
});

// ---------------------------------------------------------------- confirm button

const cbAsk = (id) => `[data-ds-confirm]:has(#${id}) [data-ds-confirm-ask]`;
const cbTrigger = (id) => `[data-ds-confirm]:has(#${id}) [data-ds-confirm-trigger]`;
const isActive = (selector) => page.evaluate((s) => document.activeElement === document.querySelector(s), selector);

group('confirm button (dsConfirm)');

await page.evaluate(() => document.getElementById('cb-form').scrollIntoView({ block: 'center' }));
await settle(100);

await check('at rest: the button alone, and the confirm control not on screen to press', async () => {
    const r = await page.evaluate(([ask, trigger]) => ({
        ask: getComputedStyle(document.querySelector(ask)).display,
        trigger: getComputedStyle(document.querySelector(trigger)).display,
        control: document.getElementById('cb').getClientRects().length,
        type: document.querySelector(trigger).type,
    }), [cbAsk('cb'), cbTrigger('cb')]);
    return (r.ask === 'none' && r.trigger !== 'none' && r.control === 0 && r.type === 'button') || JSON.stringify(r);
});

let cbEdge = null;
let cbHeight = null;
await check('a press asks in place: the question, focus on Cancel, and the question said aloud', async () => {
    const before = await page.evaluate(() => {
        const r = document.querySelector('[data-ds-confirm]:has(#cb)').getBoundingClientRect();
        return { right: r.right, height: r.height };
    });
    cbEdge = before.right;
    cbHeight = before.height;
    await page.click(cbTrigger('cb'));
    await settle(250);
    const r = await page.evaluate(() => ({
        focus: document.activeElement?.textContent.trim(),
        live: document.querySelector('[data-ds-confirm]:has(#cb) [aria-live]').textContent,
        shown: document.getElementById('cb').getClientRects().length > 0,
    }));
    return (r.focus === 'Cancel' && r.live === 'Delete this report?' && r.shown) || JSON.stringify(r);
});

await check('in an end-aligned row it grows into the free space: its end edge and its height stay put', async () => {
    const r = await page.evaluate(() => {
        const b = document.querySelector('[data-ds-confirm]:has(#cb)').getBoundingClientRect();
        return { right: b.right, height: b.height, width: b.width };
    });
    return (Math.abs(r.right - cbEdge) < 0.5 && Math.abs(r.height - cbHeight) < 0.5) || `${JSON.stringify(r)} vs right ${cbEdge}, height ${cbHeight}`;
});

await check('Escape puts it back, gives focus to the button, and dispatches `cancel`', async () => {
    await page.keyboard.press('Escape');
    await settle(150);
    const shown = await shownAt(cbAsk('cb'));
    if (shown) return 'still asking';
    const cancelled = await page.evaluate(() => window.cbCancelled);
    return ((await isActive(cbTrigger('cb'))) && cancelled === 1) || `focus on ${await active()}, ${cancelled} cancel events`;
});

await check('Cancel does the same', async () => {
    await page.click(cbTrigger('cb'));
    await settle(200);
    await page.keyboard.press('Enter');
    await settle(150);
    if (await shownAt(cbAsk('cb'))) return 'still asking';
    const cancelled = await page.evaluate(() => window.cbCancelled);
    return ((await isActive(cbTrigger('cb'))) && cancelled === 2) || `focus on ${await active()}, ${cancelled} cancel events`;
});

await check('confirming dispatches `confirm` and submits the form, with its own name and value, once', async () => {
    await page.click(cbTrigger('cb'));
    await settle(200);
    await page.click('#cb');
    await settle(200);
    const r = await page.evaluate(() => ({ sent: window.cbSent, confirmed: window.cbConfirmed, cancelled: window.cbCancelled }));
    return (JSON.stringify(r.sent) === '["intent=delete"]' && r.confirmed === 1 && r.cancelled === 2) || JSON.stringify(r);
});

await check('and without `loading` it is back at rest, focus on the button', async () => {
    const shown = await shownAt(cbAsk('cb'));
    return (!shown && (await isActive(cbTrigger('cb')))) || `asking ${shown}, focus on ${await active()}`;
});

await check('`timeout`: left alone, it puts itself away, says `cancel`, and moves no focus', async () => {
    await page.click(cbTrigger('cb-busy'));
    await settle(150);
    await page.click('#cb-away');
    await page.mouse.move(2, 2);
    await settle(1300);
    const r = await page.evaluate(() => ({ cancelled: window.cbBusyCancelled, focus: document.activeElement?.id }));
    const shown = await shownAt(cbAsk('cb-busy'));
    return (!shown && r.cancelled === 1 && r.focus === 'cb-away') || `asking ${shown}, ${JSON.stringify(r)}`;
});

await check('`timeout` waits while focus is inside it', async () => {
    await page.click(cbTrigger('cb-busy'));
    await settle(150);
    await page.mouse.move(2, 2);
    await settle(1300);
    const shown = await shownAt(cbAsk('cb-busy'));
    return shown || 'it timed out under focus';
});

await check('`timeout` waits while the pointer is over it, and runs again once both have left', async () => {
    const box = await page.locator(cbAsk('cb-busy')).boundingBox();
    await page.mouse.move(box.x + 4, box.y + box.height / 2);
    await page.evaluate(() => document.getElementById('cb-away').focus());
    await settle(1300);
    const held = await shownAt(cbAsk('cb-busy'));
    await page.mouse.move(2, 2);
    await settle(1300);
    const after = await shownAt(cbAsk('cb-busy'));
    return (held && !after) || `under the pointer: ${held ? 'asking' : 'gone'}; after: ${after ? 'still asking' : 'gone'}`;
});

await check('the confirm control carries the host @click; the first press never runs it', async () => {
    const before = await page.evaluate(() => window.cbClicks ?? 0);
    await page.click(cbTrigger('cb-busy'));
    await settle(150);
    const afterAsk = await page.evaluate(() => window.cbClicks ?? 0);
    await page.click('#cb-busy');
    await settle(100);
    const afterConfirm = await page.evaluate(() => window.cbClicks ?? 0);
    return (before === 0 && afterAsk === 0 && afterConfirm === 1) || `clicks: ${before} at rest, ${afterAsk} after asking, ${afterConfirm} after confirming`;
});

await check('`loading`: a spinner, aria-busy, Cancel disabled, and a second press goes nowhere', async () => {
    await page.click('#cb-busy', { force: true });
    await settle(100);
    const r = await page.evaluate(() => {
        const control = document.getElementById('cb-busy');
        return {
            clicks: window.cbClicks,
            busy: control.getAttribute('aria-busy'),
            spinner: getComputedStyle(control.querySelector('svg')).display,
            cancel: document.querySelector('[data-ds-confirm]:has(#cb-busy) [data-ds-confirm-cancel]').disabled,
        };
    });
    return (r.clicks === 1 && r.busy === 'true' && r.spinner !== 'none' && r.cancel) || JSON.stringify(r);
});

await check('`loading`: neither Escape nor the timeout puts it back while it works', async () => {
    await page.focus('#cb-busy');
    await page.keyboard.press('Escape');
    await page.mouse.move(2, 2);
    await page.click('#cb-away');
    await settle(1300);
    return (await shownAt(cbAsk('cb-busy'))) || 'it went back to rest mid-action';
});

await check('a page restored from the back-forward cache comes back at rest', async () => {
    await page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })));
    await settle(100);
    const r = await page.evaluate(() => document.getElementById('cb-busy').getAttribute('aria-busy'));
    const shown = await shownAt(cbAsk('cb-busy'));
    return (!shown && r === null) || `asking ${shown}, aria-busy ${r}`;
});

await check('Escape at rest is not swallowed: the host around it still hears it', async () => {
    const before = Number(await page.textContent('#cb-outer-escapes'));
    await page.focus(cbTrigger('cb-busy'));
    await page.keyboard.press('Escape');
    const after = Number(await page.textContent('#cb-outer-escapes'));
    return after === before + 1 || `the host heard ${after - before} of one Escape`;
});

await check('timeout 0 never times out', async () => {
    await page.click(cbTrigger('cb-still'));
    await page.click('#cb-away');
    await page.mouse.move(2, 2);
    await settle(5300);
    const shown = await shownAt(cbAsk('cb-still'));
    await page.focus('#cb-still');
    await page.keyboard.press('Escape');
    return shown || 'it timed out';
});

await check('with reduced motion the question appears at once', async () => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.click(cbTrigger('cb-still'));
    await settle(30);
    const r = await page.evaluate((s) => {
        const st = getComputedStyle(document.querySelector(s));
        return { duration: st.transitionDuration, opacity: st.opacity };
    }, cbAsk('cb-still'));
    await page.keyboard.press('Escape');
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    return (r.duration === '0s' && r.opacity === '1') || JSON.stringify(r);
});

// ---------------------------------------------------------------- hold button

const rest = (id) => page.evaluate((i) => document.getElementById(i).style.getPropertyValue('--ds-hold-rest') || '100%', id);
const holdOn = async (id, ms) => {
    const box = await page.locator(`#${id}`).boundingBox();
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
    await page.mouse.down();
    await settle(ms);
    await page.mouse.up();
};
const armedText = (id) => page.evaluate((i) => document.querySelector(`span:has(> #${i}) > [aria-live]`).textContent, id);

group('hold button (dsHold)');

await page.evaluate(() => document.getElementById('hb-form').scrollIntoView({ block: 'center' }));
await settle(100);

await check('rendered type=button, named by its instruction', async () => {
    const r = await page.evaluate(() => {
        const b = document.getElementById('hb');
        return { type: b.type, name: b.innerText.split('\n')[0].trim() };
    });
    return (r.type === 'button' && r.name === 'Hold to delete') || JSON.stringify(r);
});

await check('let go early: nothing happens, and it rewinds', async () => {
    await holdOn('hb', 500);
    const mid = await rest('hb');
    await settle(500);
    const r = await page.evaluate(() => ({ sent: window.hbSent, confirmed: window.hbConfirmed }));
    const after = await rest('hb');
    return (!r.sent && !r.confirmed && parseFloat(mid) < 100 && after === '100.00%') || `${JSON.stringify(r)}, rest ${mid} then ${after}`;
});

await check('two quick clicks of a mouse do nothing', async () => {
    await page.click('#hb');
    await page.click('#hb');
    await settle(300);
    const r = await page.evaluate(() => ({ sent: window.hbSent, confirmed: window.hbConfirmed }));
    return (!r.sent && !r.confirmed) || JSON.stringify(r);
});

await check('sliding off the button while holding rewinds it', async () => {
    const box = await page.locator('#hb').boundingBox();
    await page.mouse.move(box.x + 10, box.y + box.height / 2);
    await page.mouse.down();
    await settle(400);
    await page.mouse.move(box.x + 10, box.y + box.height + 40, { steps: 3 });
    await settle(1400);
    await page.mouse.up();
    await settle(100);
    const r = await page.evaluate(() => ({ sent: window.hbSent, confirmed: window.hbConfirmed }));
    return (!r.sent && !r.confirmed && (await rest('hb')) === '100.00%') || `${JSON.stringify(r)}, rest ${await rest('hb')}`;
});

await check('held for the duration: `confirm`, then the form submits with its name and value, once', async () => {
    await holdOn('hb', 1800);
    await settle(150);
    const r = await page.evaluate(() => ({ sent: window.hbSent, confirmed: window.hbConfirmed, type: document.getElementById('hb').type }));
    return (JSON.stringify(r.sent) === '["intent=delete"]' && r.confirmed === 1 && r.type === 'button') || JSON.stringify(r);
});

await check('a submitted one stays full and refuses another hold until the page comes back', async () => {
    const full = await rest('hb');
    await holdOn('hb', 1800);
    const sent = await page.evaluate(() => window.hbSent.length);
    await page.evaluate(() => window.dispatchEvent(new PageTransitionEvent('pageshow', { persisted: true })));
    await settle(50);
    const restored = await rest('hb');
    return (full === '0.00%' && sent === 1 && restored === '100.00%') || `full ${full}, sent ${sent}, restored ${restored}`;
});

await check('the host @click runs on confirmation only', async () => {
    await page.click('#hb-quick');
    await settle(200);
    const quick = await page.evaluate(() => window.hbClicks ?? 0);
    await holdOn('hb-quick', 900);
    await settle(100);
    const held = await page.evaluate(() => ({ clicks: window.hbClicks, confirmed: window.hbQuickConfirmed }));
    return (quick === 0 && held.clicks === 1 && held.confirmed === 1) || `after a click ${quick}; after a hold ${JSON.stringify(held)}`;
});

await check('Space held for the duration confirms', async () => {
    await settle(300);
    await page.focus('#hb-quick');
    await page.keyboard.down(' ');
    await settle(900);
    await page.keyboard.up(' ');
    await settle(100);
    const r = await page.evaluate(() => ({ clicks: window.hbClicks, confirmed: window.hbQuickConfirmed }));
    return (r.clicks === 2 && r.confirmed === 2) || JSON.stringify(r);
});

await check('a key pressed and let go early arms it: the words change, and are said aloud', async () => {
    await settle(300);
    await page.keyboard.press('Enter');
    await settle(100);
    const r = await page.evaluate(() => {
        const faces = [...document.querySelectorAll('#hb-quick > .grid > span')];
        return { shown: faces.find((f) => getComputedStyle(f).visibility === 'visible')?.textContent, clicks: window.hbClicks };
    });
    const said = await armedText('hb-quick');
    return (r.shown === 'Press again to confirm' && said === 'Press again to confirm' && r.clicks === 2) || `${JSON.stringify(r)}, said ${JSON.stringify(said)}`;
});

await check('the next press confirms', async () => {
    await page.keyboard.press('Enter');
    await settle(100);
    const r = await page.evaluate(() => ({ clicks: window.hbClicks, confirmed: window.hbQuickConfirmed }));
    const said = await armedText('hb-quick');
    return (r.clicks === 3 && r.confirmed === 3 && said === '') || `${JSON.stringify(r)}, said ${JSON.stringify(said)}`;
});

await check('Escape disarms, and so does focus leaving', async () => {
    await settle(300);
    await page.keyboard.press(' ');
    await page.keyboard.press('Escape');
    await page.keyboard.press(' ');
    await settle(100);
    const afterEscape = await page.evaluate(() => window.hbClicks);
    await page.keyboard.press('Tab');
    await page.focus('#hb-quick');
    await page.keyboard.press(' ');
    await settle(100);
    const afterBlur = await page.evaluate(() => window.hbClicks);
    await page.keyboard.press('Escape');
    return (afterEscape === 3 && afterBlur === 3) || `clicks after Escape ${afterEscape}, after focus left ${afterBlur}`;
});

await check('assistive technology: a click no press began arms it, and the next one confirms', async () => {
    await page.evaluate(() => document.getElementById('hb-quick').click());
    await settle(50);
    const armed = await armedText('hb-quick');
    const once = await page.evaluate(() => window.hbClicks);
    await page.evaluate(() => document.getElementById('hb-quick').click());
    await settle(100);
    const twice = await page.evaluate(() => window.hbClicks);
    return (armed === 'Press again to confirm' && once === 3 && twice === 4) || `armed ${JSON.stringify(armed)}, clicks ${once} then ${twice}`;
});

await check('a form that would refuse the submit: nothing confirmed, and the browser says why', async () => {
    await holdOn('hb-invalid', 700);
    await settle(100);
    const r = await page.evaluate(() => ({
        sent: window.hbRequiredSent ?? false,
        confirmed: window.hbInvalidConfirmed ?? false,
        focus: document.activeElement?.id,
    }));
    return (!r.sent && !r.confirmed && r.focus === 'hb-required') || JSON.stringify(r);
});

// Every value the fill is given is recorded in the page as it is written,
// rather than sampled every 40 ms from here: on a loaded machine ten samples
// could all land in one quarter, and the check failed with nothing wrong.
await check('with reduced motion the fill moves in quarters, not a sweep', async () => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const box = await page.locator('#hb-quick').boundingBox();
    await settle(300);
    await page.evaluate(() => {
        const button = document.getElementById('hb-quick');
        const seen = window.hbRest = [];
        window.hbRestWatch = new MutationObserver(() => seen.push(button.style.getPropertyValue('--ds-hold-rest') || '100%'));
        window.hbRestWatch.observe(button, { attributes: true, attributeFilter: ['style'] });
    });
    await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
    await page.mouse.down();
    // Held until the fill has taken two steps, whenever that is.
    await page.waitForFunction(() => new Set(window.hbRest.filter((v) => v !== '100.00%')).size >= 2, null, { timeout: 5000 }).catch(() => {});
    await page.mouse.up();
    await page.waitForFunction(() => document.getElementById('hb-quick').style.getPropertyValue('--ds-hold-rest') === '100.00%', null, { timeout: 3000 }).catch(() => {});
    const seen = await page.evaluate(() => { window.hbRestWatch.disconnect(); return [...new Set(window.hbRest)]; });
    const after = await rest('hb-quick');
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    const allowed = ['100.00%', '75.00%', '50.00%', '25.00%', '0.00%', '100%'];
    const odd = seen.filter((v) => !allowed.includes(v));
    const steps = seen.filter((v) => v !== '100.00%' && v !== '100%');
    return (!odd.length && steps.length >= 2 && after === '100.00%') || `values ${seen.join(', ')}, then ${after}`;
});

// ---------------------------------------------------------------- confirm popover

const cpPanel = (trigger) => `[data-ds-popover]:has(#${trigger}) [data-ds-popover-panel]`;
const cpShown = (trigger) => shownAt(cpPanel(trigger));

group('confirm popover (dsConfirmDialog, on dsPopover)');

await page.evaluate(() => document.getElementById('cp-form').scrollIntoView({ block: 'center' }));
await settle(100);

await check('an alertdialog, named by its title and described by its consequence', async () => {
    const r = await page.evaluate((p) => {
        const panel = document.querySelector(p);
        const text = (attr) => document.getElementById(panel.getAttribute(attr))?.textContent.trim();
        return { role: panel.getAttribute('role'), name: text('aria-labelledby'), description: text('aria-describedby'), modal: panel.getAttribute('aria-modal') };
    }, cpPanel('cp-trigger'));
    return (r.role === 'alertdialog' && r.name === 'Delete this report?' && r.description === 'Its 12 runs go with it.' && r.modal === null) || JSON.stringify(r);
});

await check('opening puts focus on Cancel, the safe choice', async () => {
    await page.click('#cp-trigger');
    await settle(250);
    if (!(await cpShown('cp-trigger'))) return 'did not open';
    return (await page.evaluate(() => document.activeElement?.textContent.trim())) === 'Cancel' || `focus on ${await active()}`;
});

await check('Escape closes it, dispatches `cancel`, and gives focus back to the trigger', async () => {
    await page.keyboard.press('Escape');
    await settle(250);
    const r = await page.evaluate(() => ({ cancelled: window.cpCancelled, confirmed: window.cpConfirmed }));
    if (await cpShown('cp-trigger')) return 'still open';
    return (r.cancelled === 1 && !r.confirmed && (await active()) === 'cp-trigger') || `${JSON.stringify(r)}, focus on ${await active()}`;
});

await check('a press outside cancels too', async () => {
    await page.click('#cp-trigger');
    await settle(250);
    await page.click('#cp-away');
    await settle(250);
    const cancelled = await page.evaluate(() => window.cpCancelled);
    return (!(await cpShown('cp-trigger')) && cancelled === 2) || `cancel events ${cancelled}`;
});

await check('Cancel cancels, focus back to the trigger', async () => {
    await page.click('#cp-trigger');
    await settle(250);
    await page.keyboard.press('Enter');
    await settle(250);
    const cancelled = await page.evaluate(() => window.cpCancelled);
    return (!(await cpShown('cp-trigger')) && cancelled === 3 && (await active()) === 'cp-trigger') || `cancel events ${cancelled}, focus on ${await active()}`;
});

await check('confirming dispatches `confirm`, submits with its name and value, and closes without a `cancel`', async () => {
    await page.click('#cp-trigger');
    await settle(250);
    await page.click('#cp');
    await settle(250);
    const r = await page.evaluate(() => ({ sent: window.cpSent, confirmed: window.cpConfirmed, cancelled: window.cpCancelled }));
    if (await cpShown('cp-trigger')) return 'still open';
    return (JSON.stringify(r.sent) === '["intent=delete"]' && r.confirmed === 1 && r.cancelled === 3 && (await active()) === 'cp-trigger')
        || `${JSON.stringify(r)}, focus on ${await active()}`;
});

await check('type to confirm: focus in the field, and the confirm control disabled', async () => {
    await page.click('#cp-typed-trigger');
    await settle(250);
    const r = await page.evaluate(() => ({
        focus: document.activeElement?.matches('[data-ds-confirm-field]'),
        disabled: document.getElementById('cp-typed').disabled,
        name: document.activeElement?.name,
        label: document.activeElement?.labels?.[0]?.textContent.replace(/\s+/g, ' ').trim(),
    }));
    return (r.focus && r.disabled && !r.name && r.label === 'Type acme-prod to confirm') || JSON.stringify(r);
});

await check('the wrong case, or a near miss, keeps it disabled; Enter then submits nothing at all', async () => {
    await page.keyboard.type('Acme-prod');
    const wrongCase = await page.evaluate(() => document.getElementById('cp-typed').disabled);
    await page.keyboard.press('Enter');
    await settle(100);
    const sent = await page.evaluate(() => window.cpSent.length);
    await page.fill('[data-ds-popover]:has(#cp-typed-trigger) [data-ds-confirm-field]', 'acme-pro');
    const nearMiss = await page.evaluate(() => document.getElementById('cp-typed').disabled);
    return (wrongCase && nearMiss && sent === 1) || `wrong case disabled ${wrongCase}, near miss disabled ${nearMiss}, sent ${sent}`;
});

await check('the exact text enables it, and Enter confirms', async () => {
    await page.keyboard.type('d');
    const enabled = await page.evaluate(() => !document.getElementById('cp-typed').disabled);
    await page.keyboard.press('Enter');
    await settle(250);
    const sent = await page.evaluate(() => window.cpSent);
    return (enabled && JSON.stringify(sent) === '["intent=delete","intent=delete-project"]' && !(await cpShown('cp-typed-trigger')))
        || `enabled ${enabled}, sent ${JSON.stringify(sent)}`;
});

await check('opened again, it starts afresh: the field empty, the control disabled', async () => {
    await page.click('#cp-typed-trigger');
    await settle(250);
    const r = await page.evaluate(() => ({
        value: document.querySelector('[data-ds-popover]:has(#cp-typed-trigger) [data-ds-confirm-field]').value,
        disabled: document.getElementById('cp-typed').disabled,
    }));
    await page.keyboard.press('Escape');
    await settle(250);
    return (r.value === '' && r.disabled) || JSON.stringify(r);
});

await check('strict off: letter case and the spaces around it do not matter', async () => {
    await page.click('#cp-loose-trigger');
    await settle(250);
    await page.keyboard.type('  lEAVE ');
    const enabled = await page.evaluate(() => !document.getElementById('cp-loose').disabled);
    await page.keyboard.press('Enter');
    await settle(250);
    const confirmed = await page.evaluate(() => window.cpLooseConfirmed);
    return (enabled && confirmed === 1) || `enabled ${enabled}, confirmed ${confirmed}`;
});

await check('`loading`: it stays open with a spinner, and a second press goes nowhere', async () => {
    await page.click('#cp-busy-trigger');
    await settle(250);
    await page.click('#cp-busy');
    await page.click('#cp-busy', { force: true });
    await settle(100);
    const r = await page.evaluate(() => ({
        clicks: window.cpBusyClicks,
        busy: document.getElementById('cp-busy').getAttribute('aria-busy'),
        spinner: getComputedStyle(document.querySelector('#cp-busy svg')).display,
    }));
    const open = await cpShown('cp-busy-trigger');
    await page.keyboard.press('Escape');
    await settle(250);
    return (open && r.clicks === 1 && r.busy === 'true' && r.spinner !== 'none') || `${JSON.stringify(r)}, open ${open}`;
});

await check('closed, the busy state is gone', async () => {
    await page.click('#cp-busy-trigger');
    await settle(250);
    const busy = await page.evaluate(() => document.getElementById('cp-busy').getAttribute('aria-busy'));
    await page.keyboard.press('Escape');
    await settle(250);
    return busy === null || `aria-busy ${busy}`;
});

// ---------------------------------------------------------------- overlay edges

/*
  Whether an overlay collides with the viewport, ENFORCED for every overlay,
  all of them placed by x-ds-anchor. Until batch 06 the five that predate it
  were only REPORTED here, as "runs N px below the fold", because each took
  a placement and trusted it. Each is now opened at the bottom right of the
  window, inside a box with overflow hidden, and must come back wholly on
  screen (less the anchor's 8px margin), flipped away from the edge, and
  painted rather than clipped.

  Run from a bottom-of-the-window start, not the floor this page happens to
  have: the trigger is scrolled to the bottom edge, which any element deep in
  the page can reach.
*/
group('overlay edges, enforced (every overlay, on x-ds-anchor)');

const pressEscape = async () => {
    await page.keyboard.press('Escape');
};

/*
  Each entry: the trigger, the panel, how to open and close it, and the side
  it must have flipped to. `trigger` is also the reference the panel is
  measured against unless `reference` names another.
*/
const anchored = [
    {
        name: 'popover', trigger: '#pop-edge-trigger', panel: '#pop-edge',
        open: () => page.click('#pop-edge-trigger'), close: pressEscape,
    },
    {
        name: 'confirm popover', trigger: '#cp-edge-trigger', panel: '[data-ds-popover]:has(#cp-edge-trigger) [data-ds-popover-panel]',
        open: () => page.click('#cp-edge-trigger'), close: pressEscape,
    },
    {
        name: 'hover card', trigger: '#hc-edge-trigger', panel: '#hc-edge',
        open: () => page.hover('#hc-edge-trigger'),
        close: async () => {
            await page.keyboard.press('Escape');
            await page.mouse.move(5, 5);
        },
    },
    {
        name: 'dropdown', trigger: '#dd-edge-trigger', panel: '#dd-edge [role=menu]',
        open: () => page.click('#dd-edge-trigger'), close: pressEscape,
    },
    {
        name: 'select', trigger: '#sel-edge', panel: '#sel-edge-listbox',
        open: () => page.click('#sel-edge'), close: pressEscape,
    },
    {
        name: 'combobox', trigger: '#cb-edge', panel: '#cb-edge-listbox',
        open: () => page.click('#cb-edge'), close: pressEscape,
    },
    {
        name: 'date picker', trigger: '#dp-edge', panel: '[x-data]:has(> #dp-edge) [role=dialog]',
        open: () => page.click('#dp-edge'), close: pressEscape,
    },
    {
        name: 'date picker with presets', trigger: '#dpn-edge', panel: '[x-data]:has(> #dpn-edge) [role=dialog]',
        open: () => page.click('#dpn-edge'), close: pressEscape,
    },
    {
        name: 'tooltip', trigger: '#tt-edge-trigger', panel: '[data-ds-tooltip]:has(#tt-edge-trigger) [role=tooltip]',
        open: () => page.hover('#tt-edge-trigger'),
        close: async () => {
            await page.keyboard.press('Escape');
            await page.mouse.move(5, 5);
        },
    },
];

/*
  The other half: with room, an overlay moved onto the anchor must land where
  its absolute classes put it in 1.x, so nothing a reader sees has moved. The
  panel is measured as placed, then again with the anchor's inline placement
  taken off, in the same frame. Half a pixel is the anchor's rounding to whole
  device pixels.
*/
const roomy = [
    { name: 'dropdown', trigger: '#menu-trigger', panel: '[data-ds-dropdown]:has(#menu-trigger) [role=menu]' },
    { name: 'select', trigger: '#plan', panel: '#plan-listbox' },
    { name: 'combobox', trigger: '#tags', panel: '#tags-listbox' },
    { name: 'date picker', trigger: '#period', panel: '[x-data]:has(> #period) [role=dialog]' },
    { name: 'date picker with confirm', trigger: '#dpc', panel: '[x-data]:has(> #dpc) [role=dialog]' },
    {
        name: 'tooltip', trigger: '#tip-trigger', panel: '[data-ds-tooltip]:has(#tip-trigger) [role=tooltip]',
        open: () => page.focus('#tip-trigger'), close: pressEscape,
    },
];

const PLACED = ['position', 'left', 'top', 'right', 'bottom', 'margin', 'translate', 'width', 'maxHeight', 'overflowY'];

for (const { name, trigger, panel, open, close } of roomy) {
    await check(`${name}: with room, it opens exactly where its fallback classes put it`, async () => {
        await page.evaluate((s) => document.querySelector(s).scrollIntoView({ block: 'center' }), trigger);
        await settle(150);
        await (open ? open() : page.click(trigger));
        await settle(400);
        const r = await page.evaluate(([p, props]) => {
            const el = document.querySelector(p);
            const placed = el.getBoundingClientRect();
            const style = el.getAttribute('style');
            for (const prop of props) el.style[prop] = '';
            const fallback = el.getBoundingClientRect();
            el.setAttribute('style', style);
            return {
                anchored: el.style.position === 'fixed',
                off: Math.max(...['left', 'top', 'width', 'height'].map((k) => Math.abs(placed[k] - fallback[k]))),
            };
        }, [panel, PLACED]);
        await (close ? close() : pressEscape());
        await settle(250);
        if (!r.anchored) return 'the anchor never placed it, so this proves nothing';
        return r.off <= 0.5 || `${r.off.toFixed(2)}px from where its fallback puts it`;
    });
}

for (const { name, trigger, reference, panel, open, close, side = 'top' } of anchored) {
    await check(`${name}: at the bottom right of the window, clipped box and all, it stays on screen`, async () => {
        await page.evaluate((s) => document.querySelector(s).scrollIntoView({ block: 'end', inline: 'end' }), trigger);
        await settle(150);
        await open();
        await settle(700);
        const b = await anchorBoxes(panel, reference ?? trigger);
        await close();
        await settle(350);
        if (!b.shown) return 'it did not open';
        if (b.side !== side) return `data-side is ${b.side}: it did not flip to ${side}`;
        if (!b.onTop) return 'something else is painted where it is: clipped';
        return insideViewport(b);
    });
}

/*
  The second half of what the anchor was for: a combobox in a modal whose body
  scrolls. The body is overflow-y auto, so before the anchor a list opening
  below a field at the bottom of the body was cut off at the body's edge, with
  the modal's footer painted where the options should be.
*/
group('combobox in a scrolling modal body (overflow-y-auto, x-ds-anchor)');
{
    const listbox = '#cb-modal-listbox';
    const bodyBox = () => page.evaluate(() => {
        const r = document.getElementById('cb-modal-spacer').parentElement.getBoundingClientRect();
        return { top: r.top, bottom: r.bottom };
    });

    await page.evaluate(() => document.getElementById('cb-modal-open').scrollIntoView({ block: 'center' }));
    await page.click('#cb-modal-open');
    await settle(450);
    // The field at the very bottom of the body's visible area, so the room
    // below it is the footer's and the window's gutter, nothing more.
    await page.evaluate(() => document.getElementById('cb-modal').scrollIntoView({ block: 'end' }));
    await settle(150);

    await check('the body really scrolls, and the field sits at the bottom of it', async () => {
        const r = await page.evaluate(() => {
            const body = document.getElementById('cb-modal-spacer').parentElement;
            const field = document.getElementById('cb-modal').getBoundingClientRect();
            return { scrolls: body.scrollHeight > body.clientHeight, gap: Math.round(body.getBoundingClientRect().bottom - field.bottom) };
        });
        return (r.scrolls && r.gap >= 0 && r.gap <= 8) || JSON.stringify(r);
    });

    await check('with every option, the list flips above the field and stays on screen', async () => {
        await page.click('#cb-modal');
        await settle(400);
        const b = await anchorBoxes(listbox, '#cb-modal');
        if (!b.shown) return 'it did not open';
        if (b.side !== 'top') return `data-side is ${b.side}`;
        if (!b.onTop) return 'something else is painted where it is';
        return insideViewport(b);
    });

    await check('filtered to one option, it opens below, over the body\'s clipped edge, and is painted there', async () => {
        await page.fill('#cb-modal', 'comp');
        await settle(300);
        const b = await anchorBoxes(listbox, '#cb-modal');
        const body = await bodyBox();
        if (b.side !== 'bottom') return `data-side is ${b.side}: there was room below for one option`;
        if (b.panel.bottom <= body.bottom) return 'the list ends inside the body, so this proves nothing';
        return b.onTop || 'the body clipped it: the footer is painted where the option is';
    });

    await check('follows the field as the body scrolls under it', async () => {
        await page.evaluate(() => { document.getElementById('cb-modal-spacer').parentElement.scrollTop += 60; });
        await settle(150);
        const b = await anchorBoxes(listbox, '#cb-modal');
        const field = await page.evaluate(() => document.getElementById('cb-modal').parentElement.getBoundingClientRect().bottom);
        const gap = Math.round(b.panel.top - field);
        if (b.side !== 'bottom') return `data-side is ${b.side}`;
        return gap === 4 || `${gap}px below the field after scrolling the body`;
    });

    await page.fill('#cb-modal', '');
    await page.keyboard.press('Escape');
    await settle(150);
    await page.click('#cb-modal-close');
    await settle(400);
    await check('closing the modal leaves nothing open behind it', async () =>
        !(await page.locator(listbox).isVisible()) || 'the list is still showing');
}

// ---------------------------------------------------------------- context menu

group('context menu (dsContextMenu, x-ds-anchor at a point)');

{
    const panel = '#cm [data-ds-context-menu-panel]';
    const wide = '#cm-wide [data-ds-context-menu-panel]';
    const menuShown = (sel = panel) => page.locator(sel).isVisible();
    const box = (sel) => page.evaluate((q) => {
        const r = document.querySelector(q).getBoundingClientRect();
        return { left: r.left, top: r.top, right: r.right, bottom: r.bottom };
    }, sel);
    const closeAll = async () => {
        if (await menuShown()) await page.keyboard.press('Escape');
        if (await menuShown(wide)) await page.keyboard.press('Escape');
        await settle(150);
    };

    // Whether anything in the page asked the browser not to show its menu,
    // read after every handler has had its turn.
    await page.evaluate(() => {
        window.addEventListener('contextmenu', (e) => { window.cmPrevented = e.defaultPrevented; });
    });

    await page.locator('#cm').scrollIntoViewIfNeeded();
    await settle(100);

    await check('closed until asked, and the region renders its content', async () =>
        (!(await menuShown()) && (await page.locator('#cm-text').isVisible())) || 'the menu shows before anything opened it');

    const text = await box('#cm-text');
    const px = Math.round(text.left + 40);
    const py = Math.round(text.top + 5);
    await page.mouse.click(px, py, { button: 'right' });
    await settle(250);

    await check('a right-click opens it, with the browser\'s menu prevented', async () =>
        ((await menuShown()) && (await page.evaluate(() => window.cmPrevented)) === true)
        || `shown ${await menuShown()}, prevented ${await page.evaluate(() => window.cmPrevented)}`);

    await check('at the pointer: its top-left corner beside the point pressed', async () => {
        const p = await box(panel);
        const dx = Math.round(p.left - px);
        const dy = Math.round(p.top - py);
        return (dx >= 0 && dx <= 1 && dy >= 1 && dy <= 3) || `${dx}px across and ${dy}px down from the pointer`;
    });

    await check('role=menu, named, and focus on the first item', async () => {
        const a = await page.evaluate((q) => {
            const el = document.querySelector(q);
            return { role: el.getAttribute('role'), name: el.getAttribute('aria-label'), orientation: el.getAttribute('aria-orientation') };
        }, panel);
        const on = await active();
        return (a.role === 'menu' && a.name === 'Report actions' && a.orientation === 'vertical' && on === 'cm-edit')
            || `${JSON.stringify(a)}, focus on ${on}`;
    });

    await check('the dropdown\'s keys: arrows skip the disabled item and wrap, Home and End', async () => {
        const seen = [];
        for (const key of ['ArrowDown', 'ArrowDown', 'ArrowUp', 'End', 'Home']) {
            await page.keyboard.press(key);
            seen.push(await active());
        }
        return seen.join() === 'cm-delete,cm-edit,cm-delete,cm-delete,cm-edit' || seen.join(' → ');
    });

    await check('a right-click inside the menu keeps it open and the browser\'s menu away', async () => {
        const item = await box('#cm-delete');
        await page.mouse.click(item.left + 10, item.top + 5, { button: 'right' });
        await settle(100);
        return ((await menuShown()) && (await page.evaluate(() => window.cmPrevented)) === true) || 'it closed, or the browser menu was allowed';
    });

    await check('a second right-click in the region moves it there, focus on the first item', async () => {
        await page.mouse.click(px + 120, py, { button: 'right' });
        await settle(200);
        const p = await box(panel);
        return ((await menuShown()) && Math.round(p.left - (px + 120)) <= 1 && (await active()) === 'cm-edit')
            || `left ${Math.round(p.left)}, expected ${px + 120}; focus on ${await active()}`;
    });

    await check('Escape closes it', async () => {
        await page.keyboard.press('Escape');
        await settle(200);
        return !(await menuShown()) || 'still open';
    });

    // The row takes focus from the press itself, so it is what had focus.
    const row = await box('#cm-row');
    await page.mouse.click(row.left + 20, row.top + 5, { button: 'right' });
    await settle(200);
    await check('on a focusable row: Escape gives focus back to the row', async () => {
        if (!(await menuShown())) return 'did not open';
        await page.keyboard.press('Escape');
        await settle(200);
        return (await active()) === 'cm-row' || `focus on ${await active()}`;
    });

    await check('Shift+F10 on the focused row opens it below the row, on its start edge', async () => {
        await page.focus('#cm-row');
        await page.keyboard.press('Shift+F10');
        await settle(250);
        if (!(await menuShown())) return 'did not open';
        const p = await box(panel);
        const r = await box('#cm-row');
        const dy = Math.round(p.top - r.bottom);
        const dx = Math.round(p.left - r.left);
        return (dy === 4 && Math.abs(dx) <= 1 && (await active()) === 'cm-edit') || `${dx}px across, ${dy}px below, focus on ${await active()}`;
    });

    await check('choosing an item runs it, with dsTarget the row, closes, and focus goes back', async () => {
        await page.keyboard.press('Enter');
        await settle(200);
        const chosen = await page.locator('#cm-chosen').innerText();
        return (chosen === 'edit q3' && !(await menuShown()) && (await active()) === 'cm-row')
            || `chose "${chosen}", open ${await menuShown()}, focus on ${await active()}`;
    });

    await check('the Menu key opens it too, and Tab closes it back to the row', async () => {
        await page.focus('#cm-row');
        await page.keyboard.press('ContextMenu');
        await settle(250);
        if (!(await menuShown())) return 'the Menu key did not open it';
        await page.keyboard.press('Tab');
        await settle(200);
        return (!(await menuShown()) && (await active()) === 'cm-row') || `open ${await menuShown()}, focus on ${await active()}`;
    });

    await check('a press outside on nothing focusable closes it and puts focus back', async () => {
        await page.focus('#cm-row');
        await page.keyboard.press('Shift+F10');
        await settle(250);
        await page.mouse.click(5, 5);
        await settle(200);
        return (!(await menuShown()) && (await active()) === 'cm-row') || `open ${await menuShown()}, focus on ${await active()}`;
    });

    await check('a press outside on a button closes it and leaves focus on that button', async () => {
        await page.focus('#cm-row');
        await page.keyboard.press('Shift+F10');
        await settle(250);
        await page.click('#cm-before');
        await settle(200);
        return (!(await menuShown()) && (await active()) === 'cm-before') || `open ${await menuShown()}, focus on ${await active()}`;
    });

    for (const [id, what] of [['cm-link', 'a link'], ['cm-input', 'a field']]) {
        await check(`on ${what} inside the region the browser's own menu is left alone`, async () => {
            const b = await box(`#${id}`);
            await page.mouse.click(b.left + 5, b.top + 5, { button: 'right' });
            await settle(150);
            return (!(await menuShown()) && (await page.evaluate(() => window.cmPrevented)) === false)
                || `menu shown ${await menuShown()}, prevented ${await page.evaluate(() => window.cmPrevented)}`;
        });
    }

    await check('Shift+F10 in a field inside the region is left to the browser too', async () => {
        await page.focus('#cm-input');
        await page.keyboard.press('Shift+F10');
        await settle(150);
        return !(await menuShown()) || 'opened over the field';
    });

    await check('with native off, a link inside opens this menu instead', async () => {
        await page.locator('#cm-wide').scrollIntoViewIfNeeded();
        const b = await box('#cm-wide-link');
        await page.mouse.click(b.left + 5, b.top + 5, { button: 'right' });
        await settle(200);
        const shown = await menuShown(wide);
        await page.keyboard.press('Escape');
        await settle(150);
        return (shown && (await page.evaluate(() => window.cmPrevented)) === true) || 'the browser menu was left, or nothing opened';
    });

    await check('at the bottom-right corner it opens up and back across the pointer, on screen', async () => {
        // The region's foot on the window's foot.
        await page.evaluate(() => {
            const r = document.getElementById('cm-wide').getBoundingClientRect();
            window.scrollBy(0, r.bottom - document.documentElement.clientHeight + 2);
        });
        await settle(100);
        const region = await box('#cm-wide');
        const vw = await page.evaluate(() => document.documentElement.clientWidth);
        const vh = await page.evaluate(() => document.documentElement.clientHeight);
        if (vw - region.right > 60 || vh - region.bottom > 20) return `the region is not at the corner: ${Math.round(vw - region.right)}px, ${Math.round(vh - region.bottom)}px off`;
        const x = Math.round(region.right - 4);
        const y = Math.round(region.bottom - 4);
        await page.mouse.click(x, y, { button: 'right' });
        await settle(250);
        const b = await anchorBoxes(wide, '#cm-wide');
        const align = await page.evaluate((q) => document.querySelector(q).dataset.align, wide);
        if (!b.shown) return 'did not open';
        if (b.side !== 'top' || align !== 'end') return `took ${b.side}-${align}`;
        if (Math.round(x - b.panel.right) > 1 || Math.round(y - b.panel.bottom) > 3) {
            return `its corner is ${Math.round(x - b.panel.right)}px, ${Math.round(y - b.panel.bottom)}px from the pointer`;
        }
        return insideViewport(b);
    });

    await check('it grows from the corner at the pointer (its transform origin)', async () => {
        const o = await page.evaluate((q) => {
            const el = document.querySelector(q);
            const [x, y] = getComputedStyle(el).transformOrigin.split(' ').map(parseFloat);
            return { x: Math.round(x - el.offsetWidth), y: Math.round(y - el.offsetHeight) };
        }, wide);
        return (o.x === 0 && o.y === 0) || `${o.x}px, ${o.y}px from its bottom-right corner`;
    });

    await check('it moves with the region when the page scrolls', async () => {
        const before = await box(wide);
        await page.evaluate(() => window.scrollBy(0, -40));
        await settle(150);
        const after = await box(wide);
        await page.keyboard.press('Escape');
        await settle(150);
        return Math.round(after.top - before.top) === 40 || `moved ${Math.round(after.top - before.top)}px for a 40px scroll`;
    });

    // Touch, as pointer events: the main page has no touch screen.
    await page.locator('#cm').scrollIntoViewIfNeeded();
    await settle(100);
    const touch = (type, x, y) => page.evaluate(([t, cx, cy]) => {
        const target = document.elementFromPoint(cx, cy);
        target.dispatchEvent(new PointerEvent(t, { bubbles: true, cancelable: true, pointerType: 'touch', isPrimary: true, clientX: cx, clientY: cy }));
    }, [type, x, y]);
    const t = await box('#cm-text');
    const tx = Math.round(t.left + 30);
    const ty = Math.round(t.top + 5);

    await check('a touch held still for half a second opens it at the finger', async () => {
        await touch('pointerdown', tx, ty);
        await page.waitForTimeout(650);
        const shown = await menuShown();
        const p = await box(panel);
        await touch('pointerup', tx, ty);
        return (shown && Math.round(p.left - tx) <= 1) || `shown ${shown}, ${Math.round(p.left - tx)}px from the finger`;
    });

    await check('and the click that ends the hold is swallowed', async () => {
        await page.evaluate(() => {
            window.cmClicks = 0;
            document.getElementById('cm-text').addEventListener('click', () => { window.cmClicks++; }, { once: true });
            document.getElementById('cm-text').click();
        });
        const clicks = await page.evaluate(() => window.cmClicks);
        await page.keyboard.press('Escape');
        await settle(150);
        return clicks === 0 || 'the click went through';
    });

    await check('a short tap does not open it', async () => {
        await touch('pointerdown', tx, ty);
        await page.waitForTimeout(200);
        await touch('pointerup', tx, ty);
        await page.waitForTimeout(500);
        return !(await menuShown()) || 'opened on a tap';
    });

    await check('moving more than 10px during the hold cancels it (a scroll, not a press)', async () => {
        await touch('pointerdown', tx, ty);
        await page.waitForTimeout(100);
        await touch('pointermove', tx, ty + 20);
        await page.waitForTimeout(550);
        const shown = await menuShown();
        await touch('pointerup', tx, ty + 20);
        return !shown || 'opened after the finger moved';
    });

    await closeAll();
}

// ---------------------------------------------------------------- counter

/** What a counter shows, what it says, and whether it is rolling. */
const counterState = (tab, id) => tab.evaluate((id) => {
    const el = document.getElementById(id);
    const face = el.querySelector('[data-ds-counter-face]');
    return {
        text: el.querySelector('[data-ds-counter-text]').textContent,
        face: face.textContent,
        hidden: face.getAttribute('aria-hidden'),
        columns: face.querySelectorAll('[data-ds-counter-strip]').length,
        digits: [...face.querySelectorAll('[data-ds-counter-strip]')].map((s) => s.style.getPropertyValue('--ds-digit')),
        width: el.getBoundingClientRect().width,
        value: el.dataset.dsValue,
    };
}, id);

/** Records, from now on, whether a counter ever showed rolling columns. */
const watchRoll = (tab, id) => tab.evaluate((id) => {
    const el = document.getElementById(id);
    window.rolled = false;
    new MutationObserver(() => {
        if (el.querySelector('[data-ds-counter-face] [data-ds-counter-strip]')) window.rolled = true;
    }).observe(el, { childList: true, subtree: true });
}, id);

group('counter (x-ds-roll from the server, dsRoll from Alpine state)');
{
    await check('the server\'s number is plain text: read once from the hidden span, the face aria-hidden', async () => {
        const s = await counterState(page, 'ct-server');
        return (s.text === '998' && s.face === '998' && s.hidden === 'true' && s.columns === 0) || JSON.stringify(s);
    });
    await check('bound to Alpine: the first reading is put in place, formatted as PHP formats it, not rolled', async () => {
        const s = await counterState(page, 'ct-bound');
        return (s.text === '$40.00' && s.face === '$40.00' && s.columns === 0) || JSON.stringify(s);
    });

    let rolling;
    await check('a change rolls: a column per digit, and the hidden text already says the destination', async () => {
        await page.click('#ct-add');
        await page.waitForTimeout(60);
        rolling = await counterState(page, 'ct-bound');
        return (rolling.columns === 6 && rolling.text === '$1,274.50' && rolling.value === '1274.5') || JSON.stringify(rolling);
    });
    await check('each strip slides to its new digit', async () => {
        const want = '127450'.split('').map((d) => `${-Number(d) * 10}%`);
        return JSON.stringify(rolling?.digits) === JSON.stringify(want) || `${JSON.stringify(rolling?.digits)}, wanted ${JSON.stringify(want)}`;
    });
    await check('then settles to plain text, exactly as wide as it was mid-roll (no jitter)', async () => {
        await page.waitForTimeout(600);
        const s = await counterState(page, 'ct-bound');
        const drift = Math.abs(s.width - (rolling?.width ?? 0));
        return (s.columns === 0 && s.face === '$1,274.50' && drift < 0.5) || `${JSON.stringify(s)}, drift ${drift}px`;
    });
    await check('a negative reads with a real minus, before the prefix', async () => {
        await page.click('#ct-negative');
        await page.waitForTimeout(600);
        const s = await counterState(page, 'ct-bound');
        return (s.face === '−$5.00' && s.text === '−$5.00') || JSON.stringify(s);
    });
    await check('under reduced motion the new number replaces the old at once', async () => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await watchRoll(page, 'ct-bound');
        await page.click('#ct-add');
        await page.waitForTimeout(30);
        const s = await counterState(page, 'ct-bound');
        const rolled = await page.evaluate(() => window.rolled);
        await page.emulateMedia({ reducedMotion: 'no-preference' });
        return (!rolled && s.columns === 0 && s.face === '$1,229.50' && s.text === '$1,229.50') || `${JSON.stringify(s)}, rolled ${rolled}`;
    });
}

// ---------------------------------------------------------------- activity heatmap

group('activity heatmap (a table, scrolling in its own box)');
{
    const heat = (fn) => page.evaluate(fn);

    await check('a year in a narrow box opens on the most recent weeks, with no script', async () => {
        const r = await heat(() => {
            const region = document.querySelector('#hm-narrow [role="region"]');
            const cell = (text) => [...region.querySelectorAll('td')].find((td) => td.textContent.includes(text));
            const box = region.getBoundingClientRect();
            const last = cell('8 March 2026').getBoundingClientRect();
            const first = cell('3 March 2025').getBoundingClientRect();
            return {
                scrolls: region.scrollWidth > region.clientWidth,
                lastIn: last.left >= box.left && last.right <= box.right,
                firstOut: first.right <= box.left,
            };
        });
        return (r.scrolls && r.lastIn && r.firstOut) || JSON.stringify(r);
    });
    await check('a day says its count in words, as text and as its native tooltip', async () => {
        const r = await heat(() => {
            const link = document.querySelector('#hm-narrow a[href="/day/2026-03-03"]');
            const quiet = [...document.querySelectorAll('#hm-narrow td')].find((td) => td.textContent.includes('5 March 2026'));
            return { link: link?.textContent.trim(), title: link?.title, one: document.querySelector('#hm-narrow a[href="/day/2026-03-04"]')?.textContent.trim(), quiet: quiet?.textContent.trim(), quietTitle: quiet?.title };
        });
        return (r.link === '12 commits on 3 March 2026' && r.title === r.link && r.one === '1 commit on 4 March 2026'
            && r.quiet === 'No commits on 5 March 2026' && r.quietTitle === r.quiet) || JSON.stringify(r);
    });
    await check('only the days with a count are links', async () => {
        const n = await heat(() => document.querySelectorAll('#hm-narrow a').length);
        return n === 3 || `${n} links`;
    });
    await check('a table to assistive technology: roles kept under the grid, a weekday header per column, weeks in time order', async () => {
        const r = await page.evaluate(() => {
            const table = document.querySelector('#hm-narrow table');
            const rows = [...table.querySelectorAll('tbody [role="row"]')];
            const firstDay = (row) => [...row.querySelectorAll('td')].find((td) => td.textContent.trim())?.textContent.trim();
            return {
                role: table.getAttribute('role'),
                headers: table.querySelectorAll('thead [role="columnheader"]').length,
                first: firstDay(rows[0]),
                last: [...rows.at(-1).querySelectorAll('td')].map((td) => td.textContent.trim()).filter(Boolean).at(-1),
            };
        });
        return (r.role === 'table' && r.headers === 8 && r.first === 'No commits on 3 March 2025' && r.last === 'No commits on 8 March 2026') || JSON.stringify(r);
    });
    await check('the scroll box is a focusable region named by the caption', async () => {
        const r = await heat(() => {
            const region = document.querySelector('#hm-narrow [role="region"]');
            const caption = document.getElementById(region.getAttribute('aria-labelledby'));
            return { tab: region.tabIndex, caption: caption?.tagName, text: caption?.textContent.trim().slice(0, 30) };
        });
        return (r.tab === 0 && r.caption === 'CAPTION' && r.text.startsWith('Commits. 15 commits from 3 Mar')) || JSON.stringify(r);
    });
}

// ---------------------------------------------------------------- charts

/** The focused element as a chart reads it, and the readout beside it. */
const chartState = (tab, id) => tab.evaluate((id) => {
    const root = document.getElementById(id);
    const readout = root.querySelector('[data-ds-chart-readout]');
    const part = (n) => readout?.querySelector(`[data-ds-chart-readout-${n}]`)?.textContent ?? null;
    const a = document.activeElement;
    return {
        focused: root.contains(a) ? (a.getAttribute('aria-label') ?? a.tagName) : null,
        active: root.querySelector('[data-ds-active]')?.getAttribute('aria-label') ?? null,
        shown: readout ? !readout.hidden : null,
        label: part('label'), series: part('series'), value: part('value'),
        swatch: readout?.querySelector('[data-ds-chart-readout-swatch]')?.getAttribute('data-series') ?? null,
    };
}, id);

group('charts (x-ds-chart: readout, roving tabindex, legend toggles)');
{
    await check('enhanced: the plot is a group named by the summary, each mark an img named by its value', async () => {
        const r = await page.evaluate(() => {
            const plot = document.querySelector('#ch-bar [data-ds-chart-plot]');
            const marks = [...plot.querySelectorAll('[data-ds-chart-mark]')];
            return {
                role: plot.getAttribute('role'), name: plot.getAttribute('aria-label'), tab: plot.getAttribute('tabindex'),
                roles: [...new Set(marks.map((m) => m.getAttribute('role')))],
                first: marks[0].getAttribute('aria-label'),
                stops: marks.filter((m) => m.tabIndex === 0).length, count: marks.length,
            };
        });
        return (r.role === 'group' && r.name.startsWith('Revenue and costs. Revenue: highest Feb') && r.tab === '-1'
            && JSON.stringify(r.roles) === '["img"]' && r.first === 'Jan, Revenue: $12K' && r.stops === 1 && r.count === 6) || JSON.stringify(r);
    });
    await check('one Tab stop per chart: Tab lands on the first bar (not the svg), and the legend keys come next', async () => {
        await page.focus('#ch-before');
        await page.keyboard.press('Tab');
        const first = await chartState(page, 'ch-bar');
        await page.keyboard.press('Tab');
        const key = await page.evaluate(() => document.activeElement.getAttribute('data-ds-chart-key'));
        await page.keyboard.press('Tab');
        await page.keyboard.press('Tab');
        const next = await chartState(page, 'ch-stack');
        return (first.focused === 'Jan, Revenue: $12K' && key === '0' && next.focused === 'W1, Open: 5') || JSON.stringify({ first, key, next });
    });
    await check('focus shows the readout: label, value and series, with the series swatch, and marks the bar', async () => {
        await page.focus('#ch-before');
        await page.keyboard.press('Tab');
        const s = await chartState(page, 'ch-bar');
        const hidden = await page.evaluate(() => document.querySelector('#ch-bar [data-ds-chart-readout]').getAttribute('aria-hidden'));
        return (s.shown && s.label === 'Jan' && s.value === '$12K' && s.series === 'Revenue' && s.swatch === '1'
            && s.active === 'Jan, Revenue: $12K' && hidden === 'true') || JSON.stringify({ ...s, hidden });
    });
    await check('ArrowRight moves along the series, ArrowDown across to the same month in the next, wrapping', async () => {
        await page.keyboard.press('ArrowRight');
        const along = await chartState(page, 'ch-bar');
        await page.keyboard.press('ArrowDown');
        const across = await chartState(page, 'ch-bar');
        await page.keyboard.press('ArrowDown');
        const wrapped = await chartState(page, 'ch-bar');
        return (along.focused === 'Feb, Revenue: $18K' && along.value === '$18K' && across.focused === 'Feb, Costs: $10K'
            && across.series === 'Costs' && across.swatch === '2' && wrapped.focused === 'Feb, Revenue: $18K') || JSON.stringify({ along, across, wrapped });
    });
    await check('Home and End go to the ends; the tab stop follows focus', async () => {
        await page.keyboard.press('End');
        const end = await chartState(page, 'ch-bar');
        await page.keyboard.press('Home');
        const home = await chartState(page, 'ch-bar');
        await page.keyboard.press('End');
        const stops = await page.evaluate(() => [...document.querySelectorAll('#ch-bar [data-ds-chart-mark]')].filter((m) => m.tabIndex === 0).map((m) => m.getAttribute('aria-label')));
        return (end.focused === 'Mar, Costs: $11K' && home.focused === 'Jan, Revenue: $12K' && JSON.stringify(stops) === '["Mar, Costs: $11K"]') || JSON.stringify({ end, home, stops });
    });
    await check('Escape puts the readout away and keeps focus; a second Escape is left to the page', async () => {
        await page.evaluate(() => {
            window.escSeen = 0;
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') window.escSeen++; });
        });
        await page.keyboard.press('Escape');
        const after = await chartState(page, 'ch-bar');
        const first = await page.evaluate(() => window.escSeen);
        await page.keyboard.press('Escape');
        const second = await page.evaluate(() => window.escSeen);
        return (after.shown === false && after.focused === 'Mar, Costs: $11K' && after.active === null && first === 0 && second === 1) || JSON.stringify({ after, first, second });
    });
    await check('stacked: ArrowUp goes up the stack to the next series', async () => {
        await page.focus('#ch-stack [data-ds-chart-mark][tabindex="0"]');
        await page.keyboard.press('ArrowUp');
        const s = await chartState(page, 'ch-stack');
        return s.focused === 'W1, Closed: 3' || JSON.stringify(s);
    });
    await check('a legend entry is a toggle button: hides its series, skipped by the arrows, nothing re-scaled', async () => {
        const bar = '#ch-bar [data-ds-chart-mark][data-ds-in="0"][data-ds-at="1"]';
        const before = await page.evaluate((b) => document.querySelector(b).getBoundingClientRect().height, bar);
        const key = page.locator('#ch-bar [data-ds-chart-key="1"]');
        const r0 = await key.evaluate((k) => ({ role: k.getAttribute('role'), pressed: k.getAttribute('aria-pressed'), tab: k.tabIndex }));
        await key.focus();
        await page.keyboard.press('Enter');
        const r = await page.evaluate((b) => ({
            pressed: document.querySelector('#ch-bar [data-ds-chart-key="1"]').getAttribute('aria-pressed'),
            off: document.querySelector('#ch-bar [data-ds-chart-series="1"]').hasAttribute('data-ds-off'),
            hiddenStop: [...document.querySelectorAll('#ch-bar [data-ds-chart-series="1"] [data-ds-chart-mark]')].some((m) => m.tabIndex === 0),
            height: document.querySelector(b).getBoundingClientRect().height,
        }), bar);
        await page.focus('#ch-bar [data-ds-chart-mark][tabindex="0"]');
        await page.keyboard.press('End');
        const end = await chartState(page, 'ch-bar');
        return (r0.role === 'button' && r0.pressed === 'true' && r0.tab === 0 && r.pressed === 'false' && r.off && !r.hiddenStop
            && Math.abs(r.height - before) < 0.5 && end.focused === 'Mar, Revenue: $15K') || JSON.stringify({ r0, r, before, end });
    });
    await check('the last series shown cannot be hidden; Space shows a hidden one again', async () => {
        await page.locator('#ch-bar [data-ds-chart-key="0"]').click();
        const last = await page.evaluate(() => document.querySelector('#ch-bar [data-ds-chart-key="0"]').getAttribute('aria-pressed'));
        await page.locator('#ch-bar [data-ds-chart-key="1"]').focus();
        await page.keyboard.press(' ');
        const back = await page.evaluate(() => !document.querySelector('#ch-bar [data-ds-chart-series="1"]').hasAttribute('data-ds-off'));
        return (last === 'true' && back) || JSON.stringify({ last, back });
    });
    await check('a line: the pointer reads the nearest point, and leaving hides the readout', async () => {
        await page.evaluate(() => document.getElementById('ch-line').scrollIntoView({ block: 'center' }));
        const box = await page.evaluate(() => {
            const r = document.querySelector('#ch-line [data-ds-chart-mark][data-ds-at="2"][data-ds-in="0"]').getBoundingClientRect();
            return { x: r.left + r.width / 2, y: r.top + r.height / 2 };
        });
        await page.mouse.move(box.x + 12, box.y - 6);
        await page.waitForTimeout(50);
        const over = await chartState(page, 'ch-line');
        await page.mouse.move(2, 2);
        await page.waitForTimeout(50);
        const away = await chartState(page, 'ch-line');
        return (over.shown && over.label === 'Wed' && over.value === '6' && over.series === 'New' && away.shown === false) || JSON.stringify({ over, away });
    });
    await check('a line: ArrowDown moves to the same day on the next line', async () => {
        await page.focus('#ch-line [data-ds-chart-mark][tabindex="0"]');
        await page.keyboard.press('ArrowRight');
        await page.keyboard.press('ArrowDown');
        const s = await chartState(page, 'ch-line');
        return (s.focused === 'Tue, Returning: 2' && s.shown) || JSON.stringify(s);
    });
    await check('a donut: Tab reaches the first segment, any arrow moves on, the ring is drawn round the whole', async () => {
        await page.focus('#ch-line [data-ds-chart-mark][tabindex="0"]');
        let first = null;
        for (let i = 0; i < 6 && !first?.focused; i++) {
            await page.keyboard.press('Tab');
            first = await chartState(page, 'ch-donut');
        }
        await page.keyboard.press('ArrowDown');
        const next = await chartState(page, 'ch-donut');
        const ring = await page.evaluate(() => getComputedStyle(document.querySelector('#ch-donut [data-ds-chart-plot]').parentElement).outlineStyle);
        return (first.focused === 'Direct: 1,200 (50%)' && first.value === '1,200 (50%)' && first.series === ''
            && next.focused === 'Search: 800 (33%)' && ring === 'solid') || JSON.stringify({ first, next, ring });
    });
    await check('a split bar: its div is a group, each segment an img; Tab, the arrows and End walk the segments, the empty rest included, a zero skipped', async () => {
        const roles = await page.evaluate(() => {
            const plot = document.querySelector('#ch-split [data-ds-chart-plot]');
            return { plot: plot.getAttribute('role'), tag: plot.tagName, marks: [...plot.querySelectorAll('[data-ds-chart-mark]')].map((m) => m.getAttribute('role')) };
        });
        await page.focus('#ch-split [data-ds-chart-mark][tabindex="0"]');
        const first = await chartState(page, 'ch-split');
        await page.keyboard.press('ArrowRight');
        const next = await chartState(page, 'ch-split');
        await page.keyboard.press('End');
        const end = await chartState(page, 'ch-split');
        return (roles.plot === 'group' && roles.tag === 'DIV' && JSON.stringify(roles.marks) === '["img","img","img"]'
            && first.focused === 'Photos: 150 GB (30%)' && first.shown && first.label === 'Photos' && first.value === '150 GB (30%)'
            && next.focused === 'Video: 96 GB (19%)' && end.focused === 'Remaining: 254 GB (51%)') || JSON.stringify({ roles, first, next, end });
    });
    await check('a split bar: 2px of surface between segments, only the outer ends rounded', async () => {
        const r = await page.evaluate(() => {
            const marks = [...document.querySelectorAll('#ch-split [data-ds-chart-mark]')];
            const box = marks.map((m) => m.getBoundingClientRect());
            const radius = marks.map((m) => [getComputedStyle(m).borderTopLeftRadius, getComputedStyle(m).borderTopRightRadius]);
            return { gaps: box.slice(1).map((b, i) => Math.round((b.left - box[i].right) * 10) / 10), radius };
        });
        const [a, b, c] = r.radius;
        return (JSON.stringify(r.gaps) === '[2,2]' && a[0] !== '0px' && a[1] === '0px' && b[0] === '0px' && b[1] === '0px' && c[0] === '0px' && c[1] !== '0px') || JSON.stringify(r);
    });
    await check('a waffle: one mark per part; the pointer over any cell of a part reads it, beside that cell', async () => {
        const r = await page.evaluate(() => ({
            marks: document.querySelectorAll('#ch-waffle [data-ds-chart-mark]').length,
            pieces: document.querySelectorAll('#ch-waffle [data-ds-chart-piece]').length,
            cells: document.querySelectorAll('#ch-waffle [data-ds-chart-plot] > *').length,
        }));
        await page.evaluate(() => document.getElementById('ch-waffle').scrollIntoView({ block: 'center' }));
        const cell = page.locator('#ch-waffle [data-ds-chart-piece="1"]').nth(20);
        await cell.hover();
        await page.waitForTimeout(50);
        const over = await chartState(page, 'ch-waffle');
        const near = await page.evaluate(() => {
            const piece = document.querySelectorAll('#ch-waffle [data-ds-chart-piece="1"]')[20].getBoundingClientRect();
            const box = document.querySelector('#ch-waffle [data-ds-chart-readout]').getBoundingClientRect();
            return { above: Math.round(piece.top - box.bottom), across: box.left < piece.right && box.right > piece.left };
        });
        await page.mouse.move(2, 2);
        await page.waitForTimeout(50);
        const away = await chartState(page, 'ch-waffle');
        return (r.marks === 3 && r.pieces === 97 && r.cells === 100 && over.shown && over.label === 'Pro' && over.value === '30 (30%)'
            && over.active === 'Pro: 30 (30%)' && near.above >= 4 && near.above <= 12 && near.across && away.shown === false) || JSON.stringify({ r, over, near, away });
    });
    await check('a waffle: the keyboard reaches each part once, not each cell', async () => {
        await page.focus('#ch-waffle [data-ds-chart-mark][tabindex="0"]');
        const first = await chartState(page, 'ch-waffle');
        await page.keyboard.press('ArrowRight');
        await page.keyboard.press('ArrowRight');
        const third = await chartState(page, 'ch-waffle');
        await page.keyboard.press('ArrowRight');
        const wrapped = await chartState(page, 'ch-waffle');
        return (first.focused === 'Free: 62 (62%)' && third.focused === 'Team: 8 (8%)' && wrapped.focused === 'Free: 62 (62%)') || JSON.stringify({ first, third, wrapped });
    });
    await check('a waffle in a right-to-left page fills from the right', async () => {
        const r = await page.evaluate(() => {
            const cells = [...document.querySelectorAll('#ch-waffle-rtl [data-ds-chart-plot] > *')].map((c) => c.getBoundingClientRect().left);
            return { first: cells[0], second: cells[1], last: cells[9] };
        });
        return (r.first > r.second && r.second > r.last) || JSON.stringify(r);
    });
    await check('activity rings: each ring a stop, its value against its goal, a goal passed said in figures; the ring round the whole', async () => {
        await page.focus('#ch-rings [data-ds-chart-mark][tabindex="0"]');
        const first = await chartState(page, 'ch-rings');
        await page.keyboard.press('ArrowDown');
        const next = await chartState(page, 'ch-rings');
        const ring = await page.evaluate(() => getComputedStyle(document.querySelector('#ch-rings [data-ds-chart-plot]').parentElement).outlineStyle);
        return (first.focused === 'Move: 420 of 600 (70%)' && first.shown && next.focused === 'Stand: 14 of 12 (117%)' && next.value === '14 of 12 (117%)' && ring === 'solid')
            || JSON.stringify({ first, next, ring });
    });
    await check('a slope chart: ArrowRight goes from an item\'s first point to its second, ArrowDown to the next item; the column is the series', async () => {
        await page.focus('#ch-slope [data-ds-chart-mark][tabindex="0"]');
        const first = await chartState(page, 'ch-slope');
        await page.keyboard.press('ArrowRight');
        const along = await chartState(page, 'ch-slope');
        await page.keyboard.press('ArrowDown');
        const across = await chartState(page, 'ch-slope');
        return (first.focused === 'Oslo, 2024: 120' && along.focused === 'Oslo, 2025: 180 (+60)' && along.series === '2025' && along.swatch === '1'
            && across.focused === 'Rome, 2025: 140 (−10)' && across.swatch === '2') || JSON.stringify({ first, along, across });
    });
    await check('a slope chart: the pointer reads the nearest point, column first', async () => {
        await page.evaluate(() => document.getElementById('ch-slope').scrollIntoView({ block: 'center' }));
        const at = await page.evaluate(() => {
            const r = document.querySelector('#ch-slope [data-ds-chart-mark][data-ds-at="1"][data-ds-in="2"]').getBoundingClientRect();
            return { x: r.left - 30, y: r.top + r.height / 2 + 3 };
        });
        await page.mouse.move(at.x, at.y);
        await page.waitForTimeout(50);
        const over = await chartState(page, 'ch-slope');
        await page.mouse.move(2, 2);
        return (over.shown && over.label === 'Lima' && over.value === '90 (±0)' && over.series === '2025') || JSON.stringify(over);
    });
    await check('a funnel: one Tab stop, ArrowDown to the next stage, which is named with its share of the stage before', async () => {
        await page.focus('#ch-funnel [data-ds-chart-mark][tabindex="0"]');
        const first = await chartState(page, 'ch-funnel');
        await page.keyboard.press('ArrowDown');
        const next = await chartState(page, 'ch-funnel');
        await page.keyboard.press('End');
        const end = await chartState(page, 'ch-funnel');
        const r = await page.evaluate(() => {
            const plot = document.querySelector('#ch-funnel [data-ds-chart-plot]');
            const marks = [...plot.querySelectorAll('[data-ds-chart-mark]')];
            return { role: plot.getAttribute('role'), roles: [...new Set(marks.map((m) => m.getAttribute('role')))].join(), stops: marks.filter((m) => m.tabIndex === 0).length };
        });
        return (r.role === 'group' && r.roles === 'img' && r.stops === 1 && first.focused === 'Visits: 1,000' && first.shown
            && next.focused === 'Trial: 400, 40% of Visits' && next.label === 'Trial' && next.value === '400 (40% of Visits)'
            && end.focused === 'Paid: 100, 25% of Trial, 10% of Visits') || JSON.stringify({ r, first, next, end });
    });
    await check('a radar: ArrowRight round one item\'s axes, ArrowDown to the same axis of the next item; the item is the series', async () => {
        await page.focus('#ch-radar [data-ds-chart-mark][tabindex="0"]');
        const first = await chartState(page, 'ch-radar');
        await page.keyboard.press('ArrowRight');
        const along = await chartState(page, 'ch-radar');
        await page.keyboard.press('ArrowDown');
        const across = await chartState(page, 'ch-radar');
        await page.keyboard.press('ArrowDown');
        const wrapped = await chartState(page, 'ch-radar');
        return (first.focused === 'Speed, Acme: 8' && along.focused === 'Price, Acme: 6' && along.series === 'Acme' && along.swatch === '1'
            && across.focused === 'Price, Globex: 9' && across.series === 'Globex' && across.swatch === '2' && across.value === '9'
            && wrapped.focused === 'Price, Acme: 6') || JSON.stringify({ first, along, across, wrapped });
    });
    await check('a radar: a legend toggle hides an item from the picture and the keyboard; ArrowDown then stays put', async () => {
        await page.locator('#ch-radar [data-ds-chart-key="1"]').click();
        const r = await page.evaluate(() => ({
            pressed: document.querySelector('#ch-radar [data-ds-chart-key="1"]').getAttribute('aria-pressed'),
            off: document.querySelector('#ch-radar [data-ds-chart-series="1"]').hasAttribute('data-ds-off'),
            marker: !!document.querySelector('#ch-radar [data-ds-chart-key="1"] svg path'),
        }));
        await page.focus('#ch-radar [data-ds-chart-mark][tabindex="0"]');
        const at = await chartState(page, 'ch-radar');
        await page.keyboard.press('ArrowDown');
        const still = await chartState(page, 'ch-radar');
        await page.locator('#ch-radar [data-ds-chart-key="1"]').click();
        const back = await page.evaluate(() => !document.querySelector('#ch-radar [data-ds-chart-series="1"]').hasAttribute('data-ds-off'));
        return (r.pressed === 'false' && r.off && r.marker && /, Acme: /.test(at.focused ?? '') && still.focused === at.focused && back)
            || JSON.stringify({ r, at, still, back });
    });
    await check('a treemap: every tile a stop in turn, the one too small to label included; the group is its series', async () => {
        await page.focus('#ch-treemap [data-ds-chart-mark][tabindex="0"]');
        const first = await chartState(page, 'ch-treemap');
        await page.keyboard.press('ArrowRight');
        await page.keyboard.press('ArrowRight');
        const tiny = await chartState(page, 'ch-treemap');
        await page.keyboard.press('ArrowDown');
        const office = await chartState(page, 'ch-treemap');
        const r = await page.evaluate(() => {
            const pens = document.querySelector('#ch-treemap [data-ds-chart-mark][data-ds-label="Pens"]');
            const cells = [...document.querySelectorAll('#ch-treemap table td, #ch-treemap table th')].map((c) => c.textContent.trim());
            return { text: pens.querySelectorAll('text').length, listed: cells.includes('Pens') && cells.includes('<1%'),
                roles: [...new Set([...document.querySelectorAll('#ch-treemap [data-ds-chart-mark]')].map((m) => m.getAttribute('role')))].join() };
        });
        return (first.focused === 'Salaries, Engineering: $420 (70%)' && first.swatch === '1'
            && tiny.focused === 'Pens, Engineering: $2 (<1%)' && tiny.label === 'Pens' && tiny.series === 'Engineering' && tiny.value === '$2 (<1%)' && tiny.shown
            && office.focused === 'Office: $60 (10%)' && office.series === '' && r.text === 0 && r.listed && r.roles === 'img') || JSON.stringify({ first, tiny, office, r });
    });
    await check('a linked treemap: links stay links, each its own Tab stop (the tile that is not a link is none); focus shows the readout', async () => {
        await page.focus('#ch-links-before');
        const stops = [];
        for (let i = 0; i < 3; i++) {
            await page.keyboard.press('Tab');
            stops.push(await page.evaluate(() => document.activeElement.getAttribute('aria-label') ?? document.activeElement.id));
        }
        await page.focus('#ch-links-before');
        await page.keyboard.press('Tab');
        const home = await chartState(page, 'ch-treemap-links');
        const ring = await page.evaluate(() => [...document.activeElement.querySelectorAll('[data-ds-ring]')].map((r) => getComputedStyle(r).stroke).join(' / '));
        const idle = await page.evaluate(() => [...document.querySelectorAll('#ch-treemap-links a:not(:focus) [data-ds-ring]')].map((r) => getComputedStyle(r).stroke).join(' / '));
        await page.keyboard.press('ArrowRight');
        const stayed = await chartState(page, 'ch-treemap-links');
        const r = await page.evaluate(() => {
            const plot = document.querySelector('#ch-treemap-links [data-ds-chart-plot]');
            const marks = [...plot.querySelectorAll('[data-ds-chart-mark]')];
            return { role: plot.getAttribute('role'), tags: marks.map((m) => `${m.tagName}:${m.getAttribute('role') ?? ''}:${m.getAttribute('href') ?? ''}`).join() };
        });
        return (JSON.stringify(stops) === '["Home: 500 (50%)","Pricing: 300 (30%)","ch-links-after"]' && home.shown && home.label === 'Home' && home.value === '500 (50%)'
            && ring.split(' / ').length === 2 && !/transparent|, 0\)/.test(ring) && idle.split(' / ').every((c) => c === 'rgba(0, 0, 0, 0)') && stayed.focused === 'Home: 500 (50%)' && r.role === 'group' && r.tags === 'a::#home,a::#pricing,g:img:')
            || JSON.stringify({ stops, home, ring, idle, stayed, r });
    });
    await check('interactive off: an image, no tab stops, no readout', async () => {
        const r = await page.evaluate(() => {
            const root = document.getElementById('ch-static');
            return { role: root.querySelector('svg').getAttribute('role'), x: root.hasAttribute('x-ds-chart'), focusable: root.querySelectorAll('[tabindex]').length, readout: root.querySelectorAll('[data-ds-chart-readout]').length };
        });
        return (r.role === 'img' && !r.x && r.focusable === 0 && r.readout === 0) || JSON.stringify(r);
    });
}

// ---------------------------------------------------------------- batch 10

const treeRow = (tree, value) => `#${tree} [data-ds-tree-value="${value}"][data-ds-tree-item]`;
const rowState = (tree, value) => page.evaluate((sel) => {
    const row = document.querySelector(sel);
    const group = row.parentElement.querySelector(':scope > [data-ds-tree-group]');
    return {
        level: row.getAttribute('aria-level'), size: row.getAttribute('aria-setsize'), pos: row.getAttribute('aria-posinset'),
        expanded: row.getAttribute('aria-expanded'), selected: row.getAttribute('aria-selected'), checked: row.getAttribute('aria-checked'),
        tab: row.getAttribute('tabindex'), shown: group ? !group.hidden : null, focused: document.activeElement === row,
    };
}, treeRow(tree, value));
const focusedValue = () => page.evaluate(() => document.activeElement?.dataset?.dsTreeValue ?? document.activeElement?.id ?? document.activeElement?.tagName);
const treeEvents = () => page.evaluate(() => { const e = window.treeEvents ?? []; window.treeEvents = []; return e.join(','); });
const treePosted = () => page.evaluate(() => {
    const out = {};
    for (const [k, v] of new FormData(document.getElementById('tree-form')).entries()) (out[k] ||= []).push(v);
    return out;
});

group('tree (dsTree): a file tree, no selection');
{
    await check('PHP counted every row: level, setsize and posinset', async () => {
        const r = {
            app: await rowState('tr-files', 'app'),
            helpers: await rowState('tr-files', 'app/helpers.php'),
            kernel: await rowState('tr-files', 'app/Http/Kernel.php'),
            composer: await rowState('tr-files', 'composer.json'),
        };
        const at = (s) => `${s.level}/${s.size}/${s.pos}`;
        return (at(r.app) === '1/5/1' && at(r.helpers) === '2/3/3' && at(r.kernel) === '3/1/1' && at(r.composer) === '1/5/4') || JSON.stringify(r);
    });
    await check('one Tab stop per tree: Tab lands on the first row, the next Tab on the nav tree\'s current page, the next leaves', async () => {
        await page.focus('#lists-before');
        await page.keyboard.press('Tab');
        const first = await focusedValue();
        await page.keyboard.press('Tab');
        const second = await focusedValue();
        await page.keyboard.press('Tab');
        const third = await focusedValue();
        return (first === 'app' && second === 'Install' && third === 'lists-after-nav') || [first, second, third].join(' → ');
    });
    await check('Right opens a closed parent and says `expand`; Right again moves to its first child', async () => {
        await page.focus(treeRow('tr-files', 'app'));
        await treeEvents();
        await page.keyboard.press('ArrowRight');
        const opened = await rowState('tr-files', 'app');
        const said = await treeEvents();
        await page.keyboard.press('ArrowRight');
        return (opened.expanded === 'true' && opened.shown && opened.focused && said === 'expand:app' && await focusedValue() === 'app/Http')
            || JSON.stringify({ opened, said, now: await focusedValue() });
    });
    await check('Down skips a closed parent\'s children; Right on an `expandable` folder opens it, empty, and says so', async () => {
        await page.keyboard.press('ArrowDown');
        const at = await focusedValue();
        await page.keyboard.press('ArrowRight');
        const models = await rowState('tr-files', 'app/Models');
        return (at === 'app/Models' && models.expanded === 'true' && await treeEvents() === 'expand:app/Models') || JSON.stringify({ at, models });
    });
    await check('Left closes an open parent (`collapse`), then moves to the parent', async () => {
        await page.keyboard.press('ArrowLeft');
        const closed = await rowState('tr-files', 'app/Models');
        await page.keyboard.press('ArrowLeft');
        return (closed.expanded === 'false' && closed.focused && await focusedValue() === 'app' && await treeEvents() === 'collapse:app/Models')
            || JSON.stringify({ closed, now: await focusedValue() });
    });
    await check('End goes to the last row showing, inside the open routes folder; Home back to the first', async () => {
        await page.keyboard.press('End');
        const end = await focusedValue();
        await page.keyboard.press('Home');
        return (end === 'routes/web.php' && await focusedValue() === 'app') || `${end} then ${await focusedValue()}`;
    });
    await check('type-ahead: a letter finds the next row starting with it; the same letter again, the one after', async () => {
        await page.keyboard.press('c');
        const once = await focusedValue();
        await page.keyboard.press('c');
        const twice = await focusedValue();
        await page.waitForTimeout(600);
        await page.keyboard.type('he');
        const word = await focusedValue();
        return (once === 'config' && twice === 'composer.json' && word === 'app/helpers.php') || [once, twice, word].join(', ');
    });
    await check('a disabled row is reached by the keys and says so', async () => {
        await page.focus(treeRow('tr-files', 'config'));
        await page.keyboard.press('ArrowDown');
        const disabled = await page.evaluate(() => document.activeElement.getAttribute('aria-disabled'));
        return (await focusedValue() === 'composer.json' && disabled === 'true') || `${await focusedValue()} ${disabled}`;
    });
    await check('* opens every parent beside this one', async () => {
        await page.focus(treeRow('tr-files', 'bootstrap'));
        await page.keyboard.press('*');
        const r = [await rowState('tr-files', 'bootstrap'), await rowState('tr-files', 'config'), await rowState('tr-files', 'routes')];
        const said = await treeEvents();
        return (r.every((s) => s.expanded === 'true' && s.shown) && said === 'expand:bootstrap,expand:config') || JSON.stringify({ r, said });
    });
    await check('Enter and Space open and close a parent in a tree with nothing to choose', async () => {
        await page.focus(treeRow('tr-files', 'config'));
        await page.keyboard.press('Enter');
        const enter = (await rowState('tr-files', 'config')).expanded;
        await page.keyboard.press(' ');
        const space = (await rowState('tr-files', 'config')).expanded;
        await treeEvents();
        return (enter === 'false' && space === 'true') || `${enter} ${space}`;
    });
    await check('closing a parent from its chevron, with focus inside it, brings focus up to the parent', async () => {
        await page.focus(treeRow('tr-files', 'app/Http'));
        await page.click(`${treeRow('tr-files', 'app')} [data-ds-tree-toggle]`);
        const app = await rowState('tr-files', 'app');
        await treeEvents();
        return (app.expanded === 'false' && app.focused && app.tab === '0') || JSON.stringify(app);
    });
    await check('the stop follows the reader: one row at tabindex 0, the last one focused', async () => {
        await page.focus(treeRow('tr-files', 'bootstrap'));
        const stops = await page.evaluate(() => [...document.querySelectorAll('#tr-files [data-ds-tree-item][tabindex="0"]')].map((r) => r.dataset.dsTreeValue));
        return JSON.stringify(stops) === '["bootstrap"]' || JSON.stringify(stops);
    });
}

group('tree: navigation (links, the current page)');
{
    await check('PHP opened the current page\'s parents and marked it; it holds the stop', async () => {
        const guides = await page.evaluate(() => document.querySelector('#tr-nav [data-ds-tree-value="Guides"]').getAttribute('aria-expanded'));
        const install = await page.evaluate(() => {
            const row = document.querySelector('#tr-nav [data-ds-tree-value="Install"]');
            return [row.tagName, row.getAttribute('aria-current'), row.getAttribute('tabindex')].join(' ');
        });
        return (guides === 'true' && install === 'A page 0') || `${guides} ${install}`;
    });
    await check('Enter on a row follows its link', async () => {
        await page.focus('#tr-nav [data-ds-tree-value="Upgrade"]');
        await page.keyboard.press('Enter');
        await settle(100);
        return (await page.evaluate(() => location.hash)) === '#upgrade' || page.evaluate(() => location.hash);
    });
    await check('a press on a chevron opens the folder and does not follow its link', async () => {
        await page.click('#tr-nav [data-ds-tree-value="Reference"] [data-ds-tree-toggle]');
        const r = await page.evaluate(() => [location.hash, document.querySelector('#tr-nav [data-ds-tree-value="Reference"]').getAttribute('aria-expanded')].join(' '));
        await page.evaluate(() => history.replaceState(null, '', location.pathname));
        return r === '#upgrade true' || r;
    });
}

group('tree: single selection, posted');
{
    await check('PHP selected Receipts, opened Inbox, and wrote the hidden input', async () => {
        const s = await rowState('tr-single', 'receipts');
        const inbox = await rowState('tr-single', 'inbox');
        const sent = await treePosted();
        return (s.selected === 'true' && s.tab === '0' && inbox.expanded === 'true' && JSON.stringify(sent.folder) === '["receipts"]') || JSON.stringify({ s, inbox, sent });
    });
    await check('a press selects, Space selects, and the field follows', async () => {
        await page.click(treeRow('tr-single', 'travel'));
        const pressed = (await treePosted()).folder?.[0];
        await page.focus(treeRow('tr-single', 'sent'));
        await page.keyboard.press(' ');
        const spaced = (await treePosted()).folder?.[0];
        const selected = await page.evaluate(() => [...document.querySelectorAll('#tr-single [aria-selected="true"]')].map((r) => r.dataset.dsTreeValue).join());
        return (pressed === 'travel' && spaced === 'sent' && selected === 'sent') || JSON.stringify({ pressed, spaced, selected });
    });
    await check('a disabled row cannot be selected', async () => {
        await page.focus(treeRow('tr-single', 'archive'));
        await page.keyboard.press('Enter');
        return (await treePosted()).folder?.[0] === 'sent' || JSON.stringify(await treePosted());
    });
}

group('tree: checkboxes (tri-state), posted');
{
    await check('PHP drew every box: Billing mixed, Reports checked by its own `selected`, and only checked enabled leaves post', async () => {
        const billing = (await rowState('tr-multi', 'billing')).checked;
        const reports = (await rowState('tr-multi', 'reports')).checked;
        const perms = (await treePosted())['perms[]'];
        return (billing === 'mixed' && reports === 'true' && JSON.stringify(perms) === '["billing.view","reports.export","reports.schedule"]')
            || JSON.stringify({ billing, reports, perms });
    });
    await check('unchecking one leaf turns its parent mixed and stops it posting', async () => {
        await page.click(treeRow('tr-multi', 'reports.export'));
        const reports = (await rowState('tr-multi', 'reports')).checked;
        const perms = (await treePosted())['perms[]'];
        return (reports === 'mixed' && JSON.stringify(perms) === '["billing.view","reports.schedule"]') || JSON.stringify({ reports, perms });
    });
    await check('Space on a mixed parent checks its enabled leaves; a disabled one keeps its state, so the parent stays mixed', async () => {
        await page.focus(treeRow('tr-multi', 'billing'));
        await page.keyboard.press(' ');
        const billing = (await rowState('tr-multi', 'billing')).checked;
        const voided = (await rowState('tr-multi', 'billing.void')).checked;
        const perms = (await treePosted())['perms[]'];
        return (billing === 'mixed' && voided === 'false' && JSON.stringify(perms) === '["billing.view","billing.refund","reports.schedule"]')
            || JSON.stringify({ billing, voided, perms });
    });
    await check('Space again clears it: a parent over a disabled leaf can still be cleared', async () => {
        await page.keyboard.press(' ');
        const billing = (await rowState('tr-multi', 'billing')).checked;
        const perms = (await treePosted())['perms[]'];
        return (billing === 'false' && JSON.stringify(perms) === '["reports.schedule"]') || JSON.stringify({ billing, perms });
    });
    await check('the tree says it is multi-select', async () =>
        (await page.getAttribute('#tr-multi [role=tree]', 'aria-multiselectable')) === 'true');
}

group('tree: x-model (dsValue, x-modelable)');
{
    await check('the host\'s value wins over the markup on load', async () => {
        const out = await page.locator('#tr-bound-out').innerText();
        const schedule = (await rowState('tr-bound', 'reports.schedule')).checked;
        return (out === '["reports.export"]' && schedule === 'false') || `${out} ${schedule}`;
    });
    await check('checking writes back to the host', async () => {
        await page.click(treeRow('tr-bound', 'reports.schedule'));
        await page.click(treeRow('tr-bound', 'reports.export'));
        return (await page.locator('#tr-bound-out').innerText()) === '["reports.schedule"]' || page.locator('#tr-bound-out').innerText();
    });
    await check('the host setting it redraws the boxes, the parent and what posts', async () => {
        await page.click('#tr-bound-set');
        await settle(50);
        const parent = (await rowState('tr-bound', 'reports')).checked;
        const bound = (await treePosted())['bound[]'];
        return (parent === 'true' && JSON.stringify(bound) === '["reports.export","reports.schedule"]') || JSON.stringify({ parent, bound });
    });
}

group('input clearable (dsClear)');
{
    const clearButton = '#fb-q ~ button[aria-controls="fb-q"]';
    await check('with a value the clear button shows, named after the field', async () =>
        (await page.isVisible(clearButton) && await page.getAttribute(clearButton, 'aria-label') === 'Clear Search') || 'not shown, or misnamed');
    await check('a press empties the field, puts focus back in it, and fires input and change', async () => {
        await page.evaluate(() => { window.fbInput = 0; window.fbChange = 0; });
        await page.click(clearButton);
        const r = await page.evaluate(() => ({ value: document.getElementById('fb-q').value, focus: document.activeElement.id, input: window.fbInput, change: window.fbChange }));
        return (r.value === '' && r.focus === 'fb-q' && r.input === 1 && r.change === 1) || JSON.stringify(r);
    });
    await check('empty, it hides; typing shows it again', async () => {
        const empty = await page.isVisible(clearButton);
        await page.keyboard.type('x');
        const typed = await page.isVisible(clearButton);
        return (!empty && typed) || `empty ${empty}, typed ${typed}`;
    });
    await check('the browser\'s own search ✕ is gone, so there is one', async () =>
        (await page.evaluate(() => getComputedStyle(document.getElementById('fb-q'), '::-webkit-search-cancel-button').appearance)) === 'none'
        || page.evaluate(() => getComputedStyle(document.getElementById('fb-q'), '::-webkit-search-cancel-button').appearance));
}

group('filter bar and filter chips');
{
    const fbTrigger = '#fbar [data-ds-popover-trigger] button';
    const fbPanel = '#fbar [data-ds-popover-panel]';
    await check('the bar is a search landmark', async () =>
        (await page.getAttribute('#fbar', 'role')) === 'search' && (await page.getAttribute('#fbar', 'aria-label')) === 'Filters');
    await check('a chip\'s ✕ is named for what it removes and dispatches `remove` with it', async () => {
        const name = await page.getAttribute('#fb-chip button', 'aria-label');
        await page.click('#fb-chip button');
        const detail = await page.evaluate(() => JSON.stringify(window.fbRemoved));
        return (name === 'Remove filter Status: Open' && detail === '{"label":"Status","value":"Open"}') || `${name} ${detail}`;
    });
    await check('a chip with removeHref is a link', async () =>
        (await page.evaluate(() => document.querySelector('#fbar a[aria-label="Remove filter Owner: Ada"]')?.getAttribute('href'))) === '#owner-removed');
    await check('Clear all dispatches `reset`', async () => {
        await page.evaluate(() => { window.fbReset = 0; });
        await page.click('#fbar button:text("Clear all")');
        return (await page.evaluate(() => window.fbReset)) === 1;
    });
    await check('at md and up the controls sit in the row, and the trigger is gone', async () => {
        const r = await page.evaluate(([t, p]) => ({
            trigger: getComputedStyle(document.querySelector(t)).display,
            panel: getComputedStyle(document.querySelector(p)).display, position: getComputedStyle(document.querySelector(p)).position,
        }), [fbTrigger, fbPanel]);
        return (r.trigger === 'none' && r.panel === 'flex' && r.position === 'static') || JSON.stringify(r);
    });
    await page.setViewportSize({ width: 600, height: 1000 });
    await settle(100);
    await check('below md the controls fold behind "Filters 2"', async () => {
        const text = (await page.locator(fbTrigger).innerText()).replace(/\s+/g, ' ').trim();
        return (await page.isVisible(fbTrigger) && !(await page.isVisible(fbPanel)) && /^Filters 2( applied)?$/.test(text)) || text;
    });
    await check('the trigger opens them in a popover, with focus on the first control', async () => {
        await page.click(fbTrigger);
        await settle();
        const r = await page.evaluate(([p]) => ({ shown: getComputedStyle(document.querySelector(p)).display !== 'none', inside: document.querySelector(p).contains(document.activeElement) }), [fbPanel]);
        return (r.shown && r.inside) || JSON.stringify(r);
    });
    await check('Escape closes it and focus goes back to the trigger', async () => {
        await page.keyboard.press('Escape');
        await settle();
        const r = { shown: await page.isVisible(fbPanel), back: await page.evaluate((t) => document.activeElement === document.querySelector(t), fbTrigger) };
        return (!r.shown && r.back) || JSON.stringify(r);
    });
    await check('opened, then widened past md: the controls are back in the row, not floating', async () => {
        await page.click(fbTrigger);
        await settle();
        await page.setViewportSize({ width: 1200, height: 1000 });
        await settle();
        const r = await page.evaluate(([p]) => {
            const panel = document.querySelector(p).getBoundingClientRect();
            const bar = document.getElementById('fbar').getBoundingClientRect();
            return { position: getComputedStyle(document.querySelector(p)).position, inside: panel.top >= bar.top - 1 && panel.bottom <= bar.bottom + 1 };
        }, [fbPanel]);
        await page.keyboard.press('Escape');
        return (r.position === 'static' && r.inside) || JSON.stringify(r);
    });
}

const clampState = (id) => page.evaluate((i) => {
    const root = document.getElementById(i).closest('[data-ds-clamp], [data-ds-code]') ?? document.getElementById(i);
    const body = root.querySelector('[data-ds-clamp-body]');
    const toggle = root.querySelector('[data-ds-clamp-toggle]');
    return {
        state: root.dataset.dsState, hidden: toggle.hidden, expanded: toggle.getAttribute('aria-expanded'),
        words: toggle.textContent.trim(), controls: toggle.getAttribute('aria-controls') === body.id,
        height: Math.round(body.getBoundingClientRect().height), full: body.scrollHeight, client: body.clientHeight,
    };
}, id);

group('code block');
{
    await check('the scroll box is a focusable, named, left-to-right region holding pre and code', async () => {
        const r = await page.evaluate(() => {
            const pre = document.querySelector('#cb pre');
            return [pre.getAttribute('role'), pre.getAttribute('aria-label'), pre.tabIndex, pre.getAttribute('dir'), pre.firstElementChild.tagName].join(' ');
        });
        return r === 'region Invoice.php 0 ltr CODE' || r;
    });
    await check('copy puts exactly the code on the clipboard', async () => {
        await page.click('#cb button[aria-label="Copy code"]');
        await settle(100);
        const text = await page.evaluate(() => navigator.clipboard.readText());
        return text === '<?php\n\nfinal class Invoice\n{\n    public function total(): int\n    {\n        return 42;\n    }\n}' || JSON.stringify(text);
    });
    await check('selecting the code selects the code: no line numbers, one line per line', async () => {
        const text = await page.evaluate(() => {
            const range = document.createRange();
            range.selectNodeContents(document.querySelector('#cb code'));
            const selection = getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
            const out = selection.toString();
            selection.removeAllRanges();
            return out;
        });
        return text.startsWith('<?php\n\nfinal class Invoice\n{') && !/\d/.test(text.replace('42', '')) || JSON.stringify(text);
    });
    await check('the highlighted line is a mark', async () =>
        (await page.evaluate(() => [...document.querySelectorAll('#cb code > *')].findIndex((l) => l.tagName === 'MARK'))) === 1);
    await check('nine lines over a limit of three: clamped, the button shows "Show more"', async () => {
        const s = await clampState('cb-code');
        return (s.state === 'clamped' && !s.hidden && s.words === 'Show more' && s.expanded === 'false' && s.controls && s.full > s.client) || JSON.stringify(s);
    });
    await check('Show more lets it all out and keeps focus on the button; Show less holds it again', async () => {
        await page.focus('#cb [data-ds-clamp-toggle]');
        await page.keyboard.press('Enter');
        await settle();
        const open = await clampState('cb-code');
        const kept = await page.evaluate(() => document.activeElement.matches('#cb [data-ds-clamp-toggle]'));
        await page.keyboard.press('Enter');
        await settle();
        const shut = await clampState('cb-code');
        return (open.state === 'expanded' && open.words === 'Show less' && open.expanded === 'true' && open.full <= open.client + 1 && kept
            && shut.state === 'clamped' && shut.full > shut.client) || JSON.stringify({ open, kept, shut });
    });
    await check('two lines under a limit of five: no button', async () => {
        const s = await clampState('cb-short-code');
        return (s.state === 'fits' && s.hidden) || JSON.stringify(s);
    });
    await check('a block that does not scroll is no landmark and no Tab stop (x-ds-scroll-region)', async () => {
        const r = await page.evaluate(() => {
            const pre = document.querySelector('#cb-short pre');
            return [pre.getAttribute('role'), pre.getAttribute('aria-label'), pre.getAttribute('tabindex')].join(' ');
        });
        return r === '  ' || r;
    });
    await check('and becomes both once its content outgrows it, and neither again when it fits', async () => {
        const read = () => page.evaluate(() => {
            const pre = document.querySelector('#cb-short pre');
            return [pre.getAttribute('role'), pre.getAttribute('aria-label'), pre.getAttribute('tabindex')].join(' ');
        });
        await page.evaluate(() => {
            const code = document.querySelector('#cb-short code');
            for (let i = 0; i < 12; i++) code.append(document.createTextNode('\nmore'));
        });
        await settle(150);
        const grown = await read();
        await page.evaluate(() => {
            const code = document.querySelector('#cb-short code');
            while (code.lastChild && code.lastChild.nodeType === 3 && code.lastChild.textContent === '\nmore') code.lastChild.remove();
        });
        await settle(150);
        const shrunk = await read();
        return (grown === 'region Code 0' && shrunk === '  ') || JSON.stringify({ grown, shrunk });
    });
}

group('expandable text (dsClamp)');
{
    await check('long text: held to two lines, faded, with Read more', async () => {
        const s = await clampState('et');
        const line = await page.evaluate(() => parseFloat(getComputedStyle(document.querySelector('#et [data-ds-clamp-body]')).lineHeight));
        const mask = await page.evaluate(() => getComputedStyle(document.querySelector('#et [data-ds-clamp-body]')).maskImage);
        return (s.state === 'clamped' && !s.hidden && s.words === 'Read more' && s.controls && Math.abs(s.height - 2 * line) <= 1 && mask.includes('gradient'))
            || JSON.stringify({ s, line, mask });
    });
    await check('Read more shows it all, Show less holds it again; focus stays on the button', async () => {
        await page.click('#et [data-ds-clamp-toggle]');
        await settle(500);
        const open = await clampState('et');
        const mask = await page.evaluate(() => getComputedStyle(document.querySelector('#et [data-ds-clamp-body]')).maskImage);
        const kept = await page.evaluate(() => document.activeElement.matches('#et [data-ds-clamp-toggle]'));
        await page.click('#et [data-ds-clamp-toggle]');
        await settle(500);
        const shut = await clampState('et');
        return (open.state === 'expanded' && open.words === 'Show less' && open.expanded === 'true' && open.height >= open.full - 1 && mask === 'none' && kept
            && shut.state === 'clamped' && shut.height < open.height) || JSON.stringify({ open, mask, kept, shut });
    });
    await check('short text: no button, no fade', async () => {
        const s = await clampState('et-short');
        return (s.state === 'fits' && s.hidden) || JSON.stringify(s);
    });
    await check('measured again when the box widens past the text, and again when it narrows', async () => {
        await page.evaluate(() => { document.getElementById('et-box').style.width = '3000px'; });
        await settle(200);
        const wide = await clampState('et');
        await page.evaluate(() => { document.getElementById('et-box').style.width = ''; });
        await settle(200);
        const narrow = await clampState('et');
        return (wide.state === 'fits' && wide.hidden && narrow.state === 'clamped' && !narrow.hidden) || JSON.stringify({ wide, narrow });
    });
    await check('a link on a visible line is a Tab stop; links in the clipped part are not, until let out', async () => {
        const tabs = () => page.evaluate(() => ['et-link-top', 'et-link-hidden', 'et-link-own'].map((id) => document.getElementById(id).getAttribute('tabindex')).join(','));
        const held = await tabs();
        await page.click('#et-links [data-ds-clamp-toggle]');
        await settle(500);
        const open = await tabs();
        await page.click('#et-links [data-ds-clamp-toggle]');
        await settle(500);
        const again = await tabs();
        // null is no tabindex at all: the link's own, restored as it was.
        return (held === ',-1,-1' && open === ',,0' && again === ',-1,-1') || JSON.stringify({ held, open, again });
    });
}

group('panel collapsible');
{
    const panelState = (id) => page.evaluate((i) => {
        const button = document.getElementById(`${i}-button`);
        const body = document.getElementById(`${i}-body`);
        return { expanded: button.getAttribute('aria-expanded'), controls: button.getAttribute('aria-controls') === body.id, visible: getComputedStyle(body).visibility, height: Math.round(body.getBoundingClientRect().height), heading: button.parentElement.tagName };
    }, id);
    await check('the header is a button inside the heading, open as PHP drew it', async () => {
        const s = await panelState('pc');
        return (s.expanded === 'true' && s.controls && s.visible === 'visible' && s.height > 0 && s.heading === 'H2') || JSON.stringify(s);
    });
    await check('a press closes it and says `collapse` with its name; another opens it with `expand`', async () => {
        await page.evaluate(() => { window.panelEvents = []; });
        await page.click('#pc-button');
        await settle(500);
        const shut = await panelState('pc');
        await page.click('#pc-button');
        await settle(500);
        const open = await panelState('pc');
        const said = await page.evaluate(() => window.panelEvents.join());
        return (shut.expanded === 'false' && shut.visible === 'hidden' && shut.height === 0 && open.expanded === 'true' && said === 'collapse:billing,expand:billing')
            || JSON.stringify({ shut, open, said });
    });
    await check('closed by PHP: what is inside is out of the Tab order', async () => {
        await page.focus('#pc-closed-button');
        await page.keyboard.press('Tab');
        return (await active()) === 'pc-after' || `Tab went to ${await active()}`;
    });
}

// ---------------------------------------------------------------- batch 11

/** What #c-form would post. */
const cPosted = () => page.evaluate(() => {
    const out = {};
    for (const [k, v] of new FormData(document.getElementById('c-form')).entries()) (out[k] ||= []).push(v);
    return out;
});

const sliderState = (id) => page.evaluate((i) => {
    const input = document.getElementById(i);
    const root = input.closest('[data-ds-slider]');
    const body = root.querySelector('[data-ds-slider-body]');
    return {
        value: input.value,
        text: input.getAttribute('aria-valuetext'),
        low: body.style.getPropertyValue('--ds-slider-low'),
        high: body.style.getPropertyValue('--ds-slider-high'),
        output: root.querySelector('[data-ds-slider-output-high]')?.textContent.trim() ?? null,
    };
}, id);

group('slider (dsSlider): one thumb');
{
    await check('PHP drew the fill, the valuetext and the readout', async () => {
        const s = await sliderState('sl');
        return (s.value === '40' && s.text === '40%' && s.high === '0.4' && s.output === '40%') || JSON.stringify(s);
    });
    await check('the arrow keys are the native input\'s, and the fill, valuetext and readout follow', async () => {
        await page.focus('#sl');
        await page.keyboard.press('ArrowRight');
        await page.keyboard.press('ArrowRight');
        const s = await sliderState('sl');
        return (s.value === '42' && s.text === '42%' && Math.abs(Number(s.high) - 0.42) < 1e-9 && s.output === '42%') || JSON.stringify(s);
    });
    await check('it posts under its name', async () => (await cPosted()).volume?.[0] === '42' || JSON.stringify(await cPosted()));
}

group('slider: two thumbs (range)');
{
    const pair = () => page.evaluate(() => ({
        low: document.getElementById('slr-low').value,
        high: document.getElementById('slr-high').value,
        tipLow: document.querySelector('#slr-low ~ [data-ds-slider-tip="low"], [data-ds-slider-tip="low"]')?.textContent.trim(),
        tipLowHidden: document.querySelector('[data-ds-slider-tip="low"]')?.hidden,
        lowVar: document.querySelector('#slr-low').closest('[data-ds-slider-body]').style.getPropertyValue('--ds-slider-low'),
        top: document.getElementById('slr-low').hasAttribute('data-ds-slider-top'),
    }));
    await check('a group named by the label, each thumb named by its own', async () => {
        const r = await page.evaluate(() => {
            const root = document.getElementById('slr-low').closest('[data-ds-slider]');
            const label = document.getElementById(root.getAttribute('aria-labelledby'))?.textContent.trim();
            return { role: root.getAttribute('role'), label, low: document.getElementById('slr-low').getAttribute('aria-label'), high: document.getElementById('slr-high').getAttribute('aria-label') };
        });
        return (r.role === 'group' && r.label === 'Price' && r.low === 'Minimum price' && r.high === 'Maximum price') || JSON.stringify(r);
    });
    await check('the low thumb stops minGap short of the high one', async () => {
        await page.focus('#slr-low');
        await page.keyboard.press('End');
        const r = await pair();
        return (r.low === '70' && r.high === '80' && r.top) || JSON.stringify(r);
    });
    await check('the high thumb stops minGap short of the low one', async () => {
        await page.focus('#slr-high');
        await page.keyboard.press('Home');
        const r = await pair();
        return (r.low === '70' && r.high === '80') || JSON.stringify(r);
    });
    await check('the tooltip shows its thumb\'s value while it has keyboard focus, and hides on leaving', async () => {
        await page.focus('#slr-low');
        await page.keyboard.press('Home');
        const on = await pair();
        await page.keyboard.press('Tab');
        const off = await pair();
        return (on.low === '0' && on.tipLow === '$0' && on.tipLowHidden === false && off.tipLowHidden === true && !on.top) || JSON.stringify({ on, off });
    });
    await check('a press on the track moves the nearer thumb there and focuses it', async () => {
        const box = await page.locator('#slr-high').boundingBox();
        const half = box.height / 2;
        await page.mouse.click(box.x + half + 0.3 * (box.width - 2 * half), box.y + half);
        await page.mouse.up();
        const r = await pair();
        const focus = await active();
        return (Math.abs(Number(r.low) - 30) <= 1 && r.high === '80' && focus === 'slr-low' && Math.abs(Number(r.lowVar) - Number(r.low) / 100) < 1e-9) || JSON.stringify({ r, focus });
    });
    await check('it posts name[low] and name[high]', async () => {
        const p = await cPosted();
        return (p['price[low]']?.length === 1 && p['price[high]']?.[0] === '80') || JSON.stringify(p);
    });
}

const timeState = (id) => page.evaluate((i) => {
    const field = document.getElementById(i);
    const root = field.closest('[data-ds-time-picker]') ?? field.closest('[x-data]');
    const hidden = root.querySelector('[data-ds-time-value]');
    const list = root.querySelector('[data-ds-time-list]');
    return {
        type: field.type, name: field.getAttribute('name'), role: field.getAttribute('role'),
        shown: field.value, posted: hidden.value, postedName: hidden.name,
        invalid: field.getAttribute('aria-invalid'), message: field.validationMessage,
        // checkVisibility, not offsetParent: the anchored list is position: fixed.
        open: list.checkVisibility(), expanded: field.getAttribute('aria-expanded'),
        options: list.querySelectorAll('[role="option"]').length,
        selected: list.querySelector('[aria-selected="true"]')?.dataset.value ?? null,
        focus: document.activeElement?.dataset?.value ?? document.activeElement?.id,
    };
}, id);

/** Type into a time field as the reader would: select what is there, type, then leave. */
const typeTime = async (id, text, leave = 'Tab') => {
    await page.focus(`#${id}`);
    await page.keyboard.press('ControlOrMeta+A');
    if (text === '') await page.keyboard.press('Backspace');
    else await page.keyboard.type(text);
    if (leave) await page.keyboard.press(leave);
    await settle(100);
};

group('time picker (dsTimePicker)');
{
    await check('the native time field became a combobox; the name moved to a hidden HH:MM', async () => {
        const s = await timeState('tp');
        return (s.type === 'text' && s.name === null && s.role === 'combobox' && s.shown === '9:30 AM' && s.posted === '09:30' && s.postedName === 'starts' && s.selected === '09:30' && !s.open && s.expanded === 'false')
            || JSON.stringify(s);
    });
    await check('the list runs from min to max at the step', async () => {
        const s = await timeState('tp');
        const all = await timeState('tp24');
        return (s.options === 21 && all.options === 96) || `bounded ${s.options}, whole day ${all.options}`;
    });
    await check('forgiving typing: "2:30pm", "930", "9.30" and "21h30" all read, and are shown back the list\'s way', async () => {
        const seen = [];
        for (const [text, id] of [['2:30pm', 'tp'], ['930', 'tp24'], ['9.30', 'tp24'], ['21h30', 'tp24']]) {
            await typeTime(id, text);
            const s = await timeState(id);
            seen.push(`${text}→${s.shown}/${s.posted}${s.invalid ? '!' : ''}`);
        }
        return seen.join(' ') === '2:30pm→2:30 PM/14:30 930→09:30/09:30 9.30→09:30/09:30 21h30→21:30/21:30' || seen.join(' ');
    });
    await check('text that is not a time is kept as typed, marked invalid, posts nothing, and blocks the form', async () => {
        await typeTime('tp', 'soon');
        const s = await timeState('tp');
        const valid = await page.evaluate(() => document.getElementById('c-form').checkValidity());
        return (s.shown === 'soon' && s.invalid === 'true' && s.message !== '' && s.posted === '' && !valid) || JSON.stringify({ s, valid });
    });
    await check('a time outside min and max is kept, marked invalid, and still posts as typed', async () => {
        await typeTime('tp', '7:00');
        const s = await timeState('tp');
        return (s.shown === '7:00' && s.invalid === 'true' && s.posted === '07:00') || JSON.stringify(s);
    });
    await check('a time off the step is invalid; a good one clears it', async () => {
        await typeTime('tp', '9:10');
        const off = await timeState('tp');
        await typeTime('tp', '10:00');
        const on = await timeState('tp');
        return (off.invalid === 'true' && on.invalid === null && on.message === '' && on.shown === '10:00 AM' && on.posted === '10:00') || JSON.stringify({ off, on });
    });
    await check('ArrowDown opens the list on the chosen time; the arrows move; Enter picks and returns to the field', async () => {
        await page.focus('#tp');
        await page.keyboard.press('ArrowDown');
        await settle(100);
        const opened = await timeState('tp');
        await page.keyboard.press('ArrowDown');
        const moved = await timeState('tp');
        await page.keyboard.press('Enter');
        await settle(100);
        const picked = await timeState('tp');
        return (opened.open && opened.expanded === 'true' && opened.focus === '10:00' && moved.focus === '10:30'
            && !picked.open && picked.focus === 'tp' && picked.shown === '10:30 AM' && picked.posted === '10:30' && picked.selected === '10:30')
            || JSON.stringify({ opened, moved, picked });
    });
    await check('typing opens the list at the nearest time without moving focus', async () => {
        await page.focus('#tp');
        await page.keyboard.press('ControlOrMeta+A');
        await page.keyboard.type('4:30 pm');
        await settle(150);
        const s = await timeState('tp');
        const near = await page.evaluate(() => {
            const list = document.querySelector('#tp').closest('[x-data]').querySelector('[data-ds-time-list]');
            const o = list.querySelector('[data-value="16:30"]');
            return o.offsetTop >= list.scrollTop && o.offsetTop + o.offsetHeight <= list.scrollTop + list.clientHeight;
        });
        return (s.open && s.focus === 'tp' && near) || JSON.stringify({ s, near });
    });
    await check('Escape closes the list and is kept from the page; with the list closed it is the page\'s', async () => {
        await page.evaluate(() => { window.cEscapes = 0; document.addEventListener('keydown', (e) => { if (e.key === 'Escape') window.cEscapes++; }, { once: false }); });
        await page.keyboard.press('Escape');
        // Past the list's leave transition.
        await settle(250);
        const shut = await timeState('tp');
        const swallowed = await page.evaluate(() => window.cEscapes);
        await page.keyboard.press('Escape');
        const passed = await page.evaluate(() => window.cEscapes);
        return (!shut.open && swallowed === 0 && passed === 1) || JSON.stringify({ shut, swallowed, passed });
    });
    await check('a press on an option picks it', async () => {
        await page.keyboard.press('Tab');
        await page.click('#tp');
        await settle(150);
        await page.click('#tp ~ * [data-value="12:00"], [data-ds-time-list] [id="tp-1200"]');
        await settle(100);
        const s = await timeState('tp');
        return (s.shown === '12:00 PM' && s.posted === '12:00' && !s.open && s.focus === 'tp') || JSON.stringify(s);
    });
    await check('the clear button empties it and posts nothing', async () => {
        await page.click('#tp ~ button[aria-controls="tp"], button[aria-controls="tp"]');
        await settle(100);
        const s = await timeState('tp');
        return (s.shown === '' && s.posted === '' && s.invalid === null) || JSON.stringify(s);
    });
    await check('it posts HH:MM under its name, and the shown text not at all', async () => {
        await typeTime('tp', '5pm');
        const p = await cPosted();
        return (JSON.stringify(p.starts) === '["17:00"]' && JSON.stringify(p.ends) === '["21:30"]') || JSON.stringify(p);
    });
}

const inlineState = (id) => page.evaluate((i) => {
    const field = document.getElementById(i);
    const root = field.closest('[data-ds-inline-edit]');
    const read = root.querySelector('[data-ds-inline-read]');
    const message = root.querySelector('[data-ds-inline-message]');
    return {
        reading: read.offsetParent !== null, editing: field.offsetParent !== null,
        text: root.querySelector('[data-ds-inline-text]').textContent.trim(), label: read.getAttribute('aria-label'),
        value: field.value, invalid: field.getAttribute('aria-invalid'), message: message.hidden ? null : message.textContent.trim(),
        buttons: root.querySelector('[data-ds-inline-save]')?.offsetParent !== null,
        focus: document.activeElement === read ? 'read' : document.activeElement?.id,
        selected: field.selectionStart === 0 && field.selectionEnd === field.value.length,
        saving: root.hasAttribute('data-ds-saving'), busy: root.getAttribute('aria-busy'),
    };
}, id);

const ieEvents = () => page.evaluate(() => { const e = window.ieEvents ?? []; window.ieEvents = []; return e.join(); });
const readButton = (id) => `[data-ds-inline-edit]:has(#${id}) [data-ds-inline-read]`;

group('inline edit (dsInlineEdit)');
{
    await check('the script shows the text as a button named "Edit Title: Q3 roadmap"; the field hides', async () => {
        const s = await inlineState('ie');
        return (s.reading && !s.editing && s.text === 'Q3 roadmap' && s.label === 'Edit Title: Q3 roadmap') || JSON.stringify(s);
    });
    await check('a press opens the field in its place, focused, the text selected', async () => {
        await page.click(readButton('ie'));
        const s = await inlineState('ie');
        return (!s.reading && s.editing && s.focus === 'ie' && s.selected) || JSON.stringify(s);
    });
    await check('Enter saves: `save` with value and previous, the new text shown, focus back on it, no form submit', async () => {
        await page.evaluate(() => { window.cSubmits = 0; });
        await page.keyboard.type('Q4 roadmap');
        await page.keyboard.press('Enter');
        const s = await inlineState('ie');
        const said = await ieEvents();
        const submits = await page.evaluate(() => window.cSubmits);
        return (s.reading && s.text === 'Q4 roadmap' && s.label === 'Edit Title: Q4 roadmap' && s.focus === 'read' && said === 'save:Q4 roadmap|Q3 roadmap' && submits === 0)
            || JSON.stringify({ s, said, submits });
    });
    await check('Escape cancels: the text goes back, `cancel`, focus back on it', async () => {
        await page.keyboard.press('Enter');
        await page.keyboard.type('nope');
        await page.keyboard.press('Escape');
        const s = await inlineState('ie');
        const said = await ieEvents();
        return (s.reading && s.text === 'Q4 roadmap' && s.value === 'Q4 roadmap' && s.focus === 'read' && said === 'cancel:Q4 roadmap') || JSON.stringify({ s, said });
    });
    await check('a save that changed nothing just closes, saying nothing', async () => {
        await page.keyboard.press('Enter');
        await page.keyboard.press('Enter');
        const s = await inlineState('ie');
        return (s.reading && (await ieEvents()) === '') || JSON.stringify(s);
    });
    await check('leaving saves, and focus stays where the reader went', async () => {
        await page.keyboard.press('Enter');
        await page.keyboard.type('Q1');
        await page.keyboard.press('Tab');
        const s = await inlineState('ie');
        const said = await ieEvents();
        const at = await page.evaluate(() => document.activeElement.closest('[data-ds-inline-edit]')?.querySelector('[data-ds-inline-input]')?.id);
        return (s.reading && s.text === 'Q1' && said === 'save:Q1|Q4 roadmap' && at === 'ie-blur') || JSON.stringify({ s, said, at });
    });
    await check('submit="blur": Enter does not save, leaving does', async () => {
        await page.click(readButton('ie-blur'));
        await page.keyboard.type('Infra');
        await page.keyboard.press('Enter');
        const still = await inlineState('ie-blur');
        await page.focus('#c-after');
        const s = await inlineState('ie-blur');
        const said = await ieEvents();
        return (still.editing && s.reading && s.text === 'Infra' && said === 'blur-save:Infra') || JSON.stringify({ still, s, said });
    });
    await check('submit="buttons", multiline: Enter is a new line, leaving keeps editing, Save saves', async () => {
        await page.click(readButton('ie-btn'));
        await page.keyboard.press('End');
        await page.keyboard.press('Enter');
        await page.keyboard.type('two');
        await page.focus('#c-after');
        const kept = await inlineState('ie-btn');
        await page.click('[data-ds-inline-edit]:has(#ie-btn) [data-ds-inline-save]');
        const s = await inlineState('ie-btn');
        const said = await ieEvents();
        return (kept.editing && kept.buttons && s.reading && s.text === 'Draft\ntwo' && s.focus === 'read' && said === 'btn-save:Draft\ntwo') || JSON.stringify({ kept, s, said });
    });
    await check('a rendered error is drawn editing, invalid, with the message', async () => {
        const s = await inlineState('ie-err');
        return (s.editing && !s.reading && s.invalid === 'true' && s.message === 'Use letters, numbers and dashes.') || JSON.stringify(s);
    });
    await check('an error the host sets after a save reopens the field on the text the reader tried', async () => {
        await page.click(readButton('ie'));
        await page.keyboard.type('Taken');
        await page.keyboard.press('Enter');
        await page.evaluate(() => document.getElementById('ie').closest('[data-ds-inline-edit]').setAttribute('data-ds-error', 'That name is taken.'));
        await settle(100);
        const s = await inlineState('ie');
        await page.keyboard.press('Escape');
        const after = await inlineState('ie');
        await ieEvents();
        return (s.editing && s.value === 'Taken' && s.text === 'Q1' && s.invalid === 'true' && s.message === 'That name is taken.' && s.focus === 'ie'
            && after.reading && after.text === 'Q1' && after.message === null && after.invalid === null) || JSON.stringify({ s, after });
    });
    await check('with `action`, a save submits the form it drew, spoofed, and shows saving', async () => {
        await page.click(readButton('ie-form'));
        await page.keyboard.type('q4');
        await page.keyboard.press('Enter');
        await settle(100);
        const s = await inlineState('ie-form');
        const sent = await page.evaluate(() => window.ieSubmitted);
        return (sent === 'q4|PATCH' && s.saving && s.busy === 'true' && s.reading) || JSON.stringify({ sent, s });
    });
}

group('scroll area');
{
    const edges = (id) => page.evaluate((i) => {
        const o = {};
        for (const e of document.querySelectorAll(`#${i} [data-ds-scroll-edge]`)) o[e.dataset.dsScrollEdge] = Number(getComputedStyle(e).opacity);
        return o;
    }, id);
    const scrollTo = (id, to) => page.evaluate(([i, t]) => {
        const v = document.querySelector(`#${i} [data-ds-scroll-viewport]`);
        v.scrollTop = t === 'end' ? v.scrollHeight : t;
    }, [id, to]);

    await check('plain text: the region is a named Tab stop', async () => {
        const r = await page.evaluate(() => {
            const v = document.querySelector('#sa [data-ds-scroll-viewport]');
            return { tab: v.getAttribute('tabindex'), role: v.getAttribute('role'), name: v.getAttribute('aria-label'), max: v.style.maxHeight };
        });
        return (r.tab === '0' && r.role === 'region' && r.name === 'Release notes' && r.max === '80px') || JSON.stringify(r);
    });
    await check('links inside: no Tab stop of its own, no role without a label', async () => {
        const r = await page.evaluate(() => {
            const v = document.querySelector('#sa-links [data-ds-scroll-viewport]');
            return { tab: v.getAttribute('tabindex'), role: v.getAttribute('role') };
        });
        return (r.tab === null && r.role === null) || JSON.stringify(r);
    });
    await check('the keyboard scrolls it', async () => {
        await scrollTo('sa', 0);
        await page.focus('#sa [data-ds-scroll-viewport]');
        await page.keyboard.press('PageDown');
        await settle(300);
        const top = await page.evaluate(() => document.querySelector('#sa [data-ds-scroll-viewport]').scrollTop);
        return top > 0 || `scrollTop ${top}`;
    });
    await check('the shadows, from CSS: only bottom at the top, both midway, only top at the end', async () => {
        await scrollTo('sa', 0);
        await settle(100);
        const start = await edges('sa');
        await scrollTo('sa', 60);
        await settle(100);
        const mid = await edges('sa');
        await scrollTo('sa', 'end');
        await settle(100);
        const end = await edges('sa');
        return (start.top === 0 && start.bottom > 0.9 && mid.top > 0.9 && mid.bottom > 0.9 && end.top > 0.9 && end.bottom === 0) || JSON.stringify({ start, mid, end });
    });
    await check('content that fits has no shadows', async () => {
        const e = await edges('sa-short');
        return (e.top === 0 && e.bottom === 0) || JSON.stringify(e);
    });
    await check('a labelled box that fits keeps its role but is no Tab stop once measured', async () => {
        const r = await page.evaluate(() => {
            const v = document.querySelector('#sa-short [data-ds-scroll-viewport]');
            return [v.getAttribute('role'), v.getAttribute('tabindex')].join(' ');
        });
        return r === 'region ' || r;
    });
    await check('a link arriving in its content (a morph, an x-for) takes the stop; leaving, gives it back', async () => {
        const tab = () => page.evaluate(() => document.querySelector('#sa [data-ds-scroll-viewport]').getAttribute('tabindex'));
        // While the box itself has focus it keeps its stop, and gives it up
        // once focus leaves: a measurement never drops the reader.
        await page.focus('#sa [data-ds-scroll-viewport]');
        await page.evaluate(() => {
            const a = document.createElement('a');
            a.href = '#notes';
            a.id = 'sa-late-link';
            a.textContent = 'Late link';
            document.querySelector('#sa [data-ds-scroll-viewport]').append(a);
        });
        await settle(150);
        const focused = await tab();
        await page.evaluate(() => document.activeElement?.blur());
        await settle(150);
        const withLink = await tab();
        await page.evaluate(() => document.getElementById('sa-late-link').remove());
        await settle(150);
        const without = await tab();
        return (focused === '0' && withLink === null && without === '0') || JSON.stringify({ focused, withLink, without });
    });
    await check('a re-render that writes the server\'s stop back on a box that fits is corrected', async () => {
        await page.evaluate(() => document.querySelector('#sa-short [data-ds-scroll-viewport]').setAttribute('tabindex', '0'));
        await settle(150);
        const tab = await page.evaluate(() => document.querySelector('#sa-short [data-ds-scroll-viewport]').getAttribute('tabindex'));
        return tab === null || `tabindex ${tab}`;
    });
    await check('where CSS can draw them, the directive leaves the edges alone', async () =>
        (await page.evaluate(() => document.querySelectorAll('[data-ds-scroll-edge][data-ds-shown]').length)) === 0 || 'an edge was marked');
}

group('slider, time picker and inline edit bound with x-model');
{
    const model = () => page.evaluate(() => JSON.parse(document.getElementById('c-model-out').textContent));
    await check('each draws the host\'s value at start', async () => {
        const r = await page.evaluate(() => ({
            sl: document.getElementById('slm').value,
            low: document.getElementById('slmr-low').value, high: document.getElementById('slmr-high').value,
            tp: document.querySelector('#tpm').closest('[x-data]').querySelector('[data-ds-time-value]').value,
            ie: document.querySelector('[data-ds-inline-edit]:has(#iem) [data-ds-inline-text]').textContent.trim(),
        }));
        return (r.sl === '30' && r.low === '10' && r.high === '90' && r.tp === '14:00' && r.ie === 'Ada') || JSON.stringify(r);
    });
    await check('the reader\'s changes reach the host\'s state', async () => {
        await page.focus('#slm');
        await page.keyboard.press('ArrowRight');
        await page.focus('#slmr-high');
        await page.keyboard.press('ArrowLeft');
        await typeTime('tpm', '8:15');
        await page.click(readButton('iem'));
        await page.keyboard.type('Grace');
        await page.keyboard.press('Enter');
        const m = await model();
        return (m.vol === 31 && JSON.stringify(m.range) === '[10,89]' && m.at === '08:15' && m.name === 'Grace') || JSON.stringify(m);
    });
    await check('the host\'s changes are drawn, clamped as the inputs take them', async () => {
        await page.evaluate(() => {
            const s = window.Alpine.$data(document.getElementById('c-model'));
            s.vol = 250; s.range = [70, 20]; s.at = '23:45'; s.name = 'Lin';
        });
        await settle(100);
        const r = await page.evaluate(() => ({
            sl: document.getElementById('slm').value,
            low: document.getElementById('slmr-low').value, high: document.getElementById('slmr-high').value,
            tp: document.getElementById('tpm').value,
            ie: document.querySelector('[data-ds-inline-edit]:has(#iem) [data-ds-inline-text]').textContent.trim(),
        }));
        const m = await model();
        return (r.sl === '100' && r.low === '20' && r.high === '70' && r.tp === '23:45' && r.ie === 'Lin' && m.vol === 100 && JSON.stringify(m.range) === '[20,70]')
            || JSON.stringify({ r, m });
    });
}

group('command palette (dsCommandPalette)');
{
    const cmd = (id = 'cmd') => page.evaluate((i) => {
        const root = document.getElementById(i);
        const input = root.querySelector('[data-ds-command-input]');
        const top = (el) => el.getBoundingClientRect().top;
        return {
            open: root.querySelector('[data-ds-command-panel]').checkVisibility(),
            focus: document.activeElement?.id,
            active: input.getAttribute('aria-activedescendant'),
            selected: [...root.querySelectorAll('[aria-selected=true]')].map((o) => o.id).join(),
            shown: [...root.querySelectorAll('[data-ds-command-item]')].filter((o) => o.checkVisibility()).sort((a, b) => top(a) - top(b)).map((o) => o.id).join(),
            groups: [...root.querySelectorAll('[data-ds-command-group]')].filter((g) => g.checkVisibility()).sort((a, b) => top(a) - top(b)).map((g) => g.id).join(),
            empty: root.querySelector('[data-ds-command-empty]').checkVisibility(),
            value: input.value,
            locked: document.body.classList.contains('overflow-hidden'),
        };
    }, id);
    const openMain = async () => {
        await page.focus('#cmd-field');
        await page.keyboard.press('Control+k');
        await settle(300);
    };
    const keys = async (...list) => {
        const seen = [];
        for (const key of list) {
            await page.keyboard.press(key);
            seen.push((await cmd()).active);
        }
        return seen.join();
    };

    await check('closed at first, the page free to scroll', async () => {
        const s = await cmd();
        return (!s.open && !s.locked) || JSON.stringify(s);
    });
    await check('the field is a combobox over the listbox; the panel a named modal dialog', async () => {
        const r = await page.evaluate(() => {
            const root = document.getElementById('cmd');
            const input = root.querySelector('[data-ds-command-input]');
            const list = root.querySelector('[data-ds-command-list]');
            const panel = root.querySelector('[data-ds-command-panel]');
            return {
                role: input.getAttribute('role'), controls: input.getAttribute('aria-controls') === list.id, listRole: list.getAttribute('role'),
                dialog: `${panel.getAttribute('role')}|${panel.getAttribute('aria-modal')}|${panel.getAttribute('aria-label')}`,
                group: root.querySelector('#cmd-go').getAttribute('role'), named: document.getElementById(root.querySelector('#cmd-go').getAttribute('aria-labelledby'))?.textContent.trim(),
                options: [...list.querySelectorAll('[data-ds-command-item]')].every((o) => o.getAttribute('role') === 'option' && o.tabIndex === -1),
            };
        });
        return (r.role === 'combobox' && r.controls && r.listRole === 'listbox' && r.dialog === 'dialog|true|Command palette' && r.group === 'group' && r.named === 'Go to' && r.options) || JSON.stringify(r);
    });
    await check('Ctrl+K opens it from inside another field: focus in its field, the first option active, the page locked', async () => {
        await openMain();
        const s = await cmd();
        return (s.open && s.focus === 'cmd-input' && s.active === 'ci-invoices' && s.selected === 'ci-invoices' && s.locked) || JSON.stringify(s);
    });
    await check('the arrows pass over a disabled option and wrap; Home and End go to the ends', async () => {
        const seen = await keys('ArrowDown', 'ArrowDown', 'ArrowDown', 'ArrowDown', 'ArrowUp', 'Home', 'End');
        const focus = (await cmd()).focus;
        return (seen === 'ci-customers,ci-new,ci-archive,ci-invoices,ci-archive,ci-invoices,ci-archive' && focus === 'cmd-input') || `${seen} (focus ${focus})`;
    });
    await check('typing filters and ranks: the group with the better match goes first', async () => {
        await page.keyboard.type('ne');
        await settle(50);
        const s = await cmd();
        return (s.shown === 'ci-new,ci-invoices' && s.groups === 'cmd-actions,cmd-go' && s.active === 'ci-new' && !s.empty) || JSON.stringify(s);
    });
    await check('keywords find an option; a group with nothing left goes', async () => {
        await page.fill('#cmd-input', '');
        await page.keyboard.type('hide');
        await settle(50);
        const s = await cmd();
        return (s.shown === 'ci-archive' && s.groups === 'cmd-actions' && s.active === 'ci-archive') || JSON.stringify(s);
    });
    await check('the search event is debounced: one per pause, with the query', async () => {
        await settle(300);
        const got = await page.evaluate(() => window.cmdSearches ?? []);
        return got.at(-1) === 'hide' && !got.includes('h') && !got.includes('hi') || JSON.stringify(got);
    });
    await check('nothing matches: no option, no group, the empty row shown', async () => {
        await page.fill('#cmd-input', '');
        await page.keyboard.type('zzz');
        await settle(50);
        const s = await cmd();
        return (s.shown === '' && s.groups === '' && s.empty && s.active === null) || JSON.stringify(s);
    });
    await check('Escape empties the query and stays open; Escape again closes, focus back where it was', async () => {
        await page.keyboard.press('Escape');
        await settle(50);
        const once = await cmd();
        await page.keyboard.press('Escape');
        await settle(300);
        const twice = await cmd();
        return (once.open && once.value === '' && once.shown.split(',').length === 5 && once.active === 'ci-invoices'
            && !twice.open && twice.focus === 'cmd-field' && !twice.locked) || JSON.stringify({ once, twice });
    });
    await check('reopened, it starts afresh: empty, every option, the first active; a closing search is sent empty', async () => {
        await openMain();
        const s = await cmd();
        const searches = await page.evaluate(() => window.cmdSearches);
        return (s.value === '' && s.shown === 'ci-invoices,ci-customers,ci-settings,ci-new,ci-archive' && s.active === 'ci-invoices' && searches.at(-1) === '') || JSON.stringify({ s, searches });
    });
    await check('Ctrl+K again closes it', async () => {
        await page.keyboard.press('Control+k');
        await settle(300);
        const s = await cmd();
        return (!s.open && s.focus === 'cmd-field') || JSON.stringify(s);
    });
    await check('Enter on a link follows it and closes', async () => {
        await openMain();
        await page.keyboard.type('cust');
        await page.keyboard.press('Enter');
        await settle(300);
        const s = await cmd();
        const hash = await page.evaluate(() => location.hash);
        return (hash === '#customers' && !s.open) || JSON.stringify({ hash, s });
    });
    await check('opened by its event from a button: Enter on an action dispatches it with its value; focus back on the button', async () => {
        await page.click('#cmd-open');
        await settle(300);
        const opened = await cmd();
        await page.keyboard.type('arch');
        await page.keyboard.press('Enter');
        await settle(300);
        const s = await cmd();
        const actions = await page.evaluate(() => window.cmdActions ?? []);
        return (opened.open && opened.focus === 'cmd-input' && actions.join() === 'archive:42' && !s.open && s.focus === 'cmd-open') || JSON.stringify({ opened, s, actions });
    });
    await check('a press on an option runs it; a press on a disabled one does nothing', async () => {
        await page.click('#cmd-open');
        await settle(300);
        await page.click('#ci-settings', { force: true });
        await settle(100);
        const still = await cmd();
        await page.click('#ci-new');
        await settle(300);
        const s = await cmd();
        const actions = await page.evaluate(() => window.cmdActions);
        return (still.open && actions.join() === 'archive:42,create:draft' && !s.open) || JSON.stringify({ still, s, actions });
    });
    await check('the event opens only the palette it names', async () => {
        await page.evaluate(() => window.dispatchEvent(new CustomEvent('open-command-palette', { detail: { name: 'nobody' } })));
        await settle(300);
        const a = await cmd();
        const b = await cmd('cmd-remote');
        return (!a.open && !b.open) || JSON.stringify({ a, b });
    });
    await check('options replaced under it (a re-render): the active one stays active; when it goes, the first is', async () => {
        await openMain();
        await page.keyboard.press('ArrowDown');
        await page.evaluate(() => {
            document.getElementById('ci-invoices').remove();
            const copy = document.getElementById('ci-customers').cloneNode(true);
            copy.id = 'ci-credit';
            copy.dataset.dsLabel = 'Credit notes';
            copy.setAttribute('aria-selected', 'false');
            copy.setAttribute('href', '#credit');
            document.getElementById('cmd-go').append(copy);
        });
        await settle(50);
        const kept = await cmd();
        await page.evaluate(() => document.getElementById('ci-customers').remove());
        await settle(50);
        const moved = await cmd();
        await page.keyboard.press('Escape');
        await settle(300);
        return (kept.active === 'ci-customers' && kept.selected === 'ci-customers' && kept.shown.includes('ci-credit')
            && moved.active === 'ci-credit' && moved.selected === 'ci-credit') || JSON.stringify({ kept, moved });
    });
    await check('a bare-key shortcut ("/") is ignored in a field and opens from anywhere else', async () => {
        await page.focus('#cmd-field');
        await page.fill('#cmd-field', '');
        await page.keyboard.press('/');
        await settle(300);
        const typed = await page.inputValue('#cmd-field');
        const inField = await cmd('cmd-remote');
        await page.focus('#cmd-open');
        await page.keyboard.press('/');
        await settle(300);
        const s = await cmd('cmd-remote');
        return (typed === '/' && !inField.open && s.open && s.focus === 'cmd-remote-input' && s.value === '') || JSON.stringify({ typed, inField, s });
    });
    await check('loading: the list busy, no empty row, a spinner instead of the magnifier', async () => {
        const r = await page.evaluate(() => {
            const root = document.getElementById('cmd-remote');
            return { busy: root.querySelector('[data-ds-command-list]').getAttribute('aria-busy'), empty: root.querySelector('[data-ds-command-empty]').checkVisibility(), spin: Boolean(root.querySelector('.motion-safe\\:animate-spin')) };
        });
        await page.keyboard.press('Escape');
        await settle(300);
        return (r.busy === 'true' && !r.empty && r.spin) || JSON.stringify(r);
    });
    await check('with filter off, typing hides nothing', async () => {
        await page.evaluate(() => {
            const list = document.querySelector('#cmd-remote [data-ds-command-list]');
            list.setAttribute('aria-busy', 'false');
            list.insertAdjacentHTML('beforeend', document.getElementById('ci-archive').outerHTML.replace('id="ci-archive"', 'id="cr-archive"').replace('aria-selected="true"', 'aria-selected="false"'));
        });
        await page.focus('#cmd-open');
        await page.keyboard.press('/');
        await settle(300);
        await page.keyboard.type('zzz');
        await settle(300);
        const s = await cmd('cmd-remote');
        await page.keyboard.press('Escape');
        await page.keyboard.press('Escape');
        await settle(300);
        return (s.shown === 'cr-archive' && s.active === 'cr-archive' && !s.empty) || JSON.stringify(s);
    });
}

group('sortable list (dsSortable)');
{
    const so = () => page.evaluate(() => {
        const root = document.getElementById('so');
        return {
            order: new FormData(document.getElementById('so-form')).getAll('steps[]').join(''),
            shown: [...root.querySelectorAll('[data-ds-sortable-item]')].map((r) => r.dataset.value).join(''),
            status: root.querySelector('[data-ds-sortable-status]').textContent,
            focus: document.activeElement?.getAttribute('aria-label') ?? document.activeElement?.id,
            pressed: [...root.querySelectorAll('[aria-pressed=true]')].map((h) => h.getAttribute('aria-label')).join(),
            events: (window.soEvents ?? []).map((e) => `${e.order.join('')}:${e.moved}:${e.from}>${e.to}`).join(' '),
            dragging: root.hasAttribute('data-dragging'),
            placeholder: root.querySelector('[data-ds-sortable-placeholder]').checkVisibility(),
        };
    });
    const handle = (v) => `#so [data-value="${v}"] [data-ds-sortable-handle]`;

    await check('each row has a named handle, described by the instructions; the fixed row\'s is disabled', async () => {
        const r = await page.evaluate(() => {
            const root = document.getElementById('so');
            const handles = [...root.querySelectorAll('[data-ds-sortable-handle]')];
            const help = document.getElementById(handles[0].getAttribute('aria-describedby'));
            return {
                names: handles.map((h) => h.getAttribute('aria-label')).join('|'),
                visible: handles.every((h) => h.checkVisibility()),
                disabled: handles.map((h) => h.disabled).join(),
                help: help?.textContent.startsWith('Press Space or Enter'),
                list: root.querySelector('[data-ds-sortable-list]').getAttribute('aria-label'),
                buttons: root.querySelectorAll('[data-value=d] [data-ds-sortable-up]').length,
            };
        });
        return (r.names === 'Reorder Alpha|Reorder Bravo|Reorder Charlie third|Reorder Delta' && r.visible && r.disabled === 'false,false,false,true' && r.help && r.list === 'Steps' && r.buttons === 0) || JSON.stringify(r);
    });
    await check('it posts the order shown', async () => (await so()).order === 'abcd' || JSON.stringify(await so()));
    await check('Space picks a row up, announced; the arrows move it, focus staying on its handle', async () => {
        await page.focus(handle('a'));
        await page.keyboard.press('Space');
        await settle(50);
        const picked = await so();
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('ArrowDown');
        await settle(50);
        const moved = await so();
        return (picked.pressed === 'Reorder Alpha' && picked.status === 'Picked up Alpha, position 1 of 4.'
            && moved.order === 'bcad' && moved.focus === 'Reorder Alpha' && moved.status === 'Moved to position 3 of 4.') || JSON.stringify({ picked, moved });
    });
    await check('Escape puts it back, announced, with no reorder event', async () => {
        await page.keyboard.press('Escape');
        await settle(350);
        const s = await so();
        return (s.order === 'abcd' && s.pressed === '' && s.status === 'Cancelled. Alpha is back at position 1 of 4.' && s.events === '' && s.focus === 'Reorder Alpha') || JSON.stringify(s);
    });
    await check('Enter, ArrowDown, Enter: dropped, announced, and one reorder event', async () => {
        await page.keyboard.press('Enter');
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('Enter');
        await settle(350);
        const s = await so();
        return (s.order === 'bacd' && s.pressed === '' && s.status === 'Dropped Alpha at position 2 of 4.' && s.events === 'bacd:a:0>1') || JSON.stringify(s);
    });
    await check('a row can pass the one that stays put', async () => {
        await page.focus(handle('c'));
        await page.keyboard.press('Space');
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('Space');
        await settle(350);
        const s = await so();
        return (s.order === 'badc' && s.events.endsWith('badc:c:2>3')) || JSON.stringify(s);
    });
    await check('the arrows stop at the ends', async () => {
        await page.focus(handle('b'));
        await page.keyboard.press('Space');
        await page.keyboard.press('ArrowUp');
        await settle(50);
        const s = await so();
        await page.keyboard.press('Escape');
        await settle(350);
        return (s.order === 'badc' && s.status === 'Picked up Bravo, position 1 of 4.') || JSON.stringify(s);
    });
    await check('Tab away from a picked-up row drops it there', async () => {
        await page.focus(handle('c'));
        await page.keyboard.press('Space');
        await page.keyboard.press('ArrowUp');
        await page.focus('#so-after');
        await settle(350);
        const s = await so();
        return (s.order === 'bacd' && s.pressed === '' && s.events.endsWith('bacd:c:3>2')) || JSON.stringify(s);
    });
    await check('Move up and Move down move a row at once; an end\'s button is aria-disabled', async () => {
        const ends = await page.evaluate(() => ({
            up: document.querySelector('#so [data-value=b] [data-ds-sortable-up]').getAttribute('aria-disabled'),
            down: document.querySelector('#so [data-value=c] [data-ds-sortable-down]').getAttribute('aria-disabled'),
        }));
        await page.click('#so [data-value=a] [aria-label="Move Alpha up"]');
        await settle(350);
        const s = await so();
        const after = await page.evaluate(() => document.querySelector('#so [data-value=a] [data-ds-sortable-up]').getAttribute('aria-disabled'));
        return (ends.up === 'true' && ends.down === 'false' && s.order === 'abcd' && s.status === 'Moved to position 1 of 4.' && s.events.endsWith('abcd:a:1>0') && after === 'true') || JSON.stringify({ ends, s, after });
    });
    await check('a drag by the handle: the placeholder while it moves, the new order on release', async () => {
        const from = await page.locator(handle('a')).boundingBox();
        const target = await page.locator('#so [data-value=c]').boundingBox();
        await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
        await page.mouse.down();
        await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2 + 10, { steps: 3 });
        await page.mouse.move(from.x + from.width / 2, target.y + target.height / 2 + 4, { steps: 8 });
        await settle(100);
        const during = await so();
        await page.mouse.up();
        await settle(350);
        const s = await so();
        return (during.dragging && during.placeholder && during.order === 'abcd' && s.order === 'bcad' && !s.dragging && !s.placeholder && s.events.endsWith('bcad:a:0>2')) || JSON.stringify({ during, s });
    });
    await check('Escape during a drag puts the row back, with no event', async () => {
        const before = (await so()).events;
        const from = await page.locator(handle('b')).boundingBox();
        await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
        await page.mouse.down();
        await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2 + 80, { steps: 8 });
        await settle(100);
        await page.keyboard.press('Escape');
        await page.mouse.up();
        await settle(350);
        const s = await so();
        return (s.order === 'bcad' && s.events === before && !s.dragging) || JSON.stringify(s);
    });
    await check('a press on the handle with no movement moves nothing', async () => {
        const before = (await so()).events;
        await page.click(handle('c'));
        await settle(100);
        const s = await so();
        return (s.order === 'bcad' && s.events === before) || JSON.stringify(s);
    });
    await check('the fixed row does not move from its handle or its row', async () => {
        await page.focus('#so-after');
        const from = await page.locator('#so [data-value=d]').boundingBox();
        await page.mouse.move(from.x + 20, from.y + from.height / 2);
        await page.mouse.down();
        await page.mouse.move(from.x + 20, from.y - 80, { steps: 6 });
        await page.mouse.up();
        await settle(200);
        return (await so()).order === 'bcad' || JSON.stringify(await so());
    });
}

group('split (dsSplit)');
{
    const sp = () => page.evaluate(() => {
        const w = (id) => Math.round(document.getElementById(id).getBoundingClientRect().width);
        const h = (id) => Math.round(document.getElementById(id).getBoundingClientRect().height);
        const div = (root) => document.querySelector(`#${root} > [data-ds-split-divider]`);
        const aria = (d) => ['aria-controls', 'aria-valuenow', 'aria-valuemin', 'aria-valuemax'].map((a) => d.getAttribute(a)).join('|');
        return {
            files: w('sp-files'), main: w('sp-main'), editor: h('sp-editor'), console: h('sp-console'),
            outer: aria(div('sp')), inner: aria(div('sp-inner')),
            folded: document.getElementById('sp-files').hasAttribute('data-collapsed'),
            hidden: getComputedStyle(document.getElementById('sp-files')).visibility === 'hidden',
            events: (window.spEvents ?? []).join(' '),
            shield: document.querySelector('#sp > [data-ds-split-shield]').checkVisibility(),
        };
    });
    // The first of each: the last pane's divider is never drawn.
    const outer = '#sp > [data-ds-split-divider] >> nth=0';
    const inner = '#sp-inner > [data-ds-split-divider] >> nth=0';
    const reset = () => page.evaluate(() => { window.spEvents = []; });
    // The events, their sizes rounded to whole percents: what they carry is
    // to two places, of the panes' room, which the 1px divider is not in.
    const sent = (events) => events.split(' ').filter(Boolean).map((e) => {
        const [type, name, sizes] = e.split(':');
        return `${type}:${name}${sizes ? ':' + sizes.split('/').map((n) => Math.round(Number(n))).join('/') : ''}`;
    }).join(' ');

    await check('first paint: the panes at their sizes, each divider a focusable, named, valued separator', async () => {
        const s = await sp();
        const r = await page.evaluate(() => [...document.querySelectorAll('#sp [data-ds-split-divider]')].map((d) =>
            `${d.getAttribute('role')}:${d.getAttribute('aria-orientation')}:${d.tabIndex}:${d.getAttribute('aria-label')}:${d.checkVisibility()}`).join(' '));
        // The split is 598px inside its border; 30% of it, and the vertical split's 40%.
        return (Math.abs(s.files - 179) <= 1 && Math.abs(s.console - 102) <= 1 && s.outer === 'sp-files|30|0|60' && s.inner === 'sp-console|40|0|100'
            && r === 'separator:vertical:0:Resize the files:true separator:horizontal:0:Resize the console:true separator:horizontal:0:Resize the console:false separator:vertical:0:Resize the files:false')
            || JSON.stringify({ s, r });
    });
    await check('ArrowRight moves it 1%, Shift 10%; each key sends resize and resized with the sizes', async () => {
        await reset();
        await page.focus(outer);
        await page.keyboard.press('ArrowRight');
        const one = await sp();
        await page.keyboard.press('Shift+ArrowRight');
        const ten = await sp();
        return (one.outer.startsWith('sp-files|31|') && ten.outer.startsWith('sp-files|41|') && Math.abs(ten.files - 245) <= 2
            && sent(ten.events) === 'resize:outer resized:outer:31/69 resize:outer resized:outer:41/59') || JSON.stringify({ one, ten });
    });
    await check('Home and End take the pane to its min and max', async () => {
        await page.keyboard.press('Home');
        const home = await sp();
        await page.keyboard.press('End');
        const end = await sp();
        return (home.files === 100 && end.outer.startsWith('sp-files|60|') && Math.abs(end.files - 359) <= 1) || JSON.stringify({ home, end });
    });
    await check('Enter folds a collapsible pane away, out of Tab\'s reach, and brings it back at its size', async () => {
        await page.keyboard.press('Enter');
        await settle(50);
        const folded = await sp();
        await page.keyboard.press('Enter');
        await settle(50);
        const back = await sp();
        return (folded.folded && folded.hidden && folded.files === 0 && folded.outer.startsWith('sp-files|0|')
            && !back.folded && !back.hidden && Math.abs(back.files - 359) <= 1) || JSON.stringify({ folded, back });
    });
    await check('a double-click on the divider folds it too', async () => {
        await page.dblclick(outer);
        await settle(50);
        const folded = await sp();
        await page.dblclick(outer);
        await settle(50);
        const back = await sp();
        return (folded.folded && !back.folded && Math.abs(back.files - 359) <= 1) || JSON.stringify({ folded, back });
    });
    await check('a drag across the iframe in the other pane is not swallowed: the shield covers it, resize on the way, resized at the end', async () => {
        await page.focus(outer);
        await page.keyboard.press('Home');
        await reset();
        const box = await page.locator(outer).boundingBox();
        const y = box.y + 40;
        await page.mouse.move(box.x + box.width / 2, y);
        await page.mouse.down();
        // Over the iframe in the editor pane all the way.
        await page.mouse.move(box.x + 60, y, { steps: 6 });
        await page.mouse.move(box.x + 120, y, { steps: 6 });
        await settle(50);
        const during = await sp();
        const over = await page.evaluate(([x, yy]) => document.elementFromPoint(x, yy)?.matches('[data-ds-split-shield]'), [box.x + 120, y]);
        await page.mouse.up();
        await settle(50);
        const after = await sp();
        const selected = await page.evaluate(() => String(getSelection()));
        const last = sent(after.events).split(' ');
        return (during.shield && over && Math.abs(after.files - 220) <= 2 && !after.shield && last[0] === 'resize:outer' && last.at(-1) === 'resized:outer:37/63' && selected === '')
            || JSON.stringify({ during, over, after, selected });
    });
    await check('the drag holds the limits', async () => {
        const box = await page.locator(outer).boundingBox();
        await page.mouse.move(box.x + box.width / 2, box.y + 40);
        await page.mouse.down();
        await page.mouse.move(box.x + 400, box.y + 40, { steps: 6 });
        await page.mouse.up();
        await settle(50);
        const wide = await sp();
        return Math.abs(wide.files - 359) <= 1 || JSON.stringify(wide);
    });
    await check('nested: the vertical split\'s divider moves only its panes, its controlled pane being the collapsible one after it', async () => {
        await reset();
        const before = await sp();
        await page.focus(inner);
        await page.keyboard.press('ArrowUp');
        const s = await sp();
        return (s.inner.startsWith('sp-console|41|') && s.console > before.console && s.files === before.files && s.outer === before.outer
            && !s.events.includes(':outer') && s.events.includes('resized:inner')) || JSON.stringify({ before, s });
    });
    await check('and a drag on it, upward, grows the console', async () => {
        const before = await sp();
        const box = await page.locator(inner).boundingBox();
        await page.mouse.move(box.x + 100, box.y + box.height / 2);
        await page.mouse.down();
        await page.mouse.move(box.x + 100, box.y - 30, { steps: 5 });
        await page.mouse.up();
        await settle(50);
        const s = await sp();
        return (Math.abs(s.console - before.console - 30) <= 2 && s.files === before.files) || JSON.stringify({ before, s });
    });
    await check('below stackBelow: stacked at natural size, the dividers gone and out of Tab', async () => {
        const r = await page.evaluate(() => {
            const root = document.getElementById('sp-stack');
            const d = root.querySelector(':scope > [data-ds-split-divider]');
            return { dir: getComputedStyle(root).flexDirection, shown: d.checkVisibility(), a: Math.round(document.getElementById('sp-stack-a').getBoundingClientRect().width) };
        });
        return (r.dir === 'column' && !r.shown && r.a === 600) || JSON.stringify(r);
    });
}

// ---------------------------------------------------------------- batch 15

group('swap button (dsSwap, on the swap recipe)');
{
    const swapLook = (id) => page.evaluate((buttonId) => {
        const button = document.getElementById(buttonId);
        const faces = [...button.querySelectorAll('[data-ds-swap-face]')];
        const shown = faces.filter((f) => getComputedStyle(f).visibility !== 'hidden');
        return {
            width: Math.round(button.getBoundingClientRect().width * 10) / 10,
            shown: shown.map((f) => f.textContent.trim()).join('|'),
            hidden: faces.filter((f) => f.getAttribute('aria-hidden') === 'true' && f.inert).map((f) => f.textContent.trim()).join('|'),
            pressed: button.getAttribute('aria-pressed'),
            status: button.closest('[data-ds-swap]').querySelector('[role=status]').textContent,
        };
    }, id);

    await check('at rest: one face shows, the other is aria-hidden and inert, nothing is announced', async () => {
        const r = await swapLook('sw-click');
        return (r.shown === 'Save' && r.hidden === 'Saved to your library' && r.status === '' && r.pressed === null) || JSON.stringify(r);
    });
    await check('a press swaps the face and announces it, at the width the wider face reserved', async () => {
        const before = await swapLook('sw-click');
        await page.click('#sw-click');
        await settle(250);
        const after = await swapLook('sw-click');
        if (after.shown !== 'Saved to your library' || after.hidden !== 'Save') return JSON.stringify(after);
        if (after.status !== 'Saved to your library') return `announced ${JSON.stringify(after.status)}`;
        return before.width === after.width || `the button went from ${before.width}px to ${after.width}px`;
    });
    await check('and it swaps back by itself after `revert`, 2 s by default', async () => {
        await page.waitForTimeout(2000);
        const r = await swapLook('sw-click');
        return (r.shown === 'Save' && r.status === 'Save') || JSON.stringify(r);
    });
    await check('revert 0 is a toggle: aria-pressed follows each press, and the name stays "Follow"', async () => {
        const seen = [(await swapLook('sw-toggle')).pressed];
        for (let i = 0; i < 2; i++) {
            await page.click('#sw-toggle');
            await settle(250);
            seen.push((await swapLook('sw-toggle')).pressed);
        }
        await page.click('#sw-toggle');
        await settle(250);
        const named = await page.getByRole('button', { name: 'Follow', exact: true, pressed: true }).count();
        const look = await swapLook('sw-toggle');
        await page.click('#sw-toggle');
        await settle(250);
        return (seen.join() === 'false,true,false' && named === 1 && look.shown === 'Following') || JSON.stringify({ seen, named, look });
    });
    await check('`event`: a press leaves it alone, the window event swaps it, and it reverts', async () => {
        await page.click('#sw-event');
        await settle(250);
        const pressed = (await swapLook('sw-event')).shown;
        await page.evaluate(() => window.dispatchEvent(new CustomEvent('b15-saved')));
        await settle(250);
        const heard = await swapLook('sw-event');
        await page.waitForTimeout(700);
        const back = (await swapLook('sw-event')).shown;
        return (pressed === 'Save changes' && heard.shown === 'Saved' && heard.status === 'Saved' && back === 'Save changes') || JSON.stringify({ pressed, heard, back });
    });
    await check('rendered swapped by the server: swapped and pressed from the first paint, and a press undoes it', async () => {
        const first = await swapLook('sw-server');
        await page.click('#sw-server');
        await settle(250);
        const after = await swapLook('sw-server');
        await page.click('#sw-server');
        await settle(250);
        return (first.shown === 'Starred' && first.pressed === 'true' && first.status === '' && after.shown === 'Star' && after.pressed === 'false') || JSON.stringify({ first, after });
    });
    await check('reduced motion: the faces change with no transition', async () => {
        const duration = () => page.evaluate(() => getComputedStyle(document.querySelector('#sw-click [data-ds-swap-face]')).transitionDuration);
        const normal = await duration();
        await page.emulateMedia({ reducedMotion: 'reduce' });
        const reduced = await duration();
        await page.emulateMedia({ reducedMotion: 'no-preference' });
        return (normal !== '0s' && reduced === '0s') || `${normal} normally, ${reduced} reduced`;
    });
}

group('expanding button group (CSS, no script)');
{
    const look = () => page.evaluate(() => {
        const box = (id) => document.getElementById(id).getBoundingClientRect();
        return {
            bold: Math.round(box('exp-bold').width), italic: Math.round(box('exp-italic').width),
            under: Math.round(box('exp-under').width), height: Math.round(box('exp-italic').height),
            after: Math.round(box('exp-after').left),
        };
    });
    await page.mouse.move(0, 0);
    await settle(300);
    const rest = await look();

    await check('the pressed button is open; the others are squares', async () =>
        (rest.bold > rest.height + 20 && Math.abs(rest.italic - rest.height) <= 1 && Math.abs(rest.under - rest.height) <= 1) || JSON.stringify(rest));
    await check('every button keeps its label as its name, though only one shows it', async () => {
        const names = [];
        for (const name of ['Bold', 'Italic', 'Underline']) names.push(await page.locator('#exp').getByRole('button', { name, exact: true }).count());
        return names.join() === '1,1,1' || `found ${names.join()}`;
    });
    await check('hover opens a label, and what sits beside the group does not move', async () => {
        await page.hover('#exp-italic');
        await settle(350);
        const r = await look();
        await page.mouse.move(0, 0);
        await settle(350);
        return (r.italic > r.height + 20 && r.after === rest.after) || JSON.stringify({ rest, hovered: r });
    });
    await check('keyboard focus opens it as hover does', async () => {
        await page.focus('#exp-bold');
        await page.keyboard.press('Tab');
        await settle(350);
        const r = await look();
        const focus = await active();
        await page.focus('#exp-after').catch(() => {});
        await page.evaluate(() => document.activeElement.blur());
        await settle(350);
        return (focus === 'exp-italic' && r.italic > r.height + 20 && Math.abs(r.under - r.height) <= 1) || JSON.stringify({ focus, r });
    });
}

group('icon swap (CSS, reading the state of its button)');
{
    const faces = (id) => page.evaluate((i) => [...document.getElementById(i).children].map((f) => Number(getComputedStyle(f).opacity)), id);

    await check('decorative: aria-hidden, the button keeps the name', async () => {
        const hidden = await page.getAttribute('#is-icon', 'aria-hidden');
        const named = await page.locator('#is-btn').locator('..').getByRole('button', { name: 'Menu', exact: true, expanded: false }).count();
        return (hidden === 'true' && named === 1) || `aria-hidden ${hidden}, ${named} buttons named Menu at rest`;
    });
    await check('aria-expanded on the button turns it: `from` shows, then `to`', async () => {
        const before = await faces('is-icon');
        await page.click('#is-btn');
        await settle(400);
        const after = await faces('is-icon');
        await page.click('#is-btn');
        await settle(400);
        const back = await faces('is-icon');
        return (before.join() === '1,0' && after.join() === '0,1' && back.join() === '1,0') || JSON.stringify({ before, after, back });
    });
    await check('the menu preset is a cross under an expanded button: the middle bar gone, the outer two crossed', async () => {
        const r = await page.evaluate(() => [...document.getElementById('is-bars').children].map((b) => [getComputedStyle(b).rotate, getComputedStyle(b).opacity]));
        return (r[0][0] === '45deg' && r[1][1] === '0' && r[2][0] === '-45deg') || JSON.stringify(r);
    });
    await check('`active` from the server turns it with no button around it', async () =>
        (await faces('is-active')).join() === '0,1' || JSON.stringify(await faces('is-active')));
    await check('reduced motion: it switches with no transition', async () => {
        const duration = () => page.evaluate(() => getComputedStyle(document.getElementById('is-icon').children[0]).transitionDuration);
        const normal = await duration();
        await page.emulateMedia({ reducedMotion: 'reduce' });
        const reduced = await duration();
        await page.emulateMedia({ reducedMotion: 'no-preference' });
        return (normal !== '0s' && reduced === '0s') || `${normal} normally, ${reduced} reduced`;
    });
}

group('user menu (on ds::dropdown)');
{
    const trigger = '#um [data-ds-user-menu-trigger]';
    const open = async () => {
        await page.click(trigger);
        await settle(250);
    };
    const focused = () => page.evaluate(() => {
        const el = document.activeElement;
        return `${el.getAttribute('role')}:${el.getAttribute('aria-label') ?? el.textContent.trim()}`;
    });

    await check('the trigger opens it; the panel is named by whose it is, and focus is on the first item', async () => {
        await open();
        const r = await page.evaluate(() => ({
            shown: document.querySelector('#um [role=menu]').checkVisibility(),
            expanded: document.querySelector('#um [data-ds-user-menu-trigger]').getAttribute('aria-expanded'),
            focus: document.activeElement.id,
        }));
        // The avatar's letters are aria-hidden, so the name is the words.
        r.named = await page.locator('#um [role=menu]').getByRole('group', { name: 'Ada Lovelace ada@example.com Pro', exact: true }).count();
        return (r.shown && r.expanded === 'true' && r.named === 1 && r.focus === 'um-profile') || JSON.stringify(r);
    });
    await check('the arrows walk every item, the theme row and sign-out included, and wrap', async () => {
        const seen = [];
        for (let i = 0; i < 8; i++) {
            await page.keyboard.press('ArrowDown');
            seen.push(await focused());
        }
        const want = ['menuitem:Settings', 'menuitem:Documentation', 'menuitemradio:Light', 'menuitemradio:Dark', 'menuitemradio:System', 'menuitem:Sign out', 'menuitem:Profile', 'menuitem:Settings'];
        return JSON.stringify(seen) === JSON.stringify(want) || seen.join(' → ');
    });
    await check('a theme is a menuitemradio: choosing Dark checks it, darkens the page and closes the menu', async () => {
        await page.keyboard.press('End');
        for (let i = 0; i < 2; i++) await page.keyboard.press('ArrowUp');
        await page.keyboard.press('Enter');
        // The theme's view transition snapshots the whole page, which on this
        // page now takes longer than a fixed wait: wait for the close itself.
        await page.waitForFunction(() => !document.querySelector('#um [role=menu]').checkVisibility(), null, { timeout: 2000 }).catch(() => {});
        await settle(100);
        const r = await page.evaluate(() => ({
            checked: [...document.querySelectorAll('#um-theme [role=menuitemradio]')].map((b) => b.getAttribute('aria-checked')).join(),
            dark: document.documentElement.classList.contains('dark'),
            open: document.querySelector('#um [role=menu]').checkVisibility(),
        }));
        await open();
        await page.click('#um-theme [data-ds-theme-choice="system"]');
        await settle(250);
        await page.evaluate(() => localStorage.removeItem('b15-theme'));
        const restored = await page.evaluate(() => document.documentElement.classList.contains('dark'));
        return (r.checked === 'false,true,false' && r.dark && !r.open && !restored) || JSON.stringify({ ...r, restored });
    });
    await check('sign-out is a real POST form, not a link', async () => {
        await open();
        await page.evaluate(() => { window.b15Sent = []; });
        await page.getByRole('menuitem', { name: 'Sign out' }).click();
        await settle(100);
        const sent = await page.evaluate(() => window.b15Sent);
        return (sent.length === 1 && sent[0].form === 'sign-out' && sent[0].method === 'post' && sent[0].action === '/sign-out') || JSON.stringify(sent);
    });
    await check('Escape closes it and puts focus back on the trigger', async () => {
        await open();
        await page.keyboard.press('Escape');
        await settle(250);
        const r = await page.evaluate(() => ({ open: document.querySelector('#um [role=menu]').checkVisibility(), focus: document.activeElement.matches('[data-ds-user-menu-trigger]') }));
        return (!r.open && r.focus) || JSON.stringify(r);
    });
    await check('compact: the avatar alone, named by the person', async () =>
        (await page.locator('#um-compact').getByRole('button', { name: 'Grace Hopper', exact: true }).count()) === 1 || 'no button named Grace Hopper');
}

group('team switcher (dsTeamSwitcher, on dsPopover)');
{
    const look = (id) => page.evaluate((i) => {
        const root = document.getElementById(i);
        return {
            fallback: root.querySelector('[data-ds-team-fallback]').checkVisibility(),
            trigger: root.querySelector('[data-ds-team-trigger]').checkVisibility(),
            name: root.querySelector('[data-ds-team-trigger] [data-ds-team-name]').textContent.trim(),
            selected: [...root.querySelectorAll('[aria-selected=true]')].map((o) => o.dataset.value).join(),
            select: root.querySelector('[data-ds-team-select]')?.value ?? null,
            open: root.querySelector('[data-ds-team-list]').checkVisibility(),
        };
    }, id);
    const focusedTeam = () => page.evaluate(() => document.activeElement.dataset.value ?? (document.activeElement.matches('[data-ds-team-search]') ? 'search' : document.activeElement.tagName));
    const shownTeams = (id) => page.evaluate((i) => [...document.querySelectorAll(`#${i} [data-ds-team-option]`)]
        .filter((o) => !o.closest('li').hidden)
        .sort((a, b) => Number(a.closest('li').style.order || 0) - Number(b.closest('li').style.order || 0))
        .map((o) => o.dataset.dsLabel).join('|'), id);

    await check('with the script the select is hidden and a trigger shows the current team', async () => {
        const r = await look('tsw');
        return (!r.fallback && r.trigger && r.name === 'Globex' && r.selected === '2' && r.select === '2' && !r.open) || JSON.stringify(r);
    });
    await check('opening puts focus on the current team; the arrows move and wrap', async () => {
        await page.click('#tsw [data-ds-team-trigger]');
        await settle(250);
        const seen = [await focusedTeam()];
        for (const key of ['ArrowDown', 'ArrowDown', 'ArrowUp', 'Home', 'End']) {
            await page.keyboard.press(key);
            seen.push(await focusedTeam());
        }
        return seen.join() === '2,3,1,3,1,3' || seen.join();
    });
    await check('the footer slot is in the panel', async () => page.isVisible('#tsw-create') || 'no Create team button');
    await check('Enter chooses: the trigger, the tick, the select and x-model move, change says { id }, focus returns', async () => {
        await page.evaluate(() => { window.b15Changes = []; });
        await page.keyboard.press('Home');
        await page.keyboard.press('Enter');
        await settle(250);
        const r = await look('tsw');
        const extra = await page.evaluate(() => ({ changes: window.b15Changes, model: document.getElementById('tsw-model').textContent, focus: document.activeElement.matches('#tsw [data-ds-team-trigger]') }));
        return (r.name === 'Acme Inc' && r.selected === '1' && r.select === '1' && !r.open && extra.model === '1' && JSON.stringify(extra.changes) === '["1"]' && extra.focus) || JSON.stringify({ ...r, ...extra });
    });
    await check('past `searchFrom` a search field leads, and takes the focus', async () => {
        await page.click('#tsf [data-ds-team-trigger]');
        await settle(250);
        return (await focusedTeam()) === 'search' || `focus on ${await focusedTeam()}`;
    });
    await check('typing filters and ranks: the name first, the meta below it', async () => {
        await page.keyboard.type('glo');
        await settle(50);
        return (await shownTeams('tsf')) === 'Globex|Cyberdyne' || await shownTeams('tsf');
    });
    await check('nothing matching says so; ArrowDown enters the list and ArrowUp from its top goes back to the field', async () => {
        await page.keyboard.type('zz');
        const empty = await page.isVisible('#tsf [data-ds-team-empty]');
        await page.keyboard.press('Control+A');
        await page.keyboard.press('Backspace');
        await page.keyboard.press('ArrowDown');
        const into = await focusedTeam();
        await page.keyboard.press('ArrowUp');
        const back = await focusedTeam();
        const changes = await page.evaluate(() => window.b15Changes.length);
        return (empty && into === '1' && back === 'search' && changes === 1) || JSON.stringify({ empty, into, back, changes });
    });
    await check('Enter in the field chooses the first match, and the form posts it, spoofed to PUT', async () => {
        await page.evaluate(() => { window.b15Sent = []; });
        await page.keyboard.type('hoo');
        await page.keyboard.press('Enter');
        await settle(250);
        const sent = await page.evaluate(() => window.b15Sent);
        const r = await look('tsf');
        return (sent.length === 1 && sent[0].method === 'post' && sent[0].action === '/teams/switch' && sent[0].data._method === 'PUT' && sent[0].data.team === '5' && r.name === 'Hooli' && !r.open) || JSON.stringify({ sent, r });
    });
    await check('each opening starts from the whole list', async () => {
        await page.click('#tsf [data-ds-team-trigger]');
        await settle(250);
        const r = { value: await page.inputValue('#tsf [data-ds-team-search]'), count: (await shownTeams('tsf')).split('|').length };
        await page.keyboard.press('Escape');
        await settle(250);
        return (r.value === '' && r.count === 8) || JSON.stringify(r);
    });
    await check('every team a link: choosing one goes there', async () => {
        await page.click('#tsl [data-ds-team-trigger]');
        await settle(250);
        await page.click('#tsl [data-ds-team-option][data-value="1"]');
        await settle(250);
        const r = { hash: await page.evaluate(() => location.hash), open: (await look('tsl')).open };
        return (r.hash === '#team-1' && !r.open) || JSON.stringify(r);
    });
}

group('money input (dsMoneyInput)');
{
    const money = (id) => page.evaluate((i) => {
        const field = document.getElementById(i);
        const root = field.closest('[data-ds-money]');
        const hidden = root.querySelector('[data-ds-money-value]');
        return { shown: field.value, posted: hidden.value, named: hidden.getAttribute('name'), fieldName: field.getAttribute('name'), invalid: field.getAttribute('aria-invalid'), message: field.validationMessage };
    }, id);
    const retype = async (id, text) => {
        await page.click(`#${id}`);
        await page.keyboard.press('Control+A');
        await page.keyboard.press('Backspace');
        await page.keyboard.type(text);
    };

    await check('with the script the amount posts as digits from the hidden input, and the field has no name', async () => {
        const r = await money('mi');
        return (r.shown === '1,234.50' && r.posted === '1234.50' && r.named === 'price' && r.fieldName === null) || JSON.stringify(r);
    });
    await check('typing groups as it goes, in lakhs for en-IN', async () => {
        await retype('mi-in', '1234567');
        const r = await money('mi-in');
        return (r.shown === '12,34,567' && r.posted === '1234567.00') || JSON.stringify(r);
    });
    await check('the caret stays where it was when a group separator arrives before it', async () => {
        await retype('mi-in', '1234');
        await page.keyboard.press('Home');
        await page.keyboard.press('ArrowRight');
        await page.keyboard.type('5');
        const r = { ...(await money('mi-in')), caret: await page.evaluate(() => document.activeElement.selectionStart) };
        return (r.shown === '15,234' && r.caret === 2) || JSON.stringify(r);
    });
    await check('Backspace just after a separator deletes the digit before it', async () => {
        await retype('mi-in', '15234');
        await page.keyboard.press('Home');
        for (let i = 0; i < 3; i++) await page.keyboard.press('ArrowRight');
        await page.keyboard.press('Backspace');
        const r = await money('mi-in');
        return r.shown === '1,234' || JSON.stringify(r);
    });
    await check('in de, the "." key types the decimal comma; a minus at the start with allowNegative', async () => {
        await retype('mi-de', '-1234.5');
        const r = await money('mi-de');
        return (r.shown === '-1.234,5' && r.posted === '-1234.50') || JSON.stringify(r);
    });
    await check('a pasted amount with a symbol and the other locale\'s marks is read, and rounded on leaving', async () => {
        await retype('mi-de', '');
        await page.evaluate(() => {
            const field = document.getElementById('mi-de');
            const data = new DataTransfer();
            data.setData('text/plain', '$1,234.567');
            field.dispatchEvent(new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true }));
        });
        await page.keyboard.press('Tab');
        const r = await money('mi-de');
        return (r.shown === '1.234,57' && r.posted === '1234.57') || JSON.stringify(r);
    });
    await check('letters are refused', async () => {
        await retype('mi', '12ab3');
        const r = await money('mi');
        return r.shown === '123' || JSON.stringify(r);
    });
    await check('leaving pads to the places, and an amount under min is invalid with the browser\'s message', async () => {
        await retype('mi', '0.5');
        await page.keyboard.press('Tab');
        const r = await money('mi');
        return (r.shown === '0.50' && r.invalid === 'true' && /at least/.test(r.message)) || JSON.stringify(r);
    });
    await check('back in range, it is valid again', async () => {
        await retype('mi', '12');
        await page.keyboard.press('Tab');
        const r = await money('mi');
        return (r.shown === '12.00' && r.invalid === null && r.message === '' && r.posted === '12.00') || JSON.stringify(r);
    });
    await check('choosing JPY rounds the amount to no places; BHD shows three', async () => {
        await page.selectOption('#mi-cur ~ * select, [data-ds-money]:has(#mi-cur) [data-ds-money-currency]', 'JPY');
        const jpy = await money('mi-cur');
        await page.selectOption('[data-ds-money]:has(#mi-cur) [data-ds-money-currency]', 'BHD');
        const bhd = await money('mi-cur');
        return (jpy.shown === '12' && jpy.posted === '12' && bhd.shown === '12.000' && bhd.posted === '12.000') || JSON.stringify({ jpy, bhd });
    });
    await check('minor units: 1999 shows as 19.99 and posts 1999', async () => {
        const r = await money('mi-minor');
        await retype('mi-minor', '5.5');
        await page.keyboard.press('Tab');
        const after = await money('mi-minor');
        return (r.shown === '19.99' && r.posted === '1999' && after.posted === '550') || JSON.stringify({ r, after });
    });
    await check('x-model: the host\'s value is shown, typing reaches it, and a value it sets is drawn', async () => {
        const first = await money('mi-model');
        await retype('mi-model', '7.25');
        const typed = await page.locator('#mi-out').innerText();
        await page.evaluate(() => { Alpine.$data(document.getElementById('mi-out')).tip = '1234567.8'; });
        await settle(50);
        const set = await money('mi-model');
        return (first.shown === '2.50' && typed === '7.25' && set.shown === '1,234,567.80' && set.posted === '1234567.80') || JSON.stringify({ first, typed, set });
    });
}

group('phone input (dsPhoneInput, on dsPopover)');
{
    const phone = (id) => page.evaluate((i) => {
        const field = document.getElementById(i);
        const root = field.closest('[data-ds-phone]');
        const trigger = root.querySelector('[data-ds-phone-trigger]');
        return {
            shown: field.value,
            posted: root.querySelector('[data-ds-phone-value]').value,
            iso: trigger.querySelector('[data-ds-phone-iso]').textContent.trim(),
            trigger: trigger.checkVisibility(),
            select: root.querySelector('[data-ds-phone-select]').checkVisibility(),
            invalid: field.getAttribute('aria-invalid'),
            note: root.querySelector('[data-ds-phone-note]').hidden ? '' : root.querySelector('[data-ds-phone-note]').textContent.trim(),
            open: root.querySelector('[data-ds-popover-panel], [role=dialog]')?.checkVisibility() ?? false,
        };
    }, id);
    const retype = async (id, text) => {
        await page.click(`#${id}`);
        await page.keyboard.press('Control+A');
        await page.keyboard.press('Backspace');
        await page.keyboard.type(text);
    };
    const shownCountries = (id) => page.evaluate((i) => [...document.getElementById(i).closest('[data-ds-phone]').querySelectorAll('[data-ds-phone-option]')]
        .filter((o) => !o.closest('li').hidden)
        .sort((a, b) => Number(a.closest('li').style.order || 0) - Number(b.closest('li').style.order || 0))
        .map((o) => o.dataset.value).slice(0, 4).join('|'), id);

    await check('with the script the select is hidden and the trigger shows the country', async () => {
        const r = await phone('ph');
        return (r.trigger && !r.select && r.iso === 'GB' && r.posted === '') || JSON.stringify(r);
    });
    await check('typing masks the number, and the trunk 0 is dropped from E.164', async () => {
        await retype('ph', '07911123456');
        const r = await phone('ph');
        return (r.shown === '07911 123456' && r.posted === '+447911123456') || JSON.stringify(r);
    });
    await check('a number typed with + chooses its country, the primary one of a shared code', async () => {
        await retype('ph', '+1 415 555 0123');
        const r = await phone('ph');
        return (r.iso === 'US' && r.shown === '(415) 555-0123' && r.posted === '+14155550123') || JSON.stringify(r);
    });
    await check('a number clearly too short is marked on leaving, and the form still submits', async () => {
        await retype('ph', '41555');
        await page.keyboard.press('Tab');
        const r = await phone('ph');
        const valid = await page.evaluate(() => document.getElementById('b16-form').checkValidity());
        return (r.invalid === 'true' && /too short/.test(r.note) && valid) || JSON.stringify({ ...r, valid });
    });
    await check('the picker searches by name, and choosing keeps the number, closes and returns focus', async () => {
        await page.click('[data-ds-phone]:has(#ph) [data-ds-phone-trigger]');
        await settle(250);
        await page.keyboard.type('germ');
        await settle(50);
        const first = await shownCountries('ph');
        await page.keyboard.press('Enter');
        await settle(250);
        const r = await phone('ph');
        const focus = await page.evaluate(() => document.activeElement.matches('[data-ds-phone]:has(#ph) [data-ds-phone-trigger]'));
        return (first.startsWith('DE') && r.iso === 'DE' && r.posted === '+4941555' && !r.open && focus) || JSON.stringify({ first, ...r, focus });
    });
    await check('by ISO code first, and by dial code', async () => {
        await page.click('[data-ds-phone]:has(#ph) [data-ds-phone-trigger]');
        await settle(250);
        await page.keyboard.type('gb');
        const iso = await shownCountries('ph');
        await page.keyboard.press('Control+A');
        await page.keyboard.type('+44');
        const dial = await shownCountries('ph');
        await page.keyboard.press('Escape');
        await settle(250);
        return (iso.startsWith('GB') && dial === 'GB|GG|IM|JE') || JSON.stringify({ iso, dial });
    });
    await check('countryName posts the ISO code beside E.164', async () => {
        await page.click('#b16-submit');
        const sent = Object.fromEntries((await page.evaluate(() => window.b16Sent)).filter(([k]) => ['phone', 'phone_country', 'few', 'phone[country]'].includes(k)));
        return (sent.phone === '+4941555' && sent.phone_country === 'DE' && sent.few === '+33612345678' && !('phone[country]' in sent)) || JSON.stringify(sent);
    });
    await check('three countries: no search field, and focus starts on the current one', async () => {
        await page.click('[data-ds-phone]:has(#ph-few) [data-ds-phone-trigger]');
        await settle(250);
        const r = await page.evaluate(() => ({ search: Boolean(document.getElementById('ph-few').closest('[data-ds-phone]').querySelector('[data-ds-phone-search]')), focus: document.activeElement.dataset.value }));
        // In name order, France then Ireland.
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('Enter');
        await settle(250);
        const after = await phone('ph-few');
        return (!r.search && r.focus === 'FR' && after.iso === 'IE' && after.posted === '+353612345678') || JSON.stringify({ ...r, after });
    });
    await check('x-model: E.164 in, the country chosen from it; a value the host sets is drawn', async () => {
        const first = await phone('ph-model');
        await page.evaluate(() => { Alpine.$data(document.getElementById('ph-out')).tel = '+447911123456'; });
        await settle(50);
        const set = await phone('ph-model');
        await retype('ph-model', '07700900123');
        const typed = await page.locator('#ph-out').innerText();
        return (first.iso === 'IN' && first.shown === '98765 43210' && set.iso === 'GB' && set.shown === '7911 123456' && typed === '+447700900123') || JSON.stringify({ first, set, typed });
    });
}

group('expanding search (ds::input expanding, dsSearch)');
{
    const box = (id) => page.evaluate((i) => {
        const field = document.getElementById(i);
        const root = field.closest('[data-ds-search]');
        return { width: Math.round(field.getBoundingClientRect().width), value: field.value, focus: document.activeElement === field ? 'field' : document.activeElement.matches('[data-ds-search-button]') ? 'button' : document.activeElement.id || document.activeElement.tagName, after: Math.round(document.getElementById('srch-after').getBoundingClientRect().left), before: Math.round(document.getElementById('ov-before').getBoundingClientRect().left), root: Math.round(root.getBoundingClientRect().width) };
    }, id);
    const reduced = () => page.emulateMedia({ reducedMotion: 'reduce' });
    await reduced();

    await check('collapsed it is an icon button\'s square, named by its label', async () => {
        const r = await box('srch');
        const name = await page.locator('[data-ds-search]:has(#srch) [data-ds-search-button]').getAttribute('aria-label');
        return (r.width === 36 && name === 'Search') || JSON.stringify({ ...r, name });
    });
    await check('focus widens it and pushes what follows; typing holds it open after focus leaves', async () => {
        const start = await box('srch');
        await page.click('#srch');
        await settle(50);
        const open = await box('srch');
        await page.keyboard.type('acme');
        await page.click('#srch-after');
        await settle(50);
        const left = await box('srch');
        return (open.width === 256 && open.after > start.after + 200 && left.width === 256 && left.value === 'acme') || JSON.stringify({ start, open, left });
    });
    await check('Escape clears first, then collapses with focus on its button', async () => {
        await page.click('#srch');
        await page.keyboard.press('Escape');
        const cleared = await box('srch');
        await page.keyboard.press('Escape');
        await settle(50);
        const closed = await box('srch');
        return (cleared.value === '' && cleared.focus === 'field' && cleared.width === 256 && closed.focus === 'button' && closed.width === 36) || JSON.stringify({ cleared, closed });
    });
    await check('a key typed on the button goes into the field', async () => {
        await page.keyboard.type('x');
        const r = await box('srch');
        await page.keyboard.press('Escape');
        await page.keyboard.press('Escape');
        return (r.focus === 'field' && r.value === 'x') || JSON.stringify(r);
    });
    await check('its shortcut opens it from the page, and not from inside another field', async () => {
        await page.click('#srch-after');
        await page.keyboard.press('f');
        const fromPage = await box('srch');
        await page.click('#mi');
        await page.keyboard.press('f');
        const fromField = await box('srch');
        return (fromPage.focus === 'field' && fromField.focus === 'mi') || JSON.stringify({ fromPage, fromField });
    });
    await check('overlay grows over what is before it, and nothing on the page moves', async () => {
        const start = await box('srch-ov');
        await page.click('#srch-ov');
        await settle(50);
        const open = await box('srch-ov');
        await page.click('#srch-after');
        await settle(50);
        const closed = await box('srch-ov');
        return (start.width === 36 && open.width === 256 && open.before === start.before && open.root === start.root && closed.width === 36) || JSON.stringify({ start, open, closed });
    });
    await page.emulateMedia({ reducedMotion: null });
}

group('shortcut input (dsShortcutInput) and kbd shortcut (x-ds-shortcut)');
{
    const rec = (id) => `[data-ds-shortcut-input]:has(#${id}) [data-ds-shortcut-record]`;
    const sc = (id) => page.evaluate((i) => {
        const text = document.getElementById(i);
        const root = text.closest('[data-ds-shortcut-input]');
        const button = root.querySelector('[data-ds-shortcut-record]');
        const note = root.querySelector('[data-ds-shortcut-note]');
        return {
            value: text.value,
            text: text.checkVisibility(),
            button: button.checkVisibility(),
            recording: button.hasAttribute('data-ds-recording'),
            keys: [...button.querySelectorAll('[data-ds-kbd-caps] kbd')].map((k) => k.textContent).join(' '),
            note: note.hidden ? '' : note.textContent.trim(),
            live: root.querySelector('[data-ds-shortcut-live]').textContent,
            focus: document.activeElement === button ? 'recorder' : document.activeElement.getAttribute('aria-label') ?? document.activeElement.id ?? document.activeElement.tagName,
        };
    }, id);

    await check('with the script the text field is hidden and the recorder shows the keys; its name is the label and the keys', async () => {
        const r = await sc('sc');
        const name = await page.evaluate((s) => document.querySelector(s).getAttribute('aria-labelledby').split(' ').map((i) => document.getElementById(i).textContent.replace(/\s+/g, ' ').trim()).join(' '), rec('sc'));
        return (!r.text && r.button && r.value === 'mod+k' && r.keys === 'Ctrl K' && /^Open search .*Control\+K/.test(name)) || JSON.stringify({ ...r, name });
    });
    await check('Enter starts recording, and says so', async () => {
        await page.focus(rec('sc'));
        await page.keyboard.press('Enter');
        await settle(50);
        const r = await sc('sc');
        return (r.recording && /Recording/.test(r.live)) || JSON.stringify(r);
    });
    await check('a modifier alone completes nothing; a bare key is refused', async () => {
        await page.keyboard.press('Shift');
        const lone = await sc('sc');
        await page.keyboard.press('k');
        await settle(50);
        const bare = await sc('sc');
        return (lone.recording && bare.recording && bare.value === 'mod+k' && /Hold Ctrl or Alt/.test(bare.note)) || JSON.stringify({ lone, bare });
    });
    await check('the browser\'s own shortcut is refused, inline and aloud', async () => {
        await page.keyboard.press('Control+w');
        await settle(50);
        const r = await sc('sc');
        return (r.recording && r.value === 'mod+k' && /Control\+W belongs to the browser/.test(r.note) && /belongs/.test(r.live)) || JSON.stringify(r);
    });
    await check('a combination in conflicts is kept, with "Already used by", and change says { value, previous }', async () => {
        await page.evaluate(() => { window.b16Changes = []; });
        await page.keyboard.press('Control+j');
        await settle(50);
        const r = await sc('sc');
        const changes = await page.evaluate(() => window.b16Changes);
        return (!r.recording && r.value === 'mod+j' && r.keys === 'Ctrl J' && r.note === 'Already used by Jump to.' && JSON.stringify(changes) === '[{"value":"mod+j","previous":"mod+k"}]') || JSON.stringify({ ...r, changes });
    });
    await check('recording takes the key from the page: the command palette\'s Ctrl+K does not open it', async () => {
        await page.keyboard.press('Enter');
        await page.keyboard.press('Control+k');
        await settle(250);
        const r = await sc('sc');
        const palette = await page.evaluate(() => [...document.querySelectorAll('[data-ds-command-palette] [role=dialog], [data-ds-command-palette]')].some((d) => d.checkVisibility() && d.querySelector('[role=combobox]')?.checkVisibility()));
        return (r.value === 'mod+k' && !palette) || JSON.stringify({ ...r, palette });
    });
    await check('Escape cancels and keeps the value; Backspace clears', async () => {
        await page.keyboard.press('Space');
        await settle(50);
        await page.keyboard.press('Escape');
        const cancelled = await sc('sc');
        await page.keyboard.press('Backspace');
        await settle(50);
        const cleared = await sc('sc');
        return (!cancelled.recording && cancelled.value === 'mod+k' && cleared.value === '' && /cleared/.test(cleared.live)) || JSON.stringify({ cancelled, cleared });
    });
    await check('Tab is never taken: it cancels and moves on', async () => {
        await page.keyboard.press('Enter');
        await page.keyboard.press('Tab');
        await settle(50);
        const r = await sc('sc');
        const moved = await page.evaluate(() => !document.activeElement.closest('[data-ds-shortcut-input]:has(#sc)'));
        return (!r.recording && moved) || JSON.stringify({ ...r, moved });
    });
    await check('allowBare takes a key on its own', async () => {
        await page.click(rec('sc-bare'));
        await page.keyboard.press('n');
        await settle(50);
        const r = await sc('sc-bare');
        return (r.value === 'n' && r.keys === 'N' && !r.recording) || JSON.stringify(r);
    });
    await check('the clear button empties it and puts focus back on the recorder', async () => {
        await page.click('[data-ds-shortcut-input]:has(#sc-bare) [data-ds-shortcut-clear]');
        const r = await sc('sc-bare');
        return (r.value === '' && r.focus === 'recorder') || JSON.stringify(r);
    });
    await check('x-model: the host\'s value is drawn, and a recorded one reaches it', async () => {
        const first = await sc('sc-model');
        await page.evaluate(() => { Alpine.$data(document.getElementById('sc-out')).keys = 'Shift+Ctrl+P'; });
        await settle(50);
        const set = await sc('sc-model');
        await page.click(rec('sc-model'));
        await page.keyboard.press('Control+Alt+m');
        await settle(50);
        const out = await page.locator('#sc-out').innerText();
        return (first.keys === 'Alt N' && set.value === 'ctrl+shift+p' && set.keys === 'Ctrl Shift P' && out === 'mod+alt+m') || JSON.stringify({ first, set, out });
    });
    await check('it posts the string under its name', async () => {
        await page.click('#b16-submit');
        const sent = Object.fromEntries((await page.evaluate(() => window.b16Sent)).filter(([k]) => ['sc', 'bare', 'keys'].includes(k)));
        return (sent.sc === '' && sent.bare === '' && sent.keys === 'mod+alt+m') || JSON.stringify(sent);
    });
    await check('kbd shortcut: words off a Mac, caps hidden from screen readers, and a change of data-ds-shortcut redraws', async () => {
        const r = await page.evaluate(async () => {
            const k = document.getElementById('kbd-sc');
            const before = { words: k.querySelector('[data-ds-kbd-words]').textContent, caps: k.querySelector('[data-ds-kbd-caps]').textContent, hidden: k.querySelector('[data-ds-kbd-caps]').getAttribute('aria-hidden') };
            k.dataset.dsShortcut = 'alt+arrowup';
            await new Promise((r) => setTimeout(r, 20));
            return { ...before, after: k.querySelector('[data-ds-kbd-caps]').textContent, said: k.querySelector('[data-ds-kbd-words]').textContent };
        });
        return (r.words === 'Control+Shift+K' && r.caps === 'Ctrl+Shift+K' && r.hidden === 'true' && r.after === 'Alt+↑' && r.said === 'Alt+Up Arrow') || JSON.stringify(r);
    });
}

group('mention input (dsMention)');
{
    const mention = (id) => page.evaluate((i) => {
        const field = document.getElementById(i);
        const root = field.closest('[data-ds-mention]');
        const panel = root.querySelector('[data-ds-mention-panel]');
        const rows = [...root.querySelectorAll('[data-ds-mention-option]')]
            .filter((o) => !o.hidden)
            .sort((a, b) => (Number(a.style.order) || 0) - (Number(b.style.order) || 0));
        return {
            value: field.value,
            role: field.getAttribute('role'),
            expanded: field.getAttribute('aria-expanded'),
            active: field.getAttribute('aria-activedescendant'),
            open: panel.checkVisibility(),
            rows: rows.map((o) => o.dataset.dsLabel + (o.getAttribute('aria-selected') === 'true' ? '*' : '')).join('|'),
            activeIsRow: rows.some((o) => o.id === field.getAttribute('aria-activedescendant') && o.getAttribute('aria-selected') === 'true'),
            ids: [...root.querySelectorAll('[data-ds-mention-ids] input')].map((n) => `${n.name}=${n.value}${n.disabled ? ' off' : ''}`).join(),
            busy: root.querySelector('[role=listbox]').getAttribute('aria-busy'),
            empty: root.querySelector('[data-ds-mention-empty]')?.checkVisibility() ?? false,
            focused: document.activeElement === field,
        };
    }, id);
    const typeInto = async (id, text) => {
        await page.evaluate((i) => document.getElementById(i).scrollIntoView({ block: 'center' }), id);
        await page.click(`#${id}`);
        await page.keyboard.press('Control+End');
        await page.keyboard.type(text);
        await settle(60);
    };
    const boxes = (id) => page.evaluate((i) => {
        const field = document.getElementById(i);
        const panel = field.closest('[data-ds-mention]').querySelector('[data-ds-mention-panel]');
        const f = field.getBoundingClientRect();
        const p = panel.getBoundingClientRect();
        const cs = getComputedStyle(field);
        return {
            field: { left: f.left, top: f.top, right: f.right, bottom: f.bottom },
            panel: { left: p.left, top: p.top, right: p.right, bottom: p.bottom },
            line: parseFloat(cs.lineHeight),
            padTop: parseFloat(cs.paddingTop) + field.clientTop,
            scrollTop: field.scrollTop,
            side: panel.dataset.side,
        };
    }, id);

    await check('with the script the field is a combobox, closed, and the server\'s mention posts its id', async () => {
        const r = await mention('mn');
        return (r.role === 'combobox' && r.expanded === 'false' && !r.open && r.ids === 'body_mentions[]=9') || JSON.stringify(r);
    });
    await check('typing @ at the start of a word opens its list; the letters after it rank the rows, first active', async () => {
        await typeInto('mn', ' and @ma');
        const r = await mention('mn');
        return (r.open && r.expanded === 'true' && r.rows.startsWith('Maya Patel*|Omar Malik') && r.activeIsRow && !r.rows.includes('Ade')) || JSON.stringify(r);
    });
    await check('Down moves the active row; Enter writes it in with a space, closes, and posts its id', async () => {
        await page.keyboard.press('ArrowDown');
        const moved = (await mention('mn')).rows;
        await page.keyboard.press('Enter');
        await settle(60);
        const r = await mention('mn');
        return (moved.startsWith('Maya Patel|Omar Malik*') && r.value === 'Thanks @Ade Okafor and @Omar Malik ' && !r.open && r.expanded === 'false' && r.active === null && r.ids === 'body_mentions[]=9,body_mentions[]=8') || JSON.stringify({ moved, r });
    });
    await check('# opens the other trigger\'s rows, and Tab writes one in without leaving the field', async () => {
        await page.keyboard.type('see #dar');
        await settle(60);
        const open = await mention('mn');
        await page.keyboard.press('Tab');
        await settle(60);
        const r = await mention('mn');
        return (open.rows === 'Dark mode chart*' && r.value.endsWith('see #Dark mode chart ') && r.focused && r.ids.endsWith('body_mentions[]=102')) || JSON.stringify({ open, r });
    });
    await check('an @ inside a word (ada@example.com) does not open it', async () => {
        await page.keyboard.type('ada@ex');
        await settle(60);
        const r = await mention('mn');
        return !r.open || JSON.stringify(r);
    });
    await check('no match says so in the status region; a space then closes it', async () => {
        await page.keyboard.type(' @zz');
        await settle(60);
        const none = await mention('mn');
        await page.keyboard.type(' ');
        await settle(60);
        const r = await mention('mn');
        return (none.open && none.empty && none.rows === '' && !r.open) || JSON.stringify({ none, r });
    });
    await check('Escape closes the list and nothing else; typing on in that word does not reopen it', async () => {
        await page.keyboard.type('@sa');
        await settle(60);
        const open = (await mention('mn')).open;
        await page.keyboard.press('Escape');
        await settle(60);
        const closed = await mention('mn');
        await page.keyboard.type('m');
        await settle(60);
        const r = await mention('mn');
        return (open && !closed.open && closed.focused && closed.value.endsWith('@sa') && !r.open) || JSON.stringify({ open, closed, r });
    });
    await check('breaking a mention\'s text stops its id posting, and Undo brings it back', async () => {
        await page.evaluate(() => document.getElementById('mn').setSelectionRange(10, 10));
        await page.keyboard.type('x');
        await settle(60);
        const broken = await mention('mn');
        await page.keyboard.press('Control+z');
        await settle(60);
        const undone = await mention('mn');
        return (broken.value.startsWith('Thanks @Adxe') && broken.ids.startsWith('body_mentions[]=9 off') && undone.value.startsWith('Thanks @Ade Okafor') && undone.ids.startsWith('body_mentions[]=9,')) || JSON.stringify({ broken, undone });
    });
    await check('a token insert writes @[label](id), and with atomic one Backspace deletes the whole mention', async () => {
        await typeInto('mn-token', 'cc @sam');
        await page.keyboard.press('Enter');
        await settle(60);
        const inserted = await mention('mn-token');
        await page.keyboard.press('Backspace');
        await page.keyboard.press('Backspace');
        await settle(60);
        const r = await mention('mn-token');
        return (inserted.value === 'cc @[Sam Rivera](10) ' && inserted.ids === 'post[update_mentions][]=10' && r.value === 'cc ' && r.ids === 'post[update_mentions][]=10 off') || JSON.stringify({ inserted, r });
    });
    await check('minChars 1 waits for a letter; x-model gets the text, and text the host sets is shown with its mentions', async () => {
        await typeInto('mn-model', ' @');
        const waiting = (await mention('mn-model')).open;
        await page.keyboard.type('a');
        await settle(60);
        const open = await mention('mn-model');
        await page.keyboard.press('Enter');
        await settle(60);
        const typed = await page.locator('#mn-out').innerText();
        await page.evaluate(() => { Alpine.$data(document.getElementById('mn-out')).note = 'Ask @Maya Patel'; });
        await settle(60);
        const set = await mention('mn-model');
        return (!waiting && open.open && open.rows.startsWith('Ade Okafor*') && typed === 'hi @Ade Okafor' && set.value === 'Ask @Maya Patel' && set.ids === 'note_mentions[]=9 off,note_mentions[]=7' && !set.open) || JSON.stringify({ waiting, open, typed, set });
    });
    await check('each query dispatches search { trigger, query } from the field once typing stops; loading is said, not "No matches"', async () => {
        await page.evaluate(() => { window.b17Search = []; });
        await typeInto('mn-remote', '@jo');
        await settle(350);
        const r = await mention('mn-remote');
        const said = await page.evaluate(() => document.querySelector('[data-ds-mention]:has(#mn-remote) [role=status]').innerText.trim());
        const events = await page.evaluate(() => JSON.stringify(window.b17Search));
        await page.keyboard.press('Escape');
        return (events === '[{"trigger":"@","query":"jo"}]' && r.open && r.busy === 'true' && said === 'Loading…') || JSON.stringify({ events, r, said });
    });
    await check('the list hangs under the trigger on its own line when the text wraps', async () => {
        await typeInto('mn-wrap', 'Could you please look at this for @');
        const b = await boxes('mn-wrap');
        await page.keyboard.press('Escape');
        const lines = Math.round((b.panel.top - 4 - b.field.top - b.padTop) / b.line);
        return (lines >= 2 && b.panel.top < b.field.bottom + 8 + b.line && b.panel.left >= b.field.left - 1 && b.panel.left < b.field.right) || JSON.stringify({ lines, b });
    });
    await check('in a field scrolled down, under the trigger as it shows, not where it would be unscrolled', async () => {
        await typeInto('mn-scroll', ' @');
        const b = await boxes('mn-scroll');
        await page.keyboard.press('Escape');
        const want = b.field.top + b.padTop + 5 * b.line - b.scrollTop + 4;
        return (b.scrollTop > 0 && Math.abs(b.panel.top - want) <= 3 && b.panel.top <= b.field.bottom + 4) || JSON.stringify({ want, b });
    });
    await check('right to left: under the trigger, its right edge there, not at the field\'s start', async () => {
        await typeInto('mn-rtl', '@م');
        const b = await boxes('mn-rtl');
        const shown = (await mention('mn-rtl')).open;
        await page.keyboard.press('Escape');
        return (shown && b.panel.right < b.field.right - 60 && b.panel.top > b.field.top) || JSON.stringify({ shown, b });
    });
    await check('at the bottom of the window it flips above the field and stays on screen', async () => {
        await page.evaluate(() => document.getElementById('mn').scrollIntoView({ block: 'end' }));
        await settle(100);
        await page.click('#mn');
        await page.keyboard.press('Control+End');
        await page.keyboard.type(' @');
        await settle(200);
        const b = await anchorBoxes('[data-ds-mention]:has(#mn) [data-ds-mention-panel]', '#mn');
        await page.keyboard.press('Escape');
        if (!b.shown) return 'it did not open';
        if (b.side !== 'top') return `data-side is ${b.side}`;
        return insideViewport(b);
    });
    await check('in a modal, Escape closes the list and leaves the modal open; the next Escape closes the modal', async () => {
        await page.evaluate(() => document.getElementById('mn-modal-open').scrollIntoView({ block: 'center' }));
        await page.click('#mn-modal-open');
        await settle(450);
        await page.click('#mn-modal');
        await page.keyboard.type('@ma');
        await settle(60);
        const open = await mention('mn-modal');
        const dialog = () => page.evaluate(() => document.getElementById('mn-modal').closest('[role=dialog]')?.checkVisibility() ?? false);
        await page.keyboard.press('Escape');
        await settle(100);
        const after = { list: (await mention('mn-modal')).open, modal: await dialog() };
        await page.keyboard.press('Escape');
        await settle(450);
        const closed = await dialog();
        return (open.open && !after.list && after.modal && !closed) || JSON.stringify({ open, after, closed });
    });
}

group('colour picker (dsColour, on dsPopover)');
{
    const colour = (id) => page.evaluate((i) => {
        const field = document.getElementById(i);
        const root = field.closest('[data-ds-colour]');
        const posted = root.querySelector('[data-ds-colour-value]');
        return {
            text: field.value,
            posted: posted.value,
            name: posted.getAttribute('name'),
            invalid: field.getAttribute('aria-invalid'),
            native: root.querySelector('[data-ds-colour-native]').checkVisibility(),
            nativeName: root.querySelector('[data-ds-colour-native]').getAttribute('name'),
            trigger: root.querySelector('[data-ds-colour-trigger]').checkVisibility(),
            said: root.querySelector('[data-ds-colour-trigger]').textContent.replace(/\s+/g, ' ').trim(),
            ratio: root.querySelector('[data-ds-colour-ratio]')?.textContent.trim() ?? null,
            marks: [...root.querySelectorAll('[data-ds-colour-mark]')].map((m) => (m.hasAttribute('data-pass') ? 'pass' : 'fail')).join(),
            checked: root.querySelector('[data-ds-colour-preset]:checked')?.value ?? null,
            parts: [...root.querySelectorAll('[data-ds-colour-part]')].map((p) => p.dataset.dsColourPart + p.value).join(' '),
        };
    }, id);
    const retype = async (id, text) => {
        await page.click(`#${id}`);
        await page.keyboard.press('Control+A');
        await page.keyboard.type(text);
    };
    const panelOf = (id) => `[data-ds-colour]:has(#${id})`;

    await check('with the script the swatch stands in for the native input, and the colour posts from the hidden input', async () => {
        const r = await colour('col');
        return (r.text === '#336699' && r.posted === '#336699ff' && r.name === 'brand' && !r.native && r.nativeName === null && r.trigger && /#336699/i.test(r.said)) || JSON.stringify(r);
    });
    await check('the contrast with contrastWith is cut to two places, with AA passed and AAA failed', async () => {
        const r = await colour('col');
        return (r.ratio.startsWith('5.99') && r.marks === 'pass,fail') || JSON.stringify(r);
    });
    await check('typing reads forgivingly; text that is not a colour stays as typed, invalid, posting ""', async () => {
        await retype('col', 'abc');
        const short = await colour('col');
        await page.keyboard.type('x');
        const bad = await colour('col');
        await page.keyboard.press('Backspace');
        await page.keyboard.press('Tab');
        const left = await colour('col');
        return (short.posted === '#aabbccff' && short.invalid === null && bad.text === 'abcx' && bad.invalid === 'true' && bad.posted === '' && /No colour/.test(bad.said) && left.text === '#aabbcc' && left.posted === '#aabbccff' && left.invalid === null) || JSON.stringify({ short, bad, left });
    });
    await check('the swatch opens the panel on the area; the arrow keys move saturation and brightness', async () => {
        await retype('col', '#336699');
        await page.click(`${panelOf('col')} [data-ds-colour-trigger]`);
        await settle(300);
        const on = await page.evaluate(() => ({ slider: document.activeElement.dataset.dsColourSlider, text: document.activeElement.getAttribute('aria-valuetext'), label: document.activeElement.getAttribute('aria-label') }));
        await page.keyboard.press('ArrowLeft');
        await page.keyboard.press('Shift+ArrowDown');
        const after = await page.evaluate(() => document.activeElement.getAttribute('aria-valuetext'));
        return (on.slider === 'area' && on.label === 'Saturation, Brightness' && on.text === 'Saturation 67%, Brightness 60%' && after === 'Saturation 66%, Brightness 50%') || JSON.stringify({ on, after });
    });
    await check('a drag on the area follows the pointer beyond the box, held at its edge; one change at the end', async () => {
        await page.evaluate((sel) => {
            window.b17Changes = 0;
            document.querySelector(`${sel} [data-ds-colour-value]`).addEventListener('change', () => window.b17Changes++);
        }, panelOf('col'));
        const box = await page.locator(`${panelOf('col')} [data-ds-colour-slider=area]`).boundingBox();
        await page.mouse.move(box.x + box.width - 6, box.y + 6);
        await page.mouse.down();
        await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2, { steps: 3 });
        await page.mouse.move(box.x - 60, box.y + box.height + 80, { steps: 2 });
        await page.mouse.up();
        const r = await colour('col');
        const changes = await page.evaluate(() => window.b17Changes);
        return (r.posted === '#000000ff' && changes === 1) || JSON.stringify({ r, changes });
    });
    await check('the format tabs switch the fields under them; a number field sets the colour, and the post stays hex', async () => {
        await page.focus(`${panelOf('col')} [data-ds-colour-tab=hex]`);
        await page.keyboard.press('ArrowRight');
        const panes = await page.evaluate((sel) => [...document.querySelectorAll(`${sel} [data-ds-colour-pane]`)].map((p) => p.dataset.dsColourPane + (p.hidden ? '-' : '+')).join(), panelOf('col'));
        await page.keyboard.press('Tab');
        await page.keyboard.press('Control+A');
        await page.keyboard.type('200');
        const r = await colour('col');
        return (panes === 'hex-,rgb+,hsl-' && r.posted === '#c80000ff' && r.parts.startsWith('r200 g0 b0')) || JSON.stringify({ panes, r });
    });
    await check('a preset chosen sets the colour; a typed colour that is a preset checks it', async () => {
        await page.locator(`${panelOf('col')} [data-ds-colour-preset][value="#ff0000"]`).evaluate((el) => el.click());
        const red = await colour('col');
        await page.keyboard.press('Escape');
        await settle(250);
        await retype('col', 'white');
        const white = await colour('col');
        return (red.posted === '#ff0000ff' && red.checked === '#ff0000' && white.checked === '#ffffff' && white.posted === '#ffffffff') || JSON.stringify({ red, white });
    });
    await check('Escape closes the panel and gives focus back to the swatch', async () => {
        await page.click(`${panelOf('col')} [data-ds-colour-trigger]`);
        await settle(300);
        await page.keyboard.press('Escape');
        await settle(250);
        const r = await page.evaluate((sel) => ({
            back: document.activeElement.matches('[data-ds-colour-trigger]'),
            open: document.querySelector(`${sel} [data-ds-popover-panel]`).checkVisibility(),
        }), panelOf('col'));
        return (r.back && !r.open) || JSON.stringify(r);
    });
    await check('a value the server could not read is shown as given, invalid, posting ""; a readable one posts in format', async () => {
        const first = await colour('col-rgb');
        await retype('col-rgb', 'teal');
        const r = await colour('col-rgb');
        return (first.text === 'nonsense' && first.invalid === 'true' && first.posted === '' && r.posted === 'rgb(0, 128, 128)' && r.invalid === null) || JSON.stringify({ first, r });
    });
    await check('x-model: the host\'s colour is read, posted in format, and one it sets is drawn without an event', async () => {
        const first = await colour('col-model');
        await page.evaluate(() => { Alpine.$data(document.getElementById('col-out')).tint = 'rgb(0, 128, 0)'; });
        await settle(50);
        const set = await colour('col-model');
        await retype('col-model', '#0000ff');
        const typed = await page.locator('#col-out').innerText();
        return (first.text === '#ff8800' && first.posted === 'hsl(32, 100%, 50%)' && set.text === '#008000' && set.posted === 'hsl(120, 100%, 25%)' && typed === 'hsl(240, 100%, 50%)') || JSON.stringify({ first, set, typed });
    });
    await check('presetsOnly is a radio group named by its label that posts the chosen colour', async () => {
        const r = await page.evaluate(() => {
            const group = document.querySelector('[role=radiogroup]:has(input[name="tag"])');
            return {
                named: document.getElementById(group.getAttribute('aria-labelledby'))?.textContent.trim(),
                checked: group.querySelector('input:checked')?.value,
                labels: [...group.querySelectorAll('label')].map((l) => l.textContent.trim()).join(),
            };
        });
        return (r.named === 'Tag' && r.checked === '#008080' && r.labels === 'Red,#FFFFFF,#008080') || JSON.stringify(r);
    });
}

group('slider histogram (dsSlider: histogram, countLabel, inputs)');
{
    const hist = (id) => page.evaluate((i) => {
        const root = document.getElementById(i).closest('[data-ds-slider]');
        return {
            lit: [...root.querySelectorAll('[data-ds-slider-bar]')].map((b) => (b.hasAttribute('data-ds-in') ? 1 : 0)).join(''),
            count: root.querySelector('[data-ds-slider-count]')?.textContent.trim(),
            said: root.querySelector('[data-ds-slider-said]')?.textContent.trim(),
            nums: [...root.querySelectorAll('[data-ds-slider-number]')].map((n) => `${n.value}[${n.min},${n.max}]`).join(' '),
            shown: root.querySelector('[data-ds-slider-numbers]')?.checkVisibility(),
            thumbs: [...root.querySelectorAll('input[type=range]')].map((n) => n.value).join('-'),
            hidden: root.querySelector('[data-ds-slider-bars]').getAttribute('aria-hidden'),
        };
    }, id);
    const rest = '0'.repeat(15);

    await check('PHP lit the buckets whose middle is in the range, and the count is theirs', async () => {
        const r = await hist('hs-low');
        return (r.lit === `0011111111${rest}` && r.count === '19 stays' && r.hidden === 'true') || JSON.stringify(r);
    });
    await check('the number fields show with the script, each bounded by the other thumb less minGap', async () => {
        const r = await hist('hs-low');
        return (r.shown && r.nums === '50[0,180] 200[70,500]') || JSON.stringify(r);
    });
    await check('a thumb moved relights the bars and rewrites the count at once; the status says it once, after a pause', async () => {
        await page.focus('#hs-low');
        await page.keyboard.press('ArrowRight');
        await page.keyboard.press('ArrowRight');
        const now = await hist('hs-low');
        await settle(650);
        const later = await hist('hs-low');
        return (now.lit === `0001111111${rest}` && now.count === '14 stays' && now.said !== '14 stays' && later.said === '14 stays' && now.nums === '70[0,180] 200[90,500]') || JSON.stringify({ now, later });
    });
    await check('typing in a number field moves its thumb once the number is one it can take', async () => {
        await page.click('#hs-high-number');
        await page.keyboard.press('Control+A');
        await page.keyboard.type('3');
        const early = await hist('hs-low');
        await page.keyboard.type('00');
        const r = await hist('hs-low');
        return (early.thumbs === '70-200' && r.thumbs === '70-300') || JSON.stringify({ early, r });
    });
    await check('leaving a number field moves its thumb anyway, held short of the other, and writes back where it landed', async () => {
        await page.keyboard.press('Control+A');
        await page.keyboard.type('20');
        await page.keyboard.press('Tab');
        const r = await hist('hs-low');
        return (r.thumbs === '70-90' && r.nums.endsWith('90[90,500]')) || JSON.stringify(r);
    });
    await check('a press on the bars moves the nearer thumb; a press on a number field moves nothing', async () => {
        const bars = await page.locator('[data-ds-slider]:has(#hs-low) [data-ds-slider-bars]').boundingBox();
        await page.mouse.click(bars.x + bars.width * 0.8, bars.y + bars.height - 2);
        const pressed = await hist('hs-low');
        await page.click('#hs-low-number');
        const after = await hist('hs-low');
        return (Number(pressed.thumbs.split('-')[1]) > 350 && pressed.thumbs.startsWith('70-') && after.thumbs === pressed.thumbs) || JSON.stringify({ pressed, after });
    });
    await check('one thumb: the range is from min to the thumb, and its number field drives it', async () => {
        const first = await hist('hs-one');
        await page.click('#hs-one-number');
        await page.keyboard.press('Control+A');
        await page.keyboard.type('75');
        await page.keyboard.press('Tab');
        const r = await hist('hs-one');
        return (first.lit === '1100' && first.count === '8 tracks' && r.thumbs === '75' && r.lit === '1110' && r.count === '10 tracks') || JSON.stringify({ first, r });
    });
}

group('mention, colour and histogram post what they show');
{
    await check('the text and the ids, the colour once, the thumbs and not the number fields', async () => {
        await page.click('#b17-submit');
        const sent = await page.evaluate(() => window.b17Sent);
        const all = (k) => sent.filter(([n]) => n === k).map(([, v]) => v);
        const r = {
            body: all('body'), ids: all('body_mentions[]'), token: all('post[update]'), tokenIds: all('post[update_mentions][]'),
            brand: all('brand'), accent: all('accent'), tint: all('tint'), tag: all('tag'),
            presets: sent.filter(([n]) => n.endsWith('-preset')).length,
            numbers: sent.filter(([n]) => n === '' || n.includes('number')).length,
            volume: all('volume'),
        };
        return (r.body.length === 1 && r.ids.join() === '9,8,102' && r.token.join() === 'cc ' && r.tokenIds.length === 0
            && r.brand.join() === '#ffffffff' && r.accent.join() === 'rgb(0, 128, 128)' && r.tint.join() === 'hsl(240, 100%, 50%)' && r.tag.join() === '#008080'
            && r.presets === 0 && r.numbers === 0 && r.volume.join() === '75') || JSON.stringify(r);
    });
}

// ---------------------------------------------------------------- batch 18: calendar

group('calendar (dsCalendar)');
{
    const day = (cal, iso) => `#${cal} [data-ds-cal-day][data-day="${iso}"]:not([data-outside])`;
    const sent = async () => {
        await page.click('#b18-submit');
        const all = await page.evaluate(() => window.b18Sent);
        return (k) => all.filter(([n]) => n === k).map(([, v]) => v).join();
    };
    const attr = (sel, a) => page.evaluate(([s, n]) => document.querySelector(s)?.getAttribute(n) ?? null, [sel, a]);
    const label = (cal) => page.evaluate((c) => document.querySelector(`#${c} [data-ds-cal-month]`).dataset.dsCalMonth, cal);

    await check('the server drew the state, and the script took the native fields over: the same names, now hidden', async () => {
        const r = await page.evaluate(() => ({
            fallback: document.querySelector('#cal [data-ds-cal-fallback]').checkVisibility(),
            types: [...document.querySelectorAll('#b18 [data-ds-cal-input]')].map((i) => i.type).filter((t) => t !== 'hidden').length,
            stop: [...document.querySelectorAll('#cal [data-ds-cal-day][tabindex="0"]')].map((b) => b.dataset.day).join(),
            today: document.querySelector('#cal [data-today]')?.dataset.day,
            mark: document.querySelector('#cal [data-day="2028-02-04"] [data-ds-cal-mark]').textContent,
            name: document.querySelector('#cal [data-day="2028-02-04"]').getAttribute('aria-label'),
            week: document.querySelector('#cal [data-ds-cal-row]:not([hidden]) [data-ds-cal-week]').textContent,
        }));
        const field = await sent();
        return (!r.fallback && r.types === 0 && r.stop === '2028-02-10' && r.today === '2028-02-14' && r.mark === '3' && r.name === 'Friday 4 February 2028, 3 events'
            && r.week === '5' && field('delivery') === '2028-02-10' && field('stay_start') === '2028-03-06' && field('stay_end') === '2028-03-10' && field('off[]') === '2028-05-01,2028-05-15')
            || JSON.stringify({ ...r, delivery: field('delivery'), off: field('off[]') });
    });

    await check('a click chooses the day; it posts, and dispatches change as a plain Event from the posted field', async () => {
        await page.evaluate(() => { window.b18Changes = []; });
        await page.click(day('cal', '2028-02-17'));
        const field = await sent();
        const changes = await page.evaluate(() => window.b18Changes.join());
        return (field('delivery') === '2028-02-17' && changes === 'delivery:Event' && (await attr(day('cal', '2028-02-17'), 'tabindex')) === '0')
            || JSON.stringify({ delivery: field('delivery'), changes });
    });

    await check('a disabled day (before min, a Sunday, a listed date) is aria-disabled, still focusable, and a click does nothing', async () => {
        const r = await page.evaluate(() => ['2028-02-02', '2028-02-20', '2028-02-22']
            .map((d) => document.querySelector(`#cal [data-day="${d}"]:not([data-outside])`).getAttribute('aria-disabled')).join());
        // force: an aria-disabled button is one Playwright will not press.
        await page.click(day('cal', '2028-02-22'), { force: true });
        const field = await sent();
        return (r === 'true,true,true' && field('delivery') === '2028-02-17') || JSON.stringify({ r, delivery: field('delivery') });
    });

    const keys = [
        ['ArrowRight', '2028-02-18'], ['ArrowDown', '2028-02-25'], ['ArrowDown', '2028-03-03'],
        ['Home', '2028-02-28'], ['End', '2028-03-05'], ['PageUp', '2028-02-05'],
        ['Shift+PageDown', '2029-02-05'], ['Shift+PageUp', '2028-02-05'], ['ArrowLeft', '2028-02-04'],
    ];
    await check(`the grid keys: ${keys.map(([k]) => k).join(', ')} (Home and End by the week; Shift+Page by the year)`, async () => {
        await page.evaluate(() => { window.b18Months = []; });
        await page.focus(day('cal', '2028-02-17'));
        const wrong = [];
        for (const [key, want] of keys) {
            await page.keyboard.press(key);
            await settle(40);
            const got = await active();
            if (got !== want) wrong.push(`${key} went to ${got}, not ${want}`);
        }
        return !wrong.length || wrong.join('; ');
    });

    await check('crossing into another month brings it into view, says so in the live region, and dispatches month-change', async () => {
        const r = await page.evaluate(() => ({
            months: window.b18Months.map((m) => `${m.year}-${m.month}`).join(),
            live: document.querySelector('#cal [data-ds-cal-live]').textContent,
            grid: document.querySelector('#cal [role=grid]').getAttribute('aria-label'),
            selects: [...document.querySelectorAll('#cal [data-ds-cal-jump]')].map((s) => s.value).join('-'),
        }));
        return (r.months === '2028-3,2028-2,2028-3,2028-2,2029-2,2028-2' && r.live === 'February 2028' && r.grid === 'February 2028' && r.selects === '2-2028') || JSON.stringify(r);
    });

    await check('one tab stop in the grid: Tab leaves it, Shift+Tab comes back to the same day', async () => {
        await page.keyboard.press('Tab');
        const out = await active();
        await page.keyboard.press('Shift+Tab');
        return (out !== '2028-02-04' && (await active()) === '2028-02-04') || `out to ${out}, back to ${await active()}`;
    });

    await check('the month and year selects jump; next and previous move a month; the markers follow the month', async () => {
        await page.selectOption('#cal [data-ds-cal-jump="year"]', '2030');
        const jumped = await label('cal');
        await page.click('#cal [data-ds-cal-next]');
        const next = await label('cal');
        const marks = await page.evaluate(() => document.querySelectorAll('#cal [data-ds-cal-mark]:not([hidden])').length);
        await page.selectOption('#cal [data-ds-cal-jump="year"]', '2028');
        await page.click('#cal [data-ds-cal-prev]');
        const back = await label('cal');
        const markedAgain = await page.evaluate(() => document.querySelectorAll('#cal [data-ds-cal-mark]:not([hidden])').length);
        return (jumped === '2030-02' && next === '2030-03' && back === '2028-02' && marks === 0 && markedAgain === 2) || JSON.stringify({ jumped, next, back, marks, markedAgain });
    });

    await check('range: the first pick starts it, the pointer previews it, an earlier second pick swaps the ends', async () => {
        await page.click(day('cal-range', '2028-03-20'));
        await page.hover(day('cal-range', '2028-03-15'));
        await settle(50);
        const preview = await page.evaluate(() => [...document.querySelectorAll('#cal-range [data-between]:not([data-outside])')].map((b) => b.dataset.day.slice(8)).join());
        await page.click(day('cal-range', '2028-03-15'));
        const field = await sent();
        return (preview === '16,17,18,19' && field('stay_start') === '2028-03-15' && field('stay_end') === '2028-03-20')
            || JSON.stringify({ preview, start: field('stay_start'), end: field('stay_end') });
    });

    await check('a range across the two months in view, by keyboard', async () => {
        await page.focus(day('cal-range', '2028-03-30'));
        await page.keyboard.press('Enter');
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('Enter');
        const field = await sent();
        return (field('stay_start') === '2028-03-30' && field('stay_end') === '2028-04-06' && (await label('cal-range')) === '2028-03')
            || JSON.stringify({ start: field('stay_start'), end: field('stay_end'), month: await label('cal-range') });
    });

    await check('multiple: a click adds a day, a second click on it takes it away, one field a day', async () => {
        await page.click(day('cal-multi', '2028-05-09'));
        await page.click(day('cal-multi', '2028-05-01'));
        const field = await sent();
        return field('off[]') === '2028-05-09,2028-05-15' || field('off[]');
    });

    await check('x-model binds both ways: the host\'s day is drawn, its month shown; a click is the host\'s', async () => {
        const before = await page.evaluate(() => ({
            month: document.querySelector('#cal-model [data-ds-cal-month]').dataset.dsCalMonth,
            chosen: document.querySelector('#cal-model [data-selected]:not([data-outside])')?.dataset.day,
        }));
        await page.click(day('cal-model', '2028-07-09'));
        const after = JSON.parse(await page.locator('#cal-model-out').innerText()).day;
        return (before.month === '2028-07' && before.chosen === '2028-07-04' && after === '2028-07-09') || JSON.stringify({ ...before, after });
    });
}

group('date picker: months, presets, minDays, maxDays, confirm');
{
    const box = (id) => `[x-data]:has(> #${id})`;
    const day = (id, iso) => `${box(id)} [data-ds-cal-day][data-day="${iso}"]:not([data-outside])`;
    const sent = async () => {
        await page.click('#b18-submit');
        const all = await page.evaluate(() => window.b18Sent);
        return (k) => all.filter(([n]) => n === k).map(([, v]) => v).join();
    };
    const open = (id) => page.isVisible(`${box(id)} [role=dialog]`);

    await check('posts {name}_start and {name}_end as the 1.x picker does, and the trigger reads the range', async () => {
        const field = await sent();
        const text = await page.locator('#dpp').innerText();
        return (field('period_start') === '2028-02-23' && field('period_end') === '2028-02-29' && text.includes('Feb 23, 2028') && text.includes('Feb 29, 2028'))
            || JSON.stringify({ text, start: field('period_start') });
    });

    await check('two months side by side, and the preset equal to the range (the last 7 days to a leap day) is marked', async () => {
        await page.click('#dpp');
        await settle();
        const r = await page.evaluate((b) => ({
            months: [...document.querySelectorAll(`${b} [data-ds-cal-month]`)].filter((m) => m.checkVisibility()).map((m) => m.dataset.dsCalMonth).join(),
            pressed: [...document.querySelectorAll(`${b} [data-ds-cal-preset][aria-pressed=true]`)].map((p) => p.textContent.trim()).join(),
        }), box('dpp'));
        return (r.months === '2028-02,2028-03' && r.pressed === 'Last 7 days') || JSON.stringify(r);
    });

    await check('a preset fills the range from the server\'s today, closes, posts, and gives focus back to the trigger', async () => {
        await page.click(`${box('dpp')} [data-ds-cal-preset="lastMonth"]`);
        await settle();
        const r = { open: await open('dpp'), focus: await active() };
        const field = await sent();
        return (!r.open && field('period_start') === '2028-01-01' && field('period_end') === '2028-01-31' && r.focus === 'dpp')
            || JSON.stringify({ ...r, start: field('period_start'), end: field('period_end') });
    });

    await check('the built-in presets the script works out are the server\'s (Last 30 days, to a leap day)', async () => {
        await page.click('#dpp');
        await settle();
        await page.click(`${box('dpp')} [data-ds-cal-preset="last30"]`);
        await settle();
        const field = await sent();
        return (field('period_start') === '2028-01-31' && field('period_end') === '2028-02-29') || `${field('period_start')} – ${field('period_end')}`;
    });

    await check('confirm: picks are a draft; minDays and maxDays disable the ends that would break them', async () => {
        await page.click('#dpc');
        await settle();
        await page.click(day('dpc', '2028-06-10'));
        const off = await page.evaluate((b) => [...document.querySelectorAll(`${b} [data-ds-cal-day][aria-disabled=true]:not([data-outside])`)]
            .map((d) => Number(d.dataset.day.slice(8))).join(), box('dpc'));
        const posted = await page.evaluate(() => document.querySelector('input[name=nights_start]').value);
        return (off === '1,2,3,9,10,11,17,18,19,20,21,22,23,24,25,26,27,28,29,30' && posted === '' && (await open('dpc')))
            || JSON.stringify({ off, posted, open: await open('dpc') });
    });

    await check('confirm: Escape drops the draft; Apply commits it, closes and returns focus', async () => {
        await page.keyboard.press('Escape');
        await settle();
        await page.click('#dpc');
        await settle();
        const kept = await page.evaluate((b) => document.querySelectorAll(`${b} [data-selected]`).length, box('dpc'));
        await page.click(day('dpc', '2028-06-10'));
        await page.click(day('dpc', '2028-06-06'));
        const stillOpen = await open('dpc');
        await page.click(`${box('dpc')} [data-ds-cal-apply]`);
        await settle();
        const r = { kept, stillOpen, open: await open('dpc'), focus: await active() };
        const field = await sent();
        return (!r.kept && r.stillOpen && !r.open && r.focus === 'dpc' && field('nights_start') === '2028-06-06' && field('nights_end') === '2028-06-10')
            || JSON.stringify({ ...r, start: field('nights_start'), end: field('nights_end') });
    });

    await check('confirm: Cancel puts the applied range back', async () => {
        await page.click('#dpc');
        await settle();
        await page.click(`${box('dpc')} [data-ds-cal-clear]`);
        await page.click(`${box('dpc')} [data-ds-cal-cancel]`);
        await settle();
        const field = await sent();
        return (field('nights_start') === '2028-06-06' && field('nights_end') === '2028-06-10') || `${field('nights_start')} – ${field('nights_end')}`;
    });

    await check('x-model on the range: the host\'s pair is drawn, an applied range is the host\'s', async () => {
        await page.click('#dpm');
        await settle();
        const drawn = await page.evaluate((b) => [...document.querySelectorAll(`${b} [data-selected]:not([data-outside])`)].map((d) => d.dataset.day).join(), box('dpm'));
        await page.click(day('dpm', '2028-08-12'));
        await page.click(day('dpm', '2028-08-14'));
        await page.click(`${box('dpm')} [data-ds-cal-apply]`);
        await settle();
        const span = JSON.parse(await page.locator('#cal-model-out').innerText()).span;
        return (drawn === '2028-08-01,2028-08-03' && span.join() === '2028-08-12,2028-08-14') || JSON.stringify({ drawn, span });
    });

    await check('at 320px the popover fits the window, with one month and the presets above it', async () => {
        await page.setViewportSize({ width: 320, height: 800 });
        await page.evaluate(() => document.getElementById('dpp').scrollIntoView({ block: 'start' }));
        await page.click('#dpp');
        await settle(400);
        const r = await page.evaluate((b) => {
            const panel = document.querySelector(`${b} [role=dialog]`).getBoundingClientRect();
            const grid = document.querySelector(`${b} [data-ds-cal-months]`).getBoundingClientRect();
            const presets = document.querySelector(`${b} [aria-label=Presets]`).getBoundingClientRect();
            return {
                left: Math.round(panel.left), right: Math.round(panel.right),
                months: [...document.querySelectorAll(`${b} [data-ds-cal-month]`)].filter((m) => m.checkVisibility()).length,
                next: document.querySelector(`${b} [data-ds-cal-next]`).checkVisibility({ visibilityProperty: true }),
                above: presets.bottom <= grid.top,
            };
        }, box('dpp'));
        await page.keyboard.press('Escape');
        await page.setViewportSize({ width: 1200, height: 1000 });
        return (r.left >= 8 && r.right <= 312 && r.months === 1 && r.next && r.above) || JSON.stringify(r);
    });
}

group('avatar upload (dsAvatarUpload)');
{
    const root = (id) => `[data-ds-avatar-upload]:has(#${id})`;
    // A photo drawn in the page, as a reader's file: `type` and `bytes` can
    // be made to fail the checks.
    const choose = (id, { type = 'image/png', name = 'me.png', width = 600, height = 400, pad = 0, how = 'pick' } = {}) =>
        page.evaluate(async ([sel, type, name, width, height, pad, how]) => {
            const canvas = Object.assign(document.createElement('canvas'), { width, height });
            const c = canvas.getContext('2d');
            c.fillStyle = '#336';
            c.fillRect(0, 0, width, height);
            c.fillStyle = '#c96';
            c.fillRect(width / 2, 0, width / 2, height);
            const png = await new Promise((done) => canvas.toBlob(done, 'image/png'));
            const file = new File([png, new Uint8Array(pad)], name, { type });
            const transfer = new DataTransfer();
            transfer.items.add(file);
            const el = document.querySelector(sel);
            if (how === 'drop') {
                const drop = el.querySelector('[data-ds-avatar-drop]');
                drop.dispatchEvent(new DragEvent('dragover', { bubbles: true, cancelable: true, dataTransfer: transfer }));
                const lit = drop.hasAttribute('data-ds-dragging');
                drop.dispatchEvent(new DragEvent('drop', { bubbles: true, cancelable: true, dataTransfer: transfer }));
                return lit;
            }
            const picker = el.querySelector('[data-ds-avatar-picker]');
            picker.files = transfer.files;
            picker.dispatchEvent(new Event('change'));
            return true;
        }, [root(id), type, name, width, height, pad, how]);
    const state = (id) => page.evaluate((sel) => {
        const el = document.querySelector(sel);
        const scope = Alpine.$data(el);
        const seen = (q) => el.querySelector(q)?.checkVisibility() ?? false;
        return {
            cropping: scope.dsCropping,
            hasPhoto: scope.dsHasPhoto,
            files: [...el.querySelector('[data-ds-avatar-input]').files].map((f) => `${f.name}|${f.type}`).join(','),
            input: seen('[data-ds-avatar-input]'),
            change: seen('[data-ds-avatar-change]'),
            remove: seen('[data-ds-avatar-remove]'),
            box: seen('[data-ds-avatar-removed]'),
            preview: seen('[data-ds-avatar-preview]'),
            initials: seen('[data-ds-avatar-initials]'),
            current: seen('[data-ds-avatar-current]'),
            error: el.querySelector('[data-ds-avatar-error]').hidden ? '' : el.querySelector('[data-ds-avatar-error-text]').textContent.trim(),
            removed: el.querySelector('[data-ds-avatar-removed]')?.checked ?? null,
            focus: document.activeElement?.matches('[data-ds-avatar-change]') ? 'change'
                : document.activeElement?.closest('[data-ds-modal-panel]') ? 'dialog' : document.activeElement?.tagName,
            image: el.querySelector('[data-ds-avatar-image]').style.transform,
            zoom: el.querySelector('[data-ds-avatar-zoom] input[type=range]').value,
        };
    }, root(id));

    await check('with the script: Change, no file input, no checkbox; the initials with no photo, Remove with one', async () => {
        const a = await state('av');
        const b = await state('av-logo');
        return (a.change && !a.input && !a.box && !a.remove && a.initials && !a.current && !a.hasPhoto
            && b.change && !b.input && !b.box && b.remove && b.current && !b.initials && b.hasPhoto) || JSON.stringify({ a, b });
    });

    await check('a file of a type not accepted is refused, said in words, and nothing opens', async () => {
        await choose('av', { type: 'image/gif', name: 'me.gif' });
        await settle(200);
        const s = await state('av');
        return (s.error === 'Choose a JPEG, PNG or WebP image.' && !s.cropping && s.files === '') || JSON.stringify(s);
    });

    await check('a file over maxSize is refused, said in words', async () => {
        await choose('av', { pad: 250000 });
        await settle(200);
        const s = await state('av');
        return (s.error === 'Choose an image of 0.2 MB or less.' && !s.cropping) || JSON.stringify(s);
    });

    await check('a photo opens the crop dialog, focus in it; the error goes; the input still holds nothing', async () => {
        await choose('av');
        await settle(400);
        const s = await state('av');
        const named = await page.evaluate((sel) => {
            const stage = document.querySelector(`${sel} [data-ds-avatar-stage]`);
            return `${stage.getAttribute('role')}|${stage.getAttribute('aria-label')}|${document.getElementById(stage.getAttribute('aria-describedby'))?.textContent.slice(0, 14)}`;
        }, root('av'));
        return (s.cropping && s.focus === 'dialog' && s.error === '' && s.files === '' && named === 'group|Crop area|Drag the photo') || JSON.stringify({ ...s, named });
    });

    await check('the keys move and zoom the photo, and the slider follows the zoom', async () => {
        const before = (await state('av')).image;
        await page.focus(`${root('av')} [data-ds-avatar-stage]`);
        await page.keyboard.press('ArrowRight');
        await page.keyboard.press('+');
        await page.keyboard.press('+');
        await settle(100);
        const s = await state('av');
        return (s.image !== before && s.zoom === '121' && /translate\(9\.68\d*px, 0px\)/.test(s.image)) || JSON.stringify({ before, after: s.image, zoom: s.zoom });
    });

    await check('a drag moves it, and it cannot be dragged past the mask', async () => {
        const box = await page.locator(`${root('av')} [data-ds-avatar-stage]`).boundingBox();
        await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
        await page.mouse.down();
        await page.mouse.move(box.x + box.width / 2 - 2000, box.y + box.height / 2 + 2000, { steps: 4 });
        await page.mouse.up();
        const s = await state('av');
        // At 121% of a 3:2 photo covering the mask, x is held to the photo's
        // overhang and y to its own, which is none: it stays on the mask.
        const [, x, y] = s.image.match(/translate\(-50%, -50%\) translate\((-?[\d.]+)px, (-?[\d.]+)px\)/) ?? [];
        return (Number(x) < 0 && Number(y) > 0 && Number(y) < 50) || s.image;
    });

    await check('the zoom slider zooms', async () => {
        const scale = () => page.evaluate((sel) =>
            Number(document.querySelector(`${sel} [data-ds-avatar-image]`).style.transform.match(/scale\(([\d.]+)\)/)[1]), root('av'));
        const before = await scale();
        await page.locator(`${root('av')} [data-ds-avatar-zoom] input[type=range]`).fill('242');
        await settle(50);
        const after = await scale();
        return Math.abs(after / before - 2) < 0.01 || `scale ${before} to ${after}`;
    });

    await check('Apply puts a square JPEG of outputSize in the real input, dispatches crop, shows it, and gives focus to Change', async () => {
        await page.click(`${root('av')} [data-ds-avatar-apply]`);
        await settle(400);
        const s = await state('av');
        const crop = await page.evaluate(() => window.b18aCrops?.at(-1));
        return (s.files === 'me.jpg|image/jpeg' && !s.cropping && s.preview && s.hasPhoto && s.remove && s.focus === 'change'
            && crop?.width === 512 && crop?.height === 512 && crop?.type === 'image/jpeg') || JSON.stringify({ ...s, crop });
    });

    await check('the form posts the crop under the field\'s name', async () => {
        await page.click('#b18a-submit');
        const sent = Object.fromEntries(await page.evaluate(() => window.b18aSent));
        return (/^me\.jpg\|image\/jpeg\|\d+$/.test(sent.photo ?? '') && !('logo_remove' in sent)) || JSON.stringify(sent);
    });

    await check('Escape drops a second photo and keeps the first crop', async () => {
        await choose('av', { name: 'other.png' });
        await settle(400);
        const open = (await state('av')).cropping;
        await page.keyboard.press('Escape');
        await settle(400);
        const s = await state('av');
        return (open && !s.cropping && s.files === 'me.jpg|image/jpeg' && s.focus === 'change') || JSON.stringify({ open, ...s });
    });

    await check('a photo dropped on the avatar marks the target and opens the dialog; a square PNG of 256 comes out', async () => {
        const lit = await choose('av-logo', { how: 'drop', name: 'logo.png' });
        await settle(400);
        const open = (await state('av-logo')).cropping;
        await page.click(`${root('av-logo')} [data-ds-avatar-rotate]`).catch(() => {});
        await page.click(`${root('av-logo')} [data-ds-avatar-apply]`);
        await settle(400);
        const s = await state('av-logo');
        const crop = await page.evaluate(() => window.b18aCrops?.at(-1));
        return (lit && open && s.files === 'logo.png|image/png' && crop?.width === 256 && crop?.type === 'image/png' && s.preview && !s.current) || JSON.stringify({ lit, open, ...s, crop });
    });

    await check('Remove ticks {name}_remove, clears the input, shows the initials and goes away', async () => {
        await page.click(`${root('av-logo')} [data-ds-avatar-remove]`);
        await settle(100);
        const s = await state('av-logo');
        await page.click('#b18a-submit');
        const sent = Object.fromEntries(await page.evaluate(() => window.b18aSent));
        return (s.removed === true && s.files === '' && s.initials && !s.preview && !s.current && !s.remove && !s.hasPhoto && s.focus === 'change'
            && sent.logo_remove === '1' && /\|0$/.test(sent.logo ?? '')) || JSON.stringify({ ...s, sent });
    });

    await check('nothing was fetched: the photo never left the page', async () =>
        (await page.evaluate(() => performance.getEntriesByType('resource').filter((r) => ['fetch', 'xmlhttprequest', 'beacon'].includes(r.initiatorType)).map((r) => r.name).join(' '))) === ''
        || 'a request was made');
}

// ---------------------------------------------------------------- batch 19: the overlay stack

group('overlay stack (the modal recipe: drawer, modal, command palette, sheet)');
{
    const stack = () => page.evaluate(() => {
        const layer = (id) => document.getElementById(id).closest('[x-effect]');
        const one = (id) => {
            const root = layer(id);
            const panel = document.getElementById(id);
            const backdrop = root.querySelector(':scope > :first-child');
            return {
                at: root.dataset.dsLayer ?? '-',
                covered: root.hasAttribute('data-ds-covered') && panel.hasAttribute('data-ds-covered'),
                stacked: root.hasAttribute('data-ds-stacked'),
                scale: panel.style.scale || '1',
                backdrop: getComputedStyle(backdrop).opacity,
                dim: getComputedStyle(panel, '::after').opacity,
            };
        };
        return {
            drawer: one('st-drawer'), one: one('st-one'), two: one('st-two'),
            lock: document.body.classList.contains('overflow-hidden'),
            focus: document.activeElement?.id || document.activeElement?.closest('[role=dialog]')?.id || document.activeElement?.tagName,
            state: { ...Alpine.$data(document.getElementById('stack')).st },
        };
    });

    await page.click('#st-open');
    await settle(450);
    await page.click('#st-open-one');
    await settle(350);
    await page.click('#st-open-two');
    await settle(450);

    await check('three open: each knows its place, the lower two covered and scaled back, the top one not', async () => {
        const s = await stack();
        return (s.drawer.at === '0' && s.one.at === '1' && s.two.at === '2' && s.drawer.covered && s.one.covered && !s.two.covered
            && s.drawer.scale === '0.94' && s.one.scale === '0.94' && s.two.scale === '1' && s.lock) || JSON.stringify(s);
    });

    await check('the page is dimmed once: only the bottom layer draws its backdrop; the covered panels dim', async () => {
        const s = await stack();
        return (s.drawer.backdrop === '1' && s.one.backdrop === '0' && s.two.backdrop === '0' && !s.drawer.stacked && s.one.stacked && s.two.stacked
            && s.drawer.dim === '0.5' && s.one.dim === '0.5' && s.two.dim === '0') || JSON.stringify(s);
    });

    await check('focus is in the top layer and Tab stays there — and moves', async () => {
        const seen = new Set();
        for (let i = 0; i < 6; i++) {
            await page.keyboard.press('Tab');
            const where = await page.evaluate(() => document.activeElement.closest('[role=dialog]')?.id);
            if (where !== 'st-two') return `Tab reached ${where ?? await active()}`;
            seen.add(await active());
        }
        return seen.size > 1 || `focus never moved from ${[...seen]}`;
    });

    await check('Escape closes the top layer only; focus goes back to what opened it; the one below is on top again', async () => {
        await page.keyboard.press('Escape');
        await settle(350);
        const s = await stack();
        return (!s.state.two && s.state.one && s.state.drawer && s.focus === 'st-open-two' && !s.one.covered && s.one.scale === '1'
            && s.drawer.covered && s.lock) || JSON.stringify(s);
    });

    await check('closing the middle layer from code: nobody\'s focus moves, the top stays on top, the bottom stays covered', async () => {
        await page.click('#st-open-two');
        await settle(450);
        await page.focus('#st-two-b');
        await page.evaluate(() => (Alpine.$data(document.getElementById('stack')).st.one = false));
        await settle(350);
        const s = await stack();
        return (s.state.two && !s.state.one && s.focus === 'st-two-b' && s.two.at === '2' && !s.two.covered && s.drawer.covered && s.lock) || JSON.stringify(s);
    });

    await check('then Escape closes the top, and focus lands where the closed middle layer would have sent it', async () => {
        await page.keyboard.press('Escape');
        await settle(350);
        const s = await stack();
        return (!s.state.two && s.state.drawer && s.focus === 'st-open-one' && !s.drawer.covered && s.drawer.scale === '1' && s.lock) || JSON.stringify(s);
    });

    await check('the last Escape closes the last layer, releases the scroll lock and returns focus to the page', async () => {
        await page.keyboard.press('Escape');
        await settle(450);
        const s = await stack();
        return (!s.state.drawer && !s.lock && s.focus === 'st-open') || JSON.stringify(s);
    });

    await check('a modal written inside another one\'s body: Tab moves one stop at a time, the outer is dimmed but not scaled', async () => {
        await page.click('#st-outer-open');
        await settle(350);
        await page.click('#st-inner-open');
        await settle(350);
        const order = [];
        for (let i = 0; i < 4; i++) {
            await page.keyboard.press('Tab');
            order.push(await active());
        }
        const outer = await page.evaluate(() => {
            const p = document.getElementById('st-outer');
            return { covered: p.hasAttribute('data-ds-covered'), scale: p.style.scale || '1' };
        });
        const ids = order.filter((id) => id.startsWith('st-inner-'));
        return (ids.length >= 3 && new Set(order).size >= 3 && outer.covered && outer.scale === '1') || JSON.stringify({ order, outer });
    });

    await check('and Escape closes the inner one first', async () => {
        await page.keyboard.press('Escape');
        await settle(350);
        const st = await page.evaluate(() => ({ ...Alpine.$data(document.getElementById('stack')).st }));
        await page.keyboard.press('Escape');
        await settle(350);
        const after = await page.evaluate(() => ({ ...Alpine.$data(document.getElementById('stack')).st, lock: document.body.classList.contains('overflow-hidden') }));
        return (st.outer && !st.inner && !after.outer && !after.lock) || JSON.stringify({ st, after });
    });

    await check('with reduced motion the layer below only dims: no scale', async () => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.click('#st-open');
        await settle(450);
        await page.click('#st-open-one');
        await settle(350);
        const s = await stack();
        await page.keyboard.press('Escape');
        await settle(300);
        await page.keyboard.press('Escape');
        await settle(450);
        await page.emulateMedia({ reducedMotion: 'no-preference' });
        return (s.drawer.covered && s.drawer.scale === '1' && s.drawer.dim === '0.5') || JSON.stringify(s);
    });

    await check('the order on screen is the order of opening: a layer earlier in the source opened second is on top', async () => {
        await page.evaluate(() => (Alpine.$data(document.getElementById('stack')).st.one = true));
        await settle(400);
        await page.evaluate(() => (Alpine.$data(document.getElementById('stack')).st.drawer = true));
        await settle(450);
        const s = await page.evaluate(() => {
            const r = document.getElementById('st-drawer').getBoundingClientRect();
            const hit = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2);
            return { onTop: Boolean(hit?.closest('#st-drawer')), z: document.getElementById('st-drawer').closest('[x-effect]').style.zIndex, one: document.getElementById('st-one').hasAttribute('data-ds-covered') };
        });
        await page.keyboard.press('Escape');
        await settle(450);
        const after = await page.evaluate(() => ({ z: document.getElementById('st-drawer').closest('[x-effect]').style.zIndex, one: { ...Alpine.$data(document.getElementById('stack')).st }.one }));
        await page.keyboard.press('Escape');
        await settle(400);
        return (s.onTop && s.z === '51' && s.one && after.z === '' && after.one) || JSON.stringify({ s, after });
    });
}

// ---------------------------------------------------------------- batch 19: share sheet

group('share sheet (form controls; events with Alpine)');
{
    await check('a region named by its heading; the device share button only where the browser has one', async () => {
        const s = await page.evaluate(() => {
            const root = document.getElementById('ss');
            const share = [...root.querySelectorAll('button')].find((b) => b.textContent.trim() === 'Share…');
            return {
                name: document.getElementById(root.getAttribute('aria-labelledby'))?.textContent.trim(),
                has: typeof navigator.share === 'function',
                shown: share?.checkVisibility() ?? null,
            };
        });
        return (s.name === 'Share Q3 report' && s.shown === s.has) || JSON.stringify(s);
    });

    await check('each control is named: the role select by the person, the remove button by the person', async () => {
        const s = await page.evaluate(() => ({
            role: document.querySelector('#ss select[name="roles[u-2]"]')?.getAttribute('aria-label'),
            remove: document.querySelector('#ss button[name=remove]')?.getAttribute('aria-label'),
            locked: document.querySelectorAll('#ss select[name^=roles]').length,
        }));
        return (s.role === 'Role for Omar Malik' && s.remove === 'Remove Omar Malik' && s.locked === 1) || JSON.stringify(s);
    });

    await check('changing a role and the access dispatches role-change and access-change with the ids', async () => {
        await page.selectOption('#ss select[name="roles[u-2]"]', 'viewer');
        await page.selectOption('#ss select[name=access]', 'link');
        const events = await page.evaluate(() => window.b19sEvents);
        return JSON.stringify(events) === JSON.stringify([['role', { id: 'u-2', role: 'viewer' }], ['access', { value: 'link' }]]) || JSON.stringify(events);
    });

    await check('Remove dispatches remove with the id, and the form posts it with every field', async () => {
        await page.click('#ss button[name=remove]');
        await settle(100);
        const s = await page.evaluate(() => ({ events: window.b19sEvents.at(-1), sent: window.b19sSent }));
        const sent = Object.fromEntries(s.sent ?? []);
        return (JSON.stringify(s.events) === JSON.stringify(['remove', { id: 'u-2' }]) && sent.remove === 'u-2' && sent['roles[u-2]'] === 'viewer' && sent.access === 'link') || JSON.stringify(s);
    });

    await check('the link copies', async () => {
        await page.click('#ss button:has-text("Copy link")');
        await settle(150);
        return (await page.evaluate(() => navigator.clipboard.readText())) === 'https://example.com/r/q3' || 'clipboard did not get the link';
    });
}


// ---------------------------------------------------------------- batch 21

const b21log = () => page.evaluate(() => {
    const scope = window.Alpine.$data(document.getElementById('b21'));
    const said = [...scope.b21log];
    scope.b21log.length = 0;
    return said.join(',');
});
const tgRow = (id) => page.evaluate((i) => {
    const r = document.getElementById(i);
    return {
        level: r.getAttribute('aria-level'), size: r.getAttribute('aria-setsize'), pos: r.getAttribute('aria-posinset'),
        expanded: r.getAttribute('aria-expanded'), shown: r.checkVisibility(), tab: r.getAttribute('tabindex'),
        focused: document.activeElement === r,
        name: r.querySelector('[data-ds-treegrid-toggle]') ? [...r.querySelectorAll('[data-ds-treegrid-toggle] .sr-only > span')].filter((s) => s.checkVisibility()).map((s) => s.textContent).join('') + r.querySelector('[data-ds-treegrid-toggle] .sr-only').lastChild.textContent : null,
    };
}, id);
const tgFocused = () => page.evaluate(() => document.activeElement?.id || document.activeElement?.tagName);

group('tree table (dsTreegrid)');
{
    await check('a treegrid named by its caption, rows counted by PHP: level, setsize, posinset', async () => {
        const named = await page.getByRole('treegrid', { name: 'Accounts' }).count();
        const r = { uk: await tgRow('b21-uk'), london: await tgRow('b21-london'), de: await tgRow('b21-de'), globex: await tgRow('b21-globex') };
        const at = (s) => `${s.level}/${s.size}/${s.pos}`;
        return (named === 1 && at(r.uk) === '2/2/1' && at(r.london) === '3/1/1' && at(r.de) === '2/2/2' && at(r.globex) === '1/2/2') || JSON.stringify({ named, r });
    });
    await check('rows under a closed row are hidden from the first paint; the rest show', async () => {
        const berlin = await tgRow('b21-berlin');
        const london = await tgRow('b21-london');
        return (!berlin.shown && london.shown) || JSON.stringify({ berlin, london });
    });
    await check('one Tab stop for the rows: Tab lands on the first row, the next Tab on the link in it', async () => {
        await page.focus('#b21-before');
        await page.keyboard.press('Tab');
        const first = await tgFocused();
        await page.keyboard.press('Tab');
        const second = await tgFocused();
        await page.keyboard.press('Tab');
        const third = await tgFocused();
        const stops = await page.evaluate(() => [...document.querySelectorAll('#b21-tg tr[tabindex="0"]')].map((r) => r.id).join());
        return (first === 'b21-acme' && second === 'b21-acme-link' && third === 'b21-acme-owner' && stops === 'b21-acme') || [first, second, third, stops].join(' → ');
    });
    await check('Shift+Tab from a control in a row lands back on its row', async () => {
        await page.keyboard.press('Shift+Tab');
        await page.keyboard.press('Shift+Tab');
        return (await tgFocused()) === 'b21-acme' || await tgFocused();
    });
    await check('Down walks the rows showing, past the hidden Berlin', async () => {
        const seen = [];
        for (let i = 0; i < 4; i++) {
            await page.keyboard.press('ArrowDown');
            seen.push(await tgFocused());
        }
        return seen.join() === 'b21-uk,b21-london,b21-de,b21-globex' || seen.join();
    });
    await check('Right opens a closed row and says `expand` with its id; Right again moves to its first child', async () => {
        await page.focus('#b21-de');
        await b21log();
        const before = await tgRow('b21-de');
        await page.keyboard.press('ArrowRight');
        const de = await tgRow('b21-de');
        const berlin = await tgRow('b21-berlin');
        const said = await b21log();
        await page.keyboard.press('ArrowRight');
        return (before.name === 'Expand Acme DE' && de.expanded === 'true' && de.name === 'Collapse Acme DE' && berlin.shown && said === 'expand:b21-de' && await tgFocused() === 'b21-berlin')
            || JSON.stringify({ before, de, berlin, said, now: await tgFocused() });
    });
    await check('Left on a child moves to its parent; Left on an open row closes it and says `collapse`', async () => {
        await page.keyboard.press('ArrowLeft');
        const at = await tgFocused();
        await page.keyboard.press('ArrowLeft');
        const de = await tgRow('b21-de');
        const berlin = await tgRow('b21-berlin');
        return (at === 'b21-de' && de.expanded === 'false' && !berlin.shown && await b21log() === 'collapse:b21-de') || JSON.stringify({ at, de, berlin });
    });
    await check('closing Acme hides every row under it; opening it again brings back UK open and DE closed, as they were', async () => {
        await page.focus('#b21-acme');
        await page.keyboard.press('ArrowLeft');
        const hidden = await page.evaluate(() => ['b21-uk', 'b21-london', 'b21-de', 'b21-berlin'].map((i) => document.getElementById(i).checkVisibility()).join());
        await page.keyboard.press('ArrowRight');
        const back = await page.evaluate(() => ['b21-uk', 'b21-london', 'b21-de', 'b21-berlin'].map((i) => document.getElementById(i).checkVisibility()).join());
        await b21log();
        return (hidden === 'false,false,false,false' && back === 'true,true,true,false') || `${hidden} / ${back}`;
    });
    await check('closing a row while a row under it has focus brings focus up to it', async () => {
        await page.focus('#b21-london');
        await page.click('#b21-uk [data-ds-treegrid-toggle]');
        const uk = await tgRow('b21-uk');
        await page.click('#b21-uk [data-ds-treegrid-toggle]');
        await b21log();
        return (uk.expanded === 'false' && !(await tgRow('b21-london')).focused && uk.tab === '0') || JSON.stringify(uk);
    });
    await check('the toggle is a real button, out of the Tab order, pressing it opens and closes', async () => {
        const t = await page.evaluate(() => {
            const b = document.querySelector('#b21-globex [data-ds-treegrid-toggle]');
            return `${b.tagName}|${b.getAttribute('type')}|${b.getAttribute('tabindex')}`;
        });
        await page.click('#b21-globex [data-ds-treegrid-toggle]');
        const open = (await tgRow('b21-globex')).expanded;
        await page.click('#b21-globex [data-ds-treegrid-toggle]');
        const said = await b21log();
        return (t === 'BUTTON|button|-1' && open === 'true' && said === 'expand:b21-globex,collapse:b21-globex') || JSON.stringify({ t, open, said });
    });
    await check('Home and End go to the first and last rows showing', async () => {
        await page.focus('#b21-uk');
        await page.keyboard.press('End');
        const end = await tgFocused();
        await page.keyboard.press('Home');
        return (end === 'b21-globex' && await tgFocused() === 'b21-acme') || `${end} ${await tgFocused()}`;
    });
    await check('Enter follows the row\'s link', async () => {
        await page.focus('#b21-acme');
        await page.keyboard.press('Enter');
        await settle(50);
        const hash = await page.evaluate(() => location.hash);
        await page.evaluate(() => history.replaceState(null, '', location.pathname));
        return hash === '#b21-acme-page' || hash;
    });
    await check('a row draws the focus ring', async () => {
        await page.focus('#b21-uk');
        await page.keyboard.press('ArrowUp');
        const ring = await page.evaluate(() => getComputedStyle(document.getElementById('b21-acme')).outlineStyle);
        return ring === 'solid' || ring;
    });
}

const jvRow = (sel) => `#b21-jv ${sel}`;
group('JSON viewer (x-ds-json)');
{
    await check('every key and value is escaped: the markup in a string is text', async () => {
        const s = await page.evaluate(() => ({ tags: document.querySelectorAll('#b21-jv b').length, text: document.getElementById('b21-jv').textContent.includes('"Ada <b>Lovelace</b>"') }));
        return (s.tags === 0 && s.text) || JSON.stringify(s);
    });
    await check('a summary reads as key, type and count ("items, array, 8 items")', async () => {
        const name = await page.evaluate(() => {
            const d = document.querySelector('#b21-jv details[data-ds-json-path=\'["items"]\'] > summary');
            return [...d.childNodes].filter((n) => n.nodeType === 1 && n.getAttribute('aria-hidden') !== 'true').map((n) => n.textContent).join('').replace(/\s+/g, ' ').trim();
        });
        return name === 'items: , array, 8 items' || name;
    });
    await check('linkify: an http address is a link, rel noopener noreferrer', async () => {
        const a = await page.evaluate(() => { const l = document.querySelector('#b21-jv a[href]'); return l && `${l.getAttribute('href')}|${l.getAttribute('rel')}`; });
        return a === 'https://example.com/x|noopener noreferrer' || a;
    });
    await check('Expand all and Collapse all are shown by the script; Expand all opens every node drawn', async () => {
        const shown = await page.evaluate(() => !document.querySelector('#b21-jv [data-ds-json-expand]').hidden);
        await page.click('#b21-jv [data-ds-json-expand]');
        const closed = await page.evaluate(() => [...document.querySelectorAll('#b21-jv details:not([data-ds-json-more], [data-ds-json-rest])')].filter((d) => !d.open).length);
        return (shown && closed === 0) || JSON.stringify({ shown, closed });
    });
    await check('Collapse all closes all but the document itself', async () => {
        await page.click('#b21-jv [data-ds-json-collapse]');
        const open = await page.evaluate(() => [...document.querySelectorAll('#b21-jv details[open]')].map((d) => d.dataset.dsJsonPath).join());
        return open === '[]' || open;
    });
    await check('one Tab stop for the rows after the scroll box; Down, Right opens and says `expand` with the path, Right again goes in', async () => {
        await page.focus('#b21-jv [role="region"]');
        await page.keyboard.press('Tab');
        const first = await page.evaluate(() => document.activeElement.textContent.trim().slice(0, 4));
        const stops = await page.evaluate(() => [...document.querySelectorAll('#b21-jv [data-ds-json-row]')].filter((r) => r.tabIndex === 0).length);
        for (let i = 0; i < 4; i++) await page.keyboard.press('ArrowDown');
        await b21log();
        await page.keyboard.press('ArrowRight');
        const said = await b21log();
        await page.keyboard.press('ArrowRight');
        const inside = await page.evaluate(() => document.activeElement.closest('[data-ds-json-node]').querySelector('[data-ds-json-path]').dataset.dsJsonPath);
        return (first === 'data' && stops === 1 && said === 'expand:data.items' && inside === '["items",0]') || JSON.stringify({ first, stops, said, inside });
    });
    await check('Left goes back to the parent, then closes it', async () => {
        await page.keyboard.press('ArrowLeft');
        await page.keyboard.press('ArrowLeft');
        const open = await page.evaluate(() => document.querySelector('#b21-jv details[data-ds-json-path=\'["items"]\']').open);
        return (!open && await b21log() === 'collapse:data.items') || `still open: ${open}`;
    });
    await check('* opens every node beside this one, not a long string', async () => {
        await page.keyboard.press('*');
        const open = await page.evaluate(() => ['["items"]', '["meta"]', '["note"]'].map((p) => document.querySelector(`#b21-jv details[data-ds-json-path='${p}']`).open).join());
        await b21log();
        return open === 'true,true,false' || open;
    });
    await check('the node actions follow focus; Copy path copies data.meta["a b"]', async () => {
        await page.focus('#b21-jv details[data-ds-json-path=\'["meta"]\'] li:first-child [data-ds-json-row]');
        await page.keyboard.press('Tab');
        const on = await page.evaluate(() => document.activeElement.dataset.dsJsonCopy);
        await page.keyboard.press('Tab');
        await page.keyboard.press('Enter');
        await settle(100);
        const text = await page.evaluate(() => navigator.clipboard.readText());
        const said = await page.evaluate(() => document.querySelector('#b21-jv [data-ds-json-status]').textContent);
        return (on === 'value' && text === 'data.meta["a b"]' && said === 'Copied') || JSON.stringify({ on, text, said });
    });
    await check('Copy value copies a node as JSON, and a string as its text', async () => {
        // Off the bar first: while focus is in it, the pointer leaves it be.
        await page.focus('#b21-before');
        await page.hover('#b21-jv details[data-ds-json-path=\'["meta"]\'] > summary');
        await page.click('#b21-jv [data-ds-json-copy="value"]');
        await settle(100);
        const meta = await page.evaluate(() => navigator.clipboard.readText());
        await page.focus('#b21-before');
        await page.click('#b21-jv details[data-ds-json-path=\'["note"]\'] > summary');
        await page.hover('#b21-jv details[data-ds-json-path=\'["note"]\'] > summary');
        await page.click('#b21-jv [data-ds-json-copy="value"]');
        await settle(100);
        const note = await page.evaluate(() => navigator.clipboard.readText());
        return (JSON.stringify(JSON.parse(meta)) === '{"a b":true,"c":null}' && note === 'a long string that is cut') || JSON.stringify({ meta, note });
    });
    await check('a long string opens to its whole text, and "Show 2 more" to the rest of the items', async () => {
        const s = await page.evaluate(() => {
            const d = document.querySelector('#b21-jv details[data-ds-json-path=\'["note"]\']');
            const rest = document.querySelector('#b21-jv [data-ds-json-rest] > summary').textContent.trim();
            return { open: d.open, full: d.querySelector(':scope > span').checkVisibility(), rest };
        });
        return (s.open && s.full && s.rest === 'Show 2 more') || JSON.stringify(s);
    });
    await check('past maxNodes: a stub with nothing inside; opening it says `expand` with stub', async () => {
        const s = await page.evaluate(() => {
            const stub = document.querySelector('#b21-jv-stub [data-ds-json-stub]');
            return { path: stub?.dataset.dsJsonPath, rows: stub?.querySelectorAll('[data-ds-json-row]').length };
        });
        await b21log();
        await page.click('#b21-jv-stub [data-ds-json-stub] > summary');
        const said = await b21log();
        return (s.rows === 1 && said.endsWith(':stub')) || JSON.stringify({ ...s, said });
    });
}

group('presence stack (x-ds-presence)');
{
    await check('each face is a Tab stop named by its person, status and activity, its tooltip showing the same', async () => {
        await page.focus('#b21-ps [role="img"]');
        await settle(200);
        const s = await page.evaluate(() => ({
            name: document.activeElement.getAttribute('aria-label'),
            tip: [...document.querySelectorAll('#b21-ps [role="tooltip"]')].find((t) => t.checkVisibility())?.textContent.trim(),
        }));
        return (s.name === 'Maya Patel, online, typing…' && s.tip === 'Maya Patel, online, typing…') || JSON.stringify(s);
    });
    await check('focus fans the faces out (a transform, the layout unmoved)', async () => {
        const s = await page.evaluate(() => {
            const faces = [...document.querySelectorAll('#b21-ps [data-ds-presence-person]')];
            return faces.map((f) => getComputedStyle(f).translate).join('|');
        });
        await page.focus('#b21-before');
        await settle(250);
        const rest = await page.evaluate(() => [...document.querySelectorAll('#b21-ps [data-ds-presence-person]')].map((f) => getComputedStyle(f).translate).join('|'));
        return (s !== rest && /px/.test(s)) || `${s} / ${rest}`;
    });
    await check('"+2" opens a popover listing everyone, with status and activity', async () => {
        await page.click('#b21-ps [data-ds-popover-trigger] button');
        await settle(250);
        const s = await page.evaluate(() => {
            const panel = document.querySelector('#b21-ps [data-ds-popover-panel]');
            return { shown: panel.checkVisibility(), names: [...panel.querySelectorAll('li')].map((li) => {
                const said = li.cloneNode(true);
                said.querySelectorAll('[aria-hidden="true"]').forEach((n) => n.remove());
                return said.textContent.replace(/\s+/g, ' ').trim();
            }).join(' / ') };
        });
        await page.keyboard.press('Escape');
        return (s.shown && s.names === 'Maya Patel Online, typing… / Sam Lee Away / Ola Nordmann Busy / Kim Ito Offline, viewing') || JSON.stringify(s);
    });
    await check('the status is a word too, not colour alone', async () => {
        const s = await page.evaluate(() => [...document.querySelectorAll('#b21-ps [data-ds-status]')].map((w) => w.dataset.dsStatus + ':' + w.querySelector('.sr-only').textContent).slice(0, 2).join());
        return s === 'online:Online,away:Away' || s;
    });
}

group('metric ticker (marquee)');
{
    const mt = () => page.evaluate(() => {
        const root = document.getElementById('b21-mt');
        const track = root.querySelector('.marquee, [class*="marquee"]');
        const lists = root.querySelectorAll('ul');
        return {
            lists: lists.length, copy: `${lists[1]?.getAttribute('aria-hidden')}|${lists[1]?.inert}`,
            name: getComputedStyle(track).animationName, state: getComputedStyle(track).animationPlayState,
            pressed: root.querySelector('[data-ds-ticker-pause]').getAttribute('aria-pressed'),
            button: root.querySelector('[data-ds-ticker-pause]').checkVisibility(),
            live: [...lists[0].querySelectorAll('[aria-live]')].map((l) => l.textContent.replace(/\s+/g, ' ').trim()).join(),
            copyLive: lists[1]?.querySelectorAll('[aria-live]').length,
        };
    });
    await check('it moves, the loop\'s copy aria-hidden and inert, and only the one asked for is a live region', async () => {
        await page.mouse.move(0, 0);
        const s = await mt();
        return (s.lists === 2 && s.copy === 'true|true' && s.name === 'ds-marquee' && s.state === 'running' && s.live === 'Errors 3 3' && s.copyLive === 0) || JSON.stringify(s);
    });
    await check('the pause button stops it, and says so with aria-pressed', async () => {
        await page.click('#b21-mt [data-ds-ticker-pause]');
        await page.mouse.move(0, 0);
        await page.focus('#b21-before');
        const s = await mt();
        await page.click('#b21-mt [data-ds-ticker-pause]');
        await page.mouse.move(0, 0);
        await page.focus('#b21-before');
        const again = await mt();
        return (s.pressed === 'true' && s.state === 'paused' && again.state === 'running') || JSON.stringify({ s, again });
    });
    await check('hover and focus pause it too', async () => {
        await page.hover('#b21-mt [role="region"]');
        const hovered = (await mt()).state;
        await page.mouse.move(0, 0);
        await page.focus('#b21-mt [role="region"]');
        const focused = (await mt()).state;
        await page.focus('#b21-before');
        return (hovered === 'paused' && focused === 'paused') || `${hovered} ${focused}`;
    });
    await check('under reduced motion: a still row that scrolls, no copy shown, no pause button', async () => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        const s = await mt();
        const scroll = await page.evaluate(() => {
            const v = document.querySelector('#b21-mt [role="region"]');
            return `${getComputedStyle(v).overflowX}|${document.querySelectorAll('#b21-mt ul')[1].checkVisibility()}`;
        });
        await page.emulateMedia({ reducedMotion: 'no-preference' });
        return (s.name === 'none' && !s.button && scroll === 'auto|false') || JSON.stringify({ s, scroll });
    });
    await check('scroll: one line, scrolled sideways in a keyboard-reachable region', async () => {
        const s = await page.evaluate(() => {
            const v = document.querySelector('#b21-mt-scroll [role="region"]');
            return { tab: v.tabIndex, over: v.scrollWidth > v.clientWidth, snap: getComputedStyle(v).scrollSnapType };
        });
        return (s.tab === 0 && s.over && s.snap.startsWith('x')) || JSON.stringify(s);
    });
}

// ---------------------------------------------------------------- batch 22

group('batch 22: photo grid and lightbox');
{
    const lb = (sel = '#b22-pg') => page.evaluate((s) => {
        const root = document.querySelector(s).querySelector('[data-ds-lightbox]') ?? document.querySelector(s);
        const panel = root.querySelector('[data-ds-lightbox-panel]');
        const image = root.querySelector('[data-ds-lightbox-image]');
        return {
            open: root.querySelector('[data-ds-lightbox-layer]').checkVisibility(),
            name: panel.getAttribute('aria-label'),
            state: panel.dataset.dsState,
            counter: root.querySelector('[data-ds-lightbox-counter]').textContent,
            caption: root.querySelector('[data-ds-lightbox-caption]').hidden ? null : root.querySelector('[data-ds-lightbox-caption]').textContent,
            said: root.querySelector('[data-ds-lightbox-status]').textContent,
            prev: root.querySelector('[data-ds-lightbox-prev]').disabled,
            next: root.querySelector('[data-ds-lightbox-next]').disabled,
            src: image.getAttribute('src') ?? '',
            alt: image.alt,
            ghost: root.querySelector('[data-ds-lightbox-placeholder]').getAttribute('src') ?? '',
            transform: image.style.transform,
            zoomed: root.querySelector('[data-ds-lightbox-zoom]').getAttribute('aria-pressed'),
            thumbs: [...root.querySelectorAll('[data-ds-lightbox-strip] button')].map((b) => b.getAttribute('aria-current')).join(''),
            focus: document.activeElement === panel ? 'panel' : (document.activeElement.id || document.activeElement.getAttribute('aria-label') || document.activeElement.tagName),
            back: document.activeElement.closest('li') ? [...document.activeElement.closest('ul').children].indexOf(document.activeElement.closest('li')) : -1,
        };
    }, sel);
    const tile = (n) => `#b22-pg li:nth-child(${n}) a`;
    const settle = () => page.waitForTimeout(450);

    await check('each tile is a link to the full photo, marked for the lightbox; those past `max` are in the list, hidden', async () => {
        const s = await page.evaluate(() => [...document.querySelectorAll('#b22-pg li')].map((li) => `${li.hidden ? 'h' : 's'}:${li.querySelector('a').getAttribute('href').split('/').pop()}`).join(' '));
        return s === 's:harbour.svg s:forest.svg s:dunes.svg s:city.svg h:lake.svg h:meadow.svg' || s;
    });

    await check('a photo still loading: the panel says loading after 100 ms, over the thumbnail blurred; then the photo', async () => {
        const release = holdMedia('harbour.svg');
        await page.click(tile(1));
        await page.waitForTimeout(250);
        const loading = await lb();
        release();
        await settle();
        const ready = await lb();
        return (loading.open && loading.state === 'loading' && loading.ghost.endsWith('harbour.svg?thumb') && ready.state === 'ready' && ready.src.endsWith('/harbour.svg'))
            || JSON.stringify({ loading, ready });
    });

    await check('opened: a dialog named for the photo, focus on it, the counter, caption, strip and Previous disabled', async () => {
        const s = await lb();
        return (s.name === 'Photo 1 of 6: Two fishing boats in a calm harbour at sunrise' && s.focus === 'panel' && s.counter === '1 / 6'
            && s.caption === 'Morning in the harbour' && s.prev && !s.next && s.thumbs === 'truefalsefalsefalsefalsefalse' && s.alt.startsWith('Two fishing'))
            || JSON.stringify(s);
    });

    await check('Right moves on and says where it is; End and Home go to the ends, hidden photos included', async () => {
        await page.keyboard.press('ArrowRight');
        await settle();
        const two = await lb();
        await page.keyboard.press('End');
        await settle();
        const last = await lb();
        await page.keyboard.press('Home');
        await settle();
        const first = await lb();
        return (two.name === 'Photo 2 of 6: Pine trees on a hillside' && two.said === two.name && two.caption === 'The ridge path'
            && last.counter === '6 / 6' && last.next && last.src.endsWith('meadow.svg') && first.counter === '1 / 6')
            || JSON.stringify({ two, last, first });
    });

    await check('+ zooms (Zoom pressed), the arrows then pan and do not move on, - fits it again', async () => {
        await page.keyboard.press('+');
        const zoomed = await lb();
        await page.keyboard.press('ArrowRight');
        const panned = await lb();
        await page.keyboard.press('-');
        const fit = await lb();
        return (zoomed.zoomed === 'true' && /scale\(/.test(zoomed.transform) && panned.counter === '1 / 6' && panned.transform !== zoomed.transform
            && fit.zoomed === 'false' && fit.transform === '') || JSON.stringify({ zoomed, panned, fit });
    });

    await check('a click on the photo zooms in at the pointer, another fits it', async () => {
        const box = await page.locator('#b22-pg [data-ds-lightbox-image]').boundingBox();
        await page.mouse.click(box.x + box.width * 0.75, box.y + box.height / 2);
        const zoomed = await lb();
        await page.mouse.click(box.x + box.width / 2, box.y + box.height / 2);
        const fit = await lb();
        return (zoomed.zoomed === 'true' && fit.zoomed === 'false') || JSON.stringify({ zoomed, fit });
    });

    await check('a swipe sideways moves on; a short one does not', async () => {
        const box = await page.locator('#b22-pg [data-ds-lightbox-stage]').boundingBox();
        const swipe = async (dx) => {
            await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2);
            await page.mouse.down();
            for (let i = 1; i <= 8; i++) await page.mouse.move(box.x + box.width / 2 + (dx * i) / 8, box.y + box.height / 2, { steps: 2 });
            await page.waitForTimeout(150);
            await page.mouse.up();
            await settle();
        };
        await swipe(-30);
        const short = await lb();
        await swipe(-(box.width / 2));
        const long = await lb();
        return (short.counter === '1 / 6' && long.counter === '2 / 6') || JSON.stringify({ short: short.counter, long: long.counter });
    });

    await check('the thumbnail strip is one Tab stop; its arrows move between photos', async () => {
        await page.focus('#b22-pg [data-ds-lightbox-strip] button[aria-current="true"]');
        await page.keyboard.press('ArrowRight');
        await settle();
        const s = await lb();
        await page.focus('#b22-pg [data-ds-lightbox-panel]');
        return (s.counter === '3 / 6' && s.thumbs === 'falsefalsetruefalsefalsefalse'
            && (await page.evaluate(() => [...document.querySelectorAll('#b22-pg [data-ds-lightbox-strip] button')].filter((b) => b.tabIndex === 0).length)) === 1)
            || JSON.stringify(s);
    });

    await check('Escape closes it; focus goes back to the tile of the photo last shown', async () => {
        await page.keyboard.press('Escape');
        await settle();
        const s = await lb();
        return (!s.open && s.back === 2) || JSON.stringify(s);
    });

    await check('from "+2", moved to a hidden photo: focus goes back to the last tile that can be seen', async () => {
        await page.click(tile(4));
        await settle();
        await page.keyboard.press('ArrowRight');
        await settle();
        const five = await lb();
        await page.click('#b22-pg [data-ds-lightbox-close]');
        await settle();
        const s = await lb();
        return (five.counter === '5 / 6' && !s.open && s.back === 3) || JSON.stringify({ five, s });
    });

    await check('a press on the stage beside the photo closes it', async () => {
        await page.click(tile(2));
        await settle();
        const box = await page.locator('#b22-pg [data-ds-lightbox-stage]').boundingBox();
        await page.mouse.click(box.x + 4, box.y + box.height / 2);
        await settle();
        return !(await lb()).open || 'still open';
    });

    await check('on near-black in the light theme too: the layer takes the dark tokens', async () => {
        await page.click(tile(1));
        await settle();
        const lightness = await page.evaluate(() => {
            const probe = document.createElement('canvas').getContext('2d');
            probe.fillStyle = getComputedStyle(document.querySelector('#b22-pg [data-ds-lightbox-panel]')).backgroundColor;
            probe.fillRect(0, 0, 1, 1);
            const [r, g, b] = probe.getImageData(0, 0, 1, 1).data;
            return (r + g + b) / 3;
        });
        await page.keyboard.press('Escape');
        await settle();
        return lightness < 40 || `mean channel ${lightness}`;
    });

    await check('a photo that fails: the message and Try again, which loads it once it can', async () => {
        await page.click('#b22-open-b');
        await settle();
        const failed = await lb('#b22 [data-ds-lightbox="b22-loose"]');
        const retry = await page.locator('#b22 [data-ds-lightbox="b22-loose"] [data-ds-lightbox-retry]').isVisible();
        media.fail.delete('flaky.svg');
        await page.click('#b22 [data-ds-lightbox="b22-loose"] [data-ds-lightbox-retry]');
        await settle();
        const ok = await lb('#b22 [data-ds-lightbox="b22-loose"]');
        await page.keyboard.press('Escape');
        await settle();
        return (failed.state === 'error' && retry && failed.name === 'Photo 2 of 2: The flaky one' && ok.state === 'ready' && ok.src.endsWith('flaky.svg'))
            || JSON.stringify({ failed, retry, ok });
    });

    await check('the original link points at the photo shown', async () => {
        await page.click('#b22-open-a');
        await settle();
        const href = await page.locator('#b22 [data-ds-lightbox="b22-loose"] [data-ds-lightbox-original]').getAttribute('href');
        await page.keyboard.press('Escape');
        await settle();
        return href.endsWith('harbour.svg?loose') || href;
    });

    await check('a modified click, or an opener with no lightbox of its name, is left to the browser', async () => {
        const s = await page.evaluate(() => {
            let prevented = null;
            const note = (e) => ((prevented = e.defaultPrevented), e.preventDefault());
            document.addEventListener('click', note, { once: true });
            document.querySelector('#b22-pg li a').dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true, ctrlKey: true }));
            const ctrl = prevented;
            document.addEventListener('click', note, { once: true });
            document.querySelector('#b22-open-none').dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
            return { ctrl, none: prevented, open: document.querySelector('#b22-pg [data-ds-lightbox-layer]').checkVisibility() };
        });
        return (s.ctrl === false && s.none === false && !s.open) || JSON.stringify(s);
    });
}

group('batch 22: link preview');
{
    await check('the card is one link: named by title, domain and "opens in a new tab", described by its description', async () => {
        const s = await page.evaluate(() => {
            const a = document.querySelector('#b22-lp a');
            const text = (ids) => ids.split(' ').map((id) => document.getElementById(id).textContent.trim()).join(' | ');
            return { rel: a.rel, target: a.target, name: text(a.getAttribute('aria-labelledby')), desc: text(a.getAttribute('aria-describedby')) };
        });
        return (s.rel === 'noopener noreferrer' && s.target === '_blank' && s.name === 'A post | example.com | , opens in a new tab' && s.desc === 'About things.') || JSON.stringify(s);
    });
    await check('a javascript: URL is no link at all', async () =>
        (await page.locator('#b22-lp-bad a').count()) === 0 || 'it is a link');
    await check('✕ removes it and dispatches `dismiss`', async () => {
        await page.click('#b22-lp [data-ds-dismiss]');
        const s = await page.evaluate(() => ({ shown: document.querySelector('#b22-lp').checkVisibility(), log: Alpine.$data(document.getElementById('b22')).b22log.join() }));
        return (!s.shown && s.log.includes('dismiss')) || JSON.stringify(s);
    });
}

group('batch 22: audio player');
{
    const ap = (id = 'b22-ap') => page.evaluate((i) => {
        const root = document.getElementById(i);
        const media = root.querySelector('audio');
        return {
            ready: root.hasAttribute('data-ds-ready'),
            controls: media.hasAttribute('controls'),
            native: media.checkVisibility(),
            ui: root.querySelector('[data-ds-audio-ui]').checkVisibility(),
            t: Math.round(media.currentTime),
            paused: media.paused,
            playing: root.hasAttribute('data-ds-playing'),
            play: root.querySelector('[data-ds-audio-play]').getAttribute('aria-label'),
            text: root.querySelector('[data-ds-audio-seek]').getAttribute('aria-valuetext'),
            elapsed: root.querySelector('[data-ds-audio-elapsed]')?.textContent,
            remaining: root.querySelector('[data-ds-audio-remaining]')?.textContent,
            rate: root.querySelector('[data-ds-audio-rate]').textContent,
            muted: root.querySelector('[data-ds-audio-mute]')?.getAttribute('aria-pressed'),
            cue: [...root.querySelectorAll('[data-ds-audio-cue]')].map((c) => (c.getAttribute('aria-current') === 'true' ? 1 : 0)).join(''),
            error: root.querySelector('[data-ds-audio-error]').textContent,
        };
    }, id);
    const log = () => page.evaluate(() => Alpine.$data(document.getElementById('b22')).b22log.join(' '));
    await page.waitForFunction(() => document.querySelector('#b22-ap audio').readyState >= 1, null, { timeout: 5000 }).catch(() => {});

    await check('its own controls in place of the browser\'s; the scrubber says where it is in words', async () => {
        const s = await ap();
        return (s.ready && !s.controls && !s.native && s.ui && s.text === '0 seconds of 1 minute 30 seconds' && s.remaining === '−1:30') || JSON.stringify(s);
    });
    await check('the scrubber: arrows 5 s, Page Up 30 s, End and Home; times and words follow', async () => {
        await page.focus('#b22-ap [data-ds-audio-seek]');
        await page.keyboard.press('ArrowRight');
        const five = await ap();
        await page.keyboard.press('PageUp');
        const later = await ap();
        await page.keyboard.press('End');
        const end = await ap();
        await page.keyboard.press('Home');
        const home = await ap();
        return (five.t === 5 && five.text === '5 seconds of 1 minute 30 seconds' && five.elapsed === '0:05' && five.remaining === '−1:25'
            && later.t === 35 && later.cue === '010' && end.t === 90 && home.t === 0 && home.cue === '100')
            || JSON.stringify({ five, later, end, home });
    });
    await check('Space on the scrubber plays and pauses; play, pause and timeupdate are dispatched', async () => {
        await page.keyboard.press(' ');
        await page.waitForTimeout(1300);
        const on = await ap();
        await page.keyboard.press(' ');
        await page.waitForTimeout(100);
        const off = await ap();
        const l = await log();
        return (!on.paused && on.playing && on.play === 'Pause' && off.paused && !off.playing && off.play === 'Play'
            && l.includes('play:b22-ap') && l.includes('pause:b22-ap') && l.includes('time:b22-ap')) || JSON.stringify({ on, off, l });
    });
    await check('a cue seeks there and plays, and is marked current', async () => {
        await page.click('#b22-ap [data-ds-audio-cue]:nth-child(3) button');
        await page.waitForTimeout(200);
        const s = await ap();
        return (!s.paused && s.t >= 40 && s.t < 42 && s.cue === '001') || JSON.stringify(s);
    });
    await check('one at a time: starting another pauses it, but not an independent one', async () => {
        await page.click('#b22-ap2 [data-ds-audio-play]');
        await page.waitForTimeout(200);
        const first = await ap();
        await page.click('#b22-ap3 [data-ds-audio-play]');
        await page.waitForTimeout(200);
        const second = await ap('b22-ap2');
        const third = await ap('b22-ap3');
        await page.click('#b22-ap2 [data-ds-audio-play]');
        await page.click('#b22-ap3 [data-ds-audio-play]');
        return (first.paused && !second.paused && !third.paused) || JSON.stringify({ first: first.paused, second: second.paused, third: third.paused });
    });
    await check('speed steps through its list; mute is a toggle that says so', async () => {
        await page.click('#b22-ap [data-ds-audio-speed]');
        await page.click('#b22-ap [data-ds-audio-speed]');
        await page.click('#b22-ap [data-ds-audio-mute]');
        const s = await ap();
        await page.click('#b22-ap [data-ds-audio-mute]');
        const back = await ap();
        return (s.rate === '1.5×' && s.muted === 'true' && back.muted === 'false') || JSON.stringify({ s, back });
    });
    await check('a recording that cannot be played says so', async () => {
        await page.waitForTimeout(200);
        const s = await ap('b22-ap-bad');
        return s.error === 'This recording could not be played.' || JSON.stringify(s);
    });
}

group('batch 22: dictation button (on a stub SpeechRecognition)');
{
    const dict = (id = 'b22-dict') => page.evaluate((i) => {
        const root = document.getElementById(i);
        const button = root.querySelector('button');
        return {
            hidden: root.hidden, state: root.dataset.dsState, pressed: button.getAttribute('aria-pressed'), name: button.getAttribute('aria-label'),
            status: root.querySelector('[role=status]').textContent, value: document.getElementById('b22-notes').value,
            ring: root.querySelector('button > span').checkVisibility(),
        };
    }, id);
    const last = () => page.evaluate(() => ({ lang: b22Speech.last.lang, interim: b22Speech.last.interimResults, continuous: b22Speech.last.continuous }));
    const log = () => page.evaluate(() => Alpine.$data(document.getElementById('b22')).b22log.join(' '));

    await check('shown where the browser has speech recognition, a toggle at rest', async () => {
        const s = await dict();
        return (!s.hidden && s.pressed === 'false' && s.name === 'Dictate' && s.state === 'idle') || JSON.stringify(s);
    });
    await check('a press listens: pressed, renamed, "Listening…", the ring; in its language', async () => {
        await page.click('#b22-dict button');
        await page.waitForTimeout(50);
        const s = await dict();
        const r = await last();
        return (s.pressed === 'true' && s.name === 'Stop dictation' && s.status === 'Listening…' && s.state === 'listening' && s.ring
            && r.lang === 'en-GB' && r.interim && !r.continuous && (await log()).includes('start:b22-dict')) || JSON.stringify({ s, r });
    });
    await check('words as heard show in the status; the final ones go at the end of a field never focused, spaced, with an input event', async () => {
        await page.evaluate(() => {
            const f = document.getElementById('b22-notes');
            window.b22Input = 0;
            f.addEventListener('input', () => window.b22Input++);
        });
        await page.evaluate(() => b22Speech.last.say('thanks for', false));
        const interim = await dict();
        await page.evaluate(() => b22Speech.last.say('thanks for Thursday', true));
        const s = await dict();
        const l = await log();
        return (interim.status === 'thanks for' && s.value === 'Dear Sam, thanks for Thursday' && (await page.evaluate(() => window.b22Input)) === 1
            && l.includes('result:thanks for:false') && l.includes('result:thanks for Thursday:true')) || JSON.stringify({ interim, s, l });
    });
    await check('Escape stops it (and goes no further); `end` is dispatched', async () => {
        await page.keyboard.press('Escape');
        await page.waitForTimeout(50);
        const s = await dict();
        return (s.pressed === 'false' && s.name === 'Dictate' && s.status === '' && (await log()).includes('end:b22-dict')) || JSON.stringify(s);
    });
    await check('once the field has been in use, at its caret, spaced on both sides', async () => {
        await page.evaluate(() => {
            const f = document.getElementById('b22-notes');
            f.focus();
            f.setSelectionRange(4, 4);
        });
        await page.click('#b22-dict button');
        await page.waitForTimeout(50);
        await page.evaluate(() => b22Speech.last.say('old', true));
        await page.keyboard.press('Escape');
        await page.waitForTimeout(50);
        const s = await dict();
        await page.evaluate(() => (document.getElementById('b22-notes').value = 'Dear Sam, thanks for Thursday'));
        return s.value === 'Dear old Sam, thanks for Thursday' || JSON.stringify(s);
    });
    await check('it stops by itself after `timeout` with nothing heard', async () => {
        await page.click('#b22-dict button');
        await page.waitForTimeout(700);
        const s = await dict();
        return (s.state === 'idle' && s.pressed === 'false') || JSON.stringify(s);
    });
    await check('an error says what went wrong, and is dispatched', async () => {
        await page.click('#b22-dict button');
        await page.waitForTimeout(50);
        await page.evaluate(() => b22Speech.last.fail('not-allowed'));
        const s = await dict();
        return (s.state === 'error' && s.pressed === 'false' && s.status === 'Microphone permission was denied.' && (await log()).includes('error:not-allowed')) || JSON.stringify(s);
    });
    await check('without `for` it only dispatches what it heard', async () => {
        await page.click('#b22-dict-only button');
        await page.waitForTimeout(50);
        await page.evaluate(() => b22Speech.last.say('red shoes', true));
        await page.click('#b22-dict-only button');
        await page.waitForTimeout(50);
        const s = await dict('b22-dict-only');
        return (s.value === 'Dear Sam, thanks for Thursday' && (await log()).includes('result:red shoes:true') && s.pressed === 'false') || JSON.stringify(s);
    });
}

group('batch 23: agent activity (native details and CSS; x-ds-keep-toggle on top)');
{
    const isOpen = (sel) => page.evaluate((q) => document.querySelector(q).open, sel);
    // A re-render's change to `open`, as a morph makes it: the attribute,
    // then a task, by which the directive's observer has had its say.
    const rerender = async (sel, open) => {
        await page.evaluate(([q, o]) => document.querySelector(q).toggleAttribute('open', o), [sel, open]);
        await page.evaluate(() => new Promise((r) => setTimeout(r, 0)));
    };
    const body = '#b23-rs [role=region]';
    const addLines = (n) => page.evaluate(([q, n]) => {
        const box = document.querySelector(q).firstElementChild;
        for (let i = 0; i < n; i++) {
            const line = document.createElement('p');
            line.textContent = `Another line of thought, number ${box.children.length + 1}.`;
            box.append(line);
        }
    }, [body, n]);
    const view = () => page.evaluate((q) => {
        const el = document.querySelector(q);
        const box = el.getBoundingClientRect();
        const lines = [...el.firstElementChild.children];
        const last = lines.at(-1).getBoundingClientRect();
        return {
            overflow: el.scrollHeight > el.clientHeight + 1,
            lastInView: last.bottom <= box.bottom + 1 && last.bottom > box.top,
            firstSeen: lines.find((l) => l.getBoundingClientRect().bottom > box.top + 2)?.textContent,
        };
    }, body);

    await check('a running reasoning block follows new text to its bottom, with no script', async () => {
        await addLines(6);
        await settle(50);
        const v = await view();
        return (v.overflow && v.lastInView) || JSON.stringify(v);
    });
    await check('…and stays where a reader who scrolled up is reading', async () => {
        await page.evaluate((q) => { document.querySelector(q).scrollTop = -30; }, body);
        await settle(50);
        const before = await view();
        await addLines(3);
        await settle(50);
        const after = await view();
        await page.evaluate((q) => { document.querySelector(q).scrollTop = 0; }, body);
        return (!after.lastInView && before.firstSeen === after.firstSeen) || JSON.stringify({ before, after });
    });
    await check('the body is no live region; the state change is the status region outside the details', async () => {
        const s = await page.evaluate(() => ({
            live: document.querySelectorAll('#b23-rs details [aria-live], #b23-rs details [role=status]:not([data-ds-loader])').length,
            running: document.querySelector('#b23-rs > [role=status]').textContent.trim(),
            done: document.querySelector('#b23-rd > [role=status]').textContent.trim(),
        }));
        return (s.live === 0 && s.running === '' && s.done === 'Thought for 12 seconds') || JSON.stringify(s);
    });
    await check('a re-render that closes a tool call the reader opened is refused', async () => {
        await page.click('#b23-tc > summary');
        await settle(50);
        const opened = await isOpen('#b23-tc');
        await rerender('#b23-tc', false);
        return (opened && (await isOpen('#b23-tc'))) || `opened by the reader: ${opened}, after the re-render: ${await isOpen('#b23-tc')}`;
    });
    await check('…and one that opens it after the reader closed it', async () => {
        await page.click('#b23-tc > summary');
        await settle(50);
        const closed = !(await isOpen('#b23-tc'));
        await rerender('#b23-tc', true);
        return (closed && !(await isOpen('#b23-tc'))) || `closed by the reader: ${closed}, after: ${await isOpen('#b23-tc')}`;
    });
    await check('one the reader never touched follows the server', async () => {
        await rerender('#b23-ap', false);
        const closed = !(await isOpen('#b23-ap'));
        await rerender('#b23-ap', true);
        return (closed && (await isOpen('#b23-ap'))) || 'the untouched plan did not follow the re-render';
    });
    await check('collapsing while focus is in the body is refused, and the focus stays', async () => {
        await page.focus('#b23-rd [role=region]');
        await rerender('#b23-rd details', false);
        await settle(50);
        const s = await page.evaluate(() => ({
            open: document.querySelector('#b23-rd details').open,
            focus: document.activeElement?.matches('#b23-rd [role=region]'),
        }));
        return (s.open && s.focus) || JSON.stringify(s);
    });
    await check('a call waiting for approval opens over the reader\'s earlier close', async () => {
        await page.click('#b23-tw > summary');
        await settle(50);
        const closed = !(await isOpen('#b23-tw'));
        await rerender('#b23-tw', true);
        return (closed && (await isOpen('#b23-tw')) && (await page.locator('#b23-approve').isVisible())) || `closed: ${closed}, after: ${await isOpen('#b23-tw')}`;
    });
    await check('the fold hides all but the last rows, says how many, and shows them when opened', async () => {
        const seen = () => page.evaluate(() => ['b23-r1', 'b23-r2', 'b23-r3', 'b23-r4'].map((id) => (document.getElementById(id).checkVisibility() ? 1 : 0)).join(''));
        const words = () => page.locator('#b23-tl [data-ds-agent-fold] summary').innerText();
        const before = [await seen(), await words()];
        await page.click('#b23-tl [data-ds-agent-fold] summary');
        await settle(50);
        const after = [await seen(), await words()];
        return (before.join() === '0011,Show 2 earlier steps' && after.join() === '1111,Hide earlier steps') || JSON.stringify({ before, after });
    });
    await check('a collapsed row shows its title line, and opens natively', async () => {
        const hidden = () => page.getByText('Hidden body.').isVisible();
        const before = await hidden();
        await page.click('#b23-r2 summary');
        await settle(50);
        return (!before && (await hidden())) || `before ${before}, after ${await hidden()}`;
    });
    await check('the plan: the running step is aria-current="step", and every status is in words', async () => {
        const s = await page.evaluate(() => ({
            current: document.querySelector('#b23-ap [aria-current="step"] p')?.textContent.replace(/\s+/g, ' ').trim(),
            words: [...document.querySelectorAll('#b23-ap li .sr-only')].filter((e) => !e.closest('[aria-hidden="true"]')).map((e) => e.textContent.trim()).join('|'),
            count: document.querySelector('#b23-ap summary').innerText.includes('1 of 3 done'),
        }));
        return (s.current === 'In progress: Two' && s.words === 'Done:|In progress:|Pending:' && s.count) || JSON.stringify(s);
    });
    await check('the compact plan shows only the step the reader is on', async () => {
        const shown = await page.evaluate(() => [...document.querySelectorAll('#b23-apc li')].filter((li) => li.checkVisibility()).map((li) => li.querySelector('p').textContent.replace(/\s+/g, ' ').trim()));
        return (shown.length === 1 && shown[0] === 'Pending: Two') || JSON.stringify(shown);
    });
    await check('the agent status: a polite, atomic status region; the clock and Stop outside it', async () => {
        const s = await page.evaluate(() => {
            const region = document.querySelector('#b23-as [role=status][aria-live]');
            return {
                live: region?.getAttribute('aria-live'),
                atomic: region?.getAttribute('aria-atomic'),
                clockOutside: !region?.querySelector('time') && document.querySelector('#b23-as time')?.getAttribute('aria-hidden') === 'true',
                stopOutside: !region?.querySelector('a') && Boolean(document.querySelector('#b23-as a[href="#b23-stopped"]')),
            };
        });
        return (s.live === 'polite' && s.atomic === 'true' && s.clockOutside && s.stopOutside) || JSON.stringify(s);
    });
    await check('a followed run opens on its newest row', async () => {
        const s = await page.evaluate(() => {
            const box = document.getElementById('b23-tf');
            const rows = box.querySelectorAll('li');
            const b = box.getBoundingClientRect();
            const last = rows[rows.length - 1].getBoundingClientRect();
            return { scrolls: box.scrollHeight > box.clientHeight, lastInView: last.bottom <= b.bottom + 1, focusable: box.tabIndex === 0 && box.getAttribute('role') === 'region' };
        });
        return (s.scrolls && s.lastInView && s.focusable) || JSON.stringify(s);
    });
}

group('batch 24: chat building blocks (x-ds-prompt, dsFeedback; the rest native)');
{
    await page.evaluate(() => document.getElementById('b24').scrollIntoView({ block: 'start' }));
    await check('a starter prompt fills the field named by for: the text, a native input event, focus, the caret at the end, and choose', async () => {
        await page.click('#b24-sp button:has-text("Draft")');
        await settle(50);
        const s = await page.evaluate(() => {
            const f = document.getElementById('b24-box');
            return { value: f.value, input: window.b24Input, focus: document.activeElement === f, caret: f.selectionStart === f.value.length && f.selectionEnd === f.value.length, selected: window.b24Selected };
        });
        return (s.value === 'Draft a reply' && s.input === 'Event:Draft a reply' && s.focus && s.caret && s.selected === 'Draft a reply') || JSON.stringify(s);
    });
    await check('a suggestion in a form posts prompt=…; one whose select is cancelled posts nothing', async () => {
        await page.click('#b24-spp button');
        await settle(50);
        const posted = await page.evaluate(() => window.b24SpPosted);
        await page.evaluate(() => { window.b24SpPosted = null; });
        await page.click('#b24-spx button');
        await settle(50);
        const after = await page.evaluate(() => [window.b24SpPosted, window.b24Cancelled]);
        return (JSON.stringify(posted) === '["prompt=Posted"]' && after[0] === null && after[1] === 'Cancelled') || JSON.stringify({ posted, after });
    });

    const fb = (sel) => page.evaluate((q) => {
        const r = document.querySelector(q);
        const b = (w) => r.querySelector(`[data-ds-feedback-choice="${w}"]`);
        const more = r.querySelector('[data-ds-feedback-more]');
        return {
            up: b('up').getAttribute('aria-pressed'), down: b('down').getAttribute('aria-pressed'), upValue: b('up').value,
            more: more ? more.open && more.checkVisibility() : null,
            thanks: r.querySelector('[data-ds-feedback-thanks]').textContent.trim(),
        };
    }, sel);
    await check('a thumb is a toggle: pressed and thanked, and pressed again it clears; feedback carries each value', async () => {
        await page.click('#b24-rf [data-ds-feedback-choice="up"]');
        await settle(50);
        const a = await fb('#b24-rf');
        await page.click('#b24-rf [data-ds-feedback-choice="up"]');
        await settle(50);
        const b = await fb('#b24-rf');
        const values = await page.evaluate(() => window.b24Feedback.map((d) => d.value).join(','));
        return (a.up === 'true' && a.upValue === '' && a.thanks === 'Thanks for the feedback' && b.up === 'false' && b.upValue === 'up' && b.thanks === '' && values === 'up,') || JSON.stringify({ a, b, values });
    });
    await check('a thumbs down opens the follow-up and leaves focus on the button; Send carries the reasons and the comment, then thanks', async () => {
        await page.click('#b24-rf [data-ds-feedback-choice="down"]');
        await settle(50);
        const a = await fb('#b24-rf');
        const focus = await page.evaluate(() => document.activeElement?.dataset?.dsFeedbackChoice);
        await page.click('#b24-rf [data-ds-feedback-more] :text("Not correct")');
        await page.fill('#b24-rf textarea', 'Wrong date');
        await page.click('#b24-rf [data-ds-feedback-send]');
        await settle(50);
        const b = await fb('#b24-rf');
        const last = await page.evaluate(() => JSON.stringify(window.b24Feedback.at(-1)));
        return (a.down === 'true' && a.more === true && focus === 'down' && b.down === 'true' && b.more === false && b.thanks === 'Thanks for the feedback'
            && last === '{"value":"down","reasons":["wrong"],"comment":"Wrong date"}') || JSON.stringify({ a, focus, b, last });
    });
    await check('with an action the press posts the form; a cancelled feedback posts nothing and is drawn here instead', async () => {
        await page.click('#b24-rfa [data-ds-feedback-choice="down"]');
        await settle(50);
        const posted = await page.evaluate(() => window.b24FbPosted);
        await page.click('#b24-rfc [data-ds-feedback-choice="up"]');
        await settle(50);
        const c = await fb('#b24-rfc');
        const s = await page.evaluate(() => [window.b24FbCancelled, window.b24FbCancelledPosted ?? false]);
        return (JSON.stringify(posted) === '["feedback=down"]' && s[0] === 'up' && s[1] === false && c.up === 'true') || JSON.stringify({ posted, s, c });
    });

    await check('a citation is a link to its card, and keyboard focus on it shows the source, which Escape closes', async () => {
        const card = () => page.evaluate(() => document.querySelector('#b24 [data-ds-citation] [data-ds-hover-card-panel]').checkVisibility());
        await page.focus('#b24-before-cite');
        await page.keyboard.press('Tab');
        const s = await page.evaluate(() => ({ href: document.activeElement.getAttribute('href'), name: document.activeElement.getAttribute('aria-label') }));
        await settle(750);
        const open = await card();
        const link = await page.evaluate(() => document.querySelector('#b24 [data-ds-citation] [data-ds-hover-card-panel] a')?.href);
        await page.keyboard.press('Escape');
        await settle(250);
        const shut = !(await card());
        return (s.href === '#b24-src-1' && s.name === 'Source 1: Refund policy' && open && link === 'https://example.com/refunds' && shut) || JSON.stringify({ s, open, link, shut });
    });

    await check('the stats popover: a native details that Escape closes onto its button, and a press outside closes', async () => {
        const open = () => page.evaluate(() => document.querySelector('#b24-gs details').open);
        await page.click('#b24-gs summary');
        await settle(100);
        const opened = (await open()) && (await page.evaluate(() => document.querySelector('#b24-gs details > div').checkVisibility()));
        await page.keyboard.press('Escape');
        await settle(100);
        const escaped = !(await open()) && (await page.evaluate(() => document.activeElement === document.querySelector('#b24-gs summary')));
        await page.click('#b24-gs summary');
        await settle(100);
        await page.click('#b24-before-stats');
        await settle(100);
        const outside = !(await open());
        return (opened && escaped && outside) || JSON.stringify({ opened, escaped, outside });
    });

    await check('Enter in the key field saves (the hidden default button), never Remove; Test posts intent=test', async () => {
        await page.fill('#b24-key', 'sk-new');
        await page.press('#b24-key', 'Enter');
        await settle(50);
        const enter = await page.evaluate(() => window.b24KeySent);
        await page.click('#b24-kf button[name="intent"][value="test"]');
        await settle(50);
        const test = await page.evaluate(() => window.b24KeySent);
        return (enter?.includes('intent=save') && enter.includes('api_key=sk-new') && !enter.includes('intent=remove') && test?.includes('intent=test')) || JSON.stringify({ enter, test });
    });
    await check('reveal is a toggle named "Show key" that shows what is typed', async () => {
        await page.click('#b24-kf button[aria-controls="b24-key"]');
        await settle(50);
        const s = await page.evaluate(() => {
            const b = document.querySelector('#b24-kf button[aria-controls="b24-key"]');
            return { type: document.getElementById('b24-key').type, name: b.getAttribute('aria-label'), pressed: b.getAttribute('aria-pressed') };
        });
        await page.click('#b24-kf button[aria-controls="b24-key"]');
        return (s.type === 'text' && s.name === 'Show key' && s.pressed === 'true') || JSON.stringify(s);
    });
    await check('a listener on the tag hears test; cancelling it posts nothing', async () => {
        await page.click('#b24-kt button[value="test"]');
        await settle(50);
        const s = await page.evaluate(() => [window.b24Tested, window.b24TestPosted ?? false]);
        return (s[0] === 1 && s[1] === false) || JSON.stringify(s);
    });

    await check('the provider pill: one polite status saying the overall state, not the counts', async () => {
        const s = await page.evaluate(() => {
            const live = [...document.querySelectorAll('#b24-ps [aria-live]')];
            return { n: live.length, polite: live[0]?.getAttribute('aria-live'), said: live[0]?.textContent.trim(), shown: document.getElementById('b24-ps').innerText.includes('1 degraded') };
        });
        return (s.n === 1 && s.polite === 'polite' && s.said === 'Degraded performance' && s.shown) || JSON.stringify(s);
    });
}

group('batch 25: shell parts (dsSaveBar, dsRowSelect, dsSelectionBar, dsEmit; top nav and page header on inline Alpine)');
{
    const shown = (sel) => page.evaluate((q) => document.querySelector(q)?.checkVisibility({ visibilityProperty: true }) ?? null, sel);

    await page.evaluate(() => document.getElementById('b25').scrollIntoView({ block: 'start' }));

    await check('a narrow top nav swaps its items for a menu button; a wide one keeps them, with no button', async () => {
        const s = {
            narrowItems: await shown('#b25-tn > div nav'),
            narrowButton: await shown('#b25-tn button[aria-haspopup="dialog"]'),
            wideItems: await shown('#b25-tnw > div nav'),
            wideButton: await shown('#b25-tnw button[aria-haspopup="dialog"]'),
        };
        return (!s.narrowItems && s.narrowButton && s.wideItems && !s.wideButton) || JSON.stringify(s);
    });

    await check('the menu button opens a drawer holding the items, the current one marked; a link in it closes the drawer', async () => {
        await page.click('#b25-tn button[aria-haspopup="dialog"]');
        await settle(450);
        const open = await page.evaluate(() => {
            const d = document.querySelector('#b25-tn [role="dialog"]');
            return {
                shown: d.checkVisibility(),
                expanded: document.querySelector('#b25-tn button[aria-haspopup="dialog"]').getAttribute('aria-expanded'),
                links: [...d.querySelectorAll('[data-ds-top-nav-menu] > li > a, [data-ds-top-nav-menu] > li > details > summary')].map((a) => a.textContent.trim().replace(/\s+/g, ' ')),
                current: d.querySelector('a[aria-current="page"]')?.textContent.trim(),
                copies: document.querySelectorAll('#b25-tn a[aria-current="page"]').length,
            };
        });
        await page.click('#b25-tn [role="dialog"] a[href="#b25-inbox"]');
        await settle(450);
        const after = await page.evaluate(() => ({ shown: document.querySelector('#b25-tn [role="dialog"]').checkVisibility(), hash: location.hash, copies: document.querySelectorAll('#b25-tn a[aria-current="page"]').length }));
        return (open.shown && open.expanded === 'true' && open.links.join('|') === 'Home|Inbox 3|Reports' && open.current === 'Home' && open.copies === 2
            && !after.shown && after.hash === '#b25-inbox' && after.copies === 1) || JSON.stringify({ open, after });
    });

    const disclosure = () => page.evaluate(() => {
        const d = document.querySelector('#b25-tnw details');
        return { open: d.open, panel: d.querySelector('[data-ds-top-nav-panel]').checkVisibility(), current: d.querySelector('summary').hasAttribute('data-current'), focus: document.activeElement?.id || document.activeElement?.tagName };
    });
    await check('a disclosure, not a menu: the summary opens a list of links (no menu roles), drawn current when one of them is', async () => {
        await page.click('#b25-tnw summary');
        await settle(100);
        const s = await disclosure();
        const roles = await page.evaluate(() => document.querySelectorAll('#b25-tnw [role="menu"], #b25-tnw [role="menuitem"], #b25-tnw [role="menubar"]').length);
        return (s.open && s.panel && s.current && roles === 0) || JSON.stringify({ ...s, roles });
    });
    await check('Escape inside closes it and gives focus back to the summary', async () => {
        await page.focus('#b25-tnw [data-ds-top-nav-panel] a[href="#b25-sales"]');
        await page.keyboard.press('Escape');
        await settle(50);
        const s = await disclosure();
        return (!s.open && s.focus === 'SUMMARY') || JSON.stringify(s);
    });
    await check('Tab past its last link closes it; so does a press outside', async () => {
        await page.click('#b25-tnw summary');
        await settle(50);
        await page.focus('#b25-tnw [data-ds-top-nav-panel] a[href="#b25-costs"]');
        await page.keyboard.press('Tab');
        await settle(50);
        const tabbed = await disclosure();
        await page.click('#b25-tnw summary');
        await settle(50);
        await page.click('#b25-phw h1');
        await settle(50);
        const pressed = await disclosure();
        return (!tabbed.open && tabbed.focus === 'b25-tn-after' && !pressed.open) || JSON.stringify({ tabbed, pressed });
    });

    await check('a narrow page header folds its secondary actions into More; a wide one shows them as buttons', async () => {
        const s = {
            narrowButtons: await shown('#b25-phn a[href="#b25-export"]:not([role])'),
            narrowMore: await shown('#b25-phn [data-ds-dropdown] button'),
            wideButtons: await shown('#b25-phw a[href="#b25-export"]:not([role])'),
            wideMore: await shown('#b25-phw [data-ds-dropdown] button'),
        };
        await page.click('#b25-phn [data-ds-dropdown] button');
        await settle(250);
        s.items = await page.evaluate(() => [...document.querySelectorAll('#b25-phn [role="menuitem"]')].filter((i) => i.checkVisibility()).map((i) => i.textContent.trim()).join('|'));
        await page.keyboard.press('Escape');
        await settle(200);
        return (!s.narrowButtons && s.narrowMore && s.wideButtons && !s.wideMore && s.items === 'Export|Archive') || JSON.stringify(s);
    });

    const bar = (sel = '#b25-sb') => page.evaluate((q) => {
        const b = document.querySelector(q);
        return { floating: b.dataset.dsSaveBar, dirty: b.hasAttribute('data-ds-dirty'), shown: b.checkVisibility({ visibilityProperty: true }), said: b.querySelector('[data-ds-save-bar-status]').textContent };
    }, sel);
    await page.evaluate(() => document.getElementById('b25-sf').scrollIntoView({ block: 'start' }));
    await check('the save bar floats once the script runs, and is out of sight while the form is clean', async () => {
        const s = await bar();
        return (s.floating === 'floating' && !s.dirty && !s.shown && s.said === '') || JSON.stringify(s);
    });
    await check('a change shows it and says its message once; changing it back hides it again', async () => {
        await page.fill('#b25-sf-name', 'Acme Ltd');
        await settle(450);
        const dirty = await bar();
        await page.fill('#b25-sf-name', 'Acme');
        await settle(450);
        const clean = await bar();
        return (dirty.dirty && dirty.shown && dirty.said === 'You have unsaved changes' && !clean.dirty && !clean.shown && clean.said === '') || JSON.stringify({ dirty, clean });
    });
    await check('a checkbox, a multiple select and a hidden field written by a script all count', async () => {
        const seen = [];
        await page.check('#b25-sf-news');
        await settle(100);
        seen.push((await bar()).dirty);
        await page.uncheck('#b25-sf-news');
        await settle(100);
        seen.push((await bar()).dirty);
        await page.selectOption('#b25-sf-tags', ['a', 'b']);
        await settle(100);
        seen.push((await bar()).dirty);
        await page.selectOption('#b25-sf-tags', ['a']);
        await settle(100);
        seen.push((await bar()).dirty);
        await page.click('#b25-sf-paint');
        await settle(100);
        seen.push((await bar()).dirty);
        await page.evaluate(() => { document.getElementById('b25-sf-hidden').value = '#000000'; });
        await settle(100);
        seen.push((await bar()).dirty);
        return seen.join(',') === 'true,false,true,false,true,false' || seen.join(',');
    });
    await check('while dirty the guard asks before unloading; clean, it does not', async () => {
        const ask = () => page.evaluate(() => { const e = new Event('beforeunload', { cancelable: true }); window.dispatchEvent(e); return e.defaultPrevented; });
        const clean = await ask();
        await page.fill('#b25-sf-name', 'Acme Ltd');
        await settle(100);
        const dirty = await ask();
        return (!clean && dirty) || JSON.stringify({ clean, dirty });
    });
    await check('Discard is the form\'s reset: the fields go back, discard is dispatched after, and the bar hides', async () => {
        await page.click('#b25-sb button[type="reset"]');
        await settle(450);
        const s = { ...(await bar()), name: await page.inputValue('#b25-sf-name'), discarded: await page.evaluate(() => window.b25Discarded) };
        return (!s.dirty && !s.shown && s.name === 'Acme' && s.discarded === 'Acme') || JSON.stringify(s);
    });
    await check('Save is the form\'s submit, and the guard stays quiet for it', async () => {
        await page.fill('#b25-sf-name', 'Acme Ltd');
        await settle(450);
        await page.click('#b25-sb button[type="submit"]');
        await settle(50);
        const s = await page.evaluate(() => { const e = new Event('beforeunload', { cancelable: true }); window.dispatchEvent(e); return { saved: window.b25Saved, asked: e.defaultPrevented }; });
        return (s.saved?.includes('name=Acme Ltd') && !s.asked) || JSON.stringify(s);
    });
    await check('host-driven: it watches nothing, and shows and speaks when the host sets data-ds-dirty (wire:dirty.attr)', async () => {
        const before = await bar('#b25-sbh');
        await page.evaluate(() => document.getElementById('b25-sbh').setAttribute('data-ds-dirty', ''));
        await settle(450);
        const on = await bar('#b25-sbh');
        await page.evaluate(() => document.getElementById('b25-sbh').removeAttribute('data-ds-dirty'));
        await settle(450);
        const off = await bar('#b25-sbh');
        return (!before.shown && on.shown && on.said === 'Host-driven' && !off.shown && off.said === '') || JSON.stringify({ before, on, off });
    });

    await page.evaluate(() => document.getElementById('b25-bf').scrollIntoView({ block: 'start' }));
    const row = (n) => `#b25-tbl [data-ds-select-row][value="${n}"]`;
    const sel = () => page.evaluate(() => {
        const b = document.getElementById('b25-bar');
        const all = document.querySelector('#b25-tbl [data-ds-select-all]');
        return {
            shown: b.checkVisibility(),
            count: b.querySelector('[data-ds-selection-count]').textContent.trim(),
            said: b.querySelector('[data-ds-selection-status]').textContent,
            checked: [...document.querySelectorAll('#b25-tbl [data-ds-select-row]:checked')].map((x) => x.value).join(','),
            all: all.checked ? 'all' : all.indeterminate ? 'mixed' : 'none',
            everything: b.querySelector('[data-ds-selection-all]').checkVisibility(),
            posts: !b.querySelector('[data-ds-selection-all-input]').disabled,
        };
    });
    await check('the script shows the select-all box; the bar is hidden while nothing is selected', async () => {
        const wrap = await shown('#b25-tbl [data-ds-select-all-wrap]');
        const s = await sel();
        return (wrap && !s.shown && s.all === 'none') || JSON.stringify({ wrap, ...s });
    });
    await check('a row\'s box brings up the bar with the count, said a moment later; the header goes mixed', async () => {
        await page.click(row(41));
        await settle(50);
        const now = await sel();
        await settle(500);
        const later = await sel();
        return (now.shown && now.count === '1 selected' && now.said === '' && now.all === 'mixed' && later.said === '1 selected') || JSON.stringify({ now, later });
    });
    await check('Shift with a press checks the run between; at every row the header is full and "Select all 240" is offered', async () => {
        await page.click(row(44), { modifiers: ['Shift'] });
        await settle(50);
        const s = await sel();
        return (s.checked === '41,42,43,44' && s.all === 'all' && s.everything && s.count === '4 selected') || JSON.stringify(s);
    });
    await check('"Select all 240": the form posts all=1 with the rows, the count says so, select-all fires; a change takes it back', async () => {
        await page.click('#b25-bar [data-ds-selection-all]');
        await settle(50);
        const chosen = await sel();
        const fired = await page.evaluate(() => window.b25All);
        await page.click('#b25-archive');
        await settle(50);
        const posted = await page.evaluate(() => window.b25Bulk.join('&'));
        await page.click(row(42));
        await settle(50);
        const back = await sel();
        return (chosen.count === 'All 240 selected' && chosen.posts && !chosen.everything && fired === 240
            && posted === 'all=1&action=archive&selected[]=41&selected[]=42&selected[]=43&selected[]=44'
            && back.count === '3 selected' && !back.posts && back.all === 'mixed') || JSON.stringify({ chosen, fired, posted, back });
    });
    await check('the header box sets every row, each with a native change event (never a CustomEvent)', async () => {
        await page.evaluate(() => {
            window.b25Changes = [];
            document.getElementById('b25-tbl').addEventListener('change', (e) => e.target.matches('[data-ds-select-row]') && window.b25Changes.push(`${e.target.value}:${e.constructor.name}`));
        });
        await page.click('#b25-tbl [data-ds-select-all]');
        await settle(50);
        const full = await sel();
        await page.click('#b25-tbl [data-ds-select-all]');
        await settle(50);
        const none = await sel();
        const changes = await page.evaluate(() => window.b25Changes.join(' '));
        return (full.checked === '41,42,43,44' && none.checked === '' && !none.shown && changes === '42:Event 41:Event 42:Event 43:Event 44:Event') || JSON.stringify({ full, none, changes });
    });
    await check('Clear empties every box and gives focus to the header box, since the bar is going', async () => {
        await page.click(row(41));
        await page.click(row(43));
        await settle(50);
        await page.click('#b25-bar [data-ds-selection-clear]');
        await settle(50);
        const s = await sel();
        const focus = await page.evaluate(() => document.activeElement?.hasAttribute('data-ds-select-all'));
        return (s.checked === '' && !s.shown && focus) || JSON.stringify({ ...s, focus });
    });
    await check('from the keyboard: Space on a box, Tab on, then Shift+Space checks the run between', async () => {
        await page.focus(row(41));
        await page.keyboard.press('Space');
        await page.keyboard.press('Tab');
        await page.keyboard.press('Tab');
        await page.keyboard.press('Shift+Space');
        await settle(50);
        const s = await sel();
        await page.click('#b25-bar [data-ds-selection-clear]');
        await settle(50);
        return (s.checked === '41,42,43' && s.all === 'mixed') || JSON.stringify(s);
    });

    await page.evaluate(() => document.getElementById('b25-fu').closest('.block').scrollIntoView({ block: 'start' }));
    await check('file rows: a bar named by the file, the visible words hidden, one polite status per finished file, and the tally', async () => {
        const s = await page.evaluate(() => {
            const root = document.getElementById('b25-fu').closest('.block');
            const bar = root.querySelector('[data-ds-upload-status="uploading"] [role="progressbar"]');
            return {
                bar: `${bar?.getAttribute('aria-label')}:${bar?.getAttribute('aria-valuenow')}`,
                said: [...root.querySelectorAll('li[data-ds-upload-status] [role="status"]')].map((x) => x.textContent.trim()).join('|'),
                summary: root.querySelector('[data-ds-upload-summary]')?.textContent.trim(),
                link: root.querySelector('[data-ds-upload-status="done"] a')?.getAttribute('href'),
            };
        });
        return (s.bar === 'report.pdf:40' && s.said === '|q3.csv: Failed. Too large|logo.png: Uploaded' && s.summary === '1 of 3 uploaded' && s.link === '#b25-logo') || JSON.stringify(s);
    });
    await check('Cancel, Retry and Remove dispatch cancel-upload, retry and remove with the file\'s id', async () => {
        await page.evaluate(() => { window.b25Files = []; });
        await page.click('[data-ds-upload-status="uploading"] [data-ds-emit="cancel-upload"]');
        await page.click('[data-ds-upload-status="failed"] [data-ds-emit="retry"]');
        await page.click('[data-ds-upload-status="failed"] [data-ds-emit="remove"]');
        await page.click('[data-ds-upload-status="done"] [data-ds-emit="remove"]');
        await settle(50);
        const s = await page.evaluate(() => window.b25Files.join(' '));
        return s === 'cancel:1 retry:2 remove:2 remove:3' || s;
    });
    await check('a Livewire upload\'s progress is drawn on the files just chosen, which give way when it finishes', async () => {
        await page.setInputFiles('#b25-fu', [{ name: 'new.txt', mimeType: 'text/plain', buffer: Buffer.from('hello') }]);
        await settle(50);
        const fire = (name, detail) => page.evaluate(([n, d]) => document.getElementById('b25-fu').dispatchEvent(new CustomEvent(n, { bubbles: true, detail: d })), [name, detail]);
        await fire('livewire-upload-start', null);
        await fire('livewire-upload-progress', { progress: 55 });
        await settle(50);
        const during = await page.evaluate(() => {
            const bars = [...document.getElementById('b25-fu').closest('.block').querySelectorAll('[role="progressbar"]')].filter((b) => b.checkVisibility());
            const chip = bars.find((b) => b.getAttribute('aria-label') === 'new.txt');
            return chip ? `${chip.getAttribute('aria-valuenow')}:${chip.style.getPropertyValue('--ds-progress').trim()}` : bars.map((b) => b.getAttribute('aria-label')).join(',');
        });
        await fire('livewire-upload-finish', null);
        await settle(50);
        const chips = await page.evaluate(() => [...document.getElementById('b25-fu').closest('.block').querySelectorAll('template + li, li')].filter((li) => li.textContent.includes('new.txt')).length);
        return (during === '55:55' && chips === 0) || JSON.stringify({ during, chips });
    });

    await page.evaluate(() => { document.getElementById('b25-nl').scrollIntoView({ block: 'start' }); history.replaceState(null, '', location.pathname); });
    await check('a notification row is one link: a press on its body follows it, and its actions stay their own buttons', async () => {
        // A real press where the body's words are: the link's ::after covers them.
        const at = await page.evaluate(() => {
            const body = [...document.querySelectorAll('#b25-nl li *')].find((el) => el.children.length === 0 && el.textContent.trim() === 'Looks good.');
            const r = body.getBoundingClientRect();
            return { x: r.left + 8, y: r.top + r.height / 2, hit: document.elementFromPoint(r.left + 8, r.top + r.height / 2)?.closest('a')?.getAttribute('href') };
        });
        await page.mouse.click(at.x, at.y);
        await settle(50);
        const followed = await page.evaluate(() => location.hash);
        await page.evaluate(() => history.replaceState(null, '', location.pathname));
        await page.click('#b25-accept');
        await settle(50);
        const s = await page.evaluate(() => ({ accepted: window.b25Accepted, hash: location.hash, nested: document.querySelectorAll('#b25-nl a button, #b25-nl a a, #b25-nl a input').length }));
        return (followed === '#b25-n7' && s.accepted && s.hash === '' && s.nested === 0) || JSON.stringify({ followed, ...s });
    });
    await check('unread: a dot, and "Unread:" in the link\'s name; Mark as read and Dismiss dispatch read and dismiss with the id', async () => {
        const name = await page.evaluate(() => document.querySelector('#b25-nl a[data-ds-notification-link]').textContent.trim().replace(/\s+/g, ' '));
        await page.click('#b25-nl [data-ds-emit="read"]');
        await page.click('#b25-nl [data-ds-emit="dismiss"]');
        await settle(50);
        const s = await page.evaluate(() => window.b25Notes?.join(' '));
        return (name === 'Unread: Maya commented' && s === 'read:7 dismiss:7') || JSON.stringify({ name, s });
    });
}

// ---------------------------------------------------------------- batch 30B: form controls

group('batch 30B: form controls (select attributes, …)');
{
    const nameOf = (sel) => page.locator(sel).evaluate((el) => {
        // The accessible name as the trigger's own markup gives it: aria-label,
        // else the text of what aria-labelledby points at.
        if (el.getAttribute('aria-label')) return el.getAttribute('aria-label');
        return (el.getAttribute('aria-labelledby') ?? '').split(' ').map((id) => document.getElementById(id)?.textContent.trim()).join(' ');
    });

    await check('select: x-model on a host property called `value` binds the host, not the select itself; the host\'s value wins at start', async () => {
        const start = { shown: (await page.locator('#b30-sel-x').innerText()).trim(), host: await page.locator('#b30-sel-x-out').innerText() };
        await page.click('#b30-sel-x');
        await page.click('#b30-sel-x-listbox [data-value="a"]');
        await settle(100);
        const chosen = await page.locator('#b30-sel-x-out').innerText();
        await page.click('#b30-sel-x-set');
        await settle(100);
        const set = { shown: (await page.locator('#b30-sel-x').innerText()).trim(), posted: await page.locator('#b30-sel-x').evaluate((el) => el.parentElement.querySelector('input[type=hidden]').value) };
        return (start.shown === 'Bravo' && start.host === 'b' && chosen === 'a' && set.shown === 'Charlie' && set.posted === 'c')
            || JSON.stringify({ start, chosen, set });
    });

    await check('select: aria-label names the trigger and the list; hideLabel keeps the label as the name', async () => {
        const aria = await nameOf('#b30-sel-aria');
        const list = await page.locator('#b30-sel-aria-listbox').getAttribute('aria-label');
        const hidden = await nameOf('#b30-sel-hidden');
        const shown = await page.locator('#b30-sel-hidden').evaluate((el) => document.querySelector(`label[for="${el.id}"]`).getBoundingClientRect().width > 1);
        return (aria === 'Rows per page' && list === 'Rows per page' && hidden.startsWith('Time zone') && !shown) || JSON.stringify({ aria, list, hidden, shown });
    });

    await check('select: required stops the form until something is chosen, and the browser\'s focus goes on to the trigger', async () => {
        const before = await page.evaluate(() => document.getElementById('b30-sel-form').checkValidity());
        await page.evaluate(() => document.getElementById('b30-sel-form').reportValidity());
        await settle(100);
        const focused = await page.evaluate(() => document.activeElement?.id);
        await page.click('#b30-sel-req');
        await page.click('#b30-sel-req-listbox [data-value="pro"]');
        await settle(100);
        const after = await page.evaluate(() => document.getElementById('b30-sel-form').checkValidity());
        const posted = await page.evaluate(() => new FormData(document.getElementById('b30-sel-form')).getAll('plan'));
        return (before === false && focused === 'b30-sel-req' && after === true && JSON.stringify(posted) === '["pro"]')
            || JSON.stringify({ before, focused, after, posted });
    });

    await check('date picker: with hideLabel it sits level with a select in a filter row, and is named by its label and value', async () => {
        const s = await page.evaluate(() => {
            const sel = document.getElementById('b30-row-sel').getBoundingClientRect();
            const trigger = document.getElementById('b30-row-date');
            const date = trigger.getBoundingClientRect();
            const names = (trigger.getAttribute('aria-labelledby') ?? '').split(' ').map((id) => document.getElementById(id)?.textContent.trim());
            return { top: Math.round(date.top - sel.top), bottom: Math.round(date.bottom - sel.bottom), width: Math.round(trigger.closest('[x-data]').getBoundingClientRect().width), name: names.join(' ') };
        });
        return (s.top === 0 && s.bottom === 0 && s.width === 256 && s.name.startsWith('Updated')) || JSON.stringify(s);
    });

    await check('inline edit: help is described and shown, and hidden while a failed save\'s error shows', async () => {
        const before = await page.evaluate(() => ({
            described: document.getElementById('b30-ie').getAttribute('aria-describedby'),
            shown: document.getElementById('b30-ie-help').checkVisibility(),
        }));
        await page.evaluate(() => document.getElementById('b30-ie').closest('[data-ds-inline-edit]').setAttribute('data-ds-error', 'Could not save.'));
        await settle(50);
        const hidden = !(await page.evaluate(() => document.getElementById('b30-ie-help').checkVisibility()));
        await page.evaluate(() => document.getElementById('b30-ie').closest('[data-ds-inline-edit]').removeAttribute('data-ds-error'));
        return (before.described === 'b30-ie-error b30-ie-help' && before.shown && hidden) || JSON.stringify({ ...before, hidden });
    });

    await check('segmented control: the error is under the track, describes the group, and the track takes the danger border', async () => {
        const s = await page.evaluate(() => {
            const set = document.getElementById('b30-seg');
            const track = set.querySelector('[data-ds-glide]');
            const error = document.getElementById('b30-seg-error');
            return { described: set.getAttribute('aria-describedby'), below: error.getBoundingClientRect().top >= track.getBoundingClientRect().bottom, border: getComputedStyle(track).borderTopColor, danger: getComputedStyle(error).color };
        });
        return (s.described === 'b30-seg-error' && s.below && s.border === s.danger) || JSON.stringify(s);
    });

    const boxes = () => page.evaluate(() => {
        const all = document.querySelector('#b30-cg [data-ds-check-all]');
        return { shown: all.checkVisibility(), all: all.checked, mixed: all.indeterminate, on: [...document.querySelectorAll('#b30-cg [data-ds-check-item]')].map((b) => b.checked) };
    });

    await check('checkbox group: the all box is shown with the script, mixed from the boxes as drawn, and sets every enabled box', async () => {
        const start = await boxes();
        await page.click('#b30-cg [data-ds-check-all]');
        const on = await boxes();
        await page.click('#b30-cg [data-ds-check-all]');
        const off = await boxes();
        return (start.shown && start.mixed && !start.all && JSON.stringify(on.on) === '[true,true,false]' && on.all && !on.mixed
            && JSON.stringify(off.on) === '[false,false,false]' && !off.all && !off.mixed) || JSON.stringify({ start, on, off });
    });

    await check('checkbox group: a box\'s change makes the all box checked or mixed; a reset works it out again', async () => {
        await page.click('#b30-cg input[value="read"]');
        await page.click('#b30-cg input[value="write"]');
        const both = await boxes();
        await page.click('#b30-cg input[value="write"]');
        const one = await boxes();
        await page.click('#b30-cg-reset');
        await settle(50);
        const reset = await boxes();
        const posted = await page.evaluate(() => new FormData(document.getElementById('b30-cg-form')).getAll('scopes[]'));
        return (both.all && !both.mixed && one.mixed && reset.mixed && JSON.stringify(reset.on) === '[true,false,false]' && JSON.stringify(posted) === '["read"]')
            || JSON.stringify({ both, one, reset, posted });
    });

    await check('checkbox: x-ds-indeterminate sets the mixed state, and a re-render that drops or adds the attribute clears or sets it', async () => {
        const start = await page.evaluate(() => document.getElementById('b30-ind').indeterminate);
        await page.evaluate(() => document.getElementById('b30-ind').removeAttribute('x-ds-indeterminate'));
        await settle(50);
        const dropped = await page.evaluate(() => document.getElementById('b30-ind').indeterminate);
        await page.evaluate(() => document.getElementById('b30-ind').setAttribute('x-ds-indeterminate', ''));
        await settle(50);
        const added = await page.evaluate(() => document.getElementById('b30-ind').indeterminate);
        return (start === true && dropped === false && added === true) || JSON.stringify({ start, dropped, added });
    });

    await check('hold button: enabled by its script, so a hold still confirms', async () =>
        (await page.evaluate(() => !document.getElementById('b30-hold').disabled && !document.getElementById('b30-hold').hasAttribute('data-ds-hold-pending'))) || 'still disabled');
}


// ---------------------------------------------------------------- focus indicators

/*
  Tab from the top of a page holding one of each focusable component, in both
  themes and at a desktop and a phone width, and require every stop to DRAW
  something: an outline or a ring that was not there before focus, on the
  element, a pseudo-element or one of its near ancestors (a field's ring is on
  its shell, a chip's on its label). The browser's own `auto` ring fails: it is
  not the system's ring, and it is the sign of an element nobody styled. So
  does anything drawn on a transparent element, the file input being one.

  The comparison is focused against unfocused, element by element, so a
  permanent shadow on a card never counts as a ring. Reduced motion, so a ring
  colour with a transition is measured at its end and not on its way there.
*/
const fpage = await context.newPage();
await fpage.emulateMedia({ reducedMotion: 'reduce' });
fpage.on('pageerror', (e) => jsErrors.push('focus page, uncaught: ' + e.message));
await fpage.goto('file://' + join(TMP, 'focus-page.html'), { waitUntil: 'networkidle' });
await fpage.waitForTimeout(300);

await fpage.evaluate(() => {
    const shown = (node) => {
        for (let n = node; n && n.nodeType === 1; n = n.parentElement) {
            const s = getComputedStyle(n);
            if (parseFloat(s.opacity) === 0 || s.visibility === 'hidden') return false;
        }
        return true;
    };
    // Everything that could be a focus indicator, on the element and three
    // ancestors, as strings to diff.
    window.dsFocusMarks = (el) => {
        const out = [];
        let n = el;
        for (let depth = 0; n && n.nodeType === 1 && depth < 4; depth++, n = n.parentElement) {
            if (!shown(n)) continue;
            for (const pseudo of [null, '::before', '::after']) {
                const cs = getComputedStyle(n, pseudo);
                if (pseudo && cs.content === 'none') continue;
                const at = `${depth}${pseudo ?? ''}`;
                if (cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) > 0) {
                    out.push(`${at} outline ${cs.outlineStyle} ${parseFloat(cs.outlineWidth)} ${cs.outlineColor}`);
                }
                if (cs.boxShadow !== 'none') out.push(`${at} shadow ${cs.boxShadow}`);
            }
        }
        // An svg mark that draws its own ring (a treemap tile: an outline
        // there is placed by the stroke box and clipped by the plot), as
        // strokes marked data-ds-ring inside it.
        for (const ring of el.querySelectorAll(':scope [data-ds-ring]')) {
            const cs = getComputedStyle(ring);
            if (cs.stroke !== 'none') out.push(`ring stroke ${parseFloat(cs.strokeWidth)} ${cs.stroke}`);
        }
        return out;
    };
    window.dsDescribe = (el) => {
        const what = el.getAttribute('aria-label') || el.textContent.replace(/\s+/g, ' ').trim().slice(0, 24) || el.name || '';
        return `${el.closest('[data-focus]')?.dataset.focus ?? '?'}: ${el.tagName.toLowerCase()}${el.getAttribute('role') ? `[role=${el.getAttribute('role')}]` : ''} "${what}"`;
    };
});

const clearColour = (c) => /rgba\([^)]*,\s*0\)/.test(c) || /\/\s*0\)/.test(c) || c.includes('transparent');
/** true for a drawn ring, 'auto' for the browser's own, false for nothing. */
const isRing = (mark) => {
    const parts = mark.split(' ');
    if (parts[1] === 'stroke') return parseFloat(parts[2]) >= 1 && !clearColour(parts.slice(3).join(' '));
    if (parts[1] === 'outline') {
        if (parts[2] === 'auto') return 'auto';
        return parseFloat(parts[3]) >= 1 && !clearColour(parts.slice(4).join(' '));
    }
    return mark.replace(/^\S+ shadow /, '').split(/,(?![^(]*\))/).some((shadow) => {
        const spread = shadow.match(/(-?[\d.]+)px (-?[\d.]+)px (-?[\d.]+)px (-?[\d.]+)px/);
        return spread && parseFloat(spread[4]) >= 1 && !clearColour(shadow);
    });
};
const verdict = (on, off) => {
    const added = on.filter((m) => !off.includes(m)).map(isRing);
    return added.includes(true) ? 'ring' : added.includes('auto') ? "only the browser's own ring" : 'nothing';
};

const tabWalk = async () => {
    await fpage.evaluate(() => {
        document.activeElement?.blur();
        document.querySelectorAll('[data-stop]').forEach((el) => delete el.dataset.stop);
    });
    await fpage.mouse.click(1, 1);
    const stops = [];
    for (let i = 0; i < 300; i++) {
        await fpage.keyboard.press('Tab');
        const stop = await fpage.evaluate((n) => {
            const el = document.activeElement;
            if (!el || el === document.body || el.id === 'f-end') return null;
            el.dataset.stop = n;
            return { n, section: el.closest('[data-focus]')?.dataset.focus, what: window.dsDescribe(el), on: window.dsFocusMarks(el), range: el.matches('input[type="range"]') };
        }, i);
        if (!stop) break;
        // A range input's ring is drawn on its thumb, a pseudo-element
        // getComputedStyle cannot reach (it answers with the input's own
        // style). So the input is photographed focused, and again unfocused.
        if (stop.range) stop.picture = await fpage.locator(`[data-stop="${i}"]`).screenshot();
        stops.push(stop);
    }
    await fpage.evaluate(() => document.activeElement?.blur());
    for (const stop of stops) {
        if (stop.range) {
            const off = await fpage.locator(`[data-stop="${stop.n}"]`).screenshot();
            stop.verdict = Buffer.compare(stop.picture, off) !== 0 ? 'ring' : 'nothing';
            delete stop.picture;
            continue;
        }
        const off = await fpage.evaluate((n) => window.dsFocusMarks(document.querySelector(`[data-stop="${n}"]`)), stop.n);
        stop.verdict = verdict(stop.on, off);
    }
    return stops;
};

/*
  Inside an overlay, opened from its trigger with the keyboard. Each element
  is measured focused, then again once `move` has taken focus off it. A dialog
  panel is skipped: it takes focus on open so a screen reader starts at the
  top of it, and is not a Tab stop.
*/
const overlayWalk = async (opener, open, move, count) => {
    await fpage.keyboard.press('Escape');
    await fpage.focus(opener);
    await fpage.keyboard.press('Shift+Tab');
    await fpage.keyboard.press('Tab');
    await fpage.keyboard.press(open);
    await fpage.waitForTimeout(100);
    const bad = [];
    for (let i = 0; i < count; i++) {
        const now = await fpage.evaluate((n) => {
            const el = document.activeElement;
            el.dataset.inside = n;
            return { dialog: el.getAttribute('role') === 'dialog' && el.tabIndex < 0, what: window.dsDescribe(el), on: window.dsFocusMarks(el) };
        }, `${opener}-${i}`);
        await fpage.keyboard.press(move);
        await fpage.waitForTimeout(40);
        if (now.dialog) continue;
        const off = await fpage.evaluate((n) => {
            const el = document.querySelector(`[data-inside="${n}"]`);
            return document.activeElement === el ? null : window.dsFocusMarks(el);
        }, `${opener}-${i}`);
        if (off === null) bad.push(`${now.what}: ${move} did not move focus off it`);
        else if (verdict(now.on, off) !== 'ring') bad.push(`${now.what}: ${verdict(now.on, off)}`);
    }
    await fpage.keyboard.press('Escape');
    await fpage.waitForTimeout(100);
    return bad;
};

const overlays = [
    ['dropdown items', '#f-dd', 'Enter', 'ArrowDown', 2],
    ['select options', '#f-select', 'ArrowDown', 'ArrowDown', 2],
    ['combobox options', '#f-combobox', 'ArrowDown', 'ArrowDown', 2],
    ['time picker options', '#f-time', 'ArrowDown', 'ArrowDown', 2],
    ['inline edit, its field', '[data-focus=inline-edit] [data-ds-inline-read]', 'Enter', 'Tab', 1],
    ['date picker: the months\' buttons, a day, Clear, Done', '#f-date', 'Enter', 'Tab', 5],
    ['date picker with presets and confirm: a preset, the months\' buttons, a day, Clear, Cancel, Apply', '#f-date2', 'Enter', 'Tab', 7],
    ['popover content', '#f-pop', 'Enter', 'Tab', 1],
    ['confirm button, asking', '[data-focus=confirm-button] [data-ds-confirm-trigger]', 'Enter', 'Tab', 2],
    ['confirm popover content', '#f-cp', 'Enter', 'Tab', 2],
    ['context menu items', '#f-cm-row', 'Shift+F10', 'ArrowDown', 2],
    ['user menu items, the theme row and sign-out', '#f-um [data-ds-user-menu-trigger]', 'Enter', 'ArrowDown', 5],
    ['team switcher options', '#f-ts [data-ds-team-trigger]', 'Enter', 'ArrowDown', 3],
    ['team switcher, its search field', '#f-ts-search [data-ds-team-trigger]', 'Enter', 'ArrowDown', 1],
    ['phone input countries', '[data-ds-phone]:has(#f-phone) [data-ds-phone-trigger]', 'Enter', 'ArrowDown', 2],
    ['colour picker panel: the area, hue, the tabs, the field, a preset', '[data-ds-colour]:has(#f-colour) [data-ds-colour-trigger]', 'Enter', 'Tab', 5],
    ['modal, round the trap', '#f-modal-open', 'Enter', 'Tab', 4],
    ['drawer, round the trap', '#f-drawer-open', 'Enter', 'Tab', 3],
    // Tab cannot leave the field, the only stop; Escape closes it, so the
    // ring is compared with the field gone.
    ['command palette, its field', '#f-cmd-open', 'Enter', 'Escape', 1],
    // lg:hidden: walked at phone width only.
    ['sheet with snap points: the handle, the close button, a row, round the trap', '#f-sheet-open', 'Enter', 'Tab', 4, 'phone'],
    // Previous and next are max-sm:hidden: walked at desktop width only.
    ['lightbox: Zoom, Close, Next, the strip', '#f-pg li:first-child a', 'Enter', 'Tab', 5, 'desktop'],
];

const sections = await fpage.evaluate(() => [...document.querySelectorAll('[data-focus]')].map((el) => el.dataset.focus));

for (const [width, label] of [[1200, 'desktop'], [375, 'phone']]) {
    await fpage.setViewportSize({ width, height: 900 });
    for (const theme of ['light', 'dark']) {
        group(`focus indicators (${theme}, ${label} width)`);
        await fpage.evaluate((t) => document.documentElement.classList.toggle('dark', t === 'dark'), theme);
        const stops = await tabWalk();

        await check(`every Tab stop draws a ring (${stops.length} stops)`, async () => {
            const bad = stops.filter((s) => s.verdict !== 'ring').map((s) => `${s.what}: ${s.verdict}`);
            return !bad.length || bad.join('; ');
        });

        if (label === 'desktop') {
            await check(`Tab reached every one of the ${sections.length} components on the page`, async () => {
                const reached = new Set(stops.map((s) => s.section));
                const missed = sections.filter((name) => !reached.has(name));
                return !missed.length || `never reached: ${missed.join(', ')}`;
            });
        }

        for (const [name, opener, open, move, count, only] of overlays) {
            if (only && only !== label) continue;
            const walk = [opener, open, move, count];
            await check(`${name}: each focused one draws a ring`, async () => {
                const bad = await overlayWalk(...walk);
                return !bad.length || bad.join('; ');
            });
        }
    }
}

await fpage.evaluate(() => document.documentElement.classList.remove('dark'));
await fpage.close();

// ---------------------------------------------------------------- the other two host setups

/*
 * Every page above loads Alpine the CDN way. These load it the other two ways a
 * host can, each on a page of its own, served from a fake localhost origin —
 * module imports are refused from file://, and localhost is a secure context,
 * so the async clipboard API exists there.
 *
 *   (b) Alpine bundled by the host: Alpine.plugin() on dist/blade-ui.js. The
 *       include is on the page as well, so loading the script twice is
 *       exercised in its worst form — two different builds, one Alpine.
 *   (c) Livewire's own script, which bundles Alpine and starts it on
 *       DOMContentLoaded. The include is in the head TWICE.
 *
 * And the failure a host without the script gets, which must name the fix.
 */
const ORIGIN = 'http://localhost:7357';
const SERVED = {
    '/alpine.js': join(ROOT, 'node_modules/alpinejs/dist/cdn.min.js'),
    '/alpine.esm.js': join(ROOT, 'node_modules/alpinejs/dist/module.esm.js'),
    '/blade-ui.js': join(ROOT, 'dist/blade-ui.js'),
    '/livewire.js': join(ROOT, 'vendor/livewire/livewire/dist/livewire.js'),
};

const serveHostPage = async (route) => {
    const path = new URL(route.request().url()).pathname;
    const file = SERVED[path] ?? join(TMP, path);
    try {
        await route.fulfill({
            body: await readFile(file),
            contentType: path.endsWith('.html') ? 'text/html' : 'text/javascript',
            // Alpine's CDN build evaluates expressions with Function(), so a
            // policy that runs it needs 'unsafe-eval'; every script element
            // still has to carry the nonce.
            headers: path.startsWith('/csp') ? { 'Content-Security-Policy': "script-src 'nonce-t3st' 'unsafe-eval'" } : {},
        });
    } catch {
        await route.fulfill({ status: 404, body: '' });
    }
};
await context.route(`${ORIGIN}/**`, serveHostPage);

const segMarkup = [
    specimens.match(/<div class="mt-6 w-96" id="seg-rtl"[\s\S]*?<\/fieldset>\s*<\/div>/)?.[0],
    specimens.match(/<div class="mt-6" id="seg-links"[\s\S]*?<\/nav>\s*<\/div>/)?.[0],
].join('');
const chartsMarkup = [
    specimens.match(/<div class="mt-6 w-\[640px\]" id="charts"[\s\S]*?<!-- \/charts -->/)?.[0],
    specimens.match(/<div class="mt-6 w-\[640px\]" id="ch-links"[\s\S]*?<!-- \/ch-links -->/)?.[0],
].join('');
// The lists, the code block and the expandable text, cut out for a host with
// no Alpine at all: each must read and work as plain HTML.
const listsMarkup = [
    specimens.match(/<div class="mt-6 w-\[640px\]" id="lists"[\s\S]*?<!-- \/lists -->/)?.[0],
    specimens.match(/<div class="mt-6 w-\[480px\]" id="code"[\s\S]*?<\/figure>\s*<\/div>/)?.[0],
    specimens.match(/<div class="mt-6 w-64" id="et-box"[\s\S]*?Short enough\.[\s\S]*?<\/button>\s*<\/div>\s*<\/div>/)?.[0],
].join('');
const inputsCMarkup = specimens.match(/<div class="mt-6 w-\[640px\]" id="inputs-c"[\s\S]*?<!-- \/inputs-c -->/)?.[0];
const b12Markup = specimens.match(/<div class="mt-6 w-\[640px\]" id="b12"[\s\S]*?<!-- \/b12 -->/)?.[0];
const b15Markup = specimens.match(/<div class="mt-6 w-\[640px\]" id="b15"[\s\S]*?<!-- \/b15 -->/)?.[0];
const b16Markup = specimens.match(/<div class="mt-6 w-\[640px\]" id="b16"[\s\S]*?<!-- \/b16 -->/)?.[0];
const b17Markup = specimens.match(/<div class="mt-6 w-\[640px\]" id="b17"[\s\S]*?<!-- \/b17 -->/)?.[0];
const b19Markup = specimens.match(/<div id="b19"[\s\S]*?<!-- \/b19 -->/)?.[0];
const b19sMarkup = specimens.match(/<div class="mt-6 max-w-\[480px\]" id="b19s"[\s\S]*?<!-- \/b19s -->/)?.[0];
const b22Markup = specimens.match(/<div id="b22"[\s\S]*?<!-- \/b22 -->/)?.[0];
const b23Markup = specimens.match(/<div id="b23"[\s\S]*?<!-- \/b23 -->/)?.[0];
const b24Markup = specimens.match(/<div id="b24"[\s\S]*?<!-- \/b24 -->/)?.[0];
const b25Markup = specimens.match(/<div id="b25"[\s\S]*?<!-- \/b25 -->/)?.[0];
const b30HoldMarkup = specimens.match(/<div id="b30-holdwrap"[\s\S]*?<!-- \/b30-hold -->/)?.[0];
const b30pMarkup = specimens.match(/<div id="b30p"[\s\S]*?<!-- \/b30p -->/)?.[0];
const b30bMarkup = specimens.match(/<div id="b30b"[\s\S]*?<!-- \/b30b -->/)?.[0];
const clipMarkup = specimens.match(/<div class="mt-6" id="clip"[\s\S]*?<\/span>\s*<\/div>/)?.[0];

const hostPages = {
    'setup-b.html': `<!doctype html><html><head><meta charset="utf-8">
${include}
<script type="module">
    import Alpine from './alpine.esm.js';
    import bladeUi from './blade-ui.js';

    window.dsRegistered = [];
    const data = Alpine.data;
    Alpine.data = (name, callback) => (window.dsRegistered.push(name), data(name, callback));

    Alpine.plugin(bladeUi);
    Alpine.plugin(bladeUi);
    window.Alpine = Alpine;
    Alpine.start();
</script>
</head><body>${clipMarkup}</body></html>`,

    'setup-c.html': `<!doctype html><html><head><meta charset="utf-8">
${include}
${orderProbe}
${include}
</head><body>${clipMarkup}
<script src="livewire.js"></script>
</body></html>`,

    'csp.html': `<!doctype html><html><head><meta charset="utf-8">
${includeWithNonce}
<script nonce="t3st" defer src="alpine.js"></script>
</head><body>${clipMarkup}</body></html>`,

    // The other half: the same policy and the include WITHOUT the nonce. If
    // this one still ran, the policy above was never enforced and the nonce
    // check proves nothing.
    'csp-without-nonce.html': `<!doctype html><html><head><meta charset="utf-8">
${include}
<script nonce="t3st" defer src="alpine.js"></script>
</head><body>${clipMarkup}</body></html>`,

    // Every component specimen under the same nonce-only policy (batch 30D):
    // a violation anywhere, an inline handler or a script without the nonce,
    // is reported to the listener the first script installs.
    'csp-all.html': `<!doctype html><html><head><meta charset="utf-8">
<script nonce="t3st">window.dsViolations = []; document.addEventListener('securitypolicyviolation', (e) => window.dsViolations.push(e.violatedDirective + ' ' + (e.blockedURI || '') + ' ' + (e.sample || '').slice(0, 60)));</script>
<style>${css}</style>
${includeWithNonce}
<script nonce="t3st" defer src="alpine.js"></script>
</head><body>${allSpecimens}</body></html>`,

    'missing.html': `<!doctype html><html><head><meta charset="utf-8">
<script defer src="alpine.js"></script>
</head><body>${clipMarkup}</body></html>`,

    // The segmented control, with Alpine and no include: it must look chosen
    // and post, from PHP and CSS alone, and say nothing in the console.
    'glide-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body><form id="form">${segMarkup}</form></body></html>`,

    // The overlays that take x-ds-anchor as an enhancement, with Alpine and
    // no include: they open where their absolute classes put them.
    // The date picker and the calendar with Alpine and no include, and with neither.
    'date-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${dateFallbackMarkup}</body></html>`,
    'date-static.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${dateFallbackMarkup}</body></html>`,

    'anchor-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${fallbackMarkup}</body></html>`,

    // The charts with Alpine and no include, and with neither: each is the
    // static image PHP drew, and says nothing in the console.
    'charts-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${chartsMarkup}</body></html>`,

    'lists-static.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${listsMarkup}</body></html>`,

    // Batch 11 with no Alpine at all: native fields that work and post.
    'inputs-c-static.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${inputsCMarkup}</body></html>`,

    // A browser without scroll-driven animations, as far as the script can
    // tell: x-ds-scroll-shadows draws the edges instead.
    'scroll-fallback.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script>{ const real = CSS.supports.bind(CSS); CSS.supports = (...a) => (String(a[0]).includes('animation-timeline') ? false : real(...a)); }</script>
${include}
<script defer src="alpine.js"></script>
</head><body>${inputsCMarkup}</body></html>`,

    // Batch 12 with no Alpine at all: a list that posts, panes at their sizes.
    'b12-static.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${b12Markup}</body></html>`,

    // Batch 15 with no Alpine at all: a select that posts, links, server faces.
    'b15-static.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${b15Markup}</body></html>`,

    // Batch 16 with no Alpine at all: plain fields that post.
    'b16-static.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${b16Markup}</body></html>`,

    // Batch 17 with no Alpine at all: native fields that post.
    // The include, and no Alpine: the colour picker's two fields copy into
    // each other through the core's document listener (press.js), which needs
    // no Alpine. Until batch 30D that was an inline oninput.
    'b17-static.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
</head><body>${b17Markup}</body></html>`,

    // Batch 19's touch components, at a phone's size (see the touch groups).
    'b19.html': `<!doctype html><html><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>${css}</style>
${include}
<script defer src="alpine.js"></script>
</head><body class="bg-surface">${b19Markup}</body></html>`,

    // Alpine and no include: the sheet with snap points opens all the same.
    'b19-sheet-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${b19MissingMarkup}</body></html>`,

    // Batch 19 with no Alpine at all: actions inline, a Refresh link, a form.
    'b19-static.html': `<!doctype html><html><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>${css}</style>
</head><body>${b19sMarkup}${b19Markup}</body></html>`,

    'b21-morph.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
</head><body>${b21MorphBefore}
<script>window.b21MorphNext = ${JSON.stringify(b21MorphAfter)};</script>
<script src="livewire.js"></script>
</body></html>`,

    'b21-nojs.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${b21NoJsMarkup}</body></html>`,

    // Batch 23 with no script at all, then with Alpine and no include.
    'b23-nojs.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${b23Markup}</body></html>`,

    'b23-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${b23Markup}</body></html>`,

    // Batch 24 with no script at all, then with Alpine and no include.
    'b24-nojs.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${b24Markup}</body></html>`,

    'b24-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${b24Markup}</body></html>`,

    // Batch 30B's hold button with Alpine and no include.
    'b30b-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${b30HoldMarkup}</body></html>`,

    // Batch 30B with JavaScript off, in its own context.
    'b30b-nojs.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${b30bMarkup}${b30pMarkup}</body></html>`,

    // Batch 30B section 5 with the script.
    'b30p.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
<script defer src="alpine.js"></script>
</head><body>${b30pMarkup}</body></html>`,

    // Batch 25 with JavaScript off (its own context), then with Alpine and no include.
    'b25-nojs.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${b25Markup}</body></html>`,

    'b25-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${b25Markup}</body></html>`,

    'b23-morph.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
</head><body>${b23MorphBefore}
<script>window.b23MorphNext = ${JSON.stringify(b23MorphAfter)};</script>
<script src="livewire.js"></script>
</body></html>`,

    // Batch 22 with no script at all, then with Alpine and no include.
    'b22-nojs.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${b22Markup}</body></html>`,

    'b22-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${b22Markup}</body></html>`,

    // Alpine, and no include: the tree table must show every row (batch 30D).
    'tg-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${b21NoJsMarkup}</body></html>`,

    'b21-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${b21MissingMarkup}</body></html>`,

    'b17-morph.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
</head><body>${b17MorphBefore}
<script>window.b17MorphNext = ${JSON.stringify(b17MorphAfter)};</script>
<script src="livewire.js"></script>
</body></html>`,

    'b16-morph.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
</head><body>${b16MorphBefore}
<script>window.b16MorphNext = ${JSON.stringify(b16MorphAfter)};</script>
<script src="livewire.js"></script>
</body></html>`,

    'b15-morph.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
</head><body>${b15MorphBefore}
<script>window.b15MorphNext = ${JSON.stringify(b15MorphAfter)};</script>
<script src="livewire.js"></script>
</body></html>`,

    'b12-morph.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
</head><body>${b12MorphBefore}
<script>window.b12MorphNext = ${JSON.stringify(b12MorphAfter)};</script>
<script src="livewire.js"></script>
</body></html>`,

    'c-morph.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
</head><body>${cMorphBefore}
<script>window.cMorphNext = ${JSON.stringify(cMorphAfter)};</script>
<script src="livewire.js"></script>
</body></html>`,

    'charts-static.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${chartsMarkup}</body></html>`,

    // The pre-paint script FIRST, then a probe that records <html>'s classes
    // before any stylesheet or body exists, then the stylesheet. No Alpine,
    // no package script: the snippet must stand alone.
    'theme-pre.html': `<!doctype html><html><head><meta charset="utf-8">
${themeScript}
<script>window.atParse = { classes: document.documentElement.className, scheme: document.documentElement.style.colorScheme };</script>
<style>${css}</style>
</head><body class="bg-surface text-fg">before Alpine, before the body</body></html>`,

    'theme.html': `<!doctype html><html><head><meta charset="utf-8">
${themeScript}
<style>${css}</style>
${include}
<script defer src="alpine.js"></script>
</head><body class="bg-surface">${themeMarkup}</body></html>`,

    // The guards with Alpine and no include, and with neither.
    'guards-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
<script defer src="alpine.js"></script>
</head><body>${guardsMarkup}</body></html>`,

    'guards-static.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${guardsMarkup}</body></html>`,

    // The remembered bar, then a probe that records whether it was hidden
    // at the moment the parser passed it: before Alpine, before the body
    // was done. Alpine and the include come after, as a host has them.
    'announce-pre.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
<script defer src="alpine.js"></script>
</head><body>${announceMarkup}
<script>window.atParse = { hidden: document.getElementById('pre-ab').hidden, height: document.getElementById('pre-ab').getBoundingClientRect().height };</script>
<p id="pre-after">below the bar</p></body></html>`,

    // Under the nonce policy: the check carries the nonce and runs.
    'csp-announce.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${includeWithNonce}
<script nonce="t3st" defer src="alpine.js"></script>
</head><body>${announceNonceMarkup}
<script nonce="t3st">window.atParse = { hidden: document.getElementById('pre-ab').hidden };</script></body></html>`,

    // And without it: the policy blocks the check, and dsDismiss puts the
    // bar away once Alpine starts instead.
    'csp-announce-without.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${includeWithNonce}
<script nonce="t3st" defer src="alpine.js"></script>
</head><body>${announceMarkup}
<script nonce="t3st">window.atParse = { hidden: document.getElementById('pre-ab').hidden };</script></body></html>`,

    // A counter below the fold, for animateIn.
    'roll-in.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
<script defer src="alpine.js"></script>
</head><body>${rollInMarkup}</body></html>`,

    // A server counter under Livewire's Alpine, which carries Alpine.morph,
    // with the include, and without it: the roll is an enhancement, so the
    // morphed number must arrive either way.
    'roll-morph.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
</head><body>${rollBefore}
<script>window.rollNext = ${JSON.stringify(rollAfter)};</script>
<script src="livewire.js"></script>
</body></html>`,

    'roll-morph-missing.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
</head><body>${rollBefore}
<script>window.rollNext = ${JSON.stringify(rollAfter)};</script>
<script src="livewire.js"></script>
</body></html>`,

    // The split script's later paths. An include written above the page's
    // components in one template (no part asked for in time), so the core
    // fetches the part; a morph that brings a part the page never had; and
    // the same under a nonce policy.
    'split-lazy.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
<script defer src="alpine.js"></script>
</head><body>${splitFields}</body></html>`,

    'split-morph.html': `<!doctype html><html><head><meta charset="utf-8">
<style>${css}</style>
${include}
</head><body><div id="sp-morph"><p>Nothing yet</p></div>
<script>window.spNext = ${JSON.stringify('<div id="sp-morph">' + splitFields + '</div>')};</script>
<script src="livewire.js"></script>
</body></html>`,

    'csp-split.html': `<!doctype html><html><head><meta charset="utf-8">
${includeWithNonce}
<script nonce="t3st" defer src="alpine.js"></script>
</head><body>${splitFields}</body></html>`,

    // Served under the policy the CSP pages use: only a script with the
    // nonce runs.
    'csp-theme.html': `<!doctype html><html><head><meta charset="utf-8">
${themeScriptNonce}
</head><body></body></html>`,
};

for (const [name, html] of Object.entries(hostPages)) await writeFile(join(TMP, name), html);

/*
  A real Livewire page, rendered and served by Laravel through
  scripts/request.php: Livewire injects its own script at the end of the body
  and serves it from its own route, so this is host setup (c) exactly as a host
  runs it, and the component is a real one, bound with wire:model.
*/
await writeFile(join(TMP, 'livewire.blade.php'), `<!doctype html><html><head><meta charset="utf-8">
<x-ds::scripts />
${orderProbe}
</head><body><livewire:binding-host /></body></html>`);

/** Open a host page with its own error log, so its errors are judged on their own. */
async function openHost(name, origin = ORIGIN) {
    const tab = await context.newPage();
    const errors = [];
    const uncaught = [];
    tab.on('pageerror', (e) => (errors.push(e.message), uncaught.push(e.message)));
    tab.on('console', (m) => ['error', 'warning'].includes(m.type()) && errors.push(m.text()));
    await tab.goto(`${origin}/${name}`, { waitUntil: 'networkidle' });
    await tab.waitForTimeout(300);
    return { tab, errors, uncaught };
}

// A page with Alpine and no include says so ONCE (batch 30D): one uncaught
// error naming every missing behaviour and the include, and no echo of the
// state the components' inner bindings never got.
const NOT_REGISTERED = /not registered: add <x-ds::scripts \/>/;
const saysMissingOnce = (errors, names) => {
    const said = errors.filter((e) => NOT_REGISTERED.test(e));
    const other = errors.filter((e) => !NOT_REGISTERED.test(e) && e.trim() !== 'JSHandle@node');
    const unnamed = names.filter((n) => !said[0]?.includes(n));
    return (said.length === 1 && !unnamed.length && !other.length)
        || `said ${said.length} times; not named: ${unnamed.join(', ') || 'none'}; other: ${[...new Set(other.map((e) => e.split('\n')[0]))].join(' | ') || 'none'}`;
};

const copiesOn = async (tab) => {
    await tab.click('#clip-copy');
    await tab.waitForTimeout(100);
    const text = await tab.evaluate(() => navigator.clipboard.readText());
    const state = await tab.locator('#clip-state').innerText();
    return (text === 'sk_live_42' && state === 'copied') || `clipboard ${JSON.stringify(text)}, state ${state}`;
};

group('host setup (b): Alpine bundled by the host, Alpine.plugin(bladeUi)');
{
    const { tab, errors } = await openHost('setup-b.html');

    await check('the plugin works', () => copiesOn(tab));
    await check('plugin twice plus the include: each name registered exactly once', async () => {
        const names = await tab.evaluate(() => window.dsRegistered);
        const expected = ['dsClipboard', 'dsOtp', 'dsTagInput', 'dsNumberField', 'dsPassword', 'dsPasswordStrength', 'dsToolbar', 'dsToggleGroup', 'dsPopover', 'dsHoverCard', 'dsContextMenu', 'dsTheme', 'dsDismiss', 'dsConfirm', 'dsHold', 'dsConfirmDialog', 'dsRoll', 'dsClamp', 'dsClear', 'dsTree', 'dsSlider', 'dsTimePicker', 'dsInlineEdit', 'dsCommandPalette', 'dsSortable', 'dsSplit', 'dsSwap', 'dsTeamSwitcher', 'dsMoneyInput', 'dsPhoneInput', 'dsSearch', 'dsShortcutInput', 'dsColour', 'dsMention', 'dsCalendar', 'dsAvatarUpload', 'dsSwipe', 'dsPullRefresh', 'dsTreegrid', 'dsLightbox', 'dsAudio', 'dsDictation', 'dsFeedback', 'dsEmit', 'dsSaveBar', 'dsRowSelect', 'dsSelectionBar', 'dsSidebar'];
        return JSON.stringify(names) === JSON.stringify(expected) || `registered ${JSON.stringify(names)}`;
    });
    await check('no errors or warnings on the page', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('host setup (c): Livewire\'s bundled Alpine, include loaded twice');
{
    const { tab, errors } = await openHost('setup-c.html');

    await check('Livewire started the Alpine it bundles', async () =>
        (await tab.evaluate(() => Boolean(window.Livewire && window.Alpine?.version))) || 'no Livewire or no Alpine on the page');
    await check('the include, from the head, had registered when Livewire started Alpine', async () =>
        (await tab.evaluate(() => window.dsRegisteredAtInit)) === true || 'registered late, or never');
    await check('the behaviour registered on it and works', () => copiesOn(tab));
    await check('no errors or warnings on the page', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('wire:model on select, otp-input, tag-input, chip-group, radio-cards, segmented-control, toggle-group, slider, time-picker, inline-edit, team-switcher, money-input, phone-input, shortcut-input, an expanding search, mention-input, color-picker and a histogram slider\'s number fields, in a real Livewire component');
{
    const { tab, errors } = await openHost('_ds/livewire', LARAVEL);
    const wire = (name) => tab.evaluate((n) => JSON.parse(JSON.stringify(window.Livewire.first()[n])), name);
    const lwBoxes = () => tab.evaluate(() =>
        [...document.querySelectorAll('[id^="lw-otp-"][data-ds-otp-box]')].map((b) => b.value).join(''));
    const lwTags = () => tab.evaluate(() =>
        [...document.querySelectorAll('#lw-tags ~ * [data-ds-tag-value], [data-ds-tag-value]')]
            .filter((i) => !i.closest('template')).map((i) => i.value));

    await check('Livewire injected its own script, and the include had registered when it started Alpine', async () => {
        if (!(await tab.evaluate(() => Boolean(window.Livewire?.first())))) return 'no Livewire component on the page';
        return (await tab.evaluate(() => window.dsRegisteredAtInit)) === true || 'registered late, or never';
    });

    // The harness answers GETs only, so no check here makes a Livewire round
    // trip: like every control on this page, the select is bound without .live.
    await check('select: the option the reader picks reaches $wire.region, and posts', async () => {
        await tab.click('#lw-region');
        await tab.click('#lw-region-listbox [data-value="us"]');
        await tab.waitForTimeout(100);
        const s = await tab.evaluate(() => ({
            shown: document.getElementById('lw-region').innerText.trim(),
            posted: document.querySelector('input[name=region]').value,
        }));
        return ((await wire('region')) === 'us' && s.shown === 'United States' && s.posted === 'us') || JSON.stringify({ wire: await wire('region'), ...s });
    });

    await check('select: a region Livewire sets on $wire.region is shown on the trigger', async () => {
        await tab.evaluate(() => { window.Livewire.first().region = 'apac'; });
        await tab.waitForTimeout(600);
        const shown = await tab.locator('#lw-region').innerText();
        const posted = await tab.locator('input[name=region]').inputValue();
        return (shown.trim() === 'Asia Pacific' && posted === 'apac') || JSON.stringify({ shown, posted });
    });

    await check('otp: a digit the reader types reaches $wire.code', async () => {
        await tab.focus('#lw-otp-3');
        await tab.keyboard.type('3');
        await tab.waitForTimeout(100);
        return (await wire('code')) === '123' || `$wire.code is ${JSON.stringify(await wire('code'))}`;
    });

    await check('otp: a code Livewire sets on $wire.code is written into the boxes', async () => {
        await tab.evaluate(() => { window.Livewire.first().code = '987654'; });
        await tab.waitForTimeout(100);
        const posted = await tab.locator('input[name="code"]').inputValue();
        return ((await lwBoxes()) === '987654' && posted === '987654') || `boxes ${JSON.stringify(await lwBoxes())}, posted ${JSON.stringify(posted)}`;
    });

    await check('tags: a tag the reader adds reaches $wire.tags', async () => {
        await tab.focus('#lw-tags');
        await tab.keyboard.type('ada@example.com');
        await tab.keyboard.press('Enter');
        await tab.waitForTimeout(100);
        return JSON.stringify(await wire('tags')) === '["maya@example.com","ada@example.com"]' || `$wire.tags is ${JSON.stringify(await wire('tags'))}`;
    });

    await check('tags: a list Livewire sets on $wire.tags is rendered as chips', async () => {
        await tab.evaluate(() => { window.Livewire.first().tags = ['zed@example.com']; });
        await tab.waitForTimeout(100);
        return JSON.stringify(await lwTags()) === '["zed@example.com"]' || `the chips post ${JSON.stringify(await lwTags())}`;
    });

    await check('chips: a chip the reader presses reaches $wire.filters', async () => {
        await tab.click('#lw-chips input[value="billing"] >> xpath=..');
        await tab.waitForTimeout(100);
        return JSON.stringify(await wire('filters')) === '["bug","billing"]' || `$wire.filters is ${JSON.stringify(await wire('filters'))}`;
    });

    await check('chips: a list Livewire sets on $wire.filters checks those chips', async () => {
        await tab.evaluate(() => { window.Livewire.first().filters = ['billing']; });
        await tab.waitForTimeout(100);
        const on = await tab.evaluate(() => [...document.querySelectorAll('#lw-chips input:checked')].map((i) => i.value));
        return JSON.stringify(on) === '["billing"]' || `checked: ${JSON.stringify(on)}`;
    });

    await check('radio cards: the card the reader presses reaches $wire.plan', async () => {
        await tab.click('#lw-plan input[value="pro"] >> xpath=ancestor::label');
        await tab.waitForTimeout(100);
        return (await wire('plan')) === 'pro' || `$wire.plan is ${JSON.stringify(await wire('plan'))}`;
    });

    await check('radio cards: a plan Livewire sets on $wire.plan checks that card', async () => {
        await tab.evaluate(() => { window.Livewire.first().plan = 'free'; });
        await tab.waitForTimeout(100);
        const on = await tab.evaluate(() => document.querySelector('#lw-plan input:checked')?.value);
        return on === 'free' || `checked: ${JSON.stringify(on)}`;
    });

    await check('segmented control: the segment the reader presses reaches $wire.view', async () => {
        await tab.click('#lw-view input[value="board"] >> xpath=..');
        await tab.waitForTimeout(100);
        return (await wire('view')) === 'board' || `$wire.view is ${JSON.stringify(await wire('view'))}`;
    });

    await check('segmented control: a view Livewire sets on $wire.view checks it, and the highlight follows', async () => {
        await tab.evaluate(() => { window.Livewire.first().view = 'list'; });
        await tab.waitForTimeout(300);
        return tab.evaluate(() => {
            const input = document.querySelector('#lw-view input:checked');
            if (input?.value !== 'list') return `checked: ${input?.value}`;
            const h = document.querySelector('#lw-view [data-ds-glide-highlight]').getBoundingClientRect();
            const l = input.parentElement.getBoundingClientRect();
            return Math.abs(h.left - l.left) < 1 || `the highlight is ${h.left - l.left}px off the chosen segment`;
        });
    });

    await check('toggle group: a toggle the reader presses reaches $wire.marks', async () => {
        await tab.click('#lw-marks [data-ds-value="italic"]');
        await tab.waitForTimeout(100);
        return JSON.stringify(await wire('marks')) === '["bold","italic"]' || `$wire.marks is ${JSON.stringify(await wire('marks'))}`;
    });

    await check('toggle group: a list Livewire sets on $wire.marks presses those toggles', async () => {
        await tab.evaluate(() => { window.Livewire.first().marks = ['italic']; });
        await tab.waitForTimeout(100);
        const on = await tab.evaluate(() =>
            [...document.querySelectorAll('#lw-marks [data-ds-toggle]')].map((t) => t.getAttribute('aria-pressed')).join(' '));
        return on === 'false true' || `aria-pressed: ${on}`;
    });

    await check('slider: an arrow key reaches $wire.volume; a value Livewire sets moves the thumb', async () => {
        await tab.focus('#lw-slider');
        await tab.keyboard.press('ArrowRight');
        await tab.waitForTimeout(100);
        const typed = await wire('volume');
        await tab.evaluate(() => { window.Livewire.first().volume = 70; });
        await tab.waitForTimeout(100);
        const drawn = await tab.evaluate(() => ({ value: document.getElementById('lw-slider').value, text: document.getElementById('lw-slider').getAttribute('aria-valuetext') }));
        return (typed === 41 && drawn.value === '70' && drawn.text === '70') || JSON.stringify({ typed, drawn });
    });

    await check('time picker: a typed time reaches $wire.opens as HH:MM; one Livewire sets is shown', async () => {
        await tab.focus('#lw-time');
        await tab.keyboard.press('ControlOrMeta+A');
        await tab.keyboard.type('1030');
        await tab.keyboard.press('Tab');
        await tab.waitForTimeout(100);
        const typed = await wire('opens');
        await tab.evaluate(() => { window.Livewire.first().opens = '18:15'; });
        await tab.waitForTimeout(100);
        const shown = await tab.locator('#lw-time').inputValue();
        return (typed === '10:30' && shown === '18:15') || JSON.stringify({ typed, shown });
    });

    await check('inline edit: a saved text reaches $wire.title; one Livewire sets is shown', async () => {
        await tab.click('[data-ds-inline-edit]:has(#lw-title) [data-ds-inline-read]');
        await tab.keyboard.type('Q4 roadmap');
        await tab.keyboard.press('Enter');
        await tab.waitForTimeout(100);
        const saved = await wire('title');
        await tab.evaluate(() => { window.Livewire.first().title = 'Renamed'; });
        await tab.waitForTimeout(100);
        const shown = await tab.evaluate(() => document.querySelector('[data-ds-inline-edit]:has(#lw-title) [data-ds-inline-text]').textContent.trim());
        return (saved === 'Q4 roadmap' && shown === 'Renamed') || JSON.stringify({ saved, shown });
    });

    await check('team switcher: the team chosen reaches $wire.team as its id', async () => {
        const before = await wire('team');
        await tab.click('#lw-team [data-ds-team-trigger]');
        await tab.waitForTimeout(250);
        await tab.keyboard.press('ArrowDown');
        await tab.keyboard.press('Enter');
        await tab.waitForTimeout(100);
        const after = await wire('team');
        const face = await tab.locator('#lw-team [data-ds-team-trigger] [data-ds-team-name]').innerText();
        return (before === '2' && after === '3' && face === 'Initech') || JSON.stringify({ before, after, face });
    });

    await check('team switcher: a team Livewire sets on $wire.team is drawn on the trigger and selected in the list', async () => {
        await tab.evaluate(() => { window.Livewire.first().team = '1'; });
        await tab.waitForTimeout(150);
        const s = await tab.evaluate(() => ({
            face: document.querySelector('#lw-team [data-ds-team-trigger] [data-ds-team-name]').textContent.trim(),
            selected: document.querySelector('#lw-team [data-ds-team-option][aria-selected="true"]')?.dataset.value,
        }));
        return (s.face === 'Acme Inc' && s.selected === '1') || JSON.stringify(s);
    });

    await check('money input: a typed amount reaches $wire.price as digits; one Livewire sets is drawn', async () => {
        await tab.click('#lw-price');
        await tab.keyboard.press('Control+A');
        await tab.keyboard.type('1234.5');
        await tab.waitForTimeout(100);
        const typed = await wire('price');
        await tab.evaluate(() => { window.Livewire.first().price = '99'; });
        await tab.waitForTimeout(100);
        const shown = await tab.inputValue('#lw-price');
        return (typed === '1234.50' && shown === '99.00') || JSON.stringify({ typed, shown });
    });
    await check('phone input: E.164 reaches $wire.phone; one Livewire sets chooses its country', async () => {
        await tab.click('#lw-phone');
        await tab.keyboard.press('Control+A');
        await tab.keyboard.type('07700900123');
        await tab.waitForTimeout(100);
        const typed = await wire('phone');
        await tab.evaluate(() => { window.Livewire.first().phone = '+919876543210'; });
        await tab.waitForTimeout(100);
        const iso = await tab.locator('[data-ds-phone]:has(#lw-phone) [data-ds-phone-iso]').innerText();
        return (typed === '+447700900123' && iso === 'IN' && (await tab.inputValue('#lw-phone')) === '98765 43210') || JSON.stringify({ typed, iso });
    });
    await check('shortcut input: a recorded shortcut reaches $wire.keys; one Livewire sets is drawn', async () => {
        await tab.click('[data-ds-shortcut-input]:has(#lw-keys) [data-ds-shortcut-record]');
        await tab.keyboard.press('Control+Shift+l');
        await tab.waitForTimeout(100);
        const recorded = await wire('keys');
        await tab.evaluate(() => { window.Livewire.first().keys = 'alt+n'; });
        await tab.waitForTimeout(100);
        const caps = await tab.evaluate(() => [...document.querySelectorAll('[data-ds-shortcut-input]:has(#lw-keys) [data-ds-kbd-caps] kbd')].map((k) => k.textContent).join(' '));
        return (recorded === 'mod+shift+l' && caps === 'Alt N') || JSON.stringify({ recorded, caps });
    });
    await check('expanding search: typing reaches $wire.q, and Escape clearing it does too', async () => {
        await tab.click('#lw-q');
        await tab.keyboard.type('acme');
        await tab.waitForTimeout(100);
        const typed = await wire('q');
        await tab.keyboard.press('Escape');
        await tab.waitForTimeout(100);
        const cleared = await wire('q');
        return (typed === 'acme' && cleared === '') || JSON.stringify({ typed, cleared });
    });

    await check('mention input: the text with a chosen mention reaches $wire.comment; text Livewire sets is shown', async () => {
        await tab.click('#lw-comment');
        await tab.keyboard.press('End');
        await tab.keyboard.type(' @om');
        await tab.keyboard.press('Enter');
        await tab.waitForTimeout(100);
        const typed = await wire('comment');
        await tab.evaluate(() => { window.Livewire.first().comment = 'Bye'; });
        await tab.waitForTimeout(100);
        const shown = await tab.inputValue('#lw-comment');
        return (typed === 'Hi @Omar Malik ' && shown === 'Bye') || JSON.stringify({ typed, shown });
    });
    await check('colour picker: a typed colour reaches $wire.brand; one Livewire sets is drawn', async () => {
        await tab.click('#lw-brand');
        await tab.keyboard.press('Control+A');
        await tab.keyboard.type('#ff0000');
        await tab.waitForTimeout(100);
        const typed = await wire('brand');
        await tab.evaluate(() => { window.Livewire.first().brand = '#00ff00'; });
        await tab.waitForTimeout(100);
        const shown = await tab.inputValue('#lw-brand');
        return (typed === '#ff0000' && shown === '#00ff00') || JSON.stringify({ typed, shown });
    });
    await check('histogram slider: a number typed in a field reaches $wire.nights through its thumb', async () => {
        await tab.click('#lw-nights-high-number');
        await tab.keyboard.press('Control+A');
        await tab.keyboard.type('300');
        await tab.keyboard.press('Tab');
        await tab.waitForTimeout(100);
        const nights = await wire('nights');
        return JSON.stringify(nights.map(Number)) === '[60,300]' || JSON.stringify(nights);
    });
    await check('no errors or warnings on the page', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('the split script: the core on every page, and only the parts a page uses');
{
    const partRequests = (part, from) => fromLaravel.slice(from).filter((r) => r.path.includes(`/blade-ui.${part}.`) && !r.path.endsWith('.map'));
    const stepsUp = async (tab, id) => {
        await tab.locator(`#${id} ~ span [data-ds-step="up"]`).click();
        const value = await tab.locator(`#${id}`).inputValue();
        return value === '3' || `#${id} is ${value} after +`;
    };

    {
        const from = fromLaravel.length;
        const { tab, errors } = await openHost('_ds/split-hinted', LARAVEL);
        await check('in a layout, the include writes a script for each part the page asked for: after the core, before Alpine', async () => {
            const order = await tab.evaluate(() => [...document.head.querySelectorAll('script[src]')]
                .map((s) => s.dataset.dsPart ?? (s.hasAttribute('data-ds-scripts') ? 'core' : 'other')));
            return JSON.stringify(order) === JSON.stringify(['core', 'number-field', 'other']) || `scripts in the head: ${order.join(', ')}`;
        });
        await check('so the part had registered when Alpine started, and was fetched once, by that script', async () => {
            if ((await tab.evaluate(() => window.spAtInit)) !== true) return 'numberField was not registered at alpine:init';
            return partRequests('number-field', from).length === 1 || `fetched ${partRequests('number-field', from).length} times`;
        });
        await check('the field works', () => stepsUp(tab, 'sp-qty'));
        await check('no errors or warnings on the page', async () => !errors.length || errors.join(' | '));
        await tab.close();
    }

    {
        const from = fromLaravel.length;
        const { tab, errors } = await openHost('split-lazy.html');
        await check('an include that came before the fields: the core fetches their part once, for both, and nothing else', async () => {
            const n = partRequests('number-field', from).length;
            const others = fromLaravel.slice(from).map((r) => r.path)
                .filter((p) => /\/blade-ui\.[a-z-]+\.[0-9a-f]{16}\.js$/.test(p) && !/\.(core|number-field)\./.test(p));
            return (n === 1 && !others.length) || `number-field fetched ${n} times; also ${others.join(', ') || 'nothing'}`;
        });
        await check('from the package\'s route, as JavaScript, cacheable for a year', async () => {
            const [r] = partRequests('number-field', from);
            if (!r || r.status !== 200) return `status ${r?.status}`;
            if (!r.headers['Content-Type']?.startsWith('text/javascript')) return `Content-Type ${r.headers['Content-Type']}`;
            return /immutable/.test(r.headers['Cache-Control']) || `Cache-Control ${r.headers['Cache-Control']}`;
        });
        await check('both fields start once it has registered, and work', async () => {
            const first = await stepsUp(tab, 'sp-qty');
            return first === true ? stepsUp(tab, 'sp-more') : first;
        });
        await check('until then they were left alone, not half-started: no errors or warnings', async () => !errors.length || errors.join(' | '));
        await tab.close();
    }

    {
        const from = fromLaravel.length;
        const { tab, errors } = await openHost('split-morph.html');
        await check('a Livewire morph that brings a field from a part the page never had: the part is fetched, and the field starts', async () => {
            if (partRequests('number-field', from).length) return 'the part was fetched before anything needed it';
            await tab.evaluate(() => window.Alpine.morph(document.getElementById('sp-morph'), window.spNext));
            await tab.waitForFunction(() => document.getElementById('sp-qty')?.closest('[x-data]')?._x_dataStack, null, { timeout: 5000 });
            const works = await stepsUp(tab, 'sp-qty');
            if (works !== true) return works;
            return partRequests('number-field', from).length === 1 || `fetched ${partRequests('number-field', from).length} times`;
        });
        await check('no errors or warnings on the page', async () => !errors.length || errors.join(' | '));
        await tab.close();
    }

    {
        const { tab, errors } = await openHost('csp-split.html');
        await check('under a nonce policy, the part fetched later carries the include\'s nonce, and runs', async () => {
            const works = await stepsUp(tab, 'sp-qty');
            if (works !== true) return works;
            const nonces = await tab.evaluate(() => [...document.querySelectorAll('script[data-ds-part]')].map((s) => s.nonce));
            return (nonces.length === 1 && nonces[0] === 't3st') || `part scripts carry ${JSON.stringify(nonces)}`;
        });
        await check('no violations reported', async () => !errors.length || errors.join(' | '));
        await tab.close();
    }
}

group('a host with a Content Security Policy');
{
    const { tab, errors } = await openHost('csp.html');

    await check('the nonce reaches the script element, and the policy lets it run', () => copiesOn(tab));
    await check('no violations reported', async () => !errors.length || errors.join(' | '));
    await tab.close();
}
{
    const { tab, errors } = await openHost('csp-without-nonce.html');

    await check('the same policy blocks the include without the nonce, so the check above means something', async () =>
        errors.some((e) => /Content Security Policy/i.test(e)) || `nothing was blocked: ${errors.join(' | ') || 'no errors at all'}`);
    await tab.close();
}

group('every component specimen under a nonce-only policy (no unsafe-inline)');
{
    const { tab, errors } = await openHost('csp-all.html');
    const violations = () => tab.evaluate(() => window.dsViolations);
    const csp = (list) => list.filter((e) => /Content Security Policy|Refused to/i.test(e));

    await check('the page holds the catalogue', async () => {
        const n = await tab.locator('[data-specimen]').count();
        return n > 150 || `only ${n} specimens`;
    });
    await check('nothing is refused as the page loads, starts Alpine and fetches its parts', async () => {
        const v = await violations();
        return (!v.length && !csp(errors).length) || JSON.stringify({ v: v.slice(0, 5), errors: csp(errors).slice(0, 5) });
    });
    await check("an alert's ✕ removes it, with no inline handler", async () => {
        const before = await tab.locator('[data-specimen^="alert/"] [data-ds-remove]').count();
        await tab.locator('[data-specimen^="alert/"] [data-ds-remove]').first().click();
        await settle(50);
        const after = await tab.locator('[data-specimen^="alert/"] [data-ds-remove]').count();
        return (before > 0 && after === before - 1) || `${before} → ${after}`;
    });
    await check("an upgrade prompt's ✕ says dismiss, then goes", async () => {
        await tab.evaluate(() => { window.dsDismissed = 0; document.addEventListener('dismiss', () => window.dsDismissed++); });
        const before = await tab.locator('[data-ds-upgrade-prompt]').count();
        await tab.locator('[data-ds-upgrade-prompt] [data-ds-remove]').first().click();
        await settle(50);
        const after = await tab.locator('[data-ds-upgrade-prompt]').count();
        const said = await tab.evaluate(() => window.dsDismissed);
        return (after === before - 1 && said === 1) || JSON.stringify({ before, after, said });
    });
    await check("a filter chip's remove and a filter bar's reset dispatch their events", async () => {
        await tab.evaluate(() => {
            window.dsHeard = [];
            for (const name of ['remove', 'reset']) document.addEventListener(name, (e) => window.dsHeard.push(name + ':' + JSON.stringify(e.detail)));
        });
        await tab.locator('[data-specimen="filter-bar/all"] button[data-ds-emit="remove"]').first().click();
        await tab.locator('[data-specimen="filter-bar/all"] button[data-ds-emit="reset"]').first().click();
        const heard = await tab.evaluate(() => window.dsHeard);
        return (heard.length === 2 && heard[0].startsWith('remove:{"label"') && heard[1] === 'reset:null') || JSON.stringify(heard);
    });
    await check("a ticker's pause flips its own aria-pressed", async () => {
        const pause = tab.locator('[data-ds-ticker-pause]').first();
        const was = await pause.getAttribute('aria-pressed');
        await pause.click();
        const now = await pause.getAttribute('aria-pressed');
        return (was === 'false' && now === 'true') || `${was} → ${now}`;
    });
    await check('nothing is refused after the presses either', async () => {
        const v = await violations();
        return (!v.length && !csp(errors).length) || JSON.stringify({ v: v.slice(0, 5), errors: csp(errors).slice(0, 5) });
    });
    await tab.close();
}

group('a segmented control in a host WITHOUT the script (the glide is an enhancement)');
{
    const { tab, errors } = await openHost('glide-missing.html');

    await check('the markup reached the page', async () =>
        (await tab.locator('#seg-rtl input').count()) === 3 || 'the specimen was not found in the rendered page');
    await check('nothing in the console: a skipped glide is not an error', async () => !errors.length || errors.join(' | '));
    await check('the chosen segment and the current link draw their own face, and the highlight stays hidden', async () => {
        const r = await tab.evaluate(() => ({
            week: getComputedStyle(document.querySelector('#seg-rtl input[value="week"]').parentElement).backgroundColor,
            day: getComputedStyle(document.querySelector('#seg-rtl input[value="day"]').parentElement).backgroundColor,
            link: getComputedStyle(document.querySelector('#seg-links a[aria-current="page"]')).backgroundColor,
            hidden: [...document.querySelectorAll('[data-ds-glide-highlight]')].every((h) => getComputedStyle(h).display === 'none'),
        }));
        return (r.week === 'rgb(255, 255, 255)' && r.link === 'rgb(255, 255, 255)' && r.day === 'rgba(0, 0, 0, 0)' && r.hidden) || JSON.stringify(r);
    });
    await check('a press still chooses and posts', async () => {
        await tab.click('#seg-rtl input[value="month"] >> xpath=..');
        await tab.waitForTimeout(300);
        const r = await tab.evaluate(() => ({
            posted: new FormData(document.getElementById('form')).get('period'),
            bg: getComputedStyle(document.querySelector('#seg-rtl input[value="month"]').parentElement).backgroundColor,
        }));
        return (r.posted === 'month' && r.bg === 'rgb(255, 255, 255)') || JSON.stringify(r);
    });
    await tab.close();
}

for (const [page, what] of [['charts-missing.html', 'Alpine and no include'], ['charts-static.html', 'no Alpine at all']]) {
    group(`charts in a host with ${what} (x-ds-chart is an enhancement)`);
    const { tab, errors } = await openHost(page);

    await check('the markup reached the page', async () =>
        (await tab.locator('#charts [data-ds-chart-plot]').count()) === 12 && (await tab.locator('#ch-links [data-ds-chart-plot]').count()) === 1 || 'the specimen was not found in the rendered page');
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await check('every chart is an image named by its summary; no mark is focusable, no readout shows', async () => {
        const r = await tab.evaluate(() => {
            const plots = [...document.querySelectorAll('#charts [data-ds-chart-plot]')];
            return {
                roles: [...new Set(plots.map((p) => p.getAttribute('role')))],
                named: plots.every((p) => (p.getAttribute('aria-label') ?? '').length > 10),
                focusable: document.querySelectorAll('#charts svg [tabindex]').length,
                shown: [...document.querySelectorAll('#charts [data-ds-chart-readout]')].filter((r) => !r.hidden).length,
                keys: document.querySelectorAll('#charts [data-ds-chart-key][role="button"]').length,
            };
        });
        return (JSON.stringify(r.roles) === '["img"]' && r.named && r.focusable === 0 && r.shown === 0 && r.keys === 0) || JSON.stringify(r);
    });
    await check('Tab passes the charts by', async () => {
        await tab.focus('#ch-before');
        await tab.keyboard.press('Tab');
        const at = await tab.evaluate(() => document.activeElement.closest('#charts') ? document.activeElement.tagName : 'left');
        return at === 'left' || `focus went to ${at}`;
    });
    await check('a linked treemap is a group of links, each its own Tab stop, the other tile an image', async () => {
        await tab.focus('#ch-links-before');
        const stops = [];
        for (let i = 0; i < 3; i++) {
            await tab.keyboard.press('Tab');
            stops.push(await tab.evaluate(() => document.activeElement.getAttribute('aria-label') ?? document.activeElement.id));
        }
        const r = await tab.evaluate(() => ({
            role: document.querySelector('#ch-links [data-ds-chart-plot]').getAttribute('role'),
            img: document.querySelector('#ch-links g[role="img"]')?.getAttribute('aria-label') ?? null,
        }));
        return (JSON.stringify(stops) === '["Home: 500 (50%)","Pricing: 300 (30%)","ch-links-after"]' && r.role === 'group' && r.img === 'Blog: 200 (20%)')
            || JSON.stringify({ stops, r });
    });
    await tab.close();
}

group('the overlays that predate x-ds-anchor, in a host WITHOUT the script (the anchor is an enhancement)');
{
    const { tab, errors } = await openHost('anchor-missing.html');

    /*
      Each opens where its absolute classes put it: `position: absolute`, no
      inline placement written over it, and beside its trigger on the side
      its placement names. Exactly how every one of them behaved in 1.x.
    */
    const fallbacks = [
        { name: 'dropdown', trigger: '#fb-dropdown-trigger', panel: '#fb-dropdown [role=menu]', side: 'bottom', gap: 8 },
        { name: 'select', trigger: '#fb-select', panel: '#fb-select-listbox', side: 'bottom', gap: 4 },
        {
            name: 'tooltip', trigger: '#fb-tip-trigger', panel: '[data-ds-tooltip]:has(#fb-tip-trigger) [role=tooltip]', side: 'top', gap: 8,
            open: (t) => t.focus('#fb-tip-trigger'), close: (t) => t.keyboard.press('Escape'),
        },
        // Measured from the field the list hangs from, the text box's parent.
        { name: 'combobox', trigger: '#fb-combobox', panel: '#fb-combobox-listbox', side: 'bottom', gap: 4, from: 'parent' },
    ];

    await check('the markup reached the page', async () =>
        (await tab.locator('#fb-dropdown-trigger').count()) === 1 || 'the fallback specimens were not found');

    for (const { name, trigger, panel, side, gap, open, close, from } of fallbacks) {
        await check(`${name}: opens at its fallback position, beside its trigger`, async () => {
            await (open ? open(tab) : tab.click(trigger));
            await tab.waitForTimeout(350);
            const r = await tab.evaluate(([p, t, parent]) => {
                const el = document.querySelector(p);
                const a = el.getBoundingClientRect();
                const at = document.querySelector(t);
                const b = (parent ? at.parentElement : at).getBoundingClientRect();
                const s = getComputedStyle(el);
                return {
                    shown: s.display !== 'none',
                    position: s.position,
                    inline: el.style.top || el.style.left,
                    below: Math.round(a.top - b.bottom),
                    above: Math.round(b.top - a.bottom),
                };
            }, [panel, trigger, from === 'parent']);
            await (close ? close(tab) : tab.keyboard.press('Escape'));
            await tab.waitForTimeout(250);
            if (!r.shown) return 'it did not open';
            if (r.position !== 'absolute' || r.inline) return `position ${r.position}, inline ${JSON.stringify(r.inline)}: something placed it`;
            const measured = side === 'bottom' ? r.below : r.above;
            return measured === gap || `${measured}px ${side === 'bottom' ? 'below' : 'above'} its trigger, not ${gap}`;
        });
    }

    await check('nothing in the console: a skipped anchor is not an error', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('the date picker and the calendar in a host WITHOUT the script, and with no Alpine at all: native date fields');
for (const [name, label] of [['date-missing.html', 'no script'], ['date-static.html', 'no Alpine']]) {
    const { tab, errors } = await openHost(name);
    const form = () => tab.evaluate(() => Object.fromEntries(new FormData(document.getElementById('form'))));

    await check(`${label}: native date fields carry the values, and the trigger is not shown`, async () => {
        const r = await tab.evaluate(() => ({
            fields: [...document.querySelectorAll('input[type=date]')].filter((i) => i.getClientRects().length).map((i) => `${i.name}=${i.value}`).join(','),
            triggers: [...document.querySelectorAll('[data-ds-date-trigger]')].filter((b) => b.getClientRects().length).length,
        }));
        return (r.fields === 'due=2026-09-10,period_start=2026-09-01,period_end=2026-09-30,day=2026-09-17' && r.triggers === 0) || JSON.stringify(r);
    });
    await check(`${label}: a day typed in posts under the 1.x names`, async () => {
        await tab.fill('input[name=due]', '2026-10-05');
        await tab.fill('input[name=period_end]', '2026-10-31');
        const f = await form();
        return (f.due === '2026-10-05' && f.period_start === '2026-09-01' && f.period_end === '2026-10-31' && !('period' in f)) || JSON.stringify(f);
    });
    if (label === 'no script') {
        await check('no script: the console names the missing include, once', async () => saysMissingOnce(errors, ['dsCalendar']));
    } else {
        await check('no Alpine: nothing in the console', async () => !errors.length || errors.join(' | '));
    }
    await tab.close();
}

group('the destructive-action guards in a host WITHOUT the script, and with no Alpine at all');
for (const [name, label] of [['guards-missing.html', 'no script'], ['guards-static.html', 'no Alpine']]) {
    const { tab } = await openHost(name);

    await check(`${label}: the markup reached the page`, async () =>
        (await tab.locator('#g-hb').count()) === 1 || 'the guard specimens were not found');

    await check(`${label}: the confirm button's confirm control is not on screen, and its button does nothing`, async () => {
        await tab.click('[data-ds-confirm]:has(#g-cb) [data-ds-confirm-trigger]');
        await tab.waitForTimeout(200);
        const r = await tab.evaluate(() => ({
            control: document.getElementById('g-cb').getClientRects().length,
            sent: window.gSent ?? 0,
            clicks: window.gClicks ?? 0,
        }));
        return (r.control === 0 && r.sent === 0 && r.clicks === 0) || JSON.stringify(r);
    });

    await check(`${label}: a press on the hold button submits nothing; it is drawn disabled, as at rest`, async () => {
        await tab.click('#g-hb', { force: true });
        await tab.keyboard.press('Enter');
        await tab.waitForTimeout(200);
        const r = await tab.evaluate(() => ({ sent: window.gSent ?? 0, type: document.getElementById('g-hb').type, disabled: document.getElementById('g-hb').disabled, opacity: getComputedStyle(document.getElementById('g-hb')).opacity }));
        return (r.sent === 0 && r.type === 'button' && r.disabled && r.opacity === '1') || JSON.stringify(r);
    });

    await check(`${label}: the confirm popover never opens, so its confirm control is out of reach`, async () => {
        await tab.click('#g-cp-trigger');
        await tab.waitForTimeout(200);
        const r = await tab.evaluate(() => ({ control: document.getElementById('g-cp').getClientRects().length, sent: window.gSent ?? 0 }));
        return (r.control === 0 && r.sent === 0) || JSON.stringify(r);
    });

    await check(`${label}: the bar shows no close control that would do nothing`, async () => {
        const visibility = await tab.evaluate(() => getComputedStyle(document.querySelector('#g-ab [data-ds-dismiss]')).visibility);
        return visibility === 'hidden' || `the close control is ${visibility}`;
    });

    await tab.close();
}

group('announcement bar: a remembered dismissal, before the first paint');
{
    const { tab, errors } = await openHost('announce-pre.html');

    await check('not dismissed yet: shown, and the check left it alone', async () => {
        const r = await tab.evaluate(() => ({ atParse: window.atParse, height: document.getElementById('pre-ab').getBoundingClientRect().height }));
        return (!r.atParse.hidden && r.height > 0) || JSON.stringify(r);
    });

    await tab.click('#pre-ab [data-ds-dismiss]');
    await tab.waitForTimeout(400);
    await tab.reload({ waitUntil: 'networkidle' });
    await tab.waitForTimeout(300);

    await check('dismissed, then reloaded: hidden at parse, before Alpine, taking no room', async () => {
        const r = await tab.evaluate(() => ({ atParse: window.atParse, height: document.getElementById('pre-ab').getBoundingClientRect().height }));
        return (r.atParse.hidden === true && r.atParse.height === 0 && r.height === 0) || JSON.stringify(r);
    });

    await check('storage that throws: the check is caught and the bar shows', async () => {
        await tab.addInitScript(() => {
            Object.defineProperty(window, 'localStorage', { get() { throw new Error('blocked'); } });
        });
        await tab.reload({ waitUntil: 'networkidle' });
        await tab.waitForTimeout(300);
        const r = await tab.evaluate(() => ({ atParse: window.atParse, height: document.getElementById('pre-ab').getBoundingClientRect().height }));
        return (!r.atParse.hidden && r.height > 0) || JSON.stringify(r);
    });

    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('announcement bar under a Content Security Policy');
{
    const seed = await openHost('csp-announce.html');
    await seed.tab.evaluate(() => localStorage.setItem('pre-ab', '1'));
    await seed.tab.close();

    const { tab, errors } = await openHost('csp-announce.html');
    await check('with the nonce, the check runs before the first paint', async () => {
        const hidden = await tab.evaluate(() => window.atParse.hidden);
        return hidden === true || 'it was not hidden at parse';
    });
    await check('and nothing was blocked', async () => !errors.length || errors.join(' | '));
    await tab.close();

    const without = await openHost('csp-announce-without.html');
    await check('without the nonce the check is blocked, and dsDismiss puts the bar away when Alpine starts', async () => {
        const r = await without.tab.evaluate(() => ({
            atParse: window.atParse.hidden,
            height: document.getElementById('pre-ab').getBoundingClientRect().height,
            blocked: true,
        }));
        const blocked = without.errors.some((e) => /Content Security Policy/i.test(e));
        return (r.atParse === false && r.height === 0 && blocked) || `${JSON.stringify(r)}, blocked ${blocked}`;
    });
    await without.tab.evaluate(() => localStorage.removeItem('pre-ab'));
    await without.tab.close();
}

// ---------------------------------------------------------------- theme

/*
  A context of its own: the theme lives in localStorage and on <html>, and
  two tabs of one context share the storage, which is what the cross-tab
  check needs. Starts in a light system with nothing stored.
*/
// ---------------------------------------------------------------- batch 19: touch

/*
  The sheet, swipe actions and pull to refresh on a page of their own, at a
  phone's size with a touch screen: the sheet is lg:hidden, and a gesture has
  to be a real one. Touches go in through the DevTools protocol, so the
  browser makes the pointer events itself, pointerType touch, and applies
  touch-action exactly as on a phone: a pan it takes for scrolling cancels
  the pointer, which is what the components have to survive.
*/
const phone = await browser.newContext({ viewport: { width: 390, height: 800 }, hasTouch: true, isMobile: true, permissions: ['clipboard-read', 'clipboard-write'] });
await phone.route(`${LARAVEL}/**`, serveFromLaravel);
await phone.route(`${ORIGIN}/**`, serveHostPage);

async function openPhone(name) {
    const tab = await phone.newPage();
    const errors = [];
    tab.on('pageerror', (e) => errors.push(e.message));
    tab.on('console', (m) => ['error', 'warning'].includes(m.type()) && errors.push(m.text()));
    await tab.goto(`${ORIGIN}/${name}`, { waitUntil: 'networkidle' });
    await tab.waitForTimeout(400);
    const cdp = await phone.newCDPSession(tab);
    const touch = (type, x, y, at) => cdp.send('Input.dispatchTouchEvent', { type, touchPoints: type === 'touchEnd' ? [] : [{ x, y }], ...(at ? { timestamp: at } : {}) });
    /*
      A finger from one point to another in `steps` moves `ms` apart. Each
      event carries its time (the protocol's `timestamp`, which becomes the
      event's timeStamp), so the speed the components read, and with it a
      flick against a slow drag, is the gesture's and not the machine's: on
      a loaded run the moves still reach the page later, but 16 ms apart.
    */
    const swipe = async (from, to, { steps = 10, ms = 16 } = {}) => {
        const t0 = Date.now() / 1000;
        await touch('touchStart', from[0], from[1], t0);
        for (let i = 1; i <= steps; i++) {
            await touch('touchMove', from[0] + ((to[0] - from[0]) * i) / steps, from[1] + ((to[1] - from[1]) * i) / steps, t0 + (i * ms) / 1000);
            await tab.waitForTimeout(ms);
        }
        await touch('touchEnd', 0, 0, t0 + (steps * ms) / 1000);
    };
    /*
      After a gesture: the wait it always had (a timer may be what it is
      for), and then until no transition or animation that ends is still
      running, so on a loaded machine a sheet still settling is waited out
      rather than measured mid-way.
    */
    const rest = async (ms) => {
        await tab.waitForTimeout(ms);
        await tab.evaluate(async () => {
            await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
            const running = document.getAnimations().filter((a) => a.playState === 'running' && a.effect?.getComputedTiming().endTime !== Infinity);
            await Promise.race([Promise.all(running.map((a) => a.finished.catch(() => {}))), new Promise((r) => setTimeout(r, 5000))]);
        });
    };
    return { tab, errors, swipe, rest };
}

group('sheet: snap points, drag, the handle, the stack (x-ds-sheet, phone size, touch)');
{
    const { tab, errors, swipe, rest } = await openPhone('b19.html');
    const log = () => tab.evaluate(() => Alpine.$data(document.getElementById('b19')).b19log.slice());
    const sheet = (id = 'sh') => tab.evaluate((id) => {
        const p = document.getElementById(id);
        const body = p.querySelector('[data-ds-sheet-body]');
        const handle = p.querySelector('[data-ds-sheet-handle]');
        return {
            seen: Math.round(innerHeight - p.getBoundingClientRect().top),
            status: p.querySelector('[data-ds-sheet-status]')?.textContent ?? '',
            overflow: body.style.overflowY || 'auto',
            touch: body.style.touchAction || 'auto',
            scrolled: Math.round(body.scrollTop),
            handle: handle ? `${handle.getAttribute('tabindex')}|${handle.getAttribute('aria-hidden')}` : 'none',
            open: getComputedStyle(p.closest('[data-ds-sheet-frame]')).display !== 'none',
            lock: document.body.classList.contains('overflow-hidden'),
            focus: document.activeElement?.id || document.activeElement?.closest('[role=dialog]')?.id || document.activeElement?.tagName,
        };
    }, id);
    const handleAt = (id = 'sh') => tab.evaluate((id) => {
        const r = document.querySelector(`#${id} [data-ds-sheet-handle], #${id} [data-ds-sheet-grip]`).getBoundingClientRect();
        return [r.left + r.width / 2, r.top + r.height / 2];
    }, id);

    await check('the non-modal sheet is a region at its lowest point, and the page behind it stays usable', async () => {
        const s = await tab.evaluate(() => {
            const p = document.getElementById('sh-peek');
            const hit = document.elementFromPoint(195, 200);
            return {
                role: p.getAttribute('role'), modal: p.getAttribute('aria-modal'), name: p.getAttribute('aria-label'),
                seen: Math.round(innerHeight - p.getBoundingClientRect().top), behind: !hit.closest('[data-ds-sheet-frame]'),
                lock: document.body.classList.contains('overflow-hidden'), layer: document.querySelectorAll('[data-ds-layer]').length,
            };
        });
        return (s.role === 'region' && s.modal === null && s.name === 'Nearby' && Math.abs(s.seen - 96) <= 1 && s.behind && !s.lock && s.layer === 0) || JSON.stringify(s);
    });

    await tab.click('#sh-open');
    await rest(500);

    await check('the modal sheet opens at initialSnap (60% of the window), takes focus, locks the page; the handle is a button now', async () => {
        const s = await sheet();
        return (Math.abs(s.seen - 480) <= 2 && s.focus === 'sh' && s.lock && s.handle === 'null|null' && s.overflow === 'hidden') || JSON.stringify(s);
    });

    await check('the handle: ArrowUp to the top (85vh, the maxHeight), spoken "Expanded", and `snap` with its index and value', async () => {
        await tab.focus('#sh [data-ds-sheet-handle]');
        await tab.keyboard.press('ArrowUp');
        await rest(400);
        const s = await sheet();
        const l = await log();
        return (Math.abs(s.seen - 680) <= 2 && s.status === 'Expanded' && l.at(-1) === 'snap:2:full' && s.overflow === 'auto' && s.touch === 'pan-x pan-down') || JSON.stringify({ ...s, l });
    });

    await check('ArrowDown twice: "Collapsed" at 25%; Enter steps up again: "Half"', async () => {
        await tab.keyboard.press('ArrowDown');
        await tab.keyboard.press('ArrowDown');
        await rest(400);
        const low = await sheet();
        await tab.keyboard.press('Enter');
        await rest(400);
        const half = await sheet();
        return (Math.abs(low.seen - 200) <= 2 && low.status === 'Collapsed' && low.overflow === 'hidden' && low.touch === 'pan-x'
            && Math.abs(half.seen - 480) <= 2 && half.status === 'Half') || JSON.stringify({ low, half });
    });

    await check('below the top, a finger on the content moves the sheet, and the content does not scroll', async () => {
        await swipe([195, 600], [195, 300]);
        await rest(450);
        const s = await sheet();
        return (Math.abs(s.seen - 680) <= 2 && s.scrolled === 0 && s.status === 'Expanded') || JSON.stringify(s);
    });

    await check('at the top the content scrolls under a finger, and the sheet stays where it is', async () => {
        await swipe([195, 700], [195, 350]);
        await rest(500);
        const s = await sheet();
        return (Math.abs(s.seen - 680) <= 2 && s.scrolled > 100 && s.touch === 'auto') || JSON.stringify(s);
    });

    await check('scrolled back to its top, a pull down on the content drags the sheet down (pan-down is ours)', async () => {
        // Twice, apart: a fling from the last check may still be scrolling it.
        for (let i = 0; i < 2; i++) {
            await tab.evaluate(() => document.querySelector('#sh [data-ds-sheet-body]').scrollTo(0, 0));
            await rest(400);
        }
        await swipe([195, 300], [195, 520]);
        await rest(600);
        const s = await sheet();
        return (s.seen < 680 && s.open && s.touch !== 'auto') || JSON.stringify(s);
    });

    await check('dragging the handle settles on the nearest point', async () => {
        // From the top point, put there by the keyboard, whatever the last check left.
        await tab.focus('#sh [data-ds-sheet-handle]');
        for (let i = 0; i < 2; i++) await tab.keyboard.press('ArrowUp');
        await rest(600);
        const [x, y] = await handleAt();
        await swipe([x, y], [x, 800 - 470], { steps: 12, ms: 40 });
        await rest(600);
        const s = await sheet();
        return (Math.abs(s.seen - 480) <= 2 && s.status === 'Half') || JSON.stringify(s);
    });

    await check('a sheet opened from a sheet: the one below is covered and scaled; Escape closes only the top one', async () => {
        await tab.click('#sh-open-details');
        await rest(500);
        const covered = await tab.evaluate(() => {
            const p = document.getElementById('sh');
            return { covered: p.hasAttribute('data-ds-covered'), scale: p.style.scale, top: document.getElementById('sh-details').closest('[x-effect]').dataset.dsLayer };
        });
        await tab.keyboard.press('Escape');
        await rest(500);
        const s = await sheet();
        const d = await sheet('sh-details');
        return (covered.covered && covered.scale === '0.94' && covered.top === '1' && s.open && !d.open && s.focus === 'sh-open-details'
            && !(await tab.evaluate(() => document.getElementById('sh').hasAttribute('data-ds-covered')))) || JSON.stringify({ covered, s, d });
    });

    await check('a flick down from the handle past the lowest point closes it: focus back on the trigger, the lock released', async () => {
        const [x, y] = await handleAt();
        await swipe([x, y], [x, 780], { steps: 4, ms: 16 });
        await rest(500);
        const s = await sheet();
        const open = await tab.evaluate(() => Alpine.$data(document.getElementById('b19')).sh.places);
        return (!open && !s.lock && s.focus === 'sh-open') || JSON.stringify({ ...s, open });
    });

    await check('without snap points it opens at its natural height; dragged down, it closes', async () => {
        await tab.click('#sh-open-plain');
        await rest(500);
        const s = await tab.evaluate(() => {
            const p = document.getElementById('sh-plain');
            return { height: p.style.height, seen: Math.round(innerHeight - p.getBoundingClientRect().top), natural: p.scrollHeight, handle: p.querySelector('[data-ds-sheet-handle]') === null };
        });
        const [x, y] = await handleAt('sh-plain');
        await swipe([x, y], [x, 790], { steps: 6 });
        await rest(500);
        const open = await tab.evaluate(() => Alpine.$data(document.getElementById('b19')).sh.plain);
        return (s.height === '' && Math.abs(s.seen - s.natural) <= 2 && s.handle && !open) || JSON.stringify({ ...s, open });
    });

    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('swipe actions (dsSwipe, phone size, touch)');
{
    const { tab, errors, swipe, rest } = await openPhone('b19.html');
    const log = () => tab.evaluate(() => Alpine.$data(document.getElementById('b19')).b19log.slice());
    const row = (id) => tab.evaluate((id) => {
        const el = document.getElementById(id);
        const c = el.querySelector('[data-ds-swipe-content]');
        const r = el.getBoundingClientRect();
        return {
            x: Math.round(new DOMMatrix(getComputedStyle(c).transform).m41), open: el.hasAttribute('data-open'),
            more: el.querySelector('[data-ds-swipe-more]').getAttribute('aria-expanded'),
            box: [r.left, r.top, r.width, r.height], end: Math.round(el.querySelector('[data-ds-swipe-actions=end]')?.offsetWidth ?? 0),
            start: Math.round(el.querySelector('[data-ds-swipe-actions=start]')?.offsetWidth ?? 0),
            focus: document.activeElement?.id || document.activeElement?.tagName,
        };
    }, id);
    const middle = (s, dx = 0) => [s.box[0] + s.box[2] / 2 + dx, s.box[1] + s.box[3] / 2];
    await tab.evaluate(() => document.getElementById('sw-list').scrollIntoView());
    await rest(100);

    await check('ready: the actions under the content, More shown and collapsed, each action still a button in the tab order', async () => {
        const s = await tab.evaluate(() => {
            const el = document.getElementById('sw-one');
            const end = el.querySelector('[data-ds-swipe-actions=end]');
            return { position: getComputedStyle(end).position, opacity: end.style.opacity, more: el.querySelector('[data-ds-swipe-more]').checkVisibility(), tab: document.getElementById('sw-one-delete').tabIndex };
        });
        return (s.position === 'absolute' && s.opacity === '0' && s.more && s.tab === 0) || JSON.stringify(s);
    });

    await check('a swipe toward the start opens the end actions, as wide as they are', async () => {
        const s0 = await row('sw-one');
        await swipe(middle(s0, 80), middle(s0, -60), { steps: 8 });
        await rest(350);
        const s = await row('sw-one');
        return (s.open && s.x === -s.end && s.more === 'true') || JSON.stringify(s);
    });

    await check('opening another row of the list closes the first; toward the end opens start', async () => {
        const s0 = await row('sw-two');
        await swipe(middle(s0, -80), middle(s0, 40), { steps: 8 });
        await rest(350);
        const a = await row('sw-one');
        const b = await row('sw-two');
        return (!a.open && a.x === 0 && b.open && b.x === b.start) || JSON.stringify({ a, b });
    });

    await check('a tap on the content of an open row closes it, and goes no further', async () => {
        const s0 = await row('sw-two');
        await tab.touchscreen.tap(...middle(s0, 40));
        await rest(350);
        const s = await row('sw-two');
        const hash = await tab.evaluate(() => location.hash);
        return (!s.open && s.x === 0 && hash === '') || JSON.stringify({ ...s, hash });
    });

    await check('a drag that starts vertical is the page\'s scroll: the row does not move', async () => {
        const s0 = await row('sw-one');
        const before = await tab.evaluate(() => scrollY);
        await swipe(middle(s0), [middle(s0)[0] + 15, middle(s0)[1] - 120], { steps: 8 });
        await rest(350);
        const s = await row('sw-one');
        const after = await tab.evaluate(() => scrollY);
        await tab.evaluate(() => document.getElementById('sw-list').scrollIntoView());
        return (s.x === 0 && !s.open && after > before) || JSON.stringify({ ...s, before, after });
    });

    await check('More opens the end, then the start, then closes — the route without a swipe', async () => {
        const seen = [];
        for (let i = 0; i < 3; i++) {
            await tab.click('#sw-one [data-ds-swipe-more]');
            await rest(250);
            const s = await row('sw-one');
            seen.push(s.x === 0 ? 'closed' : s.x < 0 ? 'end' : 'start');
        }
        return seen.join(',') === 'end,start,closed' || seen.join(',');
    });

    await check('keyboard focus on an action opens its side; Escape closes and puts focus on More', async () => {
        await tab.focus('#sw-one-flag');
        await rest(250);
        const open = await row('sw-one');
        await tab.keyboard.press('Escape');
        await rest(250);
        const s = await row('sw-one');
        const more = await tab.evaluate(() => document.activeElement?.matches('#sw-one [data-ds-swipe-more]'));
        return (open.open && open.x === -open.end && !s.open && more) || JSON.stringify({ open, s, more });
    });

    await check('a full swipe dispatches `swipe` and presses the action at the outer edge', async () => {
        const s0 = await row('sw-one');
        await swipe([s0.box[0] + s0.box[2] - 20, middle(s0)[1]], [s0.box[0] + 10, middle(s0)[1]], { steps: 12 });
        await rest(350);
        const l = await log();
        const s = await row('sw-one');
        return (l.slice(-2).join(',') === 'swipe:end,delete:one' && !s.open) || JSON.stringify({ l, s });
    });

    await check('right to left: the start actions are revealed by a swipe toward the left', async () => {
        const s0 = await row('sw-rtl');
        await swipe(middle(s0, 60), middle(s0, -60), { steps: 8 });
        await rest(350);
        const s = await row('sw-rtl');
        return (s.open && s.x === -s.start) || JSON.stringify(s);
    });

    await check('a mouse drag opens a row too, and the click that ends it does not follow the link', async () => {
        const s0 = await row('sw-two');
        const [x, y] = middle(s0, 60);
        await tab.mouse.move(x, y);
        await tab.mouse.down();
        for (let i = 1; i <= 8; i++) await tab.mouse.move(x - i * 15, y);
        await tab.mouse.up();
        await rest(350);
        const s = await row('sw-two');
        return (s.open && (await tab.evaluate(() => location.hash)) === '') || JSON.stringify(s);
    });

    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('pull to refresh (dsPullRefresh, phone size, touch)');
{
    const { tab, errors, swipe, rest } = await openPhone('b19.html');
    const log = () => tab.evaluate(() => Alpine.$data(document.getElementById('b19')).b19log.slice());
    const pr = (id = 'pr') => tab.evaluate((id) => {
        const el = document.getElementById(id);
        const r = el.getBoundingClientRect();
        return {
            busy: el.getAttribute('aria-busy'), refreshing: el.hasAttribute('data-refreshing'),
            y: Math.round(new DOMMatrix(getComputedStyle(el.querySelector('[data-ds-pull-content]')).transform).m42),
            status: el.querySelector('[data-ds-pull-status]').textContent, touch: el.style.touchAction || 'auto',
            top: el.scrollTop, box: [r.left + r.width / 2, r.top + 40], hash: location.hash,
        };
    }, id);
    await tab.evaluate(() => document.getElementById('pr').scrollIntoView());
    await rest(100);

    await check('at its top the box hands a downward pull to the script (pan-x pan-down) and keeps the browser\'s own out (overscroll contain)', async () => {
        const s = await pr();
        const contain = await tab.evaluate(() => getComputedStyle(document.getElementById('pr')).overscrollBehaviorY);
        return (s.touch === 'pan-x pan-down' && contain === 'contain' && s.busy === 'false') || JSON.stringify({ ...s, contain });
    });

    await check('a short pull springs back and refreshes nothing', async () => {
        const s0 = await pr();
        await swipe(s0.box, [s0.box[0], s0.box[1] + 50], { steps: 6 });
        await rest(350);
        const s = await pr();
        return (!(await log()).includes('refresh') && s.y === 0 && !s.refreshing) || JSON.stringify(s);
    });

    await check('a long pull refreshes: `refresh`, busy, the content held down while it lasts', async () => {
        const s0 = await pr();
        await swipe(s0.box, [s0.box[0], s0.box[1] + 220], { steps: 12 });
        await rest(350);
        const s = await pr();
        return ((await log()).filter((l) => l === 'refresh').length === 1 && s.busy === 'true' && s.refreshing && s.y > 0) || JSON.stringify(s);
    });

    await check('`refreshed` from the host ends it, and "Updated" is said', async () => {
        await tab.evaluate(() => document.getElementById('pr').dispatchEvent(new Event('refreshed')));
        await rest(350);
        const s = await pr();
        return (s.busy === 'false' && !s.refreshing && s.y === 0 && s.status === 'Updated') || JSON.stringify(s);
    });

    await check('scrolled down, a pull scrolls the box back up instead (pan-y is the browser\'s)', async () => {
        await tab.evaluate(() => document.getElementById('pr').scrollTo(0, 300));
        await rest(150);
        const s0 = await pr();
        const before = (await log()).length;
        await swipe(s0.box, [s0.box[0], s0.box[1] + 150], { steps: 8 });
        await rest(350);
        const s = await pr();
        return (s0.touch === 'auto' && s.top < 300 && (await log()).length === before && !s.refreshing) || JSON.stringify({ s0, s });
    });

    await check('the Refresh button does the same for every other pointer; a re-render without the flag ends it', async () => {
        await tab.evaluate(() => document.getElementById('pr').scrollTo(0, 0));
        await tab.click('#pr [data-ds-pull-button]');
        await rest(100);
        const during = await pr();
        await tab.evaluate(() => document.getElementById('pr').removeAttribute('data-refreshing'));
        await rest(300);
        const s = await pr();
        return (during.refreshing && during.busy === 'true' && (await log()).filter((l) => l === 'refresh').length === 2 && !s.refreshing && s.busy === 'false') || JSON.stringify({ during, s });
    });

    await check('no host answering: the button follows its link, and the timeout ends the wait', async () => {
        await tab.click('#pr-link [data-ds-pull-button]');
        await rest(100);
        const during = await pr('pr-link');
        await rest(500);
        const s = await pr('pr-link');
        return (during.hash === '#pr-followed' && during.refreshing && !s.refreshing) || JSON.stringify({ during, s });
    });

    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('batch 19 without the script, and without Alpine');
{
    const { tab, errors } = await openPhone('b19-sheet-missing.html');
    await check('Alpine and no include: the snapping sheet opens at its natural height, its handle inert, and nothing is said', async () => {
        await tab.click('#nsh-open');
        await tab.waitForTimeout(500);
        const s = await tab.evaluate(() => {
            const p = document.getElementById('nsh');
            const h = p.querySelector('[data-ds-sheet-handle]');
            return { visible: p.checkVisibility(), height: p.style.height, transform: p.style.transform, handle: `${h.getAttribute('tabindex')}|${h.getAttribute('aria-hidden')}`, focus: document.activeElement?.id };
        });
        return (s.visible && s.height === '' && s.transform === '' && s.handle === '-1|true' && s.focus === 'nsh' && !errors.length) || JSON.stringify({ ...s, errors });
    });
    await check('and it still closes: Escape', async () => {
        await tab.keyboard.press('Escape');
        await tab.waitForTimeout(400);
        return !(await tab.evaluate(() => document.getElementById('nsh').checkVisibility())) || 'still open';
    });
    await tab.close();

    const plain = await openPhone('b19-static.html');
    await check('no Alpine: swipe rows show their actions inline after the content, with no More', async () => {
        const s = await plain.tab.evaluate(() => {
            const el = document.getElementById('sw-one');
            const end = el.querySelector('[data-ds-swipe-actions=end]');
            const c = el.querySelector('[data-ds-swipe-content]').getBoundingClientRect();
            return { position: getComputedStyle(end).position, after: end.getBoundingClientRect().left >= c.right - 1, more: el.querySelector('[data-ds-swipe-more]').checkVisibility(), seen: end.checkVisibility() };
        });
        return (s.position === 'static' && s.after && !s.more && s.seen) || JSON.stringify(s);
    });
    await check('no Alpine: pull to refresh is its Refresh button, a link', async () => {
        const href = await plain.tab.evaluate(() => document.querySelector('#pr-link [data-ds-pull-button]').getAttribute('href'));
        return href === '#pr-followed' || href;
    });
    await check('no Alpine: the share sheet posts as a form, and the device share button stays hidden', async () => {
        // A finger on the remove button, where it is on the page.
        const [x, y, hit] = await plain.tab.evaluate(() => {
            const b = document.querySelector('#ss button[name=remove]');
            b.scrollIntoView({ block: 'center', inline: 'center' });
            const r = b.getBoundingClientRect();
            const at = [r.x + r.width / 2, r.y + r.height / 2];
            return [...at, Boolean(document.elementFromPoint(...at)?.closest('button[name=remove]'))];
        });
        if (!hit) return 'something covers the remove button';
        await plain.tab.touchscreen.tap(x, y);
        await plain.tab.waitForTimeout(150);
        const s = await plain.tab.evaluate(() => ({ sent: Object.fromEntries(window.b19sSent ?? []), share: [...document.querySelectorAll('#ss button')].find((b) => b.textContent.trim() === 'Share…')?.checkVisibility() }));
        return (s.sent.remove === 'u-2' && s.sent.access === 'restricted' && s.sent['roles[u-2]'] === 'editor' && s.share === false) || JSON.stringify(s);
    });
    await plain.tab.close();
}

await phone.close();


const themeContext = await browser.newContext({ viewport: { width: 1000, height: 700 }, colorScheme: 'light' });
await themeContext.route(`${ORIGIN}/**`, serveHostPage);
await themeContext.route(`${LARAVEL}/**`, serveFromLaravel);

const themeTab = async (name = 'theme.html') => {
    const tab = await themeContext.newPage();
    const errors = [];
    tab.on('pageerror', (e) => errors.push(e.message));
    tab.on('console', (m) => ['error', 'warning'].includes(m.type()) && errors.push(m.text()));
    await tab.goto(`${ORIGIN}/${name}`, { waitUntil: 'networkidle' });
    await tab.waitForTimeout(250);
    return { tab, errors };
};
const rootState = (tab) => tab.evaluate(() => ({
    dark: document.documentElement.classList.contains('dark'),
    light: document.documentElement.classList.contains('light'),
    scheme: document.documentElement.style.colorScheme,
    stored: localStorage.getItem('ds-theme'),
}));
const checkedIn = (tab, id) => tab.evaluate((i) => document.querySelector(`#${i} input:checked`)?.value ?? null, id);
const cycleLabel = (tab) => tab.locator('#ts-b [data-ds-theme-cycle]').getAttribute('aria-label');

group('theme script (<x-ds::theme-script />, before the first paint, no Alpine)');
{
    const { tab, errors } = await themeTab('theme-pre.html');

    await check('nothing stored, a light system: `light` on <html> before the stylesheet or the body', async () => {
        const at = await tab.evaluate(() => window.atParse);
        return (at.classes === 'light' && at.scheme === 'light') || `at parse: ${JSON.stringify(at)}`;
    });

    await tab.emulateMedia({ colorScheme: 'dark' });
    await tab.reload({ waitUntil: 'networkidle' });
    await check('nothing stored, a dark system: `dark`, and color-scheme dark', async () => {
        const at = await tab.evaluate(() => window.atParse);
        return (at.classes === 'dark' && at.scheme === 'dark') || `at parse: ${JSON.stringify(at)}`;
    });

    await tab.evaluate(() => localStorage.setItem('ds-theme', 'light'));
    await tab.reload({ waitUntil: 'networkidle' });
    await check('a stored "light" beats a dark system', async () =>
        (await tab.evaluate(() => window.atParse.classes)) === 'light' || `at parse: ${await tab.evaluate(() => window.atParse.classes)}`);

    await tab.emulateMedia({ colorScheme: 'light' });
    await tab.evaluate(() => localStorage.setItem('ds-theme', 'dark'));
    await tab.reload({ waitUntil: 'networkidle' });
    await check('a stored "dark" beats a light system, and the page paints dark', async () => {
        const at = await tab.evaluate(() => window.atParse.classes);
        const ground = await tab.evaluate(() => getComputedStyle(document.body).backgroundColor);
        await tab.evaluate(() => localStorage.removeItem('ds-theme'));
        return (at === 'dark' && ground !== 'rgb(255, 255, 255)') || `at parse ${at}, body ${ground}`;
    });

    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();

    // localStorage that throws on access, as a blocked-cookies browser has it.
    const blocked = await themeContext.newPage();
    const blockedErrors = [];
    blocked.on('pageerror', (e) => blockedErrors.push(e.message));
    await blocked.addInitScript(() => {
        Object.defineProperty(window, 'localStorage', { get() { throw new DOMException('denied', 'SecurityError'); } });
    });
    await blocked.goto(`${ORIGIN}/theme-pre.html`, { waitUntil: 'networkidle' });
    await check('storage that throws: no error, and the system\'s theme', async () => {
        const at = await blocked.evaluate(() => window.atParse.classes);
        return (at === 'light' && !blockedErrors.length) || `at parse ${at}, errors ${blockedErrors.join(' | ')}`;
    });
    await blocked.close();
}

{
    const csp = await themeContext.newPage();
    await csp.goto(`${ORIGIN}/csp-theme.html`, { waitUntil: 'networkidle' });
    await check('under a nonce-only Content Security Policy, the nonce lets it run', async () =>
        (await csp.evaluate(() => document.documentElement.className)) === 'light' || 'the snippet did not run');
    await csp.close();
}

group('theme switcher (dsTheme): light, dark, system');
{
    const { tab, errors } = await themeTab();

    await check('nothing stored: every switcher shows "system", the button says so', async () => {
        const a = await checkedIn(tab, 'ts-a');
        const label = await cycleLabel(tab);
        return (a === 'system' && label === 'Theme: System') || `segmented ${a}, button "${label}"`;
    });

    await check('the segmented one is the segmented control: a fieldset of three radios, named', async () => {
        const r = await tab.evaluate(() => {
            const set = document.querySelector('#ts-a fieldset');
            return { legend: set?.querySelector('legend')?.textContent.trim(), radios: set?.querySelectorAll('input[type=radio]').length };
        });
        return (r.legend === 'Theme' && r.radios === 3) || JSON.stringify(r);
    });

    await tab.click('#ts-a label:has(input[value=dark])');
    await tab.waitForTimeout(400);
    await check('choosing dark: stored, `dark` on <html>, color-scheme dark, and dark: utilities apply', async () => {
        const s = await rootState(tab);
        const probe = await tab.evaluate(() => getComputedStyle(document.getElementById('ts-probe')).color);
        const accent = await tab.evaluate(() => {
            const el = document.createElement('span');
            el.className = 'text-accent';
            document.body.append(el);
            const c = getComputedStyle(el).color;
            el.remove();
            return c;
        });
        return (s.dark && !s.light && s.scheme === 'dark' && s.stored === 'dark' && probe === accent) || `${JSON.stringify(s)}, probe ${probe} vs ${accent}`;
    });

    await check('the other switcher on the same key follows; the one on another key does not', async () => {
        const label = await cycleLabel(tab);
        const other = await checkedIn(tab, 'ts-other');
        const otherStored = await tab.evaluate(() => localStorage.getItem('other-theme'));
        return (label === 'Theme: Dark' && other === 'system' && otherStored === null) || `button "${label}", other ${other}, other key ${otherStored}`;
    });

    await check('the button steps on: dark, system, light, and the segmented one follows', async () => {
        const seen = [];
        for (let i = 0; i < 3; i++) {
            await tab.click('#ts-b [data-ds-theme-cycle]');
            await tab.waitForTimeout(350);
            seen.push(`${await cycleLabel(tab)}/${await checkedIn(tab, 'ts-a')}/${(await rootState(tab)).stored}`);
        }
        return seen.join(', ') === 'Theme: System/system/null, Theme: Light/light/light, Theme: Dark/dark/dark' || seen.join(', ');
    });

    await check('"system" clears the key rather than storing it', async () => {
        await tab.click('#ts-a label:has(input[value=system])');
        await tab.waitForTimeout(350);
        const s = await rootState(tab);
        return (s.stored === null && s.light && !s.dark) || JSON.stringify(s);
    });

    await check('on "system", it follows the system as it changes', async () => {
        await tab.emulateMedia({ colorScheme: 'dark' });
        await tab.waitForTimeout(150);
        const dark = await rootState(tab);
        await tab.emulateMedia({ colorScheme: 'light' });
        await tab.waitForTimeout(150);
        const light = await rootState(tab);
        return (dark.dark && !dark.light && light.light && !light.dark) || `dark system: ${JSON.stringify(dark)}, light: ${JSON.stringify(light)}`;
    });

    await check('a chosen theme does not follow the system', async () => {
        await tab.click('#ts-a label:has(input[value=light])');
        await tab.waitForTimeout(350);
        await tab.emulateMedia({ colorScheme: 'dark' });
        await tab.waitForTimeout(150);
        const s = await rootState(tab);
        await tab.emulateMedia({ colorScheme: 'light' });
        return (s.light && !s.dark) || JSON.stringify(s);
    });

    await check('another tab follows through the storage event: page and switchers', async () => {
        const { tab: second } = await themeTab();
        const before = await checkedIn(second, 'ts-a');
        await tab.click('#ts-a label:has(input[value=dark])');
        await tab.waitForTimeout(400);
        const s = await rootState(second);
        const a = await checkedIn(second, 'ts-a');
        const label = await cycleLabel(second);
        await second.close();
        return (before === 'light' && s.dark && a === 'dark' && label === 'Theme: Dark') || `started ${before}; then ${JSON.stringify(s)}, ${a}, "${label}"`;
    });

    await check('a reload starts from the stored choice', async () => {
        await tab.reload({ waitUntil: 'networkidle' });
        await tab.waitForTimeout(250);
        const s = await rootState(tab);
        return (s.dark && (await checkedIn(tab, 'ts-a')) === 'dark' && (await cycleLabel(tab)) === 'Theme: Dark') || JSON.stringify(s);
    });

    // Counted around the browser's own, which still runs the change.
    const countTransitions = () => tab.evaluate(() => {
        window.vtCalls = 0;
        window.vtFlag = [];
        const original = document.startViewTransition.bind(document);
        document.startViewTransition = (update) => {
            window.vtCalls++;
            window.vtFlag.push(document.documentElement.hasAttribute('data-ds-theme-changing'));
            return original(update);
        };
    });

    await check('with motion allowed: one view transition per change, flagged for the timing rule, flag removed after', async () => {
        await countTransitions();
        await tab.click('#ts-a label:has(input[value=light])');
        await tab.waitForTimeout(600);
        const r = await tab.evaluate(() => ({ calls: window.vtCalls, flagged: window.vtFlag, left: document.documentElement.hasAttribute('data-ds-theme-changing') }));
        const s = await rootState(tab);
        return (r.calls === 1 && r.flagged[0] === true && !r.left && s.light) || `${JSON.stringify(r)}, ${JSON.stringify(s)}`;
    });

    await check('the timing rule is the dialog\'s, in the shipped theme.css', async () => {
        const rule = await tab.evaluate(() => [...document.styleSheets].flatMap((sheet) => [...sheet.cssRules])
            .find((r) => r.selectorText?.includes('data-ds-theme-changing'))?.style.animationDuration);
        return rule === 'var(--ds-motion-duration-dialog-enter)' || `found ${rule}`;
    });

    await check('with reduced motion: no view transition, the change at once', async () => {
        await tab.emulateMedia({ reducedMotion: 'reduce' });
        await countTransitions();
        await tab.click('#ts-a label:has(input[value=dark])');
        await tab.waitForTimeout(200);
        const calls = await tab.evaluate(() => window.vtCalls);
        const s = await rootState(tab);
        await tab.emulateMedia({ reducedMotion: 'no-preference' });
        return (calls === 0 && s.dark) || `${calls} transitions, ${JSON.stringify(s)}`;
    });

    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.evaluate(() => localStorage.clear());
    await tab.close();
}

await themeContext.close();

group('counter animateIn (x-ds-roll.in), below the fold');
{
    const { tab, errors } = await openHost('roll-in.html');

    await check('unseen, the face shows zeros of the same shape and the hidden text the number', async () => {
        const s = await counterState(tab, 'ct-in');
        return (s.face === '000' && s.text === '742') || JSON.stringify(s);
    });
    await check('scrolled into view, it rolls up to the number and settles', async () => {
        await watchRoll(tab, 'ct-in');
        await tab.locator('#ct-in').scrollIntoViewIfNeeded();
        await tab.waitForTimeout(700);
        const s = await counterState(tab, 'ct-in');
        const rolled = await tab.evaluate(() => window.rolled);
        return (rolled && s.face === '742' && s.columns === 0) || `${JSON.stringify(s)}, rolled ${rolled}`;
    });
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('counter re-rendered by a morph (Livewire\'s Alpine.morph), with the script');
{
    const { tab, errors } = await openHost('roll-morph.html');

    await check('Livewire started its Alpine, which carries morph', async () =>
        (await tab.evaluate(() => typeof window.Alpine?.morph === 'function')) || 'no Alpine.morph on the page');
    await check('the morph rolls the digits and settles on the new number', async () => {
        await watchRoll(tab, 'ct-morph');
        await tab.evaluate(() => window.Alpine.morph(document.getElementById('ct-morph'), window.rollNext));
        await tab.waitForTimeout(700);
        const s = await counterState(tab, 'ct-morph');
        const rolled = await tab.evaluate(() => window.rolled);
        return (rolled && s.face === '1,003' && s.text === '1,003' && s.value === '1003' && s.columns === 0) || `${JSON.stringify(s)}, rolled ${rolled}`;
    });
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('counter re-rendered by a morph in a host WITHOUT the script (the roll is an enhancement)');
{
    const { tab, errors } = await openHost('roll-morph-missing.html');

    await check('the morphed number arrives, face and hidden text, with no roll', async () => {
        if (!(await tab.evaluate(() => typeof window.Alpine?.morph === 'function'))) return 'no Alpine.morph on the page';
        await watchRoll(tab, 'ct-morph');
        await tab.evaluate(() => window.Alpine.morph(document.getElementById('ct-morph'), window.rollNext));
        await tab.waitForTimeout(200);
        const s = await counterState(tab, 'ct-morph');
        const rolled = await tab.evaluate(() => window.rolled);
        return (!rolled && s.face === '1,003' && s.text === '1,003') || `${JSON.stringify(s)}, rolled ${rolled}`;
    });
    await check('nothing in the console: a skipped roll is not an error', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('tree, code block and expandable text with no Alpine at all (the script is an enhancement)');
{
    const { tab, errors } = await openHost('lists-static.html');

    await check('the markup reached the page', async () =>
        (await tab.locator('#tr-files, #tr-nav, #cb, #et').count()) === 4 || 'a specimen was not found in the rendered page');
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await check('a file tree is one Tab stop; every link in a navigation tree is its own, closed folders skipped', async () => {
        await tab.focus('#lists-before');
        const stops = [];
        for (let i = 0; i < 8; i++) {
            await tab.keyboard.press('Tab');
            const at = await tab.evaluate(() => document.activeElement.dataset.dsTreeValue ?? document.activeElement.id);
            stops.push(at);
            if (at === 'lists-after-nav') break;
        }
        return stops.join() === 'app,Guides,Install,Upgrade,Reference,API,lists-after-nav' || stops.join();
    });
    await check('the expandable text is all there, no button', async () => {
        const r = await tab.evaluate(() => {
            const body = document.querySelector('#et [data-ds-clamp-body]');
            return { full: body.scrollHeight <= body.clientHeight + 1, toggles: [...document.querySelectorAll('[data-ds-clamp-toggle]')].filter((t) => t.offsetParent !== null).length };
        });
        return (r.full && r.toggles === 0) || JSON.stringify(r);
    });
    await check('the code block scrolls inside its limit, with no Show more', async () => {
        const r = await tab.evaluate(() => {
            const pre = document.querySelector('#cb pre');
            return { capped: pre.scrollHeight > pre.clientHeight, scrolls: getComputedStyle(pre).overflowY };
        });
        return (r.capped && r.scrolls === 'auto') || JSON.stringify(r);
    });
    await tab.close();
}

group('slider, time picker, inline edit and scroll area with no Alpine at all (native fields)');
{
    const { tab, errors } = await openHost('inputs-c-static.html');
    const sent = () => tab.evaluate(() => {
        const out = {};
        for (const [k, v] of new FormData(document.getElementById('c-form')).entries()) (out[k] ||= []).push(v);
        return out;
    });

    await check('the markup reached the page', async () =>
        (await tab.locator('#sl, #slr-low, #tp, #ie, #sa').count()) === 5 || 'a specimen was not found in the rendered page');
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await check('the sliders are native range inputs, the fill drawn where PHP put it, and post', async () => {
        const r = await tab.evaluate(() => ({
            type: document.getElementById('sl').type,
            high: document.getElementById('sl').closest('[data-ds-slider-body]').style.getPropertyValue('--ds-slider-high'),
            fill: document.querySelector('#sl').closest('[data-ds-slider-body]').querySelector('[data-ds-slider-fill]').getBoundingClientRect().width > 0,
        }));
        const p = await sent();
        return (r.type === 'range' && r.high === '0.4' && r.fill && JSON.stringify(p.volume) === '["40"]' && JSON.stringify(p['price[low]']) === '["20"]' && JSON.stringify(p['price[high]']) === '["80"]')
            || JSON.stringify({ r, p });
    });
    await check('the time picker is the browser\'s own time field, with its bounds and step, posting once', async () => {
        const r = await tab.evaluate(() => {
            const f = document.getElementById('tp');
            return { type: f.type, name: f.name, value: f.value, min: f.min, max: f.max, step: f.step, list: f.closest('[x-data]').querySelector('[data-ds-time-list]').checkVisibility() };
        });
        const p = await sent();
        return (r.type === 'time' && r.name === 'starts' && r.value === '09:30' && r.min === '08:00' && r.max === '18:00' && r.step === '1800' && !r.list && JSON.stringify(p.starts) === '["09:30"]')
            || JSON.stringify({ r, p });
    });
    await check('each inline edit is a visible, named field posting its text; the read button stays hidden', async () => {
        const r = await tab.evaluate(() => ({
            field: document.getElementById('ie').checkVisibility(),
            read: document.querySelector('[data-ds-inline-edit]:has(#ie) [data-ds-inline-read]').checkVisibility(),
            name: document.getElementById('ie').getAttribute('aria-label'),
            formButtons: [...document.querySelectorAll('[data-ds-inline-edit]:has(#ie-form) [data-ds-inline-save], [data-ds-inline-edit]:has(#ie-form) [data-ds-inline-cancel]')].map((b) => `${b.type}:${b.checkVisibility()}`).join(),
            hostButtons: document.querySelector('[data-ds-inline-edit]:has(#ie) [data-ds-inline-save]').checkVisibility(),
        }));
        const p = await sent();
        return (r.field && !r.read && r.name === 'Title' && r.formButtons === 'submit:true,reset:true' && !r.hostButtons && JSON.stringify(p.title) === '["Q3 roadmap"]')
            || JSON.stringify({ r, p });
    });
    await check('the scroll area is still a named stop, and its shadows still come from CSS', async () => {
        const r = await tab.evaluate(() => ({
            tab: document.querySelector('#sa [data-ds-scroll-viewport]').getAttribute('tabindex'),
            bottom: Number(getComputedStyle(document.querySelector('#sa [data-ds-scroll-edge="bottom"]')).opacity),
        }));
        return (r.tab === '0' && r.bottom > 0.9) || JSON.stringify(r);
    });
    await tab.close();
}

group('scroll area where CSS cannot draw the shadows (x-ds-scroll-shadows)');
{
    const { tab, errors } = await openHost('scroll-fallback.html');
    const marks = (id) => tab.evaluate((i) =>
        [...document.querySelectorAll(`#${i} [data-ds-scroll-edge][data-ds-shown]`)].map((e) => e.dataset.dsScrollEdge).join() || 'none', id);
    const scrollTo = async (to) => {
        await tab.evaluate((t) => { const v = document.querySelector('#sa [data-ds-scroll-viewport]'); v.scrollTop = t === 'end' ? v.scrollHeight : t; }, to);
        await tab.waitForTimeout(100);
    };

    await check('the script believes it has to draw them', async () =>
        (await tab.evaluate(() => CSS.supports('animation-timeline: scroll()'))) === false || 'the stub did not take');
    await check('at the top only the bottom edge is marked; midway both; at the end only the top', async () => {
        const start = await marks('sa');
        await scrollTo(60);
        const mid = await marks('sa');
        await scrollTo('end');
        const end = await marks('sa');
        return (start === 'bottom' && mid === 'top,bottom' && end === 'top') || JSON.stringify({ start, mid, end });
    });
    await check('content that fits marks nothing; content that grows is measured again', async () => {
        const before = await marks('sa-short');
        await tab.evaluate(() => { document.querySelector('#sa-short [data-ds-scroll-viewport] p').style.height = '600px'; });
        await tab.waitForTimeout(150);
        const grown = await marks('sa-short');
        return (before === 'none' && grown === 'bottom') || JSON.stringify({ before, grown });
    });
    await check('a marked edge shows', async () =>
        Number(await tab.evaluate(() => getComputedStyle(document.querySelector('#sa [data-ds-scroll-edge="top"]')).opacity)) > 0.9 || 'still transparent');
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('time picker, inline edit and slider re-rendered by a morph (Livewire\'s Alpine.morph)');
{
    const { tab, errors } = await openHost('c-morph.html');
    const state = () => tab.evaluate(() => {
        const field = document.getElementById('tp-morph');
        const root = field.closest('[x-data]');
        const ie = document.querySelector('[data-ds-inline-edit]:has(#ie-morph)');
        return {
            type: field.type, name: field.getAttribute('name'), posted: root.querySelector('[data-ds-time-value]').name, role: field.getAttribute('role'),
            read: ie.querySelector('[data-ds-inline-read]').checkVisibility(), field: document.getElementById('ie-morph').checkVisibility(), live: ie.hasAttribute('data-ds-live'),
            editing: document.getElementById('ie-morph').checkVisibility(),
        };
    });

    await check('Livewire started its Alpine, which carries morph', async () =>
        (await tab.evaluate(() => typeof window.Alpine?.morph === 'function')) || 'no Alpine.morph on the page');
    await check('before: upgraded', async () => {
        const s = await state();
        return (s.type === 'text' && s.name === null && s.posted === 'at' && s.role === 'combobox' && s.read && !s.field && s.live) || JSON.stringify(s);
    });
    await check('after a morph with new values: still upgraded, nothing flashed back to the native field', async () => {
        await tab.evaluate(() => window.Alpine.morph(document.getElementById('c-morph'), window.cMorphNext));
        await tab.waitForTimeout(200);
        const s = await state();
        return (s.type === 'text' && s.name === null && s.posted === 'at' && s.role === 'combobox' && s.read && !s.field && s.live) || JSON.stringify(s);
    });
    await check('an inline edit open when the morph lands stays open', async () => {
        await tab.click('[data-ds-inline-edit]:has(#ie-morph) [data-ds-inline-read]');
        await tab.evaluate(() => window.Alpine.morph(document.getElementById('c-morph'), window.cMorphNext));
        await tab.waitForTimeout(200);
        const s = await state();
        return (s.editing && !s.read) || JSON.stringify(s);
    });
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('command palette, sortable list and split with no Alpine at all (the script is an enhancement)');
{
    const { tab, errors } = await openHost('b12-static.html');

    await check('the markup reached the page', async () =>
        (await tab.locator('#cmd, #so, #sp').count()) === 3 || 'a specimen was not found in the rendered page');
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await check('the palettes stay closed, Ctrl+K or not', async () => {
        await tab.focus('#cmd-field');
        await tab.keyboard.press('Control+k');
        await tab.waitForTimeout(100);
        const open = await tab.evaluate(() => [...document.querySelectorAll('[data-ds-command-panel]')].some((p) => p.checkVisibility()));
        return !open || 'a palette is showing';
    });
    await check('the list posts the server\'s order, with no handles or buttons to press', async () => {
        const r = await tab.evaluate(() => ({
            order: new FormData(document.getElementById('so-form')).getAll('steps[]').join(''),
            controls: [...document.querySelectorAll('#so button')].filter((b) => b.checkVisibility()).length,
        }));
        return (r.order === 'abcd' && r.controls === 0) || JSON.stringify(r);
    });
    await check('the panes are at their sizes; the dividers are lines, not Tab stops', async () => {
        const r = await tab.evaluate(() => ({
            files: Math.round(document.getElementById('sp-files').getBoundingClientRect().width),
            console: Math.round(document.getElementById('sp-console').getBoundingClientRect().height),
            focusable: [...document.querySelectorAll('[data-ds-split-divider]')].filter((d) => d.tabIndex >= 0 && d.hasAttribute('tabindex')).length,
        }));
        return (Math.abs(r.files - 179) <= 1 && Math.abs(r.console - 102) <= 1 && r.focusable === 0) || JSON.stringify(r);
    });
    await tab.close();
}

group('sortable list, command palette and split re-rendered by a morph (Livewire\'s Alpine.morph)');
{
    const { tab, errors } = await openHost('b12-morph.html');
    const state = () => tab.evaluate(() => ({
        rows: [...document.querySelectorAll('#som [data-ds-sortable-item]')].map((r) => r.dataset.value).join(''),
        handles: [...document.querySelectorAll('#som [data-ds-sortable-handle]')].filter((h) => h.checkVisibility()).length,
        divider: document.querySelector('#spm > [data-ds-split-divider]').getAttribute('tabindex'),
        options: document.querySelectorAll('#cpm [data-ds-command-item]').length,
    }));
    const morph = async () => {
        await tab.evaluate(() => window.Alpine.morph(document.getElementById('b12-morph'), window.b12MorphNext));
        await tab.waitForTimeout(200);
    };

    await check('before: handles shown, the divider a Tab stop', async () => {
        const s = await state();
        return (s.rows === 'abc' && s.handles === 3 && s.divider === '0' && s.options === 1) || JSON.stringify(s);
    });
    await check('after a morph to the saved order: the rows in it, the handles still shown, the divider still a stop', async () => {
        await morph();
        const s = await state();
        return (s.rows === 'cab' && s.handles === 3 && s.divider === '0' && s.options === 2) || JSON.stringify(s);
    });
    await check('the list still moves from the keyboard', async () => {
        await tab.focus('#som [data-value="c"] [data-ds-sortable-handle]');
        await tab.keyboard.press('Space');
        await tab.keyboard.press('ArrowDown');
        await tab.keyboard.press('Space');
        await tab.waitForTimeout(350);
        return (await state()).rows === 'acb' || JSON.stringify(await state());
    });
    await check('the palette opens and ranks the option the morph brought', async () => {
        await tab.evaluate(() => window.dispatchEvent(new CustomEvent('open-command-palette', { detail: { name: 'morph' } })));
        await tab.waitForTimeout(300);
        await tab.keyboard.type('tw');
        await tab.waitForTimeout(50);
        const r = await tab.evaluate(() => {
            const input = document.querySelector('#cpm [data-ds-command-input]');
            return { focus: document.activeElement === input, active: document.getElementById(input.getAttribute('aria-activedescendant'))?.dataset.dsLabel };
        });
        await tab.keyboard.press('Escape');
        await tab.keyboard.press('Escape');
        return (r.focus && r.active === 'Two') || JSON.stringify(r);
    });
    await check('a morph mid-search keeps the palette open and the query typed', async () => {
        await tab.evaluate(() => window.dispatchEvent(new CustomEvent('open-command-palette', { detail: { name: 'morph' } })));
        await tab.waitForTimeout(300);
        await tab.keyboard.type('on');
        await morph();
        const r = await tab.evaluate(() => {
            const input = document.querySelector('#cpm [data-ds-command-input]');
            return { open: document.querySelector('#cpm [data-ds-command-panel]').checkVisibility(), value: input.value, focus: document.activeElement === input, active: document.getElementById(input.getAttribute('aria-activedescendant'))?.dataset.dsLabel };
        });
        await tab.keyboard.press('Escape');
        await tab.keyboard.press('Escape');
        return (r.open && r.value === 'on' && r.focus && r.active === 'One') || JSON.stringify(r);
    });
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('team switcher, swap button and user menu with no Alpine at all (the script is an enhancement)');
{
    const { tab, errors } = await openHost('b15-static.html');

    await check('the markup reached the page', async () =>
        (await tab.locator('#tsw, #tsf, #tsl, #sw-server, #um').count()) === 5 || 'a specimen was not found in the rendered page');
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await check('a team switcher with `action` is a native select and a Switch button, posting the id spoofed to PUT', async () => {
        const r = await tab.evaluate(() => {
            const root = document.getElementById('tsf');
            const form = root.querySelector('form');
            return {
                select: root.querySelector('select[data-ds-team-select]').checkVisibility(),
                trigger: root.querySelector('[data-ds-team-trigger]').checkVisibility(),
                button: [...root.querySelectorAll('button[type=submit]')].filter((b) => b.checkVisibility()).map((b) => b.textContent.trim()).join(),
                posts: Object.fromEntries(new FormData(form)),
                method: form.method,
            };
        });
        return (r.select && !r.trigger && r.button === 'Switch' && r.posts.team === '1' && r.posts._method === 'PUT' && r.method === 'post') || JSON.stringify(r);
    });
    await check('every team a link: a list of links, the current one aria-current', async () => {
        const r = {
            links: await tab.locator('#tsl nav a:visible').count(),
            current: await tab.locator('#tsl nav').getByRole('link', { name: 'Initech', exact: true }).getAttribute('aria-current'),
        };
        return (r.links === 3 && r.current === 'page') || JSON.stringify(r);
    });
    await check('a swap button shows the server\'s face, and the toggle says it is pressed', async () => {
        const r = await tab.evaluate(() => {
            const b = document.getElementById('sw-server');
            return { shown: [...b.querySelectorAll('[data-ds-swap-face]')].filter((f) => getComputedStyle(f).visibility !== 'hidden').map((f) => f.textContent.trim()).join('|'), pressed: b.getAttribute('aria-pressed') };
        });
        return (r.shown === 'Starred' && r.pressed === 'true') || JSON.stringify(r);
    });
    await check('the expanding group and the icon swap need no script', async () => {
        const r = await tab.evaluate(() => ({
            bold: document.getElementById('exp-bold').getBoundingClientRect().width,
            italic: document.getElementById('exp-italic').getBoundingClientRect().width,
            bars: getComputedStyle(document.getElementById('is-bars').children[0]).rotate,
        }));
        return (r.bold > r.italic + 20 && r.bars === '45deg') || JSON.stringify(r);
    });
    await tab.close();
}

group('team switcher and swap button re-rendered by a morph (Livewire\'s Alpine.morph)');
{
    const { tab, errors } = await openHost('b15-morph.html');
    const state = () => tab.evaluate(() => {
        const root = document.getElementById('tsm');
        const toggle = document.getElementById('swm');
        return {
            fallback: root.querySelector('[data-ds-team-fallback]').checkVisibility(),
            trigger: root.querySelector('[data-ds-team-trigger]').checkVisibility(),
            name: root.querySelector('[data-ds-team-trigger] [data-ds-team-name]').textContent.trim(),
            selected: [...root.querySelectorAll('[aria-selected=true]')].map((o) => o.dataset.value).join(),
            select: root.querySelector('[data-ds-team-select]').value,
            pressed: toggle.getAttribute('aria-pressed'),
        };
    });
    const morph = async () => {
        await tab.evaluate(() => window.Alpine.morph(document.getElementById('b15-morph'), window.b15MorphNext));
        await tab.waitForTimeout(200);
    };

    await check('before: the trigger on Acme Inc, the select hidden', async () => {
        const s = await state();
        return (!s.fallback && s.trigger && s.name === 'Acme Inc' && s.selected === '1' && s.select === '1') || JSON.stringify(s);
    });
    await check('after a morph to Globex: still the trigger, now on Globex, ticked and selected', async () => {
        await morph();
        const s = await state();
        return (!s.fallback && s.trigger && s.name === 'Globex' && s.selected === '2' && s.select === '2') || JSON.stringify(s);
    });
    await check('and it still opens and chooses from the keyboard', async () => {
        await tab.click('#tsm [data-ds-team-trigger]');
        await tab.waitForTimeout(250);
        const start = await tab.evaluate(() => document.activeElement.dataset.value);
        await tab.keyboard.press('ArrowDown');
        await tab.keyboard.press('Enter');
        await tab.waitForTimeout(250);
        const s = await state();
        return (start === '2' && s.name === 'Initech' && s.select === '3') || JSON.stringify({ start, ...s });
    });
    await check('a swap toggle still toggles after a morph', async () => {
        await tab.click('#swm');
        await tab.waitForTimeout(250);
        const s = await state();
        return s.pressed === 'true' || JSON.stringify(s);
    });
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('money, phone, shortcut and expanding search with no Alpine at all (plain fields that post)');
{
    const { tab, errors } = await openHost('b16-static.html');

    await check('the markup reached the page', async () =>
        (await tab.locator('#mi, #ph, #srch, #sc, #kbd-sc').count()) === 5 || 'a specimen was not found in the rendered page');
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await check('each posts a real value under a real name: the money as typed, the phone as two fields, the shortcut as its string', async () => {
        const sent = await tab.evaluate(() => {
            const out = {};
            for (const [k, v] of new FormData(document.getElementById('b16-form'))) out[k] = v;
            return out;
        });
        const want = { price: '1,234.50', cents: '19.99', 'phone[country]': 'GB', 'phone[number]': '', 'few[country]': 'FR', 'few[number]': '6 12 34 56 78', sc: 'mod+k', keys: '', q: '' };
        const wrong = Object.entries(want).filter(([k, v]) => sent[k] !== v);
        const extra = ['phone', 'phone_country', 'price_currency'].filter((k) => k in sent);
        return (!wrong.length && !extra.length) || JSON.stringify({ wrong, extra, sent });
    });
    await check('the visible controls are the native ones: a text field, a select and a tel field, a text field', async () => {
        const r = await tab.evaluate(() => ({
            money: document.getElementById('mi').checkVisibility() && document.getElementById('mi').inputMode,
            pattern: document.getElementById('mi').getAttribute('pattern'),
            select: document.querySelector('[data-ds-phone]:has(#ph) [data-ds-phone-select]').checkVisibility(),
            trigger: document.querySelector('[data-ds-phone]:has(#ph) [data-ds-phone-trigger]').checkVisibility(),
            tel: document.getElementById('ph').type,
            text: document.getElementById('sc').checkVisibility(),
            recorder: document.querySelector('[data-ds-shortcut-input]:has(#sc) [data-ds-shortcut-record]').checkVisibility(),
            kbd: document.getElementById('kbd-sc').textContent.replace(/\s+/g, ''),
        }));
        return (r.money === 'decimal' && r.pattern && r.select && !r.trigger && r.tel === 'tel' && r.text && !r.recorder && r.kbd === 'Control+Shift+KCtrl+Shift+K') || JSON.stringify(r);
    });
    await check('the expanding search opens on focus and closes empty, from CSS alone', async () => {
        await tab.emulateMedia({ reducedMotion: 'reduce' });
        const width = () => tab.evaluate(() => Math.round(document.getElementById('srch').getBoundingClientRect().width));
        const before = await width();
        await tab.click('#srch');
        const open = await width();
        await tab.click('#srch-after');
        const after = await width();
        return (before === 36 && open === 256 && after === 36) || JSON.stringify({ before, open, after });
    });
    await tab.close();
}

group('money, phone, shortcut and expanding search re-rendered by a morph (Livewire\'s Alpine.morph)');
{
    const { tab, errors } = await openHost('b16-morph.html');
    const state = () => tab.evaluate(() => {
        const at = (sel) => document.querySelector(sel);
        return {
            amount: at('#mim').value, amountPost: at('[data-ds-money]:has(#mim) [data-ds-money-value]').value,
            amountNames: [at('#mim').getAttribute('name'), at('[data-ds-money]:has(#mim) [data-ds-money-value]').getAttribute('name')].join(),
            phone: at('#phm').value, phonePost: at('[data-ds-phone]:has(#phm) [data-ds-phone-value]').value,
            iso: at('[data-ds-phone]:has(#phm) [data-ds-phone-iso]').textContent.trim(),
            phoneNames: [at('#phm').getAttribute('name'), at('[data-ds-phone]:has(#phm) [data-ds-phone-select]').getAttribute('name'), at('[data-ds-phone]:has(#phm) [data-ds-phone-value]').getAttribute('name')].join(),
            trigger: at('[data-ds-phone]:has(#phm) [data-ds-phone-trigger]').checkVisibility(),
            keys: at('#scm').value, recorder: at('[data-ds-shortcut-input]:has(#scm) [data-ds-shortcut-record]').checkVisibility(),
            caps: [...document.querySelectorAll('[data-ds-shortcut-input]:has(#scm) [data-ds-kbd-caps] kbd')].map((k) => k.textContent).join(' '),
        };
    });

    await check('before: each with its script, names moved to the posted values', async () => {
        const s = await state();
        return (s.amount === '10.00' && s.amountNames === ',amount' && s.iso === 'GB' && s.phonePost === '+447911123456' && s.phoneNames === ',,phone' && s.trigger && s.recorder && s.caps === 'Ctrl K') || JSON.stringify(s);
    });
    await check('after a morph to new values: the new values drawn, the names still moved', async () => {
        await tab.evaluate(() => window.Alpine.morph(document.getElementById('b16-morph'), window.b16MorphNext));
        await tab.waitForTimeout(200);
        const s = await state();
        return (s.amount === '2,500.50' && s.amountPost === '2500.50' && s.amountNames === ',amount' && s.iso === 'US' && s.phone === '(415) 555-0123' && s.phonePost === '+14155550123' && s.phoneNames === ',,phone' && s.trigger && s.keys === 'mod+shift+p' && s.recorder && s.caps === 'Ctrl Shift P') || JSON.stringify(s);
    });
    await check('and they still work: typing, recording', async () => {
        await tab.click('#mim');
        await tab.keyboard.press('End');
        await tab.keyboard.press('Backspace');
        await tab.keyboard.press('Backspace');
        await tab.keyboard.press('Backspace');
        await tab.keyboard.type('5');
        await tab.click('[data-ds-shortcut-input]:has(#scm) [data-ds-shortcut-record]');
        await tab.keyboard.press('Control+b');
        await tab.waitForTimeout(50);
        const s = await state();
        return (s.amount === '25,005.00' && s.amountPost === '25005.00' && s.keys === 'mod+b') || JSON.stringify(s);
    });
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('mention input, colour picker and slider histogram with no Alpine (native fields that post; the include present)');
{
    const { tab, errors } = await openHost('b17-static.html');

    await check('the markup reached the page', async () =>
        (await tab.locator('#mn, #col, #col-presets, #hs-low, #hs-one').count()) === 5 || 'a specimen was not found in the rendered page');
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await check('each posts a real value under a real name: the text and the server\'s ids, the native colour, the thumbs', async () => {
        const sent = await tab.evaluate(() => [...new FormData(document.getElementById('b17-form'))]);
        const all = (k) => sent.filter(([n]) => n === k).map(([, v]) => v).join('|');
        const r = {
            body: all('body'), ids: all('body_mentions[]'), brand: all('brand'), tag: all('tag'), volume: all('volume'),
            price: sent.filter(([n]) => n.startsWith('price')).map(([n, v]) => `${n}=${v}`).join(),
            unnamed: sent.filter(([n]) => n === '' || n.includes('preset') || n.includes('number')).length,
        };
        return (r.body === 'Thanks @Ade Okafor' && r.ids === '9' && r.brand === '#336699' && r.tag === '#008080' && r.volume === '40' && r.price.includes('=50') && r.price.includes('=200') && r.unnamed === 0) || JSON.stringify(r);
    });
    await check('the visible controls are the native ones: a plain textarea, a colour input, radios; the number fields hidden', async () => {
        const r = await tab.evaluate(() => ({
            role: document.getElementById('mn').getAttribute('role'),
            list: document.querySelector('[data-ds-mention]:has(#mn) [data-ds-mention-panel]').checkVisibility(),
            native: document.querySelector('[data-ds-colour]:has(#col) [data-ds-colour-native]').checkVisibility(),
            swatch: document.querySelector('[data-ds-colour]:has(#col) [data-ds-colour-trigger]').checkVisibility(),
            radios: document.querySelectorAll('#col-presets input[type=radio]').length,
            numbers: document.querySelector('[data-ds-slider]:has(#hs-low) [data-ds-slider-numbers]').checkVisibility(),
            lit: [...document.querySelectorAll('[data-ds-slider]:has(#hs-low) [data-ds-slider-bar]')].map((b) => (b.hasAttribute('data-ds-in') ? 1 : 0)).join('').slice(0, 10),
            count: document.querySelector('[data-ds-slider]:has(#hs-low) [data-ds-slider-count]').textContent.trim(),
        }));
        return (r.role === null && !r.list && r.native && !r.swatch && r.radios === 3 && !r.numbers && r.lit === '0011111111' && r.count === '19 stays') || JSON.stringify(r);
    });
    await check('the native colour input and the text field copy into each other', async () => {
        await tab.fill('#col', '#00ff00');
        const native = await tab.evaluate(() => document.querySelector('[data-ds-colour]:has(#col) [data-ds-colour-native]').value);
        return native === '#00ff00' || native;
    });
    await tab.close();
}

group('mention input, colour picker and slider histogram re-rendered by a morph (Livewire\'s Alpine.morph)');
{
    const { tab, errors } = await openHost('b17-morph.html');
    const state = () => tab.evaluate(() => {
        const at = (sel) => document.querySelector(sel);
        return {
            text: at('#mnm').value, role: at('#mnm').getAttribute('role'),
            ids: [...document.querySelectorAll('[data-ds-mention]:has(#mnm) [data-ds-mention-ids] input')].map((n) => n.value + (n.disabled ? '-' : '')).join(),
            colour: at('#cpm').value, posted: at('[data-ds-colour]:has(#cpm) [data-ds-colour-value]').value,
            names: [at('[data-ds-colour]:has(#cpm) [data-ds-colour-native]').getAttribute('name'), at('[data-ds-colour]:has(#cpm) [data-ds-colour-value]').getAttribute('name')].join(),
            swatch: at('[data-ds-colour]:has(#cpm) [data-ds-colour-trigger]').checkVisibility(),
            thumbs: [...document.querySelectorAll('[data-ds-slider]:has(#hsm-low) input[type=range]')].map((n) => n.value).join('-'),
            lit: [...document.querySelectorAll('[data-ds-slider]:has(#hsm-low) [data-ds-slider-bar]')].map((b) => (b.hasAttribute('data-ds-in') ? 1 : 0)).join(''),
            count: at('[data-ds-slider]:has(#hsm-low) [data-ds-slider-count]').textContent.trim(),
            numbers: at('[data-ds-slider]:has(#hsm-low) [data-ds-slider-numbers]').checkVisibility(),
            low: at('#hsm-low-number').value,
        };
    });

    await check('before: each with its script, the colour\'s name moved to the posted value, the number fields shown', async () => {
        const s = await state();
        return (s.role === 'combobox' && s.ids === '7' && s.posted === '#336699' && s.names === ',tint' && s.swatch && s.thumbs === '20-60' && s.lit === '0100' && s.count === '5' && s.numbers && s.low === '20') || JSON.stringify(s);
    });
    await check('after a morph to new values: drawn, the names still moved, the number fields still shown', async () => {
        await tab.evaluate(() => window.Alpine.morph(document.getElementById('b17-morph'), window.b17MorphNext));
        await tab.waitForTimeout(200);
        const s = await state();
        return (s.text === 'Ask @Omar Malik' && s.role === 'combobox' && s.ids === '8' && s.colour === '#ff0000' && s.posted === '#ff0000' && s.names === ',tint' && s.swatch && s.thumbs === '0-40' && s.lit === '1100' && s.count === '9' && s.numbers && s.low === '0') || JSON.stringify(s);
    });
    await check('and they still work: a mention, a typed colour, a thumb moved', async () => {
        await tab.click('#mnm');
        await tab.keyboard.press('End');
        await tab.keyboard.type(' @ma');
        await tab.keyboard.press('Enter');
        await tab.click('#cpm');
        await tab.keyboard.press('Control+A');
        await tab.keyboard.type('#0000ff');
        await tab.focus('#hsm-high');
        await tab.keyboard.press('End');
        await tab.waitForTimeout(50);
        const s = await state();
        return (s.text === 'Ask @Omar Malik @Maya Patel ' && s.ids === '8,7' && s.posted === '#0000ff' && s.thumbs === '0-100' && s.lit === '1111' && s.count === '11') || JSON.stringify(s);
    });
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('batch 21 re-rendered by a morph (Livewire\'s Alpine.morph, keyed by wire:key)');
{
    const { tab, errors } = await openHost('b21-morph.html');
    const morph = () => tab.evaluate(() => window.Alpine.morph(document.getElementById('b21-morph'), window.b21MorphNext, {
        key: (el) => (typeof el.hasAttribute === 'function' && el.hasAttribute('wire:key') ? el.getAttribute('wire:key') : el.id || undefined),
    }));

    await check('the host loads Globex\'s children on `expand`: the rows arrive open, counted, the tab stop kept', async () => {
        await tab.focus('#b21m-globex');
        await tab.keyboard.press('ArrowRight');
        await morph();
        await tab.waitForTimeout(100);
        const s = await tab.evaluate(() => ({
            open: document.getElementById('b21m-globex').getAttribute('aria-expanded'),
            kids: ['b21m-globex-1', 'b21m-globex-2'].map((i) => { const r = document.getElementById(i); return `${r.checkVisibility()}:${r.getAttribute('aria-posinset')}/${r.getAttribute('aria-setsize')}`; }).join(),
            stops: [...document.querySelectorAll('#b21m-tg tr[tabindex="0"]')].length,
        }));
        await tab.keyboard.press('ArrowDown');
        const next = await tab.evaluate(() => document.activeElement.id);
        return (s.open === 'true' && s.kids === 'true:1/2,true:2/2' && s.stops === 1 && next === 'b21m-globex-1') || JSON.stringify({ ...s, next });
    });
    await check('the presence stack: Sam fades out as a ghost, then goes; the change is announced', async () => {
        const s = await tab.evaluate(() => {
            const ghost = document.querySelector('#b21m-ps [data-ds-ghost]');
            return { ghost: ghost?.dataset.dsPresencePerson, leaving: ghost?.hasAttribute('data-ds-leaving'), hidden: ghost?.getAttribute('aria-hidden'), inert: ghost?.inert, said: document.querySelector('#b21m-ps [data-ds-presence-live]').textContent };
        });
        await tab.waitForTimeout(500);
        const after = await tab.evaluate(() => [...document.querySelectorAll('#b21m-ps [data-ds-presence-person]')].map((f) => f.dataset.dsPresencePerson).join());
        return (s.ghost === 'Sam Lee' && s.leaving && s.hidden === 'true' && s.inert && s.said === 'Kim Ito joined. Sam Lee left' && after === 'Maya Patel,Ola Nordmann,Kim Ito') || JSON.stringify({ ...s, after });
    });
    await check('the ticker and the stat tile with `roll` settle on the new figures', async () => {
        const s = await tab.evaluate(() => ({
            ticker: document.querySelector('#b21m-mt [data-ds-counter-text]').textContent,
            tile: document.querySelector('#b21m-st [data-ds-counter-text]')?.textContent,
        }));
        return (s.ticker === '250' && s.tile === '2,500') || JSON.stringify(s);
    });
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('batch 23 re-rendered by a morph (Livewire\'s Alpine.morph): the reader\'s choices stand');
{
    const { tab, errors } = await openHost('b23-morph.html');
    const morph = () => tab.evaluate(() => window.Alpine.morph(document.getElementById('b23-morph'), window.b23MorphNext, {
        key: (el) => (typeof el.hasAttribute === 'function' && el.hasAttribute('wire:key') ? el.getAttribute('wire:key') : el.id || undefined),
    }));
    // The reader opens B (closed while running) and the tool call; A is left alone.
    await tab.click('#b23m-b > details > summary');
    await tab.click('#b23m-c > summary');
    await tab.waitForTimeout(50);
    await morph();
    await tab.waitForTimeout(100);
    const s = await tab.evaluate(() => ({
        a: document.querySelector('#b23m-a details').open,
        b: document.querySelector('#b23m-b details').open,
        c: document.getElementById('b23m-c').open,
        said: document.querySelector('#b23m-a > [role=status]').textContent.trim(),
        rows: ['b23m-r1', 'b23m-r2', 'b23m-r3'].map((id) => (document.getElementById(id)?.checkVisibility() ? 1 : 0)).join(''),
        fold: document.querySelector('#b23m-tl [data-ds-agent-fold] summary')?.innerText.trim(),
    }));
    await check('done: the block nobody touched collapses, and its status region says so', async () =>
        (!s.a && s.said === 'Thought for 5 seconds') || JSON.stringify(s));
    await check('done: the block the reader opened by hand stays open', async () => s.b || JSON.stringify(s));
    await check('a tool call the reader opened stays open over a render that has it closed', async () => s.c || JSON.stringify(s));
    await check('the new row arrives, and the fold counts the rows it now hides', async () =>
        (s.rows === '001' && s.fold === 'Show 2 earlier steps') || JSON.stringify(s));
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('batch 23 with no script at all, then with Alpine and no include: every disclosure still opens');
for (const host of ['b23-nojs.html', 'b23-missing.html']) {
    const { tab, errors } = await openHost(host);
    await check(`${host}: a tool call, the fold and a collapsed row open natively; the compact plan shows one step`, async () => {
        await tab.click('#b23-tc > summary');
        await tab.click('#b23-tl [data-ds-agent-fold] summary');
        await tab.click('#b23-r2 summary');
        await tab.waitForTimeout(50);
        const s = await tab.evaluate(() => ({
            call: document.getElementById('b23-tc').open,
            rows: ['b23-r1', 'b23-r2', 'b23-r3', 'b23-r4'].map((id) => (document.getElementById(id).checkVisibility() ? 1 : 0)).join(''),
            row: document.querySelector('#b23-r2 details').open,
            compact: [...document.querySelectorAll('#b23-apc li')].filter((li) => li.checkVisibility()).length,
            waiting: document.getElementById('b23-tw').open,
        }));
        return (s.call && s.rows === '1111' && s.row && s.compact === 1 && s.waiting) || JSON.stringify(s);
    });
    await check(`${host}: nothing in the console`, async () => !errors.length || errors.join(' | '));
    await tab.close();
}

group('batch 24 with no script at all, then with Alpine and no include: forms post, links link, disclosures open');
for (const host of ['b24-nojs.html', 'b24-missing.html']) {
    const { tab, errors } = await openHost(host);
    await check(`${host}: a suggestion posts its prompt, and one with for leaves the field alone`, async () => {
        await tab.click('#b24-spp button');
        await tab.click('#b24-sp button:has-text("Draft")');
        await tab.waitForTimeout(50);
        const s = await tab.evaluate(() => [window.b24SpPosted, document.getElementById('b24-box').value]);
        return (JSON.stringify(s[0]) === '["prompt=Posted"]' && s[1] === 'Old text') || JSON.stringify(s);
    });
    await check(`${host}: feedback with an action posts the thumb; the citation is a link with no card; the stats open natively`, async () => {
        await tab.click('#b24-rfa [data-ds-feedback-choice="up"]');
        await tab.click('#b24-gs summary');
        await tab.waitForTimeout(50);
        const s = await tab.evaluate(() => ({
            posted: window.b24FbPosted,
            href: document.querySelector('#b24 [data-ds-citation] a[aria-label]').getAttribute('href'),
            card: document.querySelector('#b24 [data-ds-citation] [data-ds-hover-card-panel]').checkVisibility(),
            stats: document.querySelector('#b24-gs details').open && document.querySelector('#b24-gs details > div').checkVisibility(),
        }));
        return (JSON.stringify(s.posted) === '["feedback=up"]' && s.href === '#b24-src-1' && !s.card && s.stats) || JSON.stringify(s);
    });
    await check(`${host}: Enter in the key field still saves, never Remove`, async () => {
        await tab.fill('#b24-key', 'sk-new');
        await tab.press('#b24-key', 'Enter');
        await tab.waitForTimeout(50);
        const sent = await tab.evaluate(() => window.b24KeySent);
        return (sent?.includes('intent=save') && sent.includes('api_key=sk-new')) || JSON.stringify(sent);
    });
    if (host === 'b24-nojs.html') {
        await check(`${host}: nothing in the console`, async () => !errors.length || errors.join(' | '));
    } else {
        await check(`${host}: the console names the missing include once, for every behaviour, and says nothing else`, async () =>
            saysMissingOnce(errors, ['dsFeedback', 'dsToolbar', 'dsClipboard', 'dsHoverCard', 'dsPassword', 'dsConfirm']));
    }
    await tab.close();
}

group('batch 30B: what posts, with the script');
{
    const { tab } = await openHost('b30p.html');
    await tab.waitForTimeout(300);
    await check('with the script: the otp boxes show and take required, the one field is hidden and posts what they hold', async () => {
        const s = await tab.evaluate(() => {
            const field = document.getElementById('b30-otp');
            const box = document.getElementById('b30-otp-1');
            return { field: field.checkVisibility(), fieldRequired: field.type !== 'hidden', box: box.checkVisibility(), boxRequired: box.required, boxDisabled: box.disabled };
        });
        await tab.focus('#b30-otp-1');
        await tab.keyboard.type('1234');
        const posted = await tab.evaluate(() => new FormData(document.getElementById('b30-post')).getAll('code'));
        return (!s.field && !s.fieldRequired && s.box && s.boxRequired && !s.boxDisabled && JSON.stringify(posted) === '["1234"]') || JSON.stringify({ ...s, posted });
    });

    await check('with the script: tags and the combobox post only through their own inputs', async () => {
        const f = await tab.evaluate(() => { const d = new FormData(document.getElementById('b30-post')); return { text: d.has('emails_text'), owner: d.getAll('owner'), labels: d.getAll('labels[]'), native: document.querySelector('#b30-post select[name="owner"]').checkVisibility() }; });
        return (!f.text && JSON.stringify(f.owner) === '["a"]' && JSON.stringify(f.labels) === '["x"]' && !f.native) || JSON.stringify(f);
    });

    await check('confirm button: a loading confirm whose form is invalid is not left busy', async () => {
        await tab.click('#b30-busy-form [data-ds-confirm-trigger]');
        await tab.waitForTimeout(100);
        await tab.click('#b30-busy');
        await tab.waitForTimeout(100);
        const s = await tab.evaluate(() => ({ busy: document.getElementById('b30-busy').getAttribute('aria-busy'), shown: document.getElementById('b30-busy').checkVisibility() }));
        return (s.busy === null && s.shown) || JSON.stringify(s);
    });

    await tab.close();
}

group('batch 30B with JavaScript off');
{
    const noJs = await browser.newContext({ viewport: { width: 1200, height: 1000 }, javaScriptEnabled: false });
    await noJs.route(`${ORIGIN}/**`, serveHostPage);
    const tab = await noJs.newPage();
    await tab.goto(`${ORIGIN}/b30b-nojs.html`, { waitUntil: 'load' });

    await check('checkbox group: no all box; each box posts as it is checked; a mixed box shows unchecked', async () => {
        const s = await tab.evaluate(() => ({
            all: document.querySelector('#b30-cg [data-ds-check-all]').checkVisibility(),
            posted: new FormData(document.getElementById('b30-cg-form')).getAll('scopes[]'),
            mixed: document.getElementById('b30-ind').matches(':indeterminate'),
        }));
        return (!s.all && JSON.stringify(s.posted) === '["read"]' && !s.mixed) || JSON.stringify(s);
    });

    await check('otp: one text field takes the code and posts it, and required holds the form; the boxes are not drawn', async () => {
        const empty = await tab.evaluate(() => document.getElementById('b30-otp').checkValidity());
        await tab.fill('#b30-otp', '4821');
        const s = await tab.evaluate(() => ({
            boxes: document.getElementById('b30-otp-1').checkVisibility(),
            valid: document.getElementById('b30-otp').checkValidity(),
            posted: new FormData(document.getElementById('b30-post')).getAll('code'),
            autocomplete: document.getElementById('b30-otp').autocomplete,
        }));
        return (empty === false && !s.boxes && s.valid && JSON.stringify(s.posted) === '["4821"]' && s.autocomplete === 'one-time-code') || JSON.stringify({ empty, ...s });
    });

    await check('tags: what is typed posts as emails_text beside the chips', async () => {
        await tab.fill('#b30-tags', 'bo@example.com, cy@example.com');
        const f = await tab.evaluate(() => { const d = new FormData(document.getElementById('b30-post')); return { tags: d.getAll('emails[]'), text: d.get('emails_text') }; });
        return (JSON.stringify(f.tags) === '["ada@example.com"]' && f.text === 'bo@example.com, cy@example.com') || JSON.stringify(f);
    });

    await check('combobox: a native select posts the reader\'s choice, single and multiple; the filter field is not drawn', async () => {
        await tab.selectOption('#b30-post select[name="owner"]', 'b');
        await tab.selectOption('#b30-post select[name="labels[]"]', ['x', 'y']);
        const f = await tab.evaluate(() => {
            const d = new FormData(document.getElementById('b30-post'));
            return { owner: d.getAll('owner'), labels: d.getAll('labels[]'), field: document.getElementById('b30-cb').checkVisibility() };
        });
        return (JSON.stringify(f.owner) === '["b"]' && JSON.stringify(f.labels) === '["x","y"]' && !f.field) || JSON.stringify(f);
    });

    await check('colour picker: with no colour it posts what is typed, not the picker\'s #000000', async () => {
        const before = await tab.evaluate(() => new FormData(document.getElementById('b30-post')).getAll('brand'));
        await tab.fill('#b30-col', '#3366cc');
        const after = await tab.evaluate(() => new FormData(document.getElementById('b30-post')).getAll('brand'));
        return (JSON.stringify(before) === '[""]' && JSON.stringify(after) === '["#3366cc"]') || JSON.stringify({ before, after });
    });

    await check('confirm button with confirmField: the button at rest submits, without the field', async () => {
        const [request] = await Promise.all([
            tab.waitForRequest((r) => r.url().includes('/b30-post'), { timeout: 5000 }).catch(() => null),
            tab.click('#b30-post [data-ds-confirm-trigger]'),
        ]);
        const url = request ? new URL(request.url()) : null;
        return (url && !url.searchParams.has('confirmed') && url.searchParams.get('code') === '4821') || (url ? url.search : 'no request');
    });
    await noJs.close();
}

group('batch 25 with JavaScript off: every part is a plain, working page');
{
    const noJs = await browser.newContext({ viewport: { width: 1200, height: 1000 }, javaScriptEnabled: false });
    await noJs.route(`${ORIGIN}/**`, serveHostPage);
    const tab = await noJs.newPage();
    await tab.goto(`${ORIGIN}/b25-nojs.html`, { waitUntil: 'load' });
    const s = await tab.evaluate(() => {
        const v = (q) => document.querySelector(q)?.checkVisibility({ visibilityProperty: true }) ?? null;
        return {
            saveBar: v('#b25-sb') && v('#b25-sb button[type="submit"]') && v('#b25-sb button[type="reset"]') && !document.getElementById('b25-sb').hasAttribute('data-ds-save-bar'),
            bulk: v('#b25-bar') && v('#b25-archive'),
            clear: v('#b25-bar [data-ds-selection-clear]'),
            all: v('#b25-tbl [data-ds-select-all-wrap]'),
            rows: [...document.querySelectorAll('#b25-tbl [data-ds-select-row]')].filter((x) => x.checkVisibility()).length,
            items: v('#b25-tn > div nav'),
            menu: v('#b25-tn button[aria-haspopup="dialog"]'),
            drawer: v('#b25-tn [role="dialog"]'),
            link: document.querySelector('#b25-nl a[data-ds-notification-link]')?.getAttribute('href'),
            more: v('#b25-phn a[href="#b25-export"]:not([role])'),
        };
    });
    await check('the save bar is a row of Save and Discard; the bulk actions show, Clear and the select-all box do not; the boxes are there', async () =>
        (s.saveBar && s.bulk && !s.clear && !s.all && s.rows === 4) || JSON.stringify(s));
    await check('the top nav\'s items stay, wrapping, with no menu button or drawer; the page header\'s actions stay buttons; a notification is a link', async () =>
        (s.items && !s.menu && !s.drawer && s.more && s.link === '#b25-n7') || JSON.stringify(s));
    await check('the top nav\'s disclosure opens natively', async () => {
        await tab.click('#b25-tnw summary');
        const open = await tab.evaluate(() => document.querySelector('#b25-tnw details').open && document.querySelector('#b25-tnw [data-ds-top-nav-panel]').checkVisibility());
        return open || 'did not open';
    });
    await tab.close();
    await noJs.close();
}

group('batch 30B with Alpine and no include: a hold button is inert');
{
    const { tab } = await openHost('b30b-missing.html');
    await check('a host @click on a hold button does not run on one click when the script is missing', async () => {
        const s = await tab.evaluate(() => ({ disabled: document.getElementById('b30-hold').disabled, faded: getComputedStyle(document.getElementById('b30-hold')).opacity }));
        await tab.click('#b30-hold', { force: true });
        const held = await tab.evaluate(() => window.b30Held ?? 0);
        return (s.disabled && s.faded === '1' && held === 0) || JSON.stringify({ ...s, held });
    });
    await tab.close();
}

group('batch 25 with Alpine and no include: the inline parts work, the rest says what is missing');
{
    const { tab, errors } = await openHost('b25-missing.html');
    await check('the top nav still collapses into its drawer, and the disclosure still closes on Escape', async () => {
        await tab.click('#b25-tn button[aria-haspopup="dialog"]');
        await tab.waitForTimeout(450);
        const drawer = await tab.evaluate(() => document.querySelector('#b25-tn [role="dialog"]').checkVisibility());
        await tab.keyboard.press('Escape');
        await tab.waitForTimeout(450);
        await tab.click('#b25-tnw summary');
        await tab.focus('#b25-tnw [data-ds-top-nav-panel] a');
        await tab.keyboard.press('Escape');
        const closed = await tab.evaluate(() => !document.querySelector('#b25-tnw details').open);
        return (drawer && closed) || JSON.stringify({ drawer, closed });
    });
    await check('the console names the missing include once, for every behaviour, and says nothing else', async () =>
        saysMissingOnce(errors, ['dsSaveBar', 'dsRowSelect', 'dsSelectionBar', 'dsEmit']));
    await tab.close();
}

group('batch 22 with no script at all: links, the browser\'s own player, no dictation');
{
    const { tab } = await openHost('b22-nojs.html');
    const s = await tab.evaluate(() => ({
        tiles: [...document.querySelectorAll('#b22-pg li:not([hidden]) a[href]')].length,
        lightbox: document.querySelector('#b22-pg [data-ds-lightbox-layer]').checkVisibility(),
        native: document.querySelector('#b22-ap audio[controls]')?.checkVisibility(),
        ui: document.querySelector('#b22-ap [data-ds-audio-ui]').checkVisibility(),
        cueButtons: [...document.querySelectorAll('#b22-ap [data-ds-audio-cue] button')].some((b) => b.checkVisibility()),
        cueTimes: document.querySelector('#b22-ap [data-ds-audio-cue] span').checkVisibility(),
        dictation: document.querySelector('#b22-dict').checkVisibility(),
        card: document.querySelector('#b22-lp a[href="https://example.com/post"]')?.checkVisibility(),
        dismiss: document.querySelector('#b22-lp [data-ds-dismiss]').checkVisibility({ visibilityProperty: true }),
    }));
    await check('the tiles are links, the lightbox stays shut, the audio is the browser\'s player with the transcript as text', async () =>
        (s.tiles === 4 && !s.lightbox && s.native && !s.ui && !s.cueButtons && s.cueTimes) || JSON.stringify(s));
    await check('no dictation button at all; the link card is a link, with no ✕', async () => (!s.dictation && s.card && !s.dismiss) || JSON.stringify(s));
    await tab.close();
}

group('batch 22 with Alpine and no include: the same, and a tile still goes to its photo');
{
    const { tab, errors } = await openHost('b22-missing.html');
    await check('the audio is the browser\'s player; no dictation button', async () => {
        const s = await tab.evaluate(() => ({
            native: document.querySelector('#b22-ap audio').hasAttribute('controls'),
            dictation: document.querySelector('#b22-dict').checkVisibility(),
        }));
        return (s.native && !s.dictation) || JSON.stringify(s);
    });
    await check('a tile is followed to its full photo', async () => {
        await Promise.all([tab.waitForURL(/_media\/harbour\.svg$/, { timeout: 5000 }), tab.click('#b22-pg li:first-child a')]);
        return true;
    });
    await check('the console names the missing include once, for every behaviour, and says nothing else', async () =>
        saysMissingOnce(errors, ['dsLightbox', 'dsAudio', 'dsDictation']));
    await tab.close();
}

group('JSON viewer, presence stack and ticker with Alpine and no include (each is an enhancement)');
{
    const { tab, errors } = await openHost('b21-missing.html');
    await check('nothing in the console', async () => !errors.length || errors.join(' | '));
    await check('the viewer\'s nodes still open and close, natively; Expand all stays hidden', async () => {
        await tab.click('#b21n-jv details[data-ds-json-path=\'["a"]\'] > summary');
        const s = await tab.evaluate(() => ({
            open: document.querySelector('#b21n-jv details[data-ds-json-path=\'["a"]\']').open,
            expandAll: document.querySelector('#b21n-jv [data-ds-json-expand]').checkVisibility(),
        }));
        return (s.open && !s.expandAll) || JSON.stringify(s);
    });
    await check('the stack shows its face; the marquee still has its pause button', async () => {
        const s = await tab.evaluate(() => ({
            faces: document.querySelectorAll('#b21n-ps [data-ds-presence-person]').length,
            pause: document.querySelector('#b21n-mt [data-ds-ticker-pause]').checkVisibility(),
        }));
        return (s.faces === 1 && s.pause) || JSON.stringify(s);
    });
    await tab.close();
}

group('tree table with Alpine and no include: every row shows, the toggles do not');
{
    const { tab, errors } = await openHost('tg-missing.html');
    await check('the rows under closed rows show, and no chevron is drawn', async () => {
        await tab.waitForFunction(() => document.querySelector('#b21-tg [data-ds-missing]') || document.querySelector('#b21-tg')?.hasAttribute('data-ds-missing'));
        const s = await tab.evaluate(() => ({
            rows: [...document.querySelectorAll('#b21-tg tr[data-ds-treegrid-row]')].filter((r) => r.checkVisibility()).length,
            all: document.querySelectorAll('#b21-tg tr[data-ds-treegrid-row]').length,
            toggles: [...document.querySelectorAll('#b21-tg [data-ds-treegrid-toggle]')].filter((t) => getComputedStyle(t).visibility === 'visible').length,
        }));
        return (s.rows === s.all && s.all > 3 && s.toggles === 0) || JSON.stringify(s);
    });
    await check('the console names the missing include once, and says nothing else', async () => saysMissingOnce(errors, ['dsTreegrid']));
    await tab.close();
}

group('tree table with JavaScript off: every row shows, the toggles do not');
{
    const noJs = await browser.newContext({ viewport: { width: 1200, height: 1000 }, javaScriptEnabled: false });
    await noJs.route(`${ORIGIN}/**`, serveHostPage);
    const tab = await noJs.newPage();
    await tab.goto(`${ORIGIN}/b21-nojs.html`, { waitUntil: 'load' });
    await check('the rows under closed rows show, and no chevron is drawn', async () => {
        const s = await tab.evaluate(() => ({
            rows: [...document.querySelectorAll('#b21-tg tr[data-ds-treegrid-row]')].filter((r) => r.checkVisibility()).length,
            toggles: [...document.querySelectorAll('#b21-tg [data-ds-treegrid-toggle]')].filter((t) => getComputedStyle(t).visibility === 'visible').length,
        }));
        return (s.rows === 6 && s.toggles === 0) || JSON.stringify(s);
    });
    await tab.close();
    await noJs.close();
}

group('a host WITHOUT the script');
{
    const { tab, errors, uncaught } = await openHost('missing.html');

    await check('the console names the missing include, not just the missing name, once', async () => saysMissingOnce(errors, ['dsClipboard']));
    await check('as an uncaught error, so an error tracker sees it', async () =>
        uncaught.some((e) => e.includes('dsClipboard is not registered'))
        || `uncaught: ${uncaught.join(' | ') || 'nothing'}`);
    await tab.close();
}

group('blocks (how a block\'s components work together; each component has its own checks above)');
{
    await check('every state of every block loads with no error or warning', async () => {
        const bad = [];
        for (const [slug, block] of Object.entries(blocks)) {
            for (const state of Object.keys(block.states)) {
                const { tab, errors } = await openHost(`block-${slug}-${state}.html`);
                if (errors.length) bad.push(`${slug}/${state}: ${errors.join(' | ')}`);
                await tab.close();
            }
        }
        return !bad.length || bad.join('; ');
    });

    {
        const { tab } = await openHost('block-sign-up-errors.html');
        await check('sign up: the error summary has focus on arrival, and its link puts focus in the field', async () => {
            const first = await tab.evaluate(() => document.activeElement?.contains(document.querySelector('a[href="#name"]')) ?? false);
            await tab.click('a[href="#email"]');
            await tab.waitForTimeout(150);
            const then = await tab.evaluate(() => document.activeElement?.id);
            return (first && then === 'email') || JSON.stringify({ first, then });
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-multi-step-form-team.html');
        await check('multi-step form: arriving from another step, focus is on the step heading', async () => {
            const s = await tab.evaluate(() => ({ id: document.activeElement?.id, text: document.activeElement?.textContent.trim() }));
            return (s.id === 'step-heading' && s.text === 'Step 2 of 4: Team') || JSON.stringify(s);
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-two-factor-setup-codes.html');
        await check('two-factor setup: Finish waits for "I have saved these codes"', async () => {
            const finish = () => tab.evaluate(() => [...document.querySelectorAll('button[type="submit"]')].find((b) => b.textContent.trim() === 'Finish').disabled);
            const before = await finish();
            await tab.check('input[name="saved"]');
            await tab.waitForTimeout(100);
            const after = await finish();
            return (before === true && after === false) || JSON.stringify({ before, after });
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-every-input-sheet.html');
        const bar = () => tab.evaluate(() => {
            const b = document.querySelector('#every-input [data-ds-save-bar-status]').closest('[role="region"]');
            return { floating: b.dataset.dsSaveBar, dirty: b.hasAttribute('data-ds-dirty'), shown: b.checkVisibility({ visibilityProperty: true }) };
        });
        // The bar's slide, run to its end: a wait for the transition itself,
        // not a number of milliseconds a loaded machine can overrun.
        const barAtRest = () => tab.evaluate(async () => {
            const b = document.querySelector('#every-input [data-ds-save-bar-status]').closest('[role="region"]');
            await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
            await Promise.race([Promise.all(b.getAnimations({ subtree: true }).filter((a) => a.effect?.getComputedTiming().endTime !== Infinity).map((a) => a.finished.catch(() => {}))), new Promise((r) => setTimeout(r, 5000))]);
        });
        await check('every input type: with every control started, the form is still clean and the save bar out of sight', async () => {
            // A long page of components: wait until Alpine has started every
            // one of them, then for the bar to come to rest.
            await tab.waitForFunction(() => document.querySelector('form#every-input [data-ds-save-bar="floating"]')
                && [...document.querySelectorAll('[x-data]')].every((el) => el._x_dataStack), null, { timeout: 10000 }).catch(() => {});
            // A control from a part fetched after the page loaded starts late,
            // and the bar takes its baseline again a few frames after that
            // (ds-started): give it those frames, then judge.
            await tab.waitForFunction(() => !document.querySelector('#every-input [data-ds-save-bar-status]').closest('[role="region"]').hasAttribute('data-ds-dirty'), null, { timeout: 3000 }).catch(() => {});
            await barAtRest();
            const s = await bar();
            return (s.floating === 'floating' && !s.dirty && !s.shown) || JSON.stringify(s);
        });
        await check('every input type: a change brings the save bar up', async () => {
            await tab.fill('input[name="workspace"]', 'Tidewater Ferries Ltd');
            await tab.waitForFunction(() => document.querySelector('#every-input [data-ds-save-bar-status]').closest('[role="region"]').hasAttribute('data-ds-dirty'), null, { timeout: 5000 }).catch(() => {});
            await barAtRest();
            const s = await bar();
            return (s.floating === 'floating' && s.dirty && s.shown) || JSON.stringify(s);
        });
        await tab.close();
    }

    // The shells: a page in the sidebar shell holds the drawer, the palette
    // and the bell at once, so these are checked there, as an app has them.
    const focused = (tab) => tab.evaluate(() => {
        const el = document.activeElement;
        return el?.getAttribute('aria-label') || el?.id || el?.tagName;
    });
    const shown = (tab, selector) => tab.locator(selector).isVisible();
    const press = (tab, selector) => tab.locator(selector).locator('visible=true').first().click();

    {
        const { tab } = await openHost('block-app-shell-sidebar-home.html');
        await tab.setViewportSize({ width: 390, height: 844 });
        // Going narrow slides the rail out before it is hidden: wait for the
        // slide (longer under load) rather than a fixed beat.
        await tab.waitForFunction(() => !document.querySelector('#sidebar').checkVisibility({ visibilityProperty: true }), null, { timeout: 2000 }).catch(() => {});
        const drawer = () => tab.evaluate(() => {
            const panel = document.querySelector('#sidebar');
            return {
                shown: panel.checkVisibility({ visibilityProperty: true }),
                role: panel.getAttribute('role'),
                name: document.getElementById(panel.getAttribute('aria-labelledby') ?? 'none')?.textContent.trim(),
                inside: panel.contains(document.activeElement),
                links: panel.querySelectorAll('nav[aria-label="Primary"] a[href]').length,
                labels: [...panel.querySelectorAll('nav a span.truncate')].filter((l) => l.checkVisibility()).length,
                expanded: document.querySelector('button[aria-label="Menu"]').getAttribute('aria-expanded'),
                navs: document.querySelectorAll('nav[aria-label="Primary"]').length,
                locked: document.body.classList.contains('overflow-hidden'),
            };
        });
        await check('sidebar shell on a phone: the sidebar is off-canvas, unreachable, and the only nav', async () => {
            const s = await drawer();
            return (!s.shown && s.role === null && s.expanded === 'false' && s.navs === 1) || JSON.stringify(s);
        });
        await check('sidebar shell on a phone: the menu button opens the same sidebar as a dialog, focus inside it', async () => {
            await press(tab, 'button[aria-label="Menu"]');
            await tab.waitForTimeout(450);
            const s = await drawer();
            return (s.shown && s.role === 'dialog' && s.name === 'Menu' && s.inside && s.links >= 6 && s.labels >= 6
                && s.expanded === 'true' && s.locked) || JSON.stringify(s);
        });
        await check('sidebar shell on a phone: Tab stays inside the open drawer', async () => {
            for (let i = 0; i < 25; i++) await tab.keyboard.press('Tab');
            return (await drawer()).inside || `focus left it for ${await focused(tab)}`;
        });
        await check('sidebar shell on a phone: Escape closes the drawer and focus returns to the menu button', async () => {
            await tab.keyboard.press('Escape');
            await tab.waitForTimeout(450);
            const s = { ...(await drawer()), focus: await focused(tab) };
            return (s.focus === 'Menu' && !s.shown && s.role === null && s.expanded === 'false' && !s.locked) || JSON.stringify(s);
        });
        await check('sidebar shell on a phone: the backdrop and following a link close it too', async () => {
            await press(tab, 'button[aria-label="Menu"]');
            await tab.waitForTimeout(450);
            await tab.mouse.click(380, 400);
            await tab.waitForTimeout(450);
            const backdrop = (await drawer()).shown;
            await press(tab, 'button[aria-label="Menu"]');
            await tab.waitForTimeout(450);
            await tab.evaluate(() => document.querySelector('#sidebar a[href$="/cycles"]').addEventListener('click', (e) => e.preventDefault(), { once: true }));
            await tab.click('#sidebar a[href$="/cycles"]');
            await tab.waitForTimeout(450);
            const link = (await drawer()).shown;
            return (!backdrop && !link) || JSON.stringify({ backdrop, link });
        });
        await check('sidebar shell: growing past lg with the drawer open closes it, and the rail is back', async () => {
            await press(tab, 'button[aria-label="Menu"]');
            await tab.waitForTimeout(450);
            await tab.setViewportSize({ width: 1280, height: 900 });
            await tab.waitForTimeout(400);
            const s = await drawer();
            await tab.setViewportSize({ width: 390, height: 844 });
            await tab.waitForTimeout(300);
            return (s.shown && s.role === null && !s.locked && s.expanded === 'false') || JSON.stringify(s);
        });
        await check('sidebar shell on a phone: the bell opens the notifications in a drawer, and Escape returns to it', async () => {
            await press(tab, 'button[aria-label^="Notifications"]');
            await tab.waitForTimeout(450);
            const open = await shown(tab, '#notifications-drawer');
            await tab.keyboard.press('Escape');
            await tab.waitForTimeout(450);
            const s = { open, focus: await focused(tab) };
            return (s.open && s.focus === 'Notifications, 3 unread') || JSON.stringify(s);
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-app-shell-sidebar-home.html');
        await tab.setViewportSize({ width: 1280, height: 900 });
        await tab.waitForTimeout(200);
        const rail = () => tab.evaluate(() => ({
            width: Math.round(document.querySelector('[data-ds-sidebar]').getBoundingClientRect().width),
            label: document.querySelector('#sidebar a[href$="/inbox"] span.truncate').checkVisibility(),
            account: document.querySelector('#account [data-ds-user-menu-trigger]').getAttribute('aria-label'),
            switchers: document.querySelectorAll('[data-ds-team-trigger], [data-ds-user-menu-trigger]').length,
            cookie: document.cookie,
            pressed: document.querySelector('button[aria-label="Collapse sidebar"]').getAttribute('aria-pressed'),
        }));
        await check('sidebar shell: the toggle collapses the rail to icons as you watch, and writes the cookie', async () => {
            const before = await rail();
            await tab.click('button[aria-label="Collapse sidebar"]');
            await tab.waitForTimeout(300);
            const after = await rail();
            return (before.label && before.account === null && before.switchers === 2 && after.width <= 56 && !after.label
                && after.account === 'Mara Okafor' && after.cookie.includes('sidebar=collapsed') && after.pressed === 'true') || JSON.stringify({ before, after });
        });
        await check('sidebar shell: the toggle widens it again', async () => {
            await tab.click('button[aria-label="Collapse sidebar"]');
            await tab.waitForTimeout(300);
            const s = await rail();
            return (s.width >= 200 && s.label && s.account === null && s.cookie.includes('sidebar=expanded') && s.pressed === 'false') || JSON.stringify(s);
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-app-shell-sidebar-collapsed.html');
        await tab.setViewportSize({ width: 1280, height: 900 });
        await tab.waitForTimeout(200);
        await check('sidebar shell: drawn collapsed from the cookie, the compact menus show from the first paint', async () => {
            const s = await tab.evaluate(() => ({
                width: Math.round(document.querySelector('[data-ds-sidebar]').getBoundingClientRect().width),
                account: document.querySelector('#account [data-ds-user-menu-trigger]').getAttribute('aria-label'),
                team: getComputedStyle(document.querySelector('#team [data-ds-team-name]').parentElement).position,
            }));
            return (s.width === 56 && s.account === 'Mara Okafor' && s.team === 'absolute') || JSON.stringify(s);
        });
        await check('sidebar shell: collapsed on a desktop, the phone\'s drawer still has its labels', async () => {
            await tab.setViewportSize({ width: 390, height: 844 });
            await tab.waitForTimeout(300);
            await press(tab, 'button[aria-label="Menu"]');
            await tab.waitForTimeout(450);
            const labels = await tab.evaluate(() => [...document.querySelectorAll('#sidebar nav a span.truncate')].filter((l) => l.checkVisibility()).length);
            return labels >= 6 || `${labels} labels shown`;
        });
        await tab.close();
    }

    {
        const noJs = await browser.newContext({ viewport: { width: 390, height: 844 }, javaScriptEnabled: false });
        await noJs.route(`${ORIGIN}/**`, serveHostPage);
        const tab = await noJs.newPage();
        await tab.goto(`${ORIGIN}/block-app-shell-sidebar-home.html`, { waitUntil: 'load' });
        await check('sidebar shell with JavaScript off on a phone: the sidebar sits above the page, every link there, no menu button', async () => {
            const s = await tab.evaluate(() => ({
                shown: document.querySelector('#sidebar').checkVisibility({ visibilityProperty: true }),
                above: document.querySelector('#sidebar').getBoundingClientRect().bottom <= document.querySelector('main').getBoundingClientRect().top + 1,
                links: [...document.querySelectorAll('#sidebar nav a[href]')].filter((a) => a.checkVisibility()).length,
                menu: document.querySelector('button[aria-label="Menu"]').checkVisibility(),
            }));
            return (s.shown && s.above && s.links >= 6 && !s.menu) || JSON.stringify(s);
        });
        await tab.close();
        await noJs.close();
    }

    {
        const { tab } = await openHost('block-app-shell-sidebar-home.html');
        await tab.setViewportSize({ width: 1280, height: 900 });
        await tab.waitForTimeout(200);
        const palette = () => tab.evaluate(() => ({
            open: document.querySelector('[data-ds-command-panel]').checkVisibility(),
            typing: document.activeElement?.matches('[data-ds-command-input]') ?? false,
        }));
        await check('command palette: the search button opens it, with focus in its field', async () => {
            await tab.click('a[aria-keyshortcuts]');
            await tab.waitForTimeout(350);
            const s = await palette();
            return (s.open && s.typing) || JSON.stringify(s);
        });
        await check('command palette: Escape closes it, back on the search button', async () => {
            await tab.keyboard.press('Escape');
            await tab.waitForTimeout(350);
            const s = { ...(await palette()), focus: await tab.evaluate(() => document.activeElement?.hasAttribute('aria-keyshortcuts')) };
            return (!s.open && s.focus) || JSON.stringify(s);
        });
        await check('command palette: Ctrl+K opens it from anywhere on the page', async () => {
            await tab.click('main h1');
            await tab.keyboard.press('Control+k');
            await tab.waitForTimeout(350);
            const s = await palette();
            return (s.open && s.typing) || JSON.stringify(s);
        });
        await check('command palette: typing filters the pages from the config by their keywords', async () => {
            await tab.keyboard.type('sprints');
            await tab.waitForTimeout(400);
            const labels = await tab.evaluate(() => [...document.querySelectorAll('[data-ds-command-list] [role="option"]')]
                .filter((o) => o.checkVisibility()).map((o) => o.textContent.replace(/\s+/g, ' ').trim()));
            return (labels.length === 1 && labels[0].startsWith('Cycles')) || JSON.stringify(labels);
        });
        await tab.keyboard.press('Escape');
        await tab.keyboard.press('Escape');
        await tab.waitForTimeout(350);

        await check('notification center: the bell opens the popover with the latest notifications', async () => {
            await tab.click('[data-ds-popover-trigger] button[aria-label^="Notifications"]');
            await tab.waitForTimeout(350);
            const s = {
                open: await shown(tab, '#notifications-popover'),
                unread: await tab.locator('#notifications-popover [data-unread]').count(),
            };
            return (s.open && s.unread === 3) || JSON.stringify(s);
        });
        await check('notification center: a row\'s Mark as read dispatches read with its id, for the host to answer', async () => {
            await tab.evaluate(() => {
                window.blockReads = [];
                window.addEventListener('read', (e) => window.blockReads.push(e.detail?.id));
            });
            await tab.locator('#notifications-popover [data-ds-emit="read"]').first().click();
            await tab.waitForTimeout(150);
            const s = { reads: await tab.evaluate(() => window.blockReads), open: await shown(tab, '#notifications-popover') };
            return (JSON.stringify(s.reads) === '["9b1c"]' && s.open) || JSON.stringify(s);
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-app-shell-top-nav-project.html');
        await tab.setViewportSize({ width: 1280, height: 900 });
        await tab.waitForTimeout(200);
        await check('top-nav shell: its search button opens the same palette', async () => {
            await tab.click('a[aria-label="Search"]');
            await tab.waitForTimeout(350);
            return (await tab.evaluate(() => document.querySelector('[data-ds-command-panel]').checkVisibility())) || 'not open';
        });
        await tab.close();
    }
    // Batch 28: the settings pages, each a form or several with save bars.
    const barUp = (tab, form) => tab.evaluate((id) => {
        const bar = document.querySelector(`form#${id} [data-ds-save-bar-status]`)?.closest('[role="region"]');
        return Boolean(bar?.hasAttribute('data-ds-dirty') && bar.checkVisibility({ visibilityProperty: true }));
    }, form);

    {
        const { tab } = await openHost('block-settings-page-workspace.html');
        await tab.setViewportSize({ width: 1280, height: 900 });
        await tab.waitForTimeout(300);
        await check('settings page: a clean save bar keeps no room at the end of its form', async () => {
            const s = await tab.evaluate(() => [...document.querySelectorAll('[data-ds-save-bar-status]')].map((st) => {
                const bar = st.closest('[role="region"]');
                return getComputedStyle(bar).position;
            }));
            return (s.length >= 3 && s.every((p) => p === 'absolute')) || JSON.stringify(s);
        });
        await check('settings page: each section has its own save bar, and a change raises only that one', async () => {
            const before = { general: await barUp(tab, 'general'), preferences: await barUp(tab, 'preferences') };
            await tab.fill('input[name="name"]', 'Tidewater Ferries Ltd');
            await tab.waitForTimeout(450);
            const after = { general: await barUp(tab, 'general'), preferences: await barUp(tab, 'preferences') };
            return (!before.general && !before.preferences && after.general && !after.preferences) || JSON.stringify({ before, after });
        });
        await check('settings page: Delete workspace waits for the address to be typed', async () => {
            await tab.click('button:has-text("Delete workspace")');
            await tab.waitForTimeout(400);
            const remove = () => tab.evaluate(() => document.querySelector('button[form="delete-workspace"]').disabled);
            const before = await remove();
            await tab.fill('input[name="confirm"]', 'tidewate');
            const partly = await remove();
            await tab.fill('input[name="confirm"]', 'tidewater');
            const typed = await remove();
            return (before && partly && !typed) || JSON.stringify({ before, partly, typed });
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-settings-page-saved.html');
        await check('settings page: the saved toast arrives after the page, into the shell\'s live region already there (toast-region `flash`)', async () => {
            const s = await tab.evaluate(() => {
                const region = document.querySelector('[role="region"][aria-label="Messages"]');
                return { live: region?.getAttribute('aria-live'), text: region?.textContent.replace(/\s+/g, ' ').trim(), regions: document.querySelectorAll('[aria-live="polite"][role="region"]').length };
            });
            return (s.live === 'polite' && s.text.includes('Preferences saved.') && s.regions === 1) || JSON.stringify(s);
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-team-members-members.html');
        await tab.setViewportSize({ width: 1280, height: 900 });
        await tab.waitForTimeout(300);
        await check('team members: changing a role in the table raises the save bar', async () => {
            const before = await barUp(tab, 'member-roles');
            await tab.selectOption('select[aria-label="Role for Kai Lindqvist"]', 'admin');
            await tab.waitForTimeout(450);
            return (!before && await barUp(tab, 'member-roles')) || JSON.stringify({ before });
        });
        await check('team members: Remove in a row\'s menu opens one dialog, naming that member and posting to their route', async () => {
            await tab.click('button[aria-label="Actions for Olu Adeyemi"]');
            await tab.waitForTimeout(250);
            await tab.locator('[role="menuitem"]:has-text("Remove from workspace")').locator('visible=true').first().click();
            await tab.waitForTimeout(400);
            const s = await tab.evaluate(() => {
                const form = document.querySelector('form#remove-member');
                const dialog = form.closest('[role="dialog"]');
                return { shown: dialog?.checkVisibility(), text: dialog?.textContent.replace(/\s+/g, ' '), action: form.getAttribute('action'), inside: dialog?.contains(document.activeElement) };
            });
            return (s.shown && s.text.includes('Olu Adeyemi loses access') && s.action.endsWith('/settings/members/15') && s.inside) || JSON.stringify(s);
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-roles-permissions-roles.html');
        await tab.setViewportSize({ width: 1280, height: 900 });
        await tab.waitForTimeout(300);
        const area = (role) => tab.evaluate((r) => {
            const all = document.querySelector(`[data-ds-check-all="${r}"]`);
            const boxes = [...all.closest('tbody').querySelectorAll(`[data-permission][data-role="${r}"]`)];
            return { checked: all.checked, mixed: all.indeterminate, on: boxes.filter((b) => b.checked).length, of: boxes.length };
        }, role);
        await check('roles: an area part granted draws its box mixed from the server', async () => {
            const s = await area('editor');
            return (s.mixed && !s.checked && s.on === 3 && s.of === 4) || JSON.stringify(s);
        });
        await check('roles: the area box sets every box under it, and the save bar comes up', async () => {
            await tab.click('[data-ds-check-all="editor"]');
            await tab.waitForTimeout(450);
            const s = { ...(await area('editor')), bar: await barUp(tab, 'permissions') };
            return (s.checked && !s.mixed && s.on === 4 && s.bar) || JSON.stringify(s);
        });
        await check('roles: one box off makes its area mixed again', async () => {
            await tab.click('[data-permission][data-role="editor"][value="projects.delete"]');
            await tab.waitForTimeout(200);
            const s = await area('editor');
            return (s.mixed && !s.checked && s.on === 3) || JSON.stringify(s);
        });
        await check('roles: Discard puts every box back, the mixed mark included, and the bar goes', async () => {
            await tab.click('[data-ds-check-all="viewer"]');
            await tab.waitForTimeout(200);
            await tab.locator('form#permissions button[type="reset"]').click();
            await tab.waitForTimeout(450);
            const s = { editor: await area('editor'), viewer: await area('viewer'), bar: await barUp(tab, 'permissions') };
            return (s.editor.mixed && s.editor.on === 3 && s.viewer.mixed && s.viewer.on === 1 && !s.bar) || JSON.stringify(s);
        });
        await check('roles: the owner\'s boxes are locked on and post nothing', async () => {
            const s = await tab.evaluate(() => {
                const boxes = [...document.querySelectorAll('[data-role="owner"]')];
                return { all: boxes.every((b) => b.checked && b.disabled), posted: [...new FormData(document.querySelector('form#permissions')).keys()].filter((k) => k.includes('owner')).length };
            });
            return (s.all && s.posted === 0) || JSON.stringify(s);
        });
        await tab.setViewportSize({ width: 390, height: 844 });
        await tab.waitForTimeout(300);
        const columns = () => tab.evaluate(() => [...document.querySelectorAll('#permissions thead th')].filter((th) => th.checkVisibility()).map((th) => th.textContent.trim()));
        await check('roles on a phone: one role at a time, chosen from the select', async () => {
            const first = await columns();
            await tab.selectOption('select:not([name])', 'dispatcher');
            await tab.waitForTimeout(200);
            const then = await columns();
            return (JSON.stringify(first) === '["Permission","Editor"]' && JSON.stringify(then) === '["Permission","Dispatcher"]') || JSON.stringify({ first, then });
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-api-keys-create-errors.html');
        await check('API keys: a create that failed validation comes back with the dialog open on its errors', async () => {
            const s = await tab.evaluate(() => {
                const dialog = document.querySelector('form#create-key').closest('[role="dialog"]');
                return { shown: dialog?.checkVisibility(), invalid: dialog?.querySelector('input[name="name"]').getAttribute('aria-invalid') };
            });
            return (s.shown && s.invalid === 'true') || JSON.stringify(s);
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-data-table-page-list.html');
        await tab.setViewportSize({ width: 1280, height: 900 });
        await tab.waitForTimeout(300);
        const bar = () => tab.evaluate(() => {
            const el = document.querySelector('[data-ds-selection-bar]');
            return { shown: el.checkVisibility(), text: el.querySelector('[data-ds-selection-count]').textContent.trim() };
        });
        await check('data table page: checking rows raises the selection bar with their count', async () => {
            const before = await bar();
            await tab.click('input[name="selected[]"][value="151"]');
            await tab.click('input[name="selected[]"][value="144"]');
            await tab.waitForTimeout(250);
            const after = await bar();
            return (!before.shown && after.shown && after.text === '2 selected') || JSON.stringify({ before, after });
        });
        await check('data table page: Delete asks first, and its Delete posts the checked rows to the bulk delete route, confirmed', async () => {
            let posted = null;
            await tab.route('**/projects/HBR/issues/delete', (route) => {
                posted = route.request().postData();
                return route.fulfill({ status: 204, body: '' });
            });
            const plain = await tab.evaluate(() => [...document.querySelectorAll('[data-ds-selection-bar] button')].filter((b) => b.textContent.trim() === 'Delete' && b.checkVisibility()).length);
            await tab.locator('[data-ds-selection-bar] button:has-text("Delete")').locator('visible=true').first().click();
            await tab.waitForTimeout(300);
            const asked = await tab.locator('text=Delete the selected issues?').isVisible();
            await tab.locator('[role="dialog"] button:has-text("Delete"), [role="alertdialog"] button:has-text("Delete")').locator('visible=true').first().click();
            await tab.waitForTimeout(500);
            const fields = new URLSearchParams(posted ?? '');
            return (plain === 1 && asked && fields.getAll('selected[]').join() === '151,144' && fields.get('confirmed') === '1')
                || JSON.stringify({ plain, asked, posted });
        });
        await tab.close();
    }

    {
        const noJs = await browser.newContext({ viewport: { width: 1280, height: 900 }, javaScriptEnabled: false });
        await noJs.route(`${ORIGIN}/**`, serveHostPage);
        const tab = await noJs.newPage();
        await tab.goto(`${ORIGIN}/block-data-table-page-list.html`, { waitUntil: 'load' });
        await check('data table page with JavaScript off: the bar is there with one plain Delete that posts unconfirmed', async () => {
            const s = await tab.evaluate(() => {
                const bar = document.querySelector('[data-ds-selection-bar]');
                const deletes = [...bar.querySelectorAll('button')].filter((b) => b.textContent.trim() === 'Delete' && b.checkVisibility());
                return { shown: bar.checkVisibility(), deletes: deletes.length, type: deletes[0]?.type, action: deletes[0]?.getAttribute('formaction'), confirmed: deletes[0]?.name };
            });
            return (s.shown && s.deletes === 1 && s.type === 'submit' && s.action?.endsWith('/projects/HBR/issues/delete') && !s.confirmed) || JSON.stringify(s);
        });
        await tab.close();
        await noJs.close();
    }

    {
        const { tab } = await openHost('block-billing-overview-active.html');
        await tab.setViewportSize({ width: 1280, height: 900 });
        await tab.waitForTimeout(300);
        await check('billing: Cancel plan is a link the dialog takes over, and the dialog posts the cancel', async () => {
            const url = tab.url();
            await tab.locator('a:has-text("Cancel plan")').click();
            await tab.waitForTimeout(400);
            const s = await tab.evaluate(() => {
                const form = document.querySelector('form#cancel-plan');
                const dialog = form.closest('[role="dialog"]');
                return { shown: dialog?.checkVisibility(), inside: dialog?.contains(document.activeElement), method: form.querySelector('input[name="_method"]')?.value };
            });
            return (tab.url() === url && s.shown && s.inside && s.method === 'DELETE') || JSON.stringify({ ...s, url: tab.url() });
        });
        await tab.close();
    }

    {
        const { tab } = await openHost('block-metrics-dashboard-dashboard.html');
        await check('metrics dashboard: no chart\'s hidden values table scrolls the page sideways, at 1280 or 390', async () => {
            const widths = [];
            for (const width of [1280, 390]) {
                await tab.setViewportSize({ width, height: 900 });
                await tab.waitForTimeout(250);
                widths.push(await tab.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth));
            }
            return widths.every((w) => w === 0) || `overflow ${JSON.stringify(widths)}`;
        });
        await tab.close();
    }
}

// ---------------------------------------------------------------- summary

await browser.close();
await dropTmp();
await rm(TMP, { recursive: true, force: true });

if (jsErrors.length) {
    console.log('\n\x1b[31mJavaScript errors on the page:\x1b[0m');
    for (const error of [...new Set(jsErrors)]) console.log(`  ${error}`);
    failed += new Set(jsErrors).size;
}

console.log(
    failed
        ? `\n\x1b[31m${failed} of ${passed + failed} behaviour checks failed\x1b[0m\n`
        : `\n\x1b[32mall ${passed} behaviour checks passed\x1b[0m\n`,
);

process.exit(failed ? 1 : 0);
