@props([
    /** message | reasoning | tool | handoff | error | note: the kind of step, which picks its marker once it has finished. */
    'type' => 'note',
    /** pending | running | done | failed | cancelled | waiting */
    'status' => 'done',
    /** What happened, in one line. Left out: the type in words. */
    'title' => null,
    /** When it happened, as ds::timeline-item takes it: a DateTimeInterface, an ISO 8601 string, or words. */
    'time' => null,
    /** For a `time` in words, the machine-readable moment. */
    'datetime' => null,
    /** As ds::timeline-item's: "relative", or a PHP date format. */
    'timeFormat' => null,
    /** How long it took, in seconds. */
    'duration' => null,
    /** Who did it, for a run with several agents: a name, or ds::avatar's props as an array. */
    'actor' => null,
    /** Only the title line shows; the body opens under it, as a native disclosure. */
    'collapsed' => false,
    /** Words for the statuses, as [status => words], replacing any of the English. */
    'statusText' => null,
])

@php
    use Shipbytes\BladeUi\Support\AgentState;

    $type = in_array($type, ['message', 'reasoning', 'tool', 'handoff', 'error', 'note'], true) ? $type : 'note';
    $state = AgentState::normalise($status);
    $word = AgentState::word($state, is_array($statusText) ? $statusText : null);

    /*
     * A finished step is marked by what it was, so a long trace reads at a
     * glance; any other status by the status's own icon and tone, so a
     * failure or a wait stands out from the run. An error is an event, so
     * it is danger even when "done".
     */
    $types = [
        'message' => ['chat-bubble-left-ellipsis', 'Message'],
        'reasoning' => ['light-bulb', 'Reasoning'],
        'tool' => ['wrench-screwdriver', 'Tool call'],
        'handoff' => ['arrows-right-left', 'Handoff'],
        'error' => ['exclamation-triangle', 'Error'],
        'note' => ['pencil-square', 'Note'],
    ];
    [$typeIcon, $typeWord] = $types[$type];

    $icon = $state === 'done' ? $typeIcon : AgentState::icon($state);
    $tone = match (true) {
        $type === 'error' => 'danger',
        $state === 'done' => 'neutral',
        default => AgentState::tone($state),
    };

    $person = is_array($actor) ? $actor : ($actor !== null && trim((string) $actor) !== '' ? ['name' => (string) $actor] : null);
    $heading = $title !== null && trim((string) $title) !== '' ? $title : $typeWord;
    $short = AgentState::duration($duration, true);

    /*
     * The marker string is renamed by ds::agent-timeline, which counts the
     * rows by it and marks the ones its fold hides (data-ds-folded). A new
     * row grows in from @starting-style when a re-render adds it; with
     * reduced motion it simply appears.
     */
    $row = $attributes->merge([
        'data-ds-agent-row' => $type,
        'data-ds-agent-status' => $state,
        'class' => 'motion-safe:transition-[opacity,translate] motion-safe:duration-popover-enter motion-safe:ease-enter motion-safe:starting:translate-y-1 motion-safe:starting:opacity-0 data-[ds-folded]:peer-has-[details:not([open])]/fold:hidden',
    ]);
@endphp

<x-ds::timeline-item
    :icon="$state === 'running' ? null : $icon"
    :tone="$tone"
    :time="$time"
    :datetime="$datetime"
    :timeFormat="$timeFormat"
    :rail="AgentState::live($state) ? 'dashed' : 'solid'"
    :collapsible="(bool) $collapsed"
    :attributes="$row"
>
    @if ($state === 'running')
        {{-- The running node pulses: the loader's pulse, still under reduced motion. --}}
        <x-slot:marker><x-ds::loader variant="pulse" size="sm" tone="accent" /></x-slot:marker>
    @endif
    <x-slot:title>
        @if ($person)
            <span class="me-1 inline-flex items-center gap-1.5 align-top font-normal text-fg-muted"><x-ds::avatar :src="$person['src'] ?? null" :name="$person['name'] ?? null" size="xs" :square="(bool) ($person['square'] ?? false)" :decorative="true" />{{ $person['name'] ?? '' }}</span>
        @endif
        <span class="sr-only">{{ $word }}: </span>{{ $heading }}
        @if ($short !== null)
            <span class="ms-1 text-meta font-normal tabular-nums text-fg-muted"><span aria-hidden="true">· {{ $short }}</span><span class="sr-only">, {{ AgentState::duration($duration) }}</span></span>
        @endif
    </x-slot:title>
    @if ($type === 'message' && trim((string) $slot) !== '')
        <div class="text-fg-body">{{ $slot }}</div>
    @else
        {{ $slot }}
    @endif
</x-ds::timeline-item>
