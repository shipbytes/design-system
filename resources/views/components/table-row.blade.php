@props([
    /**
     * Rows hover by default because in practice almost every row in this app is
     * clickable somewhere. Pass false for a genuinely inert row — a hover
     * affordance on something that does nothing is a lie.
     */
    'hover' => true,
    /**
     * In a ds::table with `tree`: how deep the row is, 1 for the top. Left
     * out, the row is a plain table row and renders as it always has.
     */
    'level' => null,
    /** It has rows under it, or will when the host loads them on `expand`. Draws the toggle. */
    'expandable' => false,
    /** Its rows show. Implies `expandable`. */
    'open' => false,
    /**
     * The `id` of the row it belongs under. Optional, since level and order
     * say it already: given, the table checks the order agrees, and throws
     * when a sort has carried a child away from its parent.
     */
    'parent' => null,
])

@if ($level === null)
<tr {{ $attributes->class(['motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-surface-subtle' => $hover]) }}>
    {{ $slot }}
</tr>
@else
@php
    $level = max(1, (int) $level);
    $toggle = $expandable || $open;

    /*
     * The table finds every row by these, written together and in this
     * order, and rewrites the place among siblings, the tab stop and the
     * hidden flag once it has them all (Support\TreeGrid). Every row is one
     * of one here. Escaped by hand: this is echoed raw.
     */
    $head = 'data-ds-treegrid-row="'.e((string) $attributes->get('id', '')).'" aria-level="'.$level.'" aria-setsize="1" aria-posinset="1"'
        .($toggle ? ' aria-expanded="'.($open ? 'true' : 'false').'"' : '')
        .($parent !== null ? ' data-ds-parent="'.e((string) $parent).'"' : '')
        .' tabindex="-1"';

    $cells = \Shipbytes\BladeUi\Support\TreeGrid::firstCell(
        (string) $slot,
        fn (string $name) => view('ds::partials.treegrid-toggle', ['name' => $name, 'toggle' => $toggle])->render(),
    );

    $row = $attributes
        ->merge(['style' => "--ds-level: {$level}"])
        ->class([
            'group/row focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring',
            // Hidden under a closed row only where scripts run: with them off
            // nothing could open it again, so every row shows.
            '[@media(scripting:enabled)]:data-ds-row-hidden:hidden',
            'motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-surface-subtle' => $hover,
        ]);
@endphp
<tr {!! $head !!} {{ $row }}>
    {!! $cells !!}
</tr>
@endif
