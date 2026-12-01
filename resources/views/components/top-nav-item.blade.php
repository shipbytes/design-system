@props([
    /** Where it goes. Left out on an item with links in its slot, which is then a disclosure. */
    'href' => null,
    'label',
    /** The page the reader is on: aria-current="page". On a disclosure, its summary is drawn current when a link in it is. */
    'active' => false,
    /** Heroicon name, before the label. */
    'icon' => null,
    /** A count or a word after the label, e.g. "3" or "New". */
    'badge' => null,
])

@php
    $links = trim((string) $slot);
    $disclosure = $links !== '';

    /*
     * One look, three places, read from where the item sits: in the bar; in
     * the drawer the bar collapses into (data-ds-top-nav-menu), full width;
     * in a disclosure's panel (data-ds-top-nav-panel), as a menu row. The
     * ring is drawn inside in the two lists, whose edges clip.
     */
    $item = implode(' ', [
        'inline-flex items-center gap-2 rounded-control px-3 py-2 text-body font-medium whitespace-nowrap',
        'text-fg-muted hover:bg-fg/5 hover:text-fg aria-[current=page]:bg-fg/5 aria-[current=page]:text-fg data-current:bg-fg/5 data-current:text-fg',
        'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring',
        'motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter',
        'in-data-[ds-top-nav-menu]:flex in-data-[ds-top-nav-menu]:w-full in-data-[ds-top-nav-menu]:focus-visible:-outline-offset-2',
        'in-data-[ds-top-nav-panel]:flex in-data-[ds-top-nav-panel]:w-full in-data-[ds-top-nav-panel]:rounded-none in-data-[ds-top-nav-panel]:font-normal in-data-[ds-top-nav-panel]:text-fg-body in-data-[ds-top-nav-panel]:focus-visible:-outline-offset-2',
    ]);

    // A link in the panel is the current page: the summary says so in its
    // look. Not in aria: the link itself carries aria-current.
    $current = $active || ($disclosure && str_contains($links, 'aria-current="page"'));

    $recipe = \Shipbytes\BladeUi\Support\Popover::recipe();
@endphp

<li {{ $attributes->class(['relative', 'in-data-[ds-top-nav-menu]:w-full in-data-[ds-top-nav-panel]:w-full']) }}>
    @if ($disclosure)
        {{--
            A disclosure, not a menu: links in a list, reached by Tab, opened
            by a native details element, so it opens and closes with no
            script at all. With Alpine it also closes on Escape and on a
            press or focus outside, and x-ds-anchor (an enhancement) keeps the
            panel on screen. In the drawer the panel opens in place.
        --}}
        <details
            class="group/disclosure"
            x-data="{ open: false }"
            x-on:toggle="open = $el.open"
            x-on:click.outside="$el.open = false"
            x-on:focusout="if ($event.relatedTarget && ! $el.contains($event.relatedTarget)) $el.open = false"
            x-on:keydown.escape="if ($el.open) { $event.stopPropagation(); $el.open = false; $el.querySelector('summary').focus() }"
        >
            <summary class="{{ $item }} cursor-pointer list-none" @if ($current) data-current @endif>
                @if ($icon)<x-ds::icon :name="$icon" size="4" class="shrink-0" />@endif
                <span>{{ $label }}</span>
                @if (filled($badge))<x-ds::badge>{{ $badge }}</x-ds::badge>@endif
                <x-ds::icon name="chevron-down" variant="mini" size="4" class="shrink-0 text-fg-subtle group-open/disclosure:rotate-180 motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter in-data-[ds-top-nav-menu]:ms-auto" />
            </summary>
            <ul
                data-ds-top-nav-panel
                data-side="bottom"
                x-ds-anchor="{ open: open && ! $el.closest('[data-ds-top-nav-menu]'), reference: $el.previousElementSibling, placement: 'bottom-start' }"
                class="{{ $recipe['placements']['bottom-start'] }} z-50 min-w-52 overflow-hidden rounded-control border border-border bg-surface py-1 shadow-float in-data-[ds-top-nav-menu]:static in-data-[ds-top-nav-menu]:mt-1 in-data-[ds-top-nav-menu]:min-w-0 in-data-[ds-top-nav-menu]:border-0 in-data-[ds-top-nav-menu]:py-0 in-data-[ds-top-nav-menu]:ps-4 in-data-[ds-top-nav-menu]:shadow-none"
            >
                {{ $slot }}
            </ul>
        </details>
    @else
        <a href="{{ $href }}" class="{{ $item }}" @if ($active) aria-current="page" @endif>
            @if ($icon)<x-ds::icon :name="$icon" size="4" class="shrink-0" />@endif
            <span>{{ $label }}</span>
            @if (filled($badge))<x-ds::badge>{{ $badge }}</x-ds::badge>@endif
        </a>
    @endif
</li>
