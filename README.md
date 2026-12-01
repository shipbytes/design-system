<p>
  <a href="https://shipbytes.dev">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="docs/images/shipbytes-dark.svg">
      <img src="docs/images/shipbytes-light.svg" alt="Shipbytes" width="184" height="36">
    </picture>
  </a>
</p>

# Shipbytes Design System

A design system for Laravel and Blade, with design tokens any other stack can
use from plain CSS or JavaScript.

**170 Blade components**, a spec and a documentation page for each, design tokens
with light and dark values, and three test suites — including one that drives
every interactive component in a real browser.

It was extracted from a production dashboard rather than designed in the
abstract, which is why the specs argue from measured usage — "zinc-500 was the
most-used class, 850 times" — instead of taste. Those numbers are the evidence
for each rule; the app they came from is not otherwise relevant.

## Which package do I need?

The system ships as separate packages on separate registries. Pick by what you
are building in, not by name:

| You are building | Install | Where |
|---|---|---|
| **Laravel + Blade** (with or without Livewire) | `shipbytes/blade-ui` | Composer |
| **React** | `@shipbytes/react` is **no longer maintained**. Use `@shipbytes/design-tokens` | npm |
| **Vue** | `@shipbytes/vue` **will not be built**. Use `@shipbytes/design-tokens` | npm |
| **Anything else** — plain HTML, Svelte, a chart library | `@shipbytes/design-tokens` | npm |

**A Blade project needs nothing from npm.** The Composer package ships the
compiled CSS; the install is one `composer require` and three lines of CSS. Add
`@shipbytes/design-tokens` only if your own JavaScript needs the token *values*
— a chart palette reading `tokens.js` rather than repeating hex literals.

**Laravel with Inertia + React?** Skip `blade-ui` — 170 Blade components you
cannot render are not useful — and take `@shipbytes/design-tokens`: the same
`tokens.css` and `theme.css`, so your own React components draw from the same
values. If you have both, Blade marketing pages and a React app behind login,
take both, and the two share one set of tokens.

> **The system is the Blade package.** `@shipbytes/react` is no longer
> maintained and `@shipbytes/vue` will not be built. Everything below is the
> Blade package.

## Start here

**Documentation with screenshots, a page per component, the tokens and the specs: [shipbytes.dev/docs/design-system](https://shipbytes.dev/docs/design-system).** The same pages are the Markdown below, rendered.

| | |
|---|---|
| **[docs/getting-started.md](docs/getting-started.md)** | Install, three lines of CSS, dark mode, Alpine |
| **[Upgrading from 1.x](docs/components/upgrading.md)** | What to add, and every change a 1.x app can notice |
| **[Translating](docs/components/translating.md)** | The components' words in your language: the `ds::` language files |
| **[CHANGELOG.md](CHANGELOG.md)** | What each release changed |
| **[docs/](docs/)** | A page per component: screenshot, props, examples |
| **[Blocks](docs/README.md#blocks)** | Seventeen whole screens to copy, from sign in and the app shell to settings, a data table and a dashboard |
| **[specs/](specs/)** | Why each component works the way it does |
| `dist/gallery.html` | Every component on one page, both themes |

## Why this is token-first

The obvious approach — share components — does not survive contact with a real
app. The source dashboard's markup was deeply bound to Livewire: roughly 1,100
directives, and the worst of it structural rather than cosmetic (`$wire.$watch`
driving autosave, a `morph.updated` hook recalculating layout, 33 `wire:ignore`
islands, and `wire:loading` as the *only* representation of loading state —
there was no `isLoading` variable to port).

Any behaviour layer has to be rewritten per framework regardless. What genuinely
travels is:

| Layer | Portability |
|---|---|
| **Tokens** | Perfect. One CSS file every framework consumes. |
| **Recipes** — the class strings per variant/size/state | Near-perfect. |
| **Specs** — anatomy, variants, states, a11y contract | As documentation. |

Implementations are thin leaves on top of that, not the shared thing.

## Layout

One repository ships two packages: the composer package
`shipbytes/blade-ui` and the npm package `@shipbytes/design-tokens`.

```
composer.json     shipbytes/blade-ui  — lives at the ROOT, because that is
package.json      @shipbytes/design-tokens   where Composer looks for it

src/              the service provider, and the ds::scripts include
config/           blade-ui.php (icon aliases, default icon size, the script's route)
resources/views/  the Blade components, and the pagination views
resources/js/     the source of the package's script (built into dist/)
lang/en/          the components' own words, through __('ds::…'); see Translating

tokens/           DTCG source — the only files you edit by hand
dist/             generated; do not edit
specs/            component contracts, written alongside each implementation
icons/            which Heroicons the system uses, and their v2 names
scripts/          build and test
```

## Install in a new Laravel project

Every step below was run against a fresh `laravel/laravel` (Laravel 12, which
already ships Tailwind v4) and verified in a browser, light and dark.

**You do not need npm for a Blade project.** The composer package ships the
compiled CSS and the script. The npm package exists for consumers that are not
Blade.

### 1. Install

```bash
composer require shipbytes/blade-ui
```

The service provider is auto-discovered. `blade-ui-kit/blade-heroicons` comes
along as a dependency — nothing else to install.

> **Verified end to end for 1.x**: `composer require` from GitHub into a
> `laravel new` app, three lines of CSS, built with the app's own Vite: every
> component rendered styled in both themes, with no JavaScript errors and
> nothing else configured. 2.0 installs the same way, plus the script include
> below; its components are rendered through a real Laravel (testbench) and
> driven in a real browser by the test suites.

**Requires** PHP 8.2+, Laravel 11, 12 or 13, and Tailwind CSS v4. **Browsers:**
the ones Tailwind CSS v4 supports (Chrome and Edge 111+, Safari 16.4+,
Firefox 128+). A few touches are progressive on top of that, and fall back
quietly where missing: scroll-driven shadows, view transitions on a theme
change, the `scripting` media query (older Safari shows the no-script layout
of the sidebar and the tree table), the EyeDropper and speech recognition.

### 2. Three lines in `resources/css/app.css`

```css
@import 'tailwindcss';

@import '../../vendor/shipbytes/blade-ui/dist/tokens.css';
@import '../../vendor/shipbytes/blade-ui/dist/theme.css';
@source '../../vendor/shipbytes/blade-ui/resources/views';
```

**The `@source` line is not optional.** Tailwind only scans `resources/`, so
without it every class the components emit is discarded as unused and they
render completely unstyled — with no error, because "unused" is not a failure.
This is the single most likely thing to go wrong.

`theme.css` brings its own `@custom-variant dark`, so `dark:` is bound to a
class rather than the OS preference and a theme toggle can override the system
setting. Nothing to add for that.

### 3. One line in your layout's `head`, above Alpine

```blade
<x-ds::scripts />
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3/dist/cdn.min.js"></script>
```

The package's own script: the behaviours several components share, registered
with Alpine. It is served from a route the package registers, at a URL carrying a hash of the
file, so browsers cache it for a year and an update is a new URL: nothing to publish and no
build step. A page loads a core of about 60 kB (20 kB compressed) and only
the parts its components use, 1 to 4 kB compressed each; everything together
is about 182 kB (60 kB compressed). The parts need **Alpine 3.11 or later**.
With Livewire, which brings its own Alpine, the include alone. If
you bundle Alpine yourself, `Alpine.plugin()` the ES module instead; see
[getting started](docs/getting-started.md#3-add-the-script).

### 4. Use the components

```blade
<x-ds::button>Save</x-ds::button>
<x-ds::button variant="secondary">Cancel</x-ds::button>
<x-ds::badge tone="success">Active</x-ds::badge>

<x-ds::panel title="Recent activity">
    <x-ds::panel-row>Signed in</x-ds::panel-row>
</x-ds::panel>

<x-ds::input name="email" label="Email address" />
```

Dark mode is a `dark` class on `<html>`. Nothing else changes.

### Documentation

**[docs/](https://github.com/shipbytes/design-system/tree/master/docs)** — a page per component: a screenshot in both themes, the full
prop table, examples, and the mistakes worth avoiding. Start at
[docs/getting-started.md](docs/getting-started.md).

`dist/gallery.html` shows every component at once, rendered from the real
source, in both themes.

### What you get

170 Blade components, plus the pagination views.

**Layout & content** — `panel` `panel-row` `table` `table-cell` `table-row`
`stat-tile` `empty-state` `skeleton` `skeleton-swap` `loader` `shimmer`
`progress` `usage-meter` `upgrade-prompt` `checklist` `checklist-item` `accordion`
`accordion-item` `code-block` `kbd` `divider` `expandable-text` `scroll-area` `split`
`split-pane` `swipe-actions` `swipe-action` `pull-refresh` `page-header`
`selection-bar` `notification-list` `notification-group` `notification-item`
**Forms** — `input` `select` `combobox` `checkbox` `checkbox-group` `radio` `radio-group`
`radio-cards` `radio-card` `chip-group` `chip` `rating` `switch` `date-picker`
`calendar` `file-upload` `file-upload-item` `save-bar` `avatar-upload` `otp-input` `tag-input` `number-field` `password-strength`
`slider` `time-picker` `inline-edit` `sortable-list` `sortable-item`
`money-input` `phone-input` `shortcut-input` `mention-input` `color-picker`
`button` `copy-button` `swap-button` `confirm-button` `hold-button` `button-group` `segmented-control` `segment`
`toggle-group` `toggle` `toolbar` `toolbar-button` `toolbar-separator`
`theme-switcher` `filter-bar` `filter-chip`
**Navigation** — `top-nav` `top-nav-item` `sidebar` `nav-item` `sub-nav` `bottom-nav` `bottom-nav-item` `tabs` `tab`
`tab-panel` `link` `breadcrumb` `breadcrumb-item` `stepper` `step` `tree` `tree-item`
`user-menu` `team-switcher`
**Overlays** — `modal` `drawer` `sheet` `sheet-item` `dropdown` `dropdown-item`
`popover` `confirm-popover` `hover-card` `context-menu` `tooltip` `toast`
`toast-region` `command-palette` `command-group` `command-item` `share-sheet`
**Data** — `counter` `sparkline` `gauge` `activity-heatmap` `bar-chart`
`line-chart` `donut-chart` `split-bar` `waffle-chart` `activity-rings`
`slope-chart` `funnel-chart` `radar-chart` `treemap` `timeline`
`timeline-item` `timeline-group` `metric-ticker` `json-viewer`
**Marks** — `icon` `icon-swap` `avatar` `avatar-group` `presence-stack` `badge` `alert` `announcement-bar`
`trial-banner`
**Media** — `photo-grid` `lightbox` `link-preview` `audio-player` `dictation-button`
**AI** — `reasoning` `agent-status` `tool-call` `tool-call-group` `agent-plan`
`agent-plan-step` `agent-timeline` `agent-timeline-item` `starter-prompts`
`sources` `source-card` `citation` `response-feedback` `agent-handoff`
`generation-stats` `api-key-field` `provider-keys` `provider-status`
`provider-status-item`

Wire pagination up in a service provider:

```php
Paginator::defaultView('ds::pagination');
Paginator::defaultSimpleView('ds::simple-pagination');
```

Inside a Livewire component with `WithPagination`, return
`'ds::pagination-livewire'` from `paginationView()` (and
`'ds::simple-pagination-livewire'` from `paginationSimpleView()`), so page
changes call the component instead of reloading the page.

**No Livewire required** — the package depends on `illuminate/support`,
`illuminate/view` and `blade-heroicons`, and nothing else. It works the same in a
plain Blade view or inside a Livewire component.

Fifty-two need [Alpine](https://alpinejs.dev) (3.11 or later) — **`modal`,
`drawer`, `sheet`, `dropdown`, `select`, `combobox`, `date-picker`,
`accordion`, `file-upload`, `tooltip`, `sub-nav`, `user-menu`, `otp-input`,
`tag-input`, `number-field`, `password-strength`, `copy-button`, `toolbar`,
`toggle-group`, `popover`, `hover-card`, `context-menu`, `theme-switcher`,
`confirm-button`, `hold-button`, `confirm-popover`, `tree`,
`expandable-text`, `slider`, `time-picker`, `inline-edit`, `command-palette`,
`sortable-list`, `split`, `swap-button`, `team-switcher`, `money-input`,
`phone-input`, `shortcut-input`, `mention-input`, `color-picker`, `calendar`,
`avatar-upload`, `swipe-actions`, `pull-refresh`, `presence-stack`,
`lightbox`, `audio-player`, `dictation-button`, `save-bar`, `selection-bar`,
`sidebar`** — and all but eleven of those (the 1.x overlays, `accordion`,
`file-upload`, `tooltip`, `sub-nav` and `user-menu`) need the package's
script as well. Each is drawn complete by the server first, so without
JavaScript most still work: the date picker and calendar post from native
date fields, the avatar upload is a plain file input, the sortable list posts
the server's order. A few more components use Alpine for one optional prop
(a checkbox's `indeterminate`, an input's `reveal`, a panel's
`collapsible`…); the charts, `segmented-control`, `counter`, `scroll-area` and
the dropdown, select, combobox and tooltip use the script only as an
enhancement. Everything else is plain Blade and CSS. The full list, prop by
prop, is in [getting started](docs/getting-started.md#alpine).

**The JavaScript rule:** the package's script is its own code and core Alpine,
nothing else at runtime: no Alpine plugin (no `focus`, `anchor`, `collapse`),
no other library. It uses native browser APIs, with a fallback where support
is partial. Alpine itself is never bundled; your page (or Livewire) brings it.

They hold no state of their own — the host declares it and the component reads
it, which is what keeps the same markup usable from plain Blade, Livewire or
Volt:

```blade
<div x-data="{ confirmOpen: false }">
    <x-ds::button @click="confirmOpen = true">Delete</x-ds::button>
    <x-ds::modal open="confirmOpen" title="Delete report?" size="sm">…</x-ds::modal>
</div>
```

`dropdown`, `tooltip`, `popover`, `hover-card` and `sub-nav` scope their own
state, so a menu or a tip per table row needs no wrapper. `select` posts
through a hidden input, so it submits in a plain form exactly like a
`<select>` — and it renders its selected state from PHP, so there is no flash
of the wrong option before Alpine boots.

A textarea and a native select are `input`'s `as="textarea"` and `as="select"`.
The native select is still the better choice on anything phone-first: it gets
typeahead and the platform's own scrolling for free. `x-ds::select` exists for
where the unstyleable native popup is the problem.

**Not built, on purpose:** server-side filtering for the combobox, an upload
transport for the file field, and a combined date-and-time picker. The reasoning
for each is in CLAUDE.md under Known gaps.

## Utilities the theme adds

Named after the job, not the colour:

```html
<div class="bg-surface text-fg border-border rounded-control shadow-raised">
  <p class="text-fg-muted text-body">Labels and meta</p>
  <button class="bg-surface-inverse text-on-inverse h-control-md rounded-control">Save</button>
  <span class="bg-success-tint text-on-success-tint rounded-full">Verified</span>
</div>
```

Radius and shadow are deliberately `control`/`panel`/`chip` and
`raised`/`float`/`overlay` rather than `sm`/`md`/`lg`. Reusing Tailwind's own
keys would not add names — it would **overwrite** them, silently resizing every
`rounded-*` already in the host app.

Motion is named the same way: an enter/leave duration for each kind of surface,
and one curve per direction.

```html
<div class="motion-safe:transition duration-popover-enter ease-enter">…</div>
```

`duration-{hint,popover,dialog,slide}-{enter,leave}` and `ease-enter` /
`ease-leave`. `ease-enter` is not `ease-out` renamed by accident: `ease-out` is
Tailwind's, and taking that key back would change it for the whole app.

## Other consumers

### Without Tailwind

Import `dist/tokens.css` and use the custom properties directly. Everything is
prefixed `--ds-` so it cannot collide with a host application's variables:

```css
.card {
  background: var(--ds-surface);
  color: var(--ds-fg);
  border: 1px solid var(--ds-border);
  border-radius: var(--ds-radius-control);
  box-shadow: var(--ds-shadow-raised);
}
```

### In JavaScript

> **Not published yet.** `@shipbytes/design-tokens` is not on the npm registry,
> so this import does not resolve today. Until it is, consume `dist/tokens.js`
> from a git dependency or a checkout. Blade projects are unaffected — the
> composer package ships `dist/`.

```js
import { tokens } from '@shipbytes/design-tokens';
tokens.semantic.accent;  // { light: 'oklch(54.6% …)', dark: 'oklch(70.7% …)' }
```

Chart palettes should read from here rather than repeating literals — that is
exactly how six separate admin chart palettes drifted apart in the first place.

## Working on the design system itself

```bash
npm install          # dev dependencies (Tailwind CLI, heroicons, Playwright)
composer install     # dev dependencies (testbench)
npm run build        # tokens/ and resources/js/ -> dist/
npm test             # tokens, script, render, then behaviour
npm run build:docs   # regenerate docs/images/
```

**No host application needed.** `scripts/render.php` boots Laravel through
testbench, so the gallery, the documentation screenshots and the behaviour tests
all render from a clean clone.

`npm test` is four suites:

**Tokens** — structure, WCAG contrast in both themes, theme collisions, and the
motion utilities.

**Script** — `dist/` is current with `resources/js/`, the script registers only
`ds`-prefixed names, once however many times it loads, and every behaviour a
component asks for is one the script registers.

**Render** — boots Laravel through testbench, renders every component, and
asserts that **every class a component emits has a rule** in CSS compiled the way
a consumer compiles it: from the Blade source, not from the rendered output. A
class composed at runtime never appears in the source, so it gets no rule, and
the element renders unstyled with nothing reporting it.

**Behaviour** — drives every interactive component in a real browser with real
Alpine: focus traps, arrow keys, and what the form actually posts. It loads the
package's script all three ways a host can: Alpine from a CDN, Alpine bundled
with `Alpine.plugin()`, and Livewire's own Alpine. It skips with
a warning if there is no Chromium (`npx playwright install chromium`), so a clean
clone still goes green — read the warning.

`tokens/` and `resources/js/` are edited by hand; `dist/` is generated.

## Dark mode

Driven by a `dark` class on the root element, not the OS preference, so a theme
toggle can override the system setting. `prefers-color-scheme` still applies
when nothing has been chosen explicitly; `class="light"` opts a subtree back out.
`ds::theme-switcher` and `<x-ds::theme-script />` (in the head, before the
CSS) are the toggle and the pre-paint snippet, if you want them ready-made.

Dark values live beside their light counterpart in the same token, under
`$extensions["shipbytes.dark"]`, so the two cannot drift apart. `npm test`
fails if any semantic token defines only one theme.

## Contrast

`npm test` checks every foreground/background pair the system actually pairs,
in both themes, against WCAG AA. Three pairs are deliberate, documented
advisories rather than failures — see the notes in `scripts/test-tokens.mjs`
and the rules in [specs/color.md](specs/color.md). The important one: the
Catalyst input outline sits at ~1.1:1 and leans on its fill, shadow and a
passing focus ring for affordance. That is a decision, not an oversight.

## Icons

The dashboard inlines 694 raw `<svg>` blocks with no icon package. They resolve
to 105 distinct Heroicons — but to a **mix of v1 and v2**, and v2 renamed 33 of
the names the app uses. `icons/icons.json` carries the resolved set with a
`v2Name` for every entry, derived by normalising path geometry rather than
matching strings (`npm run build:icons`). Standardise on v2; 12 icons keep their
name but were redrawn, which is accepted.

## Relationship to shipbytes/laravel-ui-kit

Deliberately none, for now. The kit ships auth pages and an admin shell for
Laravel and is already on Tailwind v4 with its own indigo palette. It can adopt
`dist/theme.css` later as a drop-in; until then the two will drift, which was an
accepted trade-off.
