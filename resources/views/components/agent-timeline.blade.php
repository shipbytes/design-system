@props([
    /** Names the list (and the scroll box, with `follow`): "Run 42", "Refund question". */
    'label',
    /** comfortable | compact: compact is ds::timeline's dense. */
    'density' => 'comfortable',
    /** Keep only the last this many rows in view; the earlier ones fold behind "Show N earlier steps". */
    'fold' => null,
    /** The run scrolls in a box that keeps the newest row in view, unless the reader has scrolled up. */
    'follow' => false,
    /** With `follow`, the box's tallest: a number of pixels, or a CSS length. */
    'maxHeight' => '24rem',
    /** The fold's words; `:count` is the number folded. Singular and plural split by a bar. */
    'foldLabel' => 'Show :count earlier step|Show :count earlier steps',
    'unfoldLabel' => 'Hide earlier steps',
])

@php
    \Shipbytes\BladeUi\Support\Behaviour::needs('ds-keep-toggle');
    use Shipbytes\BladeUi\Support\AgentState;

    /*
     * The rows have rendered by the time this runs, so the run reads what
     * they left in the slot (as checklist does): how many there are, by the
     * marker each wrote, which is renamed here so a run nested in a row's
     * body is not counted twice. The rows stay where the host put them: a
     * fold that moved them into a details element of its own would split
     * a Livewire loop's block markers across two parents, which its morph
     * cannot follow. So the fold is a toggle before them, and each folded
     * row is hidden by CSS while that toggle is closed. Folded rows are in
     * the page either way.
     */
    $html = (string) $slot;
    $rows = substr_count($html, 'data-ds-agent-row="');
    $keep = is_numeric($fold) && (int) $fold > 0 ? (int) $fold : null;
    $folded = $keep !== null && $rows > $keep ? $rows - $keep : 0;

    $n = 0;
    $html = preg_replace_callback('/data-ds-agent-row="/', function () use (&$n, $folded) {
        return $n++ < $folded ? 'data-ds-folded data-ds-agent-item="' : 'data-ds-agent-item="';
    }, $html);
    $items = new \Illuminate\Support\HtmlString($html);

    $dense = $density === 'compact';

    /*
     * A length as a style value, as ds::scroll-area takes it: numbers are
     * pixels; anything else must look like one CSS length, so a stray value
     * cannot write more of the style attribute than the one declaration.
     */
    $length = null;
    if ($follow) {
        $given = $maxHeight ?? '24rem';
        $length = is_numeric($given) ? ((float) $given).'px' : trim((string) $given);
        if (! preg_match('/^(\d+(\.\d+)?(px|rem|em|vh|dvh|svh|lvh|%)|calc\([\w\s.%+*\/()-]+\))$/', $length)) {
            throw new \InvalidArgumentException("ds::agent-timeline's `maxHeight` must be a number of pixels or a CSS length, like 24rem; got [{$length}].");
        }
    }

    $listAttributes = $follow ? new \Illuminate\View\ComponentAttributeBag(['class' => 'shrink-0']) : $attributes;
@endphp

@if ($follow)
{{--
    The box lays its one child out from the bottom, so its scroll origin is
    the end: rows a re-render adds below stay in view with no script, and a
    reader who has scrolled up stays where they are, the browser anchoring
    what they are reading. tabindex so a keyboard can scroll it.
--}}
<div role="region" aria-label="{{ $label }}" tabindex="0" data-ds-agent-follow style="max-height: {{ $length }}" {{ $attributes->merge(['class' => 'flex min-w-0 flex-col-reverse overflow-y-auto rounded-panel focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring']) }}>
@endif
    <x-ds::timeline :label="$label" :dense="$dense" data-ds-agent-timeline :attributes="$listAttributes">
        @if ($folded > 0)
            {{-- The fold: a toggle in the rail's column, before the rows it
                 hides, which read it with a peer selector. x-ds-keep-toggle,
                 an enhancement, keeps it open over a re-render. --}}
            <li class="peer/fold flex items-center gap-3 pb-4 group-data-dense/timeline:gap-2.5 group-data-dense/timeline:pb-3" data-ds-agent-fold>
                <span aria-hidden="true" class="flex size-8 shrink-0 items-center justify-center text-fg-muted group-data-dense/timeline:size-6">
                    <x-ds::icon name="ellipsis-vertical" size="4" />
                </span>
                <details class="group/fold min-w-0" x-data x-ds-keep-toggle>
                    <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded-chip px-1 py-0.5 text-meta font-medium text-fg-muted hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter">
                        <span class="group-open/fold:hidden">{{ AgentState::count((string) $foldLabel, $folded) }}</span>
                        <span class="hidden group-open/fold:inline">{{ $unfoldLabel }}</span>
                        <x-ds::icon name="chevron-down" variant="mini" size="4" class="group-open/fold:rotate-180 motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter" />
                    </summary>
                </details>
            </li>
        @endif
        {{ $items }}
    </x-ds::timeline>
@if ($follow)
</div>
@endif
