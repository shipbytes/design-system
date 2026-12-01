@props([
    /**
     * The sources, as rows: `title`, `url`, `favicon`, `snippet`, and
     * `number` (the host's numbering; the row's place, from 1, when left out).
     */
    'sources' => [],
    /** row (one line that scrolls sideways) | grid | list */
    'layout' => 'row',
    /** Show this many; the rest open under "+N more". */
    'max' => null,
    /** One line, "5 sources" with their icons, that opens to the list. */
    'collapsed' => false,
    /** Open on first paint, with `collapsed`. */
    'open' => false,
    /** Names the list, shown above it. Collapsed, the line's words (`summaryLabel`) name it instead. */
    'label' => 'Sources',
    /** The cards' ids are `{anchor}-{number}`, which each citation links to. Give each answer its own. */
    'anchor' => 'source',
    /** compact | detailed (with each snippet). Default: detailed in a list, compact otherwise. */
    'variant' => null,
    /** The collapsed line; `:count` is how many. Singular and plural split by a bar. */
    'summaryLabel' => ':count source|:count sources',
    /** The fold's words; `:count` is how many it hides. */
    'moreLabel' => '+:count more',
    /** Where each link opens, as ds::source-card. */
    'target' => '_blank',
])

@php
    use Shipbytes\BladeUi\Support\AgentState;

    $layout = in_array($layout, ['row', 'grid', 'list'], true) ? $layout : 'row';
    $variant = in_array($variant, ['compact', 'detailed'], true) ? $variant : ($layout === 'list' ? 'detailed' : 'compact');

    $rows = [];
    foreach (is_iterable($sources) ? $sources : [] as $i => $row) {
        $row = (array) $row;
        $rows[] = [
            'number' => isset($row['number']) && trim((string) $row['number']) !== '' ? $row['number'] : count($rows) + 1,
            'title' => $row['title'] ?? null,
            'url' => $row['url'] ?? null,
            'favicon' => $row['favicon'] ?? null,
            'snippet' => $row['snippet'] ?? null,
        ];
    }

    $keep = is_numeric($max) && (int) $max > 0 && count($rows) > (int) $max ? (int) $max : count($rows);
    $shown = array_slice($rows, 0, $keep);
    $rest = array_slice($rows, $keep);

    $id = $attributes->get('id') ?? 'ds-sources-'.substr(md5($anchor.$label.json_encode($rows)), 0, 8);

    // Literal, for the scanner. The row snaps card by card; the grid
    // answers its container's width, not the window's.
    $list = [
        'row' => 'flex snap-x snap-mandatory gap-2 overflow-x-auto overscroll-x-contain pb-1',
        'grid' => 'grid grid-cols-1 gap-2 @sm:grid-cols-2 @2xl:grid-cols-3',
        'list' => 'flex flex-col gap-2',
    ][$layout];
    $item = [
        'row' => 'flex w-60 shrink-0 snap-start',
        'grid' => 'flex min-w-0',
        'list' => 'flex min-w-0',
    ][$layout];

    $favicons = array_slice(array_values(array_filter(array_map(fn ($r) => \Shipbytes\BladeUi\Support\Url::picture($r['favicon']), $rows))), 0, 4);

    $summary = 'inline-flex max-w-full cursor-pointer list-none items-center gap-2 rounded-chip py-0.5 text-meta font-medium text-fg-muted hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter';
    $chevron = 'motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter';
@endphp

<div {{ $attributes->except('id')->merge(['id' => $id, 'data-ds-sources' => $layout, 'class' => 'flex min-w-0 flex-col gap-2 @container']) }}>
@if ($rows !== [])
    @if ($collapsed)
    <details class="group/sources min-w-0" @if ($open) open @endif>
        <summary class="{{ $summary }}">
            @if ($favicons !== [])
                <span aria-hidden="true" class="flex shrink-0 -space-x-1.5">
                    @foreach ($favicons as $icon)
                        <img src="{{ $icon }}" alt="" width="20" height="20" loading="lazy" referrerpolicy="no-referrer" class="size-5 rounded-full bg-surface ring-2 ring-surface" />
                    @endforeach
                </span>
            @else
                <x-ds::icon name="globe-alt" size="4" />
            @endif
            <span id="{{ $id }}-label">{{ AgentState::count((string) $summaryLabel, count($rows)) }}</span>
            <x-ds::icon name="chevron-down" variant="mini" size="4" class="group-open/sources:rotate-180 {{ $chevron }}" />
        </summary>
        <div class="mt-2 flex min-w-0 flex-col gap-2">
            @include('ds::partials.sources-list')
        </div>
    </details>
    @else
        <p id="{{ $id }}-label" class="text-meta font-medium text-fg-muted">{{ $label }}</p>
        @include('ds::partials.sources-list')
    @endif

@endif
</div>
