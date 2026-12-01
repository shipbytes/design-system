@props([
    'align' => 'left',
    /** Stop the cell wrapping. Right for dates and counts, wrong for prose. */
    'nowrap' => false,
    /**
     * The cell names its row: a `<th scope="row">`, in the heading colour, so
     * a screen reader moving down a column hears "Acme Corp, Plan, Team"
     * rather than a bare value. Usually the first cell, the row's name.
     */
    'rowHeader' => false,
])

{{--
    A class passed in joins the cell's own. Printed beside @class it was a
    second class attribute, which the browser drops. The rest of the bag
    goes where it always did, so a cell given no class is unchanged.
--}}
@if ($rowHeader)
<th scope="row" @class([
    'px-4 py-3 text-body font-medium text-fg',
    'text-left' => $align === 'left',
    'text-center' => $align === 'center',
    'text-right' => $align === 'right',
    'whitespace-nowrap' => $nowrap,
    (string) $attributes->get('class') => $attributes->has('class'),
]) {{ $attributes->except('class') }}>
    {{ $slot }}
</th>
@else
<td @class([
    'px-4 py-3 text-body text-fg-body',
    'text-left' => $align === 'left',
    'text-center' => $align === 'center',
    'text-right' => $align === 'right',
    'whitespace-nowrap' => $nowrap,
    (string) $attributes->get('class') => $attributes->has('class'),
]) {{ $attributes->except('class') }}>
    {{ $slot }}
</td>
@endif
