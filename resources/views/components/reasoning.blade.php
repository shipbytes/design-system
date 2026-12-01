@props([
    /** running | done, from the shared set: pending counts as running, failed, cancelled and waiting as done. */
    'status' => 'done',
    /** How long it thought, in seconds. Formatted here: "12 seconds", "1 minute 4 seconds". */
    'duration' => null,
    /** The words while it runs. */
    'label' => 'Thinking…',
    /** The words once done; `:duration` is the formatted duration. Default "Thought for :duration", or "Reasoning" with no duration. */
    'doneLabel' => null,
    /** Open on first paint, whatever the status. */
    'open' => false,
    /** Open while it runs, so the reasoning shows as it arrives. */
    'openWhileRunning' => true,
    /** Closed once done, unless `open` says otherwise or the reader opened it. */
    'collapseWhenDone' => true,
    /** At most this many lines tall; the rest scrolls inside, and while running it follows the newest line. */
    'maxHeight' => null,
])

@php
    \Shipbytes\BladeUi\Support\Behaviour::needs('ds-keep-toggle');
    use Shipbytes\BladeUi\Support\AgentState;

    $state = AgentState::normalise($status);
    $running = in_array($state, ['pending', 'running'], true);

    $took = AgentState::duration($duration);
    $doneLabel ??= $took !== null ? 'Thought for :duration' : 'Reasoning';
    $doneText = trim(str_replace(':duration', (string) $took, (string) $doneLabel));
    $words = $running ? (string) $label : $doneText;

    $isOpen = $running
        ? ($open || $openWhileRunning)
        : ($open || (! $collapseWhenDone && $openWhileRunning));

    $max = is_numeric($maxHeight) && (int) $maxHeight > 0 ? (int) $maxHeight : null;

    /*
     * While it runs, a capped body is a column laid out from the bottom:
     * its scroll origin is the end, so text arriving below stays in view
     * with no script, and a reader who has scrolled up stays where they are
     * (the browser anchors what they are reading). Plain top-down once
     * done, so opening it later starts at the beginning.
     */
    $scroller = implode(' ', [
        'max-h-[calc(var(--ds-reasoning-lines)*1.5rem)] overflow-y-auto pe-2',
        'focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus-ring',
        $running ? 'flex flex-col-reverse' : '',
    ]);
@endphp

{{--
    The state change, not the stream, is what a screen reader hears: a
    status region outside the details, empty while it runs and holding the
    done words once it flips, so running to done is announced once and the
    text arriving in the body never is. The body has no live region.
--}}
<div data-ds-reasoning="{{ $running ? 'running' : 'done' }}" {{ $attributes->merge(['class' => 'min-w-0 text-body']) }}>
    <span class="sr-only" role="status">{{ $running ? '' : $doneText }}</span>
    {{-- x-ds-keep-toggle, an enhancement, keeps the reader's open or closed
         over a host's re-render: collapsing on done never closes one the
         reader opened, or one holding their focus. --}}
    <details class="group/reasoning" x-data x-ds-keep-toggle @if ($isOpen) open @endif>
        <summary class="inline-flex max-w-full cursor-pointer list-none items-center gap-1.5 rounded-chip py-0.5 text-fg-muted hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter">
            @if ($running)
                @include('ds::partials.agent-mark', ['status' => 'running', 'size' => 'sm', 'tone' => 'neutral'])
                <x-ds::shimmer class="min-w-0 truncate">{{ $label }}</x-ds::shimmer>
                @if (AgentState::duration($duration, true) !== null)
                    <span class="shrink-0 text-meta tabular-nums">{{ AgentState::duration($duration, true) }}</span>
                @endif
            @else
                <x-ds::icon name="light-bulb" size="4" class="shrink-0" />
                <span class="min-w-0 truncate">{{ $doneText }}</span>
            @endif
            <x-ds::icon name="chevron-right" variant="mini" size="4" class="shrink-0 group-open/reasoning:rotate-90 rtl:-scale-x-100 motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter" />
        </summary>

        <div class="mt-1.5 border-s-2 border-border ps-3 text-fg-muted">
            @if ($max !== null)
                <div role="region" aria-label="{{ $words }}" tabindex="0" class="{{ $scroller }}" style="--ds-reasoning-lines: {{ $max }}">
                    <div class="space-y-2 wrap-break-word">{{ $slot }}</div>
                </div>
            @else
                <div class="space-y-2 wrap-break-word">{{ $slot }}</div>
            @endif
        </div>
    </details>
</div>
