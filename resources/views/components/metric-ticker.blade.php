@props([
    /**
     * The figures, in order: rows of ['label' => 'MRR', 'value' => 48200,
     * 'format' => ['prefix' => '$'], 'delta' => 3.2, 'trend' => [values…],
     * 'href' => …, 'tone' => success|warning|danger|accent|neutral,
     * 'rising' => good|bad, 'announce' => true], arrays or objects. `label`
     * and `value` are needed. `delta` is a percentage, as on ds::stat-tile,
     * and `rising="bad"` paints its rise as bad news, as there; `trend` draws a
     * sparkline in the item's `tone`; `announce` makes that ONE figure a
     * polite live region, for a number someone is waiting on.
     */
    'items' => [],
    /** sm | md | lg: the figures at body, title or display size. */
    'size' => 'md',
    /** The strip's name: "Live metrics". */
    'label' => 'Metrics',
    /** A rule between the items. */
    'dividers' => true,
    /**
     * wrap (onto more lines), scroll (one line, scrolled sideways, snapping
     * to each item) or marquee (one line, moving, with a pause button;
     * paused on hover and focus, and a scrolling row under reduced motion).
     */
    'scroll' => 'wrap',
    /** The pause button's name, for `marquee`. */
    'pauseLabel' => 'Pause',
])

@php
    $items = collect($items)->values();
    $size = in_array($size, ['sm', 'md', 'lg'], true) ? $size : 'md';
    $mode = in_array($scroll, ['wrap', 'scroll', 'marquee'], true) ? $scroll : 'wrap';

    $counter = ['sm' => 'md', 'md' => 'lg', 'lg' => 'xl'][$size];
    $pad = ['sm' => 'px-3 py-1.5', 'md' => 'px-4 py-2', 'lg' => 'px-5 py-3'][$size];

    // As ds::stat-tile, and for its reasons: no change is neutral with no
    // sign, and a delta is never colour alone, so an arrow says which way.
    $chips = [
        1 => ['bg-success-tint text-on-success-tint', '+', 'arrow-up'],
        -1 => ['bg-danger-tint text-on-danger-tint', '', 'arrow-down'],
        0 => ['bg-neutral-tint text-on-neutral-tint', '', null],
    ];

    $rows = $items->map(function ($item) use ($chips) {
        $delta = data_get($item, 'delta');
        $trend = data_get($item, 'trend');
        $tone = data_get($item, 'tone');
        $way = $delta === null ? null : (float) $delta <=> 0.0;
        $chip = $way === null ? null : $chips[$way];
        // `rising: bad` swaps the two tones, never the sign or the arrow.
        if ($way !== null && $way !== 0 && data_get($item, 'rising') === 'bad') {
            $chip[0] = $chips[-$way][0];
        }

        return [
            'label' => (string) data_get($item, 'label', ''),
            'value' => data_get($item, 'value'),
            'format' => (array) data_get($item, 'format', []),
            'delta' => $delta,
            'chip' => $chip,
            'trend' => is_iterable($trend) ? $trend : null,
            'tone' => in_array($tone, ['neutral', 'accent', 'success', 'warning', 'danger'], true) ? $tone : 'neutral',
            'href' => data_get($item, 'href'),
            'announce' => (bool) data_get($item, 'announce', false),
        ];
    });

    $item = implode(' ', array_filter([
        'flex shrink-0 items-center gap-3',
        $pad,
        // A rule before every item, the list pulled a pixel outward and
        // the box clipping: the rule of the first item on each line falls
        // outside, so a wrapped line never starts with one.
        $dividers ? 'border-s border-divider' : null,
        $mode === 'scroll' ? 'snap-start' : null,
        $mode === 'marquee' ? 'motion-reduce:snap-start' : null,
    ]));

    $list = implode(' ', array_filter([
        'flex',
        $dividers ? '-ms-px' : null,
        $mode === 'wrap' ? 'flex-wrap' : 'w-max',
    ]));

    // The scroll box: scroll, and marquee under reduced motion, which is
    // the same row standing still.
    $viewport = match ($mode) {
        'wrap' => null,
        'scroll' => 'min-w-0 flex-1 overflow-x-auto overscroll-x-contain snap-x snap-mandatory',
        'marquee' => 'min-w-0 flex-1 overflow-hidden motion-reduce:overflow-x-auto motion-reduce:snap-x motion-reduce:snap-mandatory',
    };
    $focus = 'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring';

    $link = 'group/item flex min-w-0 flex-col gap-0.5 rounded-control hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring';
@endphp

{{-- The items, drawn once for the row and once more, hidden and inert,
     as the second half of a marquee's loop. --}}
@php
    $draw = function (bool $copy) use ($rows, $item, $counter, $link) {
        return view('ds::partials.metric-ticker-items', compact('rows', 'item', 'counter', 'link', 'copy'))->render();
    };
@endphp

<div {{ $attributes->merge(['class' => 'group/ticker flex min-w-0 items-center overflow-hidden rounded-control border border-border bg-surface', 'role' => 'group', 'aria-label' => $label, 'data-ds-ticker' => $mode]) }}>
    @if ($mode === 'wrap')
        <ul role="list" class="{{ $list }}">{!! $draw(false) !!}</ul>
    @else
        <div class="{{ $viewport }} {{ $focus }}" role="region" aria-label="{{ $label }}" tabindex="0">
            @if ($mode === 'marquee')
                {{-- Paused while the pointer or focus is on the strip, or
                     while its button is pressed. The duration grows with
                     the items, so the pace stays the same. --}}
                <div class="flex w-max motion-safe:marquee group-hover/ticker:[animation-play-state:paused] group-focus-within/ticker:[animation-play-state:paused] group-has-[[data-ds-ticker-pause][aria-pressed=true]]/ticker:[animation-play-state:paused]" style="--ds-marquee-items: {{ max(1, $rows->count()) }}">
                    <ul role="list" class="{{ $list }}">{!! $draw(false) !!}</ul>
                    <ul role="list" class="{{ $list }} motion-reduce:hidden" aria-hidden="true" inert>{!! $draw(true) !!}</ul>
                </div>
            @else
                <ul role="list" class="{{ $list }}">{!! $draw(false) !!}</ul>
            @endif
        </div>
        @if ($mode === 'marquee')
            {{-- A plain onclick: the one thing it does is flip its own
                 aria-pressed, which the track above reads. Hidden under
                 reduced motion, where nothing moves. --}}
            <span class="flex shrink-0 self-stretch items-center border-s border-divider px-1.5 motion-reduce:hidden">
                <button type="button" data-ds-ticker-pause aria-pressed="false" onclick="this.setAttribute('aria-pressed', this.getAttribute('aria-pressed') === 'true' ? 'false' : 'true')" class="grid size-8 cursor-pointer place-items-center rounded-control text-fg-muted hover:bg-fg/5 hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring">
                    <span class="sr-only">{{ $pauseLabel }}</span>
                    <x-ds::icon-swap from="pause" to="play" variant="mini" size="4" />
                </button>
            </span>
        @endif
    @endif
</div>
