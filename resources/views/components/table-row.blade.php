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
    /**
     * In a ds::table with `selectable`: what this row's box posts. A row
     * without one draws no box, so give a full-width row (an empty message)
     * a colspan that counts the box's column.
     */
    'value' => null,
    /** Its box starts checked. */
    'selected' => false,
    /** The box's accessible name: "Select Invoice 42", not "Select" forty times. */
    'selectLabel' => null,
])

@aware([
    'selectable' => false,
    'selectName' => 'selected[]',
    'selectModel' => null,
])

@if ($level === null && $selectable && $value !== null)
@php
    // A stable id, from the field and the value: Livewire keys a morph by
    // id, and a random one would replace every box on every response.
    $box = new \Illuminate\View\ComponentAttributeBag(array_filter([
        'id' => 'ds-select-'.substr(md5($selectName.'|'.$value), 0, 10),
        'name' => e($selectName),
        'value' => e((string) $value),
        'data-ds-select-row' => true,
        'x-model' => $selectModel ? e($selectModel) : null,
    ], fn ($v) => $v !== null));
@endphp
<tr {{ $attributes->class([
    'has-[[data-ds-select-row]:checked]:bg-accent-wash',
    'motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-surface-subtle' => $hover,
]) }}>
    <td class="w-12 px-4 py-3"><x-ds::checkbox :label="$selectLabel ?? 'Select '.$value" :hideLabel="true" :checked="$selected" :attributes="$box" /></td>
    {{ $slot }}
</tr>
@elseif ($level === null)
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
            // nothing could open it again, so every row shows. Nor with
            // Alpine and no include: the tree table is then set aside and
            // marked data-ds-missing (Support\Behaviour), which shows them.
            '[@media(scripting:enabled)]:data-ds-row-hidden:hidden [[data-ds-missing]_&]:data-ds-row-hidden:table-row',
            'motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter hover:bg-surface-subtle' => $hover,
        ]);
@endphp
<tr {!! $head !!} {{ $row }}>
    {!! $cells !!}
</tr>
@endif
