<?php

declare(strict_types=1);

namespace Shipbytes\BladeUi\Tests;

/**
 * One specimen per component, exercising the props that change what is emitted.
 *
 * This list is the coverage. A variant that is not here is a variant no test
 * renders — so when a component grows a prop, it grows a specimen here in the
 * same commit.
 */
final class Specimens
{
    /** @return array<string, string> name => Blade source */
    public static function all(): array
    {
        return [
            'button/variants' => <<<'BLADE'
                <x-ds::button variant="primary">Save</x-ds::button>
                <x-ds::button variant="secondary">Cancel</x-ds::button>
                <x-ds::button variant="ghost">Dismiss</x-ds::button>
                <x-ds::button variant="danger">Delete</x-ds::button>
                BLADE,
            'button/tones' => <<<'BLADE'
                <x-ds::button variant="ghost" tone="danger">Remove</x-ds::button>
                <x-ds::button variant="secondary" tone="danger">Revoke</x-ds::button>
                <x-ds::button variant="ghost" size="sm" tone="danger">Remove</x-ds::button>
                <x-ds::button variant="primary" tone="danger">Ignored on primary</x-ds::button>
                <x-ds::button variant="ghost" tone="neutral">Neutral</x-ds::button>
                BLADE,
            'button/sizes' => <<<'BLADE'
                <x-ds::button size="sm">Small</x-ds::button>
                <x-ds::button size="md">Medium</x-ds::button>
                <x-ds::button size="lg">Large</x-ds::button>
                <x-ds::button size="fab" iconOnly aria-label="New">
                    <x-ds::icon name="plus" size="6" />
                </x-ds::button>
                BLADE,
            'button/states' => <<<'BLADE'
                <x-ds::button :loading="true">Saving</x-ds::button>
                <x-ds::button :disabled="true">Disabled</x-ds::button>
                <x-ds::button :pill="true">Pill</x-ds::button>
                <x-ds::button href="/somewhere">Link</x-ds::button>
                <x-ds::button iconOnly aria-label="Settings">
                    <x-ds::icon name="cog" />
                </x-ds::button>
                BLADE,

            /*
             * Pagination is a pair of views, not components, so these render
             * them the way Laravel does: through links() on a real paginator.
             * Page 4 of 16 gives every control at once, both arrows, the
             * ellipsis and numbered pages. The Livewire views are here so the
             * marker check covers them like everything else.
             */
            'pagination/links' => <<<'BLADE'
                @php
                    $paginator = new \Illuminate\Pagination\LengthAwarePaginator(range(1, 15), 237, 15, 4, ['path' => '/reports']);
                    $simple = new \Illuminate\Pagination\Paginator(range(1, 16), 15, 2, ['path' => '/reports']);
                @endphp
                {{ $paginator->links('ds::pagination') }}
                {{ $simple->links('ds::simple-pagination') }}
                BLADE,
            'pagination/livewire' => <<<'BLADE'
                @php
                    $paginator = new \Illuminate\Pagination\LengthAwarePaginator(range(1, 15), 237, 15, 4, ['path' => '/reports', 'pageName' => 'reports']);
                    $simple = new \Illuminate\Pagination\Paginator(range(1, 16), 15, 2, ['path' => '/reports']);
                @endphp
                {{ $paginator->links('ds::pagination-livewire') }}
                {{ $paginator->links('ds::pagination-livewire', ['scrollTo' => false]) }}
                {{ $simple->links('ds::simple-pagination-livewire') }}
                BLADE,

            'icon/sizes' => <<<'BLADE'
                <x-ds::icon name="check" size="3" />
                <x-ds::icon name="check" size="4" />
                <x-ds::icon name="check" size="4.5" />
                <x-ds::icon name="check" size="5" />
                <x-ds::icon name="check" size="6" />
                <x-ds::icon name="check" size="8" />
                BLADE,
            'icon/variants' => <<<'BLADE'
                <x-ds::icon name="check-circle" variant="outline" />
                <x-ds::icon name="check-circle" variant="solid" />
                <x-ds::icon name="check-circle" variant="mini" />
                <x-ds::icon name="check-circle" variant="micro" />
                <x-ds::icon name="x" label="Close" />
                BLADE,
            'icon/fallback' => <<<'BLADE'
                <x-ds::icon name="not-a-heroicon" fallback="question-mark-circle" />
                <x-ds::icon name="search" fallback="question-mark-circle" />
                BLADE,

            'badge/tones' => <<<'BLADE'
                <x-ds::badge tone="neutral">Neutral</x-ds::badge>
                <x-ds::badge tone="accent">Accent</x-ds::badge>
                <x-ds::badge tone="success">Success</x-ds::badge>
                <x-ds::badge tone="warning">Warning</x-ds::badge>
                <x-ds::badge tone="danger">Danger</x-ds::badge>
                BLADE,
            'badge/variants' => <<<'BLADE'
                <x-ds::badge variant="tint" tone="success">Tint</x-ds::badge>
                <x-ds::badge variant="solid" tone="success">Solid</x-ds::badge>
                <x-ds::badge variant="solid" tone="warning">Solid</x-ds::badge>
                <x-ds::badge variant="solid" tone="danger">Solid</x-ds::badge>
                <x-ds::badge variant="solid" tone="accent">Solid</x-ds::badge>
                <x-ds::badge variant="solid" tone="neutral">Solid</x-ds::badge>
                <x-ds::badge variant="outline">Outline</x-ds::badge>
                <x-ds::badge :dot="true" tone="success">Running</x-ds::badge>
                BLADE,

            'alert/tones' => <<<'BLADE'
                <x-ds::alert tone="accent" title="Heads up">Something to know.</x-ds::alert>
                <x-ds::alert tone="success" title="Saved">It worked.</x-ds::alert>
                <x-ds::alert tone="warning" title="Careful">This will expire.</x-ds::alert>
                <x-ds::alert tone="danger" title="Failed">It did not work.</x-ds::alert>
                <x-ds::alert>Single line, no title.</x-ds::alert>
                <x-ds::alert tone="warning" :dismissible="true">Dismissible.</x-ds::alert>
                BLADE,
            'alert/actions' => <<<'BLADE'
                <x-ds::alert tone="danger" title="Payment failed" :dismissible="true">
                    We could not charge the card ending 4242.
                    <x-slot:actions>
                        <x-ds::button variant="secondary" size="sm" href="/card">Update card</x-ds::button>
                    </x-slot:actions>
                </x-ds::alert>
                BLADE,

            'input/all' => <<<'BLADE'
                <x-ds::input label="Name" name="name" help="Your full name." />
                <x-ds::input label="Email" name="email" error="That address is not valid." />
                <x-ds::input label="Search" name="q" icon="magnifying-glass" />
                <x-ds::input label="Locked" name="locked" :disabled="true" />
                <x-ds::input label="Email" name="email" value="ada@example.com" readonly />
                <x-ds::input as="textarea" label="Reference" name="ref" readonly>REF-0042</x-ds::input>
                <x-ds::input label="Readonly, invalid" name="ro" readonly error="Still wrong." />
                <x-ds::input as="textarea" label="Notes" name="notes" :rows="4" />
                <x-ds::input as="select" label="Plan" name="plan"><option>Free</option></x-ds::input>
                BLADE,
            'input/reveal' => <<<'BLADE'
                <x-ds::input type="password" name="password" label="Password" :reveal="true" autocomplete="current-password" />
                <x-ds::input type="password" name="password" label="Password" :reveal="true" error="That password is not right." />
                <x-ds::input type="password" name="password" label="Password" :reveal="true" :disabled="true" />
                <x-ds::input type="password" name="password" label="Password" icon="lock-closed" :reveal="true" />
                <x-ds::input type="text" name="name" label="Ignored off a password field" :reveal="true" />
                BLADE,
            'password-strength/all' => <<<'BLADE'
                <x-ds::input type="password" id="new-password" name="password" label="New password" :reveal="true" />
                <x-ds::password-strength for="new-password" />
                <x-ds::password-strength for="new-password" :minLength="12" :labels="['Too weak', 'Weak']" class="max-w-sm" />
                BLADE,

            'otp-input/all' => <<<'BLADE'
                <x-ds::otp-input name="code" label="Verification code" help="We sent it to your phone." />
                <x-ds::otp-input name="code" label="Verification code" value="4821" />
                <x-ds::otp-input name="pin" label="PIN" :length="4" :masked="true" :autofocus="true" />
                <x-ds::otp-input name="ref" label="Reference" :length="8" :numeric="false" value="AB12" />
                <x-ds::otp-input name="code" label="Verification code" value="123456" error="That code has expired." />
                <x-ds::otp-input name="code" label="Verification code" :disabled="true" />
                <x-ds::otp-input name="code" wire:model.live="code" aria-label="Code" />
                BLADE,

            'tag-input/all' => <<<'BLADE'
                <x-ds::tag-input name="tags" label="Tags" placeholder="Add a tag" />
                <x-ds::tag-input name="emails" label="Recipients" :value="['maya@example.com', 'ada@example.com']" validate="email" :max="5" help="Press Enter or comma after each address." />
                <x-ds::tag-input name="emails" label="Recipients" :value="['maya@']" validate="email" error="maya@ is not an email address." />
                <x-ds::tag-input name="tags" label="Tags" :value="['billing']" :separators="[';', 'Enter']" :unique="false" />
                <x-ds::tag-input name="tags" label="Locked" :value="['billing', 'security']" :disabled="true" />
                BLADE,

            'copy-button/all' => <<<'BLADE'
                <x-ds::copy-button value="sk_live_42" />
                <x-ds::copy-button target="api-key" label="Copy key" copiedLabel="Copied to clipboard" variant="primary" />
                <x-ds::copy-button target="#webhook-url" :iconOnly="true" label="Copy webhook URL" variant="ghost" size="sm" />
                <x-ds::copy-button value="x" size="lg" @copy-failed="$dispatch('notify', 'Could not copy')" />
                BLADE,

            'rating/all' => <<<'BLADE'
                <x-ds::rating name="score" label="How was your visit?" help="Optional." />
                <x-ds::rating name="score" label="Quality" :value="4" size="sm" />
                <x-ds::rating name="score" label="Value" :value="2" :max="10" size="lg" required />
                <x-ds::rating name="score" label="Support" error="Choose a rating." />
                <x-ds::rating name="score" label="Locked" :value="3" :disabled="true" />
                <x-ds::rating name="score" wire:model.live="score" aria-label="Score" />
                <x-ds::rating :readonly="true" :value="3.5" label="Average" />
                <x-ds::rating :readonly="true" :value="4.24" size="sm" />
                <x-ds::rating :readonly="true" :value="null" size="lg" />
                BLADE,

            'chip-group/all' => <<<'BLADE'
                <x-ds::chip-group name="status" label="Status">
                    <x-ds::chip value="open" :checked="true" :count="12">Open</x-ds::chip>
                    <x-ds::chip value="closed" :count="4">Closed</x-ds::chip>
                    <x-ds::chip value="spam" :disabled="true">Spam</x-ds::chip>
                </x-ds::chip-group>
                <x-ds::chip-group name="tags" label="Tags" :multiple="true" size="sm" :hideLabel="true" wire:model.live="tags">
                    <x-ds::chip value="billing" icon="credit-card" :checked="true">Billing</x-ds::chip>
                    <x-ds::chip value="bug" icon="bug-ant" :checked="true" :disabled="true">Bug</x-ds::chip>
                    <x-ds::chip value="sales">Sales</x-ds::chip>
                </x-ds::chip-group>
                <x-ds::chip-group label="Show" size="lg">
                    <x-ds::chip href="/tickets" :active="true" :count="16">All</x-ds::chip>
                    <x-ds::chip href="/tickets?mine=1" icon="user">Mine</x-ds::chip>
                    <x-ds::chip href="/tickets?archived=1" :disabled="true">Archived</x-ds::chip>
                </x-ds::chip-group>
                <x-ds::chip-group name="when" label="When" x-model="when">
                    <x-ds::chip value="today">Today</x-ds::chip>
                </x-ds::chip-group>
                BLADE,

            'radio-cards/all' => <<<'BLADE'
                <x-ds::radio-cards name="plan" label="Plan" help="Change or cancel at any time." :columns="3">
                    <x-ds::radio-card value="free" title="Free" description="For trying it out.">
                        <x-slot:meta>$0</x-slot:meta>
                    </x-ds::radio-card>
                    <x-ds::radio-card value="pro" title="Pro" description="For a small team." :checked="true">
                        <x-slot:icon><x-ds::icon name="rocket-launch" /></x-slot:icon>
                        <x-slot:meta>$12 a month</x-slot:meta>
                        Up to ten seats, priority support.
                    </x-ds::radio-card>
                    <x-ds::radio-card value="scale" title="Scale" :disabled="true" />
                </x-ds::radio-cards>
                <x-ds::radio-cards name="shipping" label="Shipping" error="Choose a shipping method." :columns="2" required wire:model.live="shipping">
                    <x-ds::radio-card value="standard" title="Standard" description="3 to 5 working days." />
                    <x-ds::radio-card value="express" title="Express" id="ship-express" />
                </x-ds::radio-cards>
                <x-ds::radio-cards name="size" label="Size" :columns="4">
                    <x-ds::radio-card value="s" title="Small" />
                </x-ds::radio-cards>
                <x-ds::radio-cards name="one" label="One" x-model="one">
                    <x-ds::radio-card value="a" title="A" class="shadow-raised" />
                </x-ds::radio-cards>
                BLADE,

            'segmented-control/all' => <<<'BLADE'
                <x-ds::segmented-control name="view" label="View">
                    <x-ds::segment value="list" icon="list-bullet" :checked="true">List</x-ds::segment>
                    <x-ds::segment value="board" icon="view-columns">Board</x-ds::segment>
                    <x-ds::segment value="archive" :disabled="true">Archive</x-ds::segment>
                </x-ds::segmented-control>
                <x-ds::segmented-control name="period" label="Period" size="sm" :hideLabel="true" :fullWidth="true" x-model="period">
                    <x-ds::segment value="day">Day</x-ds::segment>
                    <x-ds::segment value="week" :checked="true">Week</x-ds::segment>
                </x-ds::segmented-control>
                <x-ds::segmented-control name="layout" label="Layout" size="lg" wire:model.live="layout">
                    <x-ds::segment value="grid" icon="squares-2x2" :iconOnly="true">Grid</x-ds::segment>
                    <x-ds::segment value="rows" icon="table-cells" :iconOnly="true" :checked="true">Rows</x-ds::segment>
                </x-ds::segmented-control>
                <x-ds::segmented-control label="Show">
                    <x-ds::segment href="/tickets" :active="true">All</x-ds::segment>
                    <x-ds::segment href="/tickets?mine=1" icon="user">Mine</x-ds::segment>
                    <x-ds::segment href="/tickets?archived=1" :disabled="true">Archived</x-ds::segment>
                </x-ds::segmented-control>
                BLADE,

            'button-group/all' => <<<'BLADE'
                <x-ds::button-group label="Alignment">
                    <x-ds::button>Left</x-ds::button>
                    <x-ds::button>Center</x-ds::button>
                    <x-ds::button>Right</x-ds::button>
                </x-ds::button-group>
                <x-ds::button-group label="Pages" size="sm" variant="primary">
                    <x-ds::button iconOnly aria-label="Previous"><x-ds::icon name="chevron-left" /></x-ds::button>
                    <x-ds::button iconOnly aria-label="Next"><x-ds::icon name="chevron-right" /></x-ds::button>
                </x-ds::button-group>
                <x-ds::button-group label="Zoom" orientation="vertical" variant="ghost" size="lg">
                    <x-ds::button>In</x-ds::button>
                    <x-ds::button>Out</x-ds::button>
                </x-ds::button-group>
                <x-ds::button-group label="Deploy" variant="danger">
                    <x-ds::button>Roll back</x-ds::button>
                    <x-ds::button variant="secondary" tone="danger">Pause</x-ds::button>
                </x-ds::button-group>
                <x-ds::button-group label="Save options">
                    <x-ds::button>Save</x-ds::button>
                    <x-ds::dropdown>
                        <x-slot:trigger>
                            <x-ds::button iconOnly aria-label="More save options"><x-ds::icon name="chevron-down" /></x-ds::button>
                        </x-slot:trigger>
                        <x-ds::dropdown-item href="/draft">Save as draft</x-ds::dropdown-item>
                    </x-ds::dropdown>
                </x-ds::button-group>
                BLADE,

            'toolbar/all' => <<<'BLADE'
                <x-ds::toolbar label="Formatting">
                    <x-ds::toolbar-button icon="arrow-uturn-left" label="Undo" :iconOnly="true" :tooltip="true" />
                    <x-ds::toolbar-button icon="arrow-uturn-right" label="Redo" :iconOnly="true" :disabled="true" />
                    <x-ds::toolbar-separator />
                    <x-ds::toolbar-button icon="star" label="Star" :pressed="true" tooltip="Starred" />
                    <x-ds::toolbar-button label="Share" href="/share" />
                    <x-ds::toolbar-button label="Archived" href="/archive" :disabled="true" />
                </x-ds::toolbar>
                <x-ds::toolbar label="Canvas tools" variant="floating" size="sm" orientation="vertical">
                    <x-ds::toolbar-button icon="hand-raised" label="Pan" :iconOnly="true" :pressed="false" />
                    <x-ds::toolbar-separator />
                    <x-ds::toolbar-button icon="pencil" label="Draw" />
                </x-ds::toolbar>
                BLADE,

            'toggle-group/all' => <<<'BLADE'
                <x-ds::toggle-group label="Alignment" name="align">
                    <x-ds::toggle value="left" label="Left" icon="bars-3-bottom-left" :pressed="true" />
                    <x-ds::toggle value="center" label="Center" icon="bars-3" :iconOnly="true" :tooltip="true" />
                    <x-ds::toggle value="justify" label="Justify" :disabled="true" />
                </x-ds::toggle-group>
                <x-ds::toggle-group label="Text style" type="multiple" name="marks" size="sm" wire:model.live="marks">
                    <x-ds::toggle value="bold" label="Bold" icon="bold" :iconOnly="true" :pressed="true" />
                    <x-ds::toggle value="italic" label="Italic" icon="italic" :iconOnly="true" />
                </x-ds::toggle-group>
                <x-ds::toggle-group label="Filters" type="multiple" x-model="filters">
                    <x-ds::toggle value="mine" label="Mine" />
                </x-ds::toggle-group>
                <x-ds::toolbar label="Editor" size="sm">
                    <x-ds::toggle-group label="Marks" type="multiple">
                        <x-ds::toggle value="bold" label="Bold" />
                    </x-ds::toggle-group>
                </x-ds::toolbar>
                BLADE,

            'number-field/all' => <<<'BLADE'
                <x-ds::number-field name="seats" label="Seats" :value="3" :min="1" :max="10" help="Up to ten on this plan." />
                <x-ds::number-field name="seats" label="Seats" :value="1" :min="1" :max="10" />
                <x-ds::number-field name="seats" label="Seats" :value="10" :min="1" :max="10" error="This plan has ten seats." />
                <x-ds::number-field name="qty" label="Quantity" :value="2" :min="0" size="sm" />
                <x-ds::number-field name="weight" label="Weight (kg)" :value="1.5" :min="0" :step="0.5" />
                <x-ds::number-field name="offset" label="Offset" :value="-2" :min="-10" :max="10" step="any" />
                <x-ds::number-field name="seats" label="Locked" :value="3" :disabled="true" />
                <x-ds::number-field name="n" aria-label="Count" />
                BLADE,

            'panel/all' => <<<'BLADE'
                <x-ds::panel title="Recent" action="View all" actionHref="/all">
                    <x-ds::panel-row>A row</x-ds::panel-row>
                    <x-ds::panel-row>Another row</x-ds::panel-row>
                </x-ds::panel>
                <x-ds::panel title="Feature" subtitle="With a tile" icon="briefcase" iconTone="accent" body="plain">
                    Free-form content.
                </x-ds::panel>
                <x-ds::panel title="Warn" icon="exclamation-triangle" iconTone="warning" body="plain">Body</x-ds::panel>
                <x-ds::panel title="Good" icon="check-circle" iconTone="success" body="plain">Body</x-ds::panel>
                <x-ds::panel title="Bad" icon="x-circle" iconTone="danger" body="plain">Body</x-ds::panel>
                <x-ds::panel title="Plain" icon="cog" iconTone="neutral" body="plain">Body</x-ds::panel>
                BLADE,

            'stat-tile/all' => <<<'BLADE'
                <x-ds::stat-tile href="/revenue" label="Revenue" value="12400" :delta="12" />
                <x-ds::stat-tile label="Churn" value="2.1" :delta="-4" caption="vs last month" />
                <x-ds::stat-tile label="Open" value="18" />
                <x-ds::stat-tile label="Flat" value="7" :delta="0" />
                BLADE,

            /*
             * No `width` key here, deliberately. A column's width is a class
             * string the CONSUMER supplies, and it works in their app precisely
             * because they wrote it in their own scanned views. It has no rule in
             * a stylesheet compiled from THIS package alone — so using one here
             * would fail the class check for a reason that is not a bug. See
             * docs/components/table.md.
             */
            'table/all' => <<<'BLADE'
                <x-ds::table :columns="[
                    'Report',
                    ['label' => 'Status'],
                    ['label' => 'Total', 'align' => 'right'],
                ]">
                    <x-ds::table-row>
                        <x-ds::table-cell>Q3 revenue</x-ds::table-cell>
                        <x-ds::table-cell :nowrap="true"><x-ds::badge tone="success">Ready</x-ds::badge></x-ds::table-cell>
                        <x-ds::table-cell align="right">£1,200</x-ds::table-cell>
                    </x-ds::table-row>
                    <x-ds::table-row>
                        <x-ds::table-cell>Churn by cohort</x-ds::table-cell>
                        <x-ds::table-cell align="center">—</x-ds::table-cell>
                        <x-ds::table-cell align="right">—</x-ds::table-cell>
                    </x-ds::table-row>
                </x-ds::table>
                BLADE,

            /*
             * Sortable headers: a link per sortable column, the sorted one
             * with aria-sort and its arrow, a right-aligned one with the
             * arrow inside; and the Livewire form, buttons with wire:click.
             */
            'table/sticky-loading' => <<<'BLADE'
                <x-ds::table label="Customers" :stickyHead="true" :stickyFirst="true" class="max-h-96" :columns="['Name', 'Plan']">
                    <x-ds::table-row><x-ds::table-cell :rowHeader="true">Acme Corp</x-ds::table-cell><x-ds::table-cell>Team</x-ds::table-cell></x-ds::table-row>
                    <x-ds::table-row><x-ds::table-cell :rowHeader="true" align="right" :nowrap="true" class="tabular-nums" data-x="1">Globex</x-ds::table-cell><x-ds::table-cell>Pro</x-ds::table-cell></x-ds::table-row>
                </x-ds::table>
                <x-ds::table :loading="true" :loadingRows="2" selectable :columns="['Name', 'Plan']" loadingLabel="Chargement">
                    <x-ds::table-row value="1"><x-ds::table-cell>Not drawn</x-ds::table-cell></x-ds::table-row>
                </x-ds::table>
                BLADE,
            'table/head-bodies' => <<<'BLADE'
                <x-ds::table label="Permissions">
                    <x-slot:head class="text-meta"><tr><th scope="col">Permission</th><th scope="col">Editors</th></tr></x-slot:head>
                    <tbody><tr><th scope="rowgroup" colspan="2">Projects</th></tr><tr><th scope="row">Create</th><td>Yes</td></tr></tbody>
                    <tbody><tr><th scope="rowgroup" colspan="2">Billing</th></tr><tr><th scope="row">Refund</th><td>No</td></tr></tbody>
                </x-ds::table>
                BLADE,
            'table/sortable' => <<<'BLADE'
                <x-ds::table sort="total" direction="desc" sortUrl="/reports?sort={key}&direction={direction}" :columns="[
                    ['label' => 'Report', 'key' => 'name', 'sortable' => true],
                    'Status',
                    'total' => ['label' => 'Total', 'align' => 'right', 'sortable' => true],
                    // A width is the consumer's own class, which this
                    // package's CSS does not carry; the empty header is the
                    // point here.
                    ['label' => ''],
                ]">
                    <x-ds::table-row>
                        <x-ds::table-cell>Q3 revenue</x-ds::table-cell>
                        <x-ds::table-cell>Ready</x-ds::table-cell>
                        <x-ds::table-cell align="right">£1,200</x-ds::table-cell>
                        <x-ds::table-cell></x-ds::table-cell>
                    </x-ds::table-row>
                </x-ds::table>
                <x-ds::table sort="name" sortAction="sortBy('{key}')" :columns="[
                    ['label' => 'Report', 'key' => 'name', 'sortable' => true],
                    ['label' => 'Runs', 'key' => 'runs', 'align' => 'center', 'sortable' => true],
                ]">
                    <x-ds::table-row>
                        <x-ds::table-cell>Q3 revenue</x-ds::table-cell>
                        <x-ds::table-cell align="center">4</x-ds::table-cell>
                    </x-ds::table-row>
                </x-ds::table>
                BLADE,

            'nav-item/all' => <<<'BLADE'
                <x-ds::nav-item href="/" label="Dashboard" :active="true">
                    <x-slot:icon><x-ds::icon name="home" /></x-slot:icon>
                </x-ds::nav-item>
                <x-ds::nav-item href="/reports" label="Reports" badge="3">
                    <x-slot:icon><x-ds::icon name="chart-bar" /></x-slot:icon>
                </x-ds::nav-item>
                <x-ds::nav-item href="/team" label="Team" :chip="true" collapsedWhen="railCollapsed">
                    <x-slot:icon><x-ds::icon name="users" /></x-slot:icon>
                </x-ds::nav-item>
                BLADE,

            'sub-nav/all' => <<<'BLADE'
                <x-ds::sub-nav label="Reports">
                    <x-slot:icon><x-ds::icon name="chart-bar" /></x-slot:icon>
                    <x-ds::nav-item href="/reports/revenue" label="Revenue" />
                    <x-ds::nav-item href="/reports/churn" label="Churn" :active="true" />
                </x-ds::sub-nav>
                <x-ds::sub-nav label="Settings" :chip="true" collapsedWhen="railCollapsed">
                    <x-slot:icon><x-ds::icon name="cog" /></x-slot:icon>
                    <x-ds::nav-item href="/settings/profile" label="Profile" collapsedWhen="railCollapsed" />
                    <x-ds::nav-item href="/settings/billing" label="Billing" collapsedWhen="railCollapsed" />
                </x-ds::sub-nav>
                <x-ds::sub-nav label="Team" :open="true" href="/team">
                    <x-ds::nav-item href="/team/members" label="Members" />
                </x-ds::sub-nav>
                BLADE,

            'nav-item/collapsed' => <<<'BLADE'
                <x-ds::nav-item href="/" label="Dashboard" badge="3" collapsedWhen="railCollapsed" :collapsed="true">
                    <x-slot:icon><x-ds::icon name="home" /></x-slot:icon>
                </x-ds::nav-item>
                <x-ds::nav-item href="/static" label="Static" :collapsed="true">
                    <x-slot:icon><x-ds::icon name="home" /></x-slot:icon>
                </x-ds::nav-item>
                BLADE,

            'sub-nav/collapsed' => <<<'BLADE'
                <x-ds::sub-nav label="Settings" collapsedWhen="railCollapsed" :collapsed="true">
                    <x-slot:icon><x-ds::icon name="cog" /></x-slot:icon>
                    <x-ds::nav-item href="/settings/profile" label="Profile" collapsedWhen="railCollapsed" :collapsed="true" />
                </x-ds::sub-nav>
                BLADE,

            'sidebar/all' => <<<'BLADE'
                <x-ds::sidebar id="side" :collapsible="true" :collapsed="true" cookie="rail" menuLabel="Navigation" collapseLabel="Fold">
                    <x-slot:header>
                        <x-ds::team-switcher :teams="[['id' => 1, 'name' => 'Acme', 'meta' => 'Team plan'], ['id' => 2, 'name' => 'Globex']]" current="1" />
                    </x-slot:header>
                    <x-ds::nav-item href="/" label="Home" :active="true">
                        <x-slot:icon><x-ds::icon name="home" /></x-slot:icon>
                    </x-ds::nav-item>
                    <x-ds::sub-nav label="Reports">
                        <x-slot:icon><x-ds::icon name="chart-bar" /></x-slot:icon>
                        <x-ds::nav-item href="/reports/revenue" label="Revenue" />
                    </x-ds::sub-nav>
                    <x-slot:footer>
                        <x-ds::user-menu name="Ada Lovelace" email="ada@example.com" align="start" />
                    </x-slot:footer>
                </x-ds::sidebar>
                <x-ds::sidebar id="side-md" label="Account" drawerBelow="md" width="16rem" railWidth="4rem">
                    <x-ds::nav-item href="/profile" label="Profile" />
                </x-ds::sidebar>
                <x-ds::sidebar id="side-rail" :drawerBelow="false">
                    <x-ds::nav-item href="/a" label="A" />
                </x-ds::sidebar>
                <x-ds::sidebar id="side-sm" drawerBelow="sm"><x-ds::nav-item href="/b" label="B" /></x-ds::sidebar>
                <x-ds::sidebar id="side-xl" drawerBelow="xl"><x-ds::nav-item href="/c" label="C" /></x-ds::sidebar>
                BLADE,

            'sheet/all' => <<<'BLADE'
                <x-ds::sheet open="sheetOpen" title="More">
                    <x-ds::sheet-item href="/a" label="Projects" description="All of them">
                        <x-slot:icon><x-ds::icon name="document-text" size="5" /></x-slot:icon>
                    </x-ds::sheet-item>
                    <x-ds::sheet-item href="/b" label="Admin" tone="accent">
                        <x-slot:icon><x-ds::icon name="shield-check" size="5" /></x-slot:icon>
                    </x-ds::sheet-item>
                    <x-ds::sheet-item label="Sign out" tone="danger" as="button">
                        <x-slot:icon><x-ds::icon name="logout" size="5" /></x-slot:icon>
                    </x-ds::sheet-item>
                    <x-ds::sheet-item label="Soon" :disabled="true">
                        <x-slot:icon><x-ds::icon name="banknotes" size="5" /></x-slot:icon>
                    </x-ds::sheet-item>
                </x-ds::sheet>
                BLADE,

            'bottom-nav/all' => <<<'BLADE'
                <x-ds::bottom-nav>
                    <x-ds::bottom-nav-item href="/" label="Home" :active="true">
                        <x-slot:icon><x-ds::icon name="home" size="6" /></x-slot:icon>
                    </x-ds::bottom-nav-item>
                    <x-ds::bottom-nav-item href="/reports" label="Reports">
                        <x-slot:icon><x-ds::icon name="chart-bar" size="6" /></x-slot:icon>
                    </x-ds::bottom-nav-item>
                    <x-ds::bottom-nav-item label="More">
                        <x-slot:icon><x-ds::icon name="menu" size="6" /></x-slot:icon>
                    </x-ds::bottom-nav-item>
                </x-ds::bottom-nav>
                BLADE,

            // The count is capped by the component, so the specimens pass raw
            // numbers: 3 draws "3", 12 draws "9+", and 0, null and '' draw
            // nothing at all. A numeric string is a count; any other string is
            // drawn as given.
            'bottom-nav/badges' => <<<'BLADE'
                <x-ds::bottom-nav>
                    <x-ds::bottom-nav-item href="/inbox" label="Inbox" :badge="3" :active="true">
                        <x-slot:icon><x-ds::icon name="inbox" size="6" /></x-slot:icon>
                    </x-ds::bottom-nav-item>
                    <x-ds::bottom-nav-item href="/support" label="Support" :badge="12">
                        <x-slot:icon><x-ds::icon name="lifebuoy" size="6" /></x-slot:icon>
                    </x-ds::bottom-nav-item>
                    <x-ds::bottom-nav-item href="/orders" label="Orders" badge="7">
                        <x-slot:icon><x-ds::icon name="shopping-bag" size="6" /></x-slot:icon>
                    </x-ds::bottom-nav-item>
                    <x-ds::bottom-nav-item href="/changes" label="Changes" badge="new">
                        <x-slot:icon><x-ds::icon name="sparkles" size="6" /></x-slot:icon>
                    </x-ds::bottom-nav-item>
                    <x-ds::bottom-nav-item href="/zero" label="Zero" :badge="0">
                        <x-slot:icon><x-ds::icon name="home" size="6" /></x-slot:icon>
                    </x-ds::bottom-nav-item>
                    <x-ds::bottom-nav-item href="/none" label="None" :badge="null">
                        <x-slot:icon><x-ds::icon name="home" size="6" /></x-slot:icon>
                    </x-ds::bottom-nav-item>
                    <x-ds::bottom-nav-item label="Empty" badge="">
                        <x-slot:icon><x-ds::icon name="home" size="6" /></x-slot:icon>
                    </x-ds::bottom-nav-item>
                </x-ds::bottom-nav>
                BLADE,

            'modal/all' => <<<'BLADE'
                <x-ds::modal open="a" title="Small" description="With a description" size="sm">
                    Body
                    <x-slot:footer><x-ds::button size="sm">OK</x-ds::button></x-slot:footer>
                </x-ds::modal>
                <x-ds::modal open="b" title="Medium" size="md">Body</x-ds::modal>
                <x-ds::modal open="c" title="Large" size="lg">Body</x-ds::modal>
                <x-ds::modal open="d" title="Extra" size="xl">Body</x-ds::modal>
                <x-ds::modal open="g" title="Wider" size="2xl">Body</x-ds::modal>
                <x-ds::modal open="h" title="Wider still" size="3xl">Body</x-ds::modal>
                <x-ds::modal open="i" title="Widest" size="4xl">Body</x-ds::modal>
                {{-- `full` is an ARBITRARY value on both this and the drawer, and an
                     arbitrary value with a stray space compiles to nothing at all
                     — so both are in the specimens where the class check sees them. --}}
                <x-ds::modal open="j" title="Near full screen" size="full">Body</x-ds::modal>
                <x-ds::modal open="e" title="Locked" :dismissible="false">Body</x-ds::modal>
                <x-ds::modal open="f">Untitled body only</x-ds::modal>
                BLADE,

            'avatar/all' => <<<'BLADE'
                <x-ds::avatar name="Ada Lovelace" size="xs" />
                <x-ds::avatar name="Ada Lovelace" size="sm" />
                <x-ds::avatar name="Ada Lovelace" size="md" />
                <x-ds::avatar name="Ada Lovelace" size="lg" />
                <x-ds::avatar name="Acme Ltd" :square="true" />
                <x-ds::avatar name="Ada Lovelace" src="/ada.jpg" />
                <x-ds::avatar name="Ada Lovelace" :decorative="true" />
                <x-ds::avatar />
                BLADE,

            // Apart from avatar/all, whose rendering ButtonUnchangedTest holds.
            'avatar/xl' => <<<'BLADE'
                <x-ds::avatar name="Ada Lovelace" size="xl" />
                <x-ds::avatar name="Acme Ltd" :square="true" size="xl" src="/acme.png" />
                BLADE,

            'avatar-group/all' => <<<'BLADE'
                @php
                    $people = [
                        ['name' => 'Ada Lovelace', 'src' => '/ada.jpg'],
                        ['name' => 'Grace Hopper'],
                        ['name' => 'Alan Turing'],
                        ['name' => 'Acme Ltd', 'square' => true],
                    ];
                @endphp
                <x-ds::avatar-group :avatars="$people" label="Project members" />
                <x-ds::avatar-group :avatars="$people" :max="2" size="xs" />
                <x-ds::avatar-group :avatars="$people" :max="3" size="md" :total="12" href="/team" />
                <x-ds::avatar-group :avatars="array_slice($people, 0, 2)" size="lg" :total="40" />
                <x-ds::avatar-group :avatars="[]" :total="5" />
                BLADE,

            'progress/bar' => <<<'BLADE'
                <x-ds::progress label="Uploading" :value="42" />
                <x-ds::progress label="Uploading" :value="42" :showValue="true" size="sm" />
                <x-ds::progress label="Indexing" />
                <x-ds::progress label="Over" :value="140" tone="danger" :showValue="true" />
                <x-ds::progress label="Under" :value="-5" tone="success" />
                <x-ds::progress label="Files" :value="3" :max="12" :hideLabel="true">3 of 12 files</x-ds::progress>
                <x-ds::progress label="Accent" :value="10" tone="accent" />
                <x-ds::progress label="Warning" :value="90" tone="warning" />
                <span id="ext">Export</span>
                <x-ds::progress aria-labelledby="ext" :value="60" />
                BLADE,
            'progress/circle' => <<<'BLADE'
                <x-ds::progress label="Syncing" :value="64" variant="circle" :showValue="true" />
                <x-ds::progress label="Syncing" :value="64" variant="circle" size="sm" :showValue="true" tone="accent" />
                <x-ds::progress label="Waiting" variant="circle" size="sm" :hideLabel="true" />
                <x-ds::progress label="Waiting" variant="circle" tone="success" />
                <x-ds::progress label="Disk" :value="91" variant="circle" tone="warning" />
                <x-ds::progress label="Disk" :value="100" variant="circle" tone="danger" :hideLabel="true" />
                BLADE,

            'usage-meter/all' => <<<'BLADE'
                <x-ds::usage-meter label="AI credits" :used="12" :limit="50" unit="credits" />
                <x-ds::usage-meter label="AI credits" :used="42" :limit="50" unit="credits" />
                <x-ds::usage-meter label="Storage" :used="1200" :limit="1000" unit="MB" />
                <x-ds::usage-meter label="Seats" :used="10" :limit="10" />
                <x-ds::usage-meter label="Exports" :used="3" :limit="0" />
                <x-ds::usage-meter label="Builds" :used="30" :limit="40" :warnAt="50" :dangerAt="90" />
                @php
                    $storage = [
                        ['label' => 'Files', 'value' => 4.5, 'tone' => 'accent'],
                        ['label' => 'Backups', 'value' => 2, 'tone' => 'success'],
                        ['label' => 'Logs', 'value' => 1.25, 'tone' => 'warning'],
                        ['label' => 'Other', 'value' => 0.5],
                    ];
                    $overfull = [
                        ['label' => 'Files', 'value' => 9, 'tone' => 'accent'],
                        ['label' => 'Backups', 'value' => 3, 'tone' => 'danger'],
                    ];
                @endphp
                <x-ds::usage-meter label="Storage" :limit="10" unit="GB" :segments="$storage" />
                <x-ds::usage-meter label="Storage" :limit="10" unit="GB" :segments="$overfull" />
                BLADE,

            'stepper/horizontal' => <<<'BLADE'
                <x-ds::stepper label="Checkout progress">
                    <x-ds::step status="complete" title="Account" href="/checkout/account" />
                    <x-ds::step status="current" title="Plan" description="Pick what you need" />
                    <x-ds::step status="upcoming" title="Billing" href="/checkout/billing" />
                    <x-ds::step status="upcoming" title="Review" />
                </x-ds::stepper>
                <x-ds::stepper>
                    <x-ds::step status="complete" title="One" />
                    <x-ds::step status="error" title="Two" description="Card declined" />
                    <x-ds::step title="Three" />
                </x-ds::stepper>
                <x-ds::stepper>
                    <x-ds::step status="complete" title="One" />
                    <x-ds::step status="complete" title="Two" />
                </x-ds::stepper>
                BLADE,
            'stepper/vertical' => <<<'BLADE'
                <x-ds::stepper orientation="vertical" label="Setup">
                    <x-ds::step status="complete" title="Connect the repository" description="github.com/acme/api" href="/setup/repo" />
                    <x-ds::step status="error" title="Install the app" description="Permission was refused" />
                    <x-ds::step status="current" title="Configure" />
                    <x-ds::step status="upcoming" title="Deploy" />
                </x-ds::stepper>
                BLADE,

            'breadcrumb/all' => <<<'BLADE'
                <x-ds::breadcrumb>
                    <x-ds::breadcrumb-item href="/">Home</x-ds::breadcrumb-item>
                    <x-ds::breadcrumb-item href="/reports">Reports</x-ds::breadcrumb-item>
                    <x-ds::breadcrumb-item :current="true">Q3 revenue</x-ds::breadcrumb-item>
                </x-ds::breadcrumb>
                BLADE,

            'empty-state/all' => <<<'BLADE'
                <x-ds::empty-state title="No reports yet" description="Reports appear here once a project has run." icon="document-text">
                    <x-slot:action><x-ds::button size="sm">New report</x-ds::button></x-slot:action>
                </x-ds::empty-state>
                <x-ds::empty-state title="Nothing matched" description="Try a broader search." icon="magnifying-glass" tone="accent" />
                <x-ds::empty-state title="Import failed" icon="exclamation-circle" tone="danger" />
                <x-ds::empty-state title="Expiring soon" icon="exclamation-triangle" tone="warning" />
                <x-ds::empty-state title="All done" icon="check-circle" tone="success" />
                <x-ds::empty-state title="Bare" :bare="true" />
                BLADE,

            'skeleton/all' => <<<'BLADE'
                <x-ds::skeleton />
                <x-ds::skeleton variant="text" :lines="1" />
                <x-ds::skeleton variant="block" size="sm" />
                <x-ds::skeleton variant="block" size="md" />
                <x-ds::skeleton variant="block" size="lg" />
                <x-ds::skeleton variant="circle" size="sm" />
                <x-ds::skeleton variant="circle" size="md" />
                <x-ds::skeleton variant="circle" size="lg" />
                BLADE,
            'skeleton/shimmer' => <<<'BLADE'
                <x-ds::skeleton :shimmer="true" />
                <x-ds::skeleton variant="block" size="sm" :shimmer="true" />
                <x-ds::skeleton variant="circle" :shimmer="true" />
                BLADE,

            'checkbox/all' => <<<'BLADE'
                <x-ds::checkbox name="terms" label="I agree to the terms" />
                <x-ds::checkbox name="news" label="Email me updates" help="At most one a month." :checked="true" />
                <x-ds::checkbox name="all" label="Select all" :indeterminate="true" />
                <x-ds::checkbox name="bad" label="Required" error="You must agree to continue." />
                <x-ds::checkbox name="off" label="Not available" :disabled="true" />
                <x-ds::checkbox name="offon" label="Locked on" :disabled="true" :checked="true" />
                BLADE,

            // Slots for a label and help that hold a link; the box on the first line.
            'checkbox/slots' => <<<'BLADE'
                <x-ds::checkbox name="terms">
                    <x-slot:label>I agree to the <a href="/terms" class="underline">terms of service</a> and the privacy policy, which say how the data is kept</x-slot:label>
                    <x-slot:help>Read them <a href="/terms" class="underline">in full</a> first.</x-slot:help>
                </x-ds::checkbox>
                BLADE,

            // A group: legend, help, a box that sets the others, and an error.
            'checkbox-group/all' => <<<'BLADE'
                <x-ds::checkbox-group label="It can" help="Give it only what the script needs." all="Everything">
                    <x-ds::checkbox name="scopes[]" value="read" label="Read projects" :checked="true" />
                    <x-ds::checkbox name="scopes[]" value="write" label="Change projects" help="Includes archiving." />
                    <x-ds::checkbox name="scopes[]" value="delete" label="Delete projects" :disabled="true" />
                </x-ds::checkbox-group>
                <x-ds::checkbox-group label="Notify me about" error="Choose at least one." class="mt-4">
                    <x-ds::checkbox name="notify[]" value="mentions" label="Mentions" />
                    <x-ds::checkbox name="notify[]" value="replies" label="Replies" />
                </x-ds::checkbox-group>
                BLADE,

            // Hidden label: the select column of a table, header and rows.
            'checkbox/hidden-label' => <<<'BLADE'
                <x-ds::table>
                    <thead>
                        <tr>
                            <th scope="col" class="px-4 py-3">
                                <x-ds::checkbox name="all" label="Select all" :hideLabel="true" :indeterminate="true" />
                            </th>
                            <th scope="col" class="px-4 py-3 text-left">Report</th>
                        </tr>
                    </thead>
                    <x-ds::table-row>
                        <x-ds::table-cell><x-ds::checkbox name="ids[]" value="1" label="Select Q3 revenue" :hideLabel="true" :checked="true" /></x-ds::table-cell>
                        <x-ds::table-cell>Q3 revenue</x-ds::table-cell>
                    </x-ds::table-row>
                    <x-ds::table-row>
                        <x-ds::table-cell><x-ds::checkbox name="ids[]" value="2" label="Select Churn" :hideLabel="true" :disabled="true" /></x-ds::table-cell>
                        <x-ds::table-cell>Churn</x-ds::table-cell>
                    </x-ds::table-row>
                </x-ds::table>
                <x-ds::checkbox name="x" label="Hidden, with an error" :hideLabel="true" error="Pick at least one." />
                BLADE,

            'radio/all' => <<<'BLADE'
                <x-ds::radio-group label="Billing period" help="You can change this later.">
                    <x-ds::radio name="period" value="monthly" label="Monthly" :checked="true" />
                    <x-ds::radio name="period" value="yearly" label="Yearly" help="Two months free." />
                    <x-ds::radio name="period" value="none" label="Not now" :disabled="true" />
                </x-ds::radio-group>
                <x-ds::radio-group label="Plan" error="Choose a plan to continue.">
                    <x-ds::radio name="plan" value="free" label="Free" />
                </x-ds::radio-group>
                BLADE,

            'tabs/panels' => <<<'BLADE'
                <x-ds::tabs label="Report sections">
                    <x-ds::tab controls="p1" :active="true">Overview</x-ds::tab>
                    <x-ds::tab controls="p2" count="12">Open</x-ds::tab>
                    <x-ds::tab controls="p3" :disabled="true">Archived</x-ds::tab>
                </x-ds::tabs>
                <x-ds::tab-panel id="p1" :active="true">Overview content</x-ds::tab-panel>
                <x-ds::tab-panel id="p2">Open content</x-ds::tab-panel>
                BLADE,
            'tabs/navigation' => <<<'BLADE'
                <x-ds::tabs label="Account" :navigation="true">
                    <x-ds::tab href="/profile" :active="true">Profile</x-ds::tab>
                    <x-ds::tab href="/billing" count="3">Billing</x-ds::tab>
                </x-ds::tabs>
                BLADE,

            'drawer/all' => <<<'BLADE'
                <x-ds::drawer open="a" title="Filters" side="right" size="md">
                    Body
                    <x-slot:footer><x-ds::button size="sm">Apply</x-ds::button></x-slot:footer>
                </x-ds::drawer>
                <x-ds::drawer open="b" title="Navigation" side="left" size="sm">Body</x-ds::drawer>
                <x-ds::drawer open="c" title="Wide" size="lg" :dismissible="false">Body</x-ds::drawer>
                <x-ds::drawer open="d" title="Wider" size="xl">Body</x-ds::drawer>
                <x-ds::drawer open="e" title="Widest" size="2xl">Body</x-ds::drawer>
                {{-- `full` is the one size here built from an ARBITRARY value, and
                     an arbitrary value with a stray space compiles to nothing at
                     all — so it is in the specimens where the class check can see
                     it, not just in the map. --}}
                <x-ds::drawer open="f" title="Near full width" size="full">Body</x-ds::drawer>
                BLADE,

            'tooltip/all' => <<<'BLADE'
                <x-ds::tooltip text="Delete this report" placement="top">
                    <x-ds::button size="sm" iconOnly aria-label="Delete">
                        <x-ds::icon name="trash" size="4" />
                    </x-ds::button>
                </x-ds::tooltip>
                <x-ds::tooltip text="Below" placement="bottom"><x-ds::button size="sm">B</x-ds::button></x-ds::tooltip>
                <x-ds::tooltip text="Left" placement="left"><x-ds::button size="sm">L</x-ds::button></x-ds::tooltip>
                <x-ds::tooltip text="Right" placement="right"><x-ds::button size="sm">R</x-ds::button></x-ds::tooltip>
                BLADE,

            'toast/all' => <<<'BLADE'
                <x-ds::toast-region position="bottom-right">
                    <x-ds::toast tone="success" title="Report exported" dismiss="show = false">
                        The CSV is in your downloads.
                    </x-ds::toast>
                    <x-ds::toast tone="danger" title="Export failed">Try a smaller range.</x-ds::toast>
                    <x-ds::toast tone="warning" title="Nearly full">92% of your quota.</x-ds::toast>
                    <x-ds::toast tone="accent" title="New version">Reload to update.</x-ds::toast>
                    <x-ds::toast>Saved.</x-ds::toast>
                    <x-ds::toast tone="success" title="With an action">
                        Report archived.
                        <x-slot:action><x-ds::button variant="ghost" size="sm">Undo</x-ds::button></x-slot:action>
                    </x-ds::toast>
                </x-ds::toast-region>
                <x-ds::toast-region position="top-right" />
                <x-ds::toast-region position="top-center" />
                <x-ds::toast-region position="bottom-center" />
                BLADE,

            'toast/undo' => <<<'BLADE'
                <x-ds::toast-region position="bottom-center">
                    <x-ds::toast icon="archive-box" :duration="8000" actionLabel="Undo" shortcut="mod+z"
                        dismiss="toasts = toasts.filter(t => t.id !== item.id)"
                        x-on:action="restore(item.id)" x-on:timeout="purge(item.id)">
                        Message archived.
                    </x-ds::toast>
                    <x-ds::toast tone="danger" :duration="2000" actionLabel="Undo">Floored to five seconds.</x-ds::toast>
                    <x-ds::toast tone="success" :duration="3000">Saved, gone in three seconds.</x-ds::toast>
                    <x-ds::toast actionLabel="Retry">An action with no timer.</x-ds::toast>
                    <x-ds::toast :duration="6000" shortcut="mod+z">
                        A slot action with a shortcut hint.
                        <x-slot:action><x-ds::button variant="ghost" size="sm">Undo</x-ds::button></x-slot:action>
                    </x-ds::toast>
                </x-ds::toast-region>
                BLADE,

            'shimmer/all' => <<<'BLADE'
                <x-ds::shimmer>Thinking…</x-ds::shimmer>
                <x-ds::shimmer as="p" class="text-body">Generating a summary…</x-ds::shimmer>
                <div role="status"><x-ds::shimmer as="strong">Searching</x-ds::shimmer></div>
                <x-ds::shimmer as="marquee">Unknown element falls back to a span</x-ds::shimmer>
                BLADE,

            'loader/all' => <<<'BLADE'
                <x-ds::loader />
                <x-ds::loader variant="dots" size="sm" tone="accent" />
                <x-ds::loader variant="bars" size="lg" tone="success" label="Uploading" />
                <x-ds::loader variant="pulse" tone="warning" />
                <x-ds::loader variant="morph" size="lg" tone="danger" label="Rebuilding" />
                <x-ds::loader variant="nope" size="xl" tone="nope" />
                BLADE,

            'skeleton-swap/all' => <<<'BLADE'
                <x-ds::skeleton-swap>
                    <x-slot:placeholder><x-ds::skeleton :lines="2" :shimmer="true" /></x-slot:placeholder>
                    <p>The report.</p>
                </x-ds::skeleton-swap>
                <x-ds::skeleton-swap :loaded="true">Already here.</x-ds::skeleton-swap>
                <x-ds::skeleton-swap event="report-ready" class="max-w-md">Arrives on an event.</x-ds::skeleton-swap>
                <x-ds::skeleton-swap wire:loading.attr="aria-busy" :loaded="true">Livewire's loading state.</x-ds::skeleton-swap>
                BLADE,

            'trial-banner/bar' => <<<'BLADE'
                <x-ds::trial-banner :daysLeft="9" href="/billing" dismissKey="trial-1" />
                <x-ds::trial-banner :daysLeft="3" :total="30" href="/billing">Keep your projects.</x-ds::trial-banner>
                <x-ds::trial-banner :daysLeft="1" href="/billing" />
                <x-ds::trial-banner :daysLeft="0" href="/billing" actionLabel="Choose a plan" />
                <x-ds::trial-banner :daysLeft="-1" href="/billing" expiredMessage="Your trial is over." />
                <x-ds::trial-banner endsAt="2001-01-01 00:00:00" />
                BLADE,
            'trial-banner/card' => <<<'BLADE'
                <x-ds::trial-banner variant="card" :daysLeft="12" href="/billing" />
                <x-ds::trial-banner variant="card" :daysLeft="2" href="/billing" dismissKey="trial-card">Upgrade to keep your projects.</x-ds::trial-banner>
                <x-ds::trial-banner variant="card" :daysLeft="0" href="/billing" />
                <x-ds::trial-banner variant="card" endsAt="2001-01-01" href="/billing" message="Ends in :count days" />
                BLADE,

            'upgrade-prompt/all' => <<<'BLADE'
                <x-ds::upgrade-prompt label="AI credits" :used="42" :limit="50" unit="credits" plan="Pro" href="/upgrade"
                    secondaryHref="/plans" :benefits="['2,000 credits a month', 'Priority support']" :dismissible="true">
                    Pro gives you room to grow.
                </x-ds::upgrade-prompt>
                <x-ds::upgrade-prompt variant="inline" label="Seats" :used="10" :limit="10" href="/upgrade" />
                <x-ds::upgrade-prompt variant="card" label="Storage" :used="1200" :limit="1000" unit="MB" plan="Team" href="/upgrade" icon="circle-stack" />
                <x-ds::upgrade-prompt variant="gate" label="Reports" :used="3" :limit="3" plan="Pro" href="/upgrade" :dismissible="true" />
                <x-ds::upgrade-prompt variant="gate" label="Exports" :used="5" :limit="5" href="/upgrade">
                    <x-slot:placeholder><x-ds::skeleton variant="block" size="lg" /></x-slot:placeholder>
                    Exports are on Pro.
                </x-ds::upgrade-prompt>
                BLADE,

            'checklist/all' => <<<'BLADE'
                <x-ds::checklist title="Get set up">
                    <x-ds::checklist-item label="Create your account" :done="true" />
                    <x-ds::checklist-item label="Invite your team" description="They get an email." href="/team" :done="true" actionLabel="Invite more" />
                    <x-ds::checklist-item label="Connect your domain" description="Point a CNAME at us." href="/domains" />
                    <x-ds::checklist-item label="Add a payment method" description="Needed before the trial ends." href="/billing" />
                    <x-ds::checklist-item label="Install the app" description="iOS and Android." href="/apps" :optional="true" />
                </x-ds::checklist>
                <x-ds::checklist title="Launch" :collapsible="true" :open="false" progressText=":done/:total">
                    <x-ds::checklist-item label="Write the post" />
                    <x-ds::checklist-item label="Pick a date" description="Any weekday." :current="true">
                        <x-slot:action><x-ds::button size="sm" variant="secondary">Choose</x-ds::button></x-slot:action>
                    </x-ds::checklist-item>
                    <x-ds::checklist-item label="Tell people" :optional="true" :done="true" />
                </x-ds::checklist>
                <x-ds::checklist title="All done" dismissKey="setup-done" completeText="Nothing left to do.">
                    <x-ds::checklist-item label="One" :done="true" />
                    <x-ds::checklist-item label="Two" :done="true" description="Done long ago." />
                </x-ds::checklist>
                <x-ds::checklist title="With a completion slot">
                    <x-slot:completion>Your workspace is ready. <a href="/tour">Take the tour</a></x-slot:completion>
                    <x-ds::checklist-item label="Only" :done="true" />
                </x-ds::checklist>
                <x-ds::checklist title="Empty" />
                BLADE,

            'select/all' => <<<'BLADE'
                <x-ds::select
                    name="plan"
                    label="Plan"
                    :options="['free' => 'Free', 'pro' => 'Pro', 'team' => 'Team']"
                    value="pro"
                    help="You can change this later."
                />
                <x-ds::select name="empty" label="Region" :options="['eu' => 'Europe']" placeholder="Choose a region…" />
                <x-ds::select name="bad" label="Currency" :options="['gbp' => 'GBP']" error="Pick a currency." />
                <x-ds::select name="off" label="Locked" :options="['a' => 'A']" value="a" :disabled="true" />
                BLADE,

            // Batch 30B: help and error on the controls that had neither.
            'switch/messages' => <<<'BLADE'
                <div class="flex max-w-md flex-col gap-4">
                    <x-ds::switch name="digest" label="Weekly digest" error="Turn this on to get the report." />
                    <x-ds::toggle-group name="align" label="Alignment" :hideLabel="false" help="Applies to the whole document.">
                        <x-ds::toggle value="left" label="Left" icon="bars-3-bottom-left" :pressed="true" />
                        <x-ds::toggle value="right" label="Right" icon="bars-3-bottom-right" />
                    </x-ds::toggle-group>
                    <x-ds::segmented-control name="period" label="Billed" error="Choose how often to pay.">
                        <x-ds::segment value="month">Monthly</x-ds::segment>
                        <x-ds::segment value="year">Yearly</x-ds::segment>
                    </x-ds::segmented-control>
                    <x-ds::chip-group name="channels" label="Notify me by" :multiple="true" help="Pick any.">
                        <x-ds::chip value="email" :checked="true">Email</x-ds::chip>
                        <x-ds::chip value="sms">SMS</x-ds::chip>
                    </x-ds::chip-group>
                    <x-ds::sortable-list name="order[]" label="Priority" :hideLabel="false" help="First is shown first.">
                        <x-ds::sortable-item value="1">Bugs</x-ds::sortable-item>
                        <x-ds::sortable-item value="2">Features</x-ds::sortable-item>
                    </x-ds::sortable-list>
                    <x-ds::inline-edit name="title" label="Title" value="Q3 roadmap" :hideLabel="false" help="Shown on the board." />
                    <x-ds::calendar name="day" label="Delivery day" today="2026-03-10" month="2026-03" error="We do not deliver on Sundays." />
                    <x-ds::date-picker name="updated" label="Updated" :hideLabel="true" placeholder="Any time" class="w-64" />
                </div>
                BLADE,

            'switch/all' => <<<'BLADE'
                <x-ds::switch name="notify" label="Email notifications" help="At most one a month." />
                <x-ds::switch name="beta" label="Beta features" :checked="true" />
                <x-ds::switch name="locked" label="Not on this plan" :disabled="true" />
                <x-ds::switch name="nopost" label="Bound elsewhere" :submitUnchecked="false" />
                BLADE,

            'accordion/all' => <<<'BLADE'
                <x-ds::accordion open="billing">
                    <x-ds::accordion-item title="Billing" name="billing">Card ending 4242.</x-ds::accordion-item>
                    <x-ds::accordion-item title="Security" name="security">Two-factor is on.</x-ds::accordion-item>
                    <x-ds::accordion-item title="Notifications" name="notifications" as="h2">Weekly digest.</x-ds::accordion-item>
                </x-ds::accordion>
                <x-ds::accordion :multiple="true" :open="['a', 'b']">
                    <x-ds::accordion-item title="First" name="a">One.</x-ds::accordion-item>
                    <x-ds::accordion-item title="Second" name="b">Two.</x-ds::accordion-item>
                    <x-ds::accordion-item title="Third" name="c">Three.</x-ds::accordion-item>
                </x-ds::accordion>
                BLADE,

            'combobox/all' => <<<'BLADE'
                <x-ds::combobox
                    name="country"
                    label="Country"
                    :options="['gb' => 'United Kingdom', 'ie' => 'Ireland', 'fr' => 'France']"
                    value="gb"
                    help="Start typing to filter."
                />
                <x-ds::combobox
                    name="tags"
                    label="Tags"
                    :options="['a' => 'Accessibility', 'b' => 'Billing', 'c' => 'Compliance']"
                    :value="['a', 'c']"
                    :multiple="true"
                />
                <x-ds::combobox name="bad" label="Owner" :options="['x' => 'X']" error="Pick an owner." />
                <x-ds::combobox name="off" label="Locked" :options="['x' => 'X']" value="x" :disabled="true" />
                BLADE,

            'file-upload/all' => <<<'BLADE'
                <x-ds::file-upload name="avatar" label="Profile photo" accept="image/*" :maxSize="2097152" />
                <x-ds::file-upload name="attachments[]" label="Attachments" :multiple="true" help="Anything the reviewer should see." />
                <x-ds::file-upload name="bad" label="Contract" error="A contract is required." />
                <x-ds::file-upload name="off" label="Locked" :disabled="true" />
                <x-ds::file-upload name="plain" label="No previews" :preview="false" />
                BLADE,

            'avatar-upload/all' => <<<'BLADE'
                <x-ds::avatar-upload name="photo" alt="Ada Lovelace" :maxSize="2097152" help="JPEG, PNG or WebP, up to 2 MB." />
                <x-ds::avatar-upload name="logo" label="Logo" alt="Acme Ltd" shape="square" src="/acme.png" accept="image/png,.svg" outputType="image/png" :outputSize="256" size="lg" :rotate="false" />
                <x-ds::avatar-upload name="avatar" alt="Grace Hopper" src="/grace.jpg" :uploading="true" :progress="40" removeName="avatar_clear" wire:model="avatar" />
                <x-ds::avatar-upload name="bad" alt="Ada Lovelace" error="The photo must be an image." :removable="false" />
                <x-ds::avatar-upload name="off" alt="Ada Lovelace" src="/ada.jpg" :disabled="true" />
                BLADE,

            'date-picker/all' => <<<'BLADE'
                <x-ds::date-picker name="due" label="Due date" value="2026-09-30" help="Anything after today." />
                <x-ds::date-picker name="period" label="Reporting period" :range="true" :value="['2026-07-01', '2026-09-30']" />
                <x-ds::date-picker name="bounded" label="Within the year" min="2026-01-01" max="2026-12-31" />
                <x-ds::date-picker name="sunday" label="Week starts Sunday" :weekStartsOn="0" />
                <x-ds::date-picker name="bad" label="Start" error="Pick a start date." />
                <x-ds::date-picker name="off" label="Locked" :disabled="true" />
                BLADE,

            'date-picker/options' => <<<'BLADE'
                <x-ds::date-picker name="period" label="Reporting period" :range="true" :months="2" :presets="true" today="2026-09-14" :value="['2026-09-08', '2026-09-14']" />
                <x-ds::date-picker name="stay" label="Stay" :range="true" :minDays="2" :maxDays="14" :confirm="true" today="2026-09-14" error="Choose your nights." />
                <x-ds::date-picker name="quarter" label="Quarter" :range="true" :presets="['Q3' => ['2026-07-01', '2026-09-30'], 'Q4' => ['2026-10-01', '2026-12-31']]" today="2026-09-14" :weekStartsOn="0" min="2026-01-01" />
                <x-ds::date-picker name="due" label="Due" :confirm="true" value="2026-09-30" help="Applied, not picked." :disabled="true" />
                BLADE,

            'calendar/all' => <<<'BLADE'
                <x-ds::calendar name="day" label="Delivery day" value="2026-09-10" today="2026-09-14" min="2026-09-02" :disabledDays="[0, 6]" :events="['2026-09-03' => 'success', '2026-09-04' => 3, '2026-09-10' => 'danger']" />
                <x-ds::calendar name="stay" aria-label="Stay" :range="true" :months="2" :value="['2026-09-20', '2026-09-08']" today="2026-09-14" :showOutsideDays="true" :showWeekNumbers="true" size="sm" :disabledDates="['2026-09-25']" />
                <x-ds::calendar name="days" aria-label="Days off" :multiple="true" :value="['2026-09-01', '2026-09-15']" :months="3" today="2026-09-14" :jump="false" size="lg" locale="de" />
                <x-ds::calendar aria-label="Bookings" month="2027-02" :weekStartsOn="0" :today="false" :events="['2027-02-14' => 'accent', '2027-02-15' => 12, '2027-02-16' => 'neutral', '2027-02-17' => 'warning']" wire:model.live="day" />
                BLADE,

            'dropdown/all' => <<<'BLADE'
                <x-ds::dropdown placement="bottom-end">
                    <x-slot:trigger><x-ds::button size="sm">Actions</x-ds::button></x-slot:trigger>
                    <x-ds::dropdown-item icon="pencil-square" href="/edit">Edit</x-ds::dropdown-item>
                    <x-ds::dropdown-item icon="archive-box" :disabled="true">Archive</x-ds::dropdown-item>
                    <x-ds::dropdown-item icon="trash" tone="danger" as="button">Delete</x-ds::dropdown-item>
                </x-ds::dropdown>
                <x-ds::dropdown open="menuOpen" placement="bottom-start">
                    <x-slot:trigger><x-ds::button size="sm">Start</x-ds::button></x-slot:trigger>
                    <x-ds::dropdown-item href="/a">A</x-ds::dropdown-item>
                </x-ds::dropdown>
                <x-ds::dropdown placement="top-start">
                    <x-slot:trigger><x-ds::button size="sm">Up</x-ds::button></x-slot:trigger>
                    <x-ds::dropdown-item href="/a">A</x-ds::dropdown-item>
                </x-ds::dropdown>
                <x-ds::dropdown placement="top-end">
                    <x-slot:trigger><x-ds::button size="sm">Up end</x-ds::button></x-slot:trigger>
                    <x-ds::dropdown-item href="/a">A</x-ds::dropdown-item>
                </x-ds::dropdown>
                BLADE,

            /*
             * Every placement once, so each fallback position class is
             * rendered and checked; every width; both ways of naming it;
             * host-owned state; not dismissible.
             */
            'popover/all' => <<<'BLADE'
                <x-ds::popover label="Filters">
                    <x-slot:trigger><x-ds::button size="sm">Filters</x-ds::button></x-slot:trigger>
                    <x-ds::checkbox name="failed" label="Only failed runs" />
                </x-ds::popover>
                <x-ds::popover labelledby="share-title" open="shareOpen" placement="bottom-end" width="lg">
                    <x-slot:trigger><x-ds::button size="sm">Share</x-ds::button></x-slot:trigger>
                    <h3 id="share-title">Share this report</h3>
                </x-ds::popover>
                <x-ds::popover label="Note" width="sm" :dismissible="false" placement="bottom">
                    <x-slot:trigger><x-ds::button size="sm">Note</x-ds::button></x-slot:trigger>
                    Body
                </x-ds::popover>
                <x-ds::popover label="Named" id="named-panel" placement="top-start"><x-slot:trigger><button type="button">T</button></x-slot:trigger> Body </x-ds::popover>
                <x-ds::popover label="t" placement="top"><x-slot:trigger><button type="button">T</button></x-slot:trigger> Body </x-ds::popover>
                <x-ds::popover label="t" placement="top-end"><x-slot:trigger><button type="button">T</button></x-slot:trigger> Body </x-ds::popover>
                <x-ds::popover label="t" placement="left-start"><x-slot:trigger><button type="button">T</button></x-slot:trigger> Body </x-ds::popover>
                <x-ds::popover label="t" placement="left"><x-slot:trigger><button type="button">T</button></x-slot:trigger> Body </x-ds::popover>
                <x-ds::popover label="t" placement="left-end"><x-slot:trigger><button type="button">T</button></x-slot:trigger> Body </x-ds::popover>
                <x-ds::popover label="t" placement="right-start"><x-slot:trigger><button type="button">T</button></x-slot:trigger> Body </x-ds::popover>
                <x-ds::popover label="t" placement="right"><x-slot:trigger><button type="button">T</button></x-slot:trigger> Body </x-ds::popover>
                <x-ds::popover label="t" placement="right-end"><x-slot:trigger><button type="button">T</button></x-slot:trigger> Body </x-ds::popover>
                BLADE,

            'hover-card/all' => <<<'BLADE'
                <p>
                    Assigned to
                    <x-ds::hover-card>
                        <x-slot:trigger><a href="/people/ada">Ada Lovelace</a></x-slot:trigger>
                        <span class="block font-medium text-fg">Ada Lovelace</span>
                        <span class="block text-meta text-fg-muted">Analyst, Engines team</span>
                        <a href="/people/ada" class="mt-2 block text-meta">View profile</a>
                    </x-ds::hover-card>
                    since Monday.
                </p>
                <x-ds::hover-card placement="top" width="sm">
                    <x-slot:trigger><a href="/r/42">Q3 revenue</a></x-slot:trigger>
                    Ready, £12,400
                </x-ds::hover-card>
                <x-ds::hover-card placement="right-end" width="lg" id="hc-named">
                    <x-slot:trigger><a href="/r/43">Churn</a></x-slot:trigger>
                    Running
                </x-ds::hover-card>
                BLADE,

            'context-menu/all' => <<<'BLADE'
                <x-ds::context-menu label="Report actions" class="rounded-panel border border-border p-4">
                    <p>Q3 revenue</p>
                    <x-slot:menu>
                        <x-ds::dropdown-item icon="pencil-square" href="/edit">Edit</x-ds::dropdown-item>
                        <x-ds::dropdown-item icon="archive-box" :disabled="true">Archive</x-ds::dropdown-item>
                        <x-ds::dropdown-item icon="trash" tone="danger" as="button">Delete</x-ds::dropdown-item>
                    </x-slot:menu>
                </x-ds::context-menu>
                <x-ds::context-menu :native="false">
                    <a href="/r/1">A link</a>
                    <x-slot:menu><x-ds::dropdown-item as="button">One</x-ds::dropdown-item></x-slot:menu>
                </x-ds::context-menu>
                <x-ds::context-menu>Empty menu</x-ds::context-menu>
                BLADE,

            'theme-switcher/all' => <<<'BLADE'
                <x-ds::theme-switcher />
                <x-ds::theme-switcher variant="button" />
                <x-ds::theme-switcher variant="button" size="sm" label="Appearance" storageKey="app-theme" />
                <x-ds::theme-switcher size="lg" :hideLabel="true" name="theme" :transition="false" />
                <x-ds::theme-switcher variant="nonsense" size="huge" />
                BLADE,

            'announcement-bar/all' => <<<'BLADE'
                <x-ds::announcement-bar>Scheduled maintenance on Saturday.</x-ds::announcement-bar>
                <x-ds::announcement-bar tone="accent" icon="sparkles" href="/changelog" actionLabel="See what changed">Exports are here.</x-ds::announcement-bar>
                <x-ds::announcement-bar tone="success" :dismissible="true" sticky>All systems normal.</x-ds::announcement-bar>
                <x-ds::announcement-bar tone="warning" dismissKey="trial-ends" nonce="abc123" label="Trial">
                    Your trial ends in 3 days.
                    <x-slot:action><x-ds::button size="sm" variant="secondary" data-ds-dismiss>Got it</x-ds::button></x-slot:action>
                </x-ds::announcement-bar>
                <x-ds::announcement-bar tone="danger" :urgent="true" :icon="false">Payments are failing.</x-ds::announcement-bar>
                <x-ds::announcement-bar tone="nonsense" :urgent="true">Unknown tone, urgent ignored.</x-ds::announcement-bar>
                BLADE,

            'confirm-button/all' => <<<'BLADE'
                <x-ds::confirm-button />
                <x-ds::confirm-button label="Remove" question="Remove this member?" confirmLabel="Yes, remove" cancelLabel="Keep" variant="ghost" size="sm" />
                <x-ds::confirm-button variant="secondary" size="lg" :timeout="0" :loading="true" type="button" wire:click="delete(4)" class="ml-auto" />
                <x-ds::confirm-button variant="primary" :timeout="2.5" name="intent" value="archive" label="Archive" />
                <x-ds::confirm-button variant="nonsense" size="huge" type="nonsense" />
                BLADE,

            'hold-button/all' => <<<'BLADE'
                <x-ds::hold-button />
                <x-ds::hold-button label="Hold to delete" armedLabel="Press again to delete" :duration="2000" type="submit" name="intent" value="delete" />
                <x-ds::hold-button tone="neutral" size="sm" label="Hold to archive" />
                <x-ds::hold-button size="lg" tone="nonsense" />
                BLADE,

            'confirm-popover/all' => <<<'BLADE'
                <x-ds::confirm-popover title="Delete this report?" description="Its 12 runs go with it.">
                    <x-slot:trigger><x-ds::button variant="danger" size="sm">Delete</x-ds::button></x-slot:trigger>
                </x-ds::confirm-popover>
                <x-ds::confirm-popover title="Delete project?" description="This cannot be undone." confirmText="acme-prod" :strict="false"
                    confirmPrompt="Enter :text below" confirmLabel="Delete project" :loading="true" width="lg" placement="top-end">
                    <x-slot:trigger><x-ds::button variant="secondary" tone="danger">Delete project</x-ds::button></x-slot:trigger>
                </x-ds::confirm-popover>
                <x-ds::confirm-popover tone="neutral" title="Revoke key?" confirmLabel="Revoke" cancelLabel="Keep" type="button" open="revokeOpen" wire:click="revoke">
                    <x-slot:trigger><x-ds::button size="sm">Revoke</x-ds::button></x-slot:trigger>
                </x-ds::confirm-popover>
                BLADE,

            'counter/all' => <<<'BLADE'
                <x-ds::counter :value="2847" />
                <x-ds::counter :value="1234.5" :format="['prefix' => '$', 'decimals' => 2]" size="xl" duration="dialog" />
                <x-ds::counter :value="18400" :format="['compact' => true, 'suffix' => ' views']" size="lg" :animateIn="true" />
                <x-ds::counter :value="-3.25" :format="['decimals' => 1, 'grouping' => false, 'locale' => 'de']" size="sm" duration="hint" />
                <x-ds::counter :value="12" ::value="count" aria-live="polite" />
                <x-ds::counter value="7" x-bind:value="$wire.total" :animateIn="true" size="md" duration="popover" />
                <x-ds::counter value="n/a" size="huge" duration="forever" />
                BLADE,

            'sparkline/all' => <<<'BLADE'
                <x-ds::sparkline :values="[3, 5, 4, 8, 6, 9]" />
                <x-ds::sparkline :values="[3, 5, null, 8, 6, 9]" variant="area" tone="success" width="lg" height="lg" :showLast="true" label="Signups" />
                <x-ds::sparkline :values="['Mon' => 3, 'Tue' => -2, 'Wed' => null, 'Thu' => 4]" variant="bar" series="3" width="sm" height="sm" :table="true" :format="['suffix' => '%']" />
                <x-ds::sparkline :values="[5, 5, 5]" tone="danger" width="full" :min="0" :max="10" summary="Steady at five." />
                <x-ds::sparkline :values="[7]" variant="area" tone="warning" />
                <x-ds::sparkline :values="[]" variant="bar" />
                <x-ds::sparkline :values="[-4, -1, -6]" variant="bar" tone="accent" />
                <x-ds::sparkline :values="[1, 2]" variant="nonsense" tone="nonsense" series="12" width="huge" height="huge" />
                BLADE,

            'sparkline/in-a-stat-tile' => <<<'BLADE'
                <x-ds::stat-tile label="Signups" value="1284" :delta="12">
                    <x-slot:caption><x-ds::sparkline :values="[3, 5, 4, 8, 6, 9]" tone="success" width="sm" height="sm" :showLast="true" /></x-slot:caption>
                </x-ds::stat-tile>
                <x-ds::stat-tile label="Revenue" value="$12.4K">
                    <x-slot:caption><x-ds::sparkline :values="[9, 7, 8, 11, 12]" variant="area" width="full" label="Revenue, last five weeks" /></x-slot:caption>
                </x-ds::stat-tile>
                BLADE,

            'gauge/all' => <<<'BLADE'
                <x-ds::gauge label="CPU" :value="72" :format="['suffix' => '%']" :thresholds="[
                    ['at' => 0, 'tone' => 'success'],
                    ['at' => 70, 'tone' => 'warning'],
                    ['at' => 90, 'tone' => 'danger', 'label' => 'Overloaded'],
                ]" />
                <x-ds::gauge label="Memory" :value="3.2" :max="8" :format="['suffix' => ' GB', 'decimals' => 1]" variant="ring" size="lg" tone="accent" />
                <x-ds::gauge label="Queue" :value="130" variant="ring" size="sm" :hideLabel="true" />
                <x-ds::gauge label="Battery" :value="-5" :min="0" :max="100" :showValue="false" tone="success" size="sm" />
                <x-ds::gauge aria-labelledby="g-heading" :value="null" />
                <x-ds::gauge label="Odd" :value="5" :min="10" :max="0" variant="nonsense" size="huge" tone="nonsense" :thresholds="[['at' => 'x'], ['at' => 2, 'tone' => 'nonsense']]" :format="'nonsense'" />
                BLADE,

            'activity-heatmap/all' => <<<'BLADE'
                <x-ds::activity-heatmap label="Contributions" from="2026-01-05" to="2026-03-11"
                    :data="['2026-03-03' => 12, '2026-03-04' => 1, '2026-02-27' => 4, '2026-03-10' => 7, '2026-01-01' => 50, 'not a date' => 3]" />
                <x-ds::activity-heatmap label="Deploys" to="2026-03-11" :weeks="4" :weekStartsOn="0" tone="success" :levels="3"
                    :data="['2026-03-02' => 2, '2026-03-05' => 9]" href="/deploys/{date}" unit="deploy" />
                <x-ds::activity-heatmap label="Runs" to="2026-03-11" :weeks="2" series="7" :levels="[1, 5, 10]" :unit="['run', 'runs']"
                    :showMonthLabels="false" :showWeekdayLabels="false" summary="Two weeks of runs." :data="['2026-03-09' => 11]" />
                <x-ds::activity-heatmap label="Empty" to="2026-03-11" :weeks="1" :showWeekdayLabels="false" tone="nonsense" />
                <x-ds::activity-heatmap label="Reversed" from="2026-03-11" to="2026-03-01" :showMonthLabels="false" :levels="9" />
                BLADE,

            'bar-chart/all' => <<<'BLADE'
                <x-ds::bar-chart label="Signups" :data="['Jan' => 12, 'Feb' => 18, 'Mar' => null, 'Apr' => 9]" />
                <x-ds::bar-chart label="Revenue and costs" :data="['Jan' => ['Revenue' => 12, 'Costs' => 8], 'Feb' => ['Revenue' => 18, 'Costs' => 10]]"
                    :format="['prefix' => '$', 'suffix' => 'K']" :showValues="true" :table="true" height="lg" :yTicks="3" />
                <x-ds::bar-chart :data="['W1' => [5, 3], 'W2' => [7, 2]]" :series="['Open', 'Closed']" :stacked="true" :showValues="true" height="sm" />
                <x-ds::bar-chart label="Views by page" orientation="horizontal" :showValues="true" tone="success"
                    :data="['Getting started with the API in ten minutes' => 3180, 'Pricing' => 4210]" />
                <x-ds::bar-chart label="Net" orientation="horizontal" :stacked="true" :data="['A' => [3, -2], 'B' => [-4, 1]]" :series="['In', 'Out']" :yTicks="[-5, 0, 5]" />
                <x-ds::bar-chart label="Zero" :data="['a' => 0, 'b' => 0]" :interactive="false" />
                <x-ds::bar-chart label="One" :data="['Only' => 4]" summary="Just the one." />
                <x-ds::bar-chart :data="[]" empty="No signups yet" />
                <x-ds::bar-chart :data="[1, 2]" orientation="nonsense" height="nonsense" tone="nonsense" :format="'nonsense'" />
                BLADE,

            'line-chart/all' => <<<'BLADE'
                <x-ds::line-chart label="Visits" :data="['Mon' => 320, 'Tue' => 410, 'Wed' => null, 'Thu' => 520, 'Fri' => 480]" :points="true" />
                <x-ds::line-chart label="New and returning" :data="['Mon' => [3, 1], 'Tue' => [4, 2], 'Wed' => [6, 3]]" :series="['New', 'Returning']"
                    curve="smooth" :area="true" :table="true" height="lg" :yTicks="4" />
                <x-ds::line-chart label="Regions" legend="end" :format="['suffix' => ' ms']" :interactive="false"
                    :data="['W1' => [210, 180, 260], 'W2' => [230, 170, 250]]" :series="['EU', 'US', 'APAC']" />
                <x-ds::line-chart :data="['a' => [1, 2, 3, 4, 5], 'b' => [2, 3, 4, 5, 6]]" :series="['1', '2', '3', '4', '5']" legend="end" xLabels="none" />
                <x-ds::line-chart label="Errors" tone="danger" :area="true" xLabels="2" height="sm" :data="[1.2, null, 2.4, null, 0.6, 0.9]" />
                <x-ds::line-chart label="One" :data="['Mon' => 5]" legend="bottom" />
                <x-ds::line-chart label="Flat" :data="['Mon' => 5, 'Tue' => 5]" summary="Steady." />
                <x-ds::line-chart :data="['Mon' => null]" />
                <x-ds::line-chart :data="[1, 2]" curve="nonsense" height="nonsense" legend="nonsense" xLabels="nonsense" tone="nonsense" />
                BLADE,

            'donut-chart/all' => <<<'BLADE'
                <x-ds::donut-chart label="Traffic by source" :data="['Direct' => 1200, 'Search' => 800, 'Social' => 400, 'Email' => 250]" />
                <x-ds::donut-chart label="Seats" size="sm" thickness="lg" legend="bottom" :table="true" :format="['suffix' => ' seats']" :data="['Free' => 70, 'Pro' => 25, 'Team' => 5]" />
                <x-ds::donut-chart label="Browsers" size="lg" thickness="sm" :maxSegments="3" otherLabel="Everything else" :interactive="false"
                    :data="['Chrome' => 640, 'Safari' => 190, 'Firefox' => 60, 'Edge' => 50]">
                    <x-slot:centre><span>65%</span></x-slot:centre>
                </x-ds::donut-chart>
                <x-ds::donut-chart label="One" legend="none" :showTotal="false" :data="['All' => 5]" summary="All of it." />
                <x-ds::donut-chart label="Tickets" legend="none" totalLabel="" :data="['Open' => 3, 'Closed' => 9]" />
                <x-ds::donut-chart :data="[]" empty="Nothing yet" />
                <x-ds::donut-chart :data="['a' => 1, 'b' => 2]" size="nonsense" thickness="nonsense" legend="nonsense" :maxSegments="99" />
                BLADE,

            'split-bar/all' => <<<'BLADE'
                <x-ds::split-bar label="Plans" :data="['Free' => 744, 'Pro' => 360, 'Team' => 96]" />
                <x-ds::split-bar label="Storage" :total="500" legend="inline" size="lg" :table="true" :format="['suffix' => ' GB']" :data="['Photos' => 150, 'Video' => 96, 'Mail' => 0.4]" />
                <x-ds::split-bar label="Tickets" size="sm" showValues="value" legend="none" :interactive="false"
                    :data="[['label' => 'Open', 'value' => 18, 'tone' => 'warning'], ['label' => 'Solved', 'value' => 41, 'series' => 3], ['label' => 'Blocked', 'value' => 0]]" />
                <x-ds::split-bar :data="['a' => 1]" showValues="percent" summary="All of it." />
                <x-ds::split-bar :data="[]" empty="Nothing yet" />
                <x-ds::split-bar :data="['a' => 0]" />
                <x-ds::split-bar :data="['a' => 1, 'b' => 2]" size="nonsense" legend="nonsense" showValues="nonsense" :total="'nonsense'" :format="'nonsense'" />
                BLADE,

            'waffle-chart/all' => <<<'BLADE'
                <x-ds::waffle-chart label="Answered" :data="37" tone="success" />
                <x-ds::waffle-chart label="Seats" :data="['Free' => 620, 'Pro' => 290, 'Team' => 0.5]" legend="below" shape="circle" size="lg" :table="true" :format="['suffix' => ' seats']" />
                <x-ds::waffle-chart label="Invited" :total="200" :rows="5" :columns="20" size="sm" legend="none" :interactive="false"
                    :data="[['label' => 'Accepted', 'value' => 112, 'series' => 4], ['label' => 'Declined', 'value' => 31, 'tone' => 'danger']]" />
                <x-ds::waffle-chart :data="0" summary="None yet." />
                <x-ds::waffle-chart :data="[]" empty="Nothing yet" />
                <x-ds::waffle-chart :data="12" :rows="99" :columns="-3" size="nonsense" shape="nonsense" legend="nonsense" tone="nonsense" :format="'nonsense'" />
                BLADE,

            'activity-rings/all' => <<<'BLADE'
                <x-ds::activity-rings label="Today" :rings="[['label' => 'Move', 'value' => 420, 'max' => 600, 'format' => ['suffix' => ' kcal']], ['label' => 'Exercise', 'value' => 25, 'max' => 30], ['label' => 'Stand', 'value' => 14, 'max' => 12, 'tone' => 'success']]">
                    <x-slot:centre><span>2/3</span></x-slot:centre>
                </x-ds::activity-rings>
                <x-ds::activity-rings label="Regions" size="lg" thickness="lg" legend="below" :table="true" :interactive="false" :rings="['North' => 82, 'South' => 64, 'East' => 0, 'West' => ['value' => 41, 'series' => 7]]" />
                <x-ds::activity-rings size="sm" thickness="sm" legend="none" :rings="['Done' => 99.5]" summary="Nearly done." />
                <x-ds::activity-rings :rings="[]" empty="No goals yet" />
                <x-ds::activity-rings :rings="['a' => 1]" size="nonsense" thickness="nonsense" legend="nonsense" :format="'nonsense'" />
                BLADE,

            'slope-chart/all' => <<<'BLADE'
                <x-ds::slope-chart label="Conversion" fromLabel="Q1" toLabel="Q2" :format="['suffix' => '%', 'decimals' => 1]"
                    :data="['Search' => [3.1, 4.2], 'Email' => [5.4, 5.1], 'Direct' => [4.0, 4.0]]" />
                <x-ds::slope-chart label="Satisfaction" fromLabel="Before" toLabel="After" colourBy="direction" highlight="Billing" height="lg" :table="true" :interactive="false"
                    :data="[['label' => 'Billing', 'from' => 54, 'to' => 71], ['label' => 'A team with a very long name indeed', 'from' => 68, 'to' => 59, 'tone' => 'warning'], ['label' => 'Mobile', 'from' => 66, 'to' => 66, 'series' => 5]]" />
                <x-ds::slope-chart fromLabel="2024" toLabel="2025" height="sm" :data="['Only' => [5, 5]]" summary="Unchanged." />
                <x-ds::slope-chart label="Latency" fromLabel="v1" toLabel="v2" colourBy="direction" rising="bad" :format="['suffix' => ' ms']" :data="['Search' => [320, 290], 'Login' => [180, 260]]" />
                <x-ds::slope-chart fromLabel="Then" toLabel="Now" colourBy="direction" :data="['a' => [1, 2], 'b' => [1, 2], 'c' => [1, 2], 'd' => [1, 2], 'e' => [1, 2], 'f' => [2, 1], 'g' => [2, 1], 'h' => [2, 1], 'i' => [2, 2], 'j' => [3, 1]]" />
                <x-ds::slope-chart fromLabel="Then" toLabel="Now" :data="[]" empty="Nothing to compare" />
                <x-ds::slope-chart fromLabel="Then" toLabel="Now" :data="['a' => [1, 2]]" height="nonsense" colourBy="nonsense" :highlight="'nobody'" :format="'nonsense'" />
                BLADE,

            'funnel-chart/all' => <<<'BLADE'
                <x-ds::funnel-chart label="Signups" :data="['Visits' => 12400, 'Sign-ups' => 3100, 'Activated' => 3500, 'Paid' => 310]" />
                <x-ds::funnel-chart label="Checkout" shape="funnel" showRate="both" height="lg" tone="success" :table="true" :format="['suffix' => ' carts']"
                    :data="[['label' => 'Cart', 'value' => 5200], ['label' => 'Payment', 'value' => 2600, 'tone' => 'warning'], ['label' => 'Done', 'value' => 0, 'series' => 3]]" />
                <x-ds::funnel-chart label="Across" orientation="horizontal" shape="funnel" showRate="total" height="sm" :interactive="false" :data="['A stage with a long name' => 9, 'B' => 4, 'C' => 1]" />
                <x-ds::funnel-chart orientation="horizontal" showRate="none" :data="['Only' => 5]" summary="One stage." />
                <x-ds::funnel-chart :data="[]" empty="Nothing yet" />
                <x-ds::funnel-chart :data="['a' => 0, 'b' => 0]" />
                <x-ds::funnel-chart :data="['a' => 2, 'b' => 1]" orientation="nonsense" shape="nonsense" showRate="nonsense" height="nonsense" tone="nonsense" :format="'nonsense'" />
                BLADE,

            'radar-chart/all' => <<<'BLADE'
                <x-ds::radar-chart label="Vendors" :axes="['Price', 'Support', 'Features', 'Reliability', 'Ease']"
                    :data="['Acme' => [8, 6, 9, 7, 5], 'Globex' => [5, 9, 6, 8, 8], 'Initech' => ['label' => 'Initech', 'values' => ['Price' => 6, 'Support' => 5, 'Features' => 4, 'Reliability' => 9, 'Ease' => 7], 'series' => 6], 'Umbrella' => [9, 3, 7, 5, 6]]" />
                <x-ds::radar-chart label="Skills" size="sm" shape="circle" :fill="false" legend="none" :rings="5" :table="false" :axes="['Design', 'Frontend', 'Backend']" :data="[['label' => 'Ada', 'values' => [90, 80, 60], 'tone' => 'success']]" />
                <x-ds::radar-chart label="Mixed units" size="lg" legend="below" :interactive="false" :max="['Score' => 100, 'Rating' => 5, 'A very long axis name indeed' => 1000, 'Uptime' => 100]"
                    :axes="['Score', 'Rating', 'A very long axis name indeed', 'Uptime']" :data="['This' => [80, 4, 600, 120], 'That' => [60, 4.5, 900, 99]]" :format="['decimals' => 1]" />
                <x-ds::radar-chart :axes="['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h']" :max="10" :data="['One' => [1, 2, 3, 4, 5, 6, 7, 8]]" summary="Eight axes." />
                <x-ds::radar-chart :axes="['a', 'b', 'c']" :data="[]" empty="Nothing scored" />
                <x-ds::radar-chart :axes="['a', 'b', 'c']" :data="['x' => [0, 0, 0]]" :rings="99" shape="nonsense" legend="nonsense" size="nonsense" :format="'nonsense'" />
                BLADE,

            'treemap/all' => <<<'BLADE'
                <x-ds::treemap label="Storage" :format="['suffix' => ' GB']" :data="['Photos' => 150, 'Video' => 96, 'Documents' => 38, 'Mail' => 12, 'Backups' => 60, 'Empty' => 0]" />
                <x-ds::treemap label="Spend" height="lg" :ratio="3" showValues="percent" :minLabel="24" :format="['prefix' => '$', 'compact' => true]" :data="[
                    ['label' => 'Engineering', 'children' => ['Salaries' => 420000, 'Cloud' => ['value' => 120000, 'href' => '/spend/cloud'], 'Tools' => 30000, 'Refunds' => -5000]],
                    ['label' => 'Sales', 'series' => 5, 'children' => [['label' => 'Salaries', 'value' => 210000], ['label' => 'Travel', 'value' => 40000]]],
                    ['label' => 'Office', 'value' => 60000, 'tone' => 'neutral', 'href' => '/spend/office'],
                ]" />
                <x-ds::treemap label="By value" colourBy="value" tone="success" height="sm" showValues="none" :legend="false" :table="false" :interactive="false" :data="[50, 30, 20, 12, 8, 5, 3, 1]" />
                <x-ds::treemap colourBy="value" :data="['One' => 1]" summary="All of it." />
                <x-ds::treemap :data="[]" empty="Nothing stored" />
                <x-ds::treemap :data="['a' => 0, 'b' => -1]" />
                <x-ds::treemap :data="['a' => 2, 'b' => 1]" height="nonsense" :ratio="'nonsense'" colourBy="nonsense" showValues="nonsense" :minLabel="'nonsense'" tone="nonsense" :legend="false" :format="'nonsense'" />
                BLADE,

            'timeline/all' => <<<'BLADE'
                <x-ds::timeline label="Order history">
                    <x-ds::timeline-item title="Shipped" time="2026-11-12T10:42:00Z" icon="truck" tone="success">Two parcels.</x-ds::timeline-item>
                    <x-ds::timeline-item title="Payment failed" :time="new DateTimeImmutable('2026-11-10 09:31')" icon="exclamation-triangle" tone="danger">
                        Declined.
                        <x-slot:actions><x-ds::button size="sm" variant="secondary">Retry</x-ds::button></x-slot:actions>
                    </x-ds::timeline-item>
                    <x-ds::timeline-item title="Ada added a note" avatar="Ada Lovelace" time="Yesterday" datetime="2026-11-11" href="/notes/1" />
                    <x-ds::timeline-item title="Grace replied" :avatar="['name' => 'Grace Hopper', 'src' => '/grace.jpg']" time="2026-11-09" time-format="relative" />
                    <x-ds::timeline-item title="Placed" time="2026-11-09T08:00:00+05:30" time-format="j M, H:i" tone="accent" />
                    <x-ds::timeline-item tone="nonsense" time="">A body with no title.</x-ds::timeline-item>
                </x-ds::timeline>
                <x-ds::timeline :dense="true">
                    <x-ds::timeline-group label="Today">
                        <x-ds::timeline-item title="Deployed" time="10:42" tone="warning" />
                    </x-ds::timeline-group>
                    <x-ds::timeline-group label="Yesterday" :level="9">
                        <x-ds::timeline-item title="Built" />
                    </x-ds::timeline-group>
                </x-ds::timeline>
                BLADE,

            'tree/all' => <<<'BLADE'
                <x-ds::tree label="Files">
                    <x-ds::tree-item label="app" icon="folder" :open="true">
                        <x-ds::tree-item label="Http" icon="folder">
                            <x-ds::tree-item label="Kernel.php" icon="document" />
                        </x-ds::tree-item>
                        <x-ds::tree-item label="Models" icon="folder" :expandable="true" value="app/Models" />
                        <x-ds::tree-item label="routes.php" icon="document" :count="12" />
                    </x-ds::tree-item>
                    <x-ds::tree-item label="README.md" icon="document" :disabled="true">
                        <x-slot:badge><x-ds::badge tone="accent">New</x-ds::badge></x-slot:badge>
                    </x-ds::tree-item>
                </x-ds::tree>
                <x-ds::tree label="Documentation">
                    <x-ds::tree-item label="Guides" href="/docs/guides">
                        <x-ds::tree-item label="Install" href="/docs/guides/install" :selected="true" />
                        <x-ds::tree-item label="Upgrade" href="/docs/guides/upgrade" :disabled="true" />
                    </x-ds::tree-item>
                    <x-ds::tree-item label="API" href="/docs/api" />
                </x-ds::tree>
                <x-ds::tree label="Folder" selectable="single" name="folder">
                    <x-ds::tree-item label="Inbox" :count="3">
                        <x-ds::tree-item label="Receipts" value="receipts" :selected="true" />
                    </x-ds::tree-item>
                    <x-ds::tree-item label="Archive" :disabled="true" />
                </x-ds::tree>
                <x-ds::tree label="Permissions" selectable="multiple" name="perms" x-model="perms">
                    <x-ds::tree-item label="Billing" value="billing" :selected="true">
                        <x-ds::tree-item label="View invoices" value="billing.view" />
                        <x-ds::tree-item label="Refund" value="billing.refund" :disabled="true" />
                    </x-ds::tree-item>
                    <x-ds::tree-item label="Reports" value="reports">
                        <x-ds::tree-item label="Export" value="reports.export" :selected="true" />
                        <x-ds::tree-item label="Schedule" value="reports.schedule" />
                    </x-ds::tree-item>
                    <x-ds::tree-item label="Team" value="team" :expandable="true" />
                </x-ds::tree>
                <x-ds::tree label="Odd" selectable="nonsense"><x-ds::tree-item label="Only" /></x-ds::tree>
                BLADE,

            'filter-bar/all' => <<<'BLADE'
                <form method="GET" action="/invoices">
                    <x-ds::filter-bar :active="2" resetHref="/invoices">
                        <x-slot:search>
                            <x-ds::input type="search" name="q" label="Search" icon="magnifying-glass" value="acme" :clearable="true" />
                        </x-slot:search>
                        <x-ds::select name="status" label="Status" :options="['open' => 'Open', 'paid' => 'Paid']" value="open" />
                        <x-slot:actions><x-ds::button size="sm" variant="secondary">Export</x-ds::button></x-slot:actions>
                        <x-slot:applied>
                            <x-ds::filter-chip label="Status" value="Open" removeHref="/invoices?q=acme" />
                            <x-ds::filter-chip label="Search" value="acme" removeHref="/invoices?status=open" />
                        </x-slot:applied>
                    </x-ds::filter-bar>
                </form>
                <x-ds::filter-bar label="Ticket filters" :active="1" :reset="true" resetLabel="Reset" :collapsible="true">
                    <x-ds::chip-group name="state" label="State" :hideLabel="true" size="sm">
                        <x-ds::chip value="open" :checked="true">Open</x-ds::chip>
                        <x-ds::chip value="closed">Closed</x-ds::chip>
                    </x-ds::chip-group>
                </x-ds::filter-bar>
                <x-ds::filter-bar :active="0" resetHref="/x">
                    <x-ds::filter-chip value="Mine" />
                </x-ds::filter-bar>
                <x-ds::filter-bar>
                    <x-slot:search><x-ds::input type="search" name="q" label="Search" /></x-slot:search>
                </x-ds::filter-bar>
                BLADE,

            'input/clearable' => <<<'BLADE'
                <x-ds::input type="search" name="q" label="Search" icon="magnifying-glass" :clearable="true" value="invoices" />
                <x-ds::input name="code" label="Code" :clearable="true" placeholder="e.g. SAVE10" wire:model.live="code" />
                <x-ds::input name="locked" label="Locked" :clearable="true" :disabled="true" value="x" />
                <x-ds::input name="ro" label="Read only" :clearable="true" readonly value="x" />
                <x-ds::input type="password" name="pw" label="Password" :clearable="true" :reveal="true" />
                BLADE,

            'code-block/all' => <<<'BLADE'
                <x-ds::code-block language="PHP" filename="app/Models/Invoice.php" :lineNumbers="true" highlight="3,5-6"
                    :code="'<?php' . PHP_EOL . PHP_EOL . 'final class Invoice' . PHP_EOL . '{' . PHP_EOL . '    public function total(): int' . PHP_EOL . '    {' . PHP_EOL . '        return 42;' . PHP_EOL . '    }' . PHP_EOL . '}' . PHP_EOL" />
                <x-ds::code-block language="Shell" :wrap="true">composer require shipbytes/blade-ui && php artisan vendor:publish --tag=blade-ui-config</x-ds::code-block>
                <x-ds::code-block :copy="false" :maxHeight="2" :expandable="true" moreLabel="Show all" lessLabel="Show fewer" label="Example">
                one
                two
                three
                </x-ds::code-block>
                <x-ds::code-block filename="welcome.blade.php" :lineNumbers="true" highlight="2"
                    :html="'<pre class=&quot;shiki&quot;><code><span class=&quot;line&quot;><span style=&quot;color: var(--ds-code-comment)&quot;>{{-- a</span></span>' . PHP_EOL . '<span class=&quot;line&quot;><span style=&quot;color: var(--ds-code-comment)&quot;>comment --}}</span></span></code></pre>'" />
                <x-ds::code-block :html="'<span class=&quot;c&quot;>/* a' . PHP_EOL . ' b */</span>'" :maxHeight="0" highlight="nonsense,9-7" />
                BLADE,

            'link/all' => <<<'BLADE'
                <p>Read the <x-ds::link href="/terms">terms</x-ds::link> (and the <x-ds::link href="/privacy" variant="muted">privacy policy</x-ds::link>).</p>
                <x-ds::link href="/delete" variant="danger" size="sm">Delete the workspace instead</x-ds::link>
                <x-ds::link href="https://status.example.com" :external="true" size="md" class="ms-1">Status page</x-ds::link>
                <x-ds::link href="https://docs.example.com" external externalLabel="(nouvel onglet)">Docs</x-ds::link>
                BLADE,
            'divider/all' => <<<'BLADE'
                <x-ds::divider />
                <x-ds::divider label="or" class="mt-4" />
                <x-ds::divider :decorative="false" />
                <div class="flex"><x-ds::divider orientation="vertical" /><x-ds::divider orientation="vertical" :decorative="false" /><x-ds::divider orientation="vertical" label="or" /></div>
                BLADE,
            'kbd/all' => <<<'BLADE'
                <p>Press <x-ds::kbd>Esc</x-ds::kbd> to close.</p>
                <x-ds::kbd :keys="['Ctrl', 'Shift', 'P']" />
                <x-ds::kbd :keys="['⌘', 'K']" separator="" />
                <x-ds::kbd :keys="[]">Enter</x-ds::kbd>
                BLADE,

            'expandable-text/all' => <<<'BLADE'
                <x-ds::expandable-text>
                    A long description that runs over three lines in a narrow column, so the reader sees a fade and a Read more button.
                </x-ds::expandable-text>
                <x-ds::expandable-text :lines="1" moreLabel="More" lessLabel="Less" id="bio"><p>One</p><p>Two</p></x-ds::expandable-text>
                <x-ds::expandable-text :lines="0">Short.</x-ds::expandable-text>
                BLADE,

            'panel/collapsible' => <<<'BLADE'
                <x-ds::panel title="Billing" :collapsible="true" name="billing" action="Edit" actionHref="/billing">
                    <x-ds::panel-row>Card ending 4242</x-ds::panel-row>
                </x-ds::panel>
                <x-ds::panel title="Advanced" subtitle="Rarely changed" icon="cog" iconTone="neutral" :collapsible="true" :open="false" body="plain">
                    Free-form content.
                </x-ds::panel>
                <x-ds::panel title="Feature rows" icon="sparkles" :collapsible="true"><x-ds::panel-row>Row</x-ds::panel-row></x-ds::panel>
                <x-ds::panel title="List plain" :collapsible="true" :open="false" body="plain">Body</x-ds::panel>
                BLADE,

            'slider/single' => <<<'BLADE'
                <x-ds::slider name="volume" label="Volume" :value="40" />
                <x-ds::slider name="opacity" label="Opacity" :value="0.35" :min="0" :max="1" step="0.05" showValue="inline" :format="['suffix' => '%', 'decimals' => 2]" help="How see-through." />
                <x-ds::slider name="zoom" :value="150" :min="50" :max="200" step="any" showValue="tooltip" size="sm" aria-label="Zoom" />
                <x-ds::slider name="level" label="Level" :value="7" :max="10" :marks="[0, 5, 10]" :disabled="true" />
                <x-ds::slider name="score" label="Score" value="nonsense" error="Pick a score." wire:model="score" />
                BLADE,
            'slider/range' => <<<'BLADE'
                <x-ds::slider name="price" label="Price" :range="true" :value="[20, 80]" lowLabel="Minimum price" highLabel="Maximum price"
                    :minGap="10" showValue="inline" :format="['prefix' => '$']" :marks="[0 => 'Free', 50 => '$50', 100 => '$100', 400 => 'never']" />
                <x-ds::slider name="age" label="Age" :range="true" :value="['low' => 60, 'high' => 18]" :min="18" :max="99" lowLabel="Youngest" highLabel="Oldest"
                    lowName="age_min" highName="age_max" showValue="tooltip" size="sm" x-model="ages" />
                <x-ds::slider name="hours" label="Hours" :range="true" lowLabel="From" highLabel="To" :disabled="true" error="Not available." />
                BLADE,
            'time-picker/all' => <<<'BLADE'
                <x-ds::time-picker name="start" label="Start" value="09:30" />
                <x-ds::time-picker name="end" label="End" value="9:05:00" format="12" min="08:00" max="18:00" :step="30" :clearable="true" placeholder="Choose a time" help="Office hours." />
                <x-ds::time-picker name="alarm" label="Alarm" :value="\Illuminate\Support\Carbon::create(2026, 1, 1, 21, 45)" :step="2" size="sm" wire:model="alarm" />
                <x-ds::time-picker name="slot" label="Slot" value="25:00" error="Choose a slot." min="13:15" :step="60" />
                <x-ds::time-picker name="closed" label="Closed" value="12:00" :disabled="true" :clearable="true" />
                BLADE,
            'inline-edit/all' => <<<'BLADE'
                <h2><x-ds::inline-edit name="title" label="Title" value="Q3 roadmap" /></h2>
                <x-ds::inline-edit name="subtitle" label="Subtitle" placeholder="Add a subtitle" size="sm" submit="blur" wire:model="subtitle" />
                <x-ds::inline-edit name="notes" label="Notes" value="Two lines" :multiline="true" submit="buttons" />
                <x-ds::inline-edit name="name" label="Name" value="Ada &amp; co" action="/projects/1" method="PATCH" error="That name is taken." />
                <x-ds::inline-edit name="q" label="Query" value="draft" action="/search" method="GET" :saving="true" :disabled="true" />
                BLADE,
            'scroll-area/all' => <<<'BLADE'
                <x-ds::scroll-area maxHeight="10rem" label="Release notes"><p>Text only, so the region is the stop.</p></x-ds::scroll-area>
                <x-ds::scroll-area :height="240" orientation="horizontal" scrollbar="hidden-until-hover" label="Tags"><div class="flex w-max gap-2"><span>One</span></div></x-ds::scroll-area>
                <x-ds::scroll-area maxHeight="calc(100dvh - 4rem)" orientation="both" scrollbar="auto" :shadows="false"><a href="#a">A link, so the region is not a stop</a></x-ds::scroll-area>
                <x-ds::scroll-area maxHeight="50%" label="Form"><input type="hidden" name="x"><button type="button">Press</button></x-ds::scroll-area>
                BLADE,
            'command-palette/all' => <<<'BLADE'
                <x-ds::command-palette name="main" placeholder="Search or jump to…" @search="find($event.detail.query)">
                    <x-ds::command-group label="Go to">
                        <x-ds::command-item label="Invoices" href="/invoices" icon="document-text" keywords="bill receipt" shortcut="G+I" />
                        <x-ds::command-item label="Settings &amp; billing" href="/settings?tab=billing&from=palette" icon="cog" :keywords="['account', 'plan']" :disabled="true" wire:navigate />
                    </x-ds::command-group>
                    <x-ds::command-group label="Actions" id="actions">
                        <x-ds::command-item label="Archive invoice" action="archive" value="12" icon="archive-box" :shortcut="['⌘', 'Shift', 'A']">Moves it out of the inbox</x-ds::command-item>
                        <x-ds::command-item label="New invoice" action="create" />
                    </x-ds::command-group>
                    <x-ds::command-item label="Sign out" action="sign-out" id="sign-out" />
                    <x-slot:footer><x-ds::kbd>↵</x-ds::kbd> to open</x-slot:footer>
                </x-ds::command-palette>
                <x-ds::command-palette :shortcut="false" label="Search people" emptyText="Nobody by that name" :loading="true" :filter="false" id="people" />
                <x-ds::command-palette shortcut="/"><x-ds::command-item label="Only" /></x-ds::command-palette>
                BLADE,
            'sortable-list/all' => <<<'BLADE'
                <x-ds::sortable-list name="steps" label="Checklist" @reorder="save($event.detail.order)">
                    <x-ds::sortable-item value="1" label="Write the brief">Write the brief</x-ds::sortable-item>
                    <x-ds::sortable-item value="2">Review <strong>the draft</strong></x-ds::sortable-item>
                    <x-ds::sortable-item value="3" label="Ship" :disabled="true" wire:key="step-3">Ship it</x-ds::sortable-item>
                </x-ds::sortable-list>
                <x-ds::sortable-list label="Columns" :handle="false" :disabled="true" pickedText="Got :item" grabText="Move :item" moveUpText="Up: :item" moveDownText="Down: :item">
                    <x-ds::sortable-item value="name">Name</x-ds::sortable-item>
                </x-ds::sortable-list>
                <x-ds::sortable-list><x-ds::sortable-item value="solo">Unnamed, posting nothing</x-ds::sortable-item></x-ds::sortable-list>
                BLADE,
            'split/all' => <<<'BLADE'
                <x-ds::split name="editor" label="Resize sidebar" stackBelow="md" @resized="save($event.detail.sizes)">
                    <x-ds::split-pane size="25%" min="160" max="50%" :collapsible="true">Files</x-ds::split-pane>
                    <x-ds::split-pane>
                        <x-ds::split orientation="vertical" label="Resize console" stackBelow="sm">
                            <x-ds::split-pane>Editor</x-ds::split-pane>
                            <x-ds::split-pane size="12rem" min="4rem" :collapsible="true" id="console">Console</x-ds::split-pane>
                        </x-ds::split>
                    </x-ds::split-pane>
                    <x-ds::split-pane size="240px" min="nonsense" max="30%">Outline</x-ds::split-pane>
                </x-ds::split>
                <x-ds::split stackBelow="lg"><x-ds::split-pane :size="320">A</x-ds::split-pane><x-ds::split-pane>B</x-ds::split-pane></x-ds::split>
                <x-ds::split stackBelow="xl" orientation="nonsense"><x-ds::split-pane size="1.5em">C</x-ds::split-pane><x-ds::split-pane>D</x-ds::split-pane></x-ds::split>
                BLADE,

            /*
             * Batch 15. The expanding group and the theme switcher's menu
             * variant are options on existing components; their specimens
             * sit here with the four new ones.
             */
            'button/icon' => <<<'BLADE'
                <x-ds::button icon="plus">New report</x-ds::button>
                <x-ds::button icon="arrow-down-tray" variant="secondary" size="sm" :loading="true">Export</x-ds::button>
                <x-ds::button icon="trash" variant="ghost" tone="danger" href="/delete">Delete</x-ds::button>
                BLADE,
            'button-group/expanding' => <<<'BLADE'
                <x-ds::button-group label="Text style" expanding>
                    <x-ds::button icon="bold" aria-pressed="true">Bold</x-ds::button>
                    <x-ds::button icon="italic" aria-pressed="false">Italic</x-ds::button>
                    <x-ds::button icon="underline" aria-pressed="false">Underline</x-ds::button>
                </x-ds::button-group>
                <x-ds::button-group label="Views" expanding size="sm" variant="ghost">
                    <x-ds::button icon="home" href="/" aria-current="page">Home</x-ds::button>
                    <x-ds::button icon="inbox" href="/inbox">Inbox</x-ds::button>
                    <x-ds::button icon="calendar" href="/calendar" aria-current="true">Calendar</x-ds::button>
                </x-ds::button-group>
                <x-ds::button-group label="Actions" expanding size="lg" variant="primary">
                    <x-ds::button icon="share" :loading="true">Share</x-ds::button>
                    <x-ds::button icon="star" :disabled="true">Star</x-ds::button>
                </x-ds::button-group>
                BLADE,
            'avatar/initials' => <<<'BLADE'
                <x-ds::avatar name="Acme Corporation" initials="ac" :square="true" />
                <x-ds::avatar initials="Q" size="sm" />
                <x-ds::avatar name="Ada Lovelace" initials="  " />
                BLADE,
            'theme-switcher/menu' => <<<'BLADE'
                <x-ds::dropdown>
                    <x-slot:trigger><x-ds::button>Menu</x-ds::button></x-slot:trigger>
                    <x-ds::dropdown-item href="/settings">Settings</x-ds::dropdown-item>
                    <x-ds::theme-switcher variant="menu" />
                    <x-ds::theme-switcher variant="menu" label="Appearance" storageKey="app-theme" :transition="false" />
                </x-ds::dropdown>
                BLADE,
            'swap-button/all' => <<<'BLADE'
                <x-ds::swap-button>Save<x-slot:swapped>Saved</x-slot:swapped></x-ds::swap-button>
                <x-ds::swap-button :revert="0" variant="primary" size="sm">
                    <x-ds::icon name="plus" /> Follow
                    <x-slot:swapped><x-ds::icon name="check" /> Following</x-slot:swapped>
                </x-ds::swap-button>
                <x-ds::swap-button :active="true" :revert="0" variant="ghost" id="fav">Star<x-slot:swapped>Starred</x-slot:swapped></x-ds::swap-button>
                <x-ds::swap-button event="saved" type="submit" variant="primary" size="lg" wire:click="save">Save changes<x-slot:swapped>Saved</x-slot:swapped></x-ds::swap-button>
                <x-ds::swap-button event="invited" :swapOnClick="true" :revert="1500" href="/invite" variant="danger">Invite<x-slot:swapped>Invited</x-slot:swapped></x-ds::swap-button>
                <x-ds::swap-button :revert="-5" variant="nonsense" size="huge">Odd<x-slot:swapped>Even</x-slot:swapped></x-ds::swap-button>
                BLADE,
            'icon-swap/all' => <<<'BLADE'
                <x-ds::button iconOnly aria-label="Menu" aria-expanded="false"><x-ds::icon-swap from="bars-3" to="x-mark" /></x-ds::button>
                <x-ds::button iconOnly aria-label="Play" aria-pressed="true"><x-ds::icon-swap from="play" to="pause" preset="rotate" size="4" variant="solid" /></x-ds::button>
                <x-ds::button iconOnly aria-label="Add" data-state="open"><x-ds::icon-swap from="plus" to="x-mark" preset="flip" size="6" /></x-ds::button>
                <x-ds::button iconOnly aria-label="Navigation"><x-ds::icon-swap preset="menu" :active="true" /></x-ds::button>
                <x-ds::button aria-expanded="true">More <x-ds::icon-swap from="chevron-down" preset="rotate" size="4" class="text-fg-muted" /></x-ds::button>
                <x-ds::icon-swap from="sun" to="moon" preset="nonsense" size="9" />
                BLADE,
            'user-menu/all' => <<<'BLADE'
                <x-ds::user-menu name="Ada Lovelace" email="ada@example.com" plan="Pro" signOutAction="/logout">
                    <div role="group" aria-label="Account">
                        <x-ds::dropdown-item href="/profile" icon="user-circle">Profile</x-ds::dropdown-item>
                        <x-ds::dropdown-item href="/settings" icon="cog-6-tooth">Settings</x-ds::dropdown-item>
                    </div>
                    <div role="group" aria-label="Help">
                        <x-ds::dropdown-item href="/docs" icon="book-open">Documentation</x-ds::dropdown-item>
                    </div>
                    <x-slot:theme><x-ds::theme-switcher variant="menu" /></x-slot:theme>
                </x-ds::user-menu>
                <x-ds::user-menu name="Grace Hopper" meta="Admin" src="/grace.jpg" :compact="true" align="start" signOutAction="/logout" signOutLabel="Log out" class="ml-auto">
                    <x-ds::dropdown-item href="/profile">Profile</x-ds::dropdown-item>
                    <x-slot:csrf><input type="hidden" name="_csrf" value="t0k3n" /></x-slot:csrf>
                </x-ds::user-menu>
                <x-ds::user-menu name="Alan Turing" initials="T" align="nonsense" />
                BLADE,
            'team-switcher/compact-when' => <<<'BLADE'
                <div x-data="{ rail: true }">
                    <x-ds::team-switcher :teams="[['id' => 1, 'name' => 'Acme', 'meta' => 'Team plan']]" compactWhen="rail" :compact="true" />
                    <x-ds::user-menu name="Ada Lovelace" email="ada@example.com" compactWhen="rail" :compact="true" />
                    <x-ds::user-menu id="menu-wide" name="Ada Lovelace" compactWhen="rail" />
                </div>
                BLADE,

            'team-switcher/all' => <<<'BLADE'
                @php
                    $few = [
                        ['id' => 1, 'name' => 'Acme Inc', 'meta' => 'Pro plan'],
                        ['id' => 2, 'name' => 'Globex', 'meta' => 'Free', 'src' => '/globex.png'],
                        ['id' => 3, 'name' => 'Initech', 'initials' => 'IT'],
                    ];
                    $linked = [
                        ['id' => 'a', 'name' => 'Acme Inc', 'meta' => 'Owner', 'href' => '/t/acme'],
                        ['id' => 'b', 'name' => 'Umbrella', 'meta' => 'Member', 'href' => '/t/umbrella'],
                    ];
                    $many = array_map(fn ($i) => ['id' => $i, 'name' => "Team {$i}", 'meta' => $i % 2 ? 'Pro' : null], range(1, 8));
                @endphp
                <x-ds::team-switcher :teams="$few" current="2" name="team" action="/teams/switch" method="PATCH">
                    <x-slot:footer><x-ds::button variant="ghost" size="sm" icon="plus" href="/teams/create">Create team</x-ds::button></x-slot:footer>
                </x-ds::team-switcher>
                <x-ds::team-switcher :teams="$linked" current="b" :compact="true" label="Switch workspace" />
                <x-ds::team-switcher :teams="$many" name="team_id" wire:model.live="teamId" :searchFrom="6" placeholder="Search teams" emptyText="Nothing here" />
                <x-ds::team-switcher :teams="$few" />
                BLADE,
            'money-input/all' => <<<'BLADE'
                <x-ds::money-input name="price" label="Price" value="1234.5" />
                <x-ds::money-input name="budget" label="Budget" currency="INR" locale="en-IN" value="1234567.5" symbol="code" help="Per year." />
                <x-ds::money-input name="cost" label="Cost" currency="EUR" locale="de" :value="19.99" min="1" max="1000" step="0.5" :allowNegative="true" />
                <x-ds::money-input name="cents" label="Amount" :value="123450" :minor="true" wire:model="cents" size="sm" />
                <x-ds::money-input name="pay" label="Pay" :currencies="['USD', 'JPY' => 'Yen', 'BHD']" currency="JPY" value="1500" error="Too much." />
                <x-ds::money-input name="locked" label="Locked" value="0.1" symbol="none" :decimals="4" :disabled="true" x-model="locked" />
                BLADE,
            'phone-input/all' => <<<'BLADE'
                <x-ds::phone-input name="phone" label="Phone" value="+447911123456" />
                <x-ds::phone-input name="mobile" label="Mobile" country="IN" :preferred="['IN', 'US']" countryName="mobile_country" :flags="true" help="We text the code here." />
                <x-ds::phone-input name="office" label="Office" :countries="['GB', 'IE', 'FR']" value="0161 496 0000" country="GB" wire:model.blur="office" size="sm" />
                <x-ds::phone-input name="fax" label="Fax" value="+15551234567" error="Not a fax." :disabled="true" x-model="fax" />
                BLADE,
            'shortcut-input/all' => <<<'BLADE'
                <x-ds::shortcut-input name="search" label="Open search" value="Shift+Mod+K" :conflicts="['mod+j' => 'Jump to']" help="Anywhere in the app." />
                <x-ds::shortcut-input name="next" label="Next" :allowBare="true" by="code" :portable="false" :reserved="['ctrl+n']" wire:model.live="next" size="sm" />
                <x-ds::shortcut-input name="off" label="Off" value="mod+/" error="Pick another." :disabled="true" x-model="off" placeholder="None" />
                BLADE,
            'mention-input/all' => <<<'BLADE'
                <x-ds::mention-input name="body" label="Comment" value="Thanks @Maya Patel" help="Type @ to mention someone."
                    :items="[['id' => 7, 'label' => 'Maya Patel', 'meta' => 'Design', 'initials' => 'MP'], ['id' => 9, 'label' => 'Omar Malik', 'meta' => 'Support', 'src' => '/a.png']]" />
                <x-ds::mention-input name="post[update]" label="Update" :triggers="['@' => [['id' => 1, 'label' => 'Ada']], '#' => [['id' => 101, 'label' => 'Fix login']]]"
                    insert="@[label](id)" :atomic="true" :minChars="1" :max="5" mentionsName="tagged[]" wire:model.live="update" />
                <x-ds::mention-input name="title" label="Title" :multiline="false" :items="[]" :loading="true" placeholder="Name it" x-model="title" />
                <x-ds::mention-input name="note" label="Note" :rows="5" error="Too short." :disabled="true" :items="[['id' => 2, 'label' => 'Bo']]" listLabel="People" emptyText="Nobody" />
                BLADE,
            'color-picker/all' => <<<'BLADE'
                <x-ds::color-picker name="brand" label="Brand colour" value="#336699" help="Used on buttons." />
                <x-ds::color-picker name="overlay" label="Overlay" value="rgb(15 23 42 / 50%)" :alpha="true" format="rgb" :eyedropper="true"
                    :swatches="['#2563eb' => 'Blue', '#16a34a' => 'Green']" contrastWith="#ffffff" wire:model.live="overlay" />
                <x-ds::color-picker name="tint" label="Tint" value="nonsense" format="hsl" error="Not a colour." x-model="tint" :swatches="['#64748b', '#d97706']" />
                <x-ds::color-picker name="off" label="Off" :disabled="true" placeholder="None" />
                <x-ds::color-picker name="label_colour" label="Label colour" :presetsOnly="true" value="#2563eb"
                    :swatches="['#64748b' => 'Grey', '#2563eb' => 'Blue', '#fde047' => 'Yellow']" help="Shown on the card." />
                <x-ds::color-picker name="pick" label="Pick" :presetsOnly="true" format="rgb" :disabled="true" error="Required." :swatches="['#000000', '#ffffff']" wire:model="pick" />
                BLADE,
            'slider/histogram' => <<<'BLADE'
                <x-ds::slider name="price" label="Price per night" :range="true" :value="[50, 200]" :max="500" step="10" lowLabel="Minimum price" highLabel="Maximum price"
                    :format="['prefix' => '$']" showValue="inline" :histogram="[3, 120, 480, 90, 410, 5, 0, 1, 250, 260, 30, 499, 500, 600, -4]" :buckets="10"
                    countLabel=":count stay|:count stays" :inputs="true" wire:model.live="price" />
                <x-ds::slider name="size" label="Size" :value="40" :histogram="[2, 5, 9, 4, 1]" :inputs="true" size="sm" />
                <x-ds::slider name="weight" label="Weight" :range="true" :histogram="[0, 0, 0]" :disabled="true" lowLabel="From" highLabel="To" />
                BLADE,
            'input/expanding' => <<<'BLADE'
                <form role="search"><x-ds::input name="q" label="Search" :expanding="true" :clearable="true" shortcut="/" /></form>
                <x-ds::input name="docs" aria-label="Search docs" :expanding="true" mode="overlay" placeholder="Search docs" wire:model.live="docs" />
                <x-ds::input name="off" label="Find" :expanding="true" :disabled="true" icon="funnel" />
                <x-ds::input name="plain" label="Plain" :expanding="false" />
                BLADE,
            'kbd/shortcut' => <<<'BLADE'
                <p>Press <x-ds::kbd shortcut="Shift+Mod+K" />, <x-ds::kbd shortcut="mod+/" separator="" class="ms-1" />, <x-ds::kbd shortcut="alt+arrowup" /> or <x-ds::kbd shortcut="" />.</p>
                BLADE,

            'sheet/snap' => <<<'BLADE'
                <x-ds::sheet open="show.places" title="Places" :snap="['25%', '60%', 'full']" initialSnap="60%" wire:key="places">
                    <x-ds::sheet-item href="/a" label="Cafe Nero" description="0.2 mi" />
                </x-ds::sheet>
                <x-ds::sheet open="show.map" title="Nearby" :snap="[120, '50%']" :modal="false" :dismissible="false" />
                <x-ds::sheet open="show.plain" :handle="false" :draggable="false">Body</x-ds::sheet>
                BLADE,
            'share-sheet/all' => <<<'BLADE'
                <x-ds::share-sheet url="https://example.com/r/q3" label="Share Q3 report" title="Q3 report" text="The numbers"
                    access="restricted" :accessOptions="['restricted' => 'Restricted', 'link' => 'Anyone with the link']"
                    :roles="['viewer' => 'Viewer', 'editor' => 'Editor']"
                    :people="[['id' => 1, 'name' => 'Maya Patel', 'email' => 'maya@example.com', 'role' => 'owner', 'locked' => true], ['id' => 2, 'name' => 'Omar Malik', 'email' => 'omar@example.com', 'avatar' => 'https://example.com/omar.jpg', 'role' => 'editor']]">
                    <x-slot:invite>
                        <x-ds::input name="email" label="Invite" placeholder="name@example.com" class="flex-1" />
                        <x-ds::button>Invite</x-ds::button>
                    </x-slot:invite>
                </x-ds::share-sheet>
                <x-ds::share-sheet url="https://example.com/x" :roles="['viewer' => 'Viewer']" :people="[['id' => 'u-9', 'name' => 'Ada', 'role' => 'viewer']]" />
                BLADE,
            'swipe-actions/all' => <<<'BLADE'
                <ul role="list">
                    <li>
                        <x-ds::swipe-actions :full="true" threshold="48">
                            <a href="/m/1" class="block px-4 py-3">Invoice overdue</a>
                            <x-slot:start><x-ds::swipe-action label="Archive" icon="archive-box" tone="accent" /></x-slot:start>
                            <x-slot:end>
                                <x-ds::swipe-action label="Flag" icon="flag" />
                                <x-ds::swipe-action label="Delete" icon="trash" tone="danger" type="submit" name="delete" value="1" />
                            </x-slot:end>
                        </x-ds::swipe-actions>
                    </li>
                    <li>
                        <x-ds::swipe-actions group="inbox" :disabled="true" moreLabel="Actions">
                            Plain row
                            <x-slot:end><x-ds::swipe-action label="Delete" tone="danger" /></x-slot:end>
                        </x-ds::swipe-actions>
                    </li>
                </ul>
                BLADE,
            'pull-refresh/all' => <<<'BLADE'
                <x-ds::pull-refresh label="Inbox" href="/inbox">
                    <p>Messages</p>
                </x-ds::pull-refresh>
                <x-ds::pull-refresh :refreshing="true" :button="false" :threshold="96" :timeout="0">Feed</x-ds::pull-refresh>
                <x-ds::pull-refresh button="Check for new" updatedLabel="Up to date">List</x-ds::pull-refresh>
                BLADE,

            // Batch 21. A tree table: open, closed with a closed child under
            // it, a link in the first cell, a parent named, a label.
            'table/tree' => <<<'BLADE'
                <x-ds::table tree label="Accounts" :columns="['Account', ['label' => 'Balance', 'align' => 'right']]">
                    <x-ds::table-row id="t-acme" :level="1" :open="true">
                        <x-ds::table-cell><a href="/acme">Acme Corp</a></x-ds::table-cell>
                        <x-ds::table-cell align="right">£12,400</x-ds::table-cell>
                    </x-ds::table-row>
                    <x-ds::table-row id="t-acme-uk" :level="2" parent="t-acme" :expandable="true">
                        <x-ds::table-cell>Acme UK</x-ds::table-cell>
                        <x-ds::table-cell align="right">£8,000</x-ds::table-cell>
                    </x-ds::table-row>
                    <x-ds::table-row id="t-london" :level="3" :hover="false">
                        <x-ds::table-cell>London</x-ds::table-cell>
                        <x-ds::table-cell align="right">£8,000</x-ds::table-cell>
                    </x-ds::table-row>
                    <x-ds::table-row id="t-globex" :level="1" :expandable="true">
                        <x-ds::table-cell>Globex</x-ds::table-cell>
                        <x-ds::table-cell align="right">£900</x-ds::table-cell>
                    </x-ds::table-row>
                </x-ds::table>
                <x-ds::table label="Plain, with a caption" :columns="['Name']">
                    <x-ds::table-row><x-ds::table-cell>One</x-ds::table-cell></x-ds::table-row>
                </x-ds::table>
                BLADE,

            'json-viewer/all' => <<<'BLADE'
                <x-ds::json-viewer label="Webhook payload" rootName="data" :linkify="true" :truncate="24" :maxItems="3" :maxHeight="12"
                    :data="['id' => 'evt_1', 'live' => false, 'amount' => 12.5, 'count' => 3, 'refunded' => null, 'url' => 'https://example.com/a?b=1&c=2', 'items' => [['id' => 1], ['id' => 2], ['id' => 3], ['id' => 4]], 'meta' => new stdClass, 'tags' => [], 'a b' => ['3' => 'three']]" />
                <x-ds::json-viewer json='{"b": 1, "a": [true, null]}' :sortKeys="true" :expand="true" :copy="false" />
                <x-ds::json-viewer json="{not json" label="Broken" />
                <x-ds::json-viewer :data="['deep' => ['deeper' => ['deepest' => [1, 2, 3]]], 'wide' => range(1, 6)]" :maxNodes="5" :expand="0" />
                <x-ds::json-viewer :data="42" />
                BLADE,

            'presence-stack/all' => <<<'BLADE'
                @php
                    $here = [
                        ['name' => 'Maya Patel', 'status' => 'online', 'activity' => 'typing…', 'tone' => 2],
                        ['name' => 'Sam Lee', 'status' => 'away', 'href' => '/u/sam', 'src' => '/sam.jpg'],
                        ['name' => 'Ola N', 'status' => 'busy', 'tone' => 'accent', 'initials' => 'ON'],
                        ['name' => 'Kim Ito', 'status' => 'offline', 'activity' => 'viewing'],
                    ];
                @endphp
                <x-ds::presence-stack :people="$here" label="On this page" :announce="true" />
                <x-ds::presence-stack :people="$here" :max="2" size="md" :total="9" />
                <x-ds::presence-stack :people="$here" :max="1" size="xs" href="/people" />
                <x-ds::presence-stack :people="$here" :max="3" size="lg" />
                BLADE,

            'avatar/status' => <<<'BLADE'
                <x-ds::avatar name="Ada Lovelace" status="online" size="xs" />
                <x-ds::avatar name="Ada Lovelace" status="away" size="sm" />
                <x-ds::avatar name="Ada Lovelace" status="busy" size="md" src="/ada.jpg" />
                <x-ds::avatar name="Ada Lovelace" status="offline" size="lg" :decorative="true" />
                <x-ds::avatar name="Acme" status="online" size="xl" :square="true" />
                <x-ds::avatar name="Ada Lovelace" status="unknown" />
                BLADE,

            'metric-ticker/all' => <<<'BLADE'
                @php
                    $figures = [
                        ['label' => 'MRR', 'value' => 48200, 'format' => ['prefix' => '$'], 'delta' => 3.2, 'trend' => [3, 4, 4, 6, 7], 'tone' => 'success', 'href' => '/mrr'],
                        ['label' => 'Error rate', 'value' => 0.42, 'format' => ['suffix' => '%', 'decimals' => 2], 'delta' => -12, 'rising' => 'bad', 'announce' => true],
                        ['label' => 'Queue', 'value' => 1204, 'delta' => 0, 'trend' => [9, 7, 8], 'tone' => 'warning'],
                        ['label' => 'Region', 'value' => 'eu-west'],
                    ];
                @endphp
                <x-ds::metric-ticker :items="$figures" label="Live" />
                <x-ds::metric-ticker :items="$figures" scroll="scroll" size="sm" :dividers="false" />
                <x-ds::metric-ticker :items="$figures" scroll="marquee" size="lg" pauseLabel="Pause figures" />
                BLADE,

            'stat-tile/rising-and-trend' => <<<'BLADE'
                <x-ds::stat-tile label="Time to close" value="2.4 days" :delta="-23" rising="bad" caption="from 3.1 days" />
                <x-ds::stat-tile label="Signups" value="480" :delta="12" :countUp="false">
                    <x-slot:trend class="h-8"><x-ds::sparkline :values="[30, 42, 38, 51, 48]" label="Signups" /></x-slot:trend>
                </x-ds::stat-tile>
                BLADE,

            'stat-tile/roll' => <<<'BLADE'
                <x-ds::stat-tile label="Users" value="2847" :roll="true" :delta="4" />
                <x-ds::stat-tile label="Rate" value="3.25" :roll="true" :countUp="false" />
                <x-ds::stat-tile label="Status" value="—" :roll="true" />
                BLADE,

            'photo-grid/all' => <<<'BLADE'
                @php
                    $photos = [
                        ['src' => '/p/harbour.jpg', 'thumb' => '/p/harbour-400.jpg', 'alt' => 'Boats in a harbour', 'width' => 1600, 'height' => 1067, 'caption' => 'Morning', 'srcset' => '/p/harbour-400.jpg 400w, /p/harbour-800.jpg 800w', 'sizes' => '(min-width: 640px) 33vw, 50vw'],
                        ['src' => '/p/forest.jpg', 'alt' => 'Pine trees', 'width' => 1067, 'height' => 1600, 'href' => '/albums/1/photos/2'],
                        (object) ['src' => '/p/dunes.jpg', 'alt' => 'Dunes', 'width' => 1600, 'height' => 900],
                        ['src' => '/p/city.jpg', 'decorative' => true, 'caption' => 'Rooftops'],
                        ['src' => '/p/lake.jpg', 'decorative' => true],
                        ['src' => '/p/meadow.jpg', 'alt' => 'Meadow', 'width' => 1000, 'height' => 1400],
                    ];
                @endphp
                <x-ds::photo-grid :photos="$photos" label="Trip" />
                <x-ds::photo-grid :photos="$photos" layout="masonry" :columns="4" gap="md" :rounded="false" />
                <x-ds::photo-grid :photos="$photos" layout="justified" gap="lg" :lightbox="true" :max="4" />
                <x-ds::photo-grid :photos="$photos" :columns="6" ratio="4:3" :max="3" moreHref="/albums/1" />
                <x-ds::photo-grid :photos="$photos" :columns="5" ratio="16:9" lightbox="shared" />
                <x-ds::photo-grid :photos="array_slice($photos, 0, 2)" :columns="1" ratio="3:4" />
                <x-ds::photo-grid :photos="array_slice($photos, 0, 2)" :columns="2" ratio="3:2" />
                BLADE,

            'lightbox/all' => <<<'BLADE'
                <a href="/p/a.jpg" x-ds-lightbox="shared" data-ds-lightbox-caption="A"><img src="/p/a-thumb.jpg" alt="A photo" /></a>
                <x-ds::lightbox name="shared" :thumbnails="true" :original="true" label="Image :n of :total" />
                <x-ds::lightbox name="other" :original="true" :download="true" :dismissible="false" />
                BLADE,

            'link-preview/all' => <<<'BLADE'
                <x-ds::link-preview url="https://www.example.com/post/1" title="A very long title that goes on and on, long enough to be clamped at two lines in a narrow column" description="What the page says about itself." image="https://example.com/og.png" site="Example" favicon="https://example.com/favicon.ico" author="Ada Lovelace" publishedAt="2026-12-03" />
                <x-ds::link-preview url="http://example.org" title="Card" image="/og/card.png" variant="card" target="_self" :publishedAt="new \DateTimeImmutable('2026-01-02')" />
                <x-ds::link-preview url="https://example.net/x" title="Compact" favicon="data:image/png;base64,AAAA" variant="compact" target="" />
                <x-ds::link-preview url="https://example.net/x" variant="compact" />
                <x-ds::link-preview url="https://example.com" :loading="true" />
                <x-ds::link-preview url="https://example.com" :loading="true" variant="card" />
                <x-ds::link-preview url="https://example.com" :loading="true" variant="compact" />
                <x-ds::link-preview url="https://example.com/gone" :failed="true" />
                <x-ds::link-preview url="javascript:alert(1)" title="Not a link" :failed="true" />
                <x-ds::link-preview url="javascript:alert(1)" title="Not a link" image="javascript:alert(2)" />
                <x-ds::link-preview url="data:text/html,hi" title="Not a link either" variant="card" />
                <x-ds::link-preview url="https://example.com" title="In a composer" :dismiss="true" dismissLabel="Remove" variant="row" />
                BLADE,

            'audio-player/all' => <<<'BLADE'
                <x-ds::audio-player src="/a/note.ogg" title="Voice note" artist="Maya Patel" :duration="252" :download="true"
                    :waveform="[0.1, 0.5, 0.9, 0.3, 0, 0.7]"
                    :cues="[['start' => 0, 'end' => 4.5, 'text' => 'Hi, it is Maya.', 'speaker' => 'Maya'], (object) ['start' => 4.5, 'text' => 'Call me back.'], ['text' => 'no start, dropped']]"
                    :tracks="[['src' => '/a/note.vtt', 'srclang' => 'en', 'label' => 'English', 'default' => true]]" />
                <x-ds::audio-player :sources="[['src' => '/a/call.opus', 'type' => 'audio/ogg'], ['src' => '/a/call.mp3']]" label="Call recording" :duration="3725" download="/a/call.zip" :speeds="[1, 2]" :independent="true" preload="none" />
                <x-ds::audio-player src="/a/clip.mp3" variant="compact" :waveform="[1, 2, 3]" />
                <x-ds::audio-player src="/a/clip.mp3" variant="compact">
                    <x-slot:transcript><p data-ds-audio-cue data-start="0" data-end="3" class="px-3 py-2">Hello.</p></x-slot:transcript>
                </x-ds::audio-player>
                BLADE,

            'dictation-button/all' => <<<'BLADE'
                <textarea id="notes"></textarea>
                <x-ds::dictation-button for="notes" />
                <x-ds::dictation-button for="notes" lang="en-GB" :continuous="true" :interim="true" :timeout="0" size="sm" variant="secondary" label="Speak" stopLabel="Stop" />
                <x-ds::dictation-button />
                BLADE,

            'reasoning/all' => <<<'BLADE'
                <x-ds::reasoning status="running" :maxHeight="6" :duration="4">
                    <p>The refund policy is in the handbook.</p>
                    <p>Checking the date the order was placed.</p>
                </x-ds::reasoning>
                <x-ds::reasoning status="running" :openWhileRunning="false" label="Considering">Hidden while it runs.</x-ds::reasoning>
                <x-ds::reasoning :duration="64">Thought text.</x-ds::reasoning>
                <x-ds::reasoning status="done" :duration="12" :open="true" doneLabel="Reasoned for :duration" :maxHeight="4">Open once done.</x-ds::reasoning>
                <x-ds::reasoning status="done" :collapseWhenDone="false">Stays as it was while running.</x-ds::reasoning>
                <x-ds::reasoning status="failed" :duration="0.4">A failed run reads as done.</x-ds::reasoning>
                <x-ds::reasoning status="nonsense" :maxHeight="'nonsense'">Unknown is pending, so running.</x-ds::reasoning>
                BLADE,

            'agent-status/all' => <<<'BLADE'
                <x-ds::agent-status label="Searching the workspace" detail="refund policy" :elapsed="72" :steps="[3, 7]" cancelHref="/runs/1/stop" />
                <x-ds::agent-status status="waiting" label="Needs your approval" variant="row" detail="Send an email to Maya" :elapsed="3725">
                    <x-slot:cancel><button type="submit">Stop</button></x-slot:cancel>
                </x-ds::agent-status>
                <x-ds::agent-status status="done" label="Answered" variant="inline" :elapsed="12.5" steps="7 of 7" cancelHref="/never-shown" />
                <x-ds::agent-status status="failed" detail="Rate limited" variant="row" tone="warning" />
                <x-ds::agent-status status="cancelled" :statusText="['cancelled' => 'Stopped by you']" />
                <x-ds::agent-status status="pending" variant="nonsense" :elapsed="'nonsense'" :steps="[1]" />
                BLADE,

            'tool-call/all' => <<<'BLADE'
                <x-ds::tool-call id="call-1" name="search_docs" icon="magnifying-glass" summary="3 results for “refunds”" :duration="1.24"
                    :arguments="['query' => 'refunds', 'limit' => 3]" result='{"hits": [{"id": 1}, {"id": 2}, {"id": 3}]}' :open="true" :maxHeight="8" :maxNodes="50" />
                <x-ds::tool-call name="read_file" status="running" arguments='{"path": "policy.md"}' />
                <x-ds::tool-call name="fetch" status="failed" :duration="30" error="Timed out after 30 seconds." arguments="https://example.com" />
                <x-ds::tool-call id="call-4" name="send_email" status="waiting" :arguments="(object) ['to' => 'maya@example.com']">
                    <x-slot:actions>
                        <x-ds::button size="sm">Approve</x-ds::button>
                        <x-ds::button size="sm" variant="secondary">Deny</x-ds::button>
                    </x-slot:actions>
                </x-ds::tool-call>
                <x-ds::tool-call name="export" result="Rows 1 to 500 of 12,000" :truncated="'/exports/7'" :copy="false" />
                <x-ds::tool-call name="noop" status="cancelled" :truncated="true" result="[not json" />
                <x-ds::tool-call-group>
                    <x-ds::tool-call name="a" />
                    <x-ds::tool-call name="b" status="failed" />
                </x-ds::tool-call-group>
                <x-ds::tool-call-group label="Ran :count tool|Ran :count tools" :open="true">
                    <x-ds::tool-call name="a" status="waiting" />
                </x-ds::tool-call-group>
                <x-ds::tool-call-group><x-ds::tool-call name="a" status="running" /></x-ds::tool-call-group>
                <x-ds::tool-call-group><x-ds::tool-call name="a" status="cancelled" /></x-ds::tool-call-group>
                BLADE,

            'agent-plan/all' => <<<'BLADE'
                <x-ds::agent-plan title="Answer the refund question">
                    <x-ds::agent-plan-step label="Read the policy" status="done" detail="Handbook, section 4" />
                    <x-ds::agent-plan-step label="Find the order" status="running">
                        <x-ds::agent-plan-step label="Search by email" status="done" />
                        <x-ds::agent-plan-step label="Search by number" status="running" />
                    </x-ds::agent-plan-step>
                    <x-ds::agent-plan-step label="Check the dates" status="failed" detail="The order has no date." />
                    <x-ds::agent-plan-step label="Ask a person" status="waiting" />
                    <x-ds::agent-plan-step label="Reply" />
                    <x-ds::agent-plan-step label="Close" status="cancelled" />
                </x-ds::agent-plan>
                <x-ds::agent-plan title="From rows" :collapsible="true" :open="false" progressText=":done/:total"
                    :steps="[['label' => 'One', 'status' => 'done'], (object) ['label' => 'Two', 'status' => 'pending', 'detail' => 'Next', 'substeps' => [['label' => 'Two a', 'status' => 'pending']]]]" />
                <x-ds::agent-plan title="Compact" variant="compact" :steps="[['label' => 'One', 'status' => 'done'], ['label' => 'Two', 'status' => 'pending']]" />
                <x-ds::agent-plan title="All done" variant="compact">
                    <x-ds::agent-plan-step label="One" status="done" />
                </x-ds::agent-plan>
                <x-ds::agent-plan title="Host picks the current one">
                    <x-ds::agent-plan-step label="One" status="pending" />
                    <x-ds::agent-plan-step label="Two" status="pending" :current="true" />
                </x-ds::agent-plan>
                <x-ds::agent-plan title="Empty" :steps="[]" />
                BLADE,

            'agent-timeline/all' => <<<'BLADE'
                <x-ds::agent-timeline label="Run 42" :fold="2">
                    <x-ds::agent-timeline-item type="message" title="You asked about a refund" time="2026-12-01T10:00:00Z" actor="Maya Patel">Can I get a refund?</x-ds::agent-timeline-item>
                    <x-ds::agent-timeline-item type="reasoning" :duration="4" :collapsed="true">
                        <x-ds::reasoning :duration="4">Short.</x-ds::reasoning>
                    </x-ds::agent-timeline-item>
                    <x-ds::agent-timeline-item type="tool" status="running" title="search_docs" :duration="1.5">
                        <x-ds::tool-call name="search_docs" status="running" />
                    </x-ds::agent-timeline-item>
                    <x-ds::agent-timeline-item type="handoff" status="waiting" title="Handed to Billing" :actor="['name' => 'Billing agent', 'square' => true]" time="Just now" datetime="2026-12-01T10:01:00Z" />
                    <x-ds::agent-timeline-item type="error" title="Rate limited" time="2026-12-01" />
                    <x-ds::agent-timeline-item status="pending" />
                    <x-ds::agent-timeline-item type="nonsense" status="cancelled" title="Stopped" />
                </x-ds::agent-timeline>
                <x-ds::agent-timeline label="Follow" density="compact" :follow="true" maxHeight="320" class="h-40">
                    <x-ds::agent-timeline-item type="message" title="Hello" />
                    <x-ds::agent-timeline-item type="message" status="failed" title="Not sent" />
                </x-ds::agent-timeline>
                <x-ds::agent-timeline label="Default height" :follow="true" :fold="5">
                    <x-ds::agent-timeline-item title="Only one" />
                </x-ds::agent-timeline>
                BLADE,

            'starter-prompts/all' => <<<'BLADE'
                <x-ds::starter-prompts for="composer" :prompts="['Summarise this thread', ['label' => 'Draft a reply', 'prompt' => 'Draft a polite reply to the last message', 'icon' => 'pencil-square'], ['label' => 'Open the guide', 'href' => '/guide'], ['label' => '   ']]" />
                <x-ds::starter-prompts variant="cards" :columns="3" label="Try asking" :hideLabel="true" name="q"
                    :prompts="[['label' => 'Plan a trip', 'description' => 'Three days, one city', 'icon' => 'map'], (object) ['label' => 'Explain a bill'], ['label' => 'Link', 'href' => '/x', 'description' => 'Goes somewhere']]" />
                <x-ds::starter-prompts variant="cards" :columns="1" :prompts="['One']" />
                <x-ds::starter-prompts variant="cards" :columns="4" :prompts="['One']" />
                <x-ds::starter-prompts variant="nonsense" :columns="'nonsense'" :prompts="[]" />
                BLADE,

            'sources/all' => <<<'BLADE'
                <p>Thirty days<x-ds::citation number="1" title="Refund policy" url="https://www.example.com/refunds" favicon="https://example.com/f.ico" snippet="Thirty days from delivery." />, unless opened<x-ds::citation number="2" anchor="m1-source" />.</p>
                <x-ds::citation number="3" title="No card" :preview="false" href="#elsewhere" nameText="Reference :number (:title)" />
                <x-ds::sources :max="2" layout="grid" anchor="m1-source"
                    :sources="[['title' => 'Refund policy', 'url' => 'https://www.example.com/refunds', 'favicon' => 'https://example.com/f.ico', 'snippet' => 'Thirty days.'], ['title' => 'Unsafe', 'url' => 'javascript:alert(1)', 'favicon' => 'javascript:alert(2)'], (object) ['title' => 'Third', 'url' => 'https://c.example.org', 'number' => 7]]" />
                <x-ds::sources layout="list" :sources="[['url' => 'https://only-a-url.example.com']]" />
                <x-ds::sources :collapsed="true" :open="true" summaryLabel=":count ref|:count refs"
                    :sources="[['title' => 'A', 'url' => 'https://a.example.com', 'favicon' => 'https://a.example.com/f.ico'], ['title' => 'B', 'url' => 'https://b.example.com']]" />
                <x-ds::sources :collapsed="true" :sources="[['title' => 'No icons', 'url' => 'https://n.example.com']]" />
                <x-ds::sources layout="nonsense" :sources="[]" />
                <x-ds::source-card number="4" title="Standalone" url="https://example.com/x" snippet="Shown." variant="detailed" target="_self" />
                <x-ds::source-card title="Bare, no number" url="https://example.com/y" :bare="true" anchor="" />
                BLADE,

            'response-feedback/all' => <<<'BLADE'
                <p id="answer-1">An answer.</p>
                <x-ds::response-feedback copy="#answer-1" :reasons="['wrong' => 'Not correct', 'Too long']" action="/feedback/1" value="down" />
                <x-ds::response-feedback value="up" :submitted="true" size="md" variant="muted" :showOnHover="true">
                    <x-ds::toolbar-button label="Regenerate" icon="arrow-path" :iconOnly="true" />
                </x-ds::response-feedback>
                <x-ds::response-feedback :comment="false" variant="floating" />
                <x-ds::response-feedback value="down" :submitted="true" :reasons="['Wrong']" />
                <x-ds::response-feedback value="nonsense" size="nonsense" variant="nonsense" />
                <x-ds::toolbar label="Ghost tray" variant="ghost" orientation="vertical"><x-ds::toolbar-button label="One" /></x-ds::toolbar>
                BLADE,

            'agent-handoff/all' => <<<'BLADE'
                <x-ds::agent-handoff :from="['name' => 'Research agent', 'initials' => 'RA']" :to="['name' => 'Maya Patel', 'kind' => 'human', 'src' => 'https://example.com/m.png']"
                    reason="A refund over the limit needs a person" summary="Order 1042, delivered 6 November." time="2026-12-01T10:00:00Z" timeFormat="relative" status="waiting">
                    <x-slot:actions><x-ds::button size="sm">Take over</x-ds::button></x-slot:actions>
                </x-ds::agent-handoff>
                <x-ds::agent-handoff from="Research agent" to="Writer" time="10:02" datetime="2026-12-01T10:02:00Z" status="done" :statusText="['done' => 'Accepted']">
                    <x-slot:summary><p>Notes, as markup.</p></x-slot:summary>
                </x-ds::agent-handoff>
                <x-ds::agent-handoff variant="divider" from="Research agent" to="Writer" time="10:02" reason="Research finished" status="running" text=":from passed the draft to :to">
                    <x-slot:actions><x-ds::button size="sm" variant="secondary">View</x-ds::button></x-slot:actions>
                </x-ds::agent-handoff>
                <x-ds::agent-handoff variant="nonsense" :from="(object) ['name' => 'Bot']" />
                BLADE,

            'generation-stats/all' => <<<'BLADE'
                <x-ds::generation-stats model="claude-sonnet" :inputTokens="1234" :outputTokens="356" :cachedTokens="1000" :duration="2400" cost="0.0042" finishReason="end_turn" :items="['Region' => 'eu', 'Empty' => '']" />
                <x-ds::generation-stats variant="popover" placement="bottom-end" model="claude-sonnet" :inputTokens="123456" :outputTokens="356" :duration="850" :compact="true" finishReason="max_tokens" />
                <x-ds::generation-stats variant="table" :outputTokens="12000" :duration="64000" :tokensPerSecond="5.5" cost="1.5" currency="EUR" locale="de" finishReason="content_filter" finishText="Ended: :reason" />
                <x-ds::generation-stats variant="nonsense" :inputTokens="'nonsense'" :duration="-1" />
                BLADE,

            'api-key-field/all' => <<<'BLADE'
                <x-ds::api-key-field provider="OpenAI" prefix="sk-" help="Find it under API keys in your dashboard." :test="true" status="invalid" message="Rejected: the key was revoked" />
                <x-ds::api-key-field provider="Anthropic" hint="sk-ant-…a1b2" status="valid" :test="true" action="/settings/keys" logo="https://example.com/logo.png" />
                <x-ds::api-key-field hint="key-…9f" status="checking" error="That key is too short." name="mistral_key" intent="intent[mistral]" :disabled="true">
                    <x-slot:logo><svg viewBox="0 0 20 20"><rect width="20" height="20" /></svg></x-slot:logo>
                    <x-slot:test><button type="button">Verify</button></x-slot:test>
                </x-ds::api-key-field>
                <x-ds::api-key-field label="Token" status="set" wire:model="token" />
                <x-ds::api-key-field action="/keys" status="nonsense" />
                <x-ds::provider-keys action="/settings/keys" description="Stored encrypted; shown masked."
                    :providers="[['id' => 'openai', 'provider' => 'OpenAI', 'hint' => 'sk-…a1b2', 'status' => 'valid', 'test' => true], (object) ['id' => 'anthropic', 'provider' => 'Anthropic', 'prefix' => 'sk-ant-']]" />
                <x-ds::provider-keys title="Keys" :providers="[['provider' => 'Local model']]" />
                BLADE,

            'provider-status/all' => <<<'BLADE'
                <x-ds::provider-status :providers="[
                    ['name' => 'OpenAI', 'status' => 'up', 'latency' => 412, 'checkedAt' => '2026-12-01T10:00:00Z', 'href' => 'https://status.example.com', 'logo' => 'https://example.com/l.png', 'uptime' => ['up', 'up', 'partial_outage', 'down', true, false, 'nonsense']],
                    (object) ['name' => 'Anthropic', 'status' => 'degraded', 'message' => 'Elevated errors'],
                ]">
                    <x-ds::provider-status-item name="Local" status="maintenance" href="javascript:alert(1)" :statusText="['maintenance' => 'Upgrading']">
                        <x-slot:logo><svg viewBox="0 0 20 20"><rect width="20" height="20" /></svg></x-slot:logo>
                    </x-ds::provider-status-item>
                </x-ds::provider-status>
                <x-ds::provider-status variant="grid" :providers="[['name' => 'A', 'status' => 'down'], ['name' => 'B', 'status' => 'unknown']]" />
                <x-ds::provider-status variant="inline" href="/status" :providers="[['name' => 'A', 'status' => 'ok']]" />
                <x-ds::provider-status variant="inline" :providers="[['name' => 'A', 'status' => 'major_outage'], ['name' => 'B', 'status' => 'degraded'], ['name' => 'C', 'status' => 'degraded']]" :summaryText="['overall.down' => 'Something is down']" />
                <x-ds::provider-status variant="inline" href="https://status.example.com"><x-ds::provider-status-item name="Slotted" status="maintenance" /></x-ds::provider-status>
                <x-ds::provider-status variant="inline" />
                <x-ds::provider-status variant="nonsense" />
                BLADE,

            // Batch 25: the shell parts.
            'top-nav/all' => <<<'BLADE'
                <x-ds::top-nav skipTo="main" :sticky="true" container="wide">
                    <x-slot:brand><a href="/">Acme</a></x-slot:brand>
                    <x-ds::top-nav-item href="/" label="Dashboard" :active="true" icon="home" />
                    <x-ds::top-nav-item href="/inbox" label="Inbox" badge="3" />
                    <x-ds::top-nav-item label="Reports" icon="chart-bar">
                        <x-ds::top-nav-item href="/reports/sales" label="Sales" />
                        <x-ds::top-nav-item href="/reports/costs" label="Costs" :active="true" />
                    </x-ds::top-nav-item>
                    <x-slot:actions><x-ds::button variant="ghost" iconOnly aria-label="Notifications, 3 unread" icon="bell" badge="3" /></x-slot:actions>
                </x-ds::top-nav>
                <x-ds::top-nav label="Docs" :collapseAt="null" :bordered="false" container="narrow">
                    <x-ds::top-nav-item href="/a" label="Guides" />
                </x-ds::top-nav>
                <x-ds::top-nav collapseAt="lg"><x-ds::top-nav-item href="/a" label="A" /></x-ds::top-nav>
                BLADE,
            'page-header/all' => <<<'BLADE'
                <x-ds::page-header title="Q3 revenue report" description="Every invoice paid between July and September." backHref="/reports" :bordered="true" :collapseActions="true"
                    :secondary="[['label' => 'Export', 'href' => '/export', 'icon' => 'arrow-down-tray'], ['label' => 'Archive', 'attributes' => ['wire:click' => 'archive']], ['label' => 'Delete', 'tone' => 'danger', 'attributes' => ['data-x' => 'a&b']]]">
                    <x-slot:breadcrumb>
                        <x-ds::breadcrumb><x-ds::breadcrumb-item href="/">Home</x-ds::breadcrumb-item><x-ds::breadcrumb-item>Reports</x-ds::breadcrumb-item></x-ds::breadcrumb>
                    </x-slot:breadcrumb>
                    <x-slot:meta><x-ds::badge tone="success">Published</x-ds::badge></x-slot:meta>
                    <x-slot:actions><x-ds::button>Share</x-ds::button></x-slot:actions>
                    <x-slot:tabs>
                        <x-ds::tabs label="Report" :navigation="true"><x-ds::tab href="/o" :active="true">Overview</x-ds::tab><x-ds::tab href="/i">Invoices</x-ds::tab></x-ds::tabs>
                    </x-slot:tabs>
                </x-ds::page-header>
                <x-ds::page-header title="A very long title that will not fit on one line in a narrow column" as="h2" :truncate="true" :sticky="true" />
                <x-ds::page-header title="Settings" as="h3"><x-slot:description>Saved <strong>automatically</strong>.</x-slot:description></x-ds::page-header>
                BLADE,
            'save-bar/all' => <<<'BLADE'
                <form id="settings-form"><x-ds::save-bar form="settings-form" /></form>
                <form><x-ds::save-bar message="Unsaved changes to Billing" saveLabel="Save billing" discardLabel="Reset" :guard="true" position="top" /></form>
                <x-ds::save-bar form="f2" :dirty="true" :saving="true" />
                <x-ds::save-bar form="f3" :dirty="false" error="The name is already taken." />
                BLADE,
            'selection-bar/all' => <<<'BLADE'
                <form id="bulk" method="post">
                    <x-ds::selection-bar for="bulk-table" :count="1" :total="1240">
                        <x-ds::button type="submit" formaction="/archive" variant="secondary" size="sm">Archive</x-ds::button>
                        <x-ds::button type="submit" formaction="/delete" variant="danger" size="sm">Delete</x-ds::button>
                    </x-ds::selection-bar>
                    <x-ds::table id="bulk-table" selectable :columns="['Invoice', ['label' => 'Total', 'align' => 'right']]">
                        <x-ds::table-row value="42" selectLabel="Select invoice 42" :selected="true"><x-ds::table-cell>42</x-ds::table-cell><x-ds::table-cell align="right">£120</x-ds::table-cell></x-ds::table-row>
                        <x-ds::table-row value="43" selectLabel="Select invoice 43"><x-ds::table-cell>43</x-ds::table-cell><x-ds::table-cell align="right">£80</x-ds::table-cell></x-ds::table-row>
                        <x-ds::table-row :hover="false"><x-ds::table-cell colspan="3">No more</x-ds::table-cell></x-ds::table-row>
                    </x-ds::table>
                </form>
                <x-ds::selection-bar position="floating" countLabel=":count chosen" clearLabel="Clear" form="bulk" />
                <x-ds::table selectable selectName="ids[]" selectModel="$wire.selected" selectAllLabel="Choose all"><x-ds::table-row value="a&b"><x-ds::table-cell>A</x-ds::table-cell></x-ds::table-row></x-ds::table>
                BLADE,
            'file-upload/rows' => <<<'BLADE'
                <x-ds::file-upload name="docs[]" label="Documents" :multiple="true" :files="[
                    ['id' => 1, 'name' => 'report.pdf', 'size' => 482000, 'status' => 'uploading', 'progress' => 40],
                    ['id' => 2, 'name' => 'scan.tiff', 'status' => 'uploading'],
                    ['id' => 3, 'name' => 'q3.csv', 'size' => 12000, 'status' => 'failed', 'error' => 'Over 10 MB.'],
                    ['id' => 4, 'name' => 'logo.png', 'size' => 3200000, 'status' => 'done', 'href' => '/files/4', 'thumbnail' => '/files/4/thumb.png'],
                    ['id' => 5, 'name' => 'kept.txt', 'status' => 'done', 'removable' => false],
                ]">
                    <x-ds::file-upload-item id="6" name="notes.txt" status="queued" :statusText="['queued' => 'In line']" removeLabel="Delete" />
                </x-ds::file-upload>
                <x-ds::file-upload name="none" label="Empty rows" :files="[]" summaryLabel=":done/:total" listLabel="Files" />
                BLADE,
            'notification-list/all' => <<<'BLADE'
                <x-ds::notification-list :unread="2" footerHref="/notifications">
                    <x-slot:actions><x-ds::button variant="ghost" size="sm">Mark all as read</x-ds::button></x-slot:actions>
                    <x-ds::notification-group label="Today">
                        <x-ds::notification-item id="7" title="Maya commented on Q3 report" href="/reports/3#c7" :unread="true" time="2026-12-01T09:00:00Z" :dismissible="true" icon="chat-bubble-left">Looks good to me.</x-ds::notification-item>
                        <x-ds::notification-item id="8" title="Sam invited you to Globex" tone="accent" icon="user-plus" time="10 min ago" datetime="2026-12-01T09:50:00Z" :unread="true">
                            <x-slot:actions><x-ds::button size="sm">Accept</x-ds::button><x-ds::button size="sm" variant="secondary">Decline</x-ds::button></x-slot:actions>
                        </x-ds::notification-item>
                    </x-ds::notification-group>
                    <x-ds::notification-group label="Earlier">
                        <x-ds::notification-item title="Export ready" tone="success" icon="check-circle" href="/exports/1" readLabel="Read" dismissLabel="Hide" unreadLabel="New">
                            <x-slot:avatar><x-ds::avatar name="Maya Patel" size="sm" /></x-slot:avatar>
                        </x-ds::notification-item>
                    </x-ds::notification-group>
                </x-ds::notification-list>
                <x-ds::notification-list title="Alerts" emptyTitle="Nothing here" emptyDescription="New alerts land here.">
                    <x-slot:footer><a href="/settings">Settings</a></x-slot:footer>
                </x-ds::notification-list>
                <x-ds::notification-list id="n-flat"><x-ds::notification-item title="Flat row" tone="danger" icon="exclamation-triangle" /></x-ds::notification-list>
                BLADE,
            'button/badge' => <<<'BLADE'
                <x-ds::button variant="ghost" iconOnly aria-label="Notifications, 3 unread" icon="bell" badge="3" />
                <x-ds::button variant="secondary" badge="120">Inbox</x-ds::button>
                <x-ds::button variant="ghost" iconOnly aria-label="Notifications, new" icon="bell" :badge="true" />
                <x-ds::button :badge="false">No badge</x-ds::button>
                BLADE,

            // Not a visual component, but it renders inside a host's layout and
            // so inside a Livewire render too; this puts it through the markers
            // test with everything else.
            'scripts/include' => <<<'BLADE'
                <x-ds::scripts />
                <x-ds::scripts nonce="abc123" />
                <x-ds::scripts inline />
                <x-ds::theme-script />
                <x-ds::theme-script storageKey="app-theme" nonce="abc123" />
                BLADE,
        ];
    }
}
