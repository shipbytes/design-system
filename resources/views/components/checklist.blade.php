@props([
    /** The list's heading: "Get set up". Also names its progress bar. */
    'title',
    /** The heading becomes a button that folds the list away, as ds::panel's `collapsible`. */
    'collapsible' => false,
    /** With `collapsible`: whether the list starts shown. */
    'open' => true,
    /**
     * A localStorage key. Once every required item is done, a Dismiss
     * button puts the list away for good. Needs the package's script.
     */
    'dismissKey' => null,
    /** Under the heading. `:done` and `:total` are the counts. */
    'progressText' => ':done of :total done',
    /** The completion message, when the `completion` slot is not given. */
    'completeText' => 'You are all set.',
    /** The dismiss button's words. */
    'dismissLabel' => 'Dismiss',
    /** The CSP nonce for dismissKey's pre-paint check. Defaults to Vite's. */
    'nonce' => null,
])

@php
    /*
     * The items have rendered by the time this runs, so the list reads what
     * they left in the slot (as chip-group does) rather than asking the host
     * to count twice: each says done or todo, optional or not. Optional
     * items stay out of the count, so "3 of 5" is the work that finishes it.
     */
    $html = (string) $slot;
    $done = substr_count($html, 'data-ds-checklist-item="done"');
    $todo = substr_count($html, 'data-ds-checklist-item="todo"');
    $total = $done + $todo;
    $complete = $total > 0 && $todo === 0;

    /*
     * One item is open on first paint: the host's `current`, or else the
     * first required item not done. Done in the HTML, before any script, so
     * the reader lands on the next thing to do in a page with none. The
     * markers are dropped once read.
     */
    if (! str_contains($html, 'data-ds-current')) {
        $html = preg_replace_callback(
            '/data-ds-checklist-pending="(open|row)"/',
            fn ($m) => $m[1] === 'open' ? 'open data-ds-current' : 'data-ds-current',
            $html,
            1,
        );
    }
    $html = preg_replace('/ ?data-ds-checklist-pending="(open|row)"/', '', $html);

    /*
     * One shared name per list makes its details an exclusive accordion, and
     * it must be this list's alone: two lists sharing a name are one
     * accordion, and opening the second's item closes the first's. The
     * host's id when there is one, else the title and a count of the lists
     * rendered so far, which is stable for a page rendered the same way.
     */
    $count = (app()->bound('ds.checklist.count') ? app('ds.checklist.count') : 0) + 1;
    app()->instance('ds.checklist.count', $count);
    $group = $attributes->has('id')
        ? 'ds-checklist-'.$attributes->get('id')
        : 'ds-checklist-'.substr(md5($title), 0, 8).'-'.$count;
    $items = new \Illuminate\Support\HtmlString(str_replace('data-ds-checklist-group', 'name="'.e($group).'"', $html));

    $progress = str_replace([':done', ':total'], [(string) $done, (string) $total], $progressText);

    $dismissKey = is_string($dismissKey) && $dismissKey !== '' ? $dismissKey : null;

    // The panel takes the host's attributes unless the dismissal wraps it.
    $panelAttributes = $dismissKey === null ? $attributes : new \Illuminate\View\ComponentAttributeBag([]);
    $root = $dismissKey === null ? null : $attributes->merge([
        'class' => 'grid grid-rows-[1fr] motion-safe:transition-[grid-template-rows,visibility] motion-safe:duration-dialog-leave motion-safe:ease-leave data-[ds-state=dismissed]:invisible data-[ds-state=dismissed]:grid-rows-[0fr]',
        'data-ds-checklist' => '',
        'data-ds-dismissible' => '',
        'x-data' => (string) \Shipbytes\BladeUi\Support\Behaviour::data('dsDismiss', ['key' => $dismissKey]),
        'x-bind:data-ds-state' => "typeof \$data.dsDismissed === 'boolean' ? (\$data.dsDismissed ? 'dismissed' : 'shown') : null",
    ]);
    if ($dismissKey === null) {
        $panelAttributes = $panelAttributes->merge(['data-ds-checklist' => '']);
    }
@endphp

@if ($root)
<div {{ $root }}>
    {!! \Shipbytes\BladeUi\Support\Dismissal::script($dismissKey, $nonce) !!}
    <div class="min-h-0 overflow-hidden">
@endif
        <x-ds::panel :title="$title" :subtitle="$total > 0 ? $progress : null" :collapsible="$collapsible" :open="$open" :attributes="$panelAttributes">
            @if ($total > 0)
                <div class="px-4 py-3">
                    @if ($complete)
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                            <x-ds::icon name="check-badge" variant="solid" size="5" class="shrink-0 text-success" />
                            <div class="min-w-0 flex-1 text-body font-medium text-fg">
                                {{ $completion ?? $completeText }}
                            </div>
                            @if ($root)
                                {{-- Shown once dsDismiss has started, as the
                                     announcement bar's close is. --}}
                                <x-ds::button size="sm" variant="secondary" class="invisible in-data-[ds-state]:visible" data-ds-dismiss>{{ $dismissLabel }}</x-ds::button>
                            @endif
                        </div>
                    @else
                        <x-ds::progress :value="$done" :max="$total" :label="$title" :hideLabel="true" size="sm" tone="success" />
                    @endif
                </div>
            @endif
            <ol class="divide-y divide-divider">
                {{ $items }}
            </ol>
        </x-ds::panel>
@if ($root)
    </div>
</div>
@endif
