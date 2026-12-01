@props([
    /** The task, in words: "Connect your domain". */
    'label',
    /** What it involves, shown when the item is open. */
    'description' => null,
    /** Done, as the host has detected it. Rendered, never ticked by the reader. */
    'done' => false,
    /** Where the task is done. Draws a button in the open item. */
    'href' => null,
    /** That button's words. */
    'actionLabel' => 'Start',
    /** Open this item. Without one, the checklist opens its first item not done. */
    'current' => false,
    /** Not needed to finish: left out of "3 of 5", and marked Optional. */
    'optional' => false,
    /** The state, as read aloud before the label. */
    'doneText' => 'Done',
    'todoText' => 'Not done',
    'optionalText' => 'Optional',
])

@php
    $done = (bool) $done;
    $optional = (bool) $optional;

    /*
     * The checklist learns about its items from what they leave in its slot,
     * as chip-group does: a component's slot has rendered before the
     * component runs. data-ds-checklist-item counts "3 of 5"; the pending
     * marker on a required item not done lets the list open the first one,
     * and data-ds-checklist-group becomes the details' shared name there, so
     * one item opens at a time. See checklist.blade.php.
     */
    $state = ($optional ? 'optional-' : '').($done ? 'done' : 'todo');
    $expandable = ($description !== null && $description !== '') || $href || isset($action);
    $pending = ! $done && ! $optional && ! $current ? ($expandable ? 'open' : 'row') : null;

    // Internal values only, so written straight into the tag.
    $marks = new \Illuminate\Support\HtmlString(
        'data-ds-checklist-item="'.$state.'"'
        .($pending ? ' data-ds-checklist-pending="'.$pending.'"' : '')
        .($current ? ($expandable ? ' open' : '').' data-ds-current' : '')
    );

    $row = 'flex w-full items-center gap-3 px-4 py-3 text-start';
    $words = $done ? $doneText : $todoText;
@endphp

<li data-ds-checklist-row>
    @if ($expandable)
        {{-- A native disclosure: it opens with no script, find-in-page opens it,
             and a shared name makes the items an exclusive accordion. --}}
        <details class="group/item" {{ $marks }} data-ds-checklist-group>
            <summary
                class="{{ $row }} cursor-pointer list-none motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-fg/5 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring"
                data-ds-checklist-summary
            >
    @else
        <div class="{{ $row }}" {{ $marks }}>
    @endif
                @if ($done)
                    <x-ds::icon name="check-circle" variant="solid" size="5" class="shrink-0 text-success" />
                @else
                    {{-- Dashed for optional; accent on the item the reader is on. --}}
                    <span @class([
                        'm-px size-[18px] shrink-0 rounded-full border-2',
                        'border-dashed border-border-strong' => $optional,
                        'border-border-strong in-data-[ds-current]:border-accent' => ! $optional,
                    ]) aria-hidden="true"></span>
                @endif

                <span class="min-w-0 flex-1">
                    <span class="sr-only">{{ $words }}: </span>
                    <span @class([
                        'text-body',
                        'text-fg-muted' => $done,
                        'font-medium text-fg' => ! $done,
                    ])>{{ $label }}</span>
                    @if ($optional)
                        <span class="ms-1.5 text-meta text-fg-muted">{{ $optionalText }}</span>
                    @endif
                </span>

                @if ($expandable)
                    <x-ds::icon name="chevron-down" variant="mini" size="5" class="shrink-0 text-fg-muted group-open/item:rotate-180 motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter" />
                @endif
    @if ($expandable)
            </summary>

            <div class="flex flex-col items-start gap-3 ps-12 pe-4 pb-4 text-body text-fg-muted">
                @if ($description !== null && $description !== '')
                    <p>{{ $description }}</p>
                @endif
                @if ($href || isset($action))
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($href)
                            <x-ds::button :href="$href" size="sm" :variant="$done ? 'secondary' : 'primary'">{{ $actionLabel }}</x-ds::button>
                        @endif
                        {{ $action ?? '' }}
                    </div>
                @endif
            </div>
        </details>
    @else
        </div>
    @endif
</li>
