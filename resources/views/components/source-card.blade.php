@props([
    /** The source's number, as the answer's citations count it. The host's numbering; shown as given. */
    'number' => null,
    'title' => null,
    /** Where it is. Only an http or https URL becomes a link; anything else is shown as text. */
    'url' => null,
    /** The site's icon. Proxy it through your own host where you can. */
    'favicon' => null,
    /** A line or two quoted from the source. Shown by `detailed`. */
    'snippet' => null,
    /** compact (number, site, title) | detailed (and the snippet) */
    'variant' => 'compact',
    /** The card's id is `{anchor}-{number}`, which a citation links to. Empty for no id (a second copy of the card). */
    'anchor' => 'source',
    /** No border or padding: for a card inside something that draws its own (a hover card). */
    'bare' => false,
    /** Where the link opens: _blank, or _self (or empty) for the same tab. */
    'target' => '_blank',
])

@php
    $url = \Shipbytes\BladeUi\Support\Url::read($url);
    $favicon = \Shipbytes\BladeUi\Support\Url::picture($favicon);
    $variant = $variant === 'detailed' ? 'detailed' : 'compact';
    $number = $number !== null && trim((string) $number) !== '' ? trim((string) $number) : null;
    $title = filled($title) ? trim((string) $title) : null;
    $snippet = $variant === 'detailed' && filled($snippet) ? trim((string) $snippet) : null;
    $target = in_array($target, [null, '', '_self'], true) ? null : (string) $target;
    $newTab = $url['safe'] && $target === '_blank';

    $anchorId = filled($anchor) && $number !== null ? $anchor.'-'.$number : null;
    $id = $attributes->get('id') ?? $anchorId;
    // The parts' ids, for the link's name: hashed from what the card shows
    // and where it sits, so two cards for one source (a list and a hover
    // card) do not share them.
    $base = 'ds-src-'.substr(md5(implode('|', [$anchor, $number, $url['raw'], $title, $variant, $bare ? 1 : 0])), 0, 8);

    $ring = 'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring';
    $box = implode(' ', array_filter([
        'flex min-w-0 items-start gap-2.5 text-start',
        $bare ? null : 'rounded-panel border border-border bg-surface p-2.5',
        $url['safe'] && ! $bare ? "hover:border-fg/20 hover:bg-surface-subtle {$ring} motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter" : null,
        $url['safe'] && $bare ? "rounded-control {$ring}" : null,
        // A highlight when a citation's link lands here.
        $anchorId ? 'scroll-mt-4 target:border-accent target:ring-2 target:ring-accent/30' : null,
    ]));

    /*
     * Spans throughout, so a card can sit where only phrasing content may:
     * inside a citation's hover card, in a paragraph. The link is named by
     * the number, the title and the site, and described by the snippet,
     * rather than read out end to end.
     */
    $root = $attributes->except('id')->merge(array_filter([
        'id' => $id ? e($id) : null,
        'href' => $url['safe'] ? e($url['raw']) : null,
        'rel' => $url['safe'] ? 'noopener noreferrer' : null,
        'target' => $url['safe'] && $target ? e($target) : null,
        'aria-labelledby' => $url['safe'] ? "{$base}-n {$base}-t {$base}-d".($newTab ? " {$base}-tab" : '') : null,
        'aria-describedby' => $url['safe'] && $snippet ? "{$base}-s" : null,
        'data-ds-source-card' => $variant,
        'class' => $box,
    ], fn ($v) => $v !== null));
@endphp

<{{ $url['safe'] ? 'a' : 'span' }} {{ $root }}>
    @if ($number !== null)
        <span id="{{ $base }}-n" class="mt-px grid h-5 min-w-5 shrink-0 place-items-center rounded-full bg-fg/5 px-1 text-meta font-semibold tabular-nums leading-none text-fg-muted"><span class="sr-only">Source </span>{{ $number }}<span class="sr-only">:</span></span>
    @else
        <span id="{{ $base }}-n" hidden></span>
    @endif
    <span class="flex min-w-0 flex-1 flex-col gap-0.5">
        <span id="{{ $base }}-t" @class(['text-body font-medium text-fg', 'line-clamp-2' => $variant === 'detailed', 'truncate' => $variant === 'compact'])>{{ $title ?? $url['domain'] }}</span>
        {{-- The site above the title on screen, after it for a screen reader. --}}
        <span class="order-first flex min-w-0 items-center gap-1.5 text-meta text-fg-muted">
            @if ($favicon)
                <img src="{{ $favicon }}" alt="" width="16" height="16" loading="lazy" referrerpolicy="no-referrer" class="size-4 shrink-0 rounded-[3px]" />
            @else
                <x-ds::icon name="globe-alt" size="4" />
            @endif
            <span id="{{ $base }}-d" class="truncate">@if ($title !== null){{ $url['domain'] }}@endif</span>
        </span>
        @if ($snippet)
            <span id="{{ $base }}-s" class="line-clamp-3 text-meta text-fg-muted">{{ $snippet }}</span>
        @endif
    </span>
    @if ($newTab)
        <span id="{{ $base }}-tab" class="sr-only">, opens in a new tab</span>
    @endif
</{{ $url['safe'] ? 'a' : 'span' }}>
