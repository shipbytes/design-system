@php
    /*
     * A status's mark for the agent components: Support\AgentState decides the
     * icon and tone, this draws them. Decorative: every caller writes the
     * status's word beside it, so the mark is never the only carrier.
     *
     *   status   one of AgentState::STATUSES (normalised here)
     *   size     sm (16px) | md (20px)
     *   tone     a tone to draw it in instead of the status's own
     *
     * Running is a spinner: ds::loader, hidden from assistive technology here
     * because its own status region would announce "Loading" over the
     * caller's words. A new mark grows in from @starting-style, so a host
     * re-render that swaps the spinner for a tick animates with no script;
     * with reduced motion it simply appears.
     */
    $status = \Shipbytes\BladeUi\Support\AgentState::normalise($status ?? 'pending');
    $size = ($size ?? 'sm') === 'md' ? 'md' : 'sm';
    $toneName = in_array($tone ?? null, ['neutral', 'accent', 'success', 'warning', 'danger'], true)
        ? $tone
        : \Shipbytes\BladeUi\Support\AgentState::tone($status);

    // Literal, for the scanner. Pending reads as quiet, so it is muted.
    $colours = [
        'neutral' => 'text-fg-muted',
        'accent' => 'text-accent',
        'success' => 'text-success',
        'warning' => 'text-warning',
        'danger' => 'text-danger',
    ];
    $box = $size === 'md' ? 'size-5' : 'size-4';
    $enter = 'motion-safe:transition-[opacity,scale] motion-safe:duration-popover-enter motion-safe:ease-enter motion-safe:starting:scale-50 motion-safe:starting:opacity-0';
@endphp
<span aria-hidden="true" data-ds-agent-mark="{{ $status }}" class="inline-flex {{ $box }} shrink-0 items-center justify-center {{ $colours[$toneName] }}">
    @if ($status === 'running')
        <x-ds::loader size="sm" :tone="$toneName" class="{{ $enter }}" />
    @else
        <x-ds::icon :name="\Shipbytes\BladeUi\Support\AgentState::icon($status)" :variant="$size === 'sm' && \Shipbytes\BladeUi\Support\AgentState::variant($status) === 'solid' ? 'mini' : \Shipbytes\BladeUi\Support\AgentState::variant($status)" :size="$size === 'md' ? 5 : 4" class="{{ $enter }}" />
    @endif
</span>
