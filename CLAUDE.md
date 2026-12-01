# Shipbytes Design System

A portable design system for new projects. Ships as two packages from one repo:

| Package | Registry | Who needs it |
|---|---|---|
| `shipbytes/blade-ui` | Composer | Laravel + Blade. Ships the compiled CSS, so no npm step. |
| `@shipbytes/design-tokens` | npm | Anything else — plain HTML, Svelte, a chart palette. |
| `@shipbytes/react` | npm | **No longer maintained.** |
| `@shipbytes/vue` | npm | **Will not be built.** |

**Target release: 2.0.0**, built on the `next-2.0` integration branch: Blade only,
plus the package's first script of its own (see The shared script).
`@shipbytes/react` was started under `packages/` on the `react` branch; it is
not maintained, master has none of it, and nothing here builds, tests or
documents it. Leave `packages/` and that branch alone. There will be no
`@shipbytes/vue`. Anyone not on Blade takes `@shipbytes/design-tokens`.

**The registries are separate front doors and each renders its own metadata.**
Packagist shows only the `description` field — no README — so that sentence is
the whole signpost there. npm renders README.md **from the package's own
directory**, and includes it automatically even when `files` does not list it:
the root README is what `@shipbytes/design-tokens` shows, which is why it opens
with a "which package do I need?" table rather than with Blade install steps.

Published at `github.com/shipbytes/design-system` and on Packagist as
`shipbytes/blade-ui`, so a consumer needs one `composer require` and no
repository block.

It was extracted from a production dashboard rather than designed in the
abstract. That is why the specs argue from measured usage ("zinc-500 was the
most-used class, 850 times") instead of taste. Those numbers are the evidence
for the rules and are worth preserving when editing.

## Layout

```
composer.json     shipbytes/blade-ui       ← both manifests live at the ROOT.
package.json      @shipbytes/design-tokens   Composer reads composer.json from
                                             the repo root and nowhere else.

src/              the service provider
  View/Components/Scripts.php   ds::scripts, the include (a class, not a view)
  View/Components/ThemeScript.php  ds::theme-script, the pre-paint theme snippet
  View/Components/ButtonGroup.php  ds::button-group's props: a class so the
                                buttons can @aware a key no other component
                                has (see the class, and ButtonGroupTest)
  View/Components/Tree.php      ds::tree's props, a class for the same reason:
                                the items @aware `dsTree`, not `name`
  View/Components/SortableList.php  ds::sortable-list's props: the rows
                                @aware `dsSortable` (name, disabled, words)
  View/Components/Split.php     ds::split's props: the panes @aware `dsSplit`
                                (orientation, stackBelow, label)
  View/Components/Sidebar.php   ds::sidebar's props and cookie: nav-item,
                                sub-nav and the switchers @aware `dsSidebar`
  Http/ScriptController.php     serves the script at the route the include links
  Support/Behaviour.php         the x-data expression for a shared behaviour
  Support/Field.php             reads the field recipe (partials/field.php)
  Support/Tray.php              reads the tray recipe (partials/tray.php)
  Support/Popover.php           reads the popover recipe (partials/popover.php)
  Support/Menu.php              reads the menu recipe (partials/menu.php)
  Support/Dismissal.php         the announcement bar's pre-paint dismissal
                                check, an inline script with the CSP nonce
  Support/Chart.php             the charts' arithmetic: values to a viewBox,
                                line/area/bar/arc geometry, nice ticks, number
                                formatting, the summary sentence (ChartTest
                                holds every path string exactly)
  Support/Tree.php              a tree's structure written into rendered rows:
                                level/setsize/posinset, the tab stop, the
                                checkbox parents (TreeTest holds the strings)
  Support/Code.php              ds::code-block's lines: escaped, or a
                                highlighter's HTML balanced per line; the
                                `highlight` ranges (CodeTest)
  Support/Listbox.php           reads the listbox recipe (partials/listbox.php)
  Support/Modal.php             reads the modal recipe (partials/modal.php)
  Support/Swap.php              reads the swap recipe (partials/swap.php)
  Support/Calendar.php          the month grid ds::calendar and the date
                                picker draw: dates as Y-m-d strings, weeks,
                                ISO weeks, presets, the cells' state;
                                mirrored by shared/dates.js (dates.json)
  Support/TreeGrid.php          a tree table's structure written into its
                                rendered rows (setsize/posinset, the stop,
                                data-ds-row-hidden; throws on a bad tree),
                                and the first cell's toggle (TreeGridTest)
  Support/Json.php              ds::json-viewer: normalise, decode, and the
                                tree drawn as one string from
                                partials/json.php, against a breadth-first
                                node budget (JsonTest)
  Support/Url.php               a URL read as link-preview and the source
                                cards do: only http(s) with a host is a
                                link; pictures may also be paths or data:image
  Support/Moment.php            a time for timeline-item and agent-handoff:
                                formatted, relative with the full date as
                                title, or shown as written
  Support/ProviderState.php     provider-status's status set: synonyms,
                                marks, tones, and the worst-of summary
config/           blade-ui.php — icon aliases, default icon size
resources/views/  the Blade components + the two pagination views and
                  their two Livewire variants
                  (everything here SHIPS to consumers — keep it lean)
  partials/bar.blade.php        the track and fill progress and usage-meter
                                share; a partial, not a component, because it
                                carries no role or value of its own
  partials/field.php            the field recipe: ds::input's class strings
                                (shell, control, label, help, error), which
                                otp-input, tag-input and number-field draw
                                with too. Plain PHP under resources/views so a
                                consumer's Tailwind scans it; ds::input's 1.x
                                output is held byte for byte by
                                InputUnchangedTest
  partials/tray.php             the tray recipe: toolbar, toggle-group and
                                their items share it (tray, item, highlight,
                                separator), read through Support\Tray
  partials/tray-item.blade.php  a toolbar button's or toggle's inside: icon,
                                words (sr-only when iconOnly), optional tooltip
  partials/popover.php          the anchored-surface recipe popover and
                                hover-card share (surface, widths, transition,
                                placements: the absolute fallback classes the
                                anchor overrides), read through Support\Popover
  partials/menu.php             the menu recipe dropdown and context-menu
                                share (panel, transition, the arrow-key
                                handler over every [role^=menuitem], so a
                                menuitemradio is walked too), read through
                                Support\Menu
  partials/swap.php             the swap recipe: two faces in one grid cell,
                                chosen by data-ds-swapped on a group/swap
                                ancestor, crossfading; copy-button and
                                swap-button draw with it, read through
                                Support\Swap
  partials/listbox.php          the listbox recipe combobox and time-picker
                                share (panel, option, empty, the arrow-key
                                handler), read through Support\Listbox; and
                                `activeOption`, the command palette's option,
                                ringed on aria-selected because focus stays
                                in the field
  partials/modal.php            the modal layer modal, drawer,
                                command-palette and a 2.0 sheet share
                                (backdrop, both transitions, the focus trap,
                                Escape, focus in and back out with the scroll
                                lock, and the overlay stack: data-ds-layer,
                                covered, stacked), read through
                                Support\Modal; the modal is held to its
                                output by ModalUnchangedTest, rewritten once
                                for the stack in batch 19
  partials/sheet-layer.blade.php  ds::sheet with any 2.0 prop (snap,
                                initialSnap, draggable, dismissible, handle,
                                modal): a partial so a sheet without them
                                stays byte for byte 1.x (SheetUnchangedTest)
  partials/chart.php            the chart recipe: a mark's colour class per
                                tone and per series slot, read through
                                Support\Chart::colour()
  partials/chart-table.blade.php  a chart's values as a visually hidden table,
                                the `table` prop every chart has
  partials/panel-collapsible.blade.php  ds::panel with `collapsible`: a
                                partial so the panel without it stays byte for
                                byte 1.x (PanelUnchangedTest)
  partials/json.php             the JSON viewer recipe, read through
                                Support\Json::recipe()
  partials/treegrid-toggle.blade.php  a tree table row's indent and chevron
  partials/metric-ticker-items.blade.php  a metric ticker's items, drawn
                                twice for a marquee
  partials/calendar-grid.blade.php  the month grid of ds::calendar and the
                                date picker's popover: six rows a month, the
                                cells dsCalendar rewrites in place
resources/js/     the shared script's source: plain ES modules, hand-edited
  blade-ui.js       the Alpine plugin; lists every behaviour
  global.js         the classic-script entry ds::scripts serves
  behaviours/       one file per behaviour
  shared/           helpers more than one behaviour imports (roving.js:
                    the roving tabindex toolbar and toggle-group use;
                    anchor.js: the positioning x-ds-anchor drives;
                    confirm.js: the swallow, announce and bfcache-restore
                    helpers the three confirmation behaviours share;
                    format.js: the number formatter roll and slider use,
                    mirroring Support\Chart::format;
                    flag.js: the timed flag dsClipboard and dsSwap raise
                    and let fall; rank.js: fold and rank, the matching the
                    command palette and team switcher sort by; dates.js:
                    the calendar's Y-m-d arithmetic, mirroring
                    Support\Calendar; drag.js: one pointer from press to
                    release, slop, axis lock, capture once it moves,
                    velocity, the click after a drag dropped — split,
                    sortable, the sheet, swipe actions and pull to refresh
                    all drag through it; tree-nav.js: the tree keys,
                    roving stop and type-ahead dsTree, dsTreegrid and
                    x-ds-json share; copy.js: the clipboard write with its
                    fallback, dsClipboard's and x-ds-json's; pan-zoom.js:
                    zoom about a point, the pan bounds and the pinch from
                    a pointer map, the avatar crop's and the lightbox's)
                  (export-ignored: consumers get dist/, not the modules)

tokens/           DTCG source. Edited by hand, like resources/js/.
dist/             generated by `npm run build`. Never edit.
  blade-ui.js         the plugin as an ES module (Vite: Alpine.plugin)
  blade-ui.global.js  the classic script, comments stripped (ds::scripts)
specs/            one markdown per component: anatomy, variants, states, a11y
docs/             CONSUMER docs: how to use each component, with screenshots
                  images/ is generated by `npm run build:docs` and committed
icons/            which Heroicons the system uses, and their v2 names
scripts/          build + test, and gallery.blade.php (dev-only, not shipped)
  blocks/<slug>/    a block: block.php and the host's views (see Blocks)
  blocks/_host/     what every block assumes the host has: the base layout
tests/            testbench render tests. Specimens.php IS the coverage.
phpunit.xml       dev-only; neither file ships to consumers
```

## Commands

```bash
npm run build        # tokens/ + resources/js/ -> dist/   (after ANY change to either)
npm run build:tokens     # just the tokens
npm run build:js         # just the script
npm run build:icons -- <path-to-app>   # manual: re-derive icons/icons.json from an app
npm test             # tokens, script, render, then behaviour
npm run test:tokens      # structure, WCAG contrast, theme collisions, motion utilities
npm run test:js          # dist/ current, registrations, components <-> script
npm run test:render      # renders every component through testbench
npm run test:behaviour   # drives every interactive one in a real browser
npm run build:gallery    # dist/gallery.html
npm run build:docs       # docs/images/ — re-run whenever a component's look changes
npm run check:docs-stable  # builds a subset of docs shots twice; fails if any byte differs
npm run build:blocks     # rewrite each block page's markup from its views (build:docs does too)
```

`build` is tokens and the script, nothing that needs anything outside the repo.
Until v1.3.0 it chained `build-icons.mjs`, which needs the path of an app to
read and exits 1 without one, so `npm run build` failed on every clean clone
after writing `dist/` correctly. `icons/icons.json` is checked in; `build:icons`
is the deliberate, rare step of re-deriving it.

**None of these need a host application.** `scripts/render.php` boots Laravel
through testbench, so the gallery, the screenshots and the behaviour tests all
render through the same three lines and a clean clone needs nothing but
`composer install` and `npm install`.

`npm test` must pass before any commit. Four suites:

**Tokens** (`test-tokens.mjs`) — structure, WCAG contrast in both themes, theme
collisions, and that the motion tokens compile to working `duration-*` /
`ease-*` utilities, under `motion-safe:` too. It also reads every view as text
and fails on a literal duration, a non-token curve, or a transition with no
reduced-motion branch. No Blade is rendered.

**Script** (`test-js.mjs`) — `dist/blade-ui*.js` match what `resources/js/`
builds to (ds::scripts serves the COMMITTED file, so stale means stale in
production); the script registers only `ds`-prefixed names, only through
`Alpine.data` / `Alpine.directive`, once however often it loads; and the
components and the script agree — every name a view asks for is registered,
every name registered is used by a view or documented in getting-started.

**Render** (`test-render.mjs`) — boots Laravel, renders every component in
`tests/Specimens.php`, and asserts every class it emits has a rule in CSS
compiled the way a *consumer* compiles it. Also enforces that every component
appears in the gallery, in the docs specimens, and has a documentation page,
a row in both indexes and a name in both lists, that every stated component
count is the real one (`ComponentListsTest`), and renders every specimen a
second time inside a Livewire component to catch a morph marker landing inside
a tag (see Traps).

**Behaviour** (`test-behaviour.mjs`) — drives every interactive component in a
real browser with real Alpine: focus traps, arrow keys, what the form actually
posts. The main page is host setup (a), ds::scripts in the head above a
deferred Alpine file; pages of their own cover (b) `Alpine.plugin()` on the ES
module, (c) Livewire's bundled Alpine with the include loaded twice, a
Content Security Policy with and without the nonce, and a page with no include
that must say what is missing. A focus page (`scripts/focus-specimens.blade.php`)
is walked with Tab in both themes at 1200px and 375px, and every stop, and
every item inside the overlays, must draw a ring that was not there before;
the browser's own `auto` ring fails it. Every request for `http://localhost/…` is
answered by Laravel itself through `scripts/request.php`, so the include's src
is fetched from the package's real route, headers and all. **Skips with a warning when there
is no Chromium** (`npx playwright install chromium`), so a clean clone still goes
green — read the warning.

## How to actually verify a change

```bash
npm run build:docs      # regenerates docs/images/ — light and dark, side by side
npm run build:gallery   # dist/gallery.html — every component on one page
```

The screenshots are drawn in Inter, embedded into the page from the
`@fontsource-variable/inter` dev dependency, never from the host's fonts or a
CDN. Before 2.0 they used whatever sans the machine had, so a rebuild on
another machine rewrote every image. Each shot is also photographed alone at
the top of the page, because text rasterises slightly differently by position
and a new specimen used to shift and rewrite every image below it. An image now
changes only when its component does, and the build refuses to shoot if Inter
did not load.

Two builds in a row must write the same bytes (RELEASE.md). The browser is
launched with `--disable-partial-raster`: without it Chromium repainted only
the changed part of a tile, an anti-aliased edge under that clip came out a
level off, and which parts were repainted depended on timing, so on a busy
machine a few block images changed on every build (batch 31). A shot that
does it again: `DS_REPEAT=10 DS_KEEP_PAGE=1 DS_SHOTS=block-<slug> npm run
build:docs` renders each matching block ten times and counts the identical
ones (renders kept in `.docs-tmp/`); `npm run check:docs-stable` checks a
representative subset across two whole builds. Neither is in `npm test`.

**Look at the rendered output, in a browser, in both themes.** Every serious bug
in this repo's history was invisible in the source and obvious in a picture: the
panel inheriting the browser's default black at 1.4:1, the modal overflowing its
container, the dropdown detaching from its trigger in a flex row, the icon
rendering at the height of its panel.

`npm test` now covers a great deal of this — rendered classes, behaviour in a
real browser, and a contrast audit inside `build:docs` that fails the build on
anything under 3:1. What none of it can see is **a class that exists and is
wrong**. Both of these were green under `npm test` and obvious on screen:

- the modal's `max-h-[calc(100dvh-2rem)]` measured the viewport rather than the
  box it was centred in, so a long modal overflowed its container;
- the dropdown's root was `inline-block`, so in a flex toolbar it stretched to
  the row height and the menu opened from the floor of it.

So: still look at it.

## The consumer contract

```bash
composer require shipbytes/blade-ui
```

```css
@import 'tailwindcss';
@import '../../vendor/shipbytes/blade-ui/dist/tokens.css';
@import '../../vendor/shipbytes/blade-ui/dist/theme.css';
@source '../../vendor/shipbytes/blade-ui/resources/views';
```

```blade
{{-- in the layout's head, above Alpine's script tag (or Livewire's) --}}
<x-ds::scripts />
```

Three lines, not four — `theme.css` brings its own `@custom-variant dark`. It
also carries `[x-cloak] { display: none !important }`, which Alpine expects every
project to write by hand: sixteen components mark an overlay `x-cloak`, so
without it every dialog on the page renders open, backdrop and all, until Alpine
boots. That is our failure to ship, not the consumer's to remember.
No npm step: the composer package ships `dist/`.

Requires Tailwind v4. Dark mode is a `dark` class on `<html>`.

## Traps that have already bitten, in this repo

Each of these failed **silently**. None threw an error.

**Tailwind does not scan `vendor/`.** Without the consumer's `@source` line
every class the components emit is discarded as unused and everything renders
unstyled. "Unused" is not a failure, so nothing reports it. This is the single
most likely thing to go wrong in a new project.

**A class built at runtime is invisible to the scanner.** The icon component
composes `size-{$size}`; Tailwind reads source *text*, and `size="4.5"` is not
the string `size-4.5`. `theme.css` therefore carries an `@source inline(...)`
list, generated by `build-tokens.mjs` from the components plus a base range —
the base range exists so a *consumer* passing `size="7"` in their own view also
works. `npm test` fails if a component asks for a size the list misses. **Any
new component that builds a class from a prop needs the same treatment.**

**An `@theme` key overwrites Tailwind's, it does not add to it.** This is why
radius and shadow are named for the job (`control`/`panel`/`chip`,
`raised`/`float`/`overlay`) and not `sm`/`md`/`lg`. Reusing those keys would
resize every existing `rounded-lg` in the host app. `npm test` guards this with
a collision check whose only allowed entry is `--font-sans`.

**A `var()` inside a custom-property declaration resolves at the declaring
element.** `--color-x: var(--ds-x)` on `:root` bakes in the light value, and a
`.dark` ancestor cannot retroactively change it. `build-tokens.mjs` therefore
re-declares every themed mapping inside `.dark`. Remove that and dark mode dies
quietly for every semantic utility.

**Blade emits an uncompiled component tag as literal text** when the tag
contains a multi-line attribute-bag expression. Build the bag in `@php` and pass
it as `:attributes`. `build-gallery.mjs` fails the build if it sees `<x-ds::` in
rendered output, because that is the signature.

**Foreground tokens are `fg`/`fg-muted`, not `text-*`.** Tailwind's `text-*`
namespace serves both colour and font size, so `semantic.text-muted` would
generate the utility `text-text-muted`.

**`php artisan tinker --execute` rewrites the markup it prints.** PsySH's output
pipeline turns `...` into `..`, so every spread operator in a component lost a
dot on the way out. `build-gallery.mjs` rendered through tinker, so the modal's
focus trap and the dropdown's arrow-key handler both reached the gallery as
`[..$el.querySelectorAll(` — a syntax error, thrown at runtime, in a page that
looked perfect. Worse than a broken component: the gallery inventing a break
that does not exist in the shipped code. It now boots the framework directly and
carries a canary string through the render to prove nothing rewrote it.

**Blade's component-tag compiler is text-level, and does not know what a
comment is.** `<x-ds::tab-panel>` written inside a PHP doc comment in `@props`
was compiled into a real component invocation, in the middle of the props array,
and the file stopped making sense — the error was "Undefined variable $component"
pointing at a compiled file in storage, naming nothing. **Never write a component
tag in a comment.** Write `ds::tab-panel` without the angle brackets.

**Livewire reads comments too, and a plain HTML tag in one is enough.** Livewire
4 wraps every `@if` and `@foreach` in `<!--[if BLOCK]>` markers and skips one
that sits inside an opening tag, deciding that by looking back through the RAW
template for the nearest `<` that starts a tag. The button's attribute bag
carried the comment "A bare `<button>` defaults to type=submit"; that literal
became the nearest `<` before `@if ($disabled || $loading)`, so Livewire judged
the `@if` to be outside the tag and put a marker INSIDE the real button. Every
`ds::button` in every consumer running Livewire rendered as "> Save", with the
`>` in its accessible name, and clicks still worked. A plain-Blade render shows
nothing, because the markers only exist while Livewire is rendering a component.
**Never write any tag with angle brackets in a component's comments**, HTML or
Blade: write "a bare button element", the `nav` landmark. `LivewireMarkersTest`
renders every specimen inside a Livewire component and fails on a marker inside
a tag; it is the one test that boots Livewire, which stays a dev dependency.

**A Blade DIRECTIVE inside a component tag's attribute is not compiled at the
call site.** `<x-ds::icon x-show="v === @js($option['value'])">` inside a
`@foreach` hands the directive to the CHILD as a literal string, where it is
evaluated in the child's scope and `$option` does not exist; `@unless` on a
component tag instead makes the tag parser give up and print the tag. `{{ }}`
echoes are fine there. Build the value in `@php` and echo it.

**An anonymous component turns only DECLARED props into variables.** Everything
else lands in `$attributes`. So `<x-ds::nav-item icon="home">` — where `icon` is a
SLOT — leaves `$icon` undefined, the `@isset` around it false, and the row renders
with no icon at all. The mirror case is just as quiet: a `<x-slot:head>` that no
component renders is simply dropped, which is how the table specimen, the docs
and the documentation screenshot were all wrong together. `npm test` now checks
both directions.

**A random id is a new element to Livewire.** Every form control generated its
default id from `uniqid()`. Livewire's morph keys elements by id, so each
response REPLACED every bound field instead of patching it, and a replaced field
loses focus and caret: in a live search the first burst of typing landed and
everything after the first response went to the page body. Validation looked
fine, tests were green, and the kit's admin search only showed it when a person
paused mid-word. `Support\ControlId` now hashes the binding, name, value and
label for a control with `wire:model`, and keeps the random id for one without,
so two look-alike plain-Blade fields still get two ids. `ControlIdTest` holds
both halves.

**`ds::icon`'s `fallback` is opt-in, and must stay so.** An unknown name throws
`Unable to locate a class or view for component [heroicon-o-…]`, because in a
template a wrong name is a developer error. A consumer fed names from config into
the icon, one entry was a v1 name with no alias, and every page showing that nav
was a 500, including the one where it could be fixed. `fallback="…"` renders a
stand-in and logs one warning per request per name; pass it only where the name
is data. The existence check and the render both resolve through
`Support\Icons::component()`: give them separate copies of the alias or variant
logic and the check passes names the page then throws on. `IconFallbackTest`
holds both halves and the alias case.

**A prop that resolves to classes in PHP cannot be driven from Alpine.** Every
`tone`, `variant`, `size` and `active` is a lookup of literal class strings, done
once at render time — which is the only reason Tailwind's scanner can see them.
So `::tone="item.tone"` binds an attribute nothing reads, and an `x-for` over a
toast list renders every toast neutral. Nothing errors. The repair has a second
trap inside it: Alpine's STRING form of `:class` only *adds* classes, so the
server-rendered `border-transparent` survives and the element carries both. Only
the OBJECT form removes a class the server put there. `specs/tabs.md` documented
the broken form for two releases; the working one is now a driven specimen in
`scripts/behaviour-specimens.blade.php` so it cannot drift back.

**`open` on modal, drawer and sheet is an lvalue, not an expression.** They
assign to it — `@click="{{ $open }} = false"` — so `open="mode === 'x'"` compiles
to `mode === 'x' = false`. The dialog OPENS, because reading is fine, and then
the ✕, the backdrop and Escape all do nothing, with a clean server log and one
console `SyntaxError`. `Support\OpenState` now refuses it at render time. The
check is deliberately shallow — comparison and logical operators only. It must
not grow into a JavaScript parser: a false positive here is worse than the bug,
because the bug at least renders.

**An anonymous component silently drops a slot it never renders.** `empty-state`
has no default slot — its body is `title`/`description` and the button goes in
`action` — so passing buttons the way every other component takes them rendered
nothing at all. It throws now. Same shape as the `<x-slot:head>` the table
ignored, and as `<x-ds::nav-item icon="home">` leaving `$icon` undefined.

**A missing ds behaviour names itself, and a missing ds DIRECTIVE says nothing.**
In a host without ds::scripts, `x-data="dsClipboard"` reached Alpine as
`Alpine Expression Error: dsClipboard is not defined` — verified, and accurate,
but it names the behaviour rather than the include, so it reads like a bug in
the package. `Support\Behaviour::data()` writes the x-data instead: it tests
`typeof` first; when it is missing (batch 30D) it sets the element aside
(`$el._x_ignore`) and marks it `data-ds-missing`, adds the name to
`window.dsMissing`, and the first such name per page schedules ONE uncaught
error naming them all: "dsClipboard, dsOtp are not registered: add
<x-ds::scripts /> above the Alpine script…", and installs
`Alpine.setErrorHandler` to drop expression errors from inside a
`[data-ds-missing]` element (the children's bindings were queued before
`_x_ignore` could stop them; without the hook each echoed `dsOpen is not
defined`). Alpine runs an expression that STARTS WITH `if` (or `let`/`const`)
as an inner async function whose error never reaches that hook (an uncaught
promise): under a `Behaviour::data()` root, put `$layer['caught'](...)`
(partials/modal.php, a leading `$el;`) in front of such an expression that
reads the behaviour's state. CSS that must undo a script-only hide reads
`[data-ds-missing]` (table-row's closed rows). A DIRECTIVE has no such hook: Alpine skips an `x-ds-*` it has no
handler for, in silence, the same way it skips `x-trap` without the focus
plugin. So a component never relies on a directive alone; `test-js.mjs` fails a
view that uses `x-ds-*` without a `Behaviour::data()` scope, and one that writes
a bare `x-data="ds…"`. The exemption is a directive that is only an
enhancement, listed in `ENHANCEMENTS` there: `x-ds-glide`, whose absence leaves
a segmented control exactly as correct, with the face CSS draws, and
`x-ds-anchor`, whose absence leaves the five overlays that predate it opening
at their placement as in 1.x, and `x-ds-sheet`, whose absence leaves a sheet
with snap points at its natural height, as in 1.x (the
`b19-sheet-missing` host page proves it). Silence is the
right failure for decoration and the wrong one for behaviour, so a directive
joins that list only if the component works and looks right without it, and
the behaviour suite renders it in a host with no script to prove so.

**`defer` on an INLINE script does nothing.** The behaviour harness wrote Alpine
into the head as an inline script marked `defer`, which runs on the spot and
starts Alpine before the body is parsed. Harmless for eight releases, because
nothing had to happen before Alpine started; the shared script does, and an
include placed after that inline Alpine would have listened for an
`alpine:init` that had already fired. The harness now loads Alpine as a FILE
with `defer`, the way the CDN snippet does. `build-docs.mjs` still inlines
Alpine, but at the END of the page, after the include.

**Tailwind v4 auto-detects sources on top of `@source`.** Compiling anywhere
inside the repo silently pulls in `scripts/gallery.blade.php`, `dist/gallery.html`
and the specs — all of which *mention* the classes the components emit. The
render test compiled against that passed while deliberately broken, because
something else in the repo happened to name the class. `@import "tailwindcss"
source(none)` plus one explicit `@source` is what makes the check mean anything.
A consumer's own import should auto-detect; ours must not.

**`focus:outline-hidden` beats `focus-visible:outline-2`.** In v4 it sets the
outline style to none on every focus, and `outline-2` sets only the width, so
the ring is never drawn. `ds::button` shipped that way until batch 04: its
focus ring had never shown. Write the `focus-visible:` ring alone.

**No `&` or `>` in an arbitrary variant.** `[&>*]:…` is escaped to `&amp;`
and `&gt;` in the rendered attribute, so a Tailwind compiling from rendered
HTML (the docs, the gallery, the render test) sees a different class and
emits nothing. Use `*:`, `*:first:`, `in-data-…:` and the like.

**`@aware` takes a key from the nearest ancestor that has it, whatever
component that is.** A button reading `@aware(['size'])` would take the size of
a `ds::modal size="lg"` it sits in. Share settings down through a key no other
component has: see View/Components/ButtonGroup.php.

**An attribute bag built in PHP does not escape its values.** `{{ $bag }}`
prints `new ComponentAttributeBag([...])` as given, only swapping `"` so the
attribute stays closed; `<` and `&` go through raw. A label or URL put in one
needs `e()` first (the popover's panel and the table's sort links do). The bag
`@props` hands a view is the consumer's own markup, already escaped by Blade.

**Stopping Escape while closed swallows it for whatever holds you.** The
combobox and select stopped every Escape on their control, so in a popover the
first Escape closed the list and the second never reached the popover. A
control stops Escape only when it consumes it:
`if (open) { $event.stopPropagation(); … }`.

**A page opened from disk with no `<meta charset>` is windows-1252.** The docs
images photographed every literal £, – and … as Â£, â€“, â€¦ until batch 05;
`build-docs.mjs` and `build-gallery.mjs` declare UTF-8 now. Anything else that
writes a page for a browser to open by `file://` needs the same line.

## Conventions

- **Presentation only.** No Livewire, no application state, no framework
  assumptions beyond Blade and, where behaviour needs it, core Alpine (no
  plugins, no other library; native browser APIs with a fallback where support
  is partial). Anything reactive is passed in by the host through attributes. This is what keeps the same markup usable from plain Blade, a
  Livewire component, or a Volt page. The ONE deliberate exception is the
  pagination views' opt-in Livewire mode (`ds::pagination-livewire`,
  `ds::simple-pagination-livewire`), which emits `wire:click`, because
  Livewire's `WithPagination` replaces the default view and a link would reload
  the page. Livewire stays a dev dependency, used only by the tests.
- **A component is not done until SEVEN things exist.** In the same commit
  series, not as follow-up work:
  1. the component in `resources/views/components/`
  2. its **spec** in `specs/` — anatomy, variants, states, the a11y contract, and
     a "Do not" section. Sub-components (`table-cell`, `panel-row`) are covered
     by the parent's spec.
  3. a **specimen** in `tests/Specimens.php` — that list *is* the test coverage,
     so a variant missing from it is a variant nothing renders
  4. a **docs page** in `docs/components/` — usage, full prop table, examples
     against real Laravel, accessibility, and a "Don't" list
  5. a **specimen** in `scripts/docs-specimens.blade.php`, then
     `npm run build:docs` to generate its light/dark screenshot
  6. a **section in `scripts/gallery.blade.php`**, then `npm run build:gallery`.
     The gallery claims to render every component in both themes; six shipped
     without one and quietly made that false.
  7. for anything interactive, a **specimen and assertions** in
     `scripts/behaviour-specimens.blade.php` and `scripts/test-behaviour.mjs`

  **And if it uses a behaviour from the shared script:** the behaviour in
  `resources/js/behaviours/` and in `BEHAVIOURS`, `npm run build`, the x-data
  written through `Support\Behaviour::data()`, the behaviour's row in
  getting-started's "What it registers", its own assertions in
  `test-behaviour.mjs`, and the docs callout
  `> **Needs Alpine** and the package's script. See [getting started](../getting-started.md#3-add-the-script).`
  in place of the plain Alpine one.

  `npm test` enforces 3, 4, 5 and 6, and the registration half of the paragraph
  above. Nothing enforces 1, 2, 7 and the docs callout but you.
  A component reported as done without its documentation page is unfinished.
- **Semantic props, not free-form styling.** `tone="danger"`, not
  `tile="bg-red-50"`. A prop that takes a class string is an escape hatch that
  becomes the norm — the sheet shipped with ten decorative hues that way.
- **Every animation is `motion-safe:`, or has an explicit reduced-motion
  branch.** A transition is `motion-safe:transition`, so with reduced motion
  the change still happens, at once. Durations and curves come from
  `tokens/motion.json` through their utilities — `duration-popover-enter`,
  `ease-enter` — never a bare `duration-150`: pick the pair for the kind of
  surface (`hint`, `popover`, `dialog`, `slide`) and use `-leave` on the way
  out. A JavaScript animation (the stat tile's count-up) checks
  `matchMedia('(prefers-reduced-motion: reduce)')` and skips.
  `test-tokens.mjs` scans every view for this and fails the build.
- **Every focusable element draws the system ring on `focus-visible`.**
  `outline-2 outline-focus-ring`, outside with `outline-offset-2` where there
  is room, inside with `-outline-offset-2` where a scrolling or clipping box
  would cut it off (menu items, options, nav rails, panel rows). Never rely on
  the browser's own ring, and never a fill alone: `surface-subtle` on `surface`
  is about 1.04:1 in light. A transparent control (the file input) puts its
  ring on the visible box with `has-focus-visible:`. A new component with
  anything focusable gets a section in `scripts/focus-specimens.blade.php`.
- **Charts are static, and are read as text first.** Geometry is computed in
  PHP by `Support\Chart` and emitted as inline SVG or plain elements: no chart
  library and no layout in the browser. Every chart has `role="img"` (or is a
  real table, as the activity heatmap is) with a text alternative generated by
  `Chart::summary()` — trend, latest, low and high — that a `summary` prop
  replaces, and a `table` prop that adds the values as a visually hidden
  table. A mark's colour comes from `Chart::colour()`: a tone for a chart of
  one thing whose colour means something, a `series` slot (1–8) for a chart
  that is one of several, the slot winning. Series tokens are the identity
  channel and nothing else (`specs/chart-series.md`, ported from the `react`
  branch in batch 08 with its values unchanged). Never colour alone: the
  sentence, a legend or a label always carries what the colour does. Numbers
  go through `Chart::format()`, whose `formatOptions()` is what a script
  formatting in the browser must use, so the two agree.
- **Comments explain why, not what.** The reason a value is what it is, or the
  bug that made it necessary.
- **Never name the app this came from.** It is deliberately anonymous.

## Blocks

A block is a docs example: a whole screen (sign in, a settings page, a
wizard) assembled from the components. **It ships nothing**: no component,
script, CSS or token, and the component count does not change. If a block
cannot be built cleanly from what exists, the gap goes in the report (and a
fix that keeps existing output unchanged may follow as its own commit), not
into the block as a pile of utilities or a one-off script.

**Where things are.** One folder per block, `scripts/blocks/<slug>/`:

- `block.php` returns the block's `title`, `page` (a whole page: one h1 and
  one main), `view` (the dotted name its controller returns), `files` (the
  views its docs page shows, in order; default `view`), `routes` (name =>
  `'POST uri'` for every `route()` the views call), `states` (name =>
  `data`, `errors`, `bags` (named error bags), `old`, `session`: what the
  controller and the session hand the view for one state of the screen),
  `shot` (the state photographed), `extra` (more states photographed, desktop
  only), `phoneExtra` (more, phone width only), `phone` (a phone-width image
  too; default `page`) and `width` (the desktop window; default 1024). A
  state may also name its own `view`, `route` (the page it is on, so
  `request()->routeIs()` answers), `cookies`, `share` and `steps` (what
  the screenshot clicks or types first, to open the overlay the state is
  about). `with` names other blocks the views use and `share` the variables
  a host's view composer would hand the layout (see Shells, below). A
  `files` entry with a slash is a file of the block's own, shown at that
  path (`config/commands.php`); `config/<name>.php` in the folder is
  `config('<name>')`. `tests/Blocks.php` documents the keys and does the
  rendering.
- `views/` holds the host's views at the paths a host keeps them under
  `resources/views`, wrapped in `<x-layouts.base title="…">`, the base layout
  getting-started shows. `scripts/blocks/_host/views` stands in for that
  layout (its slot alone; each harness writes the document).

**One source.** The views are the only copy. The docs page,
`docs/components/block-<slug>.md` (there because the docs site renders only
`docs/components/`), has a `## The markup` section whose body
`npm run build:blocks` (`php scripts/blocks.php sync`) rewrites from them;
`BlocksTest` fails if it differs. The same test renders every state through
testbench as a host would (named routes, a session with old input, the shared
`$errors` bag) and audits it: compiles, unique ids, every control named,
every `aria-labelledby`/`aria-describedby`/`for` resolving, every
`aria-invalid` tied to a message, and for a page one h1, one main and no
skipped heading level. It also checks the page's `## Built from` links the
page of every component the views use, and only those, and that
`docs/README.md`'s Blocks section has a row. A problem the audit finds in a
component that a block cannot fix from outside, and whose fix would change
the component's output, goes in `BlocksTest::KNOWN` with what is wrong, for
the polish batch; `every_known_component_gap_is_still_there` fails once it is
fixed, so the entry comes out.

**Screenshots.** `npm run build:docs` photographs each block's `shot` state in
its own document, in iframes at 1024px (1x) light and dark side by side, and
at 390px (2x) for a page, into `docs/images/block-<slug>.png` and
`block-<slug>-phone.png`, and each `extra` state at 1024px into
`block-<slug>-<state>.png`, with the contrast audit run inside each frame.
The page must show every image it is given (BlocksTest checks).
`DS_SHOTS=block- npm run build:docs` photographs only the blocks.

**Behaviour.** `test-behaviour.mjs` writes every state as a host page,
`ORIGIN/block-<slug>-<state>.html`, with the include and Alpine. Add a check
there only where the block composes behaviour no component's own check
covers (the "blocks" group at the end).

**Shells.** The two app shells (`app-shell-sidebar`, `app-shell-top-nav`)
are each a layout component, `components/layouts/app.blade.php`, and a page
using it reads `<x-layouts.app title="…">`, as a host's would. A later block
whose screen sits in a shell (settings, a table, a dashboard) writes its
view exactly so and adds `'with' => ['app-shell-sidebar']` to its
`block.php`: the shell's views, routes, config and `share` (the signed-in
person, teams, unread count, latest notifications, recent issues) come with
it, and so do the command palette's and the notification bell's, which the
shell itself takes `with`. Its own views win a name clash, and its own
`share` and a state's `share` override the shell's. Give the page one h1 (a
`ds::page-header`); the shell draws the skip link, the `nav`, the `header`
and `main`. Its docs page links the shell's page for the frame and shows
only its own files.

**The form regression sheet.** A spec whose text has a line starting
`**Form control.**` belongs to a component that takes input, and BlocksTest
fails until that component appears in `scripts/blocks/every-input`. A new
form control gets that line in its spec and a section on that block.

### Adding a block

1. `scripts/blocks/<slug>/block.php` and its views (copy a neighbour).
2. `docs/components/block-<slug>.md`: a purpose paragraph, the image(s),
   `## Built from`, `## The markup` (empty: generated), `## Wire it up`
   (routes, controller or Form Request, Livewire, real Laravel code only) and
   the phone, keyboard and no-script notes.
3. A row in `docs/README.md`'s Blocks table.
4. A screen inside the app: write the view in `<x-layouts.app title="…">`
   and put `'with' => ['app-shell-sidebar']` in `block.php` (see Shells).
   A state about an overlay opens it with `steps`.
5. `npm run build:blocks`, `DS_SHOTS=block- npm run build:docs`, look at both
   images in both themes, `npm test`.

## The shared script

From 2.0 the package ships one small script of its own, which registers
reusable behaviours with Alpine. Before that every component wrote its Alpine
inline and the package shipped no JavaScript.

**Where code goes.**

- `resources/js/behaviours/<name>.js` — one behaviour per file, exporting one
  `function <name>(Alpine)` that makes the registration(s). Module-level helpers
  are private to the file (the build wraps each module in its own function).
- `resources/js/blade-ui.js` — the plugin. A new behaviour is one import and
  one entry in the `BEHAVIOURS` object (its key is the name `register()`
  marks it by). Nothing else in here.
- `resources/js/parts.json` — which behaviours are left out of the core and
  fetched only by a page that uses them (see "The core and the parts").
- `resources/js/loader.js` and `shared/register.js` — how the core gets its
  parts, and how every copy and piece registers each behaviour once.
- `resources/js/global.js` — the classic single-file entry. Do not add
  behaviour to it.
- `scripts/build-js.mjs` turns those into `dist/blade-ui.js` (ESM, readable,
  for `Alpine.plugin(bladeUi)`), `dist/blade-ui.global.js` (the classic
  script as one file) and `dist/js/` (the core, a file per part, and
  `parts.json`, which PHP reads), each classic file minified with a source map
  beside it. It joins modules itself and accepts a deliberately small set of
  module shapes — `import { a } from './x.js'`, `import x from './x.js'`,
  `export function`, `export default function`, `export const` — and refuses
  anything else by name. Relative imports only: **zero runtime
  dependencies**. The one build-time tool is esbuild (pinned exactly in
  `package.json`), used only to minify text the build has already joined; it
  never bundles and never reaches a host. `npm run size:js` prints what each
  behaviour costs, which is the table the core / part cut is made from.
- No template literal may span lines (the comment stripper is line-based, and
  the build refuses one), and nothing may contain the sequences that end an
  inline script element (the build refuses those too).

**Naming.** Data: `Alpine.data('dsPascalCase', …)`, used as
`x-data="dsOtp(…)"`. Directives: `Alpine.directive('ds-kebab', …)`, used as
`x-ds-glide`. Nothing else is registered — no magics, stores or global `bind`s
— until a batch needs one and adds it here first; `test-js.mjs` fails any other
`Alpine.*` call at registration. A behaviour names the job (`dsClipboard`), not
the component that first used it.

**`x-ds-anchor` places every anchored overlay.** Hand-written
(`shared/anchor.js`, no floating-ui): `position: fixed`, flip to the opposite
side, shift along the cross axis inside an 8px margin, and a max-height clamp
with internal scroll when neither side fits. It recomputes in a
`requestAnimationFrame` on open, on scroll (capture, passive), on resize and
when either box resizes, and drops every listener when closed. It writes
`data-side` / `data-align` for arrows and transform origins. Options:
`{ open, reference, placement, offset = 8, margin = 8, clamp = true,
width: 'reference'? }`. Positioned with `left`/`top`, not a transform, so a
panel never becomes the containing block of a panel nested in it; a
transformed, filtered or contained ancestor IS one, and is detected and
subtracted (cached until resize), though its own `overflow` still clips.

It runs AFTER `x-show` on the same element (a directive's effect is registered
later), so the panel is placed in the frame it appears in and never flashes at
its fallback position. Everything it sets is inline style over the panel's
absolute placement classes, which are its no-script fallback.

**Where it is an enhancement and where it is a requirement.** Since batch 06,
dropdown, select, combobox and tooltip carry `x-ds-anchor` over
the absolute classes they had in 1.x, with their inline Alpine unchanged: in a
host without the script Alpine skips the directive and each opens at its
placement exactly as before, so `ds-anchor` is in `ENHANCEMENTS`, and the
behaviour suite opens all four on a page with Alpine and no include. (The date
picker was the fifth until batch 18 retired its 1.x grid: it needs the script
now, and without it is native date fields.) popover
and hover-card need the script anyway (`dsPopover`, `dsHoverCard`), so for
them it sits inside a `Behaviour::data()` scope. A new overlay with a sound
absolute fallback takes the first route; one without takes the second.

The behaviour suite holds every overlay on it to two checks: "overlay edges,
enforced" (the `anchored` list) opens each at the bottom right of the window
inside an overflow-hidden box and fails if it leaves the viewport, does not
flip, or is clipped; and the `roomy` list fails any of the five that, with
room, lands more than half a pixel from where its fallback classes put it.
Add a new overlay to both. The docs images of the five were re-rasterised by
the move (a fixed layer anti-aliases glyph edges a hair differently) with
their geometry unchanged.

**`x-ds-chart` is the one interaction every chart shares, decided once** (batch
09). PHP draws the chart complete, an SVG with `role="img"` named by its
summary; the directive adds a readout on the tooltip's surface beside the mark
under the pointer or focus (placed by `shared/anchor.js`), every mark as a stop
behind one roving tab stop (`shared/roving.js` along the categories, its own
keys across the series), and, with `data-ds-chart-toggles`, legend entries that
show and hide a series with no re-scaling. A mark drawn in several pieces (a
waffle's cells) is its first piece, and the rest carry `data-ds-chart-piece`
naming it, so the pointer reads the part over any of them (batch 13, the one
addition the four charts of that batch made to the script: about 0.3 kB). Because focusable marks cannot sit
inside an image, it turns the plot into a group named by the same summary and
each mark into an image named by the `aria-label` PHP wrote on it. It is in
`ENHANCEMENTS`: without it the chart is the image it was rendered as, and the
behaviour suite renders the charts on a page with no include to prove so. A
new chart joins it by writing the same hooks (see the comment at the top of
`behaviours/chart.js`), never a second interaction of its own.

**What a behaviour's scope exposes is API.** Everything an `Alpine.data` object
returns is visible to the markup inside it and shadows the host's variables of
the same name. Return the state and methods the markup needs and keep options,
timers and helpers in the closure. `dsClipboard` exposes `copied` and `copy`
and nothing else.

**A behaviour behind a form control exposes `dsValue`, for `x-modelable`.**
`dsOtp` (a string) and `dsTagInput` (an array) do: the view puts
`x-modelable="dsValue"` on the root next to the host's `wire:model*` /
`x-model*`, which it lifts off the inner elements, and Alpine entangles the two
both ways. The behaviour writes `dsValue` after every change the READER makes
and `$watch`es it to redraw when the HOST sets it, without dispatching events
or announcing anything, and hands a normalised value back when the host's will
not fit. The `ds` prefix is not decoration: x-model's expression on that root
is evaluated in the behaviour's scope, so an unprefixed `value` would shadow a
host property called `value` and bind the component to itself. On first start
Alpine gives the host's value precedence over the server-rendered one. Livewire
4's `wire:model` is Alpine's `x-model` underneath, so the same pair carries it;
the behaviour suite drives both, the Livewire one in a real component served
by `scripts/request.php`.

**How a component asks for one.** Always through the helper, echoed:

```blade
@php $state = \Shipbytes\BladeUi\Support\Behaviour::data('dsClipboard', ['text' => $value]); @endphp
<div x-data="{{ $state }}">…</div>
```

An array becomes a JSON object; a string is a JavaScript expression, inserted
as written. The helper is what turns a missing include into an error naming it
(see Traps), and it records the behaviour's part for this request (below). A
view that uses a part's DIRECTIVE without a `Behaviour::data()` from the same
part (a chart's `x-ds-chart`, `x-ds-keep-toggle` on the agent views) says so
in its `@php` block with `Behaviour::needs('ds-chart');`, which writes
nothing; `test-js.mjs` fails a view that forgets.

**When inline Alpine is still right.** State that is one or two keys and a
toggle, read by that one component and no other: the tooltip's `tipOpen`, the
dropdown's scoped flag. The line is roughly ten lines of Alpine, or a second
component wanting the same thing; past either, it is a behaviour. Behaviour
that has to be right before Alpine boots is PHP, not either of these.

**Form controls share one message pattern** (batch 30B). A control's help
and error are `partials/field-message` (`{id}-help` / `{id}-error`, the
field recipe's classes, help replaced by error, never stacked), named by
`Support\Field::describedBy()`. A new control with help or error uses them,
and a change to a control that keeps old output pins it with an unchanged
fixture (`FieldMessagesUnchangedTest`, `SelectUnchangedTest`). No-script
contracts from the same batch: otp-input's one real field, tag-input's
`{name}_text` (`Support\Tags::from`), combobox's native select,
confirm-button's `confirmField`, hold-button disabled until dsHold.

**The core and the parts** (batch 30A). The classic script is split: a core
every page loads (the loader, the shared helpers, and the small, common
behaviours: about 56 kB minified, 19.5 kB gzip, against 181 / 60 kB for
everything) and a part per heavy or rarely used behaviour, 2.5 to 12 kB each.
`resources/js/parts.json` names the parts; a shared helper used by the core
or by two parts is put in the core, one used by a single part goes in it.
Modules live on one registry (`window[Symbol.for('shipbytes.blade-ui.modules')]`),
so a part reuses the core's copy of a helper, and a part that finds a core
older than itself (a page rendered before a deploy) says "reload" rather than
running against it.

How a part reaches a page:

1. **Hinted, the normal case.** `Behaviour::data()` and `Behaviour::needs()`
   record the part in a scoped, per-request registry
   (`Support\ScriptParts`, binding `blade-ui.script-parts`). In a layout,
   Blade renders the page (the slot, or the child's sections) before the
   layout's head, so when `<x-ds::scripts />` renders it knows every part
   the page uses and writes a blocking script element for each, after the
   core. Everything is registered before Alpine starts, exactly as with one
   file: no flash, no deferral.
2. **Fetched, for what the server could not know**: a Livewire morph or
   `wire:navigate` that brings a component the page never had, HTML a script
   inserted, or an include written above the body in a single flat template.
   The core's loader (`loader.js`) installs one `Alpine.interceptInit`; an
   element whose `x-data` names, or which carries a directive from, a part
   that is not registered is set aside the way `x-ignore` sets one aside
   (`_x_ignore` plus `skip()`), the part is fetched once with the include's
   nonce, from the URL template the include wrote (`data-ds-src`,
   `data-ds-parts`), and the element is handed to `Alpine.initTree` when the
   part has registered. Until then it is the server-rendered markup, the
   no-script state every component already gets right.

`Alpine.interceptInit` arrived in Alpine 3.11 (January 2023); Livewire 3 and 4
bundle a later one. With an older Alpine the loader logs one error naming
`<x-ds::scripts all />`. The behaviour suite runs all of its checks on the
fetched path (its pages are flat, so the include asks for no part), and has a
group for the hinted path, a morph that brings a new part, and a part fetched
under a nonce policy. `test-js.mjs` runs the core and parts in a sandbox:
together they register exactly what the single file does, each name once
however often each file runs, and `parts.json` agrees with them.

**Adding a behaviour.** To the core: import it in `blade-ui.js`, add it to
`BEHAVIOURS`, done. As a part: the same, plus an entry in `parts.json` (a new
part, or an existing one whose behaviours go together, like `agent`). Put a
behaviour in a part when it is large (`npm run size:js`) or used by a few
screens; keep it in the core when it is small and common, or when a
component with no `Behaviour::data()` call needs it at first paint. A
directive in a part needs `Behaviour::needs()` in every view that uses it.

**Delivery.** `<x-ds::scripts />` writes the core as a classic script element
whose src is a route the package registers,
`/{prefix}/blade-ui.core.{hash}.js`, then one per hinted part at
`/{prefix}/blade-ui.{part}.{hash}.js`, and links the single file at
`/{prefix}/blade-ui.{hash}.js` with `all` (or
`config('blade-ui.script.all')`). Each file's map is at its URL plus `.map`,
named by a `SourceMap` header. The prefix is `blade-ui`, from
`config('blade-ui.script.prefix')`, and each hash is the first 16 hex
characters of that built file's xxh128 (an unknown part is a 404).
`Http\ScriptController` serves each as `text/javascript` with `Cache-Control: public, max-age=31536000,
immutable` and an ETag (a matching `If-None-Match` gets a 304); a request for a
hash that is not the current one, from a page rendered before a deploy, gets
today's file marked `no-cache`, so it works and the new file is never pinned to
the old URL. The route is registered straight on the router in no group, so no
session, cookie, CSRF or auth middleware runs; it is a controller, not a
closure, and is skipped under `routesAreCached()`, so `route:cache` keeps it;
and its URL comes from `route()`, absolute, so an app in a subdirectory gets
its base path. `ScriptsTest` holds all of that, cached routes and a
subdirectory request included.

The element has **neither `defer` nor `async`**, on purpose: a parser-blocking
external script in the head has run before a deferred Alpine and before
Livewire's script at the end of the body, which is what lets it register on
`alpine:init`. The behaviour suite checks that, in setups (a) and (c), by
asking at `alpine:init` whether the plugin has already registered, and the
check fails if the include is moved behind Alpine with `defer`.

`inline` (`<x-ds::scripts inline />`) writes the single file into the page instead:
the escape hatch for a page that cannot reach the route, such as the gallery
and the documentation screenshots, which are files opened from disk. The
`nonce` prop sets a CSP nonce in both forms, defaulting to the one given to
`Vite::useCspNonce()`. The output renders through an `HtmlString`, never
through Blade, so a `{{` or an `@` in the JavaScript cannot be compiled. It is
a class component so that the seven-artifact tests, which glob
`resources/views/components`, do not have to learn an exemption. Hosts that
bundle Alpine import `dist/blade-ui.js` and call `Alpine.plugin(bladeUi)`
instead.

Until batch 03 the include inlined the file. Inline had been chosen over a
route because a route has to survive route caching, subdirectory installs and
the host's middleware; at ~19 kB after five behaviours, uncacheable on every
page, the route was worth that work, and the tests above are the work. A copy
published to `public/` is still not an option: it goes stale on
`composer update`, silently, and the old behaviour keeps running.

**Two outputs because one file cannot be both.** A classic script cannot
contain `export`, and a module script is always deferred, so it runs after a
non-deferred Alpine or Livewire script above it and registers too late.

**Loading twice is harmless**, by design and by test: `shared/register.js`
marks each behaviour on the Alpine it registered with by its own
`Symbol.for('shipbytes.blade-ui:<key>')`, which every copy and piece of the
script (the include's core and parts, and a Vite import) sees, so whichever
gets there first registers it. The 1.x mark, `Symbol.for('shipbytes.blade-ui')`,
is still set.

**Testing a behaviour.** Drive it in `test-behaviour.mjs` on the main page (host
setup a); the setup (b) and (c) pages and the no-include page reuse the
`#clip` specimen, and a new behaviour only needs adding there if it registers
differently. `test-js.mjs` needs nothing per behaviour. The two outputs are
generated, so after editing `resources/js/` run `npm run build` before
`npm test`, or the staleness check fails first.

## State

**Built — 170 components**, plus `ds::pagination` and `ds::simple-pagination`
(and their `-livewire` variants):

accordion, accordion-item, activity-heatmap, activity-rings, agent-handoff, agent-plan, agent-plan-step, agent-status, agent-timeline, agent-timeline-item, alert, announcement-bar, api-key-field, audio-player, avatar, avatar-group, avatar-upload, badge, bar-chart, bottom-nav,
bottom-nav-item, breadcrumb, breadcrumb-item, button, calendar, checkbox, checkbox-group, chip,
button-group, checklist, checklist-item, chip-group, citation, code-block, color-picker, combobox, command-group, command-item, command-palette, confirm-button, confirm-popover, copy-button, counter, date-picker, donut-chart, drawer, dropdown,
context-menu, dictation-button, divider, dropdown-item, empty-state, expandable-text, file-upload, file-upload-item, filter-bar, filter-chip, funnel-chart, gauge, generation-stats, hold-button, hover-card, icon, icon-swap,
inline-edit, input, json-viewer, kbd, lightbox, line-chart, link, link-preview, loader, mention-input, metric-ticker, modal, money-input,
nav-item, notification-group, notification-item, notification-list, number-field, otp-input, page-header, panel, panel-row, password-strength, phone-input, photo-grid,
popover, presence-stack, progress, provider-keys, provider-status, provider-status-item, pull-refresh, radar-chart, radio, radio-card, radio-cards, radio-group, rating, reasoning, response-feedback,
save-bar, scroll-area, segment, segmented-control, select, selection-bar, share-sheet, sheet, sheet-item, shimmer, shortcut-input, sidebar, skeleton, skeleton-swap, slider, slope-chart, sortable-item, sortable-list, source-card, sources, sparkline, split, split-bar, split-pane, starter-prompts, stat-tile,
step, stepper, sub-nav, swap-button, swipe-action, swipe-actions, switch, tab,
tab-panel, table, table-cell, table-row, tabs, tag-input, team-switcher, theme-switcher,
time-picker, timeline, timeline-group, timeline-item,
toast, toast-region, tool-call, tool-call-group,
toggle, toggle-group, toolbar, toolbar-button, toolbar-separator, tooltip,
top-nav, top-nav-item, tree, tree-item, treemap, trial-banner, upgrade-prompt, usage-meter, user-menu, waffle-chart.

**Every built component has a spec.**

Verified end to end: `composer require` from GitHub into a fresh Laravel app,
three lines of CSS, every component rendering styled in light and dark.

**Needs Alpine:** modal, drawer, sheet, dropdown, select, combobox, date-picker, calendar, avatar-upload,
accordion (with accordion-item), file-upload, tooltip, otp-input, tag-input,
number-field, password-strength, copy-button, toolbar (with toolbar-button and
toolbar-separator), toggle-group (with toggle), popover, hover-card, context-menu, theme-switcher,
confirm-button, hold-button, confirm-popover, tree (with tree-item),
expandable-text, slider, time-picker, inline-edit, command-palette (with
command-group and command-item), sortable-list (with sortable-item), split
(with split-pane), swap-button, team-switcher, money-input, phone-input,
shortcut-input, mention-input, color-picker (but not with `presetsOnly`, native
radios), swipe-actions (with swipe-action), pull-refresh, user-menu (a
dropdown), presence-stack (its tooltips and the "+K" popover), lightbox,
audio-player, dictation-button, sub-nav, save-bar, selection-bar, sidebar —
always (sub-nav only to toggle: its open state is rendered from PHP; tree's
structure, selection and open folders are rendered from PHP too). Plus ONE optional prop each on
checkbox (`indeterminate`), nav-item (`collapsedWhen`),
panel (`collapsible`, inline Alpine), filter-bar (`collapsible`),
skeleton-swap (`event`), trial-banner (`dismissKey`) and
announcement-bar (`dismissible`, and `dismissKey`, which
implies it), photo-grid (`lightbox`), link-preview (`dismiss`), TWO on checklist (`collapsible`, through panel, and
`dismissKey`), THREE on toast (`dismiss`, and the undo toast's `duration`
and `actionLabel`, inline Alpine: the timer is the countdown bar's CSS
animation, ended on `animationend`), THREE on input (`reveal`, `clearable`, and `expanding`, whose
opening is CSS and whose Escape and `shortcut` are the script's), kbd's
`shortcut` (its Mac drawing only), code-block's copy button
(on by default) and `expandable`, table's `tree` and `selectable` (its select-all box and Shift ranges),
top-nav's `collapseAt` (on by default: the drawer) and its groups' light
dismiss (inline Alpine over native details), page-header's
`collapseActions` (a dropdown), file-upload-item's and notification-item's
buttons, json-viewer's copy (on by
default; its nodes are native details), stat-tile's `roll` (the counter's), counter when its `value` is bound to Alpine state (`::value`; its
roll is otherwise an enhancement), and the pagination views' Livewire variants, whose scroll to
the top is an `x-on:click` that Livewire's bundled Alpine runs. Everything else
is plain Blade and CSS (stat-tile's count-up is a plain script it pushes to a
`scripts` stack), and nothing anywhere needs Livewire; the pagination views'
Livewire variants are opt-in. Counted from the directives in the views on
`next-2.0`, not from the docs.

**Needs the shared script:** otp-input (`dsOtp`), tag-input (`dsTagInput`),
number-field (`dsNumberField`), password-strength (`dsPasswordStrength`),
copy-button (`dsClipboard`, which is also documented for direct use),
toolbar (`dsToolbar`, `x-ds-glide.hover`), toggle-group (`dsToggleGroup`,
`x-ds-glide.hover`), popover (`dsPopover`, `x-ds-anchor`), hover-card
(`dsHoverCard`, `x-ds-anchor`), context-menu (`dsContextMenu`, `x-ds-anchor`
with its `at` box), theme-switcher (`dsTheme`), confirm-button (`dsConfirm`),
hold-button (`dsHold`), confirm-popover (`dsConfirmDialog`, on `dsPopover` and
`x-ds-anchor`), announcement-bar's dismissal (`dsDismiss`, which trial-banner's and
checklist's `dismissKey` reuse with the bar's collapse and pre-paint check),
and input's
`reveal` (`dsPassword`) and `clearable` (`dsClear`), tree (`dsTree`),
expandable-text and code-block's `expandable` (`dsClamp`), code-block's copy
(`dsClipboard`, through copy-button), filter-bar's `collapsible` (`dsPopover`,
`x-ds-anchor`), counter when bound to Alpine state (`dsRoll`), slider
(`dsSlider`), time-picker (`dsTimePicker`, `dsClear`, `x-ds-anchor`),
inline-edit (`dsInlineEdit`), command-palette (`dsCommandPalette`, in the
modal recipe's layer), sortable-list (`dsSortable`), split (`dsSplit`),
swap-button (`dsSwap`; copy-button shares its face recipe, partials/swap.php,
and its timer, shared/flag.js) and team-switcher (`dsTeamSwitcher`, on
`dsPopover`; its ranking is the command palette's, shared/rank.js, its list
keys shared/picker.js), money-input (`dsMoneyInput`; amounts as digit strings
in shared/money.js, mirrored by Support\Money; the caret in shared/caret.js),
phone-input (`dsPhoneInput`, on `dsPopover` and shared/picker.js; country data
in resources/data/countries.php, read by Support\Phone), shortcut-input
(`dsShortcutInput`, `x-ds-shortcut`; shared/shortcut.js, mirrored by
Support\Shortcut, also holds the palette's parse and match), mention-input
(`dsMention`, `x-ds-anchor` with its `at` box; ranking from shared/rank.js, the
list's place from `caretBox` in shared/caret.js, a mirror element; the server's
ids from Support\Mention), color-picker (`dsColour`, on `dsPopover`; colours
read and written by shared/colour.js, mirrored by Support\Colour and held to
tests/Fixtures/colour.json from both sides), date-picker and calendar
(`dsCalendar`, the picker's popover on `x-ds-anchor`; one grid,
partials/calendar-grid.blade.php drawn by Support\Calendar, whose date
arithmetic is mirrored by shared/dates.js and held to tests/Fixtures/dates.json
from both sides; without the script both post from native date fields, which
the script turns into hidden inputs; the 1.x picker's inline-Alpine grid was
retired in batch 18 and DatePickerContractTest pins what consumers rely on),
avatar-upload (`dsAvatarUpload`; its crop dialog is ds::modal; without the
script a plain file input and a Remove checkbox), swipe-actions (`dsSwipe`;
without the script its actions sit after the content), pull-refresh
(`dsPullRefresh`; without the script its Refresh button, a link or a submit),
sheet's snap points and drag (`x-ds-sheet`, an enhancement, so in
`ENHANCEMENTS`: without it the sheet opens at its natural height; every drag
goes through shared/drag.js, as split's and sortable's do), slider's `histogram` and `inputs`
(in `dsSlider`) and input's
`expanding` (`dsSearch`, partials/input-expanding.blade.php). Batch 21: table's
`tree` (`dsTreegrid`; structure counted by Support\TreeGrid, the keys
shared/tree-nav.js, which ds::tree now uses too; with JavaScript off every row
shows, `[@media(scripting:enabled)]:data-ds-row-hidden:hidden`), json-viewer
(`x-ds-json`, an enhancement, so in `ENHANCEMENTS`: drawn by Support\Json from
partials/json.php as native details; copying through shared/copy.js, which
dsClipboard uses too), presence-stack (`dsPopover` for "+K", tooltips;
`x-ds-presence`, an enhancement, fades a departing face and announces) and
stat-tile's `roll` (counter's `x-ds-roll`). Batch 22: lightbox (`dsLightbox`
in the modal recipe's layer, `x-ds-lightbox` on its openers, an enhancement
in `ENHANCEMENTS`; swipe through shared/drag.js, pinch and the pan bounds
through shared/pan-zoom.js, which avatar-upload's crop now uses too) and
photo-grid's `lightbox` (renders one), audio-player (`dsAudio`; without the
script the native `<audio controls>`), dictation-button (`dsDictation`;
hidden until the script finds speech recognition) and link-preview's
`dismiss` (`dsDismiss`, the announcement bar's). photo-grid and link-preview
are otherwise plain Blade and CSS. Batch 24: response-feedback without an
`action` (`dsFeedback`, on `dsToolbar` and copy-button's `dsClipboard`),
starter-prompts' `for` and `select` (`x-ds-prompt`, an enhancement, so in
`ENHANCEMENTS`), citation's preview (`dsHoverCard`) and api-key-field's
reveal (`dsPassword`) and Remove (`dsConfirm`). Batch 25: save-bar
(`dsSaveBar`), selection-bar (`dsSelectionBar`), table's `selectable`
(`dsRowSelect`), and file-upload-item's and notification-item's buttons
(`dsEmit`). Batch 30C: sidebar (`dsSidebar`, in the core; one element as
rail and drawer, the drawer on the modal layer; its children read
`@aware(['dsSidebar'])` from View/Components/Sidebar.php). metric-ticker is plain Blade and
CSS: counters, a `marquee` utility in theme.css, and a pause flipped by press.js. icon-swap
and button-group's `expanding` are plain Blade and CSS, as are loader,
shimmer (the `shimmer` utility in theme.css), upgrade-prompt (its ✕ a
`data-ds-remove`, as the alert's), skeleton's `shimmer`, skeleton-swap (a crossfade
read from `aria-busy`, which Livewire's `wire:loading.attr` can set) and
checklist's items (native `details` sharing a `name`); user-menu is a
dropdown, with the script as an enhancement only. kbd (but for `shortcut`, whose
`x-ds-shortcut` is an enhancement only) and
filter-chip are plain Blade and CSS; a chip's `remove` and the bar's `reset`
are `data-ds-emit` buttons (press.js).
Batch 23 (agent activity): reasoning, agent-status, tool-call (with
tool-call-group), agent-plan (with agent-plan-step) and agent-timeline (with
agent-timeline-item) are plain Blade and CSS, host-driven, sharing one status
set mapped by Support\AgentState and drawn by partials/agent-mark.blade.php.
Their disclosures (and timeline-item's new `collapsible`) carry
`x-ds-keep-toggle`, an enhancement in `ENHANCEMENTS`
(behaviours/keep-toggle.js): it keeps the reader's open/closed over a
morph, refuses a close while focus is inside, and lets
`data-ds-open-required` open; without it the details follow the server.
tool-call's copy is json-viewer's and code-block's. Stick-to-bottom is
`flex-col-reverse`, the timeline fold a `peer/fold` toggle with rows marked
`data-ds-folded` in PHP (rows stay in place for Livewire's loop markers).
timeline-item gained `rail`, a `marker` slot and `collapsible`/`open` under
the unchanged-output rule (tests/TimelineUnchangedTest.php).
Batch 24 (chat building blocks): starter-prompts, sources (with source-card
and citation), response-feedback, agent-handoff, generation-stats,
api-key-field (with provider-keys) and provider-status (with
provider-status-item) are host-driven and render their state in PHP.
starter-prompts is links or submit buttons; `x-ds-prompt` (an enhancement
in `ENHANCEMENTS`, behaviours/prompt.js) adds a cancelable `select` and fills
the field named by `for` with a native `input` Event. response-feedback is
a form when given `action` and posts natively; `dsFeedback`
(behaviours/feedback.js) dispatches a cancelable `feedback` and, when nobody
posts, draws the pressed state, the follow-up and the thanks. Its follow-up
is an in-flow `details`, not a popover, so one set of fields posts with the
rating. citation is a ds::hover-card around a link to its card's anchor.
generation-stats' popover is a native `details` with inline Alpine
light-dismiss and `x-ds-anchor` as an enhancement. api-key-field refuses a
`value`, renders only the host's masked `hint`, and puts a hidden default
submit (intent=save) first so Enter never presses Remove (measured: the
first submit in tree order wins). provider-status's statuses are
Support\ProviderState; its pill holds the only live region, with the
overall state's words only. Support\Url (link-preview's URL rules) and
Support\Moment (timeline-item's time) were extracted with output
unchanged. ds::toolbar gained a `ghost` variant and ds::input a
`revealLabel`, both additive.
Batch 25 (app shell): top-nav (with top-nav-item) is a header and a named
nav; below `collapseAt` (a container query on its inner bar, which is the
container so the header is not the drawer's containing block) inline Alpine
swaps the items for a menu button and a ds::drawer that draws the items
only while open (`x-if`); a group is a native `details` disclosure with
inline Alpine light dismiss and `x-ds-anchor`, not a menu. page-header is
plain Blade on container queries; its `secondary` actions are data so they
can be drawn as buttons and as ds::dropdown items (`collapseActions`).
save-bar (`dsSaveBar`, behaviours/save-bar.js): sticky not fixed, a FormData
snapshot compared on input/change/reset and attribute mutations, or the
host's `data-ds-dirty` when `dirty` is a bool (Livewire's
`wire:dirty.attr`); native submit and reset with `form`; `discard` after a
reset; `guard`. selection-bar (`dsSelectionBar`) and table's `selectable`
(`dsRowSelect`, behaviours/selection.js): row boxes with stable ids, a
select-all cell rendered in PHP so a plain table is unchanged
(TableUnchangedTest), native `change` Events, a debounced status, select all
across pages through a disabled hidden input. file-upload's `files` and
file-upload-item (host-driven rows; FileUploadUnchangedTest) and
notification-item (with notification-group and notification-list; a
stretched link, Support\Moment times) dispatch their buttons' events through
`dsEmit` (behaviours/emit.js: `data-ds-emit` and `data-ds-emit-detail`,
in place of inline handlers). button gained `badge`, additive.
`<x-ds::theme-script />` is a class component like
`ds::scripts`, plain inline JavaScript with no Alpine and no script. segmented-control
uses `x-ds-glide` as an enhancement only, and dropdown, select, combobox
and tooltip use `x-ds-anchor` as an enhancement only: each works
without the script exactly as in 1.x, and with it stays on screen. counter
uses `x-ds-roll` as an enhancement only: without it the server's number is
shown and a morph changes it, with it the digits roll. bar-chart, line-chart,
donut-chart, split-bar, waffle-chart, activity-rings, slope-chart,
funnel-chart, radar-chart and treemap use
`x-ds-chart` as an enhancement only: without it each is a static
`role="img"` image (SVG, or plain elements for the split bar and the waffle)
named by its generated summary, with it a readout, keyboard access to every
mark and legend toggles. scroll-area uses
`x-ds-scroll-shadows` as an enhancement only, and only where the browser has
no scroll-driven animations: its shadows are CSS, its scrolling native.
scroll-area and code-block use `x-ds-scroll-region` (batch 30D, in the
core, in `ENHANCEMENTS`) to keep the box a Tab stop, and code-block's
region a landmark, only while it scrolls: the server's markup errs towards
a stop, the directive measures. timeline (with
timeline-item and timeline-group) is plain Blade and CSS. See the
shared script section.

**Plain Blade and CSS, no script, by design:** rating, chip-group (with chip)
and radio-cards (with radio-card) are native radios or checkboxes styled by
`has-checked:` and sibling variants. Their groups learn about their children
from the rendered slot (a component's slot renders before the component), and
write the host's `wire:model` / `x-model` onto every child input through a
`data-ds-*-input` hook; see specs/chip-group.md. segmented-control (with
segment) is built the same way, and slides a highlight when the script is
there. button-group is plain Blade too: joins by custom properties its
buttons' corners read. sparkline, gauge and activity-heatmap are plain Blade
too, SVG and a table drawn by `Support\Chart`, whose geometry, ticks, number
formatting and generated summaries are unit-tested with exact strings in
tests/ChartTest.php; their classes are looked up from the recipe in
resources/views/partials/chart.php.

**How those behaviours are written** (batch 02 set the pattern): the Blade view
renders the whole correct state, value and disabled flags included, and marks
the parts with `data-ds-*` hooks; the behaviour finds them in `init()`, wires
its listeners on `this.$el` and removes them in `destroy()`, and exposes
nothing else. The script never adds a class: a consumer's Tailwind only sees
classes in resources/views, so visual state travels as an attribute
(`hidden`, `aria-pressed`, `data-level`) that a variant in the view reads, and
a cloned `template` carries any markup the script has to create. The strings a
behaviour speaks are passed in from the view, from the language file.

**Words go through `lang/en` (batch 30D).** A component's own words are
`__('ds::forms.…')` or `__('ds::script.…')`, a group handed to the script
whole is `Support\Words::of('forms.calendar')` (English fills what a
locale leaves out, in English order), and a prop for the word still wins.
The script's JS has no English fallback (`options.more ?? ''`): the view
always passes it. StrayLiteralsTest holds the translated views
(`TRANSLATED`) and the JS to zero and ratchets the rest (`REMAINING`, may
only go down; `php tests/Fixtures/stray-literals.php` lists them). Moving a
component's words: add it to `TRANSLATED`, lower `REMAINING`, prove the
English unchanged with the fixtures. TranslationTest renders the French
fixture locale in tests/Fixtures/lang/vendor/ds/fr.

The alert's dismiss used to be Alpine's `@click`, then a plain `onclick`:
with `@click` the ✕ rendered, looked pressable, and did nothing at all in a
host without Alpine. **No view prints an inline handler (batch 30D):** a
Content Security Policy without 'unsafe-inline' refuses every `onclick`, so
the presses that need no Alpine are data attributes read by one document
listener in the core, `resources/js/press.js` (`data-ds-emit`,
`data-ds-remove`, `data-ds-ticker-pause`, the colour picker's fields).
InlineHandlersTest fails on any `on…=` attribute in a rendered specimen, and
the behaviour suite renders every specimen under a nonce-only policy and
fails on any violation. An inline `<script>` a view prints carries the
`nonce` prop or, failing that, `Vite::cspNonce()`.

`modal`, `drawer` and `sheet` emit Alpine directives and own no state — the host
declares `open`, the component reads and writes it. `dropdown` and `tooltip`
scope their own, because their state is local to one trigger and a kebab menu per
table row would otherwise need a wrapper `x-data` each. `accordion` scopes which
section is open, because exclusivity is a relationship between the items.
`select`, `combobox`, `date-picker` and `file-upload` scope their UI state — the
open flag, a mirror of the chosen label, the file list — while the FORM value
posts through a real input exactly as a native control would.

Modal's and drawer's focus traps are written out longhand rather than using
`@alpinejs/focus`: **Alpine skips a directive it has no handler for**, so in a
host without the plugin `x-trap` is not an error, it is nothing at all — and
`aria-modal="true"` becomes a claim the DOM does not honour.

**Components render their state correctly before Alpine boots.** `select`
renders the selected option's tick and the trigger's colour from PHP, so there
is no flash of wrong state on first paint and the markup is right in anything
that never runs the JS. Bind for what moves; render what does not.

## Known gaps

Kept here so nobody has to rediscover them. Roughly in the order worth closing.

**1. Closed in batch 06: the older overlays now know where the viewport edge
is.** `dropdown`, `select`, `combobox`, `date-picker` and `tooltip` each took a
placement and trusted it, and the behaviour suite only REPORTED the cost ("runs
N px below the fold", a floor that grew with the specimen page: the date picker
read 106px). All five are on `x-ds-anchor` now (see the shared script section),
and the suite's "overlay edges, enforced" group fails any that leaves the
viewport at the bottom or right edge, does not flip, or is clipped by an
`overflow: hidden` box; a combobox at the foot of a modal body, which is
`overflow-y-auto`, has a group of its own. What remains:

- **Without the script** the five behave as in 1.x: the anchor is an
  enhancement on them, so a host that skips `ds::scripts` gets the old
  placement, clipping and all, and no error.
- **A transformed, filtered or contained ancestor still clips.** The anchor
  finds such an ancestor (it becomes the containing block of anything fixed)
  and lands beside the trigger anyway, but that ancestor's own `overflow` and
  its scale are not undone. The ancestor is looked for once per open and on
  resize, so one that gains or loses a transform while a panel is open (a
  combobox opened during a modal's 200 ms scale-in) is not noticed until the
  next resize or reopen.
- **Below `margin`** (8px from the window edge) nothing is drawn: a panel taller
  than both sides is capped at the larger with a scroll inside.

**2. The npm package is unpublished.** `@shipbytes/design-tokens` does not exist
on the registry, so the `import { tokens } from '@shipbytes/design-tokens'` path
in the README does not work yet. Irrelevant to Blade consumers — the composer
package ships `dist/` — and only blocks a JS project.

**3. Closed in batch 30D: `fg-muted` and `danger` reach AA on the app's own
ground.** They were 4.39:1 and 4.33:1 on `surface-sunken` in light. The owner
chose to darken the two text tokens rather than lighten the ground: `fg-muted`
is zinc-500 at 54.1% lightness (`#6e6e78`, 4.60:1), `danger` is red-600 a
quarter of the way to red-700 (`#df000a`, 4.62:1); dark is unchanged (7.56,
6.93). Both pairs are REQUIRED in `test-tokens.mjs` now. They are literal
oklch values in color.semantic.json, not primitives, on purpose: the next
primitive (zinc-600, red-700) is far darker than AA needs.

**4. Closed in batch 06: every view is on the motion tokens.** The components
built before 2.0 had plain `transition ease-out duration-150` and the like, not
`motion-safe:`, with literal numbers. They now use the token utilities behind
`motion-safe:` (the tokens were derived FROM those numbers, so the timings at
rest are unchanged, and the documentation screenshots are byte for byte the
same). Hover and colour transitions that had no curve of their own moved from
Tailwind's default curve to `ease-enter` at the same 150 ms. `test-tokens.mjs`
scans every view and fails on a literal `duration-NNN`, an `ease-*` that is not
a token, a bare `x-transition`, or a transition or animation with no
`motion-safe:` and no `motion-reduce:` branch.

**5. The gallery cannot show `sheet` or `bottom-nav`.** Both are `lg:hidden`, and
the gallery is a page a person opens on a desktop, so at that viewport they
render nothing. The gallery's sheet section is hand-drawn markup for this reason
and is the one place in it that is not the real component. `bottom-nav-item` is
not affected: the media query is on the bar, so the gallery shows real items in a
bar drawn to match, and `RendersComponentsTest` requires it there. The documentation
screenshots DO show them, because that script drives a 1000px viewport on
purpose. An `<iframe>` at phone width would fix it.

The gallery also loads no Alpine, and `theme.css` ships the `[x-cloak]` rule,
so every overlay panel marked `x-cloak` stays hidden there: dropdown, select,
combobox, date-picker, popover, hover card (measured in batch 05), context
menu. The popover, hover card and context menu sections say so; the dropdown's note still claims its menus
"render open", which has been untrue since the rule shipped. Opening them needs
Alpine in the gallery, or a gallery-only rule that un-cloaks the panels.

**6. The accordion cannot be found by find-in-page.** It is the ARIA disclosure
pattern, so a collapsed section is `visibility: hidden` and the browser's own
find will not reveal it. `<details>` would give that for free, and was the other
candidate — see specs/accordion.md.

**7. A table row cannot be a link.** `table-row` never had the `href` its docs
described until v1.2.1; it rendered `<tr href>`, which nothing reads. The docs now
say to link a cell. A real whole-row target would need a stretched link from one
cell (an `after:absolute after:inset-0` on a `relative` row), which fights the
"no control inside a linked row" rule as soon as a row holds a checkbox. Not built
until a screen needs it more than a trailing View button.

**8. Components deliberately NOT built**, so nobody adds them by reflex:

- **Server-side filtering for `combobox`.** It filters the list you pass it, in
  the browser. A searchable list too large to send needs a search callback, and
  a callback is a backend contract — the one thing nothing here has.
- **Upload transport for `file-upload`.** It is a field, not an uploader.
- **A date-and-time picker.** Two questions; a control that answers both does
  neither well.
- **Rich text.** It has not come up; `mention-input` is a plain textarea on
  purpose.

## The docs site (shipbytes.dev)

**https://shipbytes.dev/docs/design-system is generated from this repo**, by the site's
`scripts/sync-packages.mjs` at every site build. It clones **master** and reads:

| In this repo | On the site |
|---|---|
| `docs/getting-started.md` | `/docs/design-system` (the landing page) |
| `docs/README.md` | `/docs/design-system/components` **and the sidebar**: a component whose page is not in this table is missing from the navigation, and the site build warns |
| `docs/components/<slug>.md` | `/docs/design-system/components/<slug>` |
| `specs/README.md`, `specs/<slug>.md` | `/docs/design-system/specs`, `/specs/<slug>` |
| `docs/images/<slug>.png` | the screenshot on that component's page |
| `CHANGELOG.md` | `/docs/design-system/changelog` (the site reads it when it exists, and falls back to the git tags; a release's section is also its GitHub release notes) |

Nothing on the site is written by the site. It converts these files, so the "seven
things" above are what the public documentation is made of, and a stale number here
(getting-started said "six" Alpine components for two releases while the code had ten)
is published as-is. **Counts and lists exist in four places:** README.md,
`docs/getting-started.md`, `docs/README.md` and the State section of this file. Adding a
component updates all four.

`tests/ComponentListsTest.php` holds the lists and the total to the views, the one
source (`tests/Components.php`, which also owns the sub-component → parent map the
render test uses): every view needs a row in `docs/README.md` and in `specs/README.md`
(a sub-component through its parent's row), a name in README's "What you get" and in
the State list here, and every stated total must equal the number of views. A total
is written **"N Blade components"** or "N accessible components" (digits or words),
or "Built — N components" here; that phrase is how the test finds one, so write a
total no other way, and never use it for a smaller count. Several batches
corrected a stale list by hand; that is now a red `npm test`.

Rules the conversion imposes on the Markdown:

- Plain GFM. The first paragraph after the H1 becomes the page's meta description and
  social card text; H2s become sidebar sections and anchors. No raw HTML.
- Links resolve through the mapping above: `components/x.md`, `../getting-started.md#alpine`
  and `../../specs/x.md` work; anything else 404s on the site.
- Images as `![Alt](../images/<slug>.png)`, one light-and-dark image per component,
  from `npm run build:docs`.
- A callout `> **Needs Alpine.** See [getting started](../getting-started.md#alpine).`
  on every page of the ten Alpine components, and "— needs Alpine" in that
  component's row in `docs/README.md` ("— needs Alpine and the script" for the
  seven that use the shared script, whose callout is the one above).

**Merging to master rebuilds the site automatically** (GitHub push webhook → the
rebuild Worker → the site's deploy workflow, ~2 minutes; branches and tags are
ignored). So do not merge a half-finished component to master: work on a branch until
the page, the table row and the screenshot exist. After merging, open
`https://shipbytes.dev/docs/design-system/components/<slug>/` and check the page, the
image and the sidebar entry.

The site repo is `shipbytes/shipbytes.dev` (local: `/var/www/shipbytes.dev`). The
converter lives there; if a Markdown construct renders wrongly on the site, the fix is
usually in `scripts/sync-packages.mjs`, not in rewriting the docs around it.

## Releasing

Tag `vX.Y.Z` and push tags — that is what `composer require ^1.0` resolves. A
consumer picks it up with `composer update shipbytes/blade-ui`.

```bash
npm test && npm run build
git tag -a v1.1.0 -m "…" && git push origin master --tags
```

**1.0.0 is the first tag of this history.** The repository was flattened to a
single commit before it, so there is nothing before v1.0.0 to compare against —
and the version is a real 1.x, not a 0.x: the component API is stable, and a
breaking change to a prop or a token name bumps the major.

**2.0.0 is the next release**, and it is assembled on `next-2.0`, one batch
branch and one PR at a time. Nothing on `next-2.0` is tagged or merged to master
until the owner says so; master stays on 1.x and keeps feeding the docs site
in the meantime. `RELEASE.md` is the owner's checklist for the merge, the tag,
Packagist and the docs site; `CHANGELOG.md` has a section per release, and
`docs/components/upgrading.md` is what a 1.x app reads (`OneXApiTest` holds
the 1.x props and slots, and fails on a prop added to a 1.x component that
the page does not list).
