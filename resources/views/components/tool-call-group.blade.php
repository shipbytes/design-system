@props([
    /** The fold's words; `:count` is the number of calls. Singular and plural split by a bar. */
    'label' => 'Used :count tool|Used :count tools',
    /** Open on first paint. A group holding a call that waits for approval is always open. */
    'open' => false,
    /** Words for the statuses, as [status => words], replacing any of the English. */
    'statusText' => null,
])

@php
    \Shipbytes\BladeUi\Support\Behaviour::needs('ds-keep-toggle');
    use Shipbytes\BladeUi\Support\AgentState;

    /*
     * The calls have rendered by the time this runs, so the group reads what
     * they left in the slot (as checklist does) rather than asking the host
     * to count twice: how many, and the state that matters most. A call
     * waiting for the reader outranks one running, which outranks a failure.
     */
    $html = (string) $slot;
    preg_match_all('/data-ds-tool-call="([a-z]+)"/', $html, $found);
    $states = $found[1];
    $count = count($states);

    $state = match (true) {
        in_array('waiting', $states, true) => 'waiting',
        in_array('running', $states, true), in_array('pending', $states, true) => 'running',
        in_array('failed', $states, true) => 'failed',
        $states !== [] && array_diff($states, ['cancelled']) === [] => 'cancelled',
        default => 'done',
    };
    $word = AgentState::word($state, is_array($statusText) ? $statusText : null);
@endphp

<details
    data-ds-tool-call-group="{{ $state }}"
    x-data
    x-ds-keep-toggle
    @if ($open || $state === 'waiting') open @endif
    @if ($state === 'waiting') data-ds-open-required @endif
    {{ $attributes->merge(['class' => 'group/tools min-w-0 text-body']) }}
>
    <summary class="inline-flex max-w-full cursor-pointer list-none items-center gap-1.5 rounded-chip py-0.5 text-fg-muted hover:text-fg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus-ring motion-safe:transition-colors motion-safe:duration-popover-enter motion-safe:ease-enter">
        @include('ds::partials.agent-mark', ['status' => $state, 'size' => 'sm', 'tone' => $state === 'done' ? 'neutral' : null])
        <span class="sr-only">{{ $word }}: </span>
        <span class="min-w-0 truncate">{{ AgentState::count((string) $label, $count) }}</span>
        <x-ds::icon name="chevron-right" variant="mini" size="4" class="shrink-0 group-open/tools:rotate-90 rtl:-scale-x-100 motion-safe:transition-transform motion-safe:duration-popover-enter motion-safe:ease-enter" />
    </summary>

    <div class="mt-2 flex flex-col gap-2">
        {{ $slot }}
    </div>
</details>
