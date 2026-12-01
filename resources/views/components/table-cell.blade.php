@props([
    'align' => 'left',
    /** Stop the cell wrapping. Right for dates and counts, wrong for prose. */
    'nowrap' => false,
])

{{--
    A class passed in joins the cell's own. Printed beside @class it was a
    second class attribute, which the browser drops. The rest of the bag
    goes where it always did, so a cell given no class is unchanged.
--}}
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
