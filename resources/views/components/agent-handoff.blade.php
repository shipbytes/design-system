@props([
    /** Who handed the work on: a name, or ['name', 'src', 'initials', 'kind' => agent | human]. */
    'from' => null,
    /** Who took it: as `from`. */
    'to' => null,
    /** Why, in a line: "Needs a refund approved". */
    'reason' => null,
    /** What was passed along: the context, the notes. Folded under a native disclosure; a `summary` slot takes markup. The row only. */
    'summary' => null,
    /** When: as ds::timeline-item takes it. */
    'time' => null,
    /** For a `time` in words, the machine-readable moment. */
    'datetime' => null,
    /** As ds::timeline-item's: "relative", or a PHP date format. */
    'timeFormat' => null,
    /** pending | running | done | failed | cancelled | waiting (waiting: for a person to take over). Left out: none shown. */
    'status' => null,
    /** row (avatars, an arrow, the words) | divider (a centred rule with the words, like a date divider) */
    'variant' => 'row',
    /** The sentence; `:from` and `:to` are the two names. */
    'text' => ':from handed off to :to',
    /** The disclosure's words. */
    'summaryLabel' => 'What was handed over',
    /** Words for the statuses, as [status => words], replacing any of the English. */
    'statusText' => null,
])

@php
    \Shipbytes\BladeUi\Support\Behaviour::needs('ds-keep-toggle');
    use Shipbytes\BladeUi\Support\AgentState;

    $party = function ($who, string $fallback) {
        $who = is_array($who) ? $who : (is_object($who) ? (array) $who : ($who !== null && trim((string) $who) !== '' ? ['name' => (string) $who] : []));
        $name = trim((string) ($who['name'] ?? '')) ?: $fallback;

        return [
            'name' => $name,
            'src' => $who['src'] ?? null,
            'initials' => $who['initials'] ?? null,
            // An agent is square, as a company or a project is; a person round.
            'square' => ($who['kind'] ?? 'agent') !== 'human',
        ];
    };
    $from = $party($from, 'An agent');
    $to = $party($to, 'another agent');

    $variant = $variant === 'divider' ? 'divider' : 'row';
    $sentence = str_replace([':from', ':to'], [$from['name'], $to['name']], (string) $text);
    $reason = filled($reason) ? trim((string) $reason) : null;
    $summary = $summary ?? null;
    $hasSummary = $summary instanceof \Illuminate\Contracts\Support\Htmlable ? trim((string) $summary->toHtml()) !== '' : filled($summary);
    $when = \Shipbytes\BladeUi\Support\Moment::of($time, $datetime, $timeFormat);

    $state = $status !== null && trim((string) $status) !== '' ? AgentState::normalise($status) : null;
    $word = $state ? AgentState::word($state, is_array($statusText) ? $statusText : null) : null;

    $root = $attributes->merge([
        'data-ds-agent-handoff' => $variant,
        'class' => $variant === 'divider'
            ? 'flex min-w-0 flex-col items-center gap-1 text-center'
            : 'flex min-w-0 items-start gap-3',
    ]);
@endphp

<div {{ $root }}>
@if ($variant === 'divider')
    <div class="flex w-full min-w-0 items-center gap-3">
        <span aria-hidden="true" class="h-px min-w-6 flex-1 bg-divider"></span>
        <p class="flex min-w-0 items-center gap-1.5 text-meta text-fg-muted">
            <x-ds::icon name="arrows-right-left" size="4" />
            <span class="min-w-0"><span class="font-medium text-fg-body">{{ $sentence }}</span>@if ($word)<span class="sr-only">, {{ $word }}</span>@endif</span>
            @if ($when)
                <span aria-hidden="true">·</span>
                @if ($when['datetime'] !== null && $when['datetime'] !== '')
                    <time datetime="{{ $when['datetime'] }}" @if ($when['title']) title="{{ $when['title'] }}" @endif class="shrink-0 tabular-nums">{{ $when['text'] }}</time>
                @else
                    <span class="shrink-0">{{ $when['text'] }}</span>
                @endif
            @endif
            @if ($state)
                @include('ds::partials.agent-mark', ['status' => $state, 'size' => 'sm'])
            @endif
        </p>
        <span aria-hidden="true" class="h-px min-w-6 flex-1 bg-divider"></span>
    </div>
    @if ($reason)
        <p class="max-w-prose text-meta text-fg-muted">{{ $reason }}</p>
    @endif
    @isset($actions)
        <div class="mt-1 flex flex-wrap items-center justify-center gap-2">{{ $actions }}</div>
    @endisset
@else
    {{-- The two avatars and the arrow are a picture of the sentence beside them. --}}
    <span aria-hidden="true" class="flex shrink-0 items-center gap-1 pt-0.5">
        <x-ds::avatar :src="$from['src']" :name="$from['name']" :initials="$from['initials']" size="sm" :square="$from['square']" :decorative="true" />
        <x-ds::icon name="arrow-right" variant="mini" size="4" class="text-fg-muted" />
        <x-ds::avatar :src="$to['src']" :name="$to['name']" :initials="$to['initials']" size="sm" :square="$to['square']" :decorative="true" />
    </span>
    <div class="flex min-w-0 flex-1 flex-col gap-1">
        <p class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 text-body">
            <span class="font-medium text-fg">{{ $sentence }}</span>
            @if ($state)
                <span class="inline-flex items-center gap-1 self-center text-meta">
                    @include('ds::partials.agent-mark', ['status' => $state, 'size' => 'sm'])
                    <span class="text-fg-muted">{{ $word }}</span>
                </span>
            @endif
            @if ($when)
                @if ($when['datetime'] !== null && $when['datetime'] !== '')
                    <time datetime="{{ $when['datetime'] }}" @if ($when['title']) title="{{ $when['title'] }}" @endif class="text-meta tabular-nums text-fg-muted">{{ $when['text'] }}</time>
                @else
                    <span class="text-meta text-fg-muted">{{ $when['text'] }}</span>
                @endif
            @endif
        </p>
        @if ($reason)
            <p class="text-meta text-fg-muted">{{ $reason }}</p>
        @endif
        @if ($hasSummary)
            <details class="group/handoff min-w-0" x-data x-ds-keep-toggle>
                <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded-chip py-0.5 text-meta font-medium text-fg-muted hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter">
                    {{ $summaryLabel }}
                    <x-ds::icon name="chevron-down" variant="mini" size="4" class="group-open/handoff:rotate-180 motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter" />
                </summary>
                <div class="mt-1 rounded-panel border border-border bg-surface-subtle px-3 py-2 text-body text-fg-body">{{ $summary }}</div>
            </details>
        @endif
        @isset($actions)
            <div class="mt-1 flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
@endif
</div>
