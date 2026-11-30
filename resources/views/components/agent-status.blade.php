@props([
    /** pending | running | done | failed | cancelled | waiting (waiting: it needs the reader). */
    'status' => 'running',
    /** What it is doing, in a few words: "Searching the workspace". */
    'label' => null,
    /** A second, quieter line: the file, the query, the reason it stopped. */
    'detail' => null,
    /** Seconds so far, rendered by the server. Shown, never announced. */
    'elapsed' => null,
    /** pill | row | inline */
    'variant' => 'pill',
    /** neutral | accent | success | warning | danger, in place of the status's own. */
    'tone' => null,
    /** Where a Stop link goes, while it is still going. The `cancel` slot takes a button or a form instead. */
    'cancelHref' => null,
    /** The Stop link's words. */
    'cancelLabel' => 'Stop',
    /** How far along: "3 of 7", or [3, 7] worded by `stepsText`. */
    'steps' => null,
    /** `:current` and `:total` are the two numbers of an array `steps`. */
    'stepsText' => ':current of :total',
    /** Words for the statuses, as [status => words], replacing any of the English. */
    'statusText' => null,
])

@php
    use Shipbytes\BladeUi\Support\AgentState;

    $state = AgentState::normalise($status);
    $variant = in_array($variant, ['pill', 'row', 'inline'], true) ? $variant : 'pill';
    $word = AgentState::word($state, is_array($statusText) ? $statusText : null);
    $label = $label !== null && trim((string) $label) !== '' ? (string) $label : $word;

    if (is_array($steps) && count($steps) === 2) {
        [$current, $total] = array_values($steps);
        $steps = str_replace([':current', ':total'], [(string) (int) $current, (string) (int) $total], $stepsText);
    }
    $steps = is_string($steps) && trim($steps) !== '' ? trim($steps) : null;

    $short = AgentState::duration($elapsed, true);
    $long = AgentState::duration($elapsed);
    $iso = AgentState::isoDuration($elapsed);

    $live = AgentState::live($state);
    $stoppable = $live && ($cancelHref !== null || isset($cancel));

    $shell = [
        'pill' => 'inline-flex w-fit max-w-full items-center gap-2 rounded-full border border-border bg-surface py-1 ps-2 pe-3 text-meta',
        'row' => 'flex w-full items-center gap-3 rounded-panel border border-border bg-surface px-3 py-2 text-body',
        'inline' => 'inline-flex w-fit max-w-full items-center gap-1.5 align-middle text-body',
    ][$variant];
@endphp

{{--
    role=status, polite and atomic: a change of what it is doing is read
    once, whole. The elapsed time sits outside it and is hidden from
    assistive technology, with a quiet text alternative beside it, so a
    re-render that only moves the clock announces nothing. The Stop control
    sits outside it too: a live region is for words, not buttons. Spans
    throughout, so the inline variant can sit inside a paragraph (a div
    there would close the paragraph).
--}}
<span data-ds-agent-status="{{ $state }}" {{ $attributes->merge(['class' => $shell]) }}>
    <span role="status" aria-live="polite" aria-atomic="true" @class([
        'flex min-w-0 flex-1 items-center',
        'gap-2' => $variant !== 'inline',
        'gap-1.5' => $variant === 'inline',
    ])>
        @include('ds::partials.agent-mark', ['status' => $state, 'size' => $variant === 'row' ? 'md' : 'sm', 'tone' => $tone])
        <span @class(['min-w-0', 'flex flex-col' => $variant === 'row', 'truncate' => $variant !== 'row'])>
            {{-- The word first for a screen reader, unless the label is the word. --}}
            @if ($label !== $word)
                <span class="sr-only">{{ $word }}: </span>
            @endif
            @if ($state === 'running')
                <x-ds::shimmer @class(['font-medium' => $variant === 'row', 'truncate' => $variant === 'row'])>{{ $label }}</x-ds::shimmer>
            @else
                <span @class(['text-fg', 'font-medium truncate' => $variant === 'row'])>{{ $label }}</span>
            @endif
            @if ($detail !== null && trim((string) $detail) !== '')
                @if ($variant === 'row')
                    <span class="truncate text-meta text-fg-muted">{{ $detail }}</span>
                @else
                    <span class="text-fg-muted"><span aria-hidden="true"> · </span>{{ $detail }}</span>
                @endif
            @endif
        </span>
        @if ($steps !== null)
            <span class="shrink-0 tabular-nums text-fg-muted"><span class="sr-only">, </span>{{ $steps }}</span>
        @endif
    </span>

    @if ($short !== null)
        <time datetime="{{ $iso }}" aria-hidden="true" class="shrink-0 tabular-nums text-fg-muted">{{ $short }}</time>
        <span class="sr-only">{{ $long }}</span>
    @endif

    @if ($stoppable)
        <span class="shrink-0" data-ds-agent-cancel>
            @isset($cancel)
                {{ $cancel }}
            @else
                <x-ds::button :href="$cancelHref" variant="ghost" size="sm" icon="stop" :pill="$variant === 'pill'" :class="$variant === 'pill' ? '-my-1 -me-2' : ($variant === 'inline' ? '-my-1' : '')">{{ $cancelLabel }}</x-ds::button>
            @endisset
        </span>
    @endif
</span>
