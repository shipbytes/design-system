@props([
    /**
     * The id of what holds the rows: a ds::table with `selectable`, or any
     * element around one. Left out, the form the bar sits in.
     */
    'for' => null,
    /** How many are selected now, from the server: the count before the script runs, and the bar's state without it. */
    'count' => 0,
    /** The count's words. `:count` is replaced. */
    'countLabel' => ':count selected',
    /** The region's name. */
    'label' => 'Bulk actions',
    'clearLabel' => 'Clear selection',
    /**
     * How many rows match across every page. Given, and larger than the
     * page, the script offers to select them all once every row on the page
     * is checked; chosen, the form posts `allName` = 1.
     */
    'total' => null,
    'allLabel' => 'Select all :total',
    'allSelectedLabel' => 'All :total selected',
    'allName' => 'all',
    /** The id of the form the bar's hidden field belongs to, when the bar sits outside it. */
    'form' => null,
    /** inline: a row above the table | floating: a card at the foot of the window. */
    'position' => 'inline',
])

@php
    $count = max(0, (int) $count);
    $total = is_numeric($total) ? (int) $total : null;
    $totalText = $total !== null ? number_format($total) : '';
    $state = \Shipbytes\BladeUi\Support\Behaviour::data('dsSelectionBar', array_filter([
        'for' => $for,
        'total' => $total,
    ], fn ($v) => $v !== null));

    $positions = [
        'inline' => 'rounded-control border border-border bg-surface-subtle px-4 py-2',
        // Above the content, clear of the home indicator on a phone.
        'floating' => 'fixed inset-x-0 bottom-[max(--spacing(4),env(safe-area-inset-bottom))] z-40 mx-auto w-fit max-w-[calc(100%-2rem)] rounded-panel border border-border bg-surface px-4 py-2 shadow-overlay',
    ];

    $link = 'rounded-chip text-body font-medium text-accent hover:text-accent-hover hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring cursor-pointer';
@endphp

{{--
    A region, not a toolbar: role="toolbar" promises arrow keys between its
    buttons, and these are ordinary buttons reached by Tab. Hidden at none
    only where scripts run, since without one nothing could show it again.
--}}
<div
    role="region"
    aria-label="{{ $label }}"
    x-data="{{ $state }}"
    data-ds-selection-bar
    data-ds-selection="{{ $count > 0 ? 'some' : 'none' }}"
    {{ $attributes->class(['flex flex-wrap items-center gap-x-4 gap-y-2 text-body text-fg-body [@media(scripting:enabled)]:data-[ds-selection=none]:hidden', $positions[$position] ?? $positions['inline']]) }}
>
    <span
        data-ds-selection-count
        data-ds-template="{{ $countLabel }}"
        data-ds-all-template="{{ str_replace(':total', $totalText, $allSelectedLabel) }}"
        class="font-medium tabular-nums text-fg"
    >{{ str_replace(':count', (string) $count, $countLabel) }}</span>

    @if ($total !== null)
        <button type="button" data-ds-selection-all hidden class="{{ $link }}">{{ str_replace(':total', $totalText, $allLabel) }}</button>
        <input type="hidden" name="{{ $allName }}" value="1" disabled data-ds-selection-all-input @if ($form) form="{{ $form }}" @endif />
    @endif

    {{-- Shown by the script, which is what empties the boxes. --}}
    <button type="button" data-ds-selection-clear hidden class="{{ $link }}">{{ $clearLabel }}</button>

    <div class="ms-auto flex flex-wrap items-center gap-2">
        {{ $slot }}
    </div>

    <span role="status" class="sr-only" data-ds-selection-status></span>
</div>
