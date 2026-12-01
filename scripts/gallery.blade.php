{{--
    Specimen source for the component gallery.

    This renders the REAL components, not a drawing of them. The gallery is
    assembled from this file's output, so a broken component shows up broken —
    which is the only kind of gallery worth reviewing against.

    Chrome lives in scripts/build-gallery.mjs. This file is specimens only.
--}}

@php
    $plate = 'ds-plate';
    $row = 'flex flex-wrap items-center gap-3';
@endphp

{{-- The package's script, as a host's layout includes it, and Alpine, which
     build-gallery.mjs writes at the end of the page from node_modules (since
     batch 30A; before, the gallery loaded no Alpine, and every cloaked
     overlay stayed shut). Inline, because dist/gallery.html is a file opened
     from disk, with no route to fetch the script from: the case the prop
     exists for. --}}
<x-ds::scripts inline />

{{-- ─────────────────────────────────────────── Button --}}
<section class="ds-spec" id="button">
    <header class="ds-spec-head">
        <h2>Button</h2>
        <p>Four variants, three sizes. The app writes this eight different ways today; every one of them was trying to be this.</p>
    </header>

    <div class="ds-note">Hover, focus and active are live — interact with them. <em>Disabled</em> and <em>loading</em> are prop-driven and shown below.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Variants <span>&middot; size md</span></div>
        <div class="{{ $row }}">
            <x-ds::button variant="primary">Export</x-ds::button>
            <x-ds::button variant="secondary">Duplicate</x-ds::button>
            <x-ds::button variant="ghost">Cancel</x-ds::button>
            <x-ds::button variant="danger">Delete</x-ds::button>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Danger tone <span>&middot; ghost and secondary only &middot; a quiet destructive control beside an ordinary one</span></div>
        <div class="{{ $row }}">
            <x-ds::button variant="secondary" size="sm">Save photo</x-ds::button>
            <x-ds::button variant="ghost" size="sm" tone="danger">Remove</x-ds::button>
            <x-ds::button variant="secondary" tone="danger">Revoke access</x-ds::button>
            <x-ds::button variant="ghost" tone="danger">
                <x-ds::icon name="trash" />
                Delete draft
            </x-ds::button>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sizes <span>&middot; sm 32px &middot; md 36px at the sm breakpoint, 44px below it &middot; lg 44px</span></div>
        <div class="{{ $row }}">
            <x-ds::button size="sm">Small</x-ds::button>
            <x-ds::button size="md">Medium</x-ds::button>
            <x-ds::button size="lg">Large</x-ds::button>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">States</div>
        <div class="{{ $row }}">
            <x-ds::button>Default</x-ds::button>
            <x-ds::button :disabled="true">Disabled</x-ds::button>
            <x-ds::button :loading="true">Saving</x-ds::button>
            <x-ds::button variant="secondary" :loading="true">Working</x-ds::button>
            <x-ds::button variant="danger" :loading="true">Deleting</x-ds::button>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">With icons, as a link, and icon-only</div>
        <div class="{{ $row }}">
            <x-ds::button>
                <x-ds::icon name="plus" />
                Create project
            </x-ds::button>
            <x-ds::button variant="secondary">
                Export
                <x-ds::icon name="arrow-down-tray" />
            </x-ds::button>
            <x-ds::button href="#button" variant="ghost">A link that looks like a button</x-ds::button>
            <x-ds::button icon-only aria-label="More actions" variant="secondary">
                <x-ds::icon name="ellipsis-vertical" />
            </x-ds::button>
            <x-ds::button icon-only pill aria-label="Create" size="lg">
                <x-ds::icon name="plus" size="6" />
            </x-ds::button>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Badge --}}
<section class="ds-spec" id="badge">
    <header class="ds-spec-head">
        <h2>Badge</h2>
        <p>Five tones, three variants. Replaces roughly fifty hand-written badges across nine colour families.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Tint <span>&middot; the default &mdash; a badge annotates, it does not act</span></div>
        <div class="{{ $row }}">
            <x-ds::badge tone="neutral">Draft</x-ds::badge>
            <x-ds::badge tone="accent">Admin</x-ds::badge>
            <x-ds::badge tone="success">Verified</x-ds::badge>
            <x-ds::badge tone="warning">Unverified</x-ds::badge>
            <x-ds::badge tone="danger">Blocked</x-ds::badge>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Solid and outline</div>
        <div class="{{ $row }}">
            <x-ds::badge tone="neutral" variant="solid">Solid</x-ds::badge>
            <x-ds::badge tone="accent" variant="solid">Accent</x-ds::badge>
            <x-ds::badge tone="success" variant="solid">Live</x-ds::badge>
            <x-ds::badge tone="danger" variant="solid">Failed</x-ds::badge>
            <x-ds::badge variant="outline">Outline</x-ds::badge>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">With a status dot <span>&middot; decorative &mdash; the label already says the state</span></div>
        <div class="{{ $row }}">
            <x-ds::badge tone="success" :dot="true">Published</x-ds::badge>
            <x-ds::badge tone="warning" :dot="true">Pending</x-ds::badge>
            <x-ds::badge tone="danger" :dot="true">Errored</x-ds::badge>
            <x-ds::badge tone="neutral" :dot="true">Idle</x-ds::badge>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Icon --}}
<section class="ds-spec" id="icon">
    <header class="ds-spec-head">
        <h2>Icon</h2>
        <p>Heroicons v2, with the v1 names the app still uses aliased so they resolve instead of rendering nothing.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sizes <span>&middot; 4 is the dashboard default</span></div>
        <div class="flex flex-wrap items-end gap-5 text-fg">
            @foreach ([3, 4, 5, 6, 8] as $s)
                <span class="flex flex-col items-center gap-2">
                    <x-ds::icon name="document-text" :size="$s" />
                    <span class="ds-tick">{{ $s }}</span>
                </span>
            @endforeach
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Variants</div>
        <div class="flex flex-wrap items-center gap-5 text-fg">
            @foreach (['outline' => 'outline 24', 'solid' => 'solid 24', 'mini' => 'mini 20', 'micro' => 'micro 16'] as $v => $caption)
                <span class="flex flex-col items-center gap-2">
                    <x-ds::icon name="star" :variant="$v" size="6" />
                    <span class="ds-tick">{{ $caption }}</span>
                </span>
            @endforeach
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">v1 names still resolve <span>&middot; v2 renamed 33 of the names this app uses</span></div>
        <div class="flex flex-wrap items-center gap-5 text-fg">
            @foreach (['x' => 'x-mark', 'search' => 'magnifying-glass', 'mail' => 'envelope', 'cog' => 'cog-6-tooth', 'dots-vertical' => 'ellipsis-vertical', 'location-marker' => 'map-pin'] as $old => $new)
                <span class="flex flex-col items-center gap-2">
                    <x-ds::icon :name="$old" size="5" />
                    <span class="ds-tick"><code>{{ $old }}</code> &rarr; {{ $new }}</span>
                </span>
            @endforeach
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Input --}}
<section class="ds-spec" id="input">
    <header class="ds-spec-head">
        <h2>Input</h2>
        <p>A Catalyst two-layer field. In the app this is a ~40-line class string pasted at roughly forty sites.</p>
    </header>

    <div class="ds-note">Focus the fields. The ring is drawn <em>inward</em>, so the box never changes size and nothing below it shifts &mdash; a plain outline would.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">States</div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ds::input label="Project name" name="a" placeholder="Q3 site redesign" help="Shown on the dashboard card and in the shared link." />
            <x-ds::input label="Project name" name="b" value="Q3 site redesign" />
            <x-ds::input label="Project name" name="c" value="ab" error="Name must be at least 3 characters." />
            <x-ds::input label="Locked while exporting" name="d" value="Senior Product Designer" :disabled="true" />
            <x-ds::input label="Email (readonly: focusable, copyable, submitted)" name="d2" value="ada@example.com" readonly />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Types <span>&middot; the select shares the shell exactly; only the caret differs</span></div>
        <div class="grid gap-4 sm:grid-cols-3">
            <x-ds::input label="Search" name="e" icon="magnifying-glass" placeholder="Search by name or email…" />
            <x-ds::input label="Sort by" as="select" name="f">
                <option>Last updated</option>
                <option>Title</option>
            </x-ds::input>
            <x-ds::input label="Summary" as="textarea" name="g" rows="2">Product designer with nine years shipping data-heavy tools.</x-ds::input>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Help is replaced by the error <span>&middot; never stacked &mdash; two lines of guidance under one field is one too many</span></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ds::input label="Email" type="email" name="h" value="amara@example.com" help="We only use this for password resets." />
            <x-ds::input label="Email" type="email" name="i" value="amara@" error="That does not look like an email address." />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── OTP input --}}
<section class="ds-spec" id="otp-input">
    <header class="ds-spec-head">
        <h2>OTP input</h2>
        <p>A one-time code, one box per character, posted as <em>one</em> field. Every box is drawn from the input&rsquo;s own recipe.</p>
    </header>

    <div class="ds-note">The boxes carry no name. A hidden input carries the joined code, so the form posts <code>code=482193</code> and nothing else. Typing, pasting and the browser&rsquo;s autofill need the package&rsquo;s script, which this page loads; the value shown first is the server&rsquo;s render.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">States <span>&middot; rendered from <code>value</code> before any script runs</span></div>
        <div class="grid gap-6 sm:grid-cols-2">
            <x-ds::otp-input name="g-otp-a" label="Verification code" help="We sent a six-digit code to your phone." />
            <x-ds::otp-input name="g-otp-b" label="Verification code" value="4821" />
            <x-ds::otp-input name="g-otp-c" label="Verification code" value="123456" error="That code has expired. Request a new one." />
            <x-ds::otp-input name="g-otp-d" label="Verification code" :disabled="true" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Modes <span>&middot; a masked PIN, and a code that takes letters</span></div>
        <div class="grid gap-6 sm:grid-cols-2">
            <x-ds::otp-input name="g-otp-e" label="PIN" :length="4" value="12" :masked="true" />
            <x-ds::otp-input name="g-otp-f" label="Reference" :length="8" :numeric="false" value="AB12" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Copy button --}}
<section class="ds-spec" id="copy-button">
    <header class="ds-spec-head">
        <h2>Copy button</h2>
        <p>A ds::button that copies a value and confirms in place. Both labels sit in one cell from the first paint, so the button is as wide as &ldquo;Copied&rdquo; before anything is pressed and never jumps.</p>
    </header>

    <div class="ds-note">Copying needs the package&rsquo;s script, which this page loads; at rest each is the server&rsquo;s render. A refused clipboard changes nothing on the button and dispatches <code>copy-failed</code> instead.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Variants and sizes <span>&middot; <code>secondary</code> by default</span></div>
        <div class="{{ $row }} px-4">
            <x-ds::copy-button value="sk_live_42" />
            <x-ds::copy-button value="sk_live_42" variant="primary" label="Copy invite link" />
            <x-ds::copy-button value="sk_live_42" variant="ghost" label="Copy key" />
            <x-ds::copy-button value="sk_live_42" size="sm" />
            <x-ds::copy-button value="sk_live_42" size="lg" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Icon only, and beside what it copies <span>&middot; <code>target</code> reads the element at the moment of the press</span></div>
        <div class="{{ $row }} px-4">
            <code id="g-copy-key" class="rounded-control border border-border bg-surface px-3 py-2 font-mono text-meta text-fg-body">sk_live_51HxQ2c4f9A</code>
            <x-ds::copy-button target="g-copy-key" :iconOnly="true" label="Copy key" />
            <x-ds::copy-button target="g-copy-key" :iconOnly="true" variant="ghost" size="sm" label="Copy key" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Swap button --}}
<section class="ds-spec" id="swap-button">
    <header class="ds-spec-head">
        <h2>Swap button</h2>
        <p>A button that answers in place: &ldquo;Save&rdquo; becomes &ldquo;Saved&rdquo;, &ldquo;Follow&rdquo; becomes &ldquo;Following&rdquo;. Both faces share one grid cell from the first paint, so the button is as wide as the wider face and never jumps. The copy button runs on the same recipe.</p>
    </header>

    <div class="ds-note">Swapping needs the package&rsquo;s script, which this page loads; each pair below starts as the server&rsquo;s render, at rest and with <code>swapped</code> set. <code>revert="0"</code> makes a toggle with <code>aria-pressed</code>; any other value swaps back after that many milliseconds.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Toggle <span>&middot; <code>revert="0"</code>, at rest and swapped</span></div>
        <div class="{{ $row }} px-4">
            <x-ds::swap-button variant="primary" :revert="0"><x-ds::icon name="plus" /> Follow<x-slot:swapped><x-ds::icon name="check" /> Following</x-slot:swapped></x-ds::swap-button>
            <x-ds::swap-button variant="primary" :revert="0" :active="true"><x-ds::icon name="plus" /> Follow<x-slot:swapped><x-ds::icon name="check" /> Following</x-slot:swapped></x-ds::swap-button>
            <x-ds::swap-button variant="ghost" size="sm" :revert="0"><x-ds::icon name="star" /> Star<x-slot:swapped><x-ds::icon name="star" variant="solid" class="text-warning" /> Starred</x-slot:swapped></x-ds::swap-button>
            <x-ds::swap-button variant="ghost" size="sm" :revert="0" :active="true"><x-ds::icon name="star" /> Star<x-slot:swapped><x-ds::icon name="star" variant="solid" class="text-warning" /> Starred</x-slot:swapped></x-ds::swap-button>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Confirmation after a save <span>&middot; <code>event</code> swaps when the host says the save worked, not on the press</span></div>
        <div class="{{ $row }} px-4">
            <x-ds::swap-button event="gallery-saved" type="submit">Save changes<x-slot:swapped><x-ds::icon name="check" /> Saved</x-slot:swapped></x-ds::swap-button>
            <x-ds::swap-button event="gallery-saved" :revert="0" :active="true">Save changes<x-slot:swapped><x-ds::icon name="check" /> Saved</x-slot:swapped></x-ds::swap-button>
            <x-ds::swap-button size="lg" variant="secondary">Send invite<x-slot:swapped><x-ds::icon name="paper-airplane" /> Sent</x-slot:swapped></x-ds::swap-button>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Rating --}}
<section class="ds-spec" id="rating">
    <header class="ds-spec-head">
        <h2>Rating</h2>
        <p>Stars that are radios underneath: one name, one value posted, the arrow keys and the form&rsquo;s required check for free. Hovering previews &ldquo;up to here&rdquo; and leaving restores the choice, all in CSS. Readonly is one image, named &ldquo;4.5 out of 5&rdquo;.</p>
    </header>

    <div class="ds-note">No script at all. The faint cross after the stars is &ldquo;No rating&rdquo;, the way back once a star is chosen; it is transparent while it is itself the choice, and omitted when the rating is <code>required</code>.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Choosing <span>&middot; <code>sm</code>, <code>md</code>, <code>lg</code></span></div>
        <div class="{{ $row }} px-4 items-end">
            <x-ds::rating name="g-r1" label="Small" size="sm" :value="3" />
            <x-ds::rating name="g-r2" label="Medium" :value="4" />
            <x-ds::rating name="g-r3" label="Large" size="lg" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">States <span>&middot; help, error, disabled, required, ten stars</span></div>
        <div class="flex flex-col gap-5 px-4">
            <x-ds::rating name="g-r4" label="Cleanliness" :value="2" help="Shown to the host after your stay." />
            <x-ds::rating name="g-r5" label="Location" error="Choose a rating." />
            <x-ds::rating name="g-r6" label="Locked" :value="3" :disabled="true" />
            <x-ds::rating name="g-r7" label="Required: no way back to none" required />
            <x-ds::rating name="g-r8" label="Out of ten" :max="10" :value="7" size="sm" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Readonly <span>&middot; to the nearest half, named as drawn</span></div>
        <div class="{{ $row }} px-4 items-end">
            <x-ds::rating :readonly="true" :value="4.5" label="Average" />
            <x-ds::rating :readonly="true" :value="3.24" />
            <x-ds::rating :readonly="true" :value="1" size="sm" />
            <x-ds::rating :readonly="true" :value="null" size="lg" label="No reviews yet" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Chip group --}}
<section class="ds-spec" id="chip-group">
    <header class="ds-spec-head">
        <h2>Chip group</h2>
        <p>Pressable filters. Each chip is a real radio or checkbox under a pill, so the group posts with the form and binds with <code>wire:model</code> on the group. Or each is a link, for filtering by URL. A chosen chip opens a check before its words, by a width transition, so the row slides rather than jumps.</p>
    </header>

    <div class="ds-note">No script. <code>ds::badge</code> is the static pill; this is the one you press. A group is all inputs or all links, never both, and says so when the view renders.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">One of (radios) <span>&middot; with counts</span></div>
        <div class="px-4">
            <x-ds::chip-group name="g-c1" label="Status" :hideLabel="true">
                <x-ds::chip value="open" :checked="true" :count="12">Open</x-ds::chip>
                <x-ds::chip value="pending" :count="5">Pending</x-ds::chip>
                <x-ds::chip value="closed" :count="48">Closed</x-ds::chip>
                <x-ds::chip value="spam" :disabled="true">Spam</x-ds::chip>
            </x-ds::chip-group>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Any of (checkboxes) <span>&middot; <code>sm</code>, <code>md</code>, <code>lg</code>, with icons</span></div>
        <div class="flex flex-col gap-4 px-4">
            @foreach (['sm', 'md', 'lg'] as $s)
                <x-ds::chip-group name="g-c2{{ $s }}" label="Labels, {{ $s }}" :multiple="true" :size="$s" :hideLabel="true">
                    <x-ds::chip value="billing" icon="credit-card" :checked="true">Billing</x-ds::chip>
                    <x-ds::chip value="bug" icon="bug-ant">Bug</x-ds::chip>
                    <x-ds::chip value="sales" icon="banknotes" :checked="true">Sales</x-ds::chip>
                    <x-ds::chip value="legal" icon="scale" :checked="true" :disabled="true">Legal</x-ds::chip>
                </x-ds::chip-group>
            @endforeach
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Links <span>&middot; <code>href</code> and <code>active</code>, a nav with <code>aria-current</code></span></div>
        <div class="px-4">
            <x-ds::chip-group label="Show">
                <x-ds::chip href="#chip-group" :active="true" :count="16">All</x-ds::chip>
                <x-ds::chip href="#chip-group">Assigned to me</x-ds::chip>
                <x-ds::chip href="#chip-group" :disabled="true">Archived</x-ds::chip>
            </x-ds::chip-group>
        </div>
    </div>
</section>

<section class="ds-spec" id="segmented-control">
    <header class="ds-spec-head">
        <h2>Segmented control</h2>
        <p>One of a few views or modes, side by side in a track. Each segment is a real radio, so the control posts with the form, takes the arrow keys and binds with <code>wire:model</code> on the control. Or each is a link, for switching views by URL.</p>
    </header>

    <div class="ds-note">No script needed. With the package's script and Alpine, as on this page, one highlight slides between segments; without them CSS draws the same face on the chosen segment, which is also what every page shows before the script runs.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Radios <span>&middot; <code>sm</code>, <code>md</code>, <code>lg</code>, with icons, one disabled</span></div>
        <div class="flex flex-col items-start gap-4 px-4">
            @foreach (['sm', 'md', 'lg'] as $s)
                <x-ds::segmented-control name="g-sc{{ $s }}" label="View, {{ $s }}" :size="$s" :hideLabel="true">
                    <x-ds::segment value="list" icon="list-bullet" :checked="true">List</x-ds::segment>
                    <x-ds::segment value="board" icon="view-columns">Board</x-ds::segment>
                    <x-ds::segment value="calendar" icon="calendar-days" :disabled="true">Calendar</x-ds::segment>
                </x-ds::segmented-control>
            @endforeach
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Labelled, full width, icon only <span>&middot; <code>fullWidth</code>, <code>iconOnly</code></span></div>
        <div class="flex flex-col gap-4 px-4">
            <x-ds::segmented-control name="g-sc-period" label="Period" :fullWidth="true">
                <x-ds::segment value="day">Day</x-ds::segment>
                <x-ds::segment value="week" :checked="true">Week</x-ds::segment>
                <x-ds::segment value="month">Month</x-ds::segment>
                <x-ds::segment value="year">Year</x-ds::segment>
            </x-ds::segmented-control>
            <x-ds::segmented-control name="g-sc-layout" label="Layout" :hideLabel="true" size="sm">
                <x-ds::segment value="grid" icon="squares-2x2" :iconOnly="true" :checked="true">Grid</x-ds::segment>
                <x-ds::segment value="rows" icon="table-cells" :iconOnly="true">Rows</x-ds::segment>
            </x-ds::segmented-control>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Links <span>&middot; <code>href</code> and <code>active</code>, a nav with <code>aria-current</code></span></div>
        <div class="px-4">
            <x-ds::segmented-control label="Report" :hideLabel="true">
                <x-ds::segment href="#segmented-control" :active="true">Overview</x-ds::segment>
                <x-ds::segment href="#segmented-control">Traffic</x-ds::segment>
                <x-ds::segment href="#segmented-control" :disabled="true">Revenue</x-ds::segment>
            </x-ds::segmented-control>
        </div>
    </div>
</section>

<section class="ds-spec" id="button-group">
    <header class="ds-spec-head">
        <h2>Button group</h2>
        <p>Related buttons joined into one shape: the inner corners square off and neighbouring borders become one line. The group sets the size and variant of the buttons inside it, and any button can still set its own.</p>
    </header>

    <div class="ds-note">No script. A split button is a group whose last member is a <code>ds::dropdown</code> with a button as its trigger; the dropdown itself needs Alpine, the group does not.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Outlined <span>&middot; <code>secondary</code>, the default, at <code>sm</code>, <code>md</code>, <code>lg</code></span></div>
        <div class="flex flex-col items-start gap-4 px-4">
            @foreach (['sm', 'md', 'lg'] as $s)
                <x-ds::button-group label="Alignment, {{ $s }}" :size="$s">
                    <x-ds::button>Left</x-ds::button>
                    <x-ds::button>Center</x-ds::button>
                    <x-ds::button>Right</x-ds::button>
                </x-ds::button-group>
            @endforeach
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Split button and filled <span>&middot; <code>primary</code>, <code>danger</code>, parted by a hairline</span></div>
        <div class="{{ $row }} px-4">
            <x-ds::button-group label="Save options" variant="primary">
                <x-ds::button>Save changes</x-ds::button>
                <x-ds::dropdown>
                    <x-slot:trigger>
                        <x-ds::button iconOnly aria-label="More save options"><x-ds::icon name="chevron-down" /></x-ds::button>
                    </x-slot:trigger>
                    <x-ds::dropdown-item href="#button-group">Save as draft</x-ds::dropdown-item>
                </x-ds::dropdown>
            </x-ds::button-group>
            <x-ds::button-group label="Remove" variant="danger" size="sm">
                <x-ds::button>Delete</x-ds::button>
                <x-ds::button>Delete all</x-ds::button>
            </x-ds::button-group>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Vertical, icon only <span>&middot; <code>orientation="vertical"</code></span></div>
        <div class="{{ $row }} items-start px-4">
            <x-ds::button-group label="Zoom" orientation="vertical" size="sm">
                <x-ds::button iconOnly aria-label="Zoom in"><x-ds::icon name="plus" /></x-ds::button>
                <x-ds::button iconOnly aria-label="Zoom out"><x-ds::icon name="minus" /></x-ds::button>
            </x-ds::button-group>
            <x-ds::button-group label="Pages" size="sm">
                <x-ds::button iconOnly aria-label="Previous page"><x-ds::icon name="chevron-left" /></x-ds::button>
                <x-ds::button>Page 2 of 9</x-ds::button>
                <x-ds::button iconOnly aria-label="Next page"><x-ds::icon name="chevron-right" /></x-ds::button>
            </x-ds::button-group>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Expanding <span>&middot; <code>expanding</code>: icons whose labels open on hover, keyboard focus, and while pressed or current</span></div>
        <div class="flex flex-col items-start gap-4 px-4">
            <x-ds::button-group label="Text style" expanding class="w-72">
                <x-ds::button icon="bold" aria-pressed="true">Bold</x-ds::button>
                <x-ds::button icon="italic" aria-pressed="false">Italic</x-ds::button>
                <x-ds::button icon="underline" aria-pressed="false">Underline</x-ds::button>
                <x-ds::button icon="strikethrough" aria-pressed="false">Strikethrough</x-ds::button>
            </x-ds::button-group>
            <x-ds::button-group label="Views" expanding variant="ghost" class="w-72">
                <x-ds::button icon="home" href="#button-group" aria-current="page">Home</x-ds::button>
                <x-ds::button icon="inbox" href="#button-group">Inbox</x-ds::button>
                <x-ds::button icon="calendar" href="#button-group">Calendar</x-ds::button>
                <x-ds::button icon="cog-6-tooth" href="#button-group">Settings</x-ds::button>
            </x-ds::button-group>
        </div>
        <div class="px-4 pb-4 ds-tick">The group fills its container, so a label opening never moves what sits beside it. Hover the others; Tab to them. On a phone there is no hover, so only the pressed or current one is open, and every button keeps its label as its name.</div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Icon swap --}}
<section class="ds-spec" id="icon-swap">
    <header class="ds-spec-head">
        <h2>Icon swap</h2>
        <p>Two icons that turn into each other &mdash; menu and close, play and pause, sun and moon &mdash; by crossfading, rotating or flipping two stacked icons, plus a three-bar menu drawn from spans that folds into a cross. No path morphing.</p>
    </header>

    <div class="ds-note">No script. The swap reads the state of the button around it &mdash; <code>aria-expanded</code>, <code>aria-pressed</code>, <code>aria-checked</code> or <code>data-state</code> &mdash; so a dropdown trigger or a drawer button turns its icon by itself. Each row below is the same buttons with that attribute off, then on. With reduced motion it switches instantly.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Presets <span>&middot; <code>menu</code>, <code>crossfade</code>, <code>rotate</code>, <code>rotate</code>, <code>flip</code>, and a lone chevron that turns</span></div>
        <div class="flex flex-col items-start gap-3 px-4">
            @foreach ([false, true] as $on)
                <div class="{{ $row }}">
                    <x-ds::button variant="secondary" iconOnly aria-label="Menu" aria-expanded="{{ $on ? 'true' : 'false' }}"><x-ds::icon-swap preset="menu" /></x-ds::button>
                    <x-ds::button variant="secondary" iconOnly aria-label="Menu" aria-expanded="{{ $on ? 'true' : 'false' }}"><x-ds::icon-swap from="bars-3" to="x-mark" /></x-ds::button>
                    <x-ds::button variant="secondary" iconOnly aria-label="Play" aria-pressed="{{ $on ? 'true' : 'false' }}"><x-ds::icon-swap from="play" to="pause" preset="rotate" variant="solid" size="4" /></x-ds::button>
                    <x-ds::button variant="secondary" iconOnly aria-label="Add" data-state="{{ $on ? 'open' : 'closed' }}"><x-ds::icon-swap from="plus" to="x-mark" preset="rotate" /></x-ds::button>
                    <x-ds::button variant="secondary" iconOnly aria-label="Dark mode" aria-pressed="{{ $on ? 'true' : 'false' }}"><x-ds::icon-swap from="sun" to="moon" preset="flip" /></x-ds::button>
                    <x-ds::button variant="secondary" size="sm" aria-expanded="{{ $on ? 'true' : 'false' }}">Filters <x-ds::icon-swap from="chevron-down" preset="rotate" size="4" class="text-fg-muted" /></x-ds::button>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="ds-spec" id="toolbar">
    <header class="ds-spec-head">
        <h2>Toolbar</h2>
        <p>A row of tools that is one stop in the tab order: the arrow keys move between its buttons, Home and End jump to the ends. With the script, a highlight follows the pointer and the keyboard from button to button, and darkens while one is pressed.</p>
    </header>

    <div class="ds-note">Needs Alpine and the package's script for the keyboard and the highlight, which this page loads. The pressed buttons are drawn from PHP, so they are right before the script runs too.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Muted <span>&middot; <code>md</code>, with a separator and a toggle group</span></div>
        <div class="px-4">
            <x-ds::toolbar label="Formatting">
                <x-ds::toolbar-button icon="arrow-uturn-left" label="Undo" :iconOnly="true" />
                <x-ds::toolbar-button icon="arrow-uturn-right" label="Redo" :iconOnly="true" :disabled="true" />
                <x-ds::toolbar-separator />
                <x-ds::toggle-group label="Text style" type="multiple">
                    <x-ds::toggle value="bold" icon="bold" label="Bold" :iconOnly="true" :pressed="true" />
                    <x-ds::toggle value="italic" icon="italic" label="Italic" :iconOnly="true" />
                    <x-ds::toggle value="underline" icon="underline" label="Underline" :iconOnly="true" />
                </x-ds::toggle-group>
                <x-ds::toolbar-separator />
                <x-ds::toolbar-button icon="link" label="Link" />
            </x-ds::toolbar>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Floating <span>&middot; <code>sm</code>, a pressed button, a link</span></div>
        <div class="px-4">
            <x-ds::toolbar label="Selection" variant="floating" size="sm">
                <x-ds::toolbar-button icon="archive-box" label="Archive" />
                <x-ds::toolbar-button icon="star" label="Star" :pressed="true" />
                <x-ds::toolbar-button icon="arrow-top-right-on-square" label="Open" href="#toolbar" />
            </x-ds::toolbar>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Vertical <span>&middot; <code>orientation="vertical"</code>, icon only</span></div>
        <div class="px-4">
            <x-ds::toolbar label="Tools" variant="floating" orientation="vertical">
                <x-ds::toolbar-button icon="cursor-arrow-rays" label="Select" :iconOnly="true" :pressed="true" />
                <x-ds::toolbar-button icon="pencil" label="Draw" :iconOnly="true" :pressed="false" />
                <x-ds::toolbar-separator />
                <x-ds::toolbar-button icon="trash" label="Delete" :iconOnly="true" />
            </x-ds::toolbar>
        </div>
    </div>
</section>

<section class="ds-spec" id="toggle-group">
    <header class="ds-spec-head">
        <h2>Toggle group</h2>
        <p>Buttons that stay pressed. <code>single</code> is a radio group: one is on, and pressing another moves it. <code>multiple</code> is a set of on/off buttons. With a <code>name</code> it posts like the radios or checkboxes it stands in for.</p>
    </header>

    <div class="ds-note">Needs Alpine and the package's script to press, which this page loads. The state is rendered from PHP, so it is exact before the script runs too.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Single <span>&middot; icon only, <code>sm</code> and <code>md</code></span></div>
        <div class="flex flex-col items-start gap-4 px-4">
            @foreach (['sm', 'md'] as $s)
                <x-ds::toggle-group label="Alignment, {{ $s }}" name="g-tg{{ $s }}" :size="$s">
                    <x-ds::toggle value="left" icon="bars-3-bottom-left" label="Left" :iconOnly="true" :pressed="true" />
                    <x-ds::toggle value="center" icon="bars-3" label="Center" :iconOnly="true" />
                    <x-ds::toggle value="right" icon="bars-3-bottom-right" label="Right" :iconOnly="true" />
                </x-ds::toggle-group>
            @endforeach
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Multiple <span>&middot; labelled, one disabled</span></div>
        <div class="px-4">
            <x-ds::toggle-group label="Filters" type="multiple" name="g-tg-filters">
                <x-ds::toggle value="open" label="Open" :pressed="true" />
                <x-ds::toggle value="mine" label="Assigned to me" :pressed="true" />
                <x-ds::toggle value="flagged" label="Flagged" />
                <x-ds::toggle value="spam" label="Spam" :disabled="true" />
            </x-ds::toggle-group>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Radio cards --}}
<section class="ds-spec" id="radio-cards">
    <header class="ds-spec-head">
        <h2>Radio cards</h2>
        <p>Options big enough to compare: plans, shipping methods. The whole card is the label of a real, visible radio, so the arrow keys, <code>required</code> and posting are the browser&rsquo;s. The chosen card is ringed by <code>:has(:checked)</code>; no ring slides between them.</p>
    </header>

    <div class="ds-note">No script. The name a screen reader hears is the title and the meta (&ldquo;Pro, $12 a month&rdquo;); the description and body are read after it. Every column count collapses to one on a phone.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Three columns <span>&middot; title, description, meta, body; one disabled</span></div>
        <div class="px-4">
            <x-ds::radio-cards name="g-plan" label="Plan" help="Change or cancel at any time." :columns="3">
                <x-ds::radio-card value="free" title="Free" description="For trying it out.">
                    <x-slot:meta>$0</x-slot:meta>
                </x-ds::radio-card>
                <x-ds::radio-card value="pro" title="Pro" description="For a small team." :checked="true">
                    <x-slot:meta>$12 a month</x-slot:meta>
                    Ten seats, priority support.
                </x-ds::radio-card>
                <x-ds::radio-card value="scale" title="Scale" description="Talk to us first." :disabled="true">
                    <x-slot:meta>Custom</x-slot:meta>
                </x-ds::radio-card>
            </x-ds::radio-cards>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">One column, with icons <span>&middot; and an error</span></div>
        <div class="px-4">
            <x-ds::radio-cards name="g-ship" label="Shipping" error="Choose how it should be sent.">
                <x-ds::radio-card value="standard" title="Standard" description="3 to 5 working days.">
                    <x-slot:icon><x-ds::icon name="truck" size="5" /></x-slot:icon>
                    <x-slot:meta>Free</x-slot:meta>
                </x-ds::radio-card>
                <x-ds::radio-card value="express" title="Express" description="Next working day, ordered by 2pm.">
                    <x-slot:icon><x-ds::icon name="bolt" size="5" /></x-slot:icon>
                    <x-slot:meta>$9</x-slot:meta>
                </x-ds::radio-card>
            </x-ds::radio-cards>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Four columns <span>&middot; title alone</span></div>
        <div class="px-4">
            <x-ds::radio-cards name="g-size" label="Size" :columns="4">
                @foreach (['S', 'M', 'L', 'XL'] as $s)
                    <x-ds::radio-card :value="$s" :title="$s" :checked="$s === 'M'" />
                @endforeach
            </x-ds::radio-cards>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Tag input --}}
<section class="ds-spec" id="tag-input">
    <header class="ds-spec-head">
        <h2>Tag input</h2>
        <p>Short values typed into a field and kept as removable chips. Each chip carries the hidden input it posts, so what is on screen and what is submitted cannot disagree.</p>
    </header>

    <div class="ds-note">An entry that cannot be added stays in the box with a message under it, in the help line&rsquo;s place. Nothing typed is ever dropped. The chips here are the server&rsquo;s until you add one.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">States</div>
        <div class="grid gap-6 sm:grid-cols-2">
            <x-ds::tag-input name="g-tag-a" label="Tags" placeholder="Add a tag" help="Press Enter or comma after each tag." />
            <x-ds::tag-input name="g-tag-b" label="Invite by email" :value="['maya@example.com', 'ada@example.com', 'grace@example.com']" validate="email" placeholder="Add an address" />
            <x-ds::tag-input name="g-tag-c" label="Tags" :value="['billing', 'urgent', 'security']" error="Choose at most two tags." />
            <x-ds::tag-input name="g-tag-d" label="Locked" :value="['billing', 'security']" :disabled="true" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Number field --}}
<section class="ds-spec" id="number-field">
    <header class="ds-spec-head">
        <h2>Number field</h2>
        <p>A native <code>type=number</code> with decrease and increase buttons. The arrow keys and typing are the browser&rsquo;s; the buttons add a press, a hold that repeats, and a stop at each bound.</p>
    </header>

    <div class="ds-note">The buttons are out of the tab order on purpose: a keyboard already has the arrow keys. A button at its bound is disabled by the server&rsquo;s render, before any script runs.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">States <span>&middot; the bound buttons are disabled from PHP</span></div>
        <div class="grid gap-6 sm:grid-cols-3">
            <x-ds::number-field name="g-num-a" label="Seats" :value="3" :min="1" :max="10" help="Up to ten on this plan." />
            <x-ds::number-field name="g-num-b" label="Seats" :value="1" :min="1" :max="10" />
            <x-ds::number-field name="g-num-c" label="Seats" :value="10" :min="1" :max="10" error="This plan has ten seats." />
            <x-ds::number-field name="g-num-d" label="Weight (kg)" :value="1.5" :min="0" :step="0.5" />
            <x-ds::number-field name="g-num-e" label="Locked" :value="3" :disabled="true" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sizes <span>&middot; md is the input&rsquo;s own, sm is 32px for a table row</span></div>
        <div class="{{ $row }}">
            <x-ds::number-field name="g-num-f" aria-label="Quantity" :value="2" :min="0" class="w-40" />
            <x-ds::number-field name="g-num-g" aria-label="Quantity" :value="2" :min="0" size="sm" class="w-28" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Password --}}
<section class="ds-spec" id="password-strength">
    <header class="ds-spec-head">
        <h2>Password: reveal and strength</h2>
        <p><code>reveal</code> on <code>ds::input</code> adds a show/hide toggle; <code>ds::password-strength</code> is a meter bound to the field by its id. The score is a hint for the person typing, not a security control.</p>
    </header>

    <div class="ds-note">The level is spoken in words through a polite live region and shown by how many bars are lit, never by colour alone. Type in the field to see the meter score it; without the script it stays empty.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Reveal and meter</div>
        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <x-ds::input type="password" id="g-pw" name="g-pw" label="New password" :reveal="true" value="correct horse" />
                <x-ds::password-strength for="g-pw" />
            </div>
            <x-ds::input type="password" name="g-pw-b" label="Password" :reveal="true" error="That password is not right." />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Alert --}}
<section class="ds-spec" id="alert">
    <header class="ds-spec-head">
        <h2>Alert</h2>
        <p>Fifteen hand-written flash blocks across twelve files, all trying to be these four.</p>
    </header>

    <div class="ds-note">A <em>wash</em>, not a tint. The same hue needs more saturation to register in a badge than across a whole alert &mdash; badge-strength fill at panel size reads as shouting.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Tones <span>&middot; danger announces assertively; the rest do not interrupt</span></div>
        <div class="flex flex-col gap-3">
            <x-ds::alert tone="success" title="Export ready" :dismissible="true">Your file is ready and stays available for 24 hours.</x-ds::alert>
            <x-ds::alert tone="warning" title="Your plan expires in 3 days">Renew to keep unlimited exports. Existing projects stay editable either way.</x-ds::alert>
            <x-ds::alert tone="danger" title="Import failed">We couldn't read that file. Try a text-based export rather than a scan.</x-ds::alert>
            <x-ds::alert tone="accent">Template switching is always free &mdash; it never costs credits.</x-ds::alert>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Wash against tint <span>&middot; the same tone at two surface sizes</span></div>
        <div class="flex flex-wrap items-center gap-4">
            <x-ds::badge tone="success">A tint, at badge size</x-ds::badge>
            <x-ds::alert tone="success" class="flex-1">A wash, at alert size</x-ds::alert>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Actions <span>&middot; what fixes it, under the message</span></div>
        <x-ds::alert tone="danger" title="Payment failed">
            We could not charge the card ending 4242. Update it to keep the Team plan.
            <x-slot:actions>
                <x-ds::button variant="secondary" size="sm" href="#">Update card</x-ds::button>
                <x-ds::button variant="ghost" size="sm" href="#">Contact billing</x-ds::button>
            </x-slot:actions>
        </x-ds::alert>
    </div>
</section>

{{-- ─────────────────────────────────────────── Stat tile --}}
<section class="ds-spec" id="stat-tile">
    <header class="ds-spec-head">
        <h2>Stat tile</h2>
        <p>Fifteen instances across the dashboard and admin, with the count-up duplicated verbatim five times in one file.</p>
    </header>

    <div class="ds-note">The count-up is skipped when you have asked for reduced motion &mdash; the hand-written version animated regardless.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">The row <span>&middot; interactive tiles carry a hover state; the third does not, because it goes nowhere</span></div>
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <x-ds::stat-tile href="#stat-tile" label="Projects" value="12" :delta="18" />
            <x-ds::stat-tile href="#stat-tile" label="Collaborators" value="4" :delta="-9" />
            <x-ds::stat-tile label="Page views" value="2847" caption="Total public views" />
            <x-ds::stat-tile href="#stat-tile" label="Open tasks" value="31" :delta="0" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Metric ticker --}}
<section class="ds-spec" id="metric-ticker">
    <header class="ds-spec-head">
        <h2>Metric ticker</h2>
        <p>A strip of live numbers for a dashboard header or a status bar: each a label, a counter that rolls when a re-render changes it, a delta chip and a trend.</p>
    </header>

    <div class="ds-note">Not a live region: a ticker that spoke every change would never stop. One figure can ask to be announced. The marquee has a pause button and stops for hover and focus, and under reduced motion it is a plain scrolling row.</div>

    @php
        $galleryFigures = [
            ['label' => 'MRR', 'value' => 48200, 'format' => ['prefix' => '$'], 'delta' => 3.2, 'trend' => [31, 34, 33, 38, 41, 44, 48], 'tone' => 'success', 'href' => '#metric-ticker'],
            ['label' => 'Error rate', 'value' => 0.42, 'format' => ['suffix' => '%', 'decimals' => 2], 'delta' => -12, 'trend' => [0.6, 0.55, 0.5, 0.48, 0.42], 'tone' => 'danger'],
            ['label' => 'Queue', 'value' => 1204, 'delta' => 0],
            ['label' => 'p95', 'value' => 182, 'format' => ['suffix' => ' ms']],
        ];
    @endphp

    <div class="{{ $plate }}">
        <div class="ds-plate-label">wrap, scroll and marquee</div>
        <div class="flex flex-col gap-4">
            <x-ds::metric-ticker :items="$galleryFigures" label="Live metrics" />
            <x-ds::metric-ticker :items="$galleryFigures" size="sm" scroll="scroll" class="max-w-md" />
            <x-ds::metric-ticker :items="$galleryFigures" size="sm" scroll="marquee" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Panel --}}
<section class="ds-spec" id="panel">
    <header class="ds-spec-head">
        <h2>Panel</h2>
        <p>A bordered container with an optional header and a divided body. Four copies on the dashboard alone.</p>
    </header>

    <div class="ds-note">The title wraps and the action does not &mdash; truncating a title hides what the reader came for, and a wrapped &ldquo;View all&rdquo; costs a line <em>and</em> looks broken.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">List <span>&middot; one of several; stays quiet</span></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ds::panel title="Recent activity" action="View all" action-href="#panel">
                @foreach ([['Stripe — Product Designer', '2 hours ago', 'success', 'Complete'], ['Linear — Design Engineer', 'yesterday', 'warning', 'Draft']] as [$t, $when, $tone, $state])
                    <x-ds::panel-row href="#panel">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-body font-medium text-fg">{{ $t }}</span>
                            <span class="block text-meta text-fg-muted">{{ $when }}</span>
                        </span>
                        <x-ds::badge :tone="$tone">{{ $state }}</x-ds::badge>
                    </x-ds::panel-row>
                @endforeach
            </x-ds::panel>

            <x-ds::panel title="Open tickets" action="View all" action-href="#panel">
                <x-ds::panel-row href="#panel">
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-body font-medium text-fg">Export is missing a page</span>
                        <span class="block text-meta text-fg-muted">Medium priority</span>
                    </span>
                    <x-ds::badge tone="accent">Open</x-ds::badge>
                </x-ds::panel-row>
                <x-ds::panel-row>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-body text-fg-muted">Not clickable &mdash; no hover state</span>
                    </span>
                </x-ds::panel-row>
            </x-ds::panel>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Feature <span>&middot; a destination, not a sibling &mdash; larger radius, solid edge, icon tile</span></div>
        <div>
            <x-ds::panel
                icon="briefcase"
                icon-tone="accent"
                title="Needs attention"
                subtitle="Based on your preferences"
                action="View all"
                action-href="#panel"
                body="plain"
            >
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ([['V', 'Staff Designer', 'Vercel · Remote'], ['N', 'Design Lead', 'Notion · London']] as [$i, $role, $where])
                        <span class="flex items-start gap-3 rounded-panel border border-divider bg-surface-subtle p-3">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-control bg-accent-tint text-meta font-semibold text-on-accent-tint">{{ $i }}</span>
                            <span class="min-w-0">
                                <span class="block truncate text-body font-medium text-fg">{{ $role }}</span>
                                <span class="block truncate text-meta text-fg-muted">{{ $where }}</span>
                            </span>
                        </span>
                    @endforeach
                </div>
            </x-ds::panel>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Table --}}
<section class="ds-spec" id="table">
    <header class="ds-spec-head">
        <h2>Table</h2>
        <p>Twelve admin screens share one recipe. Columns are passed as data, not written as markup.</p>
    </header>

    <div class="ds-note">The scroll container is not optional &mdash; without it one long cell makes the whole page scroll sideways, which on a phone looks like a broken layout.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Rows, alignment and an actions column</div>
        <div>
            <x-ds::table :columns="[
                'User',
                ['label' => 'Role', 'width' => 'w-24'],
                ['label' => 'Status', 'width' => 'w-28'],
                ['label' => 'Projects', 'align' => 'center', 'width' => 'w-24'],
                ['label' => 'Joined', 'width' => 'w-36'],
                ['label' => '', 'width' => 'w-14'],
            ]">
                @foreach ([
                    ['AR', 'Amara Reyes', 'amara@example.com', 'accent', 'Admin', 'success', 'Verified', '14', 'Mar 04, 2026'],
                    ['TO', 'Tobias Okonkwo', 'tobias@example.com', 'neutral', 'User', 'warning', 'Unverified', '2', 'Aug 19, 2026'],
                    ['SK', 'Sunniva Kall', 'sunniva@example.com', 'neutral', 'User', 'danger', 'Blocked', '7', 'Jan 22, 2026'],
                ] as [$in, $name, $mail, $rt, $role, $st, $status, $count, $joined])
                    <x-ds::table-row>
                        <x-ds::table-cell :nowrap="true">
                            <span class="flex items-center gap-3">
                                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-neutral-tint text-meta font-medium text-on-neutral-tint">{{ $in }}</span>
                                <span class="min-w-0">
                                    <span class="block truncate text-body font-medium text-fg">{{ $name }}</span>
                                    <span class="block truncate text-meta text-fg-muted">{{ $mail }}</span>
                                </span>
                            </span>
                        </x-ds::table-cell>
                        <x-ds::table-cell :nowrap="true"><x-ds::badge :tone="$rt">{{ $role }}</x-ds::badge></x-ds::table-cell>
                        <x-ds::table-cell :nowrap="true"><x-ds::badge :tone="$st">{{ $status }}</x-ds::badge></x-ds::table-cell>
                        <x-ds::table-cell align="center" class="tabular-nums">{{ $count }}</x-ds::table-cell>
                        <x-ds::table-cell :nowrap="true">{{ $joined }}</x-ds::table-cell>
                        <x-ds::table-cell align="right" :nowrap="true">
                            <x-ds::button icon-only size="sm" variant="ghost" aria-label="More actions">
                                <x-ds::icon name="ellipsis-vertical" />
                            </x-ds::button>
                        </x-ds::table-cell>
                    </x-ds::table-row>
                @endforeach
            </x-ds::table>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sortable <span>&middot; sorted by Joined, newest first &middot; hover or tab to User or Projects for their faint arrow</span></div>
        <div>
            <x-ds::table sort="joined" direction="desc" sortUrl="#table" :columns="[
                ['label' => 'User', 'key' => 'name', 'sortable' => true],
                ['label' => 'Role', 'width' => 'w-24'],
                ['label' => 'Projects', 'key' => 'projects', 'align' => 'right', 'width' => 'w-28', 'sortable' => true],
                ['label' => 'Joined', 'key' => 'joined', 'width' => 'w-36', 'sortable' => true],
            ]">
                @foreach ([
                    ['Tobias Okonkwo', 'User', '2', 'Aug 19, 2026'],
                    ['Amara Reyes', 'Admin', '14', 'Mar 04, 2026'],
                    ['Sunniva Kall', 'User', '7', 'Jan 22, 2026'],
                ] as [$name, $role, $count, $joined])
                    <x-ds::table-row>
                        <x-ds::table-cell class="font-medium text-fg">{{ $name }}</x-ds::table-cell>
                        <x-ds::table-cell>{{ $role }}</x-ds::table-cell>
                        <x-ds::table-cell align="right" class="tabular-nums">{{ $count }}</x-ds::table-cell>
                        <x-ds::table-cell :nowrap="true">{{ $joined }}</x-ds::table-cell>
                    </x-ds::table-row>
                @endforeach
            </x-ds::table>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Empty <span>&middot; the header stays &mdash; the reader needs to know what is empty</span></div>
        <div>
            <x-ds::table :columns="['User', ['label' => 'Role', 'width' => 'w-24'], ['label' => 'Joined', 'width' => 'w-36']]">
                <x-ds::table-row :hover="false">
                    <x-ds::table-cell colspan="3" align="center" class="py-12">
                        <x-ds::icon name="users" size="10" class="mx-auto text-fg-subtle" />
                        <p class="mt-2 text-body text-fg-muted">No users found.</p>
                    </x-ds::table-cell>
                </x-ds::table-row>
            </x-ds::table>
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Tree <span>&middot; rows that nest, flat in the DOM; level, expandable and open per row; a treegrid with the script</span></div>
        <div>
            <x-ds::table tree label="Accounts" :columns="['Account', ['label' => 'Owner', 'width' => 'w-32'], ['label' => 'Balance', 'align' => 'right']]">
                <x-ds::table-row :level="1" :open="true">
                    <x-ds::table-cell><a href="#table" class="font-medium text-fg hover:underline">Acme Corp</a></x-ds::table-cell>
                    <x-ds::table-cell>Maya</x-ds::table-cell>
                    <x-ds::table-cell align="right">£12,400</x-ds::table-cell>
                </x-ds::table-row>
                <x-ds::table-row :level="2" :open="true">
                    <x-ds::table-cell>Acme UK</x-ds::table-cell>
                    <x-ds::table-cell>Sam</x-ds::table-cell>
                    <x-ds::table-cell align="right">£8,000</x-ds::table-cell>
                </x-ds::table-row>
                <x-ds::table-row :level="3">
                    <x-ds::table-cell>London office</x-ds::table-cell>
                    <x-ds::table-cell>Sam</x-ds::table-cell>
                    <x-ds::table-cell align="right">£8,000</x-ds::table-cell>
                </x-ds::table-row>
                <x-ds::table-row :level="2" :expandable="true">
                    <x-ds::table-cell>Acme DE</x-ds::table-cell>
                    <x-ds::table-cell>Ola</x-ds::table-cell>
                    <x-ds::table-cell align="right">£4,400</x-ds::table-cell>
                </x-ds::table-row>
                <x-ds::table-row :level="3">
                    <x-ds::table-cell>Berlin office</x-ds::table-cell>
                    <x-ds::table-cell>Ola</x-ds::table-cell>
                    <x-ds::table-cell align="right">£4,400</x-ds::table-cell>
                </x-ds::table-row>
                <x-ds::table-row :level="1" :expandable="true">
                    <x-ds::table-cell>Globex</x-ds::table-cell>
                    <x-ds::table-cell>Kim</x-ds::table-cell>
                    <x-ds::table-cell align="right">£900</x-ds::table-cell>
                </x-ds::table-row>
            </x-ds::table>
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sticky head and first column (scroll it), row headers, and loading</div>
        <div class="grid gap-4 md:grid-cols-2">
            <x-ds::table label="Customers" :stickyHead="true" :stickyFirst="true" class="max-h-56" :columns="['Customer', 'Plan', 'Seats', 'Region', 'Renews']">
                @foreach (['Acme Corp', 'Globex', 'Initech', 'Umbrella', 'Hooli', 'Vandelay', 'Soylent', 'Wonka'] as $i => $name)
                    <x-ds::table-row>
                        <x-ds::table-cell :rowHeader="true" :nowrap="true">{{ $name }}</x-ds::table-cell>
                        <x-ds::table-cell :nowrap="true">Team</x-ds::table-cell>
                        <x-ds::table-cell :nowrap="true" class="tabular-nums">{{ ($i + 2) * 4 }}</x-ds::table-cell>
                        <x-ds::table-cell :nowrap="true">Europe west</x-ds::table-cell>
                        <x-ds::table-cell :nowrap="true">1 March 2027</x-ds::table-cell>
                    </x-ds::table-row>
                @endforeach
            </x-ds::table>
            <x-ds::table label="Invoices" :loading="true" :loadingRows="4" :columns="['Invoice', 'Date', 'Amount']" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Pagination --}}
<section class="ds-spec" id="pagination">
    <header class="ds-spec-head">
        <h2>Pagination</h2>
        <p>Two paginator views, rendered here through links() on real paginators. The Livewire variants render the same row with buttons that call the component.</p>
    </header>

    @php
        $pages = (new \Illuminate\Pagination\LengthAwarePaginator(range(1, 15), 237, 15, 8, ['path' => '#pagination']))->onEachSide(1);
        $simple = new \Illuminate\Pagination\Paginator(range(1, 16), 15, 2, ['path' => '#pagination']);
    @endphp

    <div class="{{ $plate }}">
        <div class="ds-plate-label">ds::pagination <span>&middot; page 8 of 16 &middot; the current page is elevation, not colour</span></div>
        {{ $pages->links('ds::pagination') }}
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">ds::pagination-livewire <span>&middot; identical, with buttons calling gotoPage / previousPage / nextPage</span></div>
        {{ $pages->links('ds::pagination-livewire', ['scrollTo' => false]) }}
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">ds::simple-pagination <span>&middot; no position, because a simple paginator never counts</span></div>
        {{ $simple->links('ds::simple-pagination') }}
    </div>
</section>

{{-- ─────────────────────────────────────────── Nav item --}}
<section class="ds-spec" id="nav-item">
    <header class="ds-spec-head">
        <h2>Nav item</h2>
        <p>Twenty-nine of these across two sidebar files that are otherwise a copy-paste fork of each other.</p>
    </header>

    <div class="ds-note">The active item is a raised card, never a colour &mdash; colour would compete with the icon and the label for the same signal, and a change of <em>elevation</em> means the same thing in dark.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Expanded <span>&middot; on the rail's own white card, as it sits in the app</span></div>
        <div class="max-w-64 rounded-panel bg-surface p-2">
            <div class="flex flex-col gap-1">
                <x-ds::nav-item href="#nav-item" label="Home" :active="true">
                    <x-slot:icon><x-ds::icon name="home" /></x-slot:icon>
                </x-ds::nav-item>
                <x-ds::nav-item href="#nav-item" label="Projects">
                    <x-slot:icon><x-ds::icon name="document-text" /></x-slot:icon>
                </x-ds::nav-item>
                <x-ds::nav-item href="#nav-item" label="Reports">
                    <x-slot:icon><x-ds::icon name="envelope" /></x-slot:icon>
                </x-ds::nav-item>
                <x-ds::nav-item href="#nav-item" label="Support tickets" :badge="'3'">
                    <x-slot:icon><x-ds::icon name="lifebuoy" /></x-slot:icon>
                </x-ds::nav-item>
            </div>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Chipped <span>&middot; the admin rail &mdash; the chipped icon keeps one colour whatever the state</span></div>
        <div class="max-w-64 rounded-panel bg-surface p-2">
            <div class="flex flex-col gap-1">
                <x-ds::nav-item href="#nav-item" label="Dashboard" :active="true" :chip="true">
                    <x-slot:icon><x-ds::icon name="squares-2x2" size="3" /></x-slot:icon>
                </x-ds::nav-item>
                <x-ds::nav-item href="#nav-item" label="Users" :chip="true">
                    <x-slot:icon><x-ds::icon name="users" size="3" /></x-slot:icon>
                </x-ds::nav-item>
                <x-ds::nav-item href="#nav-item" label="Analytics" :chip="true">
                    <x-slot:icon><x-ds::icon name="chart-bar" size="3" /></x-slot:icon>
                </x-ds::nav-item>
            </div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Sidebar --}}
<section class="ds-spec" id="sidebar">
    <header class="ds-spec-head">
        <h2>Sidebar</h2>
        <p>The app's nav column: a rail beside the page, a drawer below a breakpoint, one copy of the nav in both. Collapsible to icons, remembered in a cookie.</p>
    </header>

    <div class="ds-note">The items inside fold with it on their own: a collapsible sidebar hands its state to nav items, sub-navs, the team switcher and the user menu, and the server draws them at the starting width. Shown here as a rail at every width, open and folded.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Open and folded <span>&middot; drawerBelow false, in a 24rem frame</span></div>
        <div class="flex items-start gap-4 [--ds-sidebar-height:24rem]">
            @foreach ([false, true] as $folded)
                <div class="overflow-hidden rounded-panel border-y border-s border-border">
                <x-ds::sidebar :id="'gallery-sidebar'.($folded ? '-folded' : '')" :drawerBelow="false" :collapsible="true" :collapsed="$folded">
                    <x-slot:header>
                        <x-ds::team-switcher :id="'gallery-team'.($folded ? '-folded' : '')" :teams="[['id' => 1, 'name' => 'Tidewater', 'meta' => 'Team plan']]" />
                    </x-slot:header>
                    <x-ds::nav-item href="#sidebar" label="Home" :active="true">
                        <x-slot:icon><x-ds::icon name="home" /></x-slot:icon>
                    </x-ds::nav-item>
                    <x-ds::nav-item href="#sidebar" label="Inbox" badge="4">
                        <x-slot:icon><x-ds::icon name="inbox" /></x-slot:icon>
                    </x-ds::nav-item>
                    <x-ds::nav-item href="#sidebar" label="Reports">
                        <x-slot:icon><x-ds::icon name="chart-bar" /></x-slot:icon>
                    </x-ds::nav-item>
                    <x-slot:footer>
                        <x-ds::user-menu :id="'gallery-account'.($folded ? '-folded' : '')" name="Mara Okafor" email="mara@example.com" align="start" />
                    </x-slot:footer>
                </x-ds::sidebar>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Sub-nav --}}
<section class="ds-spec" id="sub-nav">
    <header class="ds-spec-head">
        <h2>Sub-nav</h2>
        <p>A rail item that holds the pages belonging to it. The children are ordinary nav items, indented under a guide line.</p>
    </header>

    <div class="ds-note">Two different facts, two different marks: the page you are on is the raised card; the section it sits in is drawn at full strength, no card. The open and closed states are rendered by the server, so they are right before Alpine starts.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Expanded <span>&middot; the current page&rsquo;s section open, another closed</span></div>
        <div class="max-w-64 rounded-panel bg-surface p-2">
            <x-ds::nav-item href="#sub-nav" label="Home">
                <x-slot:icon><x-ds::icon name="home" /></x-slot:icon>
            </x-ds::nav-item>
            <x-ds::sub-nav label="Reports">
                <x-slot:icon><x-ds::icon name="chart-bar" /></x-slot:icon>
                <x-ds::nav-item href="#sub-nav" label="Revenue" />
                <x-ds::nav-item href="#sub-nav" label="Churn" :active="true" />
                <x-ds::nav-item href="#sub-nav" label="Usage" />
            </x-ds::sub-nav>
            <x-ds::sub-nav label="Settings">
                <x-slot:icon><x-ds::icon name="cog" /></x-slot:icon>
                <x-ds::nav-item href="#sub-nav" label="Profile" />
                <x-ds::nav-item href="#sub-nav" label="Billing" />
            </x-ds::sub-nav>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Chipped <span>&middot; the admin rail, opened with <code>:open="true"</code> though nothing in it is current</span></div>
        <div class="max-w-64 rounded-panel bg-surface p-2">
            <x-ds::sub-nav label="Users" :chip="true" :open="true">
                <x-slot:icon><x-ds::icon name="users" size="3" /></x-slot:icon>
                <x-ds::nav-item href="#sub-nav" label="Members" />
                <x-ds::nav-item href="#sub-nav" label="Invitations" />
            </x-ds::sub-nav>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Bottom nav item --}}
<section class="ds-spec" id="bottom-nav-item">
    <header class="ds-spec-head">
        <h2>Bottom nav item</h2>
        <p>The phone's tabs. The bar around them is <code>lg:hidden</code>, so on this page it would render nothing; the items are the real component, in a bar drawn to match.</p>
    </header>

    <div class="ds-note">The count is the component's to cap: pass the raw number and anything over 9 is drawn as &ldquo;9+&rdquo;, while a screen reader hears the real figure as part of the label.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">With counts <span>&middot; 3, then 12 drawn as 9+; 0 and null draw nothing</span></div>
        {{-- Wrapped: the plate pads its direct child, which would make the bar
             twice its real height. --}}
        <div>
        <div class="mx-auto max-w-sm overflow-hidden rounded-panel border border-border-strong bg-surface">
            <div class="flex h-16 items-center justify-around px-2">
                <x-ds::bottom-nav-item href="#bottom-nav-item" label="Home" :active="true">
                    <x-slot:icon><x-ds::icon name="home" size="6" /></x-slot:icon>
                </x-ds::bottom-nav-item>
                <x-ds::bottom-nav-item href="#bottom-nav-item" label="Inbox" :badge="3">
                    <x-slot:icon><x-ds::icon name="inbox" size="6" /></x-slot:icon>
                </x-ds::bottom-nav-item>
                <x-ds::bottom-nav-item href="#bottom-nav-item" label="Support" :badge="12">
                    <x-slot:icon><x-ds::icon name="lifebuoy" size="6" /></x-slot:icon>
                </x-ds::bottom-nav-item>
                <x-ds::bottom-nav-item href="#bottom-nav-item" label="Reports" :badge="0">
                    <x-slot:icon><x-ds::icon name="chart-bar" size="6" /></x-slot:icon>
                </x-ds::bottom-nav-item>
                <x-ds::bottom-nav-item label="More">
                    <x-slot:icon><x-ds::icon name="menu" size="6" /></x-slot:icon>
                </x-ds::bottom-nav-item>
            </div>
        </div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Sheet --}}
<section class="ds-spec" id="sheet">
    <header class="ds-spec-head">
        <h2>Sheet</h2>
        <p>The mobile form of a modal or drawer. In the app it is the &ldquo;More&rdquo; menu &mdash; the largest single block in the shell.</p>
    </header>

    <div class="ds-note">Tile colours are a <em>pass-through, not a token</em>: these are decorative wayfinding, and five semantic tones do not stretch to ten features without lying about meaning.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Rows <span>&middot; shown flat; the real sheet slides up over a scrim</span></div>
        <div class="mx-auto max-w-sm overflow-hidden rounded-sheet border border-border bg-surface">
            <div class="flex justify-center pt-3 pb-2"><div class="h-1 w-10 rounded-full bg-fg/20"></div></div>
            <div class="flex items-center justify-between border-b border-divider px-5 pb-4">
                <h2 class="text-title text-fg">More Services</h2>
                <x-ds::icon name="x-mark" size="5" class="text-fg-muted" />
            </div>
            <div class="px-3 py-2">
                <x-ds::sheet-item href="#sheet" label="Projects" description="View and manage every project">
                    <x-slot:icon><x-ds::icon name="document-text" size="5" /></x-slot:icon>
                </x-ds::sheet-item>
                <x-ds::sheet-item href="#sheet" label="Reports" description="Usage and activity over time">
                    <x-slot:icon><x-ds::icon name="briefcase" size="5" /></x-slot:icon>
                </x-ds::sheet-item>
                <x-ds::sheet-item label="Forecasting" description="Not available on this plan" :disabled="true">
                    <x-slot:icon><x-ds::icon name="banknotes" size="5" /></x-slot:icon>
                </x-ds::sheet-item>
            </div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Modal --}}
<section class="ds-spec" id="modal">
    <header class="ds-spec-head">
        <h2>Modal</h2>
        <p>The surface that blocks the page until the reader deals with it. The desktop form of what the sheet does on a phone.</p>
    </header>

    <div class="ds-note">Press <em>Open</em> to show each one <em>as it really renders</em> &mdash; the specimen plate carries a <code>transform</code>, which makes it the containing block for a <code>fixed</code> child, so this is the actual component with its actual scrim, boxed rather than redrawn. Its footer buttons close it here.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Confirmation <span>&middot; size sm &middot; the way out on the left, the answer on the right</span></div>
        <div class="relative h-80 [transform:translateZ(0)]" x-data="{ shown: false }">
            <x-ds::button variant="secondary" size="sm" class="m-4" x-on:click="shown = true">Open</x-ds::button>
            <x-ds::modal open="shown" size="sm" title="Delete report?" description="This cannot be undone.">
                The report and every export made from it are removed immediately.
                <x-slot:footer>
                    <x-ds::button x-on:click="shown = false" variant="ghost" size="sm">Cancel</x-ds::button>
                    <x-ds::button x-on:click="shown = false" variant="danger" size="sm">Delete report</x-ds::button>
                </x-slot:footer>
            </x-ds::modal>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Scrolling body <span>&middot; the BODY scrolls, not the panel &mdash; the title keeps naming it and the footer keeps its actions</span></div>
        <div class="relative h-96 [transform:translateZ(0)]" x-data="{ shown: false }">
            <x-ds::button variant="secondary" size="sm" class="m-4" x-on:click="shown = true">Open</x-ds::button>
            <x-ds::modal open="shown" size="lg" title="Release notes" description="v0.3.0 · every change since v0.2.1">
                <div class="space-y-3 pb-2">
                    @foreach (['Modal and dropdown', 'Four missing specs written', 'Render tests that instantiate Blade', 'Focus trap without a plugin', 'Arrow-key menu navigation', 'Scanner-safe class maps'] as $line)
                        <p><span class="font-semibold text-fg">{{ $line }}</span> &mdash; every class a component emits is now asserted to exist in the compiled CSS, which is the check the icon-size bug walked straight past.</p>
                    @endforeach
                </div>
                <x-slot:footer>
                    <x-ds::button x-on:click="shown = false" variant="secondary" size="sm">Close</x-ds::button>
                </x-slot:footer>
            </x-ds::modal>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Wide <span>&middot; size 3xl &middot; for content whose natural measure is HORIZONTAL &mdash; a table at 28rem is a column of wrapped cells, not a preview</span></div>
        <div class="relative h-96 [transform:translateZ(0)]" x-data="{ shown: false }">
            <x-ds::button variant="secondary" size="sm" class="m-4" x-on:click="shown = true">Open</x-ds::button>
            <x-ds::modal open="shown" size="3xl" title="invoice-2026-08.csv" description="First 4 of 1,204 rows">
                <x-ds::table :columns="[
                    ['label' => 'Reference', 'width' => 'w-32'],
                    'Account',
                    ['label' => 'Period', 'width' => 'w-28'],
                    ['label' => 'Amount', 'align' => 'right', 'width' => 'w-32'],
                ]">
                    @foreach ([
                        ['INV-4821', 'Northwind Trading', 'Aug 2026', '1,240.00'],
                        ['INV-4822', 'Contoso Logistics', 'Aug 2026', '318.50'],
                        ['INV-4823', 'Fabrikam Industrial', 'Aug 2026', '9,700.25'],
                        ['INV-4824', 'Tailspin Freight', 'Aug 2026', '76.00'],
                    ] as [$ref, $account, $period, $amount])
                        <x-ds::table-row>
                            <x-ds::table-cell :nowrap="true" class="font-medium text-fg">{{ $ref }}</x-ds::table-cell>
                            <x-ds::table-cell>{{ $account }}</x-ds::table-cell>
                            <x-ds::table-cell :nowrap="true">{{ $period }}</x-ds::table-cell>
                            <x-ds::table-cell align="right" class="tabular-nums">{{ $amount }}</x-ds::table-cell>
                        </x-ds::table-row>
                    @endforeach
                </x-ds::table>
                <x-slot:footer>
                    <x-ds::button x-on:click="shown = false" variant="secondary" size="sm">Close</x-ds::button>
                    <x-ds::button x-on:click="shown = false" size="sm">Import</x-ds::button>
                </x-slot:footer>
            </x-ds::modal>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Every width <span>&middot; sm 24rem &middot; md 28 &middot; lg 32 &middot; xl 36 &middot; 2xl 42 &middot; 3xl 48 &middot; 4xl 56 &middot; full = the container less its p-4 gutter, capped at 96rem</span></div>
        <div class="flex flex-col gap-1.5 p-4">
            @foreach (['sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-lg', 'xl' => 'max-w-xl', '2xl' => 'max-w-2xl', '3xl' => 'max-w-3xl', '4xl' => 'max-w-4xl', 'full' => 'max-w-[96rem]'] as $name => $class)
                <div class="flex items-center gap-3">
                    <code class="w-12 shrink-0 text-meta text-fg-muted">{{ $name }}</code>
                    <div class="{{ $class }} h-6 w-full rounded-chip bg-neutral-tint"></div>
                </div>
            @endforeach
        </div>
        <div class="ds-note"><code>full</code> is capped at 96rem: uncapped it measures 2528px on a 2560 monitor, which is a line length nobody reads. Below a ~1568px viewport the cap does nothing at all. Past roughly <code>3xl</code>, ask whether it wants to be a page. Something needing 900px of horizontal room usually also wants a URL and a back button.</div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Not dismissible <span>&middot; no close button, no backdrop dismiss &mdash; so the footer MUST offer a way out</span></div>
        <div class="relative h-72 [transform:translateZ(0)]" x-data="{ shown: false }">
            <x-ds::button variant="secondary" size="sm" class="m-4" x-on:click="shown = true">Open</x-ds::button>
            <x-ds::modal open="shown" size="sm" title="Session expired" :dismissible="false">
                You were signed out because the session ended. Anything unsaved is still here.
                <x-slot:footer>
                    <x-ds::button x-on:click="shown = false" variant="ghost" size="sm">Discard</x-ds::button>
                    <x-ds::button x-on:click="shown = false" size="sm">Sign back in</x-ds::button>
                </x-slot:footer>
            </x-ds::modal>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Dropdown --}}
<section class="ds-spec" id="dropdown">
    <header class="ds-spec-head">
        <h2>Dropdown</h2>
        <p>A menu of verbs anchored to the control that opened it. Not a select &mdash; a select holds values and posts them; this holds actions and performs them.</p>
    </header>

    <div class="ds-note">Elevation is <em>float, not overlay</em>. The shadow scale is where the system says whether a surface hovers over the page or blocks it, and this one hovers.</div>

    <div class="ds-note">Press a trigger to open its menu: the gallery loads Alpine and the package's script, as a host's page does, and each plate leaves room for its menu. Until Alpine starts a menu is <em>x-cloak</em>ed, so a page never shows one open by mistake.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">bottom-end <span>&middot; the default, because a trigger on the right runs off the page any other way</span></div>
        <div class="flex h-80 items-start justify-center pt-2">
            <x-ds::dropdown>
                <x-slot:trigger>
                    <x-ds::button variant="secondary" size="sm">
                        Actions
                        <x-ds::icon name="chevron-down" variant="mini" size="4" />
                    </x-ds::button>
                </x-slot:trigger>

                <x-ds::dropdown-item icon="pencil-square" href="#dropdown">Edit report</x-ds::dropdown-item>
                <x-ds::dropdown-item icon="document-duplicate" href="#dropdown" description="Copies the fields, not the history">Duplicate</x-ds::dropdown-item>
                <x-ds::dropdown-item icon="arrow-down-tray" href="#dropdown">Export as CSV</x-ds::dropdown-item>
                <x-ds::dropdown-item icon="archive-box" :disabled="true">Archive</x-ds::dropdown-item>
                <x-ds::dropdown-item icon="trash" tone="danger" as="button">Delete</x-ds::dropdown-item>
            </x-ds::dropdown>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">top-start <span>&middot; position, margin AND transform origin together, so it grows from the corner it is pinned by</span></div>
        <div class="flex h-64 items-end justify-center pb-2">
            <x-ds::dropdown placement="top-start">
                <x-slot:trigger>
                    <x-ds::button variant="secondary" size="sm" iconOnly aria-label="Row actions">
                        <x-ds::icon name="ellipsis-vertical" size="4" />
                    </x-ds::button>
                </x-slot:trigger>

                <x-ds::dropdown-item icon="eye" href="#dropdown">View</x-ds::dropdown-item>
                <x-ds::dropdown-item icon="pencil-square" href="#dropdown">Edit</x-ds::dropdown-item>
                <x-ds::dropdown-item icon="trash" tone="danger" as="button">Delete</x-ds::dropdown-item>
            </x-ds::dropdown>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">In a toolbar <span>&middot; a flex row &mdash; where a stretched root would silently detach the menu from its trigger</span></div>
        <div class="flex h-72 items-center gap-2 px-4">
            <x-ds::button variant="secondary" size="sm">Filter</x-ds::button>
            <x-ds::button variant="secondary" size="sm">Sort</x-ds::button>
            <x-ds::dropdown placement="bottom-start">
                <x-slot:trigger>
                    <x-ds::button variant="secondary" size="sm">
                        Export
                        <x-ds::icon name="chevron-down" variant="mini" size="4" />
                    </x-ds::button>
                </x-slot:trigger>

                <x-ds::dropdown-item icon="table-cells" href="#dropdown">CSV</x-ds::dropdown-item>
                <x-ds::dropdown-item icon="document-text" href="#dropdown">PDF</x-ds::dropdown-item>
            </x-ds::dropdown>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Popover --}}
<section class="ds-spec" id="popover">
    <header class="ds-spec-head">
        <h2>Popover</h2>
        <p>A small panel of anything, anchored to the button that opened it: filters, a share form, a few settings. A non-modal dialog &mdash; the dropdown stays a menu.</p>
    </header>

    <div class="ds-note">Press a trigger to open its panel, placed by the package's script: flipped when there is no room, and kept on screen. The panels are <em>x-cloak</em>ed until Alpine shows them, so without the script they stay closed.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Triggers <span>&middot; your own button; the popover gives it aria-expanded and aria-controls</span></div>
        <div class="{{ $row }}">
            <x-ds::popover label="Filters">
                <x-slot:trigger>
                    <x-ds::button variant="secondary" size="sm">
                        Filters
                        <x-ds::icon name="chevron-down" variant="mini" size="4" />
                    </x-ds::button>
                </x-slot:trigger>
                <x-ds::checkbox name="g-pop-failed" label="Only failed runs" />
            </x-ds::popover>
            <x-ds::popover labelledby="g-pop-share" placement="bottom-end" width="lg">
                <x-slot:trigger>
                    <x-ds::button size="sm">Share</x-ds::button>
                </x-slot:trigger>
                <h3 id="g-pop-share" class="text-section font-semibold text-fg">Share this report</h3>
            </x-ds::popover>
            <x-ds::popover label="Column settings" placement="right-start" width="sm">
                <x-slot:trigger>
                    <x-ds::button variant="ghost" size="sm" iconOnly aria-label="Column settings">
                        <x-ds::icon name="cog" size="4" />
                    </x-ds::button>
                </x-slot:trigger>
                <x-ds::checkbox name="g-pop-col" label="Show totals" />
            </x-ds::popover>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Hover card --}}
<section class="ds-spec" id="hover-card">
    <header class="ds-spec-head">
        <h2>Hover card</h2>
        <p>A look at where a link goes, on hover or keyboard focus, after half a second. Supplementary by contract: the trigger is untouched, a tap still follows it, and nothing in the card is only in the card.</p>
    </header>

    <div class="ds-note">Hover or focus a trigger to open its card. The triggers are your own links, unchanged; without the script the cards stay closed and the links still go where they say.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">In running text <span>&middot; spans throughout, so it can sit inside a paragraph</span></div>
        <p class="text-body text-fg-body">
            Assigned to
            <x-ds::hover-card>
                <x-slot:trigger><x-ds::link href="#hover-card" variant="muted">Ada Lovelace</x-ds::link></x-slot:trigger>
                <span class="block font-medium text-fg">Ada Lovelace</span>
                <span class="block text-meta text-fg-muted">Analyst, Engines team</span>
            </x-ds::hover-card>
            and reviewed by
            <x-ds::hover-card placement="top" width="sm">
                <x-slot:trigger><x-ds::link href="#hover-card" variant="muted">Grace Hopper</x-ds::link></x-slot:trigger>
                <span class="block font-medium text-fg">Grace Hopper</span>
            </x-ds::hover-card>.
        </p>
    </div>
</section>

{{-- ─────────────────────────────────────────── Announcement bar --}}
<section class="ds-spec" id="announcement-bar">
    <header class="ds-spec-head">
        <h2>Announcement bar</h2>
        <p>A full-width banner above the app&rsquo;s chrome: maintenance, a trial ending, a new feature. A landmark, not a live region, unless an outage is marked urgent.</p>
    </header>

    <div class="ds-note">With <em>no script</em> here the dismissible bars show <em>no close control</em>: it appears only once the package&rsquo;s script has started, so it is never a control that does nothing.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Tones <span>&middot; neutral is the inverse surface; the rest are the alert&rsquo;s washes</span></div>
        <div class="flex flex-col gap-2">
            <x-ds::announcement-bar href="#status">Scheduled maintenance on Saturday, 02:00 to 03:00 UTC.</x-ds::announcement-bar>
            <x-ds::announcement-bar tone="accent" icon="sparkles" dismissible>Exports are here: CSV and PDF from every report.
                <x-slot:action><x-ds::button size="sm" variant="secondary">Try it</x-ds::button></x-slot:action>
            </x-ds::announcement-bar>
            <x-ds::announcement-bar tone="success" dismissible>All systems are back to normal.</x-ds::announcement-bar>
            <x-ds::announcement-bar tone="warning" dismissKey="gallery-trial" href="#billing" actionLabel="Choose a plan">Your trial ends in 3 days.</x-ds::announcement-bar>
            <x-ds::announcement-bar tone="danger" :urgent="true">Card payments are failing. We are on it.</x-ds::announcement-bar>
            <x-ds::announcement-bar tone="neutral" :icon="false">No icon, for a message that needs none.</x-ds::announcement-bar>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Trial banner --}}
<section class="ds-spec" id="trial-banner">
    <header class="ds-spec-head">
        <h2>Trial banner</h2>
        <p>The time left in a trial, counted on the server: accent with time to spare, warning from three days, danger on the last day. An ended trial says so in its own words, with no ring.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Bar <span>&middot; an announcement bar with a ring</span></div>
        <div class="flex flex-col gap-2">
            <x-ds::trial-banner :daysLeft="9" href="#billing" />
            <x-ds::trial-banner :daysLeft="3" href="#billing" />
            <x-ds::trial-banner :daysLeft="1" href="#billing" />
            <x-ds::trial-banner :daysLeft="0" href="#billing" />
            <x-ds::trial-banner :daysLeft="-1" href="#billing" actionLabel="Choose a plan" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Card <span>&middot; in the page</span></div>
        <div class="flex flex-col gap-3 px-4 pb-4">
            <x-ds::trial-banner variant="card" :daysLeft="12" href="#billing">Upgrade to keep your projects and history.</x-ds::trial-banner>
            <x-ds::trial-banner variant="card" :daysLeft="2" href="#billing" />
            <x-ds::trial-banner variant="card" :daysLeft="-1" href="#billing" actionLabel="Choose a plan" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Confirm button --}}
<section class="ds-spec" id="confirm-button">
    <header class="ds-spec-head">
        <h2>Confirm button</h2>
        <p>A destructive button that asks in its own place: &ldquo;Are you sure? Cancel Delete&rdquo;. The confirm control is hidden from the server and shown only by the script, so without it the action cannot be reached.</p>
    </header>

    <div class="ds-note">Press one to ask the question in place. Without the script they stay at rest, which is also how they fail: safe.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Variants and sizes <span>&middot; danger by default; secondary and ghost are drawn in the danger tone</span></div>
        <div class="{{ $row }}">
            <x-ds::confirm-button type="button" />
            <x-ds::confirm-button type="button" variant="secondary" label="Revoke access" />
            <x-ds::confirm-button type="button" variant="ghost" size="sm" label="Remove" />
            <x-ds::confirm-button type="button" variant="primary" size="lg" label="Archive all" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Hold button --}}
<section class="ds-spec" id="hold-button">
    <header class="ds-spec-head">
        <h2>Hold button</h2>
        <p>Confirmed by holding it, pointer or Space or Enter, while it fills; or for keyboard and assistive technology, by pressing it twice. The instruction is the button&rsquo;s own words.</p>
    </header>

    <div class="ds-note">The part-filled ones below are set by hand to the custom property the script writes while a button is held.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Tones and fill <span>&middot; at rest, a third held, two thirds held</span></div>
        <div class="{{ $row }}">
            <x-ds::hold-button label="Hold to delete" />
            <x-ds::hold-button label="Hold to delete" style="--ds-hold-rest: 66%" />
            <x-ds::hold-button label="Hold to delete" style="--ds-hold-rest: 33%" />
        </div>
        <div class="{{ $row }} mt-3">
            <x-ds::hold-button tone="neutral" size="sm" label="Hold to archive" />
            <x-ds::hold-button tone="neutral" size="sm" label="Hold to archive" style="--ds-hold-rest: 50%" />
            <x-ds::hold-button size="lg" label="Hold to empty the bin" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Confirm popover --}}
<section class="ds-spec" id="confirm-popover">
    <header class="ds-spec-head">
        <h2>Confirm popover</h2>
        <p>An anchored confirmation card on the popover: the question, its consequence, Cancel and Confirm, and optionally a name to type first. An alertdialog, so the consequence is read with the question.</p>
    </header>

    <div class="ds-note">Press a trigger to open its card, with type-to-confirm where it asks for it. Without the script the cards stay closed, as the popover&rsquo;s do.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Triggers <span>&middot; your own button</span></div>
        <div class="{{ $row }}">
            <x-ds::confirm-popover title="Delete this report?" description="Its 12 runs go with it.">
                <x-slot:trigger><x-ds::button variant="danger" size="sm">Delete</x-ds::button></x-slot:trigger>
            </x-ds::confirm-popover>
            <x-ds::confirm-popover title="Delete project?" description="This cannot be undone." confirmText="acme-prod" confirmLabel="Delete project">
                <x-slot:trigger><x-ds::button variant="secondary" tone="danger" size="sm">Delete project</x-ds::button></x-slot:trigger>
            </x-ds::confirm-popover>
            <x-ds::confirm-popover tone="neutral" title="Revoke key?" confirmLabel="Revoke" type="button">
                <x-slot:trigger><x-ds::button variant="ghost" size="sm">Revoke</x-ds::button></x-slot:trigger>
            </x-ds::confirm-popover>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Theme switcher --}}
<section class="ds-spec" id="theme-switcher">
    <header class="ds-spec-head">
        <h2>Theme switcher</h2>
        <p>Light, dark or the system&rsquo;s, remembered in the browser and applied to the page. Its partner, <code>&lt;x-ds::theme-script /&gt;</code>, goes in the head before the CSS so the first paint is already right.</p>
    </header>

    <div class="ds-note">The server draws <em>System</em>, because it cannot read the browser&rsquo;s storage; the script then shows the theme this browser chose. Pressing one here changes the theme of the specimens it governs, and is remembered in this browser.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">segmented and button <span>&middot; three choices side by side for a settings page; one icon that steps through them for a header</span></div>
        <div class="{{ $row }}">
            <x-ds::theme-switcher storageKey="gallery-theme" />
            <x-ds::theme-switcher variant="button" storageKey="gallery-theme" />
            <x-ds::theme-switcher variant="button" size="sm" storageKey="gallery-theme" />
        </div>
        <div class="px-4 pb-4 ds-tick">A third shape, <code>variant="menu"</code>, is a row of three radio items for inside a menu; the user menu below shows it.</div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Context menu --}}
<section class="ds-spec" id="context-menu">
    <header class="ds-spec-head">
        <h2>Context menu</h2>
        <p>The dropdown&rsquo;s menu, opened where the reader points: a right-click, a long press, or Shift+F10 on the focused row. The browser&rsquo;s own menu stays on fields and links inside.</p>
    </header>

    <div class="ds-note">Right-click the area, or press the context-menu key on it, to open the menu. Without the script a right-click shows the browser&rsquo;s own menu instead.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">A region <span>&middot; the default slot; the items go in <code>menu</code>, and every one of them must be reachable some other way too</span></div>
        <x-ds::context-menu label="Report actions" class="rounded-panel border border-border bg-surface p-4">
            <p class="text-section font-semibold text-fg">Q3 revenue</p>
            <p class="text-meta text-fg-muted">Ready, &pound;12,400</p>
            <x-slot:menu>
                <x-ds::dropdown-item icon="pencil-square" href="#context-menu">Edit</x-ds::dropdown-item>
                <x-ds::dropdown-item icon="document-duplicate" href="#context-menu">Duplicate</x-ds::dropdown-item>
                <x-ds::dropdown-item icon="trash" tone="danger" as="button">Delete</x-ds::dropdown-item>
            </x-slot:menu>
        </x-ds::context-menu>
    </div>
</section>

{{-- ─────────────────────────────────────────── User menu --}}
<section class="ds-spec" id="user-menu">
    <header class="ds-spec-head">
        <h2>User menu</h2>
        <p>The account menu in an app shell: an avatar trigger, a header that says who is signed in, the host&rsquo;s groups of items, a theme row, and a sign-out that is a real POST form &mdash; never a link a prefetcher can follow.</p>
    </header>

    <div class="ds-note">Built on <code>ds::dropdown</code>, so it needs Alpine: press a trigger to open the panel. On a phone it stays a dropdown, sized to the screen.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Full and compact <span>&middot; name and email beside the avatar, or the avatar alone for a narrow header</span></div>
        <div class="flex items-start justify-between gap-4 px-4">
            <x-ds::user-menu align="start" name="Ada Lovelace" email="ada@example.com" plan="Pro" signOutAction="#user-menu" class="w-56">
                <div role="group" aria-label="Account">
                    <x-ds::dropdown-item href="#user-menu" icon="user-circle">Profile</x-ds::dropdown-item>
                    <x-ds::dropdown-item href="#user-menu" icon="cog-6-tooth">Settings</x-ds::dropdown-item>
                    <x-ds::dropdown-item href="#user-menu" icon="credit-card">Billing</x-ds::dropdown-item>
                </div>
                <div role="group" aria-label="Help">
                    <x-ds::dropdown-item href="#user-menu" icon="book-open">Documentation</x-ds::dropdown-item>
                </div>
                <x-slot:theme><x-ds::theme-switcher variant="menu" storageKey="gallery-theme" /></x-slot:theme>
            </x-ds::user-menu>
            <x-ds::user-menu name="Grace Hopper" email="grace@example.com" :compact="true" signOutAction="#user-menu" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Team switcher --}}
@php
    $galleryTeams = [
        ['id' => 1, 'name' => 'Acme Inc', 'meta' => 'Pro plan · 12 members'],
        ['id' => 2, 'name' => 'Globex', 'meta' => 'Team plan · 48 members'],
        ['id' => 3, 'name' => 'Initech', 'meta' => 'Free'],
        ['id' => 4, 'name' => 'Umbrella Labs', 'meta' => 'Pro plan · 3 members', 'initials' => 'UL'],
    ];
    $galleryTeamLinks = array_map(fn ($t) => $t + ['href' => '#team-switcher'], $galleryTeams);
@endphp
<section class="ds-spec" id="team-switcher">
    <header class="ds-spec-head">
        <h2>Team switcher</h2>
        <p>Switch workspace, team or account: a square avatar, the team&rsquo;s name and plan, and a list with a check on the current one. Past six teams it grows a search field ranked like the command palette.</p>
    </header>

    <div class="ds-note">With the script, as here, the markup is a trigger and a listbox. The no-script form underneath is a real one: a native select and a Switch button that posts it, or plain links when every team has an <code>href</code>.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Without the script <span>&middot; a form with <code>action</code>, and links when every row has <code>href</code></span></div>
        <div class="grid gap-6 px-4 sm:grid-cols-2">
            <x-ds::team-switcher :teams="$galleryTeams" current="2" name="team" action="#team-switcher" method="PUT" />
            <x-ds::team-switcher :teams="$galleryTeamLinks" current="2" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Avatar --}}
<section class="ds-spec" id="avatar">
    <header class="ds-spec-head">
        <h2>Avatar</h2>
        <p>An image when there is one, initials when there is not. Round is a person; square is a company, a project or a file.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sizes <span>&middot; sm is 32px, level with a small button in a table row</span></div>
        <div class="{{ $row }} justify-center">
            <x-ds::avatar name="Ada Lovelace" size="xs" />
            <x-ds::avatar name="Ada Lovelace" size="sm" />
            <x-ds::avatar name="Ada Lovelace" size="md" />
            <x-ds::avatar name="Ada Lovelace" size="lg" />
            <x-ds::avatar name="Acme Holdings" :square="true" size="lg" />
            <x-ds::avatar size="lg" />
        </div>
        <div class="px-4 pb-4 ds-tick">Initials come from the FIRST and LAST word &mdash; <code>Ada King Lovelace</code> is AL, because the middle name is the part nobody uses.</div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Avatar group --}}
@php
    $galleryTeam = [
        ['name' => 'Ada Lovelace'],
        ['name' => 'Grace Hopper'],
        ['name' => 'Alan Turing'],
        ['name' => 'Katherine Johnson'],
        ['name' => 'Edsger Dijkstra'],
        ['name' => 'Acme Holdings', 'square' => true],
    ];
@endphp
<section class="ds-spec" id="avatar-group">
    <header class="ds-spec-head">
        <h2>Avatar group</h2>
        <p>The existing avatar, stacked. Each one sits on an opaque surface backing ringed in the ground colour, so the overlap reads as a cut-out on the panel and on the sunken ground, in both themes.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sizes <span>&middot; max, then +K; the size passes down to every avatar and the chip</span></div>
        <div class="{{ $row }} gap-6 px-4">
            <x-ds::avatar-group :avatars="$galleryTeam" :max="3" size="xs" />
            <x-ds::avatar-group :avatars="$galleryTeam" :max="4" label="Project members" />
            <x-ds::avatar-group :avatars="$galleryTeam" :max="3" size="md" :total="24" href="#avatar-group" />
            <x-ds::avatar-group :avatars="$galleryTeam" size="lg" />
        </div>
        <div class="px-4 pb-4 ds-tick">A screen reader hears one sentence &mdash; &ldquo;Ada Lovelace, Grace Hopper, Alan Turing, and 3 more&rdquo; &mdash; not six images and a number.</div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">On the sunken ground</div>
        <div class="rounded-control bg-surface-sunken p-4">
            <x-ds::avatar-group :avatars="$galleryTeam" :max="4" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Presence stack --}}
<section class="ds-spec" id="presence-stack">
    <header class="ds-spec-head">
        <h2>Presence stack</h2>
        <p>Who is here now: the avatar group's stack, with a status dot on each face, what they are doing in its tooltip, and the rest in a popover behind &ldquo;+K&rdquo;.</p>
    </header>

    <div class="ds-note">The status is a shape as well as a colour: online solid, away half full, busy barred, offline hollow. The words are in each face's name.</div>

    @php
        $galleryHere = [
            ['name' => 'Maya Patel', 'status' => 'online', 'activity' => 'typing…', 'tone' => 1],
            ['name' => 'Sam Lee', 'status' => 'away'],
            ['name' => 'Ola Nordmann', 'status' => 'busy', 'tone' => 3],
            ['name' => 'Kim Ito', 'status' => 'offline', 'activity' => 'viewing'],
            ['name' => 'Ana Silva', 'status' => 'online'],
        ];
    @endphp

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sizes <span>&middot; rings in a cursor's colour; +K a popover, or a link with href</span></div>
        <div class="{{ $row }} gap-6 px-4">
            <x-ds::presence-stack :people="$galleryHere" :max="3" size="xs" />
            <x-ds::presence-stack :people="$galleryHere" :max="4" label="On this page" />
            <x-ds::presence-stack :people="$galleryHere" :max="3" size="md" :total="12" href="#presence-stack" />
            <x-ds::presence-stack :people="array_slice($galleryHere, 0, 3)" size="lg" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Media (batch 22) --}}
@php
    $galleryMedia = \Shipbytes\BladeUi\Tests\Fixtures\Media::class;
    $galleryPhotos = $galleryMedia::photos();
@endphp
<section class="ds-spec" id="photo-grid">
    <header class="ds-spec-head">
        <h2>Photo grid</h2>
        <p>Photos as tiles in a named list: equal tiles, masonry columns or justified rows, with &ldquo;+N&rdquo; past a maximum. Each tile is a link to its photo; with <code>lightbox</code> it opens large in place.</p>
    </header>

    <div class="ds-note">Columns follow the grid's own width, not the window's. A photo with no alt throws while debugging and is named by its position in production.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Grid <span>&middot; square, max 5 with +N, a lightbox with thumbnails (press a tile)</span></div>
        <div class="max-w-xl px-4"><x-ds::photo-grid :photos="$galleryPhotos" :max="5" :lightbox="true" label="Trip" /></div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Grid ratios <span>&middot; 16:9 at four columns, gap md, unrounded</span></div>
        <div class="px-4"><x-ds::photo-grid :photos="array_slice($galleryPhotos, 0, 4)" :columns="4" ratio="16:9" gap="md" :rounded="false" /></div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Masonry <span>&middot; each photo at its own shape, down the columns</span></div>
        <div class="max-w-xl px-4"><x-ds::photo-grid :photos="$galleryPhotos" layout="masonry" /></div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Justified <span>&middot; rows of one height, by aspect ratio</span></div>
        <div class="px-4"><x-ds::photo-grid :photos="$galleryPhotos" layout="justified" gap="md" /></div>
    </div>
</section>

<section class="ds-spec" id="lightbox">
    <header class="ds-spec-head">
        <h2>Lightbox</h2>
        <p>Photos one at a time over the page, in the modal's layer and always dark: arrows, swipe, Home and End; zoom by click, double tap, pinch or <kbd>+</kbd>; the thumbnail blurred while a photo loads.</p>
    </header>

    <div class="ds-note">Openers are any links marked <code>x-ds-lightbox="name"</code>. Without the script they are links to the full photo.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Own openers <span>&middot; the original link, no swipe-down to close</span></div>
        <div class="{{ $row }} gap-2 px-4" x-data>
            @foreach (array_slice($galleryPhotos, 0, 3) as $p)
                <a href="{{ $p['src'] }}" x-ds-lightbox="gallery-loose" @if ($p['caption']) data-ds-lightbox-caption="{{ $p['caption'] }}" @endif class="block size-20 overflow-hidden rounded-control focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">
                    <img src="{{ $p['src'] }}" alt="{{ $p['alt'] }}" class="size-full object-cover" />
                </a>
            @endforeach
        </div>
        <x-ds::lightbox name="gallery-loose" :original="true" :dismissible="false" />
    </div>
</section>

<section class="ds-spec" id="link-preview">
    <header class="ds-spec-head">
        <h2>Link preview</h2>
        <p>A URL as a card, from metadata the server already fetched. Only http and https become links; the whole card is one link, named by its title and domain.</p>
    </header>

    <div class="ds-note">A failed image leaves its frame and a photo icon, with no script. <code>javascript:</code> and <code>data:</code> URLs are drawn as text.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Row and card <span>&middot; favicon, site, author and date; dismiss in a composer</span></div>
        <div class="grid gap-4 px-4 md:grid-cols-2">
            <x-ds::link-preview url="https://www.example.com/journal/harbour-mornings" title="Mornings in the harbour: a year of photographs" description="Fifty-two dawns from the same pier, one each week, and what changed." :image="$galleryPhotos[0]['src']" site="The Example Journal" author="Ada Lovelace" publishedAt="2026-11-14" />
            <x-ds::link-preview url="https://example.org/guides/ridge" title="The ridge path, step by step" description="Six miles, two climbs, one view." :image="$galleryPhotos[1]['src']" variant="card" site="Example Guides" :dismiss="true" />
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Compact, loading, failed, unsafe <span>&middot; a broken image keeps its frame</span></div>
        <div class="flex flex-col items-start gap-3 px-4">
            <x-ds::link-preview url="https://example.net/a/very/long/path" title="Release notes for 4.2" variant="compact" />
            <x-ds::link-preview url="https://example.com" :loading="true" class="w-full max-w-md" />
            <x-ds::link-preview url="https://example.com/gone" :failed="true" />
            <x-ds::link-preview url="https://example.com/broken" title="An image that did not load" image="data:image/png;base64,AAAA" class="w-full max-w-md" />
            <x-ds::link-preview url="javascript:alert(1)" title="Not a link: the URL was javascript:" variant="compact" />
        </div>
    </div>
</section>

<section class="ds-spec" id="audio-player">
    <header class="ds-spec-head">
        <h2>Audio player</h2>
        <p>A recording with its own controls over a real audio element: a scrubber over the waveform, the time in words for a screen reader, speed, and a transcript that follows along. One plays at a time.</p>
    </header>

    <div class="ds-note">Without the script it is the browser's own player, and the transcript plain text.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Full <span>&middot; waveform, cues, download</span></div>
        <div class="max-w-xl px-4">
            <x-ds::audio-player :src="$galleryMedia::audio()" title="Voice note from Maya" artist="Maya Patel" :duration="90" :waveform="$galleryMedia::waveform()" :download="true"
                :cues="[['start' => 0, 'end' => 4, 'text' => 'Hi, it is Maya, about Thursday.', 'speaker' => 'Maya'], ['start' => 4, 'end' => 30, 'text' => 'The room moved to the third floor.'], ['start' => 30, 'end' => 90, 'text' => 'Call me back when you can.']]" />
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Compact <span>&middot; for a chat bubble; with and without a waveform</span></div>
        <div class="flex max-w-md flex-col gap-3 px-4">
            <x-ds::audio-player :src="$galleryMedia::audio()" variant="compact" label="Voice message" :duration="90" :waveform="$galleryMedia::waveform(40)" />
            <x-ds::audio-player :src="$galleryMedia::audio()" variant="compact" label="Call recording" :duration="90" />
        </div>
    </div>
</section>

<section class="ds-spec" id="dictation-button">
    <header class="ds-spec-head">
        <h2>Dictation button</h2>
        <p>A microphone toggle that types what is said into a field, at its caret. Shown only where the browser has speech recognition: in Chrome, Edge and Safari, not Firefox.</p>
    </header>

    <div class="ds-note">In Chrome and Edge the audio goes to the browser maker's speech service. Escape stops it.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Beside a field <span>&middot; ghost and secondary, md and sm</span></div>
        <div class="flex max-w-md items-end gap-2 px-4">
            <div class="flex-1"><x-ds::input as="textarea" id="gallery-dictate" name="gallery-dictate" label="Message" /></div>
            <x-ds::dictation-button for="gallery-dictate" />
            <x-ds::dictation-button for="gallery-dictate" size="sm" variant="secondary" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Progress --}}
<section class="ds-spec" id="progress">
    <header class="ds-spec-head">
        <h2>Progress</h2>
        <p>A task with a known length, or one without. The fill reads one number, <code>--ds-progress</code>, so a host moves it with a single binding and no class is ever built at runtime.</p>
    </header>

    <div class="ds-note">The indeterminate sweep is <em>motion-safe</em>. Ask for reduced motion and it becomes a static striped bar &mdash; a still partial bar would read as a real value.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Bar <span>&middot; md and sm, five tones, indeterminate</span></div>
        <div class="flex flex-col gap-5 px-4 pb-4">
            <x-ds::progress label="Uploading report.pdf" :value="64" :showValue="true" />
            <x-ds::progress label="Importing contacts" :value="3" :max="12" tone="accent">3 of 12 files</x-ds::progress>
            <x-ds::progress label="Checks passing" :value="100" tone="success" :showValue="true" size="sm" />
            <x-ds::progress label="Quota" :value="88" tone="warning" :showValue="true" size="sm" />
            <x-ds::progress label="Failed rows" :value="12" tone="danger" :showValue="true" size="sm" />
            <x-ds::progress label="Preparing the export" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Circle <span>&middot; md carries its value inside, sm beside</span></div>
        <div class="{{ $row }} gap-6 px-4">
            <x-ds::progress label="Synced" :value="100" variant="circle" tone="success" :showValue="true" />
            <x-ds::progress label="Disk" :value="91" variant="circle" tone="warning" :showValue="true" :hideLabel="true" />
            <x-ds::progress label="Building" :value="40" variant="circle" size="sm" :showValue="true" />
            <x-ds::progress label="Waiting" variant="circle" size="sm" />
            <x-ds::progress label="Waiting" variant="circle" tone="accent" :hideLabel="true" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Usage meter --}}
<section class="ds-spec" id="usage-meter">
    <header class="ds-spec-head">
        <h2>Usage meter</h2>
        <p>An allowance and what fills it, drawn on the progress bar's track. A <code>meter</code>, not a progressbar: nothing is moving towards done. The tone comes from the thresholds, and over the limit is said in words.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Thresholds <span>&middot; neutral, then warning at 80%, danger at 100%</span></div>
        <div class="flex flex-col gap-5 px-4 pb-4">
            <x-ds::usage-meter label="AI credits" :used="18" :limit="50" unit="credits" />
            <x-ds::usage-meter label="Team seats" :used="9" :limit="10" unit="seats" />
            <x-ds::usage-meter label="Emails this month" :used="5240" :limit="5000" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Segments <span>&middot; a stacked bar and its legend; over the limit they shrink together</span></div>
        <div class="flex flex-col gap-5 px-4 pb-4">
            <x-ds::usage-meter label="Storage" :limit="10" unit="GB" :segments="[
                ['label' => 'Files', 'value' => 4.5, 'tone' => 'accent'],
                ['label' => 'Backups', 'value' => 2, 'tone' => 'success'],
                ['label' => 'Logs', 'value' => 1.25, 'tone' => 'warning'],
            ]" />
            <x-ds::usage-meter label="Storage" :limit="10" unit="GB" :segments="[
                ['label' => 'Files', 'value' => 9, 'tone' => 'accent'],
                ['label' => 'Backups', 'value' => 3],
            ]" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Upgrade prompt --}}
<section class="ds-spec" id="upgrade-prompt">
    <header class="ds-spec-head">
        <h2>Upgrade prompt</h2>
        <p>A usage meter, a headline for its state (near, at or over the limit), what the plan adds, and the way to it. The gate stands where locked content would be; that content is never rendered.</p>
    </header>

    <div class="ds-note">No script anywhere: the close control is a plain handler, as the alert&rsquo;s is.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Card <span>&middot; near the limit, with benefits and a second link</span></div>
        <div class="px-4 pb-4">
            <x-ds::upgrade-prompt label="AI credits" :used="44" :limit="50" unit="credits" plan="Pro" href="#upgrade"
                secondaryHref="#plans" :benefits="['2,000 credits a month', 'Priority support']" :dismissible="true">
                You have used most of this month's credits.
            </x-ds::upgrade-prompt>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Inline <span>&middot; at the limit</span></div>
        <div class="px-4 pb-4">
            <x-ds::upgrade-prompt variant="inline" label="Team seats" :used="10" :limit="10" unit="seats" plan="Team" href="#upgrade" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Gate <span>&middot; over the limit; a dimmed placeholder, the prompt over it</span></div>
        <div class="px-4 pb-4">
            <x-ds::upgrade-prompt variant="gate" label="Storage" :used="1200" :limit="1000" unit="MB" plan="Team" href="#upgrade" secondaryHref="#plans" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Checklist --}}
<section class="ds-spec" id="checklist">
    <header class="ds-spec-head">
        <h2>Checklist</h2>
        <p>Onboarding: &ldquo;3 of 5 done&rdquo;, counted from the items. Each item is a native disclosure that opens to its description and a link to the real task; the first not done is open. Nothing is ticked by the reader: the host detects completion.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">In progress <span>&middot; the optional item is not counted</span></div>
        <div class="max-w-lg px-4 pb-4">
            <x-ds::checklist title="Get set up">
                <x-ds::checklist-item label="Create your workspace" :done="true" />
                <x-ds::checklist-item label="Invite your team" :done="true" description="Everyone you invite gets an email." href="#team" />
                <x-ds::checklist-item label="Connect your domain" description="Add a CNAME record pointing at us." href="#domains" />
                <x-ds::checklist-item label="Add a payment method" description="Needed before your trial ends." href="#billing" />
                <x-ds::checklist-item label="Install the mobile app" :optional="true" description="On iOS and Android." href="#apps" />
            </x-ds::checklist>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Complete <span>&middot; the completion state; its Dismiss appears with the script</span></div>
        <div class="max-w-lg px-4 pb-4">
            <x-ds::checklist title="Get set up" dismissKey="gallery-checklist">
                <x-ds::checklist-item label="Create your workspace" :done="true" />
                <x-ds::checklist-item label="Invite your team" :done="true" />
            </x-ds::checklist>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Gauge --}}
@php
    $gaugeBands = [
        ['at' => 0, 'tone' => 'success'],
        ['at' => 70, 'tone' => 'warning'],
        ['at' => 90, 'tone' => 'danger', 'label' => 'Overloaded'],
    ];
@endphp
<section class="ds-spec" id="gauge">
    <header class="ds-spec-head">
        <h2>Gauge</h2>
        <p>One reading in a range, as an arc. A <code>meter</code>, like the usage meter, but for a level that rises and falls. Bands colour it and give the colour a word, on screen and in <code>aria-valuetext</code>.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Semi <span>&middot; sm, md, lg, with bands at 70 and 90</span></div>
        <div class="flex flex-wrap items-end justify-around gap-6 px-4 pb-4">
            <x-ds::gauge label="CPU" :value="42" :format="['suffix' => '%']" :thresholds="$gaugeBands" size="sm" />
            <x-ds::gauge label="Memory" :value="76" :format="['suffix' => '%']" :thresholds="$gaugeBands" />
            <x-ds::gauge label="Disk" :value="96" :format="['suffix' => '%']" :thresholds="$gaugeBands" size="lg" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Ring <span>&middot; a tone, a value past the range, and no reading</span></div>
        <div class="flex flex-wrap items-end justify-around gap-6 px-4 pb-4">
            <x-ds::gauge label="Score" :value="8.4" :max="10" :format="['decimals' => 1]" tone="accent" variant="ring" size="sm" />
            <x-ds::gauge label="Quota" :value="120" :format="['suffix' => '%']" :thresholds="$gaugeBands" variant="ring" />
            <x-ds::gauge label="Latency" variant="ring" size="lg" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Counter --}}
<section class="ds-spec" id="counter">
    <header class="ds-spec-head">
        <h2>Counter</h2>
        <p>A number that rolls its digits when it changes, from a Livewire re-render or Alpine state. At rest it is plain text from the server, and the roll is an enhancement: without the script the new number simply appears. Instant under reduced motion.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sizes <span>&middot; sm, md, lg, xl; or the surrounding text's</span></div>
        <div class="flex flex-wrap items-baseline gap-6 px-4 pb-4 text-fg">
            <x-ds::counter :value="1284" size="sm" />
            <x-ds::counter :value="1284" size="md" />
            <x-ds::counter :value="1284" size="lg" />
            <x-ds::counter :value="1284" size="xl" class="font-semibold" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Formats <span>&middot; prefix and decimals, compact, a negative with a suffix</span></div>
        <div class="flex flex-wrap items-baseline gap-8 px-4 pb-4 text-title text-fg">
            <x-ds::counter :value="12480.5" :format="['prefix' => '$', 'decimals' => 2]" />
            <x-ds::counter :value="1840000" :format="['compact' => true]" />
            <x-ds::counter :value="-3.5" :format="['decimals' => 1, 'suffix' => '%']" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Sparkline --}}
<section class="ds-spec" id="sparkline">
    <header class="ds-spec-head">
        <h2>Sparkline</h2>
        <p>The shape of a series, word-sized, with no axes. One viewBox stretched to any box, with strokes that keep their width. A <code>role="img"</code> named by a summary written from the data.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Variants <span>&middot; line, area, bars with negatives</span></div>
        <div class="flex flex-wrap items-center gap-8 px-4 pb-4">
            <x-ds::sparkline :values="[220, 240, 210, 260, 300, 280, 250, 230]" :showLast="true" width="lg" />
            <x-ds::sparkline :values="[4, 6, 5, 8, 7, 9, 8, 11]" variant="area" tone="accent" width="lg" />
            <x-ds::sparkline :values="[3, 5, -2, 4, -4, 6, 2, 5]" variant="bar" tone="accent" width="lg" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Edges <span>&middot; empty, one value, all equal, a gap</span></div>
        <div class="flex flex-wrap items-center gap-8 px-4 pb-4">
            <x-ds::sparkline :values="[]" />
            <x-ds::sparkline :values="[5]" />
            <x-ds::sparkline :values="[7, 7, 7, 7]" />
            <x-ds::sparkline :values="[4, 6, null, null, 3, 7, 6]" tone="danger" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">In a stat tile <span>&middot; through its <code>caption</code> slot</span></div>
        <div class="grid grid-cols-2 gap-3 px-4 pb-4">
            <x-ds::stat-tile label="Signups" value="1284" :delta="12">
                <x-slot:caption><x-ds::sparkline :values="[3, 5, 4, 8, 6, 9, 8, 12]" tone="success" width="lg" :showLast="true" label="Signups, last eight weeks" /></x-slot:caption>
            </x-ds::stat-tile>
            <x-ds::stat-tile label="Series" value="3">
                <x-slot:caption>
                    <span class="flex gap-2">
                        <x-ds::sparkline :values="[2, 4, 3, 5, 6]" series="1" width="sm" />
                        <x-ds::sparkline :values="[5, 3, 4, 2, 3]" series="2" width="sm" />
                        <x-ds::sparkline :values="[1, 2, 4, 3, 5]" series="3" width="sm" />
                    </span>
                </x-slot:caption>
            </x-ds::stat-tile>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Activity heatmap --}}
@php
    $heat = [];
    $heatDay = \Illuminate\Support\Carbon::parse('2025-11-17');
    for ($i = 0; $i < 112; $i++, $heatDay->addDay()) {
        $n = ($i * 37 + intdiv($i, 7) * 11) % 13;
        $c = $heatDay->isWeekend() ? ($n > 9 ? $n - 9 : 0) : ($n < 3 ? 0 : $n - 2);
        if ($c) $heat[$heatDay->format('Y-m-d')] = $c;
    }
@endphp
<section class="ds-spec" id="activity-heatmap">
    <header class="ds-spec-head">
        <h2>Activity heatmap</h2>
        <p>A count per day, shaded from one hue. A real table, week by week in reading order, turned by CSS; it scrolls inside itself and starts at the latest week. Every day says its count in words.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sixteen weeks <span>&middot; accent, five levels; series 3 with three; danger, weeks from Sunday</span></div>
        <div class="flex flex-wrap items-start gap-8 px-4 pb-4">
            <x-ds::activity-heatmap label="Contributions" to="2026-03-08" :weeks="16" :data="$heat" href="#activity-heatmap" />
            <x-ds::activity-heatmap label="Deploys" to="2026-03-08" :weeks="16" series="3" :levels="3" unit="deploy" :data="$heat" />
            <x-ds::activity-heatmap label="Incidents" to="2026-03-08" :weeks="16" tone="danger" :weekStartsOn="0" unit="incident" :data="$heat" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Bar chart --}}
@php
    $gMonths = [
        'Jan' => ['Revenue' => 12, 'Costs' => 8], 'Feb' => ['Revenue' => 18, 'Costs' => 10],
        'Mar' => ['Revenue' => 15, 'Costs' => 11], 'Apr' => ['Revenue' => 22, 'Costs' => 12],
        'May' => ['Revenue' => 26, 'Costs' => 14], 'Jun' => ['Revenue' => 24, 'Costs' => 15],
    ];
@endphp
<section class="ds-spec" id="bar-chart">
    <header class="ds-spec-head">
        <h2>Bar chart</h2>
        <p>Values across categories, grouped or stacked, vertical or horizontal. x in percent and y in px, so the bars stretch and the text never scales; labels thin by container query. A <code>role="img"</code> named from the data; with the script, one Tab stop, the arrows, a readout and legend toggles. Hover a bar, or Tab in.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Grouped and stacked <span>&middot; two series, a legend that toggles; values on the stack</span></div>
        <div class="grid gap-6 px-4 pb-4 md:grid-cols-2">
            <x-ds::bar-chart label="Revenue and costs" :data="$gMonths" :format="['prefix' => '$', 'suffix' => 'K']" />
            <x-ds::bar-chart label="Tickets" :data="['W1' => [5, 3], 'W2' => [7, 2], 'W3' => [4, 6], 'W4' => [8, 4]]" :series="['Open', 'Closed']" :stacked="true" :showValues="true" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Horizontal, and at 320px <span>&middot; long names truncate with a title; negatives hang from zero</span></div>
        <div class="flex flex-wrap items-start gap-6 px-4 pb-4">
            <div class="w-80"><x-ds::bar-chart label="Views by page" orientation="horizontal" height="sm" :showValues="true"
                :data="['Pricing' => 4210, 'Getting started with the API' => 3180, 'Changelog' => 1920, 'Billing and invoices' => 1340, 'Status' => 610]" /></div>
            <div class="w-80"><x-ds::bar-chart label="Revenue and costs, narrow" :data="$gMonths" height="sm" :showValues="true" /></div>
            <div class="w-80"><x-ds::bar-chart label="Net change" tone="accent" height="sm" :data="['Q1' => 4, 'Q2' => -3, 'Q3' => 6, 'Q4' => -1]" /></div>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Edges <span>&middot; one bar, all zero, empty</span></div>
        <div class="grid gap-6 px-4 pb-4 md:grid-cols-3">
            <x-ds::bar-chart label="One" height="sm" :data="['Only' => 4]" />
            <x-ds::bar-chart label="Zero" height="sm" :data="['a' => 0, 'b' => 0, 'c' => 0]" />
            <x-ds::bar-chart :data="[]" empty="No signups yet" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Line chart --}}
<section class="ds-spec" id="line-chart">
    <header class="ds-spec-head">
        <h2>Line chart</h2>
        <p>Values in order. The lines live in a nested, stretched plot with non-scaling strokes; points and text stay round and 12px. <code>smooth</code> is monotone, so it never invents a peak. Gaps are never bridged. The pointer reads the nearest point.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Two series, smooth <span>&middot; legend and end labels, as the series contract asks</span></div>
        <div class="px-4 pb-4">
            <x-ds::line-chart label="Visits, new and returning" curve="smooth" :series="['New', 'Returning']"
                :data="['1 Nov' => [320, 150], '2 Nov' => [410, 190], '3 Nov' => [380, 170], '4 Nov' => [520, 260], '5 Nov' => [610, 300], '6 Nov' => [480, 230], '7 Nov' => [450, 210], '8 Nov' => [700, 330], '9 Nov' => [660, 310], '10 Nov' => [720, 350], '11 Nov' => [690, 330], '12 Nov' => [810, 400]]" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Area, gaps, end labels only <span>&middot; at 320px</span></div>
        <div class="flex flex-wrap items-start gap-6 px-4 pb-4">
            <div class="w-80"><x-ds::line-chart label="Error rate" :area="true" tone="danger" height="sm" :points="true" :format="['suffix' => '%', 'decimals' => 1]"
                :data="['Mon' => 1.2, 'Tue' => 0.8, 'Wed' => null, 'Thu' => 2.4, 'Fri' => null, 'Sat' => 0.6, 'Sun' => 0.9]" /></div>
            <div class="w-80"><x-ds::line-chart label="Response time" legend="end" height="sm" :format="['suffix' => ' ms']"
                :data="['W1' => [210, 180, 260], 'W2' => [230, 170, 250], 'W3' => [220, 190, 300], 'W4' => [200, 175, 280]]" :series="['EU', 'US', 'APAC']" /></div>
            <div class="w-80"><x-ds::line-chart label="Eight series" height="sm" :interactive="false" :series="['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H']"
                :data="['1' => [1, 2, 3, 4, 5, 6, 7, 8], '2' => [2, 3, 4, 5, 6, 7, 8, 9], '3' => [3, 2, 5, 4, 7, 6, 9, 8]]" /></div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Donut chart --}}
<section class="ds-spec" id="donut-chart">
    <header class="ds-spec-head">
        <h2>Donut chart</h2>
        <p>Parts of one whole: arcs by dash on one circle, a pixel of surface between segments, the smallest folded into a neutral &ldquo;Other&rdquo;. Shares by largest remainder, so they add to 100. Zeros and negatives throw.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sizes, thicknesses, legends <span>&middot; right, bottom, none; a centre slot; one part</span></div>
        <div class="flex flex-wrap items-start gap-8 px-4 pb-4">
            <x-ds::donut-chart label="Traffic by source" :data="['Direct' => 1200, 'Search' => 800, 'Social' => 400, 'Email' => 250]" />
            <x-ds::donut-chart label="Seats" size="sm" thickness="lg" legend="bottom" :format="['suffix' => ' seats']" :data="['Free' => 70, 'Pro' => 25, 'Team' => 5]" />
            <x-ds::donut-chart label="Browsers" size="lg" thickness="sm" :maxSegments="4" :data="['Chrome' => 640, 'Safari' => 190, 'Firefox' => 60, 'Edge' => 50, 'Samsung' => 30, 'Opera' => 12]">
                <x-slot:centre><span class="text-title font-semibold text-fg">65%</span><span class="text-meta text-fg-muted">Chrome</span></x-slot:centre>
            </x-ds::donut-chart>
            <x-ds::donut-chart label="One" legend="none" size="sm" :data="['All' => 5]" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Split bar --}}
<section class="ds-spec" id="split-bar">
    <header class="ds-spec-head">
        <h2>Split bar</h2>
        <p>One 100% bar cut into parts: plain elements with flex-basis percentages, 2px of surface between segments, a minimum width so a sliver never vanishes, and rounding on the outer ends only. <code>total</code> leaves the rest as empty track. Inline names move under the bar, by container query, when their segment is too narrow for them.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Legends <span>&middot; below, inline with room left, none; sm, md, lg</span></div>
        <div class="flex flex-col gap-6 px-4 pb-4">
            <x-ds::split-bar label="Plan mix" size="sm" :data="['Free' => 744, 'Pro' => 360, 'Team' => 84, 'Enterprise' => 12]" :format="['suffix' => ' seats']" />
            <x-ds::split-bar label="Storage" legend="inline" :total="500" :format="['suffix' => ' GB']" :data="['Photos' => 150, 'Video' => 96, 'Documents' => 38, 'Mail' => 2]" />
            <x-ds::split-bar label="Tickets" legend="none" size="lg" showValues="value"
                :data="[['label' => 'Open', 'value' => 18], ['label' => 'Pending', 'value' => 7], ['label' => 'Solved', 'value' => 41]]" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">At 320px <span>&middot; inline names fall back to the line below; a zero is listed, not drawn</span></div>
        <div class="flex flex-wrap items-start gap-6 px-4 pb-4">
            <div class="w-80"><x-ds::split-bar label="Storage, narrow" legend="inline" :total="500" showValues="percent" :data="['Photos' => 150, 'Video' => 96, 'Documents' => 38, 'Mail' => 2]" /></div>
            <div class="w-80"><x-ds::split-bar label="Status" showValues="percent" :data="['Open' => 18, 'Blocked' => 0, 'Solved' => 41]" /></div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Waffle chart --}}
<section class="ds-spec" id="waffle-chart">
    <header class="ds-spec-head">
        <h2>Waffle chart</h2>
        <p>A grid where each cell is a share: 10 &times; 10 by default, so a cell is 1%. Cells by largest remainder, so they always total the grid; they fill in reading order, so a right-to-left page fills from the right. The grid is one <code>role="img"</code>, not a hundred announced cells.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Parts and one share <span>&middot; legend beside and below; square and circle; sm, md, lg</span></div>
        <div class="flex flex-wrap items-start gap-8 px-4 pb-4">
            <x-ds::waffle-chart label="Seats by plan" :data="['Free' => 620, 'Pro' => 290, 'Team' => 74, 'Enterprise' => 16]" />
            <x-ds::waffle-chart label="Survey answered" :data="37" tone="accent" size="sm" legend="below" />
            <x-ds::waffle-chart label="Of 200 invited" :total="200" :rows="5" :columns="20" shape="circle" size="sm" legend="below" :data="['Accepted' => 112, 'Declined' => 31]" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Right to left <span>&middot; <code>dir="rtl"</code> on a wrapper; the cells fill from the right</span></div>
        <div dir="rtl" class="px-4 pb-4">
            <x-ds::waffle-chart label="Share" :data="['A' => 23, 'B' => 41]" :total="100" size="sm" legend="none" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Activity rings --}}
<section class="ds-spec" id="activity-rings">
    <header class="ds-spec-head">
        <h2>Activity rings</h2>
        <p>Concentric goals, outermost first, at most four. Each ring is a round-capped dash on a faint track of its own colour, shortened by its caps so it ends exactly at its share. A ring past its goal is drawn full, and the real figure is written in the legend, readout and summary.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sizes and thicknesses <span>&middot; a centre slot; a goal passed; four rings narrowed to leave a hole</span></div>
        <div class="flex flex-wrap items-start gap-8 px-4 pb-4">
            <x-ds::activity-rings label="Today" :rings="[
                ['label' => 'Move', 'value' => 420, 'max' => 600, 'format' => ['suffix' => ' kcal']],
                ['label' => 'Exercise', 'value' => 25, 'max' => 30, 'format' => ['suffix' => ' min']],
                ['label' => 'Stand', 'value' => 14, 'max' => 12, 'format' => ['suffix' => ' h']],
            ]">
                <x-slot:centre><span class="text-title font-semibold text-fg">2/3</span></x-slot:centre>
            </x-ds::activity-rings>
            <x-ds::activity-rings label="Sprint" size="sm" thickness="sm" legend="below" :rings="['Done' => ['value' => 34, 'max' => 50], 'Reviewed' => ['value' => 21, 'max' => 50]]" />
            <x-ds::activity-rings label="Regions" size="lg" thickness="lg" legend="below" :rings="['North' => 82, 'South' => 64, 'East' => 97, 'West' => 0]" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Slope chart --}}
<section class="ds-spec" id="slope-chart">
    <header class="ds-spec-head">
        <h2>Slope chart</h2>
        <p>A handful of items at two points in time. Two axes, a line per item, labels on both sides nudged apart where they would collide, and the change written in words so up and down never rest on colour. Colour by series or by direction; <code>highlight</code> mutes the rest.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">By series <span>&middot; five items, labels nudged where Search and Direct end close</span></div>
        <div class="px-4 pb-4">
            <x-ds::slope-chart label="Conversion by channel" fromLabel="Q1" toLabel="Q2" :format="['suffix' => '%', 'decimals' => 1]" height="sm"
                :data="['Search' => [3.1, 4.2], 'Email' => [5.4, 5.1], 'Social' => [1.2, 2.6], 'Direct' => [4.0, 4.0], 'Referral' => [2.2, 1.6]]" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">By direction, highlighted <span>&middot; the rest muted; a long name cut with its title</span></div>
        <div class="px-4 pb-4">
            <x-ds::slope-chart label="Satisfaction by team" fromLabel="Before the redesign" toLabel="After" colourBy="direction" :highlight="['Billing', 'Onboarding']" height="sm"
                :data="['Support' => [72, 75], 'Billing' => [54, 71], 'Onboarding' => [68, 59], 'Reporting and analytics' => [61, 62], 'Integrations' => [80, 80], 'Mobile' => [66, 64]]" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Funnel chart --}}
<section class="ds-spec" id="funnel-chart">
    <header class="ds-spec-head">
        <h2>Funnel chart</h2>
        <p>Stages of a conversion, each a bar as wide as its share of the largest, centred, on one hue fading stage by stage. The drop from the stage before is written between stages; a value sits inside its bar while it fits and beside it once it does not, by container query. A stage larger than the one before is drawn as it is.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Bars, both rates <span>&middot; Activated is larger than Sign-ups, and says +13%</span></div>
        <div class="px-4 pb-4">
            <x-ds::funnel-chart label="Signups this month" showRate="both"
                :data="['Visits' => 12400, 'Sign-ups' => 3100, 'Activated' => 3500, 'Trial' => 1200, 'Paid' => 310]" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Funnel, across <span>&middot; trapezoids joining stage to stage, the share of the first under each name</span></div>
        <div class="px-4 pb-4">
            <x-ds::funnel-chart label="Checkout" orientation="horizontal" shape="funnel" showRate="both" height="sm"
                :data="['Cart' => 5200, 'Shipping' => 3900, 'Payment' => 2600, 'Done' => 2100]" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Radar chart --}}
<section class="ds-spec" id="radar-chart">
    <header class="ds-spec-head">
        <h2>Radar chart</h2>
        <p>A few items scored across three to eight axes. Each item a polygon with its own colour, line and point marker, so the four are told apart without colour; the scale numbered up the first axis only; axis names outside, anchored by angle. The values are a hidden table by default, because the shape is for the gist.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Four vendors <span>&middot; solid, dashed, dotted and dash-dot; circle, square, triangle, diamond</span></div>
        <div class="px-4 pb-4">
            <x-ds::radar-chart label="Vendor scores" :axes="['Price', 'Support', 'Features', 'Reliability', 'Ease of use', 'Integrations']"
                :data="['Acme' => [8, 6, 9, 7, 5, 8], 'Globex' => [5, 9, 6, 8, 8, 4], 'Initech' => [6, 5, 4, 9, 7, 6], 'Umbrella' => [9, 3, 7, 5, 6, 7]]" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">One item, circle grid, no fill <span>&middot; and a top per axis, where the rings are not numbered</span></div>
        <div class="flex flex-wrap gap-6 px-4 pb-4">
            <x-ds::radar-chart label="Skills" size="sm" shape="circle" :fill="false" :axes="['Design', 'Frontend', 'Backend', 'Ops', 'Writing']" :data="['Ada' => [90, 80, 60, 40, 85]]" />
            <x-ds::radar-chart label="Two plans" size="sm" legend="below" :max="[100, 5, 1000]" :axes="['Score', 'Rating', 'Monthly users']" :data="['Basic' => [80, 4, 600], 'Pro' => [60, 4.5, 900]]" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Treemap --}}
<section class="ds-spec" id="treemap">
    <header class="ds-spec-head">
        <h2>Treemap</h2>
        <p>The parts of a whole as rectangles, by the squarified layout, with one level of groups. 2px of surface between tiles; each label in the ink that reads on its fill, cut to its tile, and hidden under <code>minLabel</code> or while the box is too narrow, when the hidden list and the readout still carry it. A tile with an <code>href</code> is a link.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Groups, by series <span>&middot; a colour per team, the Office tile a link</span></div>
        <div class="px-4 pb-4">
            <x-ds::treemap label="Spend by team" :ratio="3" :format="['prefix' => '$', 'compact' => true]" :data="[
                ['label' => 'Engineering', 'children' => ['Salaries' => 420000, 'Cloud' => 120000, 'Tools' => 30000, 'Hardware' => 18000]],
                ['label' => 'Sales', 'children' => ['Salaries' => 210000, 'Travel' => 40000, 'Events' => 25000]],
                ['label' => 'Marketing', 'children' => ['Ads' => 90000, 'Content' => 30000, 'Swag' => 2000]],
                ['label' => 'Office', 'value' => 60000, 'href' => '#treemap'],
            ]" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">By value <span>&middot; one hue in four steps, percentages; Other too small to label</span></div>
        <div class="px-4 pb-4">
            <x-ds::treemap label="Storage" colourBy="value" height="sm" :ratio="4" showValues="percent" :format="['suffix' => ' GB']"
                :data="['Photos' => 150, 'Video' => 96, 'Backups' => 60, 'Documents' => 38, 'Music' => 30, 'Apps' => 22, 'Mail' => 12, 'Other' => 3]" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Timeline --}}
<section class="ds-spec" id="timeline">
    <header class="ds-spec-head">
        <h2>Timeline</h2>
        <p>Events in order on a rail. An ordered list; each item draws its own piece of the rail behind its marker, so it never runs past the last one and never breaks beside a long body. Groups put a sticky heading over a run. No JavaScript. Here on the sunken plate, so <code>--ds-timeline-bg</code> is set to it.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Markers and bodies <span>&middot; icon, avatar, dot; a long URL; actions; a link</span></div>
        <div class="max-w-xl px-4 pb-4">
            <x-ds::timeline label="Order 1042" class="[--ds-timeline-bg:var(--color-surface-sunken)]">
                <x-ds::timeline-item title="Shipped" time="2026-11-12T10:42:00Z" icon="truck" tone="success">Two parcels, tracked.</x-ds::timeline-item>
                <x-ds::timeline-item title="Payment failed" time="2026-11-10T09:31:00Z" icon="exclamation-triangle" tone="danger">
                    Declined. The customer was sent https://example.com/pay/a-very-long-link-with-no-spaces-in-it-at-all-1042
                    <x-slot:actions><x-ds::button size="sm" variant="secondary">Retry payment</x-ds::button></x-slot:actions>
                </x-ds::timeline-item>
                <x-ds::timeline-item title="Ada Lovelace added a note" avatar="Ada Lovelace" time="Yesterday" datetime="2026-11-11" href="#timeline">Gift wrap both items.</x-ds::timeline-item>
                <x-ds::timeline-item title="Order placed" time="2026-11-10" />
            </x-ds::timeline>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Dense, grouped, one item <span>&middot; scroll the box: the headings stick</span></div>
        <div class="flex flex-wrap items-start gap-8 px-4 pb-4">
            <div class="h-56 w-64 overflow-y-auto">
                <x-ds::timeline label="Deploys" :dense="true" class="[--ds-timeline-bg:var(--color-surface-sunken)]">
                    @foreach (['Today' => ['v2.4.1 live' => 'success', 'Build started' => 'accent'], 'Yesterday' => ['Rolled back' => 'warning', 'v2.4.0 live' => 'neutral', 'Build started' => 'accent'], '10 November' => ['v2.3.9 live' => 'success', 'Build started' => 'accent']] as $day => $entries)
                        <x-ds::timeline-group :label="$day">
                            @foreach ($entries as $title => $tone)
                                <x-ds::timeline-item :title="$title" :time="(10 + $loop->index).':0'.$loop->index" :tone="$tone" />
                            @endforeach
                        </x-ds::timeline-group>
                    @endforeach
                </x-ds::timeline>
            </div>
            <div class="w-64">
                <x-ds::timeline class="[--ds-timeline-bg:var(--color-surface-sunken)]"><x-ds::timeline-item title="Only one" time="2026-11-12" icon="sparkles" tone="accent" /></x-ds::timeline>
            </div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Agent activity (batch 23) --}}
<section class="ds-spec" id="reasoning">
    <header class="ds-spec-head">
        <h2>Reasoning</h2>
        <p>A "Thinking…" block above an answer that becomes "Thought for 12 seconds". A native details: open while running, closed once done. A capped body lays itself out from the bottom while running, so new text stays in view with no script. The state change is announced; the streamed text never is.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Running, done, done and open <span>&middot; the running body capped at three lines</span></div>
        <div class="flex max-w-xl flex-col gap-3 px-4 pb-4">
            <x-ds::reasoning status="running" :maxHeight="3">
                <p>The handbook gives 30 days from delivery, not from the order.</p>
                <p>The order was delivered on 6 November, so the window closes on 6 December.</p>
                <p>Checking whether the item was opened…</p>
            </x-ds::reasoning>
            <x-ds::reasoning :duration="12">Hidden until opened.</x-ds::reasoning>
            <x-ds::reasoning :duration="64" :open="true">Two policies apply, and the stricter one wins.</x-ds::reasoning>
        </div>
    </div>
</section>

<section class="ds-spec" id="agent-status">
    <header class="ds-spec-head">
        <h2>Agent status</h2>
        <p>What an agent is doing right now, as a pill, a row or inline. A polite, atomic status region: a new label is read once; the elapsed time sits outside it, hidden from assistive technology, so a re-render that only moves the clock says nothing.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Pill, row, inline <span>&middot; every status in the shared set</span></div>
        <div class="flex flex-col items-start gap-3 px-4 pb-4">
            <x-ds::agent-status label="Searching the workspace" detail="refund policy" :elapsed="14" :steps="[3, 7]" cancelHref="#agent-status" />
            <x-ds::agent-status status="waiting" variant="row" label="Waiting for your approval" detail="Send a refund confirmation" :elapsed="83" />
            <div class="flex flex-wrap gap-2">
                <x-ds::agent-status status="pending" label="Queued" />
                <x-ds::agent-status status="done" label="Answered" :elapsed="41" />
                <x-ds::agent-status status="failed" label="Could not reach the order system" />
                <x-ds::agent-status status="cancelled" label="Stopped" />
            </div>
            <p class="text-body text-fg">Inline: <x-ds::agent-status variant="inline" label="Drafting a reply" :elapsed="6" /></p>
        </div>
    </div>
</section>

<section class="ds-spec" id="tool-call">
    <header class="ds-spec-head">
        <h2>Tool call</h2>
        <p>One tool invocation: name, arguments, result. A native details card; arrays and JSON strings are drawn by the JSON viewer, text by the code block. A call waiting for approval is open, ringed, and holds the host's buttons. The group folds consecutive calls into "Used N tools".</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Done and open, running, failed, waiting, a group</div>
        <div class="flex max-w-xl flex-col gap-2 px-4 pb-4">
            <x-ds::tool-call name="search_docs" icon="magnifying-glass" summary="3 results" :duration="1.24" :open="true" :copy="false" :arguments="['query' => 'refund window']" result="Refunds: 30 days from delivery." />
            <x-ds::tool-call name="read_order" summary="Order 1042" status="running" />
            <x-ds::tool-call name="fetch_tracking" status="failed" :duration="30" :open="true" error="The carrier did not answer within 30 seconds." />
            <x-ds::tool-call name="send_email" status="waiting" summary="to maya@example.com" :copy="false" :arguments="['to' => 'maya@example.com']">
                <x-slot:actions>
                    <x-ds::button size="sm">Approve</x-ds::button>
                    <x-ds::button size="sm" variant="secondary">Deny</x-ds::button>
                </x-slot:actions>
            </x-ds::tool-call>
            <x-ds::tool-call-group :open="true">
                <x-ds::tool-call name="list_files" :duration="0.2" />
                <x-ds::tool-call name="read_file" result="Lines 1 to 500 of 12,000" :truncated="'#tool-call'" :copy="false" />
            </x-ds::tool-call-group>
        </div>
    </div>
</section>

<section class="ds-spec" id="agent-plan">
    <header class="ds-spec-head">
        <h2>Agent plan</h2>
        <p>The agent's plan as a live task list: an ordered list, each step's status in words, the running one <code>aria-current="step"</code>, one level of substeps, "2 of 5 done" and a bar. Collapsible, or compact: one line, the current step and the count. A mark that changes grows in from <code>@starting-style</code>, motion-safe.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Default, collapsible, compact</div>
        <div class="flex max-w-xl flex-col gap-3 px-4 pb-4">
            <x-ds::agent-plan title="Answer the refund question">
                <x-ds::agent-plan-step label="Read the refund policy" status="done" />
                <x-ds::agent-plan-step label="Check the delivery date" status="running" detail="Asking the carrier">
                    <x-ds::agent-plan-step label="Look up the tracking number" status="done" />
                    <x-ds::agent-plan-step label="Fetch the delivery event" status="running" />
                </x-ds::agent-plan-step>
                <x-ds::agent-plan-step label="Check whether the item was opened" status="failed" detail="No photo was attached." />
                <x-ds::agent-plan-step label="Ask a person" status="waiting" />
                <x-ds::agent-plan-step label="Draft the reply" />
                <x-ds::agent-plan-step label="Send it" status="cancelled" />
            </x-ds::agent-plan>
            <x-ds::agent-plan title="Tidy the inbox" :collapsible="true" :steps="[['label' => 'Archive newsletters', 'status' => 'done'], ['label' => 'Flag replies', 'status' => 'running']]" />
            <x-ds::agent-plan title="Answer the refund question" variant="compact" :steps="[['label' => 'Read the policy', 'status' => 'done'], ['label' => 'Check the delivery date', 'status' => 'running'], ['label' => 'Reply', 'status' => 'pending']]" />
        </div>
    </div>
</section>

<section class="ds-spec" id="agent-timeline">
    <header class="ds-spec-head">
        <h2>Agent timeline</h2>
        <p>A chronological trace of a run, built on the timeline. A finished row is marked by its kind; the rail is dashed toward what has not happened; the running node pulses. Earlier rows fold behind "Show N earlier steps" (still in the page); a collapsed row is a native details. New rows grow in from <code>@starting-style</code>. Here on the sunken plate, so <code>--ds-timeline-bg</code> is set to it.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Folded to the last four <span>&middot; actors, a collapsed row, a tool call, a failure, running, pending</span></div>
        <div class="max-w-xl px-4 pb-4">
            <x-ds::agent-timeline label="Refund question" :fold="4" class="[--ds-timeline-bg:var(--color-surface-sunken)]">
                <x-ds::agent-timeline-item type="note" title="Run started" time="10:00:02" />
                <x-ds::agent-timeline-item type="message" title="Asked about a refund" actor="Maya Patel" time="10:00:04">Can I still return the headphones?</x-ds::agent-timeline-item>
                <x-ds::agent-timeline-item type="reasoning" title="Thought for 12 seconds" :collapsed="true" time="10:00:16">The policy gives 30 days from delivery.</x-ds::agent-timeline-item>
                <x-ds::agent-timeline-item type="tool" title="search_docs" :duration="1.24" time="10:00:18"><x-ds::tool-call name="search_docs" summary="3 results" :duration="1.24" /></x-ds::agent-timeline-item>
                <x-ds::agent-timeline-item type="error" status="failed" title="fetch_tracking" :actor="['name' => 'Billing agent', 'square' => true]" time="10:00:52">The carrier did not answer.</x-ds::agent-timeline-item>
                <x-ds::agent-timeline-item type="tool" status="running" title="read_order" time="10:00:53" />
                <x-ds::agent-timeline-item type="message" status="pending" title="Reply to Maya" />
            </x-ds::agent-timeline>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Chat building blocks --}}
<section class="ds-spec" id="starter-prompts">
    <header class="ds-spec-head">
        <h2>Starter prompts</h2>
        <p>Suggestions on an empty chat. Links or submit buttons with no script; with it, <code>for</code> fills the message box and every press dispatches a cancelable <code>select</code>.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Chips <span>&middot; with icons, one a link</span></div>
        <div class="px-4 pb-4">
            <x-ds::starter-prompts :prompts="['Summarise this thread', ['label' => 'Draft a reply', 'icon' => 'pencil-square'], ['label' => 'What changed this week?', 'icon' => 'calendar'], ['label' => 'Open the guide', 'href' => '#starter-prompts', 'icon' => 'book-open']]" />
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Cards <span>&middot; two columns from the container's @sm</span></div>
        <div class="max-w-2xl px-4 pb-4">
            <x-ds::starter-prompts variant="cards" :hideLabel="true" :prompts="[['label' => 'Where is my order?', 'description' => 'Tracking for the most recent one', 'icon' => 'truck'], ['label' => 'Start a return', 'description' => 'For anything in the last 30 days', 'icon' => 'arrow-uturn-left'], ['label' => 'Change my address', 'description' => 'Before it ships', 'icon' => 'map-pin'], ['label' => 'Talk to a person', 'description' => 'Hands you to the team', 'icon' => 'user']]" />
        </div>
    </div>
</section>

<section class="ds-spec" id="sources">
    <header class="ds-spec-head">
        <h2>Sources and citations</h2>
        <p>Where an answer came from. A citation is a link to its card; with the script, resting on it shows the source in a hover card. Only http(s) becomes a link.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">An answer <span>&middot; citations, then a row that scrolls sideways</span></div>
        <div class="flex max-w-2xl flex-col gap-3 px-4 pb-4">
            <p class="text-body text-fg-body">Orders can be refunded for 30 days after delivery<x-ds::citation number="1" anchor="g-source" title="Refund policy" url="https://help.example.com/refunds" snippet="Items can be returned within 30 days of delivery." />, or 14 for opened electronics<x-ds::citation number="2" anchor="g-source" title="Opened electronics" url="https://help.example.com/electronics" />.</p>
            <x-ds::sources anchor="g-source" :sources="[['title' => 'Refund policy', 'url' => 'https://help.example.com/refunds', 'snippet' => 'Items can be returned within 30 days of delivery.'], ['title' => 'Opened electronics', 'url' => 'https://help.example.com/electronics'], ['title' => 'Shipping times', 'url' => 'https://www.example.org/shipping'], ['title' => 'Contact us', 'url' => 'https://example.net/contact']]" />
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Collapsed, a grid with +N more, a list</div>
        <div class="flex max-w-2xl flex-col gap-4 px-4 pb-4">
            <x-ds::sources :collapsed="true" anchor="g2-source" :sources="[['title' => 'Refund policy', 'url' => 'https://help.example.com/refunds'], ['title' => 'Shipping times', 'url' => 'https://www.example.org/shipping'], ['title' => 'Contact us', 'url' => 'https://example.net/contact']]" />
            <x-ds::sources layout="grid" :max="2" anchor="g3-source" :sources="[['title' => 'Refund policy', 'url' => 'https://help.example.com/refunds'], ['title' => 'Shipping times', 'url' => 'https://www.example.org/shipping'], ['title' => 'Contact us', 'url' => 'https://example.net/contact']]" />
            <div class="flex flex-wrap gap-2"><x-ds::source-card number="5" anchor="g5-source" title="A card on its own" url="https://example.com/standalone" /><x-ds::source-card number="6" anchor="g5-source" variant="detailed" title="Detailed" url="https://example.com/detailed" snippet="Shows the quote under the title." /></div>
            <x-ds::sources layout="list" anchor="g4-source" :sources="[['title' => 'Refund policy', 'url' => 'https://help.example.com/refunds', 'snippet' => 'Items can be returned within 30 days of delivery, in their original packaging.'], ['title' => 'Not a web link', 'url' => 'file:///etc/passwd']]" />
        </div>
    </div>
</section>

<section class="ds-spec" id="response-feedback">
    <header class="ds-spec-head">
        <h2>Response feedback</h2>
        <p>Toggle thumbs that clear on a second press, copy, and the host's own buttons. A thumbs down opens reasons and a comment in the page; with an <code>action</code> it is an ordinary form.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Ghost, nothing pressed <span>&middot; with a regenerate button in the slot</span></div>
        <div class="px-4 pb-4">
            <p id="g-answer" class="text-body text-fg-body">Yes, order 1042 can still be returned until 6 December.</p>
            <x-ds::response-feedback copy="g-answer"><x-ds::toolbar-button label="Regenerate" icon="arrow-path" :iconOnly="true" :tooltip="true" /></x-ds::response-feedback>
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">A thumbs down, asking <span>&middot; then a thumbs up, thanked</span></div>
        <div class="flex max-w-md flex-col gap-4 px-4 pb-4">
            <x-ds::response-feedback value="down" :reasons="['wrong' => 'Not correct', 'unhelpful' => 'Not helpful', 'Too long']" />
            <x-ds::response-feedback value="up" :submitted="true" variant="muted" />
        </div>
    </div>
</section>

<section class="ds-spec" id="agent-handoff">
    <header class="ds-spec-head">
        <h2>Agent handoff</h2>
        <p>Work passing from one agent, or person, to another. The sentence carries it; agents are square, people round.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">A row <span>&middot; to a person, waiting, with an action</span></div>
        <div class="max-w-xl px-4 pb-4">
            <x-ds::agent-handoff :from="['name' => 'Billing agent']" :to="['name' => 'Maya Patel', 'kind' => 'human']" reason="A refund over £500 needs a person" summary="Order 1042, delivered 6 November. The customer asked for a full refund." time="10:02" datetime="2026-12-01T10:02:00Z" status="waiting">
                <x-slot:actions><x-ds::button size="sm">Take over</x-ds::button></x-slot:actions>
            </x-ds::agent-handoff>
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">A divider</div>
        <div class="max-w-xl px-4 pb-4">
            <x-ds::agent-handoff variant="divider" from="Support agent" to="Billing agent" time="10:01" datetime="2026-12-01T10:01:00Z" status="done" />
        </div>
    </div>
</section>

<section class="ds-spec" id="generation-stats">
    <header class="ds-spec-head">
        <h2>Generation stats</h2>
        <p>The small print under an answer, formatted in PHP. An unusual stop is a warning badge; the popover is a native details.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Inline, a popover, a table</div>
        <div class="flex max-w-xl flex-col gap-4 px-4 pb-4">
            <x-ds::generation-stats model="claude-sonnet" :inputTokens="1234" :outputTokens="356" :duration="2400" cost="0.0042" />
            <div class="flex items-center gap-2 text-meta text-fg-muted">Stopped early <x-ds::generation-stats variant="popover" placement="bottom-start" model="claude-sonnet" :inputTokens="123456" :outputTokens="4096" :cachedTokens="100000" :duration="31000" cost="0.41" finishReason="max_tokens" /></div>
            <x-ds::generation-stats variant="table" :compact="true" model="claude-haiku" :inputTokens="1234" :outputTokens="356" :duration="850" cost="0.0009" finishReason="end_turn" :items="['Region' => 'eu-west']" />
        </div>
    </div>
</section>

<section class="ds-spec" id="api-key-field">
    <header class="ds-spec-head">
        <h2>API key field</h2>
        <p>The page never holds a key: a <code>value</code> is refused, a saved key shows as the server's masked hint, and Enter in the field saves rather than pressing Remove.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Empty, and rejected</div>
        <div class="flex max-w-md flex-col gap-5 px-4 pb-4">
            <x-ds::api-key-field provider="OpenAI" prefix="sk-" help="Create one under API keys in your dashboard." :test="true" />
            <x-ds::api-key-field provider="Mistral" status="invalid" message="Rejected: the key was revoked" :test="true" />
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Provider keys <span>&middot; saved and working, saved, none</span></div>
        <div class="max-w-xl px-4 pb-4">
            <x-ds::provider-keys action="#api-key-field" description="Stored encrypted. Only the last four characters are ever shown." :providers="[['id' => 'openai', 'provider' => 'OpenAI', 'hint' => 'sk-…a1b2', 'status' => 'valid', 'test' => true], ['id' => 'anthropic', 'provider' => 'Anthropic', 'hint' => 'sk-ant-…9f3c'], ['id' => 'mistral', 'provider' => 'Mistral']]" />
        </div>
    </div>
</section>

<section class="ds-spec" id="provider-status">
    <header class="ds-spec-head">
        <h2>Provider status</h2>
        <p>Whether each provider is up: a word beside every mark, recent checks as blocks named by their tally, and a pill whose live region speaks only when the overall state changes.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Pills</div>
        <div class="flex flex-wrap gap-3 px-4 pb-4">
            <x-ds::provider-status variant="inline" :providers="[['name' => 'A', 'status' => 'operational']]" />
            <x-ds::provider-status variant="inline" href="#provider-status" :providers="[['name' => 'A', 'status' => 'degraded'], ['name' => 'B', 'status' => 'down'], ['name' => 'C', 'status' => 'operational']]" />
            <x-ds::provider-status variant="inline" :providers="[['name' => 'A', 'status' => 'maintenance']]" />
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">A list, and a grid</div>
        <div class="flex flex-col gap-4 px-4 pb-4">
            <x-ds::provider-status class="max-w-xl" :providers="[['name' => 'OpenAI', 'status' => 'operational', 'latency' => 412, 'uptime' => ['up', 'up', 'up', 'up', 'degraded', 'up', 'up', 'up']], ['name' => 'Anthropic', 'status' => 'degraded', 'message' => 'Elevated errors on long requests', 'latency' => 1830, 'uptime' => ['up', 'up', 'up', 'degraded', 'degraded', 'down', 'degraded', 'degraded']], ['name' => 'Local model', 'status' => 'unknown']]" />
            <x-ds::provider-status variant="grid" :providers="[['name' => 'OpenAI', 'status' => 'operational', 'latency' => 412], ['name' => 'Anthropic', 'status' => 'down', 'message' => 'Not answering']]">
                <x-ds::provider-status-item name="Mistral" status="maintenance" message="Until 14:00 UTC" />
            </x-ds::provider-status>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Batch 25: the app shell --}}
<section class="ds-spec" id="top-nav">
    <header class="ds-spec-head">
        <h2>Top nav</h2>
        <p>A header and a named nav: brand, links, a group that opens as a disclosure (not a menu), actions. Below its own <code>collapseAt</code> width the links go into a drawer behind a menu button.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Wide, and the same bar in a narrow column</div>
        <div class="flex flex-col gap-4 px-4 pb-4">
            @foreach (['overflow-hidden rounded-panel border border-border', 'w-80 overflow-hidden rounded-panel border border-border'] as $frame)
                <div class="{{ $frame }}">
                    <x-ds::top-nav :bordered="false">
                        <x-slot:brand><span class="font-semibold text-fg">Acme</span></x-slot:brand>
                        <x-ds::top-nav-item href="#top-nav" label="Dashboard" :active="true" />
                        <x-ds::top-nav-item href="#top-nav" label="Inbox" badge="3" />
                        <x-ds::top-nav-item label="Reports">
                            <x-ds::top-nav-item href="#top-nav" label="Sales" />
                            <x-ds::top-nav-item href="#top-nav" label="Costs" />
                        </x-ds::top-nav-item>
                        <x-slot:actions>
                            <x-ds::button variant="ghost" icon="bell" :iconOnly="true" badge="3" aria-label="Notifications, 3 unread" />
                        </x-slot:actions>
                    </x-ds::top-nav>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="ds-spec" id="page-header">
    <header class="ds-spec-head">
        <h2>Page header</h2>
        <p>The page's <code>h1</code>, with breadcrumb, status, a description, actions and tabs. Lays out by its own width; <code>secondary</code> actions fold into More when narrow.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Full</div>
        <div class="px-4 pb-4">
            <x-ds::page-header title="Q3 revenue report" description="Every invoice paid between July and September." :collapseActions="true" :secondary="[['label' => 'Export', 'href' => '#page-header', 'icon' => 'arrow-down-tray'], ['label' => 'Share', 'href' => '#page-header']]">
                <x-slot:breadcrumb>
                    <x-ds::breadcrumb>
                        <x-ds::breadcrumb-item href="#page-header">Reports</x-ds::breadcrumb-item>
                        <x-ds::breadcrumb-item>Q3 revenue</x-ds::breadcrumb-item>
                    </x-ds::breadcrumb>
                </x-slot:breadcrumb>
                <x-slot:meta><x-ds::badge tone="success" :dot="true">Published</x-ds::badge></x-slot:meta>
                <x-slot:actions><x-ds::button href="#page-header">Edit</x-ds::button></x-slot:actions>
                <x-slot:tabs>
                    <x-ds::tabs label="Report" :navigation="true">
                        <x-ds::tab href="#page-header" :active="true">Overview</x-ds::tab>
                        <x-ds::tab href="#page-header" :count="42">Invoices</x-ds::tab>
                    </x-ds::tabs>
                </x-slot:tabs>
            </x-ds::page-header>
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Narrow <span>&middot; a back link, the secondary actions in More</span></div>
        <div class="max-w-sm px-4 pb-4">
            <x-ds::page-header title="Invoice INV-1042" backHref="#page-header" backLabel="Invoices" :truncate="true" :collapseActions="true" :secondary="[['label' => 'Download PDF', 'href' => '#page-header'], ['label' => 'Void', 'tone' => 'danger', 'href' => '#page-header']]">
                <x-slot:actions><x-ds::button size="sm">Send</x-ds::button></x-slot:actions>
            </x-ds::page-header>
        </div>
    </div>
</section>

<section class="ds-spec" id="save-bar">
    <header class="ds-spec-head">
        <h2>Save bar</h2>
        <p>Shown while the form differs from what it loaded with. Sticky in the form's column, the form's own reset and submit, said once when it appears.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Change the name to see it <span>&middot; then Discard</span></div>
        <div class="px-4 pb-4">
            <form id="g-save" class="flex max-w-xl flex-col gap-4" onsubmit="return false">
                <x-ds::input name="name" label="Workspace name" value="Acme Ltd" />
                <x-ds::save-bar form="g-save" />
            </form>
        </div>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Saving, and a failed save</div>
        <div class="flex max-w-xl flex-col gap-4 px-4 pb-4">
            <form id="g-save2" onsubmit="return false"><x-ds::save-bar form="g-save2" :dirty="true" :saving="true" /></form>
            <form id="g-save3" onsubmit="return false"><x-ds::save-bar form="g-save3" error="The name is already taken." /></form>
        </div>
    </div>
</section>

<section class="ds-spec" id="selection-bar">
    <header class="ds-spec-head">
        <h2>Selection bar</h2>
        <p>A selectable table and its bulk actions: a mixed header box, Shift ranges, the count said after a pause, and Select all across pages.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Check the whole page to be offered all 240</div>
        <form class="flex flex-col gap-3 px-4 pb-4" onsubmit="return false">
            <x-ds::selection-bar for="g-sel" :count="1" :total="240">
                <x-ds::button size="sm" variant="secondary" icon="archive-box">Archive</x-ds::button>
            </x-ds::selection-bar>
            <x-ds::table id="g-sel" selectable :columns="['Invoice', 'Customer']">
                @foreach ([['1041', 'Northwind', true], ['1042', 'Globex', false], ['1043', 'Initech', false]] as [$n, $c, $on])
                    <x-ds::table-row :value="$n" :selected="$on" :selectLabel="'Select invoice '.$n">
                        <x-ds::table-cell>INV-{{ $n }}</x-ds::table-cell>
                        <x-ds::table-cell>{{ $c }}</x-ds::table-cell>
                    </x-ds::table-row>
                @endforeach
            </x-ds::table>
        </form>
    </div>
</section>

<section class="ds-spec" id="notification-list">
    <header class="ds-spec-head">
        <h2>Notification list</h2>
        <p>Grouped rows, each one stretched link with its actions beside it; unread is a dot and words.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Grouped, and empty</div>
        <div class="grid gap-4 px-4 pb-4 md:grid-cols-2">
            <x-ds::notification-list :unread="1" footerHref="#notification-list" class="rounded-panel border border-border bg-surface">
                <x-ds::notification-group label="Today">
                    <x-ds::notification-item id="g1" title="Maya Chen invited you to Design" href="#notification-list" :time="now()->subMinutes(5)" :unread="true">
                        <x-slot:avatar><x-ds::avatar name="Maya Chen" size="sm" /></x-slot:avatar>
                        <x-slot:actions><x-ds::button size="sm">Accept</x-ds::button></x-slot:actions>
                    </x-ds::notification-item>
                </x-ds::notification-group>
                <x-ds::notification-group label="Earlier">
                    <x-ds::notification-item id="g2" title="Card payment failed" href="#notification-list" :time="now()->subDays(3)" icon="exclamation-triangle" tone="danger" :dismissible="true">Update the card on file.</x-ds::notification-item>
                </x-ds::notification-group>
            </x-ds::notification-list>
            <x-ds::notification-list title="Mentions" class="rounded-panel border border-border bg-surface" />
        </div>
    </div>
</section>

<section class="ds-spec" id="file-upload-rows">
    <header class="ds-spec-head">
        <h2>File upload, with progress rows</h2>
        <p>The host's uploader reports; the rows draw it. A bar named by the file, the outcome said once, Cancel, Retry and Remove as events.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Uploading, failed, done</div>
        <div class="max-w-xl px-4 pb-4">
            <x-ds::file-upload name="g-rows[]" label="Documents" :multiple="true" :files="[
                ['id' => 1, 'name' => 'report.pdf', 'size' => 482000, 'status' => 'uploading', 'progress' => 40],
                ['id' => 2, 'name' => 'q3.csv', 'status' => 'failed', 'error' => 'Over 10 MB.'],
            ]">
                <x-ds::file-upload-item id="3" name="contract.pdf" :size="96000" status="done" href="#file-upload-rows" />
            </x-ds::file-upload>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Stepper --}}
<section class="ds-spec" id="stepper">
    <header class="ds-spec-head">
        <h2>Stepper</h2>
        <p>Where someone is in a flow. An ordered list; the current step is <code>aria-current="step"</code> and every status is spoken, not only coloured. The host says which step is current.</p>
    </header>

    <div class="ds-note">Below 40rem of <em>its own</em> width a horizontal stepper keeps the markers and prints &ldquo;Step 2 of 4&rdquo; and the current title underneath. Resize the window to watch the top one go.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Horizontal <span>&middot; a completed step links back</span></div>
        <div class="px-4 pb-4">
            <x-ds::stepper label="Checkout progress">
                <x-ds::step status="complete" title="Account" description="ada@example.com" href="#stepper" />
                <x-ds::step status="current" title="Plan" description="Pick what you need" />
                <x-ds::step status="upcoming" title="Billing" />
                <x-ds::step status="upcoming" title="Review" />
            </x-ds::stepper>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Vertical, and collapsed <span>&middot; the right one is horizontal in 20rem</span></div>
        <div class="grid gap-6 px-4 pb-4 sm:grid-cols-2">
            <x-ds::stepper orientation="vertical" label="Setup">
                <x-ds::step status="complete" title="Connect the repository" description="github.com/acme/api" />
                <x-ds::step status="error" title="Install the app" description="Permission was refused" />
                <x-ds::step status="current" title="Configure" />
                <x-ds::step status="upcoming" title="Deploy" />
            </x-ds::stepper>
            <div class="max-w-80">
                <x-ds::stepper label="Checkout progress">
                    <x-ds::step status="complete" title="Account" />
                    <x-ds::step status="current" title="Plan" />
                    <x-ds::step status="upcoming" title="Billing" />
                    <x-ds::step status="upcoming" title="Review" />
                </x-ds::stepper>
            </div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Breadcrumb --}}
<section class="ds-spec" id="breadcrumb">
    <header class="ds-spec-head">
        <h2>Breadcrumb</h2>
        <p>An ordered list, because the order is the meaning. The current page is text, not a link &mdash; a link to where you already are goes nowhere and costs a tab stop.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">A path <span>&middot; every item draws a leading chevron; the parent hides the first</span></div>
        <div class="px-4">
            <x-ds::breadcrumb>
                <x-ds::breadcrumb-item href="#breadcrumb">Home</x-ds::breadcrumb-item>
                <x-ds::breadcrumb-item href="#breadcrumb">Reports</x-ds::breadcrumb-item>
                <x-ds::breadcrumb-item href="#breadcrumb">2026</x-ds::breadcrumb-item>
                <x-ds::breadcrumb-item :current="true">Q3 revenue</x-ds::breadcrumb-item>
            </x-ds::breadcrumb>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Empty state --}}
<section class="ds-spec" id="empty-state">
    <header class="ds-spec-head">
        <h2>Empty state</h2>
        <p>Most emptiness is the beginning, not a failure. The dashed edge says something belongs here and does not exist yet.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Nothing yet <span>&middot; neutral &mdash; nothing has gone wrong</span></div>
        <div class="px-4">
            <x-ds::empty-state title="No reports yet" description="Reports appear here once a project has run for a full day." icon="document-text">
                <x-slot:action><x-ds::button size="sm">New report</x-ds::button></x-slot:action>
            </x-ds::empty-state>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">With a cause <span>&middot; spend a tone only when the emptiness HAS one</span></div>
        <div class="grid gap-4 px-4 sm:grid-cols-2">
            <x-ds::empty-state title="Nothing matched" description="Try a broader date range." icon="magnifying-glass" tone="accent" />
            <x-ds::empty-state title="Import failed" description="The file could not be read." icon="exclamation-circle" tone="danger" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Skeleton --}}
<section class="ds-spec" id="skeleton">
    <header class="ds-spec-head">
        <h2>Skeleton</h2>
        <p>A picture of content that does not exist yet. The fill is <code>fg/10</code> so one value works on the card, on the ground behind it, and in dark.</p>
    </header>

    <div class="ds-note">The last bar is <em>short</em>. A stack of equal bars reads as a table; a paragraph ends mid-line, and that detail is most of what makes this look like text.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Text, block and circle</div>
        <div class="flex flex-col gap-6 px-4">
            <x-ds::skeleton :lines="3" />
            <div class="flex items-center gap-3">
                <x-ds::skeleton variant="circle" size="md" class="w-auto" />
                <x-ds::skeleton :lines="2" />
            </div>
            <x-ds::skeleton variant="block" size="sm" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Skeleton swap --}}
<section class="ds-spec" id="skeleton-swap">
    <header class="ds-spec-head">
        <h2>Skeleton swap</h2>
        <p>Skeletons and the content they stand for in one grid cell, so the box is the size of the larger from the first paint. Which shows is read from <code>aria-busy</code> on the root, the attribute assistive technology needs anyway.</p>
    </header>

    <div class="ds-note">The placeholder below uses <code>shimmer</code> on <code>ds::skeleton</code>: a light band in place of the pulse, motion-safe like it.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Loading and loaded <span>&middot; aria-busy, then not</span></div>
        <div class="grid grid-cols-2 gap-4 px-4 pb-4">
            @foreach ([false, true] as $loaded)
                <div class="rounded-control border border-border bg-surface p-4">
                    <x-ds::skeleton-swap :loaded="$loaded">
                        <x-slot:placeholder>
                            <div class="flex items-center gap-3">
                                <div class="shrink-0"><x-ds::skeleton variant="circle" size="sm" :shimmer="true" /></div>
                                <x-ds::skeleton :lines="2" :shimmer="true" />
                            </div>
                        </x-slot:placeholder>
                        <div class="flex items-center gap-3">
                            <x-ds::avatar name="Mara Quist" size="sm" />
                            <div>
                                <p class="text-body font-medium text-fg">Mara Quist</p>
                                <p class="text-meta text-fg-muted">Joined in March</p>
                            </div>
                        </div>
                    </x-ds::skeleton-swap>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Loader --}}
<section class="ds-spec" id="loader">
    <header class="ds-spec-head">
        <h2>Loader</h2>
        <p>Five indicators drawn in CSS: the button&rsquo;s spinner, dots, bars, a pulse and a morphing shape. A status with its words for screen readers; with reduced motion each is a still picture that still reads as busy.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Variants <span>&middot; at lg, accent</span></div>
        <div class="{{ $row }}">
            @foreach (['spinner', 'dots', 'bars', 'pulse', 'morph'] as $v)
                <x-ds::loader :variant="$v" size="lg" tone="accent" :label="ucfirst($v)" />
            @endforeach
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Sizes and tones <span>&middot; sm, md, lg; neutral, success, warning, danger</span></div>
        <div class="{{ $row }}">
            <x-ds::loader size="sm" />
            <x-ds::loader variant="dots" tone="success" />
            <x-ds::loader variant="bars" size="sm" tone="warning" />
            <x-ds::loader variant="pulse" size="lg" tone="danger" />
            <x-ds::loader variant="morph" size="sm" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Shimmer --}}
<section class="ds-spec" id="shimmer">
    <header class="ds-spec-head">
        <h2>Shimmer</h2>
        <p>A light band sweeping across muted text, for &ldquo;Thinking&hellip;&rdquo;. The text paints its own background, clipped to the glyphs. With reduced motion it is the muted text, still.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">On its own and with a loader</div>
        <div class="flex flex-col gap-3 px-4 pb-4">
            <div class="flex items-center gap-2">
                <x-ds::loader variant="dots" size="sm" />
                <x-ds::shimmer class="text-body font-medium">Thinking…</x-ds::shimmer>
            </div>
            <x-ds::shimmer as="p" class="text-section font-semibold">Generating a summary</x-ds::shimmer>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Checkbox and radio --}}
<section class="ds-spec" id="choice">
    <header class="ds-spec-head">
        <h2>Checkbox &amp; radio</h2>
        <p>The native input, styled with <code>appearance-none</code> &mdash; not a hidden input beside a decorated span. The trick loses high-contrast rendering and forced-colors support, and every one of those failures is invisible in a normal browser.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Checkbox <span>&middot; the label is a real &lt;label for&gt;, so its whole width is the touch target</span></div>
        <div class="flex flex-col gap-3 px-4">
            <x-ds::checkbox name="g1" label="I agree to the terms" />
            <x-ds::checkbox name="g2" label="Email me updates" help="At most one a month." :checked="true" />
            <x-ds::checkbox name="g3" label="Required" error="You must agree to continue." />
            <x-ds::checkbox name="g4" label="Not available on this plan" :disabled="true" />
            <x-ds::checkbox name="g5" label="Locked on" :disabled="true" :checked="true" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Checkbox group <span>&middot; a fieldset with a legend; <code>all</code> draws a box that sets the others and shows mixed</span></div>
        <div class="px-4">
            <x-ds::checkbox-group label="It can" help="Give it only what the script needs." all="Everything">
                <x-ds::checkbox name="g-cg[]" value="read" label="Read projects" :checked="true" />
                <x-ds::checkbox name="g-cg[]" value="write" label="Change projects" help="Includes archiving." />
                <x-ds::checkbox name="g-cg[]" value="delete" label="Delete projects" />
            </x-ds::checkbox-group>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Checkbox, <code>hideLabel</code> <span>&middot; a select column: the row names the thing, the label stays the accessible name, and a 44px square around the box takes the press</span></div>
        <div class="px-4">
            <x-ds::table>
                <thead class="bg-surface-subtle">
                    <tr>
                        <th scope="col" class="w-12 px-4 py-3"><x-ds::checkbox name="gs" label="Select all" :hideLabel="true" :indeterminate="true" /></th>
                        <th scope="col" class="px-4 py-3 text-left text-overline uppercase text-fg-muted">Report</th>
                    </tr>
                </thead>
                <x-ds::table-row>
                    <x-ds::table-cell><x-ds::checkbox name="gs1" label="Select Q3 revenue" :hideLabel="true" :checked="true" /></x-ds::table-cell>
                    <x-ds::table-cell>Q3 revenue</x-ds::table-cell>
                </x-ds::table-row>
                <x-ds::table-row>
                    <x-ds::table-cell><x-ds::checkbox name="gs2" label="Select Churn by cohort" :hideLabel="true" /></x-ds::table-cell>
                    <x-ds::table-cell>Churn by cohort</x-ds::table-cell>
                </x-ds::table-row>
            </x-ds::table>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Radio <span>&middot; a dot, not a tick &mdash; the shape is the difference between &ldquo;one of these&rdquo; and &ldquo;any of these&rdquo;</span></div>
        <div class="px-4">
            <x-ds::radio-group label="Billing period" help="You can change this later.">
                <x-ds::radio name="period" value="m" label="Monthly" :checked="true" />
                <x-ds::radio name="period" value="y" label="Yearly" help="Two months free." />
                <x-ds::radio name="period" value="n" label="Not now" :disabled="true" />
            </x-ds::radio-group>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Tabs --}}
<section class="ds-spec" id="tabs">
    <header class="ds-spec-head">
        <h2>Tabs</h2>
        <p>The active underline is <code>fg</code>, not <code>accent</code>. A tab row is structure, not a link &mdash; colouring the active one accent makes the inactive tabs look like the links.</p>
    </header>

    <div class="ds-note"><em>navigation</em> is not a styling flag, it is the accessibility contract. <code>role=&quot;tablist&quot;</code> promises arrow keys and in-place content; put it on page links and both halves are false.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Panels <span>&middot; role=tablist &mdash; buttons that swap content on this page</span></div>
        <div class="px-4">
            <x-ds::tabs label="Report sections">
                <x-ds::tab controls="g-p1" :active="true">Overview</x-ds::tab>
                <x-ds::tab controls="g-p2" count="12">Open</x-ds::tab>
                <x-ds::tab controls="g-p3" count="4">Flagged</x-ds::tab>
                <x-ds::tab controls="g-p4" :disabled="true">Archived</x-ds::tab>
            </x-ds::tabs>
            <x-ds::tab-panel id="g-p1" :active="true" class="text-body text-fg-body">
                Panels are hidden with the <code>hidden</code> ATTRIBUTE, so an inactive one leaves the tab order for free.
            </x-ds::tab-panel>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Navigation <span>&middot; &lt;nav&gt; and aria-current &mdash; these are links to other pages</span></div>
        <div class="px-4">
            <x-ds::tabs label="Account" :navigation="true">
                <x-ds::tab href="#tabs" :active="true">Profile</x-ds::tab>
                <x-ds::tab href="#tabs">Billing</x-ds::tab>
                <x-ds::tab href="#tabs" count="3">Team</x-ds::tab>
            </x-ds::tabs>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Select --}}
<section class="ds-spec" id="select">
    <header class="ds-spec-head">
        <h2>Select</h2>
        <p>A listbox, for where the native popup&rsquo;s unstyleable chrome is the problem. The native one is still right on anything phone-first &mdash; it gets typeahead and the platform&rsquo;s own scrolling for free.</p>
    </header>

    <div class="ds-note">Press a trigger to open its list. The ticks and the trigger label are right before Alpine starts, because the component renders its selected state in PHP rather than waiting for Alpine.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Open <span>&middot; the selected option carries a tick AND the weight change &mdash; weight alone is not reliable when comparing two rows</span></div>
        {{-- The room for the open list comes from a spacer with a HEIGHT, not
             from padding: the gallery chrome sets `padding` on a plate's child
             with a more specific selector than any `pb-*` utility, so the
             utility is silently overridden. --}}
        <div class="mx-auto max-w-xs">
            <x-ds::select
                name="g-plan"
                label="Plan"
                :options="['free' => 'Free', 'pro' => 'Pro', 'team' => 'Team', 'enterprise' => 'Enterprise']"
                value="pro"
                help="You can change this later."
            />
            <div class="h-56" aria-hidden="true"></div>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">States <span>&middot; the trigger shares the input&rsquo;s geometry exactly, so the two line up on one row</span></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-ds::select name="g-r" label="Region" :options="['eu' => 'Europe']" placeholder="Choose a region…" />
            <x-ds::select name="g-c" label="Currency" :options="['gbp' => 'GBP']" error="Pick a currency." />
            <div class="h-24 sm:col-span-2" aria-hidden="true"></div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Tooltip --}}
<section class="ds-spec" id="tooltip">
    <header class="ds-spec-head">
        <h2>Tooltip</h2>
        <p>Supplementary, never the only copy. It does not exist on a touch screen, in a printout, or once the pointer moves &mdash; so the button keeps its own accessible name and the tip only describes it.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Placements <span>&middot; shown open; in the app they appear on hover AND on focus</span></div>
        <div class="{{ $row }} justify-center gap-10 py-10">
            <x-ds::tooltip text="Above" placement="top"><x-ds::button variant="secondary" size="sm">Top</x-ds::button></x-ds::tooltip>
            <x-ds::tooltip text="Below" placement="bottom"><x-ds::button variant="secondary" size="sm">Bottom</x-ds::button></x-ds::tooltip>
            <x-ds::tooltip text="Delete this report permanently" placement="right">
                <x-ds::button variant="secondary" size="sm" iconOnly aria-label="Delete">
                    <x-ds::icon name="trash" size="4" />
                </x-ds::button>
            </x-ds::tooltip>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Toast --}}
<section class="ds-spec" id="toast">
    <header class="ds-spec-head">
        <h2>Toast</h2>
        <p>Surface with a border, not the alert&rsquo;s tinted wash: it floats over unknown content and has to paint an opaque ground. The tone lives in the icon alone, so four stacked toasts do not become a colour chart.</p>
    </header>

    <div class="ds-note">The region is rendered <em>always</em>, and empty most of the time. A live region only announces content that arrives after it is in the document &mdash; render it with the first toast and the first toast is silent.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Stacked <span>&middot; bottom-right</span></div>
        <div class="relative h-96 [transform:translateZ(0)]">
            <x-ds::toast-region position="bottom-right">
                <x-ds::toast tone="success" title="Report exported" dismiss="0">The CSV is in your downloads.</x-ds::toast>
                <x-ds::toast tone="danger" title="Export failed">Try a smaller date range.</x-ds::toast>
                <x-ds::toast tone="success" title="Report archived">
                    <x-slot:action><x-ds::button variant="ghost" size="sm">Undo</x-ds::button></x-slot:action>
                </x-ds::toast>
                <x-ds::toast>Draft saved.</x-ds::toast>
            </x-ds::toast-region>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Undo <span>&middot; <code>duration</code> draws the bar that empties; <code>actionLabel</code> and <code>shortcut</code> the action</span></div>
        <div class="relative h-40 [transform:translateZ(0)]">
            <x-ds::toast-region position="bottom-right">
                <x-ds::toast icon="archive-box" :duration="60000" actionLabel="Undo" shortcut="mod+z">Message archived.</x-ds::toast>
            </x-ds::toast-region>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Drawer --}}
<section class="ds-spec" id="drawer">
    <header class="ds-spec-head">
        <h2>Drawer</h2>
        <p>The third blocking overlay. A modal is <em>answered</em>; a drawer is <em>worked in</em>. The tell is how long the reader stays.</p>
    </header>

    <div class="ds-note">Press <em>Open</em> to show each one as it really renders, boxed by its plate as the modals are. Its footer buttons, the close button and Escape close it.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">From the right <span>&middot; filters &mdash; the body scrolls, the footer keeps Apply reachable</span></div>
        <div class="relative h-96 [transform:translateZ(0)]" x-data="{ shown: false }">
            <x-ds::button variant="secondary" size="sm" class="m-4" x-on:click="shown = true">Open</x-ds::button>
            <x-ds::drawer open="shown" title="Filters" side="right" size="sm">
                <div class="flex flex-col gap-3">
                    <x-ds::checkbox name="d1" label="Only failed runs" />
                    <x-ds::checkbox name="d2" label="Include archived" :checked="true" />
                    <x-ds::checkbox name="d3" label="Mine only" />
                </div>
                <x-slot:footer>
                    <x-ds::button x-on:click="shown = false" variant="ghost" size="sm">Reset</x-ds::button>
                    <x-ds::button x-on:click="shown = false" size="sm">Apply</x-ds::button>
                </x-slot:footer>
            </x-ds::drawer>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Every width <span>&middot; sm 24rem &middot; md 28 &middot; lg 32 &middot; xl 36 &middot; 2xl 42 &middot; full = calc(100vw &minus; 3rem)</span></div>
        <div class="flex flex-col items-end gap-1.5 p-4">
            @foreach (['sm' => 'max-w-sm', 'md' => 'max-w-md', 'lg' => 'max-w-lg', 'xl' => 'max-w-xl', '2xl' => 'max-w-2xl', 'full' => 'max-w-[calc(100vw-3rem)]'] as $name => $class)
                <div class="flex w-full items-center gap-3">
                    <code class="w-12 shrink-0 text-meta text-fg-muted">{{ $name }}</code>
                    <div class="{{ $class }} ml-auto h-6 w-full rounded-l-chip border-l border-border bg-neutral-tint"></div>
                </div>
            @endforeach
        </div>
        <div class="ds-note"><code>full</code> is <code>calc(100vw &minus; 3rem)</code>, not <code>max-w-none</code>. The container is <code>fixed inset-0</code> with no padding, so edge-to-edge would leave nothing of the page visible &mdash; and a panel covering everything is a screen, not a drawer. The sliver is what says the thing you came from is one click away.</div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Wide <span>&middot; size 2xl &middot; a drawer used to READ a record rather than filter one</span></div>
        <div class="relative h-96 [transform:translateZ(0)]" x-data="{ shown: false }">
            <x-ds::button variant="secondary" size="sm" class="m-4" x-on:click="shown = true">Open</x-ds::button>
            <x-ds::drawer open="shown" title="Run #4821" side="right" size="2xl">
                <x-ds::panel title="Summary">
                    @foreach ([['Started', '26 Aug 2026, 09:14'], ['Duration', '4m 08s'], ['Steps', '31 of 31']] as [$k, $v])
                        <x-ds::panel-row>
                            <span class="w-32 shrink-0 text-fg-muted">{{ $k }}</span>
                            <span class="min-w-0 flex-1 text-fg">{{ $v }}</span>
                        </x-ds::panel-row>
                    @endforeach
                    <x-ds::panel-row>
                        <span class="w-32 shrink-0 text-fg-muted">Result</span>
                        <span class="min-w-0 flex-1"><x-ds::badge tone="success">Passed</x-ds::badge></span>
                    </x-ds::panel-row>
                </x-ds::panel>
                <x-slot:footer>
                    <x-ds::button x-on:click="shown = false" variant="secondary" size="sm">Download log</x-ds::button>
                </x-slot:footer>
            </x-ds::drawer>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">From the left <span>&middot; navigation lives on the left, so its drawer does too</span></div>
        <div class="relative h-80 [transform:translateZ(0)]" x-data="{ shown: false }">
            <x-ds::button variant="secondary" size="sm" class="m-4" x-on:click="shown = true">Open</x-ds::button>
            <x-ds::drawer open="shown" title="Menu" side="left" size="sm">
                Navigation content.
            </x-ds::drawer>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Switch --}}
<section class="ds-spec" id="switch">
    <header class="ds-spec-head">
        <h2>Switch</h2>
        <p>A setting that takes effect. <code>role=&quot;switch&quot;</code> makes a screen reader say &ldquo;on&rdquo; and &ldquo;off&rdquo; &mdash; &ldquo;unchecked&rdquo;, for a setting that is simply off, reads as a form the reader failed to fill in.</p>
    </header>

    <div class="ds-note">The label sits <em>left</em> and the control right, the opposite of the checkbox: a switch is one of a list of settings the reader scans down the left edge.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">States <span>&middot; an unchecked checkbox posts NOTHING, so a hidden 0 rides alongside</span></div>
        <div class="mx-auto max-w-md">
            <div class="flex flex-col gap-4 rounded-control border border-border bg-surface p-4">
                <x-ds::switch name="g-sw1" label="Email notifications" help="At most one a month." :checked="true" />
                <x-ds::switch name="g-sw2" label="Beta features" help="Things that may change without warning." />
                <x-ds::switch name="g-sw3" label="Not available on this plan" :disabled="true" />
            </div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Accordion --}}
<section class="ds-spec" id="accordion">
    <header class="ds-spec-head">
        <h2>Accordion</h2>
        <p>Sections that expand one at a time. The one component in the system that holds state &mdash; exclusivity is a relationship <em>between</em> items, so no single item can enforce it.</p>
    </header>

    <div class="ds-note">A collapsed panel is <em>visibility: hidden</em>, not <code>overflow: hidden</code>. That takes its content out of the tab order AND the accessibility tree; a collapsed section whose links are still tabbable is the classic broken accordion, and it looks perfect.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Exclusive <span>&middot; the open section renders open, before Alpine boots</span></div>
        <div class="mx-auto max-w-lg">
            <x-ds::accordion open="billing">
                <x-ds::accordion-item title="Billing" name="billing">
                    Your card ending 4242 is charged on the first of each month.
                </x-ds::accordion-item>
                <x-ds::accordion-item title="Security" name="security">Two-factor authentication is on.</x-ds::accordion-item>
                <x-ds::accordion-item title="Notifications" name="notifications">A weekly digest, every Monday.</x-ds::accordion-item>
            </x-ds::accordion>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Tree --}}
<section class="ds-spec" id="tree">
    <header class="ds-spec-head">
        <h2>Tree</h2>
        <p>Nested items: a file browser, a docs sidebar, a checkbox tree. Level, set size and position are counted in PHP, so every row says where it is before any script runs.</p>
    </header>

    <div class="ds-note">One Tab stop per tree, the arrow keys inside it. A navigation tree's links stay each their own stop until the script arrives, so every page is reachable without it.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Three kinds <span>&middot; navigation (the current page and its folders open) &middot; single selection &middot; checkboxes, tri-state, a disabled leaf</span></div>
        <div class="grid gap-6 sm:grid-cols-3">
            <x-ds::tree label="Documentation">
                <x-ds::tree-item label="Guides" href="#" icon="book-open">
                    <x-ds::tree-item label="Install" href="#" :selected="true" />
                    <x-ds::tree-item label="Upgrade" href="#" />
                </x-ds::tree-item>
                <x-ds::tree-item label="Reference" href="#" icon="code-bracket">
                    <x-ds::tree-item label="Props" href="#" />
                </x-ds::tree-item>
                <x-ds::tree-item label="Changelog" href="#" icon="clock" :count="12" />
            </x-ds::tree>
            <x-ds::tree label="Move to" selectable="single" name="g-folder">
                <x-ds::tree-item label="Inbox" icon="inbox">
                    <x-ds::tree-item label="Receipts" :selected="true" />
                    <x-ds::tree-item label="Travel" />
                </x-ds::tree-item>
                <x-ds::tree-item label="Archive" icon="archive-box" :disabled="true" />
                <x-ds::tree-item label="Sent" icon="paper-airplane">
                    <x-slot:badge><x-ds::badge tone="accent">3 new</x-ds::badge></x-slot:badge>
                </x-ds::tree-item>
            </x-ds::tree>
            <x-ds::tree label="Permissions" selectable="multiple" name="g-perms">
                <x-ds::tree-item label="Billing" :open="true">
                    <x-ds::tree-item label="View invoices" :selected="true" />
                    <x-ds::tree-item label="Refund" />
                    <x-ds::tree-item label="Void" :disabled="true" />
                </x-ds::tree-item>
                <x-ds::tree-item label="Reports" :selected="true" :open="true">
                    <x-ds::tree-item label="Export" />
                    <x-ds::tree-item label="Schedule" />
                </x-ds::tree-item>
            </x-ds::tree>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Filter bar --}}
<section class="ds-spec" id="filter-bar">
    <header class="ds-spec-head">
        <h2>Filter bar</h2>
        <p>The row above a list: a clearable search, a few controls, the filters applied as chips, Clear all. Layout only: the controls post their own names, and what is applied is the host's to say.</p>
    </header>

    <div class="ds-note">Every chip's ✕ is named for what it removes: "Remove filter Status: Open". With <code>collapsible</code>, below <code>md</code> the controls fold behind a Filters (2) button, rendered once, never twice.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">With chips <span>&middot; a clearable search (its ✕ shows while it holds something) &middot; an action at the end</span></div>
        <x-ds::filter-bar :active="2" :reset="true">
            <x-slot:search>
                <x-ds::input type="search" name="g-q" aria-label="Search invoices" icon="magnifying-glass" :clearable="true" value="acme" />
            </x-slot:search>
            <x-ds::input as="select" name="g-status" aria-label="Status"><option>Any status</option><option selected>Open</option><option>Paid</option></x-ds::input>
            <x-ds::input as="select" name="g-owner" aria-label="Owner"><option>Anyone</option><option selected>Ada Lovelace</option><option>Alan Turing</option></x-ds::input>
            <x-slot:applied>
                <x-ds::filter-chip label="Status" value="Open" />
                <x-ds::filter-chip label="Owner" value="Ada Lovelace" removeHref="#" />
            </x-slot:applied>
            <x-slot:actions>
                <x-ds::button variant="secondary" size="sm">Export</x-ds::button>
            </x-slot:actions>
        </x-ds::filter-bar>
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Nothing applied <span>&middot; no count, no Clear all</span></div>
        <x-ds::filter-bar :active="0" resetHref="#">
            <x-slot:search>
                <x-ds::input type="search" name="g-q2" aria-label="Search" icon="magnifying-glass" :clearable="true" />
            </x-slot:search>
            <x-ds::input as="select" name="g-status2" aria-label="Status"><option>Any status</option><option>Open</option></x-ds::input>
        </x-ds::filter-bar>
    </div>
</section>

{{-- ─────────────────────────────────────────── Code block --}}
<section class="ds-spec" id="code-block">
    <header class="ds-spec-head">
        <h2>Code block</h2>
        <p>Code to read and copy. No highlighter: the frame, the header, the copy button and the lines, with the token colours as variables a highlighter's theme can point at.</p>
    </header>

    <div class="ds-note">Line numbers are a CSS counter, never selected, copied or read out. The scroll box is a named region with a Tab stop, so the keyboard can scroll it. Always left to right.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Filename, language, line numbers, line 5 highlighted</div>
        <x-ds::code-block language="PHP" filename="app/Models/Invoice.php" :lineNumbers="true" highlight="5"
            :code="implode(PHP_EOL, ['final class Invoice extends Model', '{', '    public function total(): int', '    {', '        return $this->lines->sum(\'amount\');', '    }', '}'])" />
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">Highlighted HTML <span>&middot; through <code>:html</code>, coloured by the code tokens</span></div>
        @php
            // What a highlighter with a CSS-variables theme hands back, by hand.
            $tok = fn (string $kind, string $text) => '<span style="color: var(--ds-code-'.$kind.')">'.e($text).'</span>';
            $highlighted = $tok('keyword', 'return').' '.$tok('function', 'view').$tok('punctuation', '(').$tok('string', "'invoices.index'").$tok('punctuation', ');').' '.$tok('comment', '// the list');
        @endphp
        <x-ds::code-block language="PHP" :html="$highlighted" />
    </div>
    <div class="{{ $plate }}">
        <div class="ds-plate-label">No header <span>&middot; the copy button floats in the corner &middot; a limit of three lines with Show more (hidden until the script measures)</span></div>
        <div class="grid gap-3 sm:grid-cols-2">
            <x-ds::code-block :code="'composer require shipbytes/blade-ui'" />
            <x-ds::code-block :maxHeight="3" :expandable="true" :code="implode(PHP_EOL, ['one', 'two', 'three', 'four', 'five'])" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── JSON viewer --}}
<section class="ds-spec" id="json-viewer">
    <header class="ds-spec-head">
        <h2>JSON viewer</h2>
        <p>A webhook payload or an API response, drawn on the server as nested native details: it opens and closes with no script. The script adds Expand all, the tree's keys, and copying a node's value or path.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Two levels open <span>&middot; a long string cut, an array past maxItems, a document past its node budget</span></div>
        <div class="grid gap-3 lg:grid-cols-2">
            <x-ds::json-viewer label="invoice.paid" rootName="event" :expand="2" :truncate="40" :maxItems="2" :data="['id' => 'evt_1Nx42', 'livemode' => false, 'data' => ['amount' => 4900, 'customer' => null, 'lines' => [['id' => 'il_1'], ['id' => 'il_2'], ['id' => 'il_3']], 'description' => 'Pro plan, monthly, billed on the first of every month']]" />
            <x-ds::json-viewer label="Too large" :maxNodes="6" :data="['a' => [1, 2, 3], 'b' => ['c' => [4, 5]]]" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Link --}}
<section class="ds-spec" id="link">
    <header class="ds-spec-head">
        <h2>Link</h2>
        <p>Words you follow, underlined, in three colours that pass on every surface; external ones say they open a new tab.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">In prose, external, and the quiet and danger variants</div>
        <div class="flex flex-col gap-2 text-body text-fg-body">
            <p>By signing up you agree to the <x-ds::link href="#">terms</x-ds::link>.</p>
            <p>Check the <x-ds::link href="#" external>status page</x-ds::link>.</p>
            <div class="flex gap-4">
                <x-ds::link href="#" variant="muted" size="sm">Privacy</x-ds::link>
                <x-ds::link href="#" variant="danger" size="sm">Delete the workspace</x-ds::link>
            </div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Divider --}}
<section class="ds-spec" id="divider">
    <header class="ds-spec-head">
        <h2>Divider</h2>
        <p>A line across or up, decorative unless it separates groups, with an optional word in the middle.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Plain, labelled, and vertical in a row</div>
        <div class="flex flex-col gap-4">
            <x-ds::divider />
            <x-ds::divider label="or" />
            <div class="flex h-8 items-center gap-3 text-body text-fg-body">Bold <x-ds::divider orientation="vertical" :decorative="false" /> Italic</div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Kbd --}}
<section class="ds-spec" id="kbd">
    <header class="ds-spec-head">
        <h2>Kbd</h2>
        <p>A key, inline in text, sized by the text it sits in.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">In body text, a combination, and in a heading</div>
        <div class="flex flex-col gap-2 text-body text-fg-body">
            <p>Press <x-ds::kbd>/</x-ds::kbd> to search, <x-ds::kbd>Esc</x-ds::kbd> to close.</p>
            <p>Open the palette with <x-ds::kbd :keys="['Ctrl', 'K']" />, or <x-ds::kbd :keys="['⌘', 'K']" separator="" /> on a Mac.</p>
            <h3 class="text-section text-fg">Save with <x-ds::kbd :keys="['Ctrl', 'S']" /></h3>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Expandable text --}}
<section class="ds-spec" id="expandable-text">
    <header class="ds-spec-head">
        <h2>Expandable text</h2>
        <p>Text held to a few lines with a fade and Read more, the button shown only when the text really overflows, measured.</p>
    </header>

    <div class="ds-note">It fails open: the clamp is the script's, so without it the text is all there and no button shows. That is what a reader the script never reached gets.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Without the script <span>&middot; full text</span></div>
        <div class="max-w-md">
            <x-ds::expandable-text>
                The invoice for September was charged twice. Both charges show on the card statement, on the first and the second of the month, for the same amount. The receipt in the app shows only one of them. Could you refund the second charge?
            </x-ds::expandable-text>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Panel, collapsible --}}
<section class="ds-spec" id="panel-collapsible">
    <header class="ds-spec-head">
        <h2>Panel, collapsible</h2>
        <p>The header becomes a button inside the heading, with a chevron; the action link stays beside it. Open or closed is rendered from PHP.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Open, with an action <span>&middot; closed, a feature panel</span></div>
        <div class="mx-auto flex max-w-lg flex-col gap-4">
            <x-ds::panel title="Billing" name="g-billing" :collapsible="true" action="Manage" actionHref="#">
                <x-ds::panel-row>Card ending 4242</x-ds::panel-row>
                <x-ds::panel-row>Next invoice on 1 October</x-ds::panel-row>
            </x-ds::panel>
            <x-ds::panel title="Webhooks" subtitle="Three endpoints" icon="bolt" name="g-hooks" :collapsible="true" :open="false" body="plain">
                Endpoints and their signing secrets.
            </x-ds::panel>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Combobox --}}
<section class="ds-spec" id="combobox">
    <header class="ds-spec-head">
        <h2>Combobox</h2>
        <p>A select with a text filter. <code>multiple</code> is a <em>mode</em> of it, not a second component &mdash; chips and <code>aria-multiselectable</code> are the whole difference.</p>
    </header>

    <div class="ds-note">Chips sit <em>inside</em> the field. A list of choices below the control reads as results, and people click them expecting to select rather than to remove.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Multiple <span>&middot; focus the field to open its list</span></div>
        <div class="mx-auto max-w-sm">
            <x-ds::combobox
                name="g-tags"
                label="Tags"
                :options="['a11y' => 'Accessibility', 'billing' => 'Billing', 'compliance' => 'Compliance', 'design' => 'Design']"
                :value="['a11y', 'billing']"
                :multiple="true"
                help="Start typing to filter."
            />
            <div class="h-64" aria-hidden="true"></div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Date picker --}}
<section class="ds-spec" id="date-picker">
    <header class="ds-spec-head">
        <h2>Date picker</h2>
        <p>A calendar for one date or a range. Every value is a <code>Y-m-d</code> string, never a <code>Date</code> &mdash; <code>new Date('2026-03-29')</code> is UTC midnight, which west of Greenwich is the 28th.</p>
    </header>

    <div class="ds-note">A range posts <em>two fields</em>. Two dates are two values, and squeezing them into one string means every consumer writing the same parser. The calendar in the popover is the <a href="#calendar">calendar</a>&rsquo;s grid, which needs the package&rsquo;s script. Without it a page gets the browser&rsquo;s own date fields, posting the same names.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">One day, and a range <span>&middot; without the script: native date fields</span></div>
        <div class="mx-auto flex max-w-sm flex-col gap-6">
            <x-ds::date-picker name="g-due" label="Due date" value="2026-09-30" min="2026-09-14" help="Anything after today." />
            <x-ds::date-picker name="g-period" label="Reporting period" :range="true" :value="['2026-09-07', '2026-09-19']" :months="2" :presets="true" :confirm="true" today="2026-09-14" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Calendar --}}
<section class="ds-spec" id="calendar">
    <header class="ds-spec-head">
        <h2>Calendar</h2>
        <p>The month grid on its own, always visible. One day, a range or several, with markers for the days that have something on. The same grid the date picker opens.</p>
    </header>

    <div class="ds-note">Drawn by the server, so it is right before any script runs; without the script, native date fields under it post the value. Today is the server&rsquo;s, never the browser&rsquo;s clock. What shows first is the server&rsquo;s drawing; the script takes over from it.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">One day <span>&middot; weekends off, markers, week numbers</span></div>
        <x-ds::calendar name="g-cal" label="Delivery day" value="2026-09-17" today="2026-09-14" min="2026-09-07" :disabledDays="[0, 6]" :showWeekNumbers="true"
            :events="['2026-09-08' => 'success', '2026-09-10' => 'warning', '2026-09-22' => 3, '2026-09-24' => 'danger']" />
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Range over two months <span>&middot; outside days, size sm</span></div>
        <x-ds::calendar name="g-stay" aria-label="Stay" :range="true" :months="2" :value="['2026-09-24', '2026-10-03']" today="2026-09-14" :showOutsideDays="true" size="sm" :jump="false" />
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Several days <span>&middot; size lg, week from Sunday</span></div>
        <x-ds::calendar name="g-off" aria-label="Days off" :multiple="true" :value="['2026-09-04', '2026-09-11', '2026-09-25']" today="2026-09-14" :weekStartsOn="0" size="lg" :jump="false" />
    </div>
</section>

{{-- ─────────────────────────────────────────── Avatar upload --}}
<section class="ds-spec" id="avatar-upload">
    <header class="ds-spec-head">
        <h2>Avatar upload</h2>
        <p>A profile photo or a logo: the avatar, Change and Remove, and a crop dialog that makes whatever was chosen a square of a known size. It chooses and crops; the host&rsquo;s form or Livewire uploads.</p>
    </header>

    <div class="ds-note">With the script, as here, the file input and the Remove checkbox are hidden behind Change and Remove, and the crop goes into the same input. Without it a page gets a plain file input posting the original photo, for the server to crop, and a Remove checkbox.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">No photo yet <span>&middot; a square logo, uploading, an error</span></div>
        <div class="mx-auto flex max-w-md flex-col gap-6">
            <x-ds::avatar-upload name="g-photo" alt="Ada Lovelace" :maxSize="2097152" help="JPEG, PNG or WebP, up to 2 MB." />
            <x-ds::avatar-upload name="g-logo" label="Logo" shape="square" alt="Acme Holdings" size="lg" />
            <x-ds::avatar-upload name="g-busy" alt="Grace Hopper" :uploading="true" :progress="60" />
            <x-ds::avatar-upload name="g-bad" alt="Ada Lovelace" error="The photo must be an image." />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Share sheet --}}
<section class="ds-spec" id="share-sheet">
    <header class="ds-spec-head">
        <h2>Share sheet</h2>
        <p>Who has access and how to send the link: people with their roles, general access, the link with a copy button, and the device&rsquo;s own share sheet where the browser has one. It lays out and reports; the host keeps who has access.</p>
    </header>

    <div class="ds-note">Every control is a named form control, so with no script it posts: <code>roles[id]</code>, <code>access</code>, and a <code>remove</code> button carrying the id. With Alpine each change is also dispatched for a Livewire host. The device share button shows only where the browser offers sharing.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">A report shared with three people <span>&middot; the owner&rsquo;s role locked</span></div>
        <div class="mx-auto max-w-md rounded-panel border border-border bg-surface p-5">
            <x-ds::share-sheet id="g-share" url="https://example.com/r/q3-report" label="Share Q3 report"
                access="restricted" :accessOptions="['restricted' => 'Restricted: only people added', 'link' => 'Anyone with the link']"
                :roles="['viewer' => 'Viewer', 'editor' => 'Editor']"
                :people="[['id' => 1, 'name' => 'Maya Patel', 'email' => 'maya@example.com', 'role' => 'Owner', 'locked' => true], ['id' => 2, 'name' => 'Omar Malik', 'email' => 'omar@example.com', 'role' => 'editor'], ['id' => 3, 'name' => 'Lena Fischer', 'email' => 'lena@example.com', 'role' => 'viewer']]" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Swipe actions --}}
<section class="ds-spec" id="swipe-actions">
    <header class="ds-spec-head">
        <h2>Swipe actions</h2>
        <p>A list row that slides sideways to show the actions under it. The swipe is a shortcut: every action is also a button, reached by the More button or the keyboard.</p>
    </header>

    <div class="ds-note">Drag a row sideways, or press its More button, to reveal its actions. Without the script the actions sit after the content as ordinary buttons, and there is no More button, because nothing is hidden.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">An inbox <span>&middot; Archive at the start, Flag and Delete at the end</span></div>
        <ul role="list" class="mx-auto max-w-md divide-y divide-divider overflow-hidden rounded-panel border border-border bg-surface">
            @foreach (['Invoice #1042 is overdue', 'Omar left a comment'] as $subject)
                <li>
                    <x-ds::swipe-actions>
                        <a href="#swipe-actions" class="block px-4 py-3"><span class="block text-body font-medium text-fg">{{ $subject }}</span><span class="block text-meta text-fg-muted">Yesterday</span></a>
                        <x-slot:start><x-ds::swipe-action label="Archive" icon="archive-box" tone="accent" /></x-slot:start>
                        <x-slot:end>
                            <x-ds::swipe-action label="Flag" icon="flag" />
                            <x-ds::swipe-action label="Delete" icon="trash" tone="danger" />
                        </x-slot:end>
                    </x-ds::swipe-actions>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- ─────────────────────────────────────────── Pull to refresh --}}
<section class="ds-spec" id="pull-refresh">
    <header class="ds-spec-head">
        <h2>Pull to refresh</h2>
        <p>Pull a list down at its top to refresh it, on a touch screen. Everyone else gets the Refresh button, which does the same; with no script it is a link or a submit.</p>
    </header>

    <div class="ds-note">The gesture is touch only and the indicator is <code>ds::progress</code>. Rendered <code>refreshing</code>, the region is <code>aria-busy</code> and the spinner shows; a re-render without it ends the refresh.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">A feed <span>&middot; at rest, and rendered refreshing</span></div>
        <div class="mx-auto grid max-w-2xl gap-4 sm:grid-cols-2">
            @foreach ([false, true] as $busy)
                <x-ds::pull-refresh href="#pull-refresh" label="Feed" :refreshing="$busy" :timeout="0" class="h-56 rounded-panel border border-border bg-surface">
                    @foreach (['Deploy finished', 'New sign-up', 'Invoice paid', 'Backup completed'] as $item)
                        <p class="border-t border-divider px-4 py-3 text-body text-fg">{{ $item }}</p>
                    @endforeach
                </x-ds::pull-refresh>
            @endforeach
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── File upload --}}
<section class="ds-spec" id="file-upload">
    <header class="ds-spec-head">
        <h2>File upload</h2>
        <p>A styled file field with drag-and-drop and local previews. It does <em>not</em> upload anything &mdash; progress needs somewhere to upload to, and that is a backend contract nothing else here has.</p>
    </header>

    <div class="ds-note">The real <code>&lt;input type=&quot;file&quot;&gt;</code> is stretched over the whole zone at zero opacity, so the entire area is the control and drag-and-drop lands on the element that owns the files.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Drop zone <span>&middot; the accept string is rendered for a person: image/*,.pdf becomes &ldquo;images, PDF&rdquo;</span></div>
        <div class="mx-auto max-w-md">
            <x-ds::file-upload name="g-files[]" label="Attachments" :multiple="true" accept="image/*,.pdf" :maxSize="5242880" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Slider --}}
<section class="ds-spec" id="slider">
    <header class="ds-spec-head">
        <h2>Slider</h2>
        <p>One value or a range on a track. Every thumb is a native <code>input type=&quot;range&quot;</code>, so the keyboard, the screen reader and the post are the browser's; the track and the fill are drawn around them.</p>
    </header>

    <div class="ds-note">The fill is rendered from PHP, so here, with no script, it is in the right place. It is the script that keeps it in step while a thumb moves.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Single, value inline <span>&middot; a range with marks &middot; small, disabled</span></div>
        <div class="mx-auto flex max-w-md flex-col gap-6">
            <x-ds::slider name="g-volume" label="Volume" :value="40" showValue="inline" :format="['suffix' => '%']" />
            <x-ds::slider name="g-price" label="Price" :range="true" :value="[20, 80]" :step="5" lowLabel="Minimum price" highLabel="Maximum price" showValue="inline" :format="['prefix' => '$']" :marks="[0, 25, 50, 75, 100]" help="Per night, before tax." />
            <x-ds::slider name="g-level" label="Level" :value="7" :max="10" size="sm" :disabled="true" />
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Histogram <span>&middot; raw prices counted into 20 buckets; the bars whose middle is in the range are dark, and the count is theirs</span></div>
        <div class="mx-auto max-w-md">
            <x-ds::slider name="g-night" label="Price per night" :range="true" :value="[60, 180]" :max="400" step="20" lowLabel="Minimum price" highLabel="Maximum price" showValue="inline" :format="['prefix' => '$']"
                :histogram="[45, 52, 58, 61, 64, 70, 72, 75, 79, 80, 84, 88, 90, 92, 95, 99, 101, 104, 110, 112, 118, 120, 125, 129, 133, 140, 145, 150, 158, 165, 172, 180, 190, 205, 220, 240, 260, 290, 330, 385]"
                :buckets="20" countLabel=":count stay|:count stays" :inputs="true" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Time picker --}}
<section class="ds-spec" id="time-picker">
    <header class="ds-spec-head">
        <h2>Time picker</h2>
        <p>A time typed the way people type times, or picked from a list. It posts <code>HH:MM</code> in 24 hours whatever it shows.</p>
    </header>

    <div class="ds-note">This is the field without the script: the browser's own <code>input type=&quot;time&quot;</code>, with the same name, bounds and step. The script turns it into a text field with a list of times.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Without the script <span>&middot; native, 08:00 to 18:00 every 30 minutes</span></div>
        <div class="mx-auto max-w-sm">
            <x-ds::time-picker name="g-opens" label="Opens" value="09:30" format="12" min="08:00" max="18:00" :step="30" help="Shop hours, local time." />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Money input --}}
<section class="ds-spec" id="money-input">
    <header class="ds-spec-head">
        <h2>Money input</h2>
        <p>An amount grouped the way the locale groups it, Indian lakhs included, posted as a plain decimal string. Digits all the way through, never a float.</p>
    </header>

    <div class="ds-note">Without the script this is a text field with <code>inputmode=&quot;decimal&quot;</code> and a <code>pattern</code>, posting what was typed, grouped as the server first painted it. With the script, as here, it regroups as you type and posts the digits from a hidden input.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Without the script <span>&middot; USD in en, INR in en-IN, a currency select in de</span></div>
        <div class="mx-auto flex max-w-sm flex-col gap-4">
            <x-ds::money-input name="g-price" label="Price" currency="USD" locale="en" value="1249.5" help="Before tax." />
            <x-ds::money-input name="g-budget" label="Budget" currency="INR" locale="en-IN" value="1234567.5" />
            <x-ds::money-input name="g-payout" label="Payout" :currencies="['EUR', 'GBP', 'JPY']" currency="EUR" locale="de" value="1234.5" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Phone input --}}
<section class="ds-spec" id="phone-input">
    <header class="ds-spec-head">
        <h2>Phone input</h2>
        <p>A country and a national number, posted as E.164. The picker searches by name, ISO code and dial code; a pasted <code>+44&hellip;</code> chooses its country. A formatter and a length check, not libphonenumber.</p>
    </header>

    <div class="ds-note">Without the script it is a native select of dial codes and a tel field, posting <code>name[country]</code> and <code>name[number]</code>. The script swaps the select for a searchable list and posts E.164 under <code>name</code>.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Without the script <span>&middot; a UK mobile, and an empty field defaulting to the US</span></div>
        <div class="mx-auto flex max-w-sm flex-col gap-4">
            <x-ds::phone-input name="g-mobile" label="Mobile" value="+447911123456" help="We text the sign-in code here." />
            <x-ds::phone-input name="g-office" label="Office" country="US" :countries="['US', 'CA', 'GB', 'IN']" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Shortcut input --}}
<section class="ds-spec" id="shortcut-input">
    <header class="ds-spec-head">
        <h2>Shortcut input</h2>
        <p>A keyboard shortcut set by pressing it, stored as <code>mod+shift+k</code> and shown as &#8984;&#8679;K on a Mac. Tab is never taken; the browser&rsquo;s own shortcuts are refused; a shortcut already in use is warned about and kept.</p>
    </header>

    <div class="ds-note">Without the script it is a text field holding the string, which can be typed. The script hides it behind a recorder. ds::kbd&rsquo;s <code>shortcut</code> draws the same string anywhere: Ctrl + K from the server, redrawn for a Mac by the script.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Without the script <span>&middot; the stored strings, and kbd drawing one</span></div>
        <div class="mx-auto flex max-w-sm flex-col gap-4">
            <x-ds::shortcut-input name="g-search" label="Open search" value="mod+k" />
            <x-ds::shortcut-input name="g-next" label="Next item" help="Hold Ctrl or Alt with the key." />
            <p class="text-body text-fg-body">Search with <x-ds::kbd shortcut="mod+shift+k" />.</p>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Mention input --}}
<section class="ds-spec" id="mention-input">
    <header class="ds-spec-head">
        <h2>Mention input</h2>
        <p>A plain textarea that suggests people after <code>@</code>, or anything else after a trigger of your choosing, under the trigger as it is typed. The text posts as written; the ids of the mentions post beside it.</p>
    </header>

    <div class="ds-note">Type <code>@</code> to open the list. Without the script this is an ordinary textarea; the hidden <code>body_mentions[]</code> inputs are the server&rsquo;s, for the mention it found in the value.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Without the script <span>&middot; a textarea, and a one-line field</span></div>
        <div class="mx-auto flex max-w-sm flex-col gap-4">
            <x-ds::mention-input name="g-body" label="Comment" value="Thanks @Maya Patel, can you check the totals?" :items="[['id' => 7, 'label' => 'Maya Patel'], ['id' => 8, 'label' => 'Omar Malik']]" help="Type @ to mention someone." />
            <x-ds::mention-input name="g-title" label="Title" :multiline="false" :items="[['id' => 7, 'label' => 'Maya Patel']]" placeholder="Name it" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Colour picker --}}
<section class="ds-spec" id="color-picker">
    <header class="ds-spec-head">
        <h2>Colour picker</h2>
        <p>A swatch that opens a saturation and brightness square, a hue bar and, with <code>alpha</code>, an opacity bar; HEX, RGB and HSL fields; presets; and the WCAG contrast against a background, cut and never rounded up.</p>
    </header>

    <div class="ds-note">Without the script the swatch is the browser&rsquo;s own <code>input type=&quot;color&quot;</code>, beside the text field, posting <code>#rrggbb</code>; the contrast line is the server&rsquo;s. <code>presetsOnly</code> is native radios and needs nothing at all.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Without the script <span>&middot; checked against white &middot; presets only</span></div>
        <div class="mx-auto flex max-w-sm flex-col gap-5">
            <x-ds::color-picker name="g-brand" label="Button colour" value="#2563eb" contrastWith="#ffffff" />
            <x-ds::color-picker name="g-label" label="Label colour" :presetsOnly="true" value="#16a34a" :swatches="['#64748b' => 'Grey', '#2563eb' => 'Blue', '#16a34a' => 'Green', '#d97706' => 'Amber', '#dc2626' => 'Red']" />
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Expanding search --}}
<section class="ds-spec" id="input-expanding">
    <header class="ds-spec-head">
        <h2>Expanding search</h2>
        <p>ds::input with <code>expanding</code>: an icon button that grows into a search field on a press, a Tab or its shortcut, and shrinks back when it is left empty. The width is CSS, so this works here with no script.</p>
    </header>

    <div class="ds-note">Press or Tab into the square. With the script, Escape clears it and then closes it, and <code>shortcut=&quot;/&quot;</code> opens it from anywhere.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Push and overlay <span>&middot; the second grows over the title instead of moving it</span></div>
        <div class="flex flex-col gap-4 px-4">
            <form role="search" class="flex items-center gap-3">
                <span class="text-body font-medium text-fg">Invoices</span>
                <x-ds::input name="g-q1" label="Search invoices" :expanding="true" :clearable="true" />
                <span class="text-meta text-fg-muted">pushes this along</span>
            </form>
            <form role="search" class="flex items-center gap-3">
                <span class="text-body font-medium text-fg">A title the field grows over</span>
                <span class="ml-auto"></span>
                <x-ds::input name="g-q2" label="Search docs" :expanding="true" mode="overlay" />
            </form>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Inline edit --}}
<section class="ds-spec" id="inline-edit">
    <header class="ds-spec-head">
        <h2>Inline edit</h2>
        <p>Text that turns into a field where it stands, in the font of where it sits. Enter saves, Escape puts it back.</p>
    </header>

    <div class="ds-note">With no script there is no text to press: each is a plain field, named and posting in the form around it, and with <code>action</code> inside a form it draws, with a Save and a Cancel (the form's reset). The script hides the field behind the text until it is pressed.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Without the script <span>&middot; in a heading, with <code>action</code>, a failed save</span></div>
        <div class="mx-auto flex max-w-md flex-col gap-4">
            <h3 class="text-section text-fg"><x-ds::inline-edit name="g-title" label="Title" value="Q3 roadmap" /></h3>
            <div class="text-body text-fg-body"><x-ds::inline-edit name="g-owner" label="Owner" value="Platform team" submit="buttons" action="/projects/1" method="PATCH" /></div>
            <div class="text-body text-fg-body"><x-ds::inline-edit name="g-slug" label="Slug" value="q3 roadmap" error="Use letters, numbers and dashes." /></div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Scroll area --}}
<section class="ds-spec" id="scroll-area">
    <header class="ds-spec-head">
        <h2>Scroll area</h2>
        <p>A box that scrolls natively within a height, with a thin scrollbar in the tokens' colours and a shadow at each edge that has more past it.</p>
    </header>

    <div class="ds-note">No script here and none needed: the shadows are scroll-driven CSS. A box of plain text is a Tab stop of its own, a named region, so a keyboard can scroll it.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Vertical, 11rem <span>&middot; scroll it: the top shadow appears</span></div>
        <div class="mx-auto max-w-md">
            <x-ds::scroll-area maxHeight="11rem" label="Release notes" class="rounded-panel border border-border bg-surface">
                <div class="flex flex-col gap-3 p-4 text-body text-fg-body">
                    <p class="text-label text-fg">2.0.0</p>
                    <p>Slider, time picker, inline edit and scroll area.</p>
                    <p>Charts read out their values and move by keyboard.</p>
                    <p>The tree keeps its open folders across a morph.</p>
                    <p>Code blocks clamp long files behind Show more.</p>
                    <p>Overlays stay on screen near the window's edge.</p>
                    <p>Every component has an accessibility contract.</p>
                </div>
            </x-ds::scroll-area>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Command palette --}}
<section class="ds-spec" id="command-palette">
    <header class="ds-spec-head">
        <h2>Command palette</h2>
        <p>Actions and destinations, searched from a shortcut (Cmd+K or Ctrl+K), in the modal's layer. Focus stays in the field; the arrows move through the options and Enter runs one.</p>
    </header>

    <div class="ds-note">The palette is on this page, closed: press its trigger, or Ctrl+K (⌘K on a Mac), to open it. Without Alpine and the package's script it stays closed and does nothing. Below is the trigger recipe from its docs.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">The trigger <span>&middot; a button that names the shortcut</span></div>
        <div class="mx-auto flex max-w-md justify-center">
            <x-ds::button variant="secondary">
                <x-ds::icon name="magnifying-glass" size="4" />
                Search…
                <x-ds::kbd :keys="['⌘', 'K']" separator="" />
            </x-ds::button>
            <x-ds::command-palette name="gallery">
                <x-ds::command-group label="Go to">
                    <x-ds::command-item label="Invoices" href="#command-palette" icon="document-text" keywords="bills" />
                </x-ds::command-group>
                <x-ds::command-item label="New invoice" action="create" icon="plus" />
            </x-ds::command-palette>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Sortable list --}}
<section class="ds-spec" id="sortable-list">
    <header class="ds-spec-head">
        <h2>Sortable list</h2>
        <p>Rows put in order by dragging a handle, from the keyboard, or with Move up and Move down. The order posts as <code>name[]</code>.</p>
    </header>

    <div class="ds-note">Without the script this is what a reader gets: the rows in the server's order, posting that order, with no handles (a handle that did nothing would be worse than none). The script adds the handles and the buttons.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Without the script <span>&middot; three steps, the last one fixed</span></div>
        <div class="mx-auto max-w-md">
            <x-ds::sortable-list name="g-steps" label="Checklist">
                <x-ds::sortable-item value="1" label="Write the brief">Write the brief</x-ds::sortable-item>
                <x-ds::sortable-item value="2" label="Review the draft">Review the draft</x-ds::sortable-item>
                <x-ds::sortable-item value="3" label="Ship it" :disabled="true">Ship it</x-ds::sortable-item>
            </x-ds::sortable-list>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── Split --}}
<section class="ds-spec" id="split">
    <header class="ds-spec-head">
        <h2>Split</h2>
        <p>Panes with a divider to drag between them; here a vertical split nested in a horizontal one. Sizes are CSS variables written by PHP, so the first paint is the final one.</p>
    </header>

    <div class="ds-note">With no script the panes stay at their sizes and the dividers are plain lines, which is what this page shows. The script makes each divider a focusable separator you can drag or move with the arrow keys.</div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">Files, editor and console <span>&middot; 30% and a console of 35%</span></div>
        {{-- Wrapped: the plate pads its direct child, which would inset the panes inside the box. --}}
        <div>
        <div class="mx-auto h-64 max-w-2xl overflow-hidden rounded-panel border border-border bg-surface">
            <x-ds::split label="Resize the file list">
                <x-ds::split-pane size="30%" min="120"><div class="p-3 text-body text-fg-body">Files</div></x-ds::split-pane>
                <x-ds::split-pane>
                    <x-ds::split orientation="vertical" label="Resize the console">
                        <x-ds::split-pane><div class="p-3 text-body text-fg-body">Editor</div></x-ds::split-pane>
                        <x-ds::split-pane size="35%" :collapsible="true"><div class="p-3 text-meta text-fg-muted">Console</div></x-ds::split-pane>
                    </x-ds::split>
                </x-ds::split-pane>
            </x-ds::split>
        </div>
        </div>
    </div>
</section>

{{-- ─────────────────────────────────────────── In situ --}}
<section class="ds-spec" id="in-situ">
    <header class="ds-spec-head">
        <h2>Together</h2>
        <p>The components on a real surface, so spacing and weight can be judged in context rather than in isolation.</p>
    </header>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">A resource-list header and a row</div>
        <div class="rounded-panel border border-border bg-surface p-6 shadow-raised">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h3 class="text-heading text-fg">Projects</h3>
                    <p class="mt-1 text-body text-fg-muted">19 documents</p>
                </div>
                <div class="flex items-center gap-3">
                    <x-ds::button variant="secondary" size="md">
                        <x-ds::icon name="funnel" />
                        Filter
                    </x-ds::button>
                    <x-ds::button size="md">
                        <x-ds::icon name="plus" />
                        Create project
                    </x-ds::button>
                </div>
            </div>

            <div class="mt-6 divide-y divide-border border-t border-border">
                @foreach ([
                    ['Senior Product Designer', 'Modern · 2 hours ago', 'success', '92'],
                    ['Design Engineer 2026', 'Classic · yesterday', 'warning', '74'],
                    ['Untitled project', 'Not started · 3 days ago', 'neutral', 'Draft'],
                ] as [$title, $meta, $tone, $score])
                    <div class="flex items-center gap-3 py-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-control bg-surface-subtle text-fg-subtle">
                            <x-ds::icon name="document-text" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-body font-medium text-fg">{{ $title }}</span>
                            <span class="block text-meta text-fg-muted">{{ $meta }}</span>
                        </span>
                        <x-ds::badge :tone="$tone">{{ $score }}</x-ds::badge>
                        <x-ds::button icon-only size="sm" variant="ghost" aria-label="More actions">
                            <x-ds::icon name="ellipsis-vertical" />
                        </x-ds::button>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="{{ $plate }}">
        <div class="ds-plate-label">A destructive confirm</div>
        <div class="mx-auto max-w-md overflow-hidden rounded-panel bg-surface shadow-overlay ring-1 ring-border">
            <div class="flex items-start gap-3.5 p-6 pb-0">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-danger-tint text-on-danger-tint">
                    <x-ds::icon name="exclamation-triangle" size="5" />
                </span>
                <div>
                    <h3 class="text-section text-fg">Delete this project?</h3>
                    <p class="mt-1 text-body text-fg-muted">&ldquo;Senior Product Designer&rdquo; moves to trash. You can restore it for 30 days.</p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-2.5 border-t border-border bg-surface-subtle px-6 py-3.5">
                <x-ds::button variant="secondary" size="md">Cancel</x-ds::button>
                <x-ds::button variant="danger" size="md">Delete</x-ds::button>
            </div>
        </div>
    </div>
</section>
