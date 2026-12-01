@props([
    /**
     * Rows of `src` (the full image), `alt`, and optionally `thumb` (what
     * the tile shows), `width` and `height` (the full image's, so nothing
     * shifts as it loads), `caption` (shown in the lightbox), `href` (where
     * the tile goes instead of the full image), `srcset` and `sizes` (for
     * the tile's image), and `decorative`. Arrays or objects.
     */
    'photos' => [],
    /** grid (equal tiles) | masonry (CSS columns) | justified (rows of equal height, by aspect ratio) */
    'layout' => 'grid',
    /** 1–6: the most columns, reached as the grid's container widens; grid and masonry. */
    'columns' => 3,
    /** sm | md | lg */
    'gap' => 'sm',
    /** With `layout="grid"`: square | 4:3 | 3:2 | 16:9 | 3:4. */
    'ratio' => 'square',
    /** Show at most this many tiles; the last carries "+N" for the rest. */
    'max' => null,
    /** With `max`: where "+N" goes, the full album, instead of its own photo. */
    'moreHref' => null,
    'rounded' => true,
    /** Names the list. */
    'label' => 'Photos',
    /**
     * Open the photos large in place: true renders a ds::lightbox for them,
     * with thumbnails; a name wires the tiles to a ds::lightbox of that
     * name the page renders itself (to choose its props, or to put several
     * grids in one). Needs the script; without it the tiles are links.
     */
    'lightbox' => false,
])

@php
    if ($lightbox !== false && $lightbox !== null) \Shipbytes\BladeUi\Support\Behaviour::needs('ds-lightbox');
    $layout = in_array($layout, ['grid', 'masonry', 'justified'], true) ? $layout : 'grid';
    $columns = is_numeric($columns) ? max(1, min(6, (int) $columns)) : 3;
    $gap = in_array($gap, ['sm', 'md', 'lg'], true) ? $gap : 'sm';

    // Closed sets of literal classes, so a consumer's scanner sees every one.
    // The columns step up with the grid's own width, not the window's: a
    // grid in a narrow sidebar stays two across on the widest screen.
    $grids = [
        1 => 'grid-cols-1',
        2 => 'grid-cols-2',
        3 => 'grid-cols-2 @md:grid-cols-3',
        4 => 'grid-cols-2 @md:grid-cols-3 @2xl:grid-cols-4',
        5 => 'grid-cols-2 @md:grid-cols-3 @2xl:grid-cols-4 @4xl:grid-cols-5',
        6 => 'grid-cols-2 @md:grid-cols-3 @2xl:grid-cols-4 @4xl:grid-cols-5 @6xl:grid-cols-6',
    ];
    $masonries = [
        1 => 'columns-1',
        2 => 'columns-2',
        3 => 'columns-2 @md:columns-3',
        4 => 'columns-2 @md:columns-3 @2xl:columns-4',
        5 => 'columns-2 @md:columns-3 @2xl:columns-4 @4xl:columns-5',
        6 => 'columns-2 @md:columns-3 @2xl:columns-4 @4xl:columns-5 @6xl:columns-6',
    ];
    $gaps = ['sm' => 'gap-1', 'md' => 'gap-2', 'lg' => 'gap-4'];
    $below = ['sm' => 'mb-1', 'md' => 'mb-2', 'lg' => 'mb-4'];
    $ratios = ['square' => 'aspect-square', '4:3' => 'aspect-[4/3]', '3:2' => 'aspect-[3/2]', '16:9' => 'aspect-video', '3:4' => 'aspect-[3/4]'];

    $rows = array_values(array_map(fn ($p) => (array) $p, (array) $photos));
    $total = count($rows);
    $max = is_numeric($max) && (int) $max > 0 && (int) $max < $total ? (int) $max : null;
    $shown = $max ?? $total;

    $group = match (true) {
        $lightbox === true => 'ds-photos-'.substr(md5($label.'|'.implode('|', array_column($rows, 'src'))), 0, 8),
        is_string($lightbox) && $lightbox !== '' => $lightbox,
        default => null,
    };

    /*
     * Every photo needs words or must say it has none. A missing alt is a
     * developer's mistake while building, so it throws under APP_DEBUG; in
     * production the alt is usually data (an upload), and a page that
     * renders is better than a 500, so it is logged and the tile named by
     * its position instead.
     */
    foreach ($rows as $i => $row) {
        if (! empty($row['decorative']) || trim((string) ($row['alt'] ?? '')) !== '') {
            continue;
        }
        $where = 'photo '.($i + 1).' ('.($row['src'] ?? 'no src').')';
        if (config('app.debug')) {
            throw new \InvalidArgumentException("ds::photo-grid: {$where} has no `alt`. Say what it shows, or mark it `decorative`.");
        }
        \Illuminate\Support\Facades\Log::warning("blade-ui: ds::photo-grid {$where} has no alt");
    }

    $tiles = [];
    foreach ($rows as $i => $row) {
        $alt = trim((string) ($row['alt'] ?? ''));
        $w = is_numeric($row['width'] ?? null) && $row['width'] > 0 ? (int) $row['width'] : null;
        $h = is_numeric($row['height'] ?? null) && $row['height'] > 0 ? (int) $row['height'] : null;
        $more = $max !== null && $i === $max - 1 ? $total - $max : 0;
        $tiles[] = [
            'src' => (string) ($row['src'] ?? ''),
            'thumb' => (string) ($row['thumb'] ?? $row['src'] ?? ''),
            'href' => $more && $moreHref && ! $group ? $moreHref : (string) ($row['href'] ?? $row['src'] ?? '#'),
            'alt' => $alt,
            // A tile whose image says nothing is named by its caption, or
            // where it sits.
            'name' => $alt === '' ? ($row['caption'] ?? null ?: 'Photo '.($i + 1).' of '.$total) : null,
            'caption' => $row['caption'] ?? null,
            'srcset' => $row['srcset'] ?? null,
            'sizes' => $row['sizes'] ?? null,
            'width' => $w,
            'height' => $h,
            'aspect' => $w && $h ? round($w / $h, 4) : 1,
            'more' => $more,
            'hidden' => $i >= $shown,
        ];
    }

    $list = match ($layout) {
        'masonry' => "{$masonries[$columns]} ".str_replace('gap-', 'gap-x-', $gaps[$gap]),
        // Every tile grows in proportion to its aspect ratio from a basis
        // of the same ratio times the row height, so a row's tiles end up
        // one height. The ::after soaks up the last row, which would
        // otherwise stretch its few photos to the full width.
        'justified' => "flex flex-wrap {$gaps[$gap]} [--ds-row:7rem] @md:[--ds-row:9rem] @2xl:[--ds-row:12rem] after:grow-[999] after:content-['']",
        default => "grid {$grids[$columns]} {$gaps[$gap]}",
    };

    $tile = implode(' ', array_filter([
        'relative',
        $layout === 'grid' ? ($ratios[$ratio] ?? $ratios['square']) : null,
        $layout === 'masonry' ? "break-inside-avoid {$below[$gap]}" : null,
        $layout === 'justified' ? 'min-w-0' : null,
    ]));

    $image = $layout === 'grid' ? 'size-full object-cover' : 'block h-auto w-full object-cover';

    // The clip is the link's, not the tile's, so the focus ring outside it
    // is not cut off.
    $link = 'group/tile relative block size-full overflow-hidden bg-surface-subtle outline-offset-2 focus-visible:outline-2 focus-visible:outline-focus-ring';
    if ($rounded) {
        $link .= ' rounded-control';
    }

    $root = $attributes->merge(array_filter([
        'class' => '@container',
        'data-ds-photo-grid' => $layout,
        'x-data' => $group !== null ? '' : null,
    ], fn ($v) => $v !== null));
@endphp

<div {{ $root }}>
    <ul aria-label="{{ $label }}" role="list" class="{{ $list }}">
        @foreach ($tiles as $t)
            @if ($t['hidden'] && $group === null)
                @continue
            @endif
            @php
                $style = $layout === 'justified' ? "flex: {$t['aspect']} 1 calc({$t['aspect']} * var(--ds-row))" : null;
                $opener = new \Illuminate\View\ComponentAttributeBag(array_filter([
                    'href' => e($t['href']),
                    'class' => $link,
                    'aria-label' => $t['name'] !== null ? e($t['name'].($t['more'] ? ", and {$t['more']} more" : '')) : null,
                    'x-ds-lightbox' => $group !== null ? e($group) : null,
                    'data-ds-lightbox-src' => $group !== null && $t['href'] !== $t['src'] ? e($t['src']) : null,
                    'data-ds-lightbox-caption' => $group !== null && $t['caption'] ? e($t['caption']) : null,
                    // Out of the tab order with the tile: still an opener,
                    // so the lightbox can show it.
                    'tabindex' => $t['hidden'] ? '-1' : null,
                ], fn ($v) => $v !== null));
            @endphp
            <li class="{{ $tile }}" @if ($style) style="{{ $style }}" @endif @if ($t['hidden']) hidden @endif>
                <a {{ $opener }}>
                    <img
                        src="{{ $t['thumb'] }}"
                        alt="{{ $t['alt'] }}"
                        @if ($t['srcset']) srcset="{{ $t['srcset'] }}" @endif
                        @if ($t['sizes']) sizes="{{ $t['sizes'] }}" @endif
                        @if ($t['width']) width="{{ $t['width'] }}" @endif
                        @if ($t['height']) height="{{ $t['height'] }}" @endif
                        loading="lazy"
                        decoding="async"
                        class="{{ $image }} motion-safe:transition-transform motion-safe:duration-dialog-enter motion-safe:ease-enter group-hover/tile:scale-[1.03]"
                    />
                    @if ($t['more'])
                        {{-- Over the last tile; its words are in the link's name. --}}
                        <span class="dark absolute inset-0 grid place-items-center bg-surface-sunken/70 text-title font-semibold text-fg tabular-nums" aria-hidden="true">+{{ $t['more'] }}</span>
                        @if ($t['name'] === null)
                            <span class="sr-only">, and {{ $t['more'] }} more</span>
                        @endif
                    @endif
                </a>
            </li>
        @endforeach
    </ul>

    @if ($lightbox === true)
        <x-ds::lightbox :name="$group" :thumbnails="$total > 1" />
    @endif
</div>
