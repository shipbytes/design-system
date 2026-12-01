# Shipbytes Blade UI — documentation

170 Blade components for Laravel, plus two pagination views. Presentation
only: no state, no framework assumptions beyond Blade itself.

**New here?** Start with [Getting started](getting-started.md) — install, three
lines of CSS, the one line that everything depends on, and the script include.

## Guides

### Upgrading and translating

| | |
|---|---|
| [Upgrading from 1.x](components/upgrading.md) | What to add, the names 2.0 reads as props, and every 1.x component whose output changed |
| [Translating](components/translating.md) | The `ds::` language files, publishing them, a second locale, and the words the script speaks |

## Components

Every page has a screenshot showing **light and dark side by side**, the full
prop table, copy-paste examples, and the mistakes worth avoiding.

### Forms

| | |
|---|---|
| [Button](components/button.md) | Does something, or goes somewhere |
| [Input](components/input.md) | Text field, textarea, native select |
| [OTP input](components/otp-input.md) | A one-time code, one box per character — needs Alpine and the script |
| [Tag input](components/tag-input.md) | Typed values kept as chips — needs Alpine and the script |
| [Number field](components/number-field.md) | A bounded number with step buttons — needs Alpine and the script |
| [Slider](components/slider.md) | A number, or a range of two, on a track — needs Alpine and the script |
| [Money input](components/money-input.md) | An amount, grouped for the locale as it is typed; posts a decimal string, never a float — needs Alpine and the script |
| [Phone input](components/phone-input.md) | A country from a searchable list and a number formatted as typed; posts E.164 — needs Alpine and the script |
| [Shortcut input](components/shortcut-input.md) | A keyboard shortcut set by pressing it; posts `mod+shift+k` — needs Alpine and the script |
| [Mention input](components/mention-input.md) | A textarea that suggests people after `@` (or `#` for anything else) and posts their ids beside the text — needs Alpine and the script |
| [Colour picker](components/color-picker.md) | A colour from a panel, typed in any common form, or from presets, with its contrast — needs Alpine and the script, but for presets alone |
| [Time picker](components/time-picker.md) | A time of day, typed or picked from a list; posts HH:MM — needs Alpine and the script |
| [Inline edit](components/inline-edit.md) | Text that turns into a field in place: rename a title, edit a cell — needs Alpine and the script |
| [Sortable list](components/sortable-list.md) | Rows put in order by drag, keyboard or buttons; posts the order — needs Alpine and the script |
| [Password strength](components/password-strength.md) | A strength hint for a new password, and `reveal` — needs Alpine and the script |
| [Copy button](components/copy-button.md) | Copies a value and confirms in place — needs Alpine and the script |
| [Swap button](components/swap-button.md) | A button whose face confirms what it did: Save to Saved, Follow to Following — needs Alpine and the script |
| [Confirm button](components/confirm-button.md) | A destructive button that asks in place first — needs Alpine and the script |
| [Hold button](components/hold-button.md) | Confirmed by holding it, or by pressing twice — needs Alpine and the script |
| [Rating](components/rating.md) | Stars to choose a score, or to show one |
| [Chip group](components/chip-group.md) | Pressable filter chips, one or many, or links |
| [Filter bar](components/filter-bar.md) | Search, controls, applied filters as chips, Clear all; folds on a phone |
| [Segmented control](components/segmented-control.md) | One of a few views or modes, side by side |
| [Button group](components/button-group.md) | Related buttons joined into one shape, the split button, and icon buttons that expand to their labels |
| [Toolbar](components/toolbar.md) | A row of tools that is one Tab stop — needs Alpine and the script |
| [Toggle group](components/toggle-group.md) | Buttons that stay pressed, one or many — needs Alpine and the script |
| [Theme switcher](components/theme-switcher.md) | Light, dark or system, remembered, with the pre-paint script — needs Alpine and the script |
| [Radio cards](components/radio-cards.md) | Card-shaped options to compare: plans, shipping |
| [Select](components/select.md) | Styled listbox — needs Alpine |
| [Combobox](components/combobox.md) | Filtering select, single or multiple — needs Alpine |
| [Switch](components/switch.md) | A setting that takes effect |
| [Date picker](components/date-picker.md) | A calendar popover, one date or a range, with presets — needs Alpine and the script |
| [Calendar](components/calendar.md) | A month grid, always visible: a day, a range or several, with markers — needs Alpine and the script |
| [File upload](components/file-upload.md) | Drop zone with local previews, and rows showing your uploader's progress — needs Alpine |
| [Save bar](components/save-bar.md) | "You have unsaved changes — Discard, Save" while a form differs from what it loaded with — needs Alpine and the script |
| [Avatar upload](components/avatar-upload.md) | A profile photo or logo, cropped square in the browser and posted as a file — needs Alpine and the script |
| [Checkbox](components/checkbox.md) | One independent yes/no |
| [Radio](components/radio.md) | One of a set, plus the group |

### Layout & content

| | |
|---|---|
| [Panel](components/panel.md) | Bordered card, with rows or free-form |
| [Table](components/table.md) | Rows of records, scrolling in its own box, with sortable headers and selectable rows; a tree table needs Alpine and the script |
| [Selection bar](components/selection-bar.md) | "3 selected", the bulk actions and Clear, over a selectable table; Select all across pages — needs Alpine and the script |
| [Notification list](components/notification-list.md) | A notification centre's rows: grouped, unread, a stretched link, inline actions, Mark as read |
| [Stat tile](components/stat-tile.md) | One number, with its change |
| [Metric ticker](components/metric-ticker.md) | A strip of live figures with changes and trends: wrapping, scrolling or a pausable marquee |
| [Accordion](components/accordion.md) | Sections that expand one at a time — needs Alpine |
| [Empty state](components/empty-state.md) | What a region says when it has nothing |
| [Skeleton](components/skeleton.md) | A picture of content that is still loading |
| [Skeleton swap](components/skeleton-swap.md) | Skeletons, then the content, in one place: a crossfade on `aria-busy`, with Livewire's `wire:loading` and no script |
| [Loader](components/loader.md) | A small busy indicator: spinner, dots, bars, pulse or morph, still under reduced motion |
| [Shimmer](components/shimmer.md) | A light band across "Thinking…" text |
| [Progress](components/progress.md) | How far along a task is, as a bar or a ring |
| [Usage meter](components/usage-meter.md) | An allowance and what fills it |
| [Upgrade prompt](components/upgrade-prompt.md) | A limit near or reached: the meter, what the next plan adds, the way to it; a gate in place of locked content |
| [Checklist](components/checklist.md) | Onboarding, "3 of 5 done": steps the host detects as done, each a link to the task |
| [JSON viewer](components/json-viewer.md) | A JSON document as a tree that opens and closes; keys, Expand all and node copying need Alpine and the script |
| [Code block](components/code-block.md) | Code to read and copy, with line numbers and highlighted lines; bring your own highlighter |
| [Kbd](components/kbd.md) | A key on the keyboard, inline in text |
| [Divider](components/divider.md) | A line across or up, with an optional word in the middle |
| [Expandable text](components/expandable-text.md) | Text held to a few lines with Read more — needs Alpine and the script |
| [Scroll area](components/scroll-area.md) | A bounded box that scrolls natively, with a quiet scrollbar and edge shadows |
| [Split](components/split.md) | Panes with a divider to drag between them, nested if need be — needs Alpine and the script |
| [Swipe actions](components/swipe-actions.md) | A list row that slides sideways to show its actions, with a More button for everyone else — needs Alpine and the script |
| [Pull to refresh](components/pull-refresh.md) | Pull a list down at its top to refresh it, with a Refresh button for everyone else — needs Alpine and the script |

### Data

| | |
|---|---|
| [Counter](components/counter.md) | A number that rolls its digits when it changes — the roll needs Alpine and the script |
| [Sparkline](components/sparkline.md) | A small trend with no axes: line, area or bars |
| [Gauge](components/gauge.md) | One reading against a range, as an arc, with thresholds |
| [Activity heatmap](components/activity-heatmap.md) | A count for every day, as a grid of shades |
| [Bar chart](components/bar-chart.md) | Values compared across categories: grouped or stacked, vertical or horizontal — the readout needs Alpine and the script |
| [Line chart](components/line-chart.md) | Values in order over time, up to eight series, with gaps — the readout needs Alpine and the script |
| [Donut chart](components/donut-chart.md) | The parts of one whole, with the total in the middle — the readout needs Alpine and the script |
| [Split bar](components/split-bar.md) | The parts of one whole as one bar, with room left if there is a total — the readout needs Alpine and the script |
| [Waffle chart](components/waffle-chart.md) | A share as cells of a 10 × 10 grid, one cell a percent — the readout needs Alpine and the script |
| [Activity rings](components/activity-rings.md) | Up to four goals as concentric rings, each against its own target — the readout needs Alpine and the script |
| [Slope chart](components/slope-chart.md) | A handful of items before and after, the change written on each — the readout needs Alpine and the script |
| [Funnel chart](components/funnel-chart.md) | Stages of a conversion, with the drop between each written out — the readout needs Alpine and the script |
| [Radar chart](components/radar-chart.md) | Up to four items scored across three to eight axes — the readout needs Alpine and the script |
| [Treemap](components/treemap.md) | The parts of a whole as nested rectangles, one level of groups — the readout needs Alpine and the script |
| [Timeline](components/timeline.md) | Events in order on a rail, with groups under sticky headings |

**Which chart?** Start from the question.

| The question | Use |
|---|---|
| One number, and is it changing? | [Counter](components/counter.md), in a stat tile with a [sparkline](components/sparkline.md) for the trend |
| One reading in a range, with bands (CPU, latency)? | [Gauge](components/gauge.md) |
| How busy was each day? | [Activity heatmap](components/activity-heatmap.md) |
| How do these categories compare? | [Bar chart](components/bar-chart.md), sorted; horizontal for long names |
| How did it move over time? | [Line chart](components/line-chart.md) |
| What is one whole made of? | [Split bar](components/split-bar.md) in a line, [donut chart](components/donut-chart.md) with the total in the middle, [waffle chart](components/waffle-chart.md) as a count of 100 |
| What share is one part? | [Waffle chart](components/waffle-chart.md) with one number, or a [progress](components/progress.md) bar |
| How far toward several goals? | [Activity rings](components/activity-rings.md) |
| What changed between two moments, item by item? | [Slope chart](components/slope-chart.md) |
| How many made it through each step? | [Funnel chart](components/funnel-chart.md) |
| How do a few items score across several qualities? | [Radar chart](components/radar-chart.md) for the overall shape; a grouped [bar chart](components/bar-chart.md) to compare exact scores |
| What is a whole made of, when it has many parts or groups of parts? | [Treemap](components/treemap.md) |
| How much of an allowance is used? | Not a chart: a [usage meter](components/usage-meter.md) |

### Navigation

| | |
|---|---|
| [Top nav](components/top-nav.md) | The horizontal app bar: brand, links, link groups, actions; folds into a drawer on a narrow bar |
| [Nav item](components/nav-item.md) | A row in the sidebar rail |
| [Sub-nav](components/sub-nav.md) | A rail section holding its pages — needs Alpine |
| [Sidebar](components/sidebar.md) | The app's nav column: a rail that folds to icons and remembers it, a drawer on a phone, one nav in both — needs Alpine and the script |
| [Bottom nav](components/bottom-nav.md) | The phone's primary navigation |
| [Tabs](components/tabs.md) | One row, several views |
| [Link](components/link.md) | Words you follow: underlined, in three colours that pass on every surface, external ones saying so |
| [Breadcrumb](components/breadcrumb.md) | Where this page sits |
| [Page header](components/page-header.md) | A page's title as its `h1`, with breadcrumb, status, description, actions that fold into More, and tabs |
| [Stepper](components/stepper.md) | Where someone is in an ordered flow |
| [Pagination](components/pagination.md) | Two Laravel paginator views, each with a Livewire variant |
| [Tree](components/tree.md) | Nested items: a file browser, a docs sidebar, a checkbox tree — needs Alpine and the script |
| [User menu](components/user-menu.md) | The account menu: avatar, who is signed in, your items, theme, a sign-out that POSTs — Alpine |
| [Team switcher](components/team-switcher.md) | Switch workspace or team, with a search when the list is long — needs Alpine and the script; a select or links without |

### Overlays

| | |
|---|---|
| [Modal](components/modal.md) | Blocks the page until it is answered — Alpine |
| [Drawer](components/drawer.md) | An edge panel to work in — Alpine |
| [Sheet](components/sheet.md) | The mobile form of either, with snap points and drag (those need the script) — Alpine |
| [Share sheet](components/share-sheet.md) | Who has access and the link: roles, general access, copy, the device's share sheet — posts as a form |
| [Dropdown](components/dropdown.md) | A menu of actions — Alpine |
| [Popover](components/popover.md) | Anything else anchored to a button: fields, a form — needs Alpine and the script |
| [Confirm popover](components/confirm-popover.md) | A question anchored to its button, with optional type-to-confirm — needs Alpine and the script |
| [Hover card](components/hover-card.md) | A preview of a person or a link on hover or focus — needs Alpine and the script |
| [Context menu](components/context-menu.md) | The dropdown's menu at the pointer: right-click, long press, Shift+F10 — needs Alpine and the script |
| [Command palette](components/command-palette.md) | Actions and destinations, searched from a shortcut (Cmd+K) — needs Alpine and the script |
| [Tooltip](components/tooltip.md) | A short label on hover or focus — Alpine |
| [Toast](components/toast.md) | Something already happened |

### Marks

| | |
|---|---|
| [Icon](components/icon.md) | A Heroicon, sized by the system |
| [Icon swap](components/icon-swap.md) | Two icons that turn into each other with their button's state: menu and close, play and pause |
| [Avatar](components/avatar.md) | A person or a thing, at a glance |
| [Avatar group](components/avatar-group.md) | A few faces from a larger set, overlapping |
| [Presence stack](components/presence-stack.md) | Who is here now, with status and activity; arrivals and departures animate — needs Alpine and the script |
| [Badge](components/badge.md) | A small label that annotates |
| [Alert](components/alert.md) | Something about the page you are on |
| [Announcement bar](components/announcement-bar.md) | A banner above the app for everyone: maintenance, a trial, news; dismissal needs Alpine and the script |
| [Trial banner](components/trial-banner.md) | "Your trial ends in 5 days", counted on the server, as a bar or a card; dismissal needs Alpine and the script |

### Media

| | |
|---|---|
| [Photo grid](components/photo-grid.md) | Photos as tiles: a grid, masonry or justified rows, "+N" past a maximum; its lightbox needs Alpine and the script |
| [Lightbox](components/lightbox.md) | Photos one at a time, large, with swipe, zoom and thumbnails — needs Alpine and the script |
| [Link preview](components/link-preview.md) | A URL as a card from metadata your server fetched, with the safe-fetching recipe; dismissal needs Alpine and the script |
| [Audio player](components/audio-player.md) | A recording with its own controls, a waveform and a transcript that follows along — needs Alpine and the script |
| [Dictation button](components/dictation-button.md) | A microphone that types what is said into a field, where the browser can — needs Alpine and the script |

### AI

| | |
|---|---|
| [Showing agent activity](components/agent-activity.md) | How the five fit together on a page where an agent works, with a Livewire recipe |
| [Reasoning](components/reasoning.md) | "Thinking…" that becomes "Thought for 12 seconds", open while it runs and following the text |
| [Agent status](components/agent-status.md) | What an agent is doing right now, as a pill, a row or inline, announced once per change; the shared status set |
| [Tool call](components/tool-call.md) | One tool invocation with its arguments and result, approval, and a group that folds calls into "Used 4 tools" |
| [Agent plan](components/agent-plan.md) | The agent's plan as a live task list: statuses, the current step, substeps, a compact line |
| [Agent timeline](components/agent-timeline.md) | A run's trace on the timeline: markers by kind, a dashed rail ahead, earlier steps folded, follow |
| [Chat building blocks](components/chat-building-blocks.md) | How the seven below fit around a chat: an empty state, an answer with sources and feedback, a handoff, and a providers settings page |
| [Starter prompts](components/starter-prompts.md) | Suggested prompts on an empty chat, as chips or cards, that send, fill the message box or link |
| [Sources](components/sources.md) | Numbered source cards under an answer, and the citations in its text that preview them |
| [Response feedback](components/response-feedback.md) | Thumbs up and down, copy and your actions, with reasons and a comment after a thumbs down; needs Alpine and the script without an `action` |
| [Agent handoff](components/agent-handoff.md) | Work passing from one agent or person to another, as a row or a divider |
| [Generation stats](components/generation-stats.md) | Model, tokens, time, speed, cost and an unusual stop, on a line, a table or behind an info button |
| [API key field](components/api-key-field.md) | Enter, test, replace and remove a provider's key without the page ever holding it; a panel of them for several providers |
| [Provider status](components/provider-status.md) | Whether each provider is up, as a list or grid with recent checks, or one summary pill |

## Blocks

Whole screens built from the components above, to copy into an app and wire
up: the markup, what the host supplies, and the states that matter. A block
ships nothing of its own: no component, no script, no CSS. Each page's markup
is the exact Blade the test suite renders, so it compiles and passes the same
accessibility checks.

Block pages live in `components/` as `block-<name>.md`, because the docs site
renders only the pages under `components/`; their screenshots are
`images/block-<name>.png`, and `images/block-<name>-phone.png` for a whole
page.

**Every block assumes a [base layout](getting-started.md#a-base-layout)**,
a component that writes the document around it: the CSS, the theme script,
the package's script and Alpine in the head, and the app's ground on the
body. Each block's view is wrapped in `<x-layouts.base title="…">`, or,
for a screen inside the app, in `<x-layouts.app title="…">`: one of the two
app shells below, which wraps the base layout in the app's frame.

The blocks draw their own landmarks (header, `main`, footer), so the layout
draws none. Icons are Heroicons through [Icon](components/icon.md), which the
package already requires.

| | | |
|---|---|---|
| [Sign in](components/block-sign-in.md) | Email, then a six-digit code: wrong and expired codes, too many attempts, resend after a wait | ![](images/block-sign-in-thumb.png) |
| [Sign up](components/block-sign-up.md) | Name, email, a new password with its strength, the terms; field errors with a summary, then "check your inbox" | ![](images/block-sign-up-thumb.png) |
| [Two-factor setup](components/block-two-factor-setup.md) | Scan a QR code or type the key, confirm with a code, save the recovery codes; wired to Laravel Fortify | ![](images/block-two-factor-setup-thumb.png) |
| [Multi-step form](components/block-multi-step-form.md) | A four-step wizard: per-step validation, progress in the heading and focus moved to it, a review with Edit links, success; no script needed | ![](images/block-multi-step-form-thumb.png) |
| [Every input type](components/block-every-input.md) | Every form control, as it starts and with an error, with required and disabled in each section, section links and the save bar; the package's tests keep it complete | ![](images/block-every-input-thumb.png) |
| [App shell with sidebar](components/block-app-shell-sidebar.md) | The app's layout: workspace, pages and account in a sidebar that collapses to icons (remembered by a cookie) and is a drawer on a phone; search, notifications and the theme above the page | ![](images/block-app-shell-sidebar-thumb.png) |
| [App shell with top nav](components/block-app-shell-top-nav.md) | The other layout: everything in one bar with a menu group, folding into a drawer on a phone, and an optional second row for a section's pages | ![](images/block-app-shell-top-nav-thumb.png) |
| [Page header](components/block-page-header.md) | The top of a list page, a detail page and a settings page: actions that fold into More, the way back, status and people, tabs | ![](images/block-page-header-thumb.png) |
| [Command palette](components/block-command-palette.md) | Ctrl+K or Cmd+K anywhere: pages and actions from a config array, recent issues, empty and loading states; searching on the server with Livewire | ![](images/block-command-palette-thumb.png) |
| [Notification center](components/block-notification-center.md) | The bell and its unread count, a popover on a desktop and a drawer on a phone, mark as read, invitations answered in place, and a page of them all with All and Unread | ![](images/block-notification-center-thumb.png) |
| [Settings page](components/block-settings-page.md) | A workspace's settings, a form per section with its own save bar: name, address, logo and time zone; switches and choices; a grid of notification defaults; deleting it behind a typed confirmation; the settings nav the next four share | ![](images/block-settings-page-thumb.png) |
| [Team members](components/block-team-members.md) | Invite by email against a seat limit, pending invitations, roles changed in place and saved together, remove with a confirmation, the owner protected; filters, an empty match, every seat taken | ![](images/block-team-members-thumb.png) |
| [Roles and permissions](components/block-roles-permissions.md) | Built-in and custom roles, and a grid of permissions by role with a box per area that sets the lot, mixed when part granted; the owner locked; one role at a time on a phone | ![](images/block-roles-permissions-thumb.png) |
| [API keys](components/block-api-keys.md) | Keys with scopes, last use, expiry and status, filtered by tabs; a new key shown once with a copy button; revoke; wired to Laravel Sanctum | ![](images/block-api-keys-thumb.png) |
| [Billing overview](components/block-billing-overview.md) | The plan and its price, usage against each limit with an upgrade prompt near one, the card as words, billing details, invoices to download; a trial, a failed payment, a plan ending; the card form left to your payment provider | ![](images/block-billing-overview-thumb.png) |
| [Data table page](components/block-data-table-page.md) | A list to work through: search, filters with presets and chips, status counts, sorting, row selection with bulk Archive and Delete across pages, row menus, per page and pagination; loading, empty, no match and error; all of it plain links and forms | ![](images/block-data-table-page-thumb.png) |
| [Metrics dashboard](components/block-metrics-dashboard.md) | A period's numbers against the period before: today so far, four headline figures, a line, bars, a donut and a funnel, the busiest projects with sparklines, latest activity, goals as bars, rings and a gauge; loading and an empty period; every chart drawn on the server with its values as a table | ![](images/block-metrics-dashboard-thumb.png) |

## See everything at once

`dist/gallery.html` is a single self-contained page rendering **every** component
in both themes, with a token and type reference. Open it in a browser.

It is generated from the real components rather than drawn to look like them, so
if one is broken, the gallery is broken too.

## Which components need JavaScript

**No Livewire, ever.** The package requires `php`, `illuminate/support`,
`illuminate/view` and `blade-heroicons` — nothing else. Everything works in a
plain Blade view. The one opt-in exception is the pagination views' Livewire
variants, which emit `wire:click` for a component that uses `WithPagination`.

[Alpine](https://alpinejs.dev) — a single 15 kB script, not a framework — is
needed by fifty-two components, and by optional props on others:

| | Needs Alpine |
|---|---|
| `modal` `drawer` `sheet` `dropdown` `select` `combobox` `accordion` `file-upload` `tooltip` `user-menu` | **Always.** Their whole behaviour is state the browser has no markup for. |
| `otp-input` `tag-input` `number-field` `password-strength` `copy-button` `toolbar` `toggle-group` `theme-switcher` | **Always, and the package's script too.** Each renders its value from PHP and posts without JavaScript, but its behaviour is the script's. |
| `popover` `hover-card` `context-menu` | **Always, and the package's script too.** Without them the panel never opens. |
| `confirm-button` `hold-button` `confirm-popover` | **Always, and the package's script too.** Without them each renders its first face and does nothing, so no single press ever carries out the action. |
| `tree` | **Always, and the package's script too.** Without them it is drawn as PHP rendered it (open folders, the selection, every link reachable) and posts what it shows, but does not open, close or choose. |
| `expandable-text` | **Always, and the package's script too.** Without them the text is shown in full and no button appears. |
| `slider` `time-picker` `inline-edit` | **Always, and the package's script too.** Without them each is the native field it is drawn on and posts its value: a single slider works fully (its fill stays put) and a range's two thumbs can cross (a histogram stays as the server drew it, and `inputs` stay hidden), the time picker is the browser's own time field, and the inline edit is a plain field inside its form. |
| `command-palette` | **Always, and the package's script too.** Without them it stays closed and does nothing; keep a visible route to everything in it. |
| `sortable-list` | **Always, and the package's script too.** Without them it is a plain list in the server's order, which posts that order, with no handles. |
| `split` | **Always, and the package's script too.** Without them the panes are fixed at their sizes and the dividers are plain lines. |
| `swap-button` | **Always, and the package's script too.** Without them it shows the face the server drew and is an ordinary button that still submits or links. |
| `team-switcher` | **Always, and the package's script too.** Without them it is a native select in a form with a submit button, or a list of links. |
| `money-input` `phone-input` `shortcut-input` | **Always, and the package's script too.** Without them each is a plain field that posts: the money input a text field posting what was typed, the phone input a select and a tel field posting `name[country]` and `name[number]` rather than E.164, the shortcut input a text field holding the string. |
| `mention-input` | **Always, and the package's script too.** Without them it is an ordinary textarea posting its text, and the ids of the mentions the server found in it. |
| `color-picker` | **Always, and the package's script too**, but for `presetsOnly`, which is native radios and needs neither. Without them the browser's own colour input stands in for the panel, posting `#rrggbb`. |
| `date-picker` `calendar` | **Always, and the package's script too.** Without them each posts from native date fields (two for a range): the date picker shows them in place of its button, the calendar under the grid the server drew. |
| `avatar-upload` | **Always, and the package's script too.** Without them it is a plain file input posting the original photo, for the server to crop, and a Remove checkbox. |
| `save-bar` | **Always, and the package's script too.** Without them it is a row of Save and Discard at the end of the form, always shown: the form's own submit and reset. |
| `selection-bar` | **Always, and the package's script too.** Without them its actions always show and post the rows checked in the table; Clear selection and the table's select-all box are not drawn. |
| `swipe-actions` | **Always, and the package's script too.** Without them the actions sit after the row's content as ordinary buttons. |
| `pull-refresh` | **Always, and the package's script too.** Without them it is its Refresh button: a link, or a submit for its form. |
| `presence-stack` | **Always, and the package's script too**, for its tooltips and the "+K" popover. Without them the faces show, named, with their status. Its fade-out and `announce` are an enhancement on top. |
| `lightbox` | **Always, and the package's script too.** Without them its openers are plain links to the full photos. |
| `audio-player` | **Always, and the package's script too.** Without them it is the browser's own audio player, and its transcript plain text. |
| `dictation-button` | **Always, and the package's script too**, and a browser with speech recognition. Without them no button is shown. |
| `sheet` | Its snap points and drag need the package's script as well. Without it the sheet opens at its natural height. |
| `share-sheet` | **Never.** Its controls post as a form. With Alpine each change is also dispatched as an event, and the device share button appears where the browser has one. |
| `icon-swap` | **Never.** It reads its button's state from CSS. |
| `scroll-area` | **Never.** It scrolls natively. With Alpine and the package's script it also draws its edge shadows in a browser that cannot from CSS. |
| `sub-nav` | **Only to open and close.** Without it the section holding the current page is open and the rest are closed, as the server rendered them. |
| `counter` | **Never**, unless its `value` is bound to Alpine state. With Alpine and the package's script its digits roll; without them it shows the number the server rendered, and a re-render changes it. Bound with `::value`, it needs both. |
| `bar-chart` `line-chart` `donut-chart` `split-bar` `waffle-chart` `activity-rings` `slope-chart` `funnel-chart` `radar-chart` `treemap` | **Never.** With Alpine and the package's script, a readout on hover and focus, every mark reachable by keyboard, and legend toggles; without them each is a static SVG with a generated text alternative, which is complete. A treemap's links are links either way. |
| `segmented-control` | **Never.** With Alpine and the package's script, its highlight slides; without them, the chosen segment draws its own face, and nothing throws. |
| `input` | Only for `reveal` and `clearable`, which also need the package's script, and for `expanding`'s Escape and `shortcut`; an expanding search opens and closes from CSS without them. |
| `kbd` | Only for `shortcut`, and then only to draw it for a Mac: without Alpine and the script it shows Ctrl + K. |
| `table` | Only for `tree`, which also needs the package's script. With JavaScript off a tree table shows every row and no toggles. `selectable` boxes post without either; the select-all box and Shift ranges need both. |
| `top-nav` | Only to fold into its drawer (`collapseAt`, on by default) and to close a link group on Escape or a press outside. Without it the links wrap and a group is a native disclosure. |
| `page-header` | Only for `collapseActions`, whose More menu is a dropdown. Without it the secondary actions show as buttons. |
| `file-upload-item` `notification-item` | Only for their buttons (Cancel, Retry, Remove; Mark as read, Dismiss), which also need the package's script: each dispatches an event. Without them the rows show, and a notification is a link. |
| `json-viewer` | Only for its copy button (on by default), which needs Alpine; its keys, Expand all and node copying also need the package's script. Without them every node opens and closes natively. |
| `metric-ticker` | **Never.** Its marquee and pause button are CSS and a plain handler. With Alpine and the package's script its figures roll, as `counter`'s do. |
| `code-block` | Only for its copy button (on by default) and `expandable`, which also need the package's script. Without them the code shows and scrolls. |
| `filter-bar` | Only for `collapsible`, which also needs the package's script. |
| `panel` | Only for `collapsible`. Without it the body shows as `open` says. |
| `checkbox` | Only for `indeterminate`. Without it the box renders unchecked — which is what a screen reader announces, so the feature is absent rather than lying. |
| `nav-item` | Only for `collapsedWhen`. Omit it for a permanently expanded rail. |
| `sidebar` | **Always, and the package's script too.** Without them it is a column of links: beside the page from `drawerBelow` up, above it below that; it neither folds nor opens as a drawer. |
| `toast` | Only for `dismiss`, which takes an expression that removes the toast, and `duration` and `actionLabel`, the undo toast's timer and action. |
| `skeleton-swap` | Only for `event`. Its swap is CSS on `aria-busy`, which the server, Livewire's `wire:loading` or your own binding can set with no script. |
| `checklist` | Only for `collapsible`, and `dismissKey`, which also needs the package's script. Its items open and close natively. |
| `trial-banner` | Only for `dismissKey`, which also needs the package's script. Without them it shows with no close control. |
| `upgrade-prompt` `loader` `shimmer` | **Never.** The prompt's close control is a plain handler, as the alert's. |
| `reasoning` `tool-call` `tool-call-group` `agent-timeline` | **Never.** Each is native `details`. With Alpine and the package's script a re-render keeps what the reader opened or closed; without them a re-render sets it as the server says. A tool call's copy buttons (on by default) need both. |
| `agent-status` `agent-plan` | **Never.** |
| `starter-prompts` | **Never.** Each suggestion is a link or a submit button posting the prompt. With Alpine and the package's script, `for` fills a field instead, and each press dispatches `select`. |
| `sources` `source-card` `agent-handoff` `provider-status` | **Never.** |
| `citation` | Only for its preview, which also needs the package's script. Without them it is a link to its source card. |
| `generation-stats` | **Never.** Its popover is native `details`; with Alpine it also closes on Escape and outside presses, and with the script it stays on screen. |
| `response-feedback` | **Always, and the package's script too**, unless it has an `action`: then it is an ordinary form that posts the rating, and the script only spares the reload. |
| `api-key-field` `provider-keys` | Only for the reveal toggle, Remove (which asks first, so without the script it does nothing) and Test's `test` event, which also need the package's script. The key, Test and Save post as a form. |
| `announcement-bar` | Only for `dismissible` and `dismissKey`, which also need the package's script. Without them the bar shows with no close control. |
| `photo-grid` | Only for `lightbox`, which also needs the package's script. Without them each tile is a link to its photo. |
| `link-preview` | Only for `dismiss`, which also needs the package's script. Without them the preview shows with no remove button. |
| `pagination-livewire` `simple-pagination-livewire` | For the scroll back to the top on a page change. Livewire brings its own Alpine, so there is nothing to add. |
| Everything else | **Never.** |

The package also ships a small script of its own, the behaviours several
components share, which goes in the layout as `<x-ds::scripts />` above Alpine.
The thirty above that need it, and `sheet`'s snap points, `input`'s `reveal`, `table`'s `tree`, `json-viewer`'s keys and node copying, the agent components' kept disclosures, `starter-prompts`' `for`, `citation`'s preview, `response-feedback`, `api-key-field`'s reveal and Remove, `photo-grid`'s `lightbox`, and the dismissal of
`announcement-bar`, `trial-banner`, `checklist` and `link-preview`, say so at the top of
their pages. See [Add the script](getting-started.md#3-add-the-script).

`stat-tile` pushes its own count-up script to a `scripts` stack — plain
JavaScript, no framework. Without `@stack('scripts')` in your layout the tile
still renders the final value correctly.

## Docs, or specs?

Two sets of documents, for two questions.

| | Answers | Audience |
|---|---|---|
| **`docs/`** (here) | *How do I use this?* | Anyone building with the package |
| **[`specs/`](../specs)** | *Why does it work that way?* | Anyone changing the package, or porting it |

Every page here links to its spec. The specs carry the anatomy, the tokens
behind each part, the accessibility contract, and the reasoning — including the
bugs that produced each rule. Read one when a component surprises you, or before
you change it.

## Reporting something

If a component renders wrongly, the fastest useful bug report is a screenshot in
both themes and the Blade that produced it. Most visual bugs in this system's
history were invisible in the source and obvious in a picture.
