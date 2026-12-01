@props([
    /**
     * Column headers. Each entry is a label, or an array:
     *   ['label' => 'Resumes', 'align' => 'center', 'width' => 'w-20']
     * An empty label renders a header cell with no text — for an actions column
     * that still needs its width reserved.
     *
     * A column the reader can sort by adds `sortable` and a `key`, the name
     * the server sorts by:
     *   ['label' => 'Total', 'key' => 'total', 'sortable' => true]
     * The key can also be the entry's own array key:
     *   ['total' => ['label' => 'Total', 'sortable' => true]]
     *
     * Omit entirely and supply your own `thead` in the slot.
     */
    'columns' => null,
    /** The key of the column the rows are sorted by, if any. Presentation only. */
    'sort' => null,
    /** asc | desc: which way that column is sorted. */
    'direction' => 'asc',
    /**
     * Where a sortable header links to, for server-side sorting. A pattern
     * with `{key}` and `{direction}` in it, or a closure taking both and
     * returning the URL. `direction` is the one a press should ask for: the
     * other way for the sorted column, ascending for the rest.
     *
     * Left out, the header links to the current URL with `sort` and
     * `direction` in its query string and `page` dropped, since a new order
     * starts at the first page.
     */
    'sortUrl' => null,
    /**
     * The `wire:click` for a sortable header instead of a link, for a
     * Livewire table: a pattern such as "sortBy('{key}')", or a closure
     * taking the key and direction. Wins over `sortUrl`.
     */
    'sortAction' => null,
    /**
     * Rows that nest: a treegrid. Each ds::table-row says its `level`, and a
     * row with rows under it is `expandable` (or `open`). The rows stay flat,
     * in display order, every child straight after its parent. Needs Alpine
     * and the package's script (dsTreegrid).
     */
    'tree' => false,
    /** The table's name, as a visually hidden caption. A tree table should have one. */
    'label' => null,
    /**
     * Rows the reader can select. Each ds::table-row given a `value` draws a
     * checkbox posting it as `selectName`, so the table is a column of
     * checkboxes in whatever form holds it. With `columns`, the header gains
     * a select-all box. The package's script (dsRowSelect) shows that box,
     * keeps it mixed or full, and adds Shift-press ranges.
     */
    'selectable' => false,
    /** The field every row's box posts. */
    'selectName' => 'selected[]',
    /** An Alpine expression every row's box is x-model'd to: `picked`, or `$wire.selected` in Livewire. */
    'selectModel' => null,
    /** The select-all box's accessible name. */
    'selectAllLabel' => 'Select all rows',
    /**
     * The header row stays at the top while the rows scroll under it. The
     * table scrolls in its own box, so give it a height for the rows to
     * scroll in: `class="max-h-96"`. A shadow shows under the head once the
     * rows have moved.
     */
    'stickyHead' => false,
    /**
     * The first column stays put while the others scroll sideways under it
     * (with `selectable`, the boxes and the column after them). A shadow
     * shows beside it once the columns have moved.
     */
    'stickyFirst' => false,
    /**
     * Rows still on their way: the body is `loadingRows` skeleton rows, the
     * table `aria-busy`, and the slot is not drawn. For a lazy Livewire
     * table's placeholder, or a page drawn before its query.
     */
    'loading' => false,
    /** How many skeleton rows `loading` draws. */
    'loadingRows' => 5,
    /** What a screen reader hears while `loading`. */
    'loadingLabel' => 'Loading',
])

@php
    $direction = $direction === 'desc' ? 'desc' : 'asc';

    if ($tree && $selectable) {
        throw new \InvalidArgumentException(
            'ds::table cannot be both `tree` and `selectable` yet: the tree draws its toggle into the first cell, where the selection box would go.'
        );
    }

    // Echoed into the tags, so a table without `tree`, `label` or
    // `selectable` renders exactly what it did before any of them existed
    // (TableUnchangedTest).
    $treeRoot = $tree ? ' x-data="'.e(\Shipbytes\BladeUi\Support\Behaviour::data('dsTreegrid')).'" data-ds-treegrid' : '';
    $treeTable = $tree ? ' role="treegrid"' : ($selectable ? ' x-data="'.e(\Shipbytes\BladeUi\Support\Behaviour::data('dsRowSelect')).'" data-ds-row-select' : '');
    // The select-all cell, rendered hidden: without the script it could do
    // nothing, and dsRowSelect shows it. Echoed, like the caption, so a
    // table without `selectable` keeps its whitespace.
    $selectAll = $selectable && $columns
        ? \Illuminate\Support\Facades\Blade::render(
            '<th scope="col" class="w-12 px-4 py-3"><span data-ds-select-all-wrap hidden><x-ds::checkbox :label="$label" :hideLabel="true" data-ds-select-all /></span></th>',
            ['label' => $selectAllLabel],
        )
        : '';
    $caption = $label !== null && $label !== '' ? '<caption class="sr-only">'.e($label).'</caption>' : '';
    $rows = $tree ? new \Illuminate\Support\HtmlString(\Shipbytes\BladeUi\Support\TreeGrid::rows((string) $slot)) : $slot;

    // The position: sticky and the shadows are theme.css's, keyed on these,
    // so a cell's own background class still wins over the sticky one.
    $sticky = ($stickyHead ? ' data-ds-table-sticky-head' : '').($stickyFirst ? ' data-ds-table-sticky-first' : '');

    // A slot of its own tbody elements (one per group of rows, each with a
    // rowgroup header) is the table's body as written; anything else is
    // rows, and goes in the table's tbody.
    $bodies = ! $loading && str_starts_with(ltrim((string) $rows), '<tbody');

    if ($loading) {
        $span = max(1, ($columns ? count($columns) : 1) + ($selectable ? 1 : 0));
        $rows = new \Illuminate\Support\HtmlString(\Illuminate\Support\Facades\Blade::render(
            '<tr><td colspan="{{ $span }}" class="sr-only">{{ $loadingLabel }}</td></tr>'
            .'@for ($i = 0; $i < $count; $i++)<tr aria-hidden="true">@for ($c = 0; $c < $span; $c++)<td class="px-4 py-3"><x-ds::skeleton :lines="1" /></td>@endfor</tr>@endfor',
            ['span' => $span, 'count' => max(1, (int) $loadingRows), 'loadingLabel' => $loadingLabel],
        ));
        $treeTable .= ' aria-busy="true"';
    }

    $fill = function ($with, string $key, string $next, bool $url) {
        if ($with instanceof \Closure) {
            return (string) $with($key, $next);
        }

        return strtr((string) $with, [
            '{key}' => $url ? rawurlencode($key) : $key,
            '{direction}' => $next,
        ]);
    };

    /*
     * The page the sort links go back to. In a Livewire update the request is
     * the POST to Livewire's own endpoint, and links built from it would
     * point there (batch 30D): the page is the Referer the browser sent with
     * the update (same host only, query and all), else Livewire's record of
     * the page's path. Any other request is the page itself.
     */
    $pageRequest = function () {
        $request = request();
        if (! $request->hasHeader('X-Livewire')) {
            return $request;
        }
        $referer = (string) $request->headers->get('referer', '');
        if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost()) {
            return \Illuminate\Http\Request::create($referer);
        }
        // Livewire answers 'POST' when the update carries no page path.
        if (class_exists(\Livewire\Livewire::class) && \Livewire\Livewire::originalPath() !== 'POST') {
            return \Illuminate\Http\Request::create(\Livewire\Livewire::originalUrl());
        }

        return $request;
    };

    $normalise = function ($col, $index = null) use ($sort, $direction, $sortUrl, $sortAction, $fill, $pageRequest) {
        $col = is_array($col) ? $col : ['label' => $col];

        $label = $col['label'] ?? '';
        $sortable = (bool) ($col['sortable'] ?? false);
        $key = $col['key'] ?? (is_string($index) ? $index : null);

        if ($sortable && ($key === null || $key === '')) {
            throw new \InvalidArgumentException(
                "ds::table column \"{$label}\" is sortable but has no key.\n\n"
                ."The key is the name the server sorts by, and what `sort` is compared with. Give it one:\n\n"
                ."  ['label' => '{$label}', 'key' => 'total', 'sortable' => true]\n"
            );
        }

        $sorted = $sortable && $sort !== null && (string) $sort === (string) $key;
        // A press on the sorted column turns it round; on any other, it
        // starts ascending.
        $next = $sorted && $direction === 'asc' ? 'desc' : 'asc';

        $control = null;

        if ($sortable) {
            $align = $col['align'] ?? 'left';

            $classes = implode(' ', array_filter([
                'group/sort -mx-1 inline-flex cursor-pointer items-center gap-1 rounded-chip px-1 uppercase hover:text-fg',
                'focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring',
                // Right-aligned figures: the arrow goes on the inside, so the
                // label's edge stays on the figures' edge.
                $align === 'right' ? 'flex-row-reverse' : null,
                $sorted ? 'text-fg' : null,
            ]));

            // Escaped here: an attribute bag built in PHP prints values as
            // they are.
            $control = $sortAction !== null
                ? ['tag' => 'button', 'attributes' => new \Illuminate\View\ComponentAttributeBag([
                    'type' => 'button',
                    'wire:click' => e($fill($sortAction, (string) $key, $next, false)),
                    'class' => $classes,
                ])]
                : ['tag' => 'a', 'attributes' => new \Illuminate\View\ComponentAttributeBag([
                    'href' => e($sortUrl !== null
                        ? $fill($sortUrl, (string) $key, $next, true)
                        : $pageRequest()->fullUrlWithQuery(['sort' => $key, 'direction' => $next, 'page' => null])),
                    'class' => $classes,
                ])];

            $control['icon'] = match (true) {
                $sorted && $direction === 'asc' => 'chevron-up',
                $sorted => 'chevron-down',
                default => 'chevron-up-down',
            };

            // Sorted: the arrow is the state, always shown. Sortable but not
            // sorted: a muted affordance on hover and keyboard focus only,
            // its space kept so the label does not move when it appears.
            $control['iconClass'] = $sorted
                ? 'text-fg'
                : 'text-fg-subtle opacity-0 group-hover/sort:opacity-100 group-focus-visible/sort:opacity-100 motion-safe:transition-opacity motion-safe:duration-hint-enter motion-safe:ease-enter';
        }

        return [
            'label' => $label,
            'align' => $col['align'] ?? 'left',
            'width' => $col['width'] ?? null,
            'control' => $control,
            // Echoed straight onto the th, so a column that is not sorted
            // renders exactly what it did before sorting existed. One of two
            // literals, never input.
            'ariaSort' => $sorted ? ($direction === 'asc' ? ' aria-sort="ascending"' : ' aria-sort="descending"') : '',
        ];
    };
@endphp

{{--
    The scroll container is the point: a wide table scrolls inside its own
    rounded box rather than pushing the page sideways. Without it a single long
    cell makes the whole layout scroll, which on a phone is indistinguishable
    from a broken page.
--}}
<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-control border border-border']) }}{!! $treeRoot !!}{!! $sticky !!}>
    <table class="w-full divide-y divide-divider"{!! $treeTable !!}>{!! $caption !!}
        @isset ($head)
            <thead {{ $head->attributes->class('bg-surface-subtle') }}>
                {{ $head }}
            </thead>
        @elseif ($columns)
            <thead class="bg-surface-subtle">
                <tr>{!! $selectAll !!}
                    @foreach ($columns as $index => $col)
                        @php $c = $normalise($col, $index); @endphp
                        <th
                            scope="col"{!! $c['ariaSort'] !!}
                            @class([
                                'px-4 py-3 text-overline uppercase text-fg-muted',
                                'text-left' => $c['align'] === 'left',
                                'text-center' => $c['align'] === 'center',
                                'text-right' => $c['align'] === 'right',
                                $c['width'] => (bool) $c['width'],
                            ])
                        >@if ($c['control'])<{{ $c['control']['tag'] }} {{ $c['control']['attributes'] }}><span>{{ $c['label'] }}</span><x-ds::icon :name="$c['control']['icon']" variant="mini" size="4" :class="$c['control']['iconClass']" /></{{ $c['control']['tag'] }}>@else{{ $c['label'] }}@endif</th>
                    @endforeach
                </tr>
            </thead>
        @endif

@if ($bodies)
        {{ $rows }}
@else
        <tbody class="divide-y divide-divider">
            {{ $rows }}
        </tbody>
@endif
    </table>
</div>
