@aware([
    /*
     * Set only inside a ds::sidebar: whether it collapses and how it starts.
     * A key no caller writes (see View/Components/Sidebar.php), so an item
     * anywhere else renders exactly as before.
     */
    'dsSidebar' => null,
])

@props([
    'href',
    'label',
    'active' => false,
    /**
     * Alpine expression that is true when the rail is collapsed to icons.
     * Passed in rather than assumed: one shell has hover-to-peek and a studio
     * mode, the other has neither, and a presentation component should not know
     * which store either of them uses.
     *
     * Null renders a permanently expanded item. Inside a collapsible
     * ds::sidebar it is the sidebar's `collapsed`, unless set here.
     */
    'collapsedWhen' => null,
    /**
     * Whether the rail STARTS collapsed: the classes and the hidden label
     * are rendered for it, so a rail restored from a cookie is right on the
     * first paint, before (and without) Alpine. Inside a ds::sidebar, the
     * sidebar's starting state unless set here.
     */
    'collapsed' => null,
    /** Wrap the icon in a tinted chip. The admin shell does; the user shell does not. */
    'chip' => false,
    /** Trailing count, e.g. open tickets. Hidden with the label when collapsed. */
    'badge' => null,
])

@php
    // The active item is a raised white card, not a coloured one. Colour alone
    // would have to fight the icon and the label for the same signal; a change
    // of elevation reads instantly and survives both themes.
    $state = $active
        ? 'border-border-strong bg-surface text-fg shadow-raised'
        : 'border-transparent text-fg-body hover:bg-fg/5 hover:text-fg';

    $iconState = $active ? 'text-fg-body' : 'text-fg-subtle';

    // 14/20 rather than the body 14/24: a nav rail is a list of short labels and
    // the looser leading makes every row four pixels taller for nothing.
    //
    // The focus ring is drawn inside the item because a rail scrolls, and a
    // scrolling box clips an outer ring at its sides.
    $base = 'flex items-center rounded-control border text-left text-section font-medium motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring';

    $expandedClasses = 'w-full gap-3 px-2 py-2';
    $collapsedClasses = 'size-8 justify-center p-2';

    if ($collapsedWhen === null && ($dsSidebar['collapsible'] ?? false)) {
        $collapsedWhen = $dsSidebar['expression'];
    }
    $collapsed = (bool) ($collapsed ?? ($dsSidebar['collapsed'] ?? false));

    // Both sets drawn by the server for the state it starts in, then swapped
    // by the OBJECT form of :class: the string form only adds, so the
    // server's padding would have stayed on a collapsed item.
    $sizing = $collapsed ? $collapsedClasses : $expandedClasses;
    $hidden = $collapsed ? ' style="display: none"' : '';
@endphp

<a
    href="{{ $href }}"
    @if ($collapsedWhen)
        :class="{ '{{ $collapsedClasses }}': {{ $collapsedWhen }}, '{{ $expandedClasses }}': !({{ $collapsedWhen }}) }"
    @endif
    @if ($active) aria-current="page" @endif
    title="{{ $label }}"
    {{ $attributes->class([$base, $state, $sizing]) }}
>
    @isset($icon)
        @if ($chip)
            {{-- The chipped icon keeps ONE colour whatever the state. The chip is
                 already a container; making it also change colour gives the active
                 item three simultaneous signals (card, chip, icon) for one fact. --}}
            <span class="flex size-5 shrink-0 items-center justify-center rounded-chip bg-surface-sunken text-fg-muted">
                {{ $icon }}
            </span>
        @else
            <span class="shrink-0 {{ $iconState }}">{{ $icon }}</span>
        @endif
    @endisset

    <span
        {!! $hidden !!}@if ($collapsedWhen) x-show="!({{ $collapsedWhen }})" @endif
        class="truncate"
    >{{ $label }}</span>

    @if ($badge)
        <span
            {!! $hidden !!}@if ($collapsedWhen) x-show="!({{ $collapsedWhen }})" @endif
            class="ms-auto shrink-0"
        >{{ $badge }}</span>
    @endif
</a>
